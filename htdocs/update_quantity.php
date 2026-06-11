<?php
require __DIR__ . '/config.php';
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['uid'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'ログインが必要です']);
    exit;
}

$user_id = (int)$_SESSION['uid'];
$item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
$quantity = isset($_POST['quantity']) ? (float)$_POST['quantity'] : null;

if ($item_id <= 0 || $quantity === null || $quantity < 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => '入力値が正しくありません']);
    exit;
}

try {
    // Confirm that this item belongs to the logged-in user.
    $check = $pdo->prepare('SELECT 1 FROM items WHERE id = ? AND user_id = ?');
    $check->execute([$item_id, $user_id]);

    if (!$check->fetchColumn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => '権限がありません']);
        exit;
    }

    $stmt = $pdo->prepare('UPDATE stock SET quantity = ? WHERE item_id = ?');
    $stmt->execute([$quantity, $item_id]);

    echo json_encode(['success' => true, 'quantity' => $quantity]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => APP_DEBUG ? $e->getMessage() : '更新に失敗しました']);
}
?>
