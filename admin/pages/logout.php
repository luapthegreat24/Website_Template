<?php
require_once '../../config.php';

// Log logout before destroying session
if (isset($_SESSION['user_id'])) {
    logAudit($conn, 'logout', 'users', $_SESSION['user_id'], 'User logged out');
}

// Destroy all session data
session_destroy();

// Redirect to login page
header("Location: ../../admin_login.php");
exit();
?>
