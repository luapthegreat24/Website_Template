<?php
require_once '../../config.php';
requireLogin();

$message = '';
$error = '';

// Check for session message
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $customer_id = !empty($_POST['customer_id']) ? intval($_POST['customer_id']) : null;
                $customer_name = trim($_POST['customer_name']);
                $customer_email = trim($_POST['customer_email']);
                $customer_phone = trim($_POST['customer_phone']);
                $customer_address = trim($_POST['customer_address']);
                $payment_method = $_POST['payment_method'];
                $notes = trim($_POST['notes'] ?? '');
                $products = $_POST['products'] ?? [];
                
                // If customer_id is provided, fetch customer details from users table
                if ($customer_id) {
                    $stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id = ? AND role = 'customer'");
                    $stmt->bind_param("i", $customer_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($customer = $result->fetch_assoc()) {
                        $customer_name = $customer['full_name'];
                        if (empty($customer_email)) {
                            $customer_email = $customer['email'];
                        }
                        if (empty($customer_phone)) {
                            $customer_phone = $customer['phone'];
                        }
                    }
                    $stmt->close();
                }
                
                if (!empty($customer_name) && !empty($products)) {
                    $conn->begin_transaction();
                    try {
                        // Generate order number
                        $order_number = 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                        
                        // Calculate total
                        $total_amount = 0;
                        foreach ($products as $item) {
                            if (!empty($item['product_id']) && $item['quantity'] > 0) {
                                $total_amount += $item['price'] * $item['quantity'];
                            }
                        }
                        
                        // Insert order
                        $user_id = $_SESSION['user_id'];
                        $stmt = $conn->prepare("INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, customer_address, total_amount, payment_method, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("sssssdssi", $order_number, $customer_name, $customer_email, $customer_phone, $customer_address, $total_amount, $payment_method, $notes, $user_id);
                        $stmt->execute();
                        $order_id = $conn->insert_id;
                        $stmt->close();
                        
                        // Insert order items and update stock
                        foreach ($products as $item) {
                            if (!empty($item['product_id']) && $item['quantity'] > 0) {
                                $product_id = intval($item['product_id']);
                                $quantity = intval($item['quantity']);
                                $price = floatval($item['price']);
                                $subtotal = $price * $quantity;
                                
                                // Get product name
                                $stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
                                $stmt->bind_param("i", $product_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $product = $result->fetch_assoc();
                                $product_name = $product['name'];
                                $stmt->close();
                                
                                // Insert order item
                                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
                                $stmt->bind_param("iisidd", $order_id, $product_id, $product_name, $quantity, $price, $subtotal);
                                $stmt->execute();
                                $stmt->close();
                                
                                // Update stock (deduct)
                                $stmt = $conn->prepare("SELECT quantity FROM stocks WHERE product_id = ?");
                                $stmt->bind_param("i", $product_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $stock = $result->fetch_assoc();
                                $previous_qty = $stock['quantity'];
                                $new_qty = max(0, $previous_qty - $quantity);
                                $stmt->close();
                                
                                $stmt = $conn->prepare("UPDATE stocks SET quantity = ? WHERE product_id = ?");
                                $stmt->bind_param("ii", $new_qty, $product_id);
                                $stmt->execute();
                                $stmt->close();
                                
                                // Record stock movement
                                $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_quantity, new_quantity, notes, created_by) VALUES (?, 'out', ?, ?, ?, ?, ?)");
                                $movement_note = "Order: " . $order_number;
                                $stmt->bind_param("iiiisi", $product_id, $quantity, $previous_qty, $new_qty, $movement_note, $user_id);
                                $stmt->execute();
                                $stmt->close();
                            }
                        }
                        
                        $conn->commit();
                        logAudit($conn, 'create', 'orders', $order_id, "Created order: $order_number for $customer_name (Total: ₱" . number_format($total_amount, 2) . ")");
                        setSuccessToast('Order created successfully');
                        header('Location: orders.php');
                        exit;
                    } catch (Exception $e) {
                        $conn->rollback();
                        setErrorToast('Error creating order: ' . $e->getMessage());
                        header('Location: orders.php');
                        exit;
                    }
                } else {
                    $_SESSION['error'] = 'Customer name and at least one product are required';
                    header('Location: orders.php');
                    exit;
                }
                break;
                
            case 'update_status':
                $id = intval($_POST['id']);
                $status = $_POST['status'];
                $payment_status = $_POST['payment_status'];
                
                // Get order number for audit log
                $order_info = $conn->query("SELECT order_number FROM orders WHERE id = $id")->fetch_assoc();
                
                $stmt = $conn->prepare("UPDATE orders SET status = ?, payment_status = ? WHERE id = ?");
                $stmt->bind_param("ssi", $status, $payment_status, $id);
                
                if ($stmt->execute()) {
                    logAudit($conn, 'update', 'orders', $id, "Updated order {$order_info['order_number']} status to: $status, payment: $payment_status");
                    setSuccessToast('Order status updated successfully');
                } else {
                    setErrorToast('Error updating order status');
                }
                $stmt->close();
                header('Location: orders.php');
                exit;
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                // Get order info before deletion
                $order_info = $conn->query("SELECT order_number, customer_name, total_amount FROM orders WHERE id = $id")->fetch_assoc();
                
                $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    logAudit($conn, 'delete', 'orders', $id, "Deleted order: {$order_info['order_number']} ({$order_info['customer_name']}, ₱" . number_format($order_info['total_amount'], 2) . ")");
                    setSuccessToast('Order deleted successfully');
                } else {
                    setErrorToast('Error deleting order');
                }
                $stmt->close();
                header('Location: orders.php');
                exit;
                break;
        }
    }
}

// Pagination
$items_per_page = 15;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Filter and sort parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$payment_filter = isset($_GET['payment_status']) ? $_GET['payment_status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';

// Build WHERE clause
$where_conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $where_conditions[] = "o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($payment_filter)) {
    $where_conditions[] = "o.payment_status = ?";
    $params[] = $payment_filter;
    $types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Build ORDER BY clause
$order_clause = match($sort_by) {
    'date_asc' => 'ORDER BY o.created_at ASC',
    'date_desc' => 'ORDER BY o.created_at DESC',
    'amount_asc' => 'ORDER BY o.total_amount ASC',
    'amount_desc' => 'ORDER BY o.total_amount DESC',
    'customer_asc' => 'ORDER BY o.customer_name ASC',
    'customer_desc' => 'ORDER BY o.customer_name DESC',
    default => 'ORDER BY o.created_at DESC'
};

// Get total count
$count_query = "SELECT COUNT(*) as count FROM orders o $where_clause";
if (!empty($params)) {
    $stmt = $conn->prepare($count_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total_result = $stmt->get_result();
    $total_orders = $total_result->fetch_assoc()['count'];
    $stmt->close();
} else {
    $total_result = $conn->query($count_query);
    $total_orders = $total_result->fetch_assoc()['count'];
}
$total_pages = ceil($total_orders / $items_per_page);

// Get orders
$orders_query = "
    SELECT o.*, u.full_name as created_by_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o
    LEFT JOIN users u ON o.created_by = u.id
    $where_clause
    $order_clause
    LIMIT $items_per_page OFFSET $offset
";

if (!empty($params)) {
    $stmt = $conn->prepare($orders_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $orders = $stmt->get_result();
} else {
    $orders = $conn->query($orders_query);
}

// Get products for order form
$products = $conn->query("
    SELECT p.id, p.name, p.price, s.quantity
    FROM products p
    INNER JOIN stocks s ON p.id = s.product_id
    WHERE s.quantity > 0
    ORDER BY p.name
");

// Get customers for order form
$customers = $conn->query("
    SELECT id, full_name, email, phone, username
    FROM users
    WHERE role = 'customer' AND status = 'active'
    ORDER BY full_name
");

// Get order statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
        SUM(total_amount) as total_revenue,
        SUM(CASE WHEN payment_status = 'unpaid' THEN total_amount ELSE 0 END) as unpaid_amount
    FROM orders
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Admin App</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body.dot-texture-background {
            font-family: 'Inter', sans-serif;
            background-color: #000000;
            background-image: radial-gradient(circle, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 12px 12px;
        }
        .font-heading { font-family: 'Roboto Mono', monospace; }
        .content-card {
            background-color: rgba(15, 23, 42, 0.5);
            border: 1px solid rgba(51, 65, 85, 0.5);
            backdrop-filter: blur(8px);
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            animation: fade-in-up 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            opacity: 0;
            position: relative;
            overflow: hidden;
        }
        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.03), transparent);
            transition: left 0.5s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .content-card:hover::before {
            left: 100%;
        }
        .content-card:hover {
            transform: translateY(-6px) scale(1.01);
            background-color: rgba(15, 23, 42, 0.8);
            border-color: rgba(71, 85, 105, 0.8);
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.4);
        }
        .content-card:nth-child(1) { animation-delay: 0.08s; }
        .content-card:nth-child(2) { animation-delay: 0.16s; }
        .content-card:nth-child(3) { animation-delay: 0.24s; }
        .content-card:nth-child(4) { animation-delay: 0.32s; }
        .content-card:nth-child(5) { animation-delay: 0.4s; }
        .content-card:nth-child(6) { animation-delay: 0.48s; }
        @keyframes fade-in-up {
            from { 
                opacity: 0; 
                transform: translateY(30px) scale(0.95);
            }
            to { 
                opacity: 1; 
                transform: translateY(0) scale(1);
            }
        }
        button {
            transition: all 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }
        button:hover {
            transform: translateY(-2px);
        }
        button:active {
            transform: scale(0.95);
        }
    </style>
</head>
<body class="dot-texture-background text-slate-300">
    <?php include '../components/sidebar_enhanced.php'; ?>
    <?php include '../components/toast.php'; ?>
    
    <div class="lg:pl-[280px]">
        <header class="h-16 bg-slate-900/50 backdrop-blur-md border-b border-slate-700/50 px-6 flex items-center justify-between lg:hidden">
            <h1 class="font-heading text-xl font-bold text-white">Orders</h1>
            <button onclick="toggleSidebar()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </header>
        
        <main class="p-4 sm:p-6 md:p-8">
            <?php if ($message): ?>
                <div class="mb-6 p-4 bg-green-500/10 border border-green-500/20 rounded-lg">
                    <p class="text-green-400 font-medium"><?php echo htmlspecialchars($message); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 rounded-lg">
                    <p class="text-red-400 font-medium"><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>

            <header class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <h1 class="font-heading text-3xl md:text-4xl font-bold text-white">Orders</h1>
                            <span class="px-3 py-1 bg-blue-500/20 text-blue-400 text-sm font-bold rounded-full border border-blue-500/30">
                                <?php echo $total_orders; ?>
                            </span>
                        </div>
                        <p class="text-slate-400 text-sm md:text-base">Manage customer orders and sales</p>
                    </div>
                    <button onclick="showAddModal()" class="w-full md:w-auto px-4 py-2 md:px-6 md:py-3 bg-blue-500 hover:bg-blue-600 text-white text-sm md:text-base font-semibold rounded-xl transition-all duration-200 shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>New Order</span>
                    </button>
                </div>
                
                <!-- Search and Filter Bar -->
                <div class="flex flex-col md:flex-row gap-4 mb-6">
                    <div class="flex-1 relative">
                        <form method="GET" action="" class="flex gap-2">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by order number, customer name, or email..."
                                class="flex-1 px-4 py-3 pl-11 bg-slate-800/50 border border-slate-700/50 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <svg class="w-5 h-5 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <?php if (!empty($status_filter)): ?>
                                <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                            <?php endif; ?>
                            <?php if (!empty($payment_filter)): ?>
                                <input type="hidden" name="payment_status" value="<?php echo htmlspecialchars($payment_filter); ?>">
                            <?php endif; ?>
                            <?php if (!empty($sort_by)): ?>
                                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_by); ?>">
                            <?php endif; ?>
                            <button type="submit" class="px-6 py-3 bg-blue-500 hover:bg-blue-600 text-white font-medium rounded-xl transition-all">
                                Search
                            </button>
                            <?php if (!empty($search) || !empty($status_filter) || !empty($payment_filter)): ?>
                                <a href="orders.php" class="px-4 py-3 bg-slate-700/50 hover:bg-slate-600/50 text-white font-medium rounded-xl transition-all flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                    Clear
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <!-- Filters and Sort -->
                <div class="flex flex-col sm:flex-row gap-3 mb-6">
                    <div class="flex-1 flex flex-wrap gap-3">
                        <select onchange="window.location.href='?status='+this.value+'<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($payment_filter) ? '&payment_status='.$payment_filter : ''; ?><?php echo !empty($sort_by) ? '&sort='.$sort_by : ''; ?>'" 
                            class="px-4 py-2 bg-slate-800/50 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        
                        <select onchange="window.location.href='?payment_status='+this.value+'<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status='.$status_filter : ''; ?><?php echo !empty($sort_by) ? '&sort='.$sort_by : ''; ?>'"
                            class="px-4 py-2 bg-slate-800/50 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="">All Payments</option>
                            <option value="paid" <?php echo $payment_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="unpaid" <?php echo $payment_filter === 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                            <option value="refunded" <?php echo $payment_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                        
                        <select onchange="window.location.href='?sort='+this.value+'<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status='.$status_filter : ''; ?><?php echo !empty($payment_filter) ? '&payment_status='.$payment_filter : ''; ?>'"
                            class="px-4 py-2 bg-slate-800/50 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="date_desc" <?php echo $sort_by === 'date_desc' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="date_asc" <?php echo $sort_by === 'date_asc' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="amount_desc" <?php echo $sort_by === 'amount_desc' ? 'selected' : ''; ?>>Highest Amount</option>
                            <option value="amount_asc" <?php echo $sort_by === 'amount_asc' ? 'selected' : ''; ?>>Lowest Amount</option>
                            <option value="customer_asc" <?php echo $sort_by === 'customer_asc' ? 'selected' : ''; ?>>Customer A-Z</option>
                            <option value="customer_desc" <?php echo $sort_by === 'customer_desc' ? 'selected' : ''; ?>>Customer Z-A</option>
                        </select>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 md:gap-4 mb-6">
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Total Orders</span>
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-white"><?php echo number_format($stats['total_orders']); ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Pending</span>
                            <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-amber-400"><?php echo $stats['pending_orders']; ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Processing</span>
                            <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-purple-400"><?php echo $stats['processing_orders']; ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Completed</span>
                            <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-green-400"><?php echo $stats['completed_orders']; ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Total Revenue</span>
                            <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-xl font-bold text-white">₱<?php echo number_format($stats['total_revenue'], 2); ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Unpaid</span>
                            <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-xl font-bold text-red-400">₱<?php echo number_format($stats['unpaid_amount'], 2); ?></div>
                    </div>
                </div>
                
                <!-- Search Bar -->
                <div class="relative">
                    <input type="text" id="searchInput" placeholder="Search by order number, customer name..."
                        class="w-full pl-12 pr-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                    <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
            </header>
            
            <!-- Orders Table -->
            <div class="content-card rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-900/50 border-b border-slate-800/60">
                            <tr>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Order</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Customer</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Items</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Total</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Status</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Payment</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Date</th>
                                <th class="text-center p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60" id="ordersTableBody">
                            <?php while ($order = $orders->fetch_assoc()): ?>
                                <tr class="hover:bg-slate-900/30 transition-colors order-row" 
                                    data-order-number="<?php echo strtolower($order['order_number']); ?>"
                                    data-customer="<?php echo strtolower($order['customer_name']); ?>">
                                    <td class="p-4">
                                        <div>
                                            <p class="text-white font-semibold"><?php echo htmlspecialchars($order['order_number']); ?></p>
                                            <p class="text-xs text-slate-500"><?php echo htmlspecialchars($order['created_by_name'] ?? 'System'); ?></p>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div>
                                            <p class="text-white font-medium"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                                            <?php if ($order['customer_phone']): ?>
                                                <p class="text-xs text-slate-400"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <span class="text-white"><?php echo $order['item_count']; ?> items</span>
                                    </td>
                                    <td class="p-4">
                                        <span class="text-emerald-400 font-semibold">₱<?php echo number_format($order['total_amount'], 2); ?></span>
                                    </td>
                                    <td class="p-4">
                                        <?php
                                        $statusClass = '';
                                        switch ($order['status']) {
                                            case 'pending':
                                                $statusClass = 'bg-amber-500/10 text-amber-400 border-amber-500/20';
                                                break;
                                            case 'processing':
                                                $statusClass = 'bg-purple-500/10 text-purple-400 border-purple-500/20';
                                                break;
                                            case 'completed':
                                                $statusClass = 'bg-green-500/10 text-green-400 border-green-500/20';
                                                break;
                                            case 'cancelled':
                                                $statusClass = 'bg-red-500/10 text-red-400 border-red-500/20';
                                                break;
                                        }
                                        ?>
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-md border <?php echo $statusClass; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <?php
                                        $paymentClass = '';
                                        switch ($order['payment_status']) {
                                            case 'paid':
                                                $paymentClass = 'bg-green-500/10 text-green-400 border-green-500/20';
                                                break;
                                            case 'unpaid':
                                                $paymentClass = 'bg-red-500/10 text-red-400 border-red-500/20';
                                                break;
                                            case 'refunded':
                                                $paymentClass = 'bg-blue-500/10 text-blue-400 border-blue-500/20';
                                                break;
                                        }
                                        ?>
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-md border <?php echo $paymentClass; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span class="text-slate-400 text-sm"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <button onclick='viewOrder(<?php echo json_encode($order); ?>)' 
                                                class="p-1.5 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all"
                                                title="View details">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                            <button onclick='editOrder(<?php echo json_encode($order); ?>)' 
                                                class="p-1.5 bg-purple-500/20 hover:bg-purple-500/30 text-purple-400 rounded-lg transition-all"
                                                title="Update status">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            <button onclick="deleteOrder(<?php echo $order['id']; ?>, '<?php echo addslashes($order['order_number']); ?>')" 
                                                class="p-1.5 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all"
                                                title="Delete order">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Pagination -->
            <div class="mt-8 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="text-sm text-slate-400">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $items_per_page, $total_orders); ?> of <?php echo $total_orders; ?> orders
                </div>
                <?php if ($total_pages > 1): ?>
                <div class="flex items-center gap-2">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=<?php echo $current_page - 1; ?>" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                        </a>
                    <?php else: ?>
                        <span class="px-3 py-2 bg-slate-800/30 text-slate-600 rounded-lg cursor-not-allowed">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                        </span>
                    <?php endif; ?>
                    
                    <div class="flex gap-2">
                        <?php
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);
                        
                        if ($start_page > 1) {
                            echo '<a href="?page=1" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">1</a>';
                            if ($start_page > 2) {
                                echo '<span class="px-3 py-2 text-slate-500">...</span>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++) {
                            if ($i == $current_page) {
                                echo '<span class="px-3 py-2 bg-blue-500 text-white rounded-lg font-semibold">' . $i . '</span>';
                            } else {
                                echo '<a href="?page=' . $i . '" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">' . $i . '</a>';
                            }
                        }
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<span class="px-3 py-2 text-slate-500">...</span>';
                            }
                            echo '<a href="?page=' . $total_pages . '" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">' . $total_pages . '</a>';
                        }
                        ?>
                    </div>
                    
                    <?php if ($current_page < $total_pages): ?>
                        <a href="?page=<?php echo $current_page + 1; ?>" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </a>
                    <?php else: ?>
                        <span class="px-3 py-2 bg-slate-800/30 text-slate-600 rounded-lg cursor-not-allowed">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Add Order Modal -->
    <div id="addModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-3xl shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">New Order</h2>
                <button onclick="closeAddModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" action="" class="p-5 md:p-6">
                <input type="hidden" name="action" value="add">
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Select Customer</label>
                    <select id="customerSelect" onchange="fillCustomerDetails(this)"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        <option value="">-- Select a Customer or Enter Manually --</option>
                        <?php 
                        if ($customers->num_rows > 0):
                            $customers->data_seek(0);
                            while ($customer = $customers->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $customer['id']; ?>" 
                                    data-name="<?php echo htmlspecialchars($customer['full_name']); ?>"
                                    data-email="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>"
                                    data-phone="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>">
                                <?php echo htmlspecialchars($customer['full_name']); ?> (@<?php echo htmlspecialchars($customer['username']); ?>)
                            </option>
                        <?php 
                            endwhile;
                        endif; 
                        ?>
                    </select>
                    <input type="hidden" name="customer_id" id="customerId">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                    <div>
                        <label class="block text-sm font-semibold text-slate-300 mb-2">Customer Name *</label>
                        <input type="text" name="customer_name" id="customerName" required
                            class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-300 mb-2">Phone</label>
                        <input type="text" name="customer_phone" id="customerPhone"
                            class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-300 mb-2">Email</label>
                        <input type="email" name="customer_email" id="customerEmail"
                            class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-300 mb-2">Payment Method</label>
                        <select name="payment_method"
                            class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="gcash">GCash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                </div>
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Address</label>
                    <textarea name="customer_address" rows="2"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all resize-none"></textarea>
                </div>
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Notes</label>
                    <textarea name="notes" rows="2"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all resize-none"></textarea>
                </div>
                
                <div class="mb-5">
                    <div class="flex items-center justify-between mb-3">
                        <label class="block text-sm font-semibold text-slate-300">Products *</label>
                        <button type="button" onclick="addProductRow()" class="px-3 py-1.5 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 text-sm font-medium rounded-lg transition-all">
                            + Add Product
                        </button>
                    </div>
                    <div id="productRows" class="space-y-3">
                        <div class="product-row flex gap-3">
                            <select name="products[0][product_id]" onchange="updatePrice(this, 0)" required
                                class="flex-1 px-3 py-2 bg-slate-900/80 border border-slate-800/60 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                                <option value="">Select Product</option>
                                <?php 
                                $products->data_seek(0);
                                while ($product = $products->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $product['id']; ?>" 
                                            data-price="<?php echo $product['price']; ?>"
                                            data-stock="<?php echo $product['quantity']; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?> (Stock: <?php echo $product['quantity']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <input type="number" name="products[0][quantity]" placeholder="Qty" min="1" required
                                class="w-20 px-3 py-2 bg-slate-900/80 border border-slate-800/60 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <input type="number" name="products[0][price]" placeholder="Price" step="0.01" readonly
                                class="w-28 px-3 py-2 bg-slate-800/50 border border-slate-800/60 rounded-lg text-slate-400 text-sm">
                            <button type="button" onclick="removeProductRow(this)" class="p-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-3 pt-5 border-t border-slate-800/60">
                    <button type="button" onclick="closeAddModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30">
                        Create Order
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Order Modal -->
    <div id="viewModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-2xl shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Order Details</h2>
                <button onclick="closeViewModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <div id="viewModalContent" class="p-5 md:p-6">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>
    
    <!-- Edit Status Modal -->
    <div id="editModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Update Status</h2>
                <button onclick="closeEditModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" action="" class="p-5 md:p-6 space-y-5">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" id="editOrderId">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Order Status</label>
                    <select name="status" id="editStatus"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Payment Status</label>
                    <select name="payment_status" id="editPaymentStatus"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        <option value="unpaid">Unpaid</option>
                        <option value="paid">Paid</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>
                
                <div class="flex gap-3 pt-5 border-t border-slate-800/60">
                    <button type="button" onclick="closeEditModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Modal -->
    <div id="deleteModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Confirm Delete</h2>
                <button onclick="closeDeleteModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" action="" class="p-5 md:p-6">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteId">
                
                <p class="text-slate-300 mb-2">Are you sure you want to delete order:</p>
                <p class="text-white font-bold text-lg mb-6" id="deleteOrderNumber"></p>
                <p class="text-red-400 text-sm">This action cannot be undone.</p>
                
                <div class="flex gap-3 pt-5 border-t border-slate-800/60 mt-6">
                    <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-red-500/30">
                        Delete Order
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let productRowIndex = 1;
        
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase().trim();
            const rows = document.querySelectorAll('.order-row');
            
            rows.forEach(row => {
                const orderNumber = row.dataset.orderNumber || '';
                const customer = row.dataset.customer || '';
                
                const matches = orderNumber.includes(searchTerm) || customer.includes(searchTerm);
                row.style.display = matches || searchTerm === '' ? '' : 'none';
            });
        });
        
        // Modal functions
        function showAddModal() {
            const modal = document.getElementById('addModal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeAddModal() {
            const modal = document.getElementById('addModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
            document.querySelector('#addModal form').reset();
            document.getElementById('customerId').value = '';
            document.getElementById('customerSelect').value = '';
            document.getElementById('customerName').readOnly = false;
            productRowIndex = 1;
        }
        
        function fillCustomerDetails(select) {
            const option = select.options[select.selectedIndex];
            if (option.value) {
                document.getElementById('customerId').value = option.value;
                document.getElementById('customerName').value = option.dataset.name || '';
                document.getElementById('customerEmail').value = option.dataset.email || '';
                document.getElementById('customerPhone').value = option.dataset.phone || '';
                document.getElementById('customerName').readOnly = true;
            } else {
                document.getElementById('customerId').value = '';
                document.getElementById('customerName').value = '';
                document.getElementById('customerEmail').value = '';
                document.getElementById('customerPhone').value = '';
                document.getElementById('customerName').readOnly = false;
            }
        }
        
        function addProductRow() {
            const container = document.getElementById('productRows');
            const row = document.createElement('div');
            row.className = 'product-row flex gap-3';
            row.innerHTML = `
                <select name="products[${productRowIndex}][product_id]" onchange="updatePrice(this, ${productRowIndex})" required
                    class="flex-1 px-3 py-2 bg-slate-900/80 border border-slate-800/60 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                    <option value="">Select Product</option>
                    <?php 
                    $products->data_seek(0);
                    while ($product = $products->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $product['id']; ?>" 
                                data-price="<?php echo $product['price']; ?>"
                                data-stock="<?php echo $product['quantity']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?> (Stock: <?php echo $product['quantity']; ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
                <input type="number" name="products[${productRowIndex}][quantity]" placeholder="Qty" min="1" required
                    class="w-20 px-3 py-2 bg-slate-900/80 border border-slate-800/60 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                <input type="number" name="products[${productRowIndex}][price]" placeholder="Price" step="0.01" readonly
                    class="w-28 px-3 py-2 bg-slate-800/50 border border-slate-800/60 rounded-lg text-slate-400 text-sm">
                <button type="button" onclick="removeProductRow(this)" class="p-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            `;
            container.appendChild(row);
            productRowIndex++;
        }
        
        function removeProductRow(button) {
            const rows = document.querySelectorAll('.product-row');
            if (rows.length > 1) {
                button.closest('.product-row').remove();
            } else {
                alert('At least one product is required');
            }
        }
        
        function updatePrice(select, index) {
            const option = select.options[select.selectedIndex];
            const price = option.getAttribute('data-price');
            const priceInput = select.closest('.product-row').querySelector('input[name="products[' + index + '][price]"]');
            priceInput.value = price || '';
        }
        
        function viewOrder(order) {
            // Fetch order details
            fetch('get_order_details.php?id=' + order.id)
                .then(response => response.json())
                .then(data => {
                    let html = `
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs text-slate-500 uppercase tracking-wider">Order Number</label>
                                    <p class="text-white font-semibold">${order.order_number}</p>
                                </div>
                                <div>
                                    <label class="text-xs text-slate-500 uppercase tracking-wider">Date</label>
                                    <p class="text-white">${new Date(order.created_at).toLocaleDateString()}</p>
                                </div>
                                <div>
                                    <label class="text-xs text-slate-500 uppercase tracking-wider">Customer</label>
                                    <p class="text-white font-semibold">${order.customer_name}</p>
                                </div>
                                <div>
                                    <label class="text-xs text-slate-500 uppercase tracking-wider">Phone</label>
                                    <p class="text-white">${order.customer_phone || 'N/A'}</p>
                                </div>
                                <div class="col-span-2">
                                    <label class="text-xs text-slate-500 uppercase tracking-wider">Address</label>
                                    <p class="text-white">${order.customer_address || 'N/A'}</p>
                                </div>
                            </div>
                            
                            <div class="border-t border-slate-800/60 pt-4">
                                <h3 class="text-white font-semibold mb-3">Order Items</h3>
                                <div class="space-y-2">
                                    ${data.items.map(item => `
                                        <div class="flex justify-between items-center p-3 bg-slate-900/50 rounded-lg">
                                            <div>
                                                <p class="text-white font-medium">${item.product_name}</p>
                                                <p class="text-xs text-slate-400">₱${parseFloat(item.price).toFixed(2)} × ${item.quantity}</p>
                                            </div>
                                            <p class="text-emerald-400 font-semibold">₱${parseFloat(item.subtotal).toFixed(2)}</p>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                            
                            <div class="border-t border-slate-800/60 pt-4">
                                <div class="flex justify-between items-center">
                                    <span class="text-lg font-semibold text-white">Total Amount</span>
                                    <span class="text-2xl font-bold text-emerald-400">₱${parseFloat(order.total_amount).toFixed(2)}</span>
                                </div>
                            </div>
                        </div>
                    `;
                    document.getElementById('viewModalContent').innerHTML = html;
                    const modal = document.getElementById('viewModal');
                    modal.classList.remove('hidden');
                    modal.style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading order details');
                });
        }
        
        function closeViewModal() {
            const modal = document.getElementById('viewModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        
        function editOrder(order) {
            document.getElementById('editOrderId').value = order.id;
            document.getElementById('editStatus').value = order.status;
            document.getElementById('editPaymentStatus').value = order.payment_status;
            const modal = document.getElementById('editModal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeEditModal() {
            const modal = document.getElementById('editModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        
        function deleteOrder(id, orderNumber) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteOrderNumber').textContent = orderNumber;
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        
        // Close modals on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAddModal();
                closeViewModal();
                closeEditModal();
                closeDeleteModal();
            }
        });
    </script>
</body>
</html>
