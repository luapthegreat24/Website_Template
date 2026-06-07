<?php
require_once '../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $response['message'] = 'Please enter both username and password';
        echo json_encode($response);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT id, username, password, full_name, email, role, status FROM users WHERE username = ? AND role = 'customer'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        if ($user['status'] !== 'active') {
            $response['message'] = 'Your account is suspended or banned. Please contact support.';
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['customer_id'] = $user['id'];
            $_SESSION['customer_username'] = $user['username'];
            $_SESSION['customer_name'] = $user['full_name'];
            $_SESSION['customer_email'] = $user['email'];
            
            // Log successful login
            logAudit($conn, 'customer_login', 'users', $user['id'], 'Customer logged in successfully');
            
            $response['success'] = true;
            $response['message'] = 'Login successful';
            $response['user_name'] = $user['full_name'];
            $response['redirect'] = $_POST['redirect'] ?? 'index.php';
        } else {
            $response['message'] = 'Invalid username or password';
        }
    } else {
        $response['message'] = 'Invalid username or password';
    }
    $stmt->close();
} else {
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>
