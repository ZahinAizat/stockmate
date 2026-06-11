<?php
/*****************************************************************
 *  items.php – StockMate 在庫管理 （完全版）
 *****************************************************************/
require __DIR__ . '/config.php';
ini_set('display_errors',1);  error_reporting(E_ALL);
session_start();
if(!isset($_SESSION['uid'])){ header('Location: login.php'); exit; }
$user_id = $_SESSION['uid'];

/*------------------------------------------------  Delete */
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM items  WHERE id=? AND user_id=?")->execute([$id,$user_id]);
    $pdo->prepare("DELETE FROM stock  WHERE item_id=?")->execute([$id]);
    header("Location: items.php"); exit;
}

/*------------------------------------------------  Add */
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['name'])){
    $name = trim($_POST['name']);
    if($name!==''){
        $cat   = (int)($_POST['category_id']??0);
        $bar   = trim($_POST['barcode']??'');
        $maker = trim($_POST['manufacturer']??'');
        $qty_type = $_POST['quantity_type'] ?? 'count';

        $qty = 0;
        if ($qty_type === 'count') {
        $qty = $_POST['quantity_count'] === '' ? 0 : floatval($_POST['quantity_count']);
        } elseif ($qty_type === 'percent') {
        $qty = $_POST['quantity_percent'] === '' ? 0 :          floatval($_POST['quantity_percent']);
        }

        $low_val  = $_POST['low_flag_value']===''?null:floatval($_POST['low_flag_value']);
        $price    = $_POST['bought_price']===''?null:floatval($_POST['bought_price']);
        $place    = trim($_POST['bought_place']??'');
        $note     = trim($_POST['note']??'');
        $has_exp  = isset($_POST['has_expiry'])?1:0;
        $exp_date = $has_exp ? ($_POST['expiry_date'] ?: null) : null;

        $pdo->beginTransaction();
        $pdo->prepare(
          "INSERT INTO items
           (user_id,name,category_id,barcode,manufacturer,bought_place,bought_price,note)
           VALUES (?,?,?,?,?,?,?,?)"
        )->execute([$user_id,$name,$cat,$bar,$maker,$place,$price,$note]);
        $iid = $pdo->lastInsertId();

// --------------------------------------------------------Log into history table
$pdo->prepare(
  "INSERT INTO item_history (item_id, user_id, name, category_id, bought_price, bought_place, manufacturer)
   VALUES (?, ?, ?, ?, ?, ?, ?)"
)->execute([
  $iid,           // item_id
  $user_id,       // user_id
  $name,          // item name
  $cat,           // category_id
  $price,         // bought_price (can be null)
  $place,         // bought_place
  $maker          // manufacturer
]);

        $pdo->prepare(
          "INSERT INTO stock
           (item_id,quantity,quantity_type,low_flag_value,low_flag_type,has_expiry,expiry_date)
           VALUES (?,?,?,?,?,?,?)"
        )->execute([$iid,$qty,$qty_type,$low_val,$qty_type,$has_exp,$exp_date]);
        $pdo->commit();
    }
    header("Location: items.php"); exit;
}

/*------------------------------------------------  Search & sort */
$q     = trim($_GET['q']??'');
$sort  = $_GET['sort']??'name';
$sort_sql = match($sort){
   'price'=>'i.bought_price',
   'exp'  =>'s.expiry_date',
   default=>'i.name'
};

/*------------------------------------------------  Fetch list */
$sql="SELECT i.id,i.name,c.name category,
             s.quantity,s.quantity_type,s.low_flag_value,
             i.barcode,i.manufacturer,
             i.bought_price,i.bought_place,
             s.has_expiry,s.expiry_date
        FROM items i
   LEFT JOIN categories c ON i.category_id=c.id
   LEFT JOIN stock      s ON s.item_id=i.id
       WHERE i.user_id=?";
$prm=[$user_id];
if($q!==''){ $sql.=" AND i.name LIKE ?"; $prm[]="%$q%"; }
$sql.=" ORDER BY $sort_sql";
$rows=$pdo->prepare($sql); $rows->execute($prm); $rows=$rows->fetchAll();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
?>
<!DOCTYPE html><html lang="ja"><head>
<meta charset="utf-8"><title>在庫一覧 – StockMate</title>
<link rel="stylesheet" href="style.css">
<style>
.quantity-wrap button{padding:2px 6px;margin:0 2px}
input[type=range]{width:130px}
.badge{background:#c33;color:#fff;font-size:.7em;padding:2px 5px;border-radius:4px}
</style>
<script>
/* ----- form toggle ----- */
function toggleQty(){ countInput.style.display=(qtyType.value==='count')?'':'none';
                     percentInput.style.display=(qtyType.value==='percent')?'':'none';}


let expiryEnabled = false;

function toggleExpiry() {
  const input = document.getElementById('expiry_date');
  const btn = document.getElementById('toggle_expiry_btn');
  const hidden = document.getElementById('has_expiry_hidden');

  expiryEnabled = !expiryEnabled;
  input.disabled = !expiryEnabled;
  btn.textContent = expiryEnabled ? "📅 期限あり" : "📅 期限なし";
  hidden.value = expiryEnabled ? "1" : "0";
}



/* ----- live quantity update (step + slider) ----- */
async function upd(id,val){
  const res=await fetch('update_quantity.php',{method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`item_id=${id}&quantity=${val}`});
  const j=await res.json();
  if(j.success){ document.getElementById('disp-'+id).textContent=val; }
  else alert('更新失敗');
}
/* step buttons that can be pressed repeatedly */
function step(id,delta){
  const span=document.getElementById('disp-'+id);
  let v=parseFloat(span.textContent)||0;
  v+=delta; if(v<0) v=0;
  span.textContent=v;
  upd(id,v);
}
</script>
</head><body>
<nav>
  <strong>StockMate</strong>
  <span style="float:right">
    <a href="my_page.php">マイページ</a>
    <a href="items.php">在庫一覧</a>
    <a href="form.php">購入補助</a>
    <a href="account.php">アカウント</a>
    <a href="logout.php">ログアウト</a>
  </span>
</nav>
<style>
.quantity-wrap button { padding: 2px 6px; margin: 0 2px; }
input[type=range] { width: 130px; }
.badge { background: #c33; color: #fff; font-size: .7em; padding: 2px 5px; border-radius: 4px; }

#add-form {
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.4s ease;
}
#add-form.show {
  max-height: 2000px;
}
</style>

<div class="container">
<h2>在庫一覧</h2>

<!-- ➕ Registration -->
<button type="button" id="toggle-form-btn" class="btn" onclick="toggleForm()">＋ 新規登録</button>
<p style="font-size: 0.9em; color: #555; margin-top: 5px; margin-bottom: 15px;">
  在庫に追加したい商品を登録するには、上の「＋ 新規登録」ボタンをクリックしてください。<br>
  フォームが表示され、商品名・カテゴリ・数量などを入力できます。
</p>


<div id="add-form">
  <form method="post" class="card" style="margin-top: 10px;">
    <h3>新規登録</h3>

    <label>商品名 <input name="name" required></label>

    <label>カテゴリ
      <select name="category_id">
        <?php foreach ($cats as $c): ?>
          <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
<!--
    <label>バーコード <input name="barcode"></label>
-->    
   <label>メーカー <input name="manufacturer"></label>

    <label>数量タイプ
      <select name="quantity_type" id="qtyType" onchange="toggleQty()">
        <option value="count" selected>個数</option>
        <option value="percent">割合</option>
      </select>
    </label>

    <!-- 個数 -->
    <label id="countInput">数量
      <input type="number" name="quantity_count" value="1" step="1">
    </label>

    <!-- 割合 -->
    <label id="percentInput" style="display:none">割合
      <input type="range" name="quantity_percent" min="0" max="100" step="5" value="100"
             oninput="this.nextElementSibling.value=this.value">
      <output>100</output>%
    </label>

    <label>アラート閾値 <input name="low_flag_value" type="number" step="1"></label>
    <label>購入価格(円) <input name="bought_price" type="number" step="1"></label>
    <label>購入場所 <input name="bought_place"></label>
    <label>メモ <input name="note"></label>

    <label>
      <button type="button" id="toggle_expiry_btn" onclick="toggleExpiry()">📅 期限なし</button>
    </label>
    <label>期限日:
      <input type="date" name="expiry_date" id="expiry_date" disabled>
    </label>
    <input type="hidden" name="has_expiry" id="has_expiry_hidden" value="0">

    <button class="btn">登録</button>
    <p><a href="item_history.php" class="btn">🔍 登録履歴を見る</a></p>
  </form>
</div>

<script>
function toggleForm() {
  const formDiv = document.getElementById('add-form');
  const btn = document.getElementById('toggle-form-btn');
  const isOpen = formDiv.classList.toggle('show');
  btn.textContent = isOpen ? '－ 登録を隠す' : '＋ 新規登録';
}
</script>

<!-- 🔍 Search -->
<form style="margin-bottom:10px">
 <input name="q" value="<?=htmlspecialchars($q)?>" placeholder="商品名検索…">
   <button class="btn">検索</button><?= $q!==''?'<a href="items.php">クリア</a>':'';?>
</form>

<!-- sort -->
<div style="margin:10px 0">並び替え:
 <a href="?sort=name">商品名</a> | <a href="?sort=price">価格</a> | <a href="?sort=exp">期限</a></div>
<form method="get" action="items.php" style="display:inline;">
  <button type="submit" class="btn btn-secondary">🔄 表を更新</button>
</form>

<table class="data-table">
<tr><th>商品名</th><th>カテゴリ</th><th>数量</th><th>メーカー</th><th>バーコード</th>
    <th>価格</th><th>購入場所</th><th>期限</th><th>閾値</th><th>操作</th></tr>
<?php foreach($rows as $r): ?>
<tr>
<td><?=htmlspecialchars($r['name'])?></td>
<td><?=htmlspecialchars($r['category']??'—')?></td>
<td>
  <?php if($r['quantity_type']==='count'): ?>
<!-- 新: -10 -5 +5 +10 -->
<div class="quantity-wrap">
  <?php foreach([-10,-5, -1, 1,5,10] as $d): ?>
    <button onclick="step(<?=$r['id']?>,<?=$d?>)">
      <?= $d>0 ? '+'.$d : $d ?>
    </button>
  <?php endforeach; ?>
  <span id="disp-<?=$r['id']?>"><?= $r['quantity'] ?></span>
</div>
  <?php else: ?>
    <input type="range" min="0" max="100" step="5" value="<?=$r['quantity']?>"
           oninput="upd(<?=$r['id']?>,this.value);disp<?=$r['id']?>.textContent=this.value">
    <span id="disp-<?=$r['id']?>"><?=$r['quantity']?></span>% 
  <?php endif; ?>
</td>
<td><?=htmlspecialchars($r['manufacturer']??'—')?></td>
<td><?=htmlspecialchars($r['barcode']??'—')?></td>
<td><?=is_numeric($r['bought_price'])?number_format($r['bought_price']):'—'?>円</td>
<td><?=htmlspecialchars($r['bought_place']??'—')?></td>
<td><?=$r['has_expiry']?($r['expiry_date']?:'—'):'—'?></td>
<td><?=htmlspecialchars($r['low_flag_value']??'—')?></td>
<td>
<a class="btn btn-small" href="edit_items.php?id=<?= $r['id'] ?>" style="margin-right: 6px;">編集/詳細</a>
<a class="btn btn-small btn-danger" href="?delete=<?= $r['id'] ?>" onclick="return confirm('削除しますか？')">削除</a>
</td>
</tr>
<?php endforeach;?>
</table>
</div>
</body></html>
