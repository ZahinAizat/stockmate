<?php
// top_page.php – Landing page or post-logout page (no nav bar, Japanese UI)

date_default_timezone_set('Asia/Tokyo');
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start(); // session needed to check login status
?>
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <title>StockMate – トップページ</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="card">
      <h1>STOCKMATE</h1>
      <h2>食品在庫管理アプリ</h2>
      <p>トップページへようこそ！</p>
      <p><?= date('Y年m月d日 H:i:s') ?></p>

      <?php if (isset($_SESSION['uid'])): ?>
        <!-- Logged-in view -->
        <a class="btn" href="my_page.php">📋 マイページ</a>
        <a class="btn" href="logout.php">🔓 ログアウト</a>
      <?php else: ?>
        <!-- Guest view -->
        <a class="btn" href="login.php">🔐 ログイン</a>
        <a class="btn" href="register.php" style="background:#555">🆕 新規登録</a>
      <?php endif; ?>
    </div>
  </div>

  <footer>© 2025 StockMate</footer>
</body>
</html>
