<?php
require_once '../config.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$itemId = $input['item_id'] ?? null;
$quantity = $input['quantity'] ?? 1;

if (!$itemId) {
    echo json_encode(['success' => false, 'message' => 'Item ID is required']);
    exit;
}

try {
    // Verify cart ownership
    $customer = getCustomerInfo();
    $userId = $customer['id'] ?? null;
    $sessionId = session_id();
    
    if ($userId) {
        $stmt = $conn->prepare("
            SELECT ci.id, p.name, s.quantity as stock 
            FROM cart_items ci
            JOIN carts c ON ci.cart_id = c.id
            JOIN products p ON ci.product_id = p.id
            LEFT JOIN stocks s ON p.id = s.product_id
            WHERE ci.id = ? AND c.user_id = ?
        ");
        $stmt->bind_param("ii", $itemId, $userId);
    } else {
        $stmt = $conn->prepare("
            SELECT ci.id, p.name, s.quantity as stock 
            FROM cart_items ci
            JOIN carts c ON ci.cart_id = c.id
            JOIN products p ON ci.product_id = p.id
            LEFT JOIN stocks s ON p.id = s.product_id
            WHERE ci.id = ? AND c.session_id = ?
        ");
        $stmt->bind_param("is", $itemId, $sessionId);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    
    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Item not found']);
        exit;
    }
    
    if ($quantity > $item['stock']) {
        echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $quantity, $itemId);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Cart updated successfully']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error updating cart: ' . $e->getMessage()]);
}
