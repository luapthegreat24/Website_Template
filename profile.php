<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: index.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];
$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $full_name = trim($_POST['full_name']);
                $email = trim($_POST['email']);
                $phone = trim($_POST['phone'] ?? '');
                
                // Check if email is already taken by another user
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->bind_param("si", $email, $customer_id);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) {
                    $error = "Email is already taken by another account";
                } else {
                    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $full_name, $email, $phone, $customer_id);
                    if ($stmt->execute()) {
                        $_SESSION['customer_name'] = $full_name;
                        $_SESSION['customer_email'] = $email;
                        $message = "Profile updated successfully!";
                    } else {
                        $error = "Failed to update profile";
                    }
                }
                $stmt->close();
                break;
                
            case 'change_password':
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                // Verify current password
                $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->bind_param("i", $customer_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                
                if (password_verify($current_password, $user['password'])) {
                    if ($new_password === $confirm_password) {
                        if (strlen($new_password) >= 6) {
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                            $stmt->bind_param("si", $hashed_password, $customer_id);
                            if ($stmt->execute()) {
                                $message = "Password changed successfully!";
                            } else {
                                $error = "Failed to change password";
                            }
                        } else {
                            $error = "New password must be at least 6 characters long";
                        }
                    } else {
                        $error = "New passwords do not match";
                    }
                } else {
                    $error = "Current password is incorrect";
                }
                $stmt->close();
                break;
        }
    }
}

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get order history
$orders = $conn->query("
    SELECT o.*, COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.created_by = $customer_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Bragie's</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #333333;
            border-radius: 6px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #000000;
        }
        
        body {
            font-family: "Inter", sans-serif;
            background: #ffffff;
            color: #000000;
            min-height: 100vh;
            line-height: 1.6;
            opacity: 0;
            animation: pageIn 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
        }

        @keyframes pageIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Hero Section */
        .hero-section {
            min-height: 40vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 160px 5% 20px;
        }

        @media (max-width: 968px) {
            .hero-section {
                padding: 120px 5% 20px;
            }
        }

        .hero-section::before {
            content: '';
            position: absolute;
            inset: -50%;
            width: 200%;
            height: 200%;
            background: transparent;
            animation: drift 25s ease-in-out infinite;
        }

        @keyframes drift {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(3%, -3%) rotate(3deg); }
            66% { transform: translate(-3%, 3%) rotate(-3deg); }
        }

        .hero-content {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 900px;
            animation: fadeInUp 0.8s ease-out;
        }

        .hero-badge {
            display: inline-flex;
            background: #f0f0f0;
            border: 2px solid #000000;
            padding: 0.6em 1.5em;
            font-size: 0.875rem;
            font-weight: 600;
            color: #000000;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }

        .hero-badge:hover {
            transform: translateY(-2px);
            background: #000000;
            color: #ffffff;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 6% 4rem;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        
        .profile-name {
            font-family: "Syne", sans-serif;
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 800;
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
            color: #000000;
            line-height: 1.1;
        }
        
        .profile-email {
            font-size: 1.1rem;
            color: #333333;
            font-weight: 300;
        }
        
        .tabs {
            display: flex;
            gap: 0;
            margin-bottom: 3rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .tab {
            padding: 1rem 1.5rem;
            background: none;
            border: none;
            font-size: 0.9rem;
            font-weight: 600;
            color: rgba(0, 0, 0, 0.4);
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            font-family: "Inter", sans-serif;
            letter-spacing: 0.02em;
        }
        
        .tab:hover {
            color: #000000;
        }
        
        .tab.active {
            color: #000000;
            border-bottom-color: #000000;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card {
            background: white;
            border-radius: 0;
            padding: 2rem 0;
            box-shadow: none;
            margin-bottom: 2rem;
            border: none;
        }
        
        .card-title {
            font-family: "Syne", sans-serif;
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 2rem;
            color: #000000;
            letter-spacing: -0.02em;
        }
        
        .form-group {
            margin-bottom: 2rem;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: rgba(0, 0, 0, 0.6);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 0;
            border: none;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 0;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: "Inter", sans-serif;
            background: transparent;
        }
        
        .form-input:focus {
            outline: none;
            border-bottom-color: #000000;
            background: transparent;
        }

        .form-input::placeholder {
            color: rgba(0, 0, 0, 0.3);
        }
        
        .btn {
            padding: 0.875rem 2rem;
            border: 1px solid #000000;
            border-radius: 0;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-block;
            font-family: "Inter", sans-serif;
            letter-spacing: 0.02em;
        }
        
        .btn-primary {
            background: #000000;
            color: white;
        }
        
        .btn-primary:hover {
            background: #ffffff;
            color: #000000;
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: #ffffff;
            color: #000000;
        }
        
        .btn-secondary:hover {
            background: #000000;
            color: #ffffff;
        }

        .logout-section {
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .btn-logout {
            background: transparent;
            color: rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(0, 0, 0, 0.2);
            padding: 0.75rem 2rem;
            font-weight: 500;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-logout:hover {
            background: #000000;
            color: #ffffff;
            border-color: #000000;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 0;
            margin-bottom: 2rem;
            font-weight: 500;
            border-left: 3px solid #000000;
            font-size: 0.9rem;
        }
        
        .alert-success {
            background: rgba(0, 0, 0, 0.02);
            color: #000000;
        }
        
        .alert-error {
            background: rgba(0, 0, 0, 0.02);
            color: #000000;
        }
        
        .order-item {
            padding: 1.5rem 0;
            border: none;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            margin-bottom: 0;
            transition: all 0.3s ease;
            background: transparent;
        }

        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-item:hover {
            background: rgba(0, 0, 0, 0.01);
            padding-left: 1rem;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .order-id {
            font-weight: 700;
            color: #000000;
            font-family: "Inter", sans-serif;
            font-size: 0.95rem;
            letter-spacing: 0.02em;
        }
        
        .order-status {
            padding: 0.25rem 0.75rem;
            border-radius: 0;
            font-size: 0.75rem;
            font-weight: 600;
            border: 1px solid rgba(0, 0, 0, 0.1);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: transparent;
            color: rgba(0, 0, 0, 0.6);
        }
        
        .status-processing {
            background: transparent;
            color: #000000;
        }
        
        .status-completed {
            background: #000000;
            color: #ffffff;
            border-color: #000000;
        }
        
        .order-details {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            color: rgba(0, 0, 0, 0.5);
            font-weight: 500;
        }

        .order-details strong {
            color: #000000;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(0, 0, 0, 0.3);
        }

        .empty-state h3 {
            font-family: "Syne", sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: rgba(0, 0, 0, 0.6);
        }

        .empty-state p {
            font-size: 0.9rem;
        }
        
        @media (max-width: 968px) {
            body {
                padding-top: 120px;
            }

            .container {
                padding: 3rem 5%;
            }

            .profile-header {
                margin-bottom: 3rem;
            }

            .profile-name {
                font-size: 1.75rem;
            }

            .tabs {
                justify-content: flex-start;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .tab {
                padding: 0.875rem 1.25rem;
                white-space: nowrap;
                font-size: 0.85rem;
            }

            .card {
                padding: 1.5rem 0;
            }

            .card-title {
                font-size: 1.25rem;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .order-item:hover {
                padding-left: 0.5rem;
            }
        }

        @media (max-width: 640px) {
            .profile-name {
                font-size: 1.5rem;
            }

            .profile-email {
                font-size: 0.85rem;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include 'customer_components/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <div class="hero-badge">Account Settings</div>
            <div class="profile-header">
                <h1 class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></h1>
                <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </div>
    </section>

    <div class="container">
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab active" onclick="switchTab('profile')">Profile Information</button>
            <button class="tab" onclick="switchTab('security')">Security</button>
            <button class="tab" onclick="switchTab('orders')">Order History</button>
        </div>
        
        <!-- Profile Tab -->
        <div id="profile-tab" class="tab-content active">
            <div class="card">
                <h2 class="card-title">Personal Information</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-input" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-input" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
        
        <!-- Security Tab -->
        <div id="security-tab" class="tab-content">
            <div class="card">
                <h2 class="card-title">Change Password</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-input" required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-input" required minlength="6">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
        </div>
        
        <!-- Orders Tab -->
        <div id="orders-tab" class="tab-content">
            <div class="card">
                <h2 class="card-title">Recent Orders</h2>
                
                <?php if ($orders->num_rows > 0): ?>
                    <?php while ($order = $orders->fetch_assoc()): ?>
                        <div class="order-item">
                            <div class="order-header">
                                <span class="order-id">Order #<?php echo $order['id']; ?></span>
                                <span class="order-status status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                            <div class="order-details">
                                <span><strong><?php echo $order['item_count']; ?></strong> item(s)</span>
                                <span><strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong></span>
                                <span><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>No Orders Yet</h3>
                        <p>Start shopping to see your order history here</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Logout Section -->
        <div class="logout-section">
            <a href="logout.php" class="btn btn-logout">Logout</a>
        </div>
    </div>
    
    <?php include 'customer_components/auth_modal.php'; ?>
    
    <script>
        function switchTab(tab) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active from all tab buttons
            document.querySelectorAll('.tab').forEach(button => {
                button.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tab + '-tab').classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
