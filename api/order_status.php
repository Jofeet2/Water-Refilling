<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/functions/statusHelper.php';
require_once __DIR__ . '/config/dbconnect.php';

if (!isset($_SESSION['auth']) || empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Please log in to view order status.'
    ]);
    exit;
}

$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
if (!$orderId) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Invalid order ID provided.'
    ]);
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmt = $con->prepare('SELECT id, status, order_at, updated_at FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to prepare order lookup.'
    ]);
    exit;
}

$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => 'Order not found.'
    ]);
    exit;
}

$order = $result->fetch_assoc();
$normalizedStatus = normalize_order_status($order['status']);
$progressMeta = get_tracking_progress_meta($normalizedStatus);

$response = [
    'success' => true,
    'data' => [
        'order_id' => (int) $order['id'],
        'status' => $order['status'],
        'normalized_status' => $normalizedStatus,
        'order_at' => $order['order_at'],
        'updated_at' => $order['updated_at'],
        'progress' => [
            'percent' => $progressMeta['percent'],
            'step_index' => $progressMeta['step_index'],
            'class' => $progressMeta['class']
        ]
    ]
];

echo json_encode($response);
