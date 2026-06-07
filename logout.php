<?php
require_once 'config.php';

// Log the logout action if customer is logged in
if (isset($_SESSION['customer_id'])) {
    $user_id = $_SESSION['customer_id'];
    $username = $_SESSION['customer_username'] ?? 'unknown';
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, username, action, table_name, record_id, description) VALUES (?, ?, 'customer_logout', 'users', ?, 'Customer logged out')");
    $stmt->bind_param("isi", $user_id, $username, $user_id);
    $stmt->execute();
    $stmt->close();
}

// Destroy all customer session data
unset($_SESSION['customer_id']);
unset($_SESSION['customer_username']);
unset($_SESSION['customer_name']);
unset($_SESSION['customer_email']);

// Redirect to index page
header("Location: index.php");
exit();
?>
