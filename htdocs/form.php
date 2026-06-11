<?php
require __DIR__ . '/config.php';
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

// Preserve input if returning from result.php
$name = htmlspecialchars($_GET['name'] ?? '', ENT_QUOTES, 'UTF-8');
$min_price = htmlspecialchars($_GET['min_price'] ?? '', ENT_QUOTES, 'UTF-8');
$max_price = htmlspecialchars($_GET['max_price'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>購入候補を探す</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Navigation -->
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

<!-- Main content -->
<div class="container card">
  <h2>購入候補検索</h2>
  <form action="result.php" method="get">
    <label for="name">商品名：</label>
    <input type="text" name="name" id="name" required
      value="<?= $name ?>" placeholder="例：バナナ、シャンプー">

    <label>価格範囲：</label>
    <input type="number" name="min_price" id="min_price"
      value="<?= $min_price ?>" min="1" max="99999" style="width:80px;"> 円 ～
    <input type="number" name="max_price" id="max_price"
      value="<?= $max_price ?>" min="1" max="99999" style="width:80px;"> 円

    <br><br>
    <button type="submit" class="btn">検索</button>
  </form>
</div>

</body>
</html>
