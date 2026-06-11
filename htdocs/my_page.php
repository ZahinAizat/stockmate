<?php
require __DIR__ . '/config.php';
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['uid'];
$username = $_SESSION['display_name'] ?? $_SESSION['email'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_notify'])) {
    $pdo->query("DELETE FROM notify_log");
    header("Location: my_page.php"); // redirect to avoid form re-submission
    exit;
}

// --- Notification history ---
$notifStmt = $pdo->prepare("
  SELECT i.name, n.type, n.sent_at
    FROM notify_log n
    JOIN items i ON n.item_id = i.id
   WHERE i.user_id = ?
   ORDER BY n.sent_at DESC
   LIMIT 30
");
$notifStmt->execute([$user_id]);
$notifications = $notifStmt->fetchAll();

// --- Expiry within 7 days ---
$expiring = $pdo->prepare(
  "SELECT i.name, s.quantity, s.expiry_date, s.quantity_type,
          DATEDIFF(s.expiry_date, CURDATE()) AS days_left
     FROM stock s
     JOIN items i ON s.item_id = i.id
    WHERE i.user_id = ?
      AND s.expiry_date IS NOT NULL
      AND DATEDIFF(s.expiry_date, CURDATE()) <= 7
    ORDER BY s.expiry_date ASC
    LIMIT 5"
);
$expiring->execute([$user_id]);
$expiring = $expiring->fetchAll();

// --- Low stock using alert flag ---
$lowStock = $pdo->prepare(
  "SELECT i.name, s.quantity, s.quantity_type, s.low_flag_value
     FROM stock s
     JOIN items i ON s.item_id = i.id
    WHERE i.user_id = ?
      AND (
          (s.quantity_type = 'count' AND s.quantity < s.low_flag_value)
       OR (s.quantity_type = 'percent' AND s.quantity < s.low_flag_value)
       )
    ORDER BY s.quantity ASC
    LIMIT 5"
);
$lowStock->execute([$user_id]);
$lowStock = $lowStock->fetchAll();

// --- Re-suggest based on same thresholds ---
$targetItems = array_unique(
    array_merge(
        array_column($lowStock, 'name'),
        array_column($expiring, 'name')
    )
);

$apiSuggestions = [];
$used_fallback = false;
$app_id = "1015323449707888678";

$getPriceStmt = $pdo->prepare("SELECT bought_price FROM items WHERE name = ? AND user_id = ?");

// Get filter params
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : null;

// Invalid range fallback
if ($min_price !== null && $max_price !== null && $min_price > $max_price) {
    $min_price = $max_price = null;
    $used_fallback = true;
}

$filter_item = $_GET['filter_item'] ?? null;
if ($filter_item !== null) {
    $targetItems = array_filter($targetItems, fn($name) => $name === $filter_item);
}

foreach ($targetItems as $name) {
    $getPriceStmt->execute([$name, $user_id]);
    $priceRow = $getPriceStmt->fetch();
    $price_base = $priceRow['bought_price'] ?? null;

    $url  = "https://app.rakuten.co.jp/services/api/IchibaItem/Search/20170706";
    $url .= "?applicationId={$app_id}&keyword=" . urlencode(trim(preg_replace('/\s+/', ' ', $name)))
          . "&hits=20&sort=standard";

    $json = @file_get_contents($url);
    if ($json === false) continue;

    $data = json_decode($json, true);
    if (empty($data["Items"])) continue;

    $matched = false;
    $fallback = null;

foreach ($data["Items"] as $r) {
    $item = $r["Item"];
    $price = (int)$item["itemPrice"];

    if (
        ($min_price !== null && $price < $min_price) ||
        ($max_price !== null && $price > $max_price)
    ) {
        continue;
    }

    // Collect up to 3 items per keyword
    $apiSuggestions[] = [
        'name'  => $name,
        'shop'  => $item["shopName"],
        'price' => $item["itemPrice"],
        'url'   => $item["itemUrl"]
    ];

    if (count(array_filter($apiSuggestions, fn($s) => $s['name'] === $name)) >= 3) break;
}

    if (!$matched && $fallback !== null) {
        $apiSuggestions[] = [
            'name'  => $name,
            'shop'  => $fallback["shopName"],
            'price' => $fallback["itemPrice"],
            'url'   => $fallback["itemUrl"]
        ];
        $used_fallback = true;
    }
}


?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <title>マイページ – StockMate</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <strong>StockMate</strong>
  <span style="float:right">
    <a href="top_page.php">トップページ</a>
    <a href="items.php">在庫一覧</a>
    <a href="form.php">購入補助</a>
    <a href="account.php">アカウント</a>
    <a href="logout.php">ログアウト</a>
  </span>
</nav>

<div class="container">

  <div class="card">
    <h2>ようこそ, <?= htmlspecialchars($username) ?> さん</h2>
    <p>ここから在庫の管理や設定変更ができます。</p>
    <a class="btn" href="items.php#add">＋ 新規登録</a>
   <form method="post" style="display:inline">
  <button type="submit" name="clear_notify" class="btn btn-small btn-danger">🔄 通知リセット</button>
</form>

  </div>

<div class="card">
  <h3 style="display:flex; justify-content:space-between; align-items:center;">
    📨 通知履歴（最新30件）
    <button onclick="refreshHistory()" class="btn btn-small" style="margin-left:auto;">🔄 更新</button>
  </h3>
  <div id="notif-table">
  <?php if (!$notifications): ?>
    <p>通知履歴はまだありません。</p>
  <?php else: ?>
    <table class="data-table">
      <tr><th>アイテム</th><th>通知タイプ</th><th>通知時刻</th></tr>
      <?php foreach ($notifications as $n): ?>
        <tr>
          <td><?= htmlspecialchars($n['name']) ?></td>
          <td>
            <?php
              echo $n['type'] === 'low'    ? '残量少'
                 : ($n['type'] === 'expiry' ? '期限間近' : 'その他');
            ?>
          </td>
          <td><?= date('Y-m-d H:i', strtotime($n['sent_at'])) ?></td>
        </tr>
      <?php endforeach ?>
    </table>
  <?php endif ?>
  </div> <!-- end of #notif-table -->
</div>


<!-- Expiry -->
<div class="card">
  <h3>⏰ 期限間近（7日以内）</h3>
  <?php if (!$expiring): ?>
    <p>期限間近のアイテムはありません 🎉</p>
  <?php else: ?>
    <table class="data-table">
      <tr><th>アイテム</th><th>量</th><th>期限</th><th>残日</th></tr>
      <?php foreach ($expiring as $e): ?>
        <?php
          $qty = strpos($e['quantity'], '.') !== false
               ? rtrim(rtrim($e['quantity'], '0'), '.')
               : $e['quantity'];
          $unit = $e['quantity_type'] === 'percent' ? '%' : '個';
        ?>
        <tr>
          <td><?= htmlspecialchars($e['name']) ?></td>
          <td>
          <?= $l['quantity_type'] === 'percent'
                ? $qty . '%'
                : $qty . '個' ?>
          </td>

          <td><?= $e['expiry_date'] ?></td>
          <td><?= $e['days_left'] ?></td>
        </tr>
      <?php endforeach ?>
    </table>
  <?php endif ?>
</div>
<!-- Low Stock -->
<div class="card">
  <h3>📉 残量低下（設定された閾値より少ない）</h3>
  <?php if (!$lowStock): ?>
    <p>残量が少ないアイテムはありません 👍</p>
  <?php else: ?>
    <table class="data-table">
      <tr><th>アイテム</th><th>量</th></tr>
      <?php foreach ($lowStock as $l): ?>
        <?php
          $qty = strpos($l['quantity'], '.') !== false
               ? rtrim(rtrim($l['quantity'], '0'), '.')
               : $l['quantity'];
          $unit = $l['quantity_type'] === 'percent' ? '%' : '個';
        ?>
        <tr>
          <td><?= htmlspecialchars($l['name']) ?></td>
          <td>
          <?= $l['quantity_type'] === 'percent'
                ? $qty . '%'
                : $qty . '個' ?>
          </td>
        </tr>
      <?php endforeach ?>
    </table>
  <?php endif ?>
</div>
<!-- RePurchase Suggestions -->
<div class="card">
  <h3>🛒 購入補助</h3>
<p style="font-size: 0.9em; color: #555; margin-top: -5px; margin-bottom: 10px;">
  このセクションでは、在庫切れや期限間近のアイテムに対して、
  <strong>最大3件の購入候補</strong>を自動で提案します。<br>
  表のアイテム名をクリックすると、<strong>その商品に関連する候補のみ</strong>が表示されます。<br>

  <!-- Filter Form -->
  <form method="get" action="my_page.php" style="margin-bottom:10px;">
    <label>価格範囲：</label>
    <input type="number" name="min_price" value="<?= htmlspecialchars($_GET['min_price'] ?? 1) ?>" min="1" max="99999" style="width:80px;"> 円 ～
    <input type="number" name="max_price" value="<?= htmlspecialchars($_GET['max_price'] ?? 10000) ?>" min="1" max="99999" style="width:80px;"> 円
    <button type="submit" class="btn btn-small">🔄 条件で再検索</button>
  </form>

<?php if (isset($_GET['filter_item'])): ?>
  <div style="margin: 10px 0;">
  <a href="my_page.php" class="btn btn-small btn-secondary">🔄 フィルター解除</a> で全件表示に戻せます。
</p>
<?php endif ?>

  <?php if (!empty($apiSuggestions)): ?>
    <?php if ($used_fallback): ?>
      <div style="color:#b00; font-size:90%; margin-bottom:8px;">
        ※ 条件に一致する商品が見つからなかったため、関連商品を表示しています。
      </div>
    <?php endif; ?>
    <table class="data-table">
      <tr><th>アイテム</th><th>店舗</th><th>価格</th><th>購入</th></tr>
      <?php foreach ($apiSuggestions as $s): ?>
        <tr>
          <td>
            <a href="?filter_item=<?= urlencode($s['name']) ?>">
               <?= htmlspecialchars($s['name']) ?>
            </a>
          </td>
          <td><?= htmlspecialchars($s['shop']) ?></td>
          <td><?= number_format($s['price']) ?>円</td>
          <td><a href="<?= htmlspecialchars($s['url']) ?>" target="_blank" class="btn btn-small">購入</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php else: ?>
    <p>候補は見つかりませんでした 🎉</p>
  <?php endif; ?>
</div>

<!-- Notifications -->
<script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@3/dist/email.min.js"></script>
<script>
  emailjs.init('idFMPM8EQ6Kg4U12w');

  async function checkAlerts() {
    if (Notification.permission !== "granted") return;

    try {
      const res = await fetch("alerts.php");
      const data = await res.json();

      data.forEach(alert => {
        // 1. Show browser notification
        const title = alert.type_jp || "通知";
        new Notification(title, { body: alert.name });

        // 2. Send email via EmailJS
        emailjs.send("service_3nmtntf", "template_2hp4sao", {
          item_name: alert.name,
          type: alert.type_jp,
          user_email: "<?= $_SESSION['email'] ?>", // email from session
        })
        .then(() => console.log("Email sent"), err => console.error("Email failed", err));
      });

    } catch (e) {
      console.error(e);
    }
  }

  checkAlerts();
  setInterval(checkAlerts, 60000);
</script>
<script>
function refreshHistory() {
  fetch('notify_table.php')
    .then(res => res.text())
    .then(html => {
      document.getElementById('notif-table').innerHTML = html;
    })
    .catch(err => {
      alert("通知履歴の更新に失敗しました。");
      console.error(err);
    });
}
</script>


</body>
</html>
