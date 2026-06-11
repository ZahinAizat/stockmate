<?php
require __DIR__ . '/config.php';
ini_set('display_errors', 1); error_reporting(E_ALL);
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['uid'])) {
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['uid'];
$out = [];

// --- Quantity Alert: below threshold ---
$low_qty = $pdo->prepare(
  "SELECT i.id, i.name, '残量少' AS type_jp, 'low' AS type
     FROM stock s
     JOIN items i ON s.item_id = i.id
    WHERE i.user_id = ?
      AND s.low_flag_value IS NOT NULL
      AND s.quantity < s.low_flag_value
      AND NOT EXISTS (
          SELECT 1 FROM notify_log n
          WHERE n.item_id = i.id AND n.type = 'low')"
);
$low_qty->execute([$user_id]);

// --- Expiry Alert: within 7 days ---
$expiry = $pdo->prepare(
  "SELECT i.id, i.name, '期限間近' AS type_jp, 'expiry' AS type
     FROM stock s
     JOIN items i ON s.item_id = i.id
    WHERE i.user_id = ?
      AND s.expiry_date IS NOT NULL
      AND DATEDIFF(s.expiry_date, CURDATE()) BETWEEN 0 AND 7
      AND NOT EXISTS (
          SELECT 1 FROM notify_log n
          WHERE n.item_id = i.id AND n.type = 'expiry')"
);
$expiry->execute([$user_id]);

// --- Combine all alerts ---
$alerts = array_merge($low_qty->fetchAll(), $expiry->fetchAll());

// --- Save to notify_log and return
$log = $pdo->prepare("INSERT INTO notify_log (item_id, type) VALUES (?, ?)");
foreach ($alerts as $a) {
    $log->execute([$a['id'], $a['type']]);
    $out[] = $a;
}

echo json_encode($out);
