<?php
require __DIR__ . '/config.php';
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['uid'];

// --- Fetch item data ---
if (!isset($_GET['id'])) {
    die('ID指定がありません。');
}

$item_id = intval($_GET['id']);

// --- Delete history record ---
if (isset($_GET['delete_history'])) {
    $DeleteHistorystmt = $pdo->prepare('DELETE FROM item_history WHERE id = ? AND item_id = ?');
    $DeleteHistorystmt->execute([$_GET['delete_history'], $item_id]);
    header('Location: edit_items.php?id=' . $item_id);
    exit;
}

// Fetch item and stock info
$getItemWithStockStmt = $pdo->prepare(
    'SELECT i.*, s.quantity, s.quantity_type, s.expiry_date, s.has_expiry,
            s.low_flag_type, s.low_flag_value, s.item_id,
            c.name AS catname
     FROM items i
     JOIN stock s ON i.id = s.item_id
     JOIN categories c ON i.category_id = c.id
     WHERE i.id = ? AND i.user_id = ?'
);
$getItemWithStockStmt->execute([$item_id, $user_id]);
$data = $getItemWithStockStmt->fetch();

if (!$data) {
    die('該当するデータが見つかりません。');
}

// Fetch all categories
$categories = $pdo->query('SELECT id, name FROM categories')->fetchAll();

// Fetch history
$FetchHistorystmt = $pdo->prepare('
    SELECT h.id, h.name, h.logged_at, c.name AS catname, h.bought_price, h.bought_place, h.manufacturer
    FROM item_history h
    JOIN categories c ON h.category_id = c.id
    WHERE h.item_id = ? AND h.user_id = ?
    ORDER BY h.logged_at DESC
');
$FetchHistorystmt->execute([$item_id, $user_id]);
$history = $FetchHistorystmt->fetchAll();

// --- Handle form submission ---
$updated = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();
    try {
        // Rename: update item details
        $updateItemStmt = $pdo->prepare(
            'UPDATE items SET
                category_id = :cat,
                name = :name,
                barcode = :code,
                note = :note,
                bought_place = :place,
                bought_price = :price,
                manufacturer = :maker
             WHERE id = :id AND user_id = :uid'
        );
        $updateItemStmt->execute([
            ':cat'  => $_POST['category'],
            ':name' => $_POST['name'],
            ':code' => $_POST['barcode'] ?: null,
            ':note' => $_POST['note'] ?: null,
            ':place'=> $_POST['bought_place'] ?: null,
            ':price'=> $_POST['bought_price'] ?: null,
            ':maker'=> $_POST['manufacturer'] ?: null,
            ':id'   => $item_id,
            ':uid'  => $user_id,
        ]);

        // Rename: update stock info
        $updateStockStmt = $pdo->prepare(
            'UPDATE stock SET
                quantity = ?, quantity_type = ?,
                expiry_date = ?, has_expiry = ?,
                low_flag_type = ?, low_flag_value = ?
             WHERE item_id = ?'
        );
        $updateStockStmt->execute([
            $_POST['qty'],
            $_POST['quantity_type'],
            $_POST['expiry'] ?: null,
            $_POST['has_expiry'],
            $_POST['low_flag_type'],
            $_POST['low_flag_value'],
            $item_id,
        ]);

// --- comparison + history logging ---
$changed = false;
if (
    $data['name'] !== $_POST['name'] ||
    $data['category_id'] != $_POST['category'] ||
    $data['bought_price'] != $_POST['bought_price'] ||
    $data['bought_place'] !== $_POST['bought_place'] ||
    $data['manufacturer'] !== $_POST['manufacturer']
) {
    $changed = true;
}

if ($changed) {
$logStmt = $pdo->prepare(
    'INSERT INTO item_history (item_id, user_id, name, category_id, bought_price, bought_place, manufacturer)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$logStmt->execute([
    $item_id,
    $user_id,
    $_POST['name'],
    $_POST['category'],
    $_POST['bought_price'] ?: null,
    $_POST['bought_place'] ?: null,
    $_POST['manufacturer'] ?: null
]);
}


        $pdo->commit();
        $updated = true;
        header('Location: items.php');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        die('更新に失敗しました: ' . $e->getMessage());
    }
}

?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <title>編集 – StockMate</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .container { max-width: 800px; margin: auto; }
    input, select { width: 100%; }
    .btn { margin-top: 1em; }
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
  <h2>商品の編集</h2>

  <form method="post">
    <!-- 商品名 バーコード -->
    <label>商品名:<br>
      <input name="name" required value="<?= htmlspecialchars($data['name']) ?>">
    </label>

<!--
    <label>バーコード:<br>
      <input name="barcode" value="<?= htmlspecialchars($data['barcode'] ?? '') ?>">
-->    
    </label>

    <!-- カテゴリ -->
    <label>カテゴリー:<br>
      <select name="category">
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($c['id'] == $data['category_id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['name']) ?>
          </option>
        <?php endforeach ?>
      </select>
    </label>

    <!-- 数量＆タイプ -->
    <label>数量:<br>
      <input type="number" name="qty" value="<?= $data['quantity'] ?>" min="0" step="0.01">
    </label>

    <label>数量タイプ:<br>
      <select name="quantity_type" id="quantity_type">
        <option value="count" <?= $data['quantity_type'] === 'count' ? 'selected' : '' ?>>個数で管理</option>
        <option value="percent" <?= $data['quantity_type'] === 'percent' ? 'selected' : '' ?>>パーセントで管理</option>
      </select>
    </label>

    <!-- 期限 -->
    <label>期限の有無:<br>
      <select name="has_expiry">
        <option value="1" <?= $data['has_expiry'] ? 'selected' : '' ?>>あり</option>
        <option value="0" <?= !$data['has_expiry'] ? 'selected' : '' ?>>なし</option>
      </select>
    </label>

    <label>期限:<br>
      <input type="date" name="expiry" value="<?= $data['expiry_date'] ?>">
    </label>

    <!-- アラート -->
    <label>残量アラートタイプ:<br>
      <select name="low_flag_type" id="low_flag_type">
        <option value="count" <?= $data['low_flag_type'] === 'count' ? 'selected' : '' ?>>個数で設定</option>
        <option value="percent" <?= $data['low_flag_type'] === 'percent' ? 'selected' : '' ?>>パーセントで設定</option>
      </select>
    </label>

    <label>アラート閾値:<br>
      <input type="number" name="low_flag_value" step="0.01" min="0" value="<?= $data['low_flag_value'] ?>">
    </label>

    <!-- 購入情報 -->
    <label>価格(円):<br>
      <input name="bought_price" value="<?= htmlspecialchars($data['bought_price'] ?? '') ?>">
    </label>

    <label>メーカー:<br>
      <input name="manufacturer" value="<?= htmlspecialchars($data['manufacturer'] ?? '') ?>">
    </label>

    <label>購入店:<br>
      <input name="bought_place" value="<?= htmlspecialchars($data['bought_place'] ?? '') ?>">
    </label>

    <label>メモ:<br>
      <input name="note" value="<?= htmlspecialchars($data['note'] ?? '') ?>">
    </label>

    <div style="display: flex; gap: 10px; margin-top: 1em;">
  <button class="btn" type="submit">更新</button>
  <a href="items.php" class="btn-secondary" style="text-decoration: none; padding: 0.5em 1em; border: 1px solid #888; border-radius: 5px; background: #eee; color: #333;">キャンセル</a>
</div>

  </form>
</div>

<script>
function syncLowType() {
  const qtyType = document.getElementById('quantity_type');
  const lowType = document.getElementById('low_flag_type');

  // When quantity type changes, update alert type to match
  qtyType.addEventListener('change', () => {
    lowType.value = qtyType.value;
  });

  // When alert type changes, update quantity type to match
  lowType.addEventListener('change', () => {
    qtyType.value = lowType.value;
  });
}
window.addEventListener('DOMContentLoaded', syncLowType);
</script>
<div class="card">
  <p>登録日: <?= htmlspecialchars($data['created_at'] ?? '不明') ?></p>
  <p>最終更新日: <?= htmlspecialchars($data['updated_at'] ?? '不明') ?></p>
</div>
</body>
</html>
