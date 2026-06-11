<?php
require __DIR__ . '/config.php';
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email']));
    $pass1 = $_POST['password'];
    $pass2 = $_POST['password2'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = '有効なメールアドレスを入力してください';
    } elseif ($pass1 !== $pass2) {
        $msg = 'パスワードが一致しません';
    } elseif (strlen($pass1) < 6) {
        $msg = 'パスワードは6文字以上にしてください';
    } else {
        $dup = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $dup->execute([$email]);
        if ($dup->fetch()) {
            $msg = 'このメールアドレスは既に登録されています';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO users (email, password_hash) VALUES (?, ?)'
            );
            $stmt->execute([$email, password_hash($pass1, PASSWORD_DEFAULT)]);

            // Redirect with email for EmailJS in login
            $emailEncoded = urlencode($email);
            header("Location: login.php?new=1&email=$emailEncoded");
            exit;
        }
    }
}
?>

<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <title>新規登録 – StockMate</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <strong>StockMate</strong>
  <span style="float:right">
    <a href="top_page.php">ホーム</a>
    <a href="login.php">ログイン</a>
    <a href="register.php">新規登録</a>
  </span>
</nav>

<div class="container">
  <div class="card">
    <h2>新規登録</h2>
    <?php if ($msg): ?>
      <p class="error"><?= htmlspecialchars($msg) ?></p>
    <?php endif ?>
    <form method="post">
      メールアドレス<br>
      <input type="email" name="email" required><br>

      パスワード<br>
      <div class="input-wrap">
        <input type="password" id="pw1" name="password" required>
        <button type="button" class="toggle-eye" onclick="togglePw('pw1', this)">👁</button>
      </div>

      パスワード（確認）<br>
      <div class="input-wrap">
        <input type="password" id="pw2" name="password2" required>
        <button type="button" class="toggle-eye" onclick="togglePw('pw2', this)">👁</button>
      </div><br>

      <button class="btn">登録</button>
    </form>

    <p style="margin-top:15px">
      既にアカウントをお持ちですか？<a href="login.php">ログインへ</a>
    </p>
  </div>
</div>

<footer>© 2025 StockMate</footer>

<script>
function togglePw(id, btn){
  const inp = document.getElementById(id);
  inp.type = (inp.type === 'password') ? 'text' : 'password';
  btn.textContent = (inp.type === 'text') ? '🙈' : '👁';
}
</script>

</body>
</html>
