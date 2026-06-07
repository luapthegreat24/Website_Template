<?php
require_once '../config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    // Validation
    if (empty($username) || empty($password) || empty($full_name) || empty($email)) {
        $response['message'] = 'Please fill in all required fields';
        echo json_encode($response);
        exit;
    }
    
    if ($password !== $confirm_password) {
        $response['message'] = 'Passwords do not match';
        echo json_encode($response);
        exit;
    }
    
    if (strlen($password) < 6) {
        $response['message'] = 'Password must be at least 6 characters long';
        echo json_encode($response);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Please enter a valid email address';
        echo json_encode($response);
        exit;
    }
    
    // Check if username already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $response['message'] = 'Username already exists';
        $stmt->close();
        echo json_encode($response);
        exit;
    }
    $stmt->close();
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $response['message'] = 'Email already exists';
        $stmt->close();
        echo json_encode($response);
        exit;
    }
    $stmt->close();
    
    // Hash password and create user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $role = 'customer';
    $status = 'active';
    
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $username, $hashed_password, $full_name, $email, $phone, $role, $status);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Log the registration
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, username, action, table_name, record_id, description) VALUES (?, ?, 'register', 'users', ?, 'Customer account created')");
        $log_stmt->bind_param("isi", $user_id, $username, $user_id);
        $log_stmt->execute();
        $log_stmt->close();
        
        // Auto login after successful registration
        $_SESSION['customer_id'] = $user_id;
        $_SESSION['customer_username'] = $username;
        $_SESSION['customer_name'] = $full_name;
        $_SESSION['customer_email'] = $email;
        
        $response['success'] = true;
        $response['message'] = 'Account created successfully';
        $response['user_name'] = $full_name;
        $response['redirect'] = 'index.php';
    } else {
        $response['message'] = 'Registration failed. Please try again.';
    }
    $stmt->close();
} else {
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>
