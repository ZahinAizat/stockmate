<?php
require __DIR__ . '/config.php';
session_start();
ini_set('display_errors', 1); error_reporting(E_ALL);

/* ---------- handle login ---------- */
$msg = '';
$showWelcomeEmail = isset($_GET['new']) && $_GET['new'] == '1';
$emailForTemplate = isset($_GET['email']) ? $_GET['email'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email']));
    $pass  = $_POST['password'];

    $row = $pdo->prepare('SELECT id, password_hash, display_name FROM users WHERE email = ?');
    $row->execute([$email]);
    $user = $row->fetch();

    if ($user && password_verify($pass, $user['password_hash'])) {
        $_SESSION['uid']          = $user['id'];
        $_SESSION['email']        = $email;
        $_SESSION['display_name'] = $user['display_name'];
        header('Location: my_page.php');
        exit;
    }
    $msg = 'メールアドレスまたはパスワードが正しくありません';
}
?>

<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <title>ログイン – StockMate</title>
  <link rel="stylesheet" href="style.css">
  <?php if ($showWelcomeEmail && $emailForTemplate !== ''): ?>
    <script src="https://cdn.jsdelivr.net/npm/emailjs-com@3/dist/email.min.js"></script>
    <script>
      emailjs.init("idFMPM8EQ6Kg4U12w");

      window.addEventListener('load', function () {
        const registeredEmail = <?= json_encode($emailForTemplate, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        emailjs.send("service_3nmtntf", "template_f7g73et", {
          title: "新規登録通知",
          name: "新しいユーザー",
          email: registeredEmail,
          user_email: registeredEmail
        }).then(function(response) {
          console.log("✅ 新規登録通知メール送信成功:", response.status, response.text);
        }, function(error) {
          console.error("❌ 送信失敗:", error);
        });
      });
    </script>
  <?php endif; ?>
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
    <h2>ログイン</h2>
    <?php if ($msg): ?>
      <p class="error"><?= $msg ?></p>
    <?php endif ?>
    <form method="post">
      メールアドレス<br>
      <input type="email" name="email" required><br>
      パスワード<br>
      <div class="input-wrap">
        <input type="password" id="pw" name="password" required>
        <button type="button" class="toggle-eye" onclick="togglePw('pw',this)">👁</button>
      </div><br>
      <button class="btn">ログイン</button>
    </form>
    <p style="margin-top:15px">
      まだアカウントをお持ちでないですか？<a href="register.php">新規登録へ</a>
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
