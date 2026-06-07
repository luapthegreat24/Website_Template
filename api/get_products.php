<?php
header('Content-Type: application/json');
require_once '../config.php';

try {
    $customer = getCustomerInfo();
    $userId = $customer['id'] ?? null;
    
    // Debug logging
    error_log("Get Products - User ID: " . ($userId ?? 'NULL'));
    
    // Build query to get products with category names, stock information, and favorite status
    $query = "
        SELECT 
            p.*,
            c.name as category_name,
            COALESCE(s.quantity, 0) as stock_quantity";
            
    if ($userId) {
        $query .= ",
            CASE WHEN fi.id IS NOT NULL THEN 1 ELSE 0 END as is_favorite";
    } else {
        $query .= ",
            0 as is_favorite";
    }
    
    $query .= "
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN stocks s ON p.id = s.product_id";
        
    if ($userId) {
        $query .= "
        LEFT JOIN (
            SELECT f.id, f.user_id 
            FROM favorites f 
            WHERE f.user_id = " . intval($userId) . "
        ) f ON 1=1
        LEFT JOIN favorite_items fi ON fi.favorite_id = f.id AND fi.product_id = p.id";
    }
    
    $query .= "
        WHERE (p.status = 'active' OR p.status IS NULL OR p.status = '')
        ORDER BY p.id DESC
    ";
    
    error_log("SQL Query: " . $query);
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Database query failed: " . $conn->error);
    }
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        // Ensure is_favorite is properly set
        if (!isset($row['is_favorite'])) {
            $row['is_favorite'] = 0;
        }
        $products[] = $row;
    }
    
    error_log("Products count: " . count($products) . ", Favorites in results: " . array_sum(array_column($products, 'is_favorite')));
    
    echo json_encode([
        'success' => true,
        'products' => $products,
        'count' => count($products)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
