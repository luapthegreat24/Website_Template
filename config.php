<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'u603114548_root');
define('DB_PASS', 'luapOmsim123');
define('DB_NAME', 'u603114548_admin_app');

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to check if user is logged in (admin)
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to redirect if not logged in (admin)
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: admin_login.php");
        exit();
    }
}

// Function to check if customer is logged in
function isCustomerLoggedIn() {
    return isset($_SESSION['customer_id']);
}

// Function to redirect if customer is not logged in
function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        $current_page = $_SERVER['REQUEST_URI'];
        header("Location: login.php?redirect=" . urlencode($current_page));
        exit();
    }
}

// Function to get customer info
function getCustomerInfo() {
    if (!isCustomerLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['customer_id'],
        'username' => $_SESSION['customer_username'] ?? '',
        'name' => $_SESSION['customer_name'] ?? '',
        'email' => $_SESSION['customer_email'] ?? ''
    ];
}

// Function to log audit trail
function logAudit($conn, $action, $table_name, $record_id = null, $description = '') {
    if (!isset($_SESSION['user_id'])) {
        return; // Don't log if no user session
    }
    
    $user_id = $_SESSION['user_id'];
    $username = $_SESSION['username'] ?? 'unknown';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, username, action, table_name, record_id, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssss", $user_id, $username, $action, $table_name, $record_id, $description, $ip_address, $user_agent);
    $stmt->execute();
    $stmt->close();
}

// Toast notification helper functions
function setToast($message, $type = 'info') {
    $_SESSION['toast_message'] = $message;
    $_SESSION['toast_type'] = $type;
}

function setSuccessToast($message) {
    setToast($message, 'success');
}

function setErrorToast($message) {
    setToast($message, 'error');
}

function setWarningToast($message) {
    setToast($message, 'warning');
}

function setInfoToast($message) {
    setToast($message, 'info');
}

// Function to handle database errors gracefully
function handleDatabaseError($exception, $context = '') {
    error_log("Database Error in $context: " . $exception->getMessage());
    
    $message = $exception->getMessage();
    
    // Check for common constraint violations
    if (strpos($message, 'foreign key constraint fails') !== false) {
        // Parse the table name from error message
        if (preg_match('/`([^`]+)`\.`([^`]+)`/', $message, $matches)) {
            $childTable = $matches[2];
            
            // Provide user-friendly messages based on table
            switch ($childTable) {
                case 'order_items':
                    return 'Cannot delete this product because it is associated with existing orders. Please remove it from orders first.';
                case 'products':
                    return 'Cannot delete this category because it has associated products. Please reassign or delete the products first.';
                case 'stock_movements':
                    return 'Cannot delete this product because it has stock movement history.';
                default:
                    return 'Cannot delete this record because it is referenced by other data in the system.';
            }
        }
        return 'Cannot delete this record because it is being used elsewhere in the system.';
    }
    
    // Check for duplicate entry errors
    if (strpos($message, 'Duplicate entry') !== false) {
        if (preg_match('/Duplicate entry \'([^\']+)\' for key \'([^\']+)\'/', $message, $matches)) {
            $value = $matches[1];
            $key = $matches[2];
            return 'A record with this ' . $key . ' already exists. Please use a different value.';
        }
        return 'This record already exists in the system.';
    }
    
    // Check for data too long errors
    if (strpos($message, 'Data too long') !== false) {
        return 'The data you entered is too long. Please shorten your input and try again.';
    }
    
    // Check for null constraint violations
    if (strpos($message, 'cannot be null') !== false) {
        return 'Required information is missing. Please fill in all required fields.';
    }
    
    // Generic database error
    return 'A database error occurred. Please try again or contact support if the problem persists.';
}
?>
