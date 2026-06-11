<?php
require __DIR__ . '/config.php';
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['uid'];
$msgDisplay = $msgPwd = '';
$msgEmail = '';

// --- Display name update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'name') {
    $newName = trim($_POST['display_name']);
    if ($newName !== '') {
        $stmt = $pdo->prepare('UPDATE users SET display_name = ? WHERE id = ?');
        $stmt->execute([$newName, $userId]);
        $_SESSION['display_name'] = $newName;
        $msgDisplay = '表示名を更新しました！';
    }
}

// --- Password change ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'pwd') {
    $old = $_POST['old_pwd'];
    $new = $_POST['new_pwd'];

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($old, $hash)) {
        $msgPwd = '現在のパスワードが正しくありません';
    } elseif (strlen($new) < 6) {
        $msgPwd = '新しいパスワードは6文字以上にしてください';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        $msgPwd = 'パスワードを更新しました！';
    }
}
// --- Email change ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'email') {
    $newEmail = trim($_POST['new_email']);

    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $msgEmail = '有効なメールアドレスを入力してください';
    } else {
        // Check if email is already in use
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $check->execute([$newEmail, $userId]);

        if ($check->fetch()) {
            $msgEmail = 'このメールアドレスは既に使用されています';
        } else {
            $update = $pdo->prepare('UPDATE users SET email = ? WHERE id = ?');
            $update->execute([$newEmail, $userId]);
            $_SESSION['email'] = $newEmail;
            $msgEmail = 'メールアドレスを更新しました！';
        }
    }
}

// --- Delete account ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'delete_account') {
    $pdo->beginTransaction();

    try {
        // Get user info before deleting
        $stmt = $pdo->prepare('SELECT email, display_name FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $userInfo = $stmt->fetch(PDO::FETCH_ASSOC);
        $userEmail = $userInfo['email'];
        $userName = $userInfo['display_name'] ?: 'ユーザー';

        // Delete related data
        $stmt = $pdo->prepare('DELETE FROM item_history WHERE user_id = ?');
        $stmt->execute([$userId]);

        $stmt = $pdo->prepare('DELETE FROM stock WHERE item_id IN (SELECT id FROM items WHERE user_id = ?)');
        $stmt->execute([$userId]);

        $stmt = $pdo->prepare('DELETE FROM notify_log WHERE item_id IN (SELECT id FROM items WHERE user_id = ?)');
        $stmt->execute([$userId]);

        $stmt = $pdo->prepare('DELETE FROM items WHERE user_id = ?');
        $stmt->execute([$userId]);

        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$userId]);

        $pdo->commit();

        // Send email
        $subject = '【StockMate】アカウント削除完了のお知らせ';
        $message = <<<EOT
{$userName}様

StockMateをご利用いただきありがとうございました。
ご希望により、アカウントを削除いたしました。

またのご利用をお待ちしております。

※このメールは自動送信されています。

StockMate運営チーム
EOT;

        $headers = 'From: no-reply@stockmate.jp' . "\r\n" .
                   'Content-Type: text/plain; charset=UTF-8';

        // Send email (returns true if successful)
        mail($userEmail, $subject, $message, $headers);

        // Destroy session and redirect
        session_destroy();
        header('Location: goodbye.php');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<p style='color:red;'>アカウント削除中にエラーが発生しました。</p>";
    }
}


// --- Get user info ---
$stmt = $pdo->prepare('SELECT email, display_name, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <title>アカウント設定 – StockMate</title>
  <link rel="stylesheet" href="style.css">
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

  <!-- Profile Summary -->
  <div class="card">
    <h2>アカウント情報</h2>
    <p><strong>メールアドレス:</strong> <?= htmlspecialchars($user['email']) ?></p>
    <p><strong>表示名:</strong> <?= htmlspecialchars($user['display_name'] ?: '（未設定）') ?></p>
    <p><strong>登録日:</strong> <?= date('Y-m-d', strtotime($user['created_at'])) ?></p>
  </div>

  <!-- Update Display Name -->
  <div class="card">
    <h3>表示名を変更</h3>
    <?php if ($msgDisplay): ?>
      <p class="<?= strpos($msgDisplay, '更新') !== false ? 'ok' : 'error' ?>">
        <?= htmlspecialchars($msgDisplay) ?>
      </p>
    <?php endif ?>
    <form method="post">
      <input type="hidden" name="action" value="name">
      <input name="display_name" placeholder="新しい表示名"
             value="<?= htmlspecialchars($user['display_name'] ?? '') ?>">
      <button class="btn">更新</button>
    </form>
  </div>

<!-- Update Email -->
<div class="card">
  <h3>メールアドレスを変更</h3>
  <?php if ($msgEmail): ?>
    <p class="<?= strpos($msgEmail, '更新') !== false ? 'ok' : 'error' ?>">
      <?= htmlspecialchars($msgEmail) ?>
    </p>
  <?php endif ?>
  <form method="post">
    <input type="hidden" name="action" value="email">
    <input name="new_email" placeholder="新しいメールアドレス"
           value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
    <button class="btn">更新</button>
  </form>
</div>


  <!-- Change Password -->
  <div class="card">
    <h3>パスワードを変更</h3>
    <?php if ($msgPwd): ?>
      <p class="<?= strpos($msgPwd, '更新') !== false ? 'ok' : 'error' ?>">
        <?= htmlspecialchars($msgPwd) ?>
      </p>
    <?php endif ?>
    <form method="post">
      <input type="hidden" name="action" value="pwd"><br>
      現在のパスワード<br>
      <input type="password" name="old_pwd" required><br><br>
      新しいパスワード<br>
      <input type="password" name="new_pwd" required><br><br>
      <button class="btn">変更</button>
    </form>
  </div>
 
  <!-- Delete Account -->
<div class="card" style="border: 2px solid red;">
  <h3 style="color:red;">アカウントを削除</h3>
  <p>この操作は取り消せません。本当に削除しますか？</p>
  <form method="post" onsubmit="return confirm('本当に削除しますか？この操作は元に戻せません。');">
    <input type="hidden" name="action" value="delete_account">
    <button class="btn" style="background-color:red;">アカウント削除</button>
  </form>
</div>

</div>

<footer>© 2025 StockMate</footer>
</body>
</html>
