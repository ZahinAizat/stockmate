<?php
require 'config.php';
session_start();

if (!isset($_SESSION['uid'])) {
  header('Location: login.php');
  exit;
}
$user_id = $_SESSION['uid'];

if (!isset($_GET['id'])) {
  die('ID指定がありません。');
}
$history_id = (int)$_GET['id'];

// Get category list
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);

// Fetch item history + extra
$stmt = $pdo->prepare("SELECT h.*, i.barcode, s.low_flag_value
  FROM item_history h
  LEFT JOIN items i ON h.item_id = i.id
  LEFT JOIN stock s ON s.item_id = i.id
  WHERE h.id = ? AND h.user_id = ?");
$stmt->execute([$history_id, $user_id]);
$item = $stmt->fetch();

if (!$item) {
  die('該当する履歴が見つかりません。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>再登録確認 – StockMate</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .container { max-width: 600px; margin: auto; }
    label { display: block; margin-top: 10px; }
    input, select { width: 100%; padding: 6px; margin-top: 4px; }
  </style>
</head>
<body>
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

<div class="container">
  <h2>商品の再登録確認</h2>
  <form method="post" action="items.php">
    <label>商品名:
      <input name="name" value="<?= htmlspecialchars($item['name']) ?>" required>
    </label>

    <label>カテゴリ:
      <select name="category_id">
        <?php foreach ($categories as $id => $name): ?>
          <option value="<?= $id ?>" <?= $id == $item['category_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($name) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

<!--
    <label>バーコード:
      <input name="barcode" value="<?= htmlspecialchars($item['barcode'] ?? '') ?>">
-->
    </label>

    <label>メーカー:
      <input name="manufacturer" value="<?= htmlspecialchars($item['manufacturer'] ?? '') ?>">
    </label>

    <label>購入場所:
      <input name="bought_place" value="<?= htmlspecialchars($item['bought_place'] ?? '') ?>">
    </label>

    <label>購入価格(円):
      <input name="bought_price" type="number" step="1" value="<?= htmlspecialchars($item['bought_price'] ?? '') ?>">
    </label>

    <label>数量タイプ:
      <select name="quantity_type" id="qty_type" onchange="toggleQty()">
        <option value="count">個数</option>
        <option value="percent">割合</option>
      </select>
    </label>

    <label id="qty_count">数量:
      <input name="quantity_count" type="number" step="1" value="1">
    </label>

    <label id="qty_percent" style="display:none">割合:
      <input type="range" name="quantity_percent" min="0" max="100" step="5" value="0" 
             oninput="this.nextElementSibling.value=this.value">
      <output>0</output>%
    </label>

    <label>アラート閾値:
      <input name="low_flag_value" type="number" step="1" value="<?= htmlspecialchars($item['low_flag_value'] ?? '') ?>">
    </label>

    <label>
      <button type="button" id="toggle_expiry_btn" onclick="toggleExpiry()">📅 期限なし</button>
    </label>
    <label>期限日:
      <input type="date" name="expiry_date" id="expiry_date" disabled>
    </label>
    <input type="hidden" name="has_expiry" id="has_expiry_hidden" value="0">

    <label>メモ:
      <input name="note" value="<?= htmlspecialchars($item['note'] ?? '') ?>">
    </label>

    <button type="submit" class="btn">登録</button>
    <a href="item_history.php" class="btn">戻る</a>
  </form>
</div>

<script>
function toggleQty() {
  const type = document.getElementById('qty_type').value;
  document.getElementById('qty_count').style.display = (type === 'count') ? '' : 'none';
  document.getElementById('qty_percent').style.display = (type === 'percent') ? '' : 'none';
}
function toggleExpiry() {
  const input = document.getElementById('expiry_date');
  const btn = document.getElementById('toggle_expiry_btn');
  const hidden = document.getElementById('has_expiry_hidden');

  expiryEnabled = !expiryEnabled;
  input.disabled = !expiryEnabled;
  btn.textContent = expiryEnabled ? "📅 期限あり" : "📅 期限なし";
  hidden.value = expiryEnabled ? "1" : "0";
}
let expiryEnabled = false;
document.addEventListener("DOMContentLoaded", () => {
  toggleQty();
});
</script>
</body>
</html>
