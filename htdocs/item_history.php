<?php
require 'config.php';
session_start();

if (!isset($_SESSION['uid'])) {
  header('Location: login.php');
  exit;
}
$user_id = $_SESSION['uid'];

// --- Handle delete ---
if (isset($_GET['delete'])) {
  $deleteId = (int)$_GET['delete'];
  $stmt = $pdo->prepare("DELETE FROM item_history WHERE id = ? AND user_id = ?");
  $stmt->execute([$deleteId, $user_id]);
  header("Location: item_history.php");
  exit;
}

// --- Get categories ---
$categories = $pdo->query("SELECT id, name FROM categories")->fetchAll(PDO::FETCH_KEY_PAIR);

// --- Search and sort ---
$q = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'date';
$sort_sql = match($sort) {
  'name'  => 'name',
  'place' => 'bought_place',
  default => 'logged_at DESC'
};


// --- Build SQL query ---
$sql = "SELECT * FROM (
          SELECT h.*, ROW_NUMBER() OVER (PARTITION BY item_id ORDER BY logged_at DESC) AS rn
          FROM item_history h
          WHERE h.user_id = ?
        ) sub
        WHERE rn = 1";
$prm = [$user_id];

if ($q !== '') {
  $sql .= " AND name LIKE ?";
  $prm[] = '%' . $q . '%';
}

$sql .= " ORDER BY $sort_sql";
$stmt = $pdo->prepare($sql);
$stmt->execute($prm);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>登録履歴一覧 – StockMate</title>
  <link rel="stylesheet" href="style.css">
  <style>
    table { border-collapse: collapse; width: 100%; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #f2f2f2; }
    .btn-action { margin-right: 10px; text-decoration: none; padding: 4px 8px; border: 1px solid #888; border-radius: 5px; background: #eee; color: #333; }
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
  <h2>登録履歴一覧（最新の各商品）</h2>

  <!-- 🔍 Search Form -->
  <form style="margin-bottom: 10px;">
    <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="商品名検索…">
    <button class="btn">検索</button>
    <?= $q !== '' ? '<a href="item_history.php" class="btn">クリア</a>' : '' ?>
  </form>

  <!-- ⬆️ Sort Links -->
  <div style="margin:10px 0;">並び替え:
    <a href="?sort=name<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">商品名</a> |
    <a href="?sort=place<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">購入場所</a> |
    <a href="?sort=date<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">登録日</a>
  </div>

  <?php if (empty($items)): ?>
    <p>登録履歴がありません。</p>
  <?php else: ?>
    <table>
      <tr>
        <th>商品名</th>
        <th>カテゴリ</th>
        <th>購入価格</th>
        <th>購入場所</th>
        <th>メーカー</th>
        <th>登録日時</th>
        <th>操作</th>
      </tr>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item['name']) ?></td>
          <td><?= htmlspecialchars($categories[$item['category_id']] ?? '—') ?></td>
          <td><?= is_numeric($item['bought_price']) ? number_format($item['bought_price']) . '円' : '—' ?></td>
          <td><?= htmlspecialchars($item['bought_place'] ?? '—') ?></td>
          <td><?= htmlspecialchars($item['manufacturer'] ?? '—') ?></td>
          <td><?= htmlspecialchars($item['logged_at']) ?></td>
          <td>
            <a href="prefill_register.php?id=<?= $item['id'] ?>" class="btn-action">📦 再登録</a>
            <a href="?delete=<?= $item['id'] ?>" onclick="return confirm('この履歴を削除しますか？')" class="btn-action">🗑 削除</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
<br>
<a href="items.php" class="btn">← 在庫一覧に戻る</a>
</div>

</body>
</html>
