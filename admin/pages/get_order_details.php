<?php
require_once '../../config.php';
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Order ID required']);
    exit;
}

$order_id = intval($_GET['id']);

// Log view action
$order_info = $conn->query("SELECT order_number FROM orders WHERE id = $order_id")->fetch_assoc();
if ($order_info) {
    logAudit($conn, 'view', 'orders', $order_id, "Viewed order details: {$order_info['order_number']}");
}

// Get order items
$stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

echo json_encode([
    'items' => $items
]);
