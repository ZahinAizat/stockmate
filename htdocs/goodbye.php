<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>さようなら – StockMate</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Navigation -->
<nav>
  <strong>StockMate</strong>
  <span style="float:right">
    <a href="top_page.php">ホーム</a>
    <a href="login.php">ログイン</a>
    <a href="register.php">新規登録</a>
  </span>
</nav>

<!-- Main content -->
<div class="container">
  <div class="card">
    <h2>ご利用ありがとうございました。</h2>
    <p>アカウントを削除しました。</p>
    <a href="login.php" class="btn">ログインページへ</a>
  </div>
</div>

<footer>© 2025 StockMate</footer>

</body>
</html>
