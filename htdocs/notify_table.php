<?php
require __DIR__ . '/config.php';
session_start();

if (!isset($_SESSION['uid'])) exit;

$user_id = $_SESSION['uid'];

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

//show last update time
$now = date('Y-m-d H:i:s');
echo "<div style='color:green; font-size:90%; margin-bottom:8px;'>✅ 更新成功（最終更新: {$now}）</div>";

if (!$notifications): ?>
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
