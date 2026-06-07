<?php
require_once '../../config.php';
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['product_id'])) {
    echo json_encode([]);
    exit;
}

$product_id = intval($_GET['product_id']);

try {
    $stmt = $conn->prepare("SELECT spec_key, spec_value, display_order FROM product_specifications WHERE product_id = ? ORDER BY display_order ASC, id ASC");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $specifications = [];
    while ($row = $result->fetch_assoc()) {
        $specifications[] = [
            'spec_key' => $row['spec_key'],
            'spec_value' => $row['spec_value'],
            'display_order' => $row['display_order']
        ];
    }
    
    $stmt->close();
    echo json_encode($specifications);
} catch (Exception $e) {
    echo json_encode([]);
}
