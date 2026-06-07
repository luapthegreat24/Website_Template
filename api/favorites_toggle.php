<?php
require_once '../config.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$productId = $input['product_id'] ?? null;

if (!$productId) {
    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
    exit;
}

$customer = getCustomerInfo();
$userId = $customer['id'] ?? null;
$sessionId = session_id();

// Debug logging
error_log("Favorites Toggle - User ID: " . ($userId ?? 'NULL') . ", Product ID: " . $productId);

// Check if user is logged in
if (!$userId) {
    echo json_encode([
        'success' => false, 
        'message' => 'Please login or signup to add favorites',
        'require_auth' => true
    ]);
    exit;
}

try {
    // Get or create favorites
    $stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $favorites = $result->fetch_assoc();
    
    error_log("Existing favorites record: " . ($favorites ? $favorites['id'] : 'NONE'));
    
    if (!$favorites) {
        // Create new favorites
        $stmt = $conn->prepare("INSERT INTO favorites (user_id) VALUES (?)");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $favoritesId = $conn->insert_id;
        error_log("Created new favorites record: " . $favoritesId);
    } else {
        $favoritesId = $favorites['id'];
    }
    
    // Check if product already in favorites
    $stmt = $conn->prepare("SELECT id FROM favorite_items WHERE favorite_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $favoritesId, $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $favoriteItem = $result->fetch_assoc();
    
    error_log("Favorite item exists: " . ($favoriteItem ? 'YES (ID: ' . $favoriteItem['id'] . ')' : 'NO'));
    
    if ($favoriteItem) {
        // Remove from favorites
        $stmt = $conn->prepare("DELETE FROM favorite_items WHERE id = ?");
        $stmt->bind_param("i", $favoriteItem['id']);
        $stmt->execute();
        
        error_log("Removed favorite item");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Removed from favorites',
            'is_favorite' => false
        ]);
    } else {
        // Add to favorites
        $stmt = $conn->prepare("INSERT INTO favorite_items (favorite_id, product_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $favoritesId, $productId);
        $stmt->execute();
        
        error_log("Added favorite item - Favorite ID: " . $favoritesId . ", Product ID: " . $productId);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Added to favorites',
            'is_favorite' => true
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
