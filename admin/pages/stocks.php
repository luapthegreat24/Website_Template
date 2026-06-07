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
            case 'stock_in':
                $product_id = intval($_POST['product_id']);
                $quantity = intval($_POST['quantity']);
                $notes = trim($_POST['notes'] ?? '');
                
                if ($product_id > 0 && $quantity > 0) {
                    $conn->begin_transaction();
                    try {
                        // Get current stock
                        $stmt = $conn->prepare("SELECT quantity FROM stocks WHERE product_id = ?");
                        $stmt->bind_param("i", $product_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stock = $result->fetch_assoc();
                        $stmt->close();
                        
                        if (!$stock) {
                            throw new Exception("Stock record not found");
                        }
                        
                        $previous_qty = $stock['quantity'];
                        $new_qty = $previous_qty + $quantity;
                        
                        // Update stock
                        $stmt = $conn->prepare("UPDATE stocks SET quantity = ? WHERE product_id = ?");
                        $stmt->bind_param("ii", $new_qty, $product_id);
                        $stmt->execute();
                        $stmt->close();
                        
                        // Record movement
                        $user_id = $_SESSION['user_id'];
                        $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_quantity, new_quantity, notes, created_by) VALUES (?, 'in', ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iiiisi", $product_id, $quantity, $previous_qty, $new_qty, $notes, $user_id);
                        $stmt->execute();
                        $stmt->close();
                        
                        // Get product name for audit log
                        $product_name = $conn->query("SELECT name FROM products WHERE id = $product_id")->fetch_assoc()['name'];
                        logAudit($conn, 'create', 'stock_movements', $product_id, "Stock IN: Added $quantity units to $product_name (New total: $new_qty)");
                        
                        $conn->commit();
                        setSuccessToast('Stock added successfully');
                        header('Location: stocks.php');
                        exit;
                    } catch (Exception $e) {
                        $conn->rollback();
                        setErrorToast('Error adding stock: ' . $e->getMessage());
                        header('Location: stocks.php');
                        exit;
                    }
                } else {
                    $_SESSION['error'] = 'Invalid product or quantity';
                    header('Location: stocks.php');
                    exit;
                }
                break;
                
            case 'stock_out':
                $product_id = intval($_POST['product_id']);
                $quantity = intval($_POST['quantity']);
                $notes = trim($_POST['notes'] ?? '');
                
                if ($product_id > 0 && $quantity > 0) {
                    $conn->begin_transaction();
                    try {
                        // Get current stock
                        $stmt = $conn->prepare("SELECT quantity FROM stocks WHERE product_id = ?");
                        $stmt->bind_param("i", $product_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stock = $result->fetch_assoc();
                        $stmt->close();
                        
                        if (!$stock) {
                            throw new Exception("Stock record not found");
                        }
                        
                        $previous_qty = $stock['quantity'];
                        $new_qty = max(0, $previous_qty - $quantity);
                        
                        // Update stock
                        $stmt = $conn->prepare("UPDATE stocks SET quantity = ? WHERE product_id = ?");
                        $stmt->bind_param("ii", $new_qty, $product_id);
                        $stmt->execute();
                        $stmt->close();
                        
                        // Record movement
                        $user_id = $_SESSION['user_id'];
                        $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_quantity, new_quantity, notes, created_by) VALUES (?, 'out', ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iiiisi", $product_id, $quantity, $previous_qty, $new_qty, $notes, $user_id);
                        $stmt->execute();
                        $stmt->close();
                        
                        // Get product name for audit log
                        $product_name = $conn->query("SELECT name FROM products WHERE id = $product_id")->fetch_assoc()['name'];
                        logAudit($conn, 'create', 'stock_movements', $product_id, "Stock OUT: Removed $quantity units from $product_name (New total: $new_qty)");
                        
                        $conn->commit();
                        setSuccessToast('Stock deducted successfully');
                        header('Location: stocks.php');
                        exit;
                    } catch (Exception $e) {
                        $conn->rollback();
                        setErrorToast('Error deducting stock: ' . $e->getMessage());
                        header('Location: stocks.php');
                        exit;
                    }
                } else {
                    $_SESSION['error'] = 'Invalid product or quantity';
                    header('Location: stocks.php');
                    exit;
                }
                break;
                
            case 'adjust':
                $product_id = intval($_POST['product_id']);
                $new_quantity = intval($_POST['new_quantity']);
                $notes = trim($_POST['notes'] ?? '');
                
                if ($product_id > 0 && $new_quantity >= 0) {
                    $conn->begin_transaction();
                    try {
                        // Get current stock
                        $stmt = $conn->prepare("SELECT quantity FROM stocks WHERE product_id = ?");
                        $stmt->bind_param("i", $product_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stock = $result->fetch_assoc();
                        $stmt->close();
                        
                        if (!$stock) {
                            throw new Exception("Stock record not found");
                        }
                        
                        $previous_qty = $stock['quantity'];
                        $adjustment = $new_quantity - $previous_qty;
                        
                        // Update stock
                        $stmt = $conn->prepare("UPDATE stocks SET quantity = ? WHERE product_id = ?");
                        $stmt->bind_param("ii", $new_quantity, $product_id);
                        $stmt->execute();
                        $stmt->close();
                        
                        // Record movement
                        $user_id = $_SESSION['user_id'];
                        $stmt = $conn->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_quantity, new_quantity, notes, created_by) VALUES (?, 'adjustment', ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iiiisi", $product_id, abs($adjustment), $previous_qty, $new_quantity, $notes, $user_id);
                        $stmt->execute();
                        $stmt->close();
                        
                        $conn->commit();
                        $_SESSION['message'] = 'Stock adjusted successfully';
                        header('Location: stocks.php');
                        exit;
                    } catch (Exception $e) {
                        $conn->rollback();
                        $_SESSION['error'] = 'Error adjusting stock: ' . $e->getMessage();
                        header('Location: stocks.php');
                        exit;
                    }
                } else {
                    $_SESSION['error'] = 'Invalid product or quantity';
                    header('Location: stocks.php');
                    exit;
                }
                break;
                
            case 'edit_min_stock':
                $product_id = intval($_POST['product_id']);
                $new_min_quantity = intval($_POST['min_quantity']);
                
                if ($product_id > 0 && $new_min_quantity >= 0) {
                    try {
                        // Get current min stock for logging
                        $stmt = $conn->prepare("SELECT min_quantity FROM stocks WHERE product_id = ?");
                        $stmt->bind_param("i", $product_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $stock = $result->fetch_assoc();
                        $stmt->close();
                        
                        if (!$stock) {
                            throw new Exception("Stock record not found");
                        }
                        
                        $previous_min = $stock['min_quantity'];
                        
                        // Update minimum stock level
                        $stmt = $conn->prepare("UPDATE stocks SET min_quantity = ? WHERE product_id = ?");
                        $stmt->bind_param("ii", $new_min_quantity, $product_id);
                        $stmt->execute();
                        $stmt->close();
                        
                        // Log the change
                        $product_name = $conn->query("SELECT name FROM products WHERE id = $product_id")->fetch_assoc()['name'];
                        logAudit($conn, 'update', 'stocks', $product_id, "Minimum stock level updated for $product_name: $previous_min → $new_min_quantity");
                        
                        setSuccessToast('Minimum stock level updated successfully');
                        header('Location: stocks.php');
                        exit;
                    } catch (Exception $e) {
                        setErrorToast('Error updating minimum stock: ' . $e->getMessage());
                        header('Location: stocks.php');
                        exit;
                    }
                } else {
                    $_SESSION['error'] = 'Invalid product or minimum quantity';
                    header('Location: stocks.php');
                    exit;
                }
                break;
        }
    }
}

// Get categories for filter
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");

// Pagination
$items_per_page = 12;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Build query with filters
$where = [];
$params = [];
$types = '';

if (isset($_GET['category']) && $_GET['category'] != '') {
    $where[] = "p.category_id = ?";
    $params[] = intval($_GET['category']);
    $types .= 'i';
}

if (isset($_GET['stock_status']) && $_GET['stock_status'] != '') {
    switch ($_GET['stock_status']) {
        case 'low':
            $where[] = "s.quantity > 0 AND s.quantity <= s.min_quantity";
            break;
        case 'out':
            $where[] = "s.quantity = 0";
            break;
        case 'available':
            $where[] = "s.quantity > s.min_quantity";
            break;
    }
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM products p 
               INNER JOIN stocks s ON p.id = s.product_id 
               $whereClause";
if (!empty($params)) {
    $stmt = $conn->prepare($countQuery);
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $totalResult = $stmt->get_result();
    $total = $totalResult->fetch_assoc()['total'];
    $stmt->close();
} else {
    $total = $conn->query($countQuery)->fetch_assoc()['total'];
}

$total_pages = ceil($total / $items_per_page);

// Get products with stock info
$query = "
    SELECT p.*, c.name as category_name, s.quantity, s.min_quantity, s.last_updated
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    INNER JOIN stocks s ON p.id = s.product_id
    $whereClause
    ORDER BY p.name
    LIMIT ? OFFSET ?
";

if (!empty($params)) {
    $params[] = $items_per_page;
    $params[] = $offset;
    $types .= 'ii';
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $products = $stmt->get_result();
    $stmt->close();
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $items_per_page, $offset);
    $stmt->execute();
    $products = $stmt->get_result();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - Admin App</title>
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
        .content-card:hover::before { left: 100%; }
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
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        button { transition: all 0.3s cubic-bezier(0.22, 1, 0.36, 1); }
        button:hover { transform: translateY(-2px); }
        button:active { transform: scale(0.95); }
        .modal-backdrop {
            transition: opacity 0.3s cubic-bezier(0.22, 1, 0.36, 1);
            opacity: 0;
        }
        .modal-backdrop.show { opacity: 1; }
        .modal-content {
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            transform: translateY(30px) scale(0.95);
            opacity: 0;
        }
        .modal-backdrop.show .modal-content {
            transform: translateY(0) scale(1);
            opacity: 1;
        }
        .modal-content::-webkit-scrollbar { width: 8px; }
        .modal-content::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.3);
            border-radius: 10px;
        }
        .modal-content::-webkit-scrollbar-thumb {
            background: rgba(71, 85, 105, 0.5);
            border-radius: 10px;
            border: 2px solid rgba(15, 23, 42, 0.3);
        }
        .list-view-content { display: none; }
        .card-view-content.hidden,
        .list-view-content.hidden { display: none !important; }
        .list-view-content:not(.hidden) { display: block; }
        .filter-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: rgba(59, 130, 246, 0.15);
            color: rgb(96, 165, 250);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.2s;
        }
        .filter-badge:hover {
            background: rgba(59, 130, 246, 0.25);
        }
        .filter-badge button {
            padding: 0;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.2);
            color: rgb(96, 165, 250);
            font-size: 16px;
            line-height: 1;
            transition: all 0.2s;
        }
        .filter-badge button:hover {
            background: rgba(239, 68, 68, 0.3);
            color: rgb(248, 113, 113);
            transform: scale(1.1);
        }
        .filter-count {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 20px;
            height: 20px;
            background: rgb(59, 130, 246);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.4);
        }
    </style>
</head>
<body class="dot-texture-background text-slate-300">
    <?php include '../components/sidebar_enhanced.php'; ?>
    <?php include '../components/toast.php'; ?>
    
    <div class="lg:pl-[280px]">
        <header class="h-16 bg-slate-900/50 backdrop-blur-md border-b border-slate-700/50 px-6 flex items-center justify-between lg:hidden">
            <h1 class="font-heading text-xl font-bold text-white">Inventory</h1>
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
                            <h1 class="font-heading text-3xl md:text-4xl font-bold text-white">Inventory Management</h1>
                            <span class="px-3 py-1 bg-blue-500/20 text-blue-400 text-sm font-bold rounded-full border border-blue-500/30">
                                <?php echo $products->num_rows; ?>
                            </span>
                        </div>
                        <p class="text-slate-400 text-sm md:text-base">Manage stock levels and track inventory movements</p>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <?php
                $products->data_seek(0);
                $totalStock = 0;
                $lowStockCount = 0;
                $outOfStockCount = 0;
                $totalValue = 0;
                while ($p = $products->fetch_assoc()) {
                    $totalStock += $p['quantity'];
                    if ($p['quantity'] == 0) $outOfStockCount++;
                    elseif ($p['quantity'] <= $p['min_quantity']) $lowStockCount++;
                    $totalValue += ($p['selling_price'] * $p['quantity']);
                }
                $products->data_seek(0);
                ?>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-6">
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Total Items</span>
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-white"><?php echo number_format($totalStock); ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Total Value</span>
                            <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-white">₱<?php echo number_format($totalValue, 2); ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl cursor-pointer hover:ring-2 hover:ring-amber-500/30" onclick="filterByStatus('low')">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Low Stock</span>
                            <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-amber-400"><?php echo $lowStockCount; ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl cursor-pointer hover:ring-2 hover:ring-red-500/30" onclick="filterByStatus('out')">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Out of Stock</span>
                            <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-red-400"><?php echo $outOfStockCount; ?></div>
                    </div>
                </div>
                
                <!-- Recent Stock Movements Card -->
                <?php
                $recentMovements = $conn->query("
                    SELECT sm.*, p.name as product_name, u.full_name as user_name
                    FROM stock_movements sm
                    INNER JOIN products p ON sm.product_id = p.id
                    LEFT JOIN users u ON sm.created_by = u.id
                    ORDER BY sm.created_at DESC
                    LIMIT 8
                ");
                ?>
                <div class="content-card p-4 md:p-6 rounded-xl mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-bold text-white">Recent Movements</h2>
                        <span class="text-xs text-slate-500">Last 8</span>
                    </div>
                    
                    <div class="space-y-2">
                        <?php if ($recentMovements->num_rows > 0): ?>
                            <?php while ($movement = $recentMovements->fetch_assoc()): ?>
                                <?php
                                $isIn = $movement['movement_type'] === 'in';
                                $isOut = $movement['movement_type'] === 'out';
                                $colorClass = $isIn ? 'text-green-400' : ($isOut ? 'text-red-400' : 'text-blue-400');
                                $bgClass = $isIn ? 'bg-green-500/10' : ($isOut ? 'bg-red-500/10' : 'bg-blue-500/10');
                                ?>
                                <div class="flex items-center justify-between p-3 bg-slate-900/30 rounded-lg hover:bg-slate-900/50 transition-all">
                                    <div class="flex items-center gap-3 flex-1 min-w-0">
                                        <div class="w-8 h-8 rounded-full <?php echo $bgClass; ?> flex items-center justify-center flex-shrink-0">
                                            <span class="<?php echo $colorClass; ?> font-bold text-sm">
                                                <?php echo $isOut ? '−' : '+'; ?><?php echo $movement['quantity']; ?>
                                            </span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm text-white font-medium truncate"><?php echo htmlspecialchars($movement['product_name']); ?></p>
                                            <p class="text-xs text-slate-500">
                                                <?php echo date('M d, h:i A', strtotime($movement['created_at'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right flex-shrink-0 ml-3">
                                        <p class="text-xs text-slate-500"><?php echo $movement['previous_quantity']; ?> → <?php echo $movement['new_quantity']; ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <svg class="w-10 h-10 text-slate-700 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                                <p class="text-slate-500 text-sm">No movements yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Search and Filter Bar -->
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <input type="text" id="searchInput" placeholder="Search by product name or category..."
                            class="w-full pl-12 pr-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    
                    <div class="flex gap-2">
                        <div class="relative">
                            <button id="filterBtn" onclick="toggleFilter()" class="px-4 py-3 bg-slate-800/50 border border-slate-700/50 rounded-xl text-white hover:bg-slate-700/50 transition-all flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                                </svg>
                                <span class="hidden sm:inline">Filter</span>
                            </button>
                            <span id="filterCount" class="filter-count hidden">0</span>
                        </div>
                        
                        <div class="flex gap-2 bg-slate-800/50 border border-slate-700/50 rounded-xl p-1">
                            <button id="gridViewBtn" onclick="switchView('grid')" class="p-2 rounded-lg bg-blue-500/20 text-blue-400 transition-all">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                                </svg>
                            </button>
                            <button id="listViewBtn" onclick="switchView('list')" class="p-2 rounded-lg hover:bg-slate-700/50 text-slate-400 transition-all">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Active Filters Display -->
            <div id="activeFilters" class="hidden mb-4 p-4 bg-slate-800/30 border border-slate-700/50 rounded-xl backdrop-blur-sm">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        <span class="text-sm text-slate-400 font-semibold">Active Filters:</span>
                    </div>
                    <div id="filterBadges" class="flex flex-wrap gap-2 flex-1"></div>
                    <button onclick="clearAllFilters()" class="px-3 py-1.5 text-sm bg-slate-700/50 hover:bg-slate-600/50 text-slate-300 hover:text-white rounded-lg transition-all font-medium">
                        Clear All
                    </button>
                </div>
            </div>
            
            <!-- Filter Menu -->
            <div id="filterMenu" class="hidden fixed inset-0 md:inset-auto md:absolute md:right-8 md:top-48 md:w-72 bg-black/50 md:bg-transparent z-50 flex items-end md:items-start justify-center md:justify-end">
                <div class="w-full md:w-72 bg-slate-900/98 md:border border-slate-700/50 rounded-t-2xl md:rounded-xl shadow-2xl backdrop-blur-xl max-h-[85vh] overflow-y-auto">
                    <div class="sticky top-0 bg-slate-900/98 backdrop-blur-xl border-b border-slate-700/50 p-4 flex items-center justify-between">
                        <h2 class="text-lg font-bold text-white">Filters</h2>
                        <button onclick="toggleFilter()" class="p-2 hover:bg-slate-800/50 rounded-lg transition-colors">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    
                    <div class="p-4">
                        <div class="mb-4">
                            <label class="text-xs text-slate-400 mb-2 block font-medium">Category</label>
                            <select id="categoryFilter" onchange="filterItems()" class="w-full px-3 py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                <option value="all">All Categories</option>
                                <?php 
                                $categories->data_seek(0);
                                while ($cat = $categories->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="text-xs text-slate-400 mb-2 block font-medium">Stock Status</label>
                            <select id="stockFilter" onchange="filterItems()" class="w-full px-3 py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                <option value="all">All Stock Levels</option>
                                <option value="available">Available</option>
                                <option value="low">Low Stock</option>
                                <option value="out">Out of Stock</option>
                            </select>
                        </div>

                        <div class="flex gap-3 pt-4 border-t border-slate-700/50">
                            <button onclick="clearFilters()" class="flex-1 px-3 py-2 bg-slate-800/70 hover:bg-slate-700/70 text-slate-300 text-sm font-medium rounded-lg transition-all">
                                Clear
                            </button>
                            <button onclick="toggleFilter()" class="flex-1 px-3 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-medium rounded-lg transition-all shadow-lg shadow-blue-500/30">
                                Apply
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Inventory Grid -->
            <div id="inventoryGrid" class="grid grid-cols-2 lg:grid-cols-3 gap-3 md:gap-6">
                <?php 
                $products->data_seek(0);
                while ($product = $products->fetch_assoc()): 
                    $isLowStock = $product['quantity'] <= $product['min_quantity'];
                    $isOutOfStock = $product['quantity'] == 0;
                ?>
                    <div class="content-card p-4 md:p-6 rounded-xl inventory-item cursor-pointer hover:ring-2 hover:ring-blue-500/30 transition-all" 
                         data-name="<?php echo strtolower($product['name']); ?>" 
                         data-category="<?php echo $product['category_id'] ?? 0; ?>"
                         data-stock="<?php echo $product['quantity']; ?>"
                         data-stock-status="<?php echo $isOutOfStock ? 'out' : ($isLowStock ? 'low' : 'available'); ?>"
                         onclick="showStockDetails(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                        
                        <div class="card-view-content flex flex-col h-full">
                            <!-- Product Image with Stock Badge -->
                            <div class="relative mb-3 md:mb-4">
                                <?php if (!empty($product['main_image']) && file_exists('../../uploads/products/' . $product['main_image'])): ?>
                                    <div class="rounded-lg overflow-hidden bg-slate-900/50 border border-slate-800/60 relative group">
                                        <img src="../../uploads/products/<?php echo htmlspecialchars($product['main_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="w-full h-32 md:h-40 object-cover transition-transform group-hover:scale-105 duration-500">
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                    </div>
                                <?php else: ?>
                                    <div class="rounded-lg overflow-hidden bg-slate-900/50 border border-slate-800/60 flex items-center justify-center h-32 md:h-40">
                                        <svg class="w-12 h-12 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Stock Status Badge -->
                                <div class="absolute top-2 right-2 px-2 py-1 rounded-lg backdrop-blur-md <?php echo $isOutOfStock ? 'bg-red-500/90 text-white' : ($isLowStock ? 'bg-amber-500/90 text-white' : 'bg-green-500/90 text-white'); ?> text-xs font-bold shadow-lg">
                                    <?php echo $isOutOfStock ? 'OUT' : ($isLowStock ? 'LOW' : 'OK'); ?>
                                </div>
                            </div>
                            
                            <!-- Product Info -->
                            <div class="mb-3 flex-1">
                                <div class="flex items-start justify-between gap-2 mb-1">
                                    <h3 class="text-sm md:text-base font-bold text-white line-clamp-2 leading-tight"><?php echo htmlspecialchars($product['name']); ?></h3>
                                </div>
                                
                                <div class="flex items-center gap-2 mb-2">
                                    <?php if (!empty($product['brand'])): ?>
                                        <span class="px-2 py-0.5 bg-slate-800/50 text-slate-400 text-xs rounded border border-slate-700/30"><?php echo htmlspecialchars($product['brand']); ?></span>
                                    <?php endif; ?>
                                    <?php if ($product['category_name']): ?>
                                        <span class="px-2 py-0.5 bg-blue-500/10 text-blue-400 text-xs rounded border border-blue-500/20"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Stock Information Grid -->
                            <div class="space-y-2 mb-3">
                                <!-- Stock Level with Progress Bar -->
                                <div class="bg-slate-900/50 p-2.5 rounded-lg border border-slate-800/50">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-xs text-slate-400 font-medium">Stock Level</span>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-lg font-bold <?php echo $isOutOfStock ? 'text-red-400' : ($isLowStock ? 'text-amber-400' : 'text-green-400'); ?>">
                                                <?php echo $product['quantity']; ?>
                                            </span>
                                            <span class="text-xs text-slate-500">/</span>
                                            <span class="text-xs text-slate-500">min: <?php echo $product['min_quantity']; ?></span>
                                        </div>
                                    </div>
                                    <?php 
                                    $stockPercentage = $product['min_quantity'] > 0 ? min(100, ($product['quantity'] / $product['min_quantity']) * 100) : 100;
                                    $barColor = $isOutOfStock ? 'bg-red-500' : ($isLowStock ? 'bg-amber-500' : 'bg-green-500');
                                    ?>
                                    <div class="w-full bg-slate-800/50 rounded-full h-1.5 overflow-hidden">
                                        <div class="<?php echo $barColor; ?> h-full rounded-full transition-all duration-500" style="width: <?php echo $stockPercentage; ?>%"></div>
                                    </div>
                                </div>
                                
                                <!-- Value & Price Info -->
                                <div class="space-y-2">
                                    <div class="bg-slate-900/50 p-2 rounded-lg border border-slate-800/50">
                                        <div class="text-[10px] md:text-xs text-slate-400 mb-0.5">Unit Price</div>
                                        <div class="text-xs md:text-sm font-bold text-white truncate">₱<?php echo number_format($product['selling_price'], 2); ?></div>
                                    </div>
                                    <div class="bg-slate-900/50 p-2 rounded-lg border border-slate-800/50">
                                        <div class="text-[10px] md:text-xs text-slate-400 mb-0.5">Stock Value</div>
                                        <div class="text-xs md:text-sm font-bold text-blue-400 truncate">₱<?php echo number_format($product['selling_price'] * $product['quantity'], 2); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="grid grid-cols-4 gap-2">
                                <button onclick="event.stopPropagation(); stockIn(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                    class="px-2 py-2.5 bg-green-500/20 hover:bg-green-500/30 text-green-400 rounded-lg transition-all text-xs font-medium border border-green-500/20 hover:border-green-500/40 group relative flex items-center justify-center gap-1"
                                    title="Add stock">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span class="hidden sm:inline">In</span>
                                </button>
                                <button onclick="event.stopPropagation(); stockOut(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                    class="px-2 py-2.5 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all text-xs font-medium border border-red-500/20 hover:border-red-500/40 group relative flex items-center justify-center gap-1"
                                    title="Remove stock">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Out</span>
                                </button>
                                <button onclick="event.stopPropagation(); adjustStock(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                    class="px-2 py-2.5 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all text-xs font-medium border border-blue-500/20 hover:border-blue-500/40 group relative flex items-center justify-center gap-1"
                                    title="Adjust stock">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Set</span>
                                </button>
                                <button onclick="event.stopPropagation(); editMinStock(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                    class="px-2 py-2.5 bg-amber-500/20 hover:bg-amber-500/30 text-amber-400 rounded-lg transition-all text-xs font-medium border border-amber-500/20 hover:border-amber-500/40 group relative flex items-center justify-center gap-1"
                                    title="Edit minimum stock level">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3v.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                    </svg>
                                    <span class="hidden sm:inline">Min</span>
                                </button>
                            </div>
                        </div>
                        
                        <div class="list-view-content">
                            <div class="flex items-center gap-4 md:gap-6">
                                <!-- Product Image with Status Badge -->
                                <?php if (!empty($product['main_image']) && file_exists('../../uploads/products/' . $product['main_image'])): ?>
                                    <div class="relative w-24 h-24 md:w-28 md:h-28 rounded-xl overflow-hidden bg-slate-900/50 border border-slate-800/60 flex-shrink-0 group shadow-xl">
                                        <img src="../../uploads/products/<?php echo htmlspecialchars($product['main_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="w-full h-full object-cover transition-transform group-hover:scale-110 duration-500">
                                        <div class="absolute inset-0 bg-gradient-to-br from-transparent via-transparent to-black/30"></div>
                                        <div class="absolute top-2 right-2 px-2.5 py-1 rounded-lg backdrop-blur-xl <?php echo $isOutOfStock ? 'bg-red-500/95 shadow-lg shadow-red-500/50' : ($isLowStock ? 'bg-amber-500/95 shadow-lg shadow-amber-500/50' : 'bg-green-500/95 shadow-lg shadow-green-500/50'); ?> text-white text-xs font-bold border border-white/20">
                                            <?php echo $isOutOfStock ? 'OUT' : ($isLowStock ? 'LOW' : 'OK'); ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="w-24 h-24 md:w-28 md:h-28 rounded-xl bg-gradient-to-br from-slate-900/80 to-slate-800/50 border border-slate-800/60 flex items-center justify-center flex-shrink-0 shadow-xl">
                                        <svg class="w-12 h-12 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Product Info & Metrics -->
                                <div class="flex-1 min-w-0 grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
                                    <!-- Left: Product Details -->
                                    <div class="md:col-span-1">
                                        <h3 class="text-lg font-bold text-white mb-2 leading-tight line-clamp-1 hover:text-blue-400 transition-colors cursor-pointer">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </h3>
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <?php if (!empty($product['brand'])): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-800/60 text-slate-300 text-xs rounded-lg border border-slate-700/40 font-medium">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                                    </svg>
                                                    <?php echo htmlspecialchars($product['brand']); ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($product['category_name']): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-500/15 text-blue-400 text-xs rounded-lg border border-blue-500/30 font-medium">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                                    </svg>
                                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>                                    <!-- Middle: Stock Level -->
                                    <div class="md:col-span-1 flex flex-col gap-2">
                                        <div class="flex items-baseline gap-2">
                                            <span class="text-xs text-slate-400 font-medium">Stock:</span>
                                            <span class="text-3xl font-bold <?php echo $isOutOfStock ? 'text-red-400' : ($isLowStock ? 'text-amber-400' : 'text-green-400'); ?>">
                                                <?php echo $product['quantity']; ?>
                                            </span>
                                            <span class="text-sm text-slate-500">/ <?php echo $product['min_quantity']; ?> min</span>
                                        </div>
                                        <?php 
                                        $stockPercentage = $product['min_quantity'] > 0 ? min(100, ($product['quantity'] / $product['min_quantity']) * 100) : 100;
                                        $barColor = $isOutOfStock ? 'bg-red-500' : ($isLowStock ? 'bg-amber-500' : 'bg-green-500');
                                        $barGlow = $isOutOfStock ? 'shadow-red-500/50' : ($isLowStock ? 'shadow-amber-500/50' : 'shadow-green-500/50');
                                        ?>
                                        <div class="w-full max-w-xs bg-slate-800/60 rounded-full h-2.5 overflow-hidden border border-slate-700/30">
                                            <div class="<?php echo $barColor; ?> h-full rounded-full transition-all duration-500 shadow-lg <?php echo $barGlow; ?>" style="width: <?php echo $stockPercentage; ?>%"></div>
                                        </div>
                                        <span class="text-xs text-slate-500 font-medium"><?php echo round($stockPercentage); ?>% of minimum level</span>
                                    </div>
                                    
                                    <!-- Right: Action Buttons -->
                                    <div class="md:col-span-1 flex justify-end gap-2">
                                        <button onclick="event.stopPropagation(); stockIn(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                            class="flex-1 md:flex-none px-3 py-2.5 bg-green-500/20 hover:bg-green-500/30 text-green-400 rounded-lg transition-all border border-green-500/30 hover:border-green-500/50 flex items-center justify-center gap-2 shadow-lg hover:shadow-green-500/20 group font-medium text-sm"
                                            title="Add stock">
                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                            </svg>
                                        </button>
                                        <button onclick="event.stopPropagation(); stockOut(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                            class="flex-1 md:flex-none px-3 py-2.5 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all border border-red-500/30 hover:border-red-500/50 flex items-center justify-center gap-2 shadow-lg hover:shadow-red-500/20 group font-medium text-sm"
                                            title="Remove stock">
                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                                            </svg>
                                        </button>
                                        <button onclick="event.stopPropagation(); adjustStock(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                            class="flex-1 md:flex-none px-3 py-2.5 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all border border-blue-500/30 hover:border-blue-500/50 flex items-center justify-center gap-2 shadow-lg hover:shadow-blue-500/20 group font-medium text-sm"
                                            title="Adjust stock">
                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </button>
                                        <button onclick="event.stopPropagation(); editMinStock(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                            class="flex-1 md:flex-none px-3 py-2.5 bg-amber-500/20 hover:bg-amber-500/30 text-amber-400 rounded-lg transition-all border border-amber-500/30 hover:border-amber-500/50 flex items-center justify-center gap-2 shadow-lg hover:shadow-amber-500/20 group font-medium text-sm"
                                            title="Edit minimum stock level">
                                            <svg class="w-4 h-4 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3v.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php if ($products->num_rows == 0): ?>
                <div class="content-card p-12 rounded-xl text-center">
                    <div class="w-20 h-20 mx-auto mb-4 bg-slate-800/50 rounded-full flex items-center justify-center">
                        <svg class="w-10 h-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">No Inventory Items</h3>
                    <p class="text-slate-400">No products found with current filters</p>
                </div>
            <?php endif; ?>
            
            <!-- Pagination -->
            <div class="mt-8 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="text-sm text-slate-400">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $items_per_page, $total); ?> of <?php echo $total; ?> items
                </div>
                <?php if ($total_pages > 1): ?>
                <div class="flex items-center gap-2">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=<?php echo $current_page - 1; ?><?php echo isset($_GET['category']) ? '&category=' . $_GET['category'] : ''; ?><?php echo isset($_GET['stock_status']) ? '&stock_status=' . $_GET['stock_status'] : ''; ?>" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">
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
                            echo '<a href="?page=1' . (isset($_GET['category']) ? '&category=' . $_GET['category'] : '') . (isset($_GET['stock_status']) ? '&stock_status=' . $_GET['stock_status'] : '') . '" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">1</a>';
                            if ($start_page > 2) {
                                echo '<span class="px-3 py-2 text-slate-500">...</span>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++) {
                            if ($i == $current_page) {
                                echo '<span class="px-3 py-2 bg-blue-500 text-white rounded-lg font-semibold">' . $i . '</span>';
                            } else {
                                echo '<a href="?page=' . $i . (isset($_GET['category']) ? '&category=' . $_GET['category'] : '') . (isset($_GET['stock_status']) ? '&stock_status=' . $_GET['stock_status'] : '') . '" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">' . $i . '</a>';
                            }
                        }
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<span class="px-3 py-2 text-slate-500">...</span>';
                            }
                            echo '<a href="?page=' . $total_pages . (isset($_GET['category']) ? '&category=' . $_GET['category'] : '') . (isset($_GET['stock_status']) ? '&stock_status=' . $_GET['stock_status'] : '') . '" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">' . $total_pages . '</a>';
                        }
                        ?>
                    </div>
                    
                    <?php if ($current_page < $total_pages): ?>
                        <a href="?page=<?php echo $current_page + 1; ?><?php echo isset($_GET['category']) ? '&category=' . $_GET['category'] : ''; ?><?php echo isset($_GET['stock_status']) ? '&stock_status=' . $_GET['stock_status'] : ''; ?>" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">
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
    
    <!-- Stock In Modal -->
    <div id="stockInModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Stock In</h2>
                <button onclick="closeStockInModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" class="p-5 md:p-6">
                <input type="hidden" name="action" value="stock_in">
                <input type="hidden" name="product_id" id="stockInProductId">
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Product</label>
                    <div id="stockInProductName" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-white"></div>
                </div>
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Current Stock</label>
                    <div id="stockInCurrent" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-green-400 font-bold"></div>
                </div>
                
                <div class="mb-5">
                    <label for="stockInQuantity" class="block text-sm font-semibold text-slate-300 mb-2">Quantity to Add *</label>
                    <input type="number" name="quantity" id="stockInQuantity" min="1" required 
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-green-500/50 focus:border-green-500/50 transition-all">
                </div>
                
                <div class="mb-5">
                    <label for="stockInNotes" class="block text-sm font-semibold text-slate-300 mb-2">Notes</label>
                    <textarea name="notes" id="stockInNotes" rows="3" 
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-green-500/50 focus:border-green-500/50 transition-all resize-none"
                        placeholder="Optional notes..."></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeStockInModal()" 
                        class="flex-1 px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="flex-1 px-4 py-3 bg-green-500 hover:bg-green-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-green-500/30">
                        Add Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Stock Out Modal -->
    <div id="stockOutModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Stock Out</h2>
                <button onclick="closeStockOutModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" class="p-5 md:p-6">
                <input type="hidden" name="action" value="stock_out">
                <input type="hidden" name="product_id" id="stockOutProductId">
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Product</label>
                    <div id="stockOutProductName" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-white"></div>
                </div>
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Current Stock</label>
                    <div id="stockOutCurrent" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-amber-400 font-bold"></div>
                </div>
                
                <div class="mb-5">
                    <label for="stockOutQuantity" class="block text-sm font-semibold text-slate-300 mb-2">Quantity to Deduct *</label>
                    <input type="number" name="quantity" id="stockOutQuantity" min="1" required 
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-red-500/50 focus:border-red-500/50 transition-all">
                </div>
                
                <div class="mb-5">
                    <label for="stockOutNotes" class="block text-sm font-semibold text-slate-300 mb-2">Notes</label>
                    <textarea name="notes" id="stockOutNotes" rows="3" 
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-red-500/50 focus:border-red-500/50 transition-all resize-none"
                        placeholder="Optional notes..."></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeStockOutModal()" 
                        class="flex-1 px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="flex-1 px-4 py-3 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-red-500/30">
                        Deduct Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Adjust Stock Modal -->
    <div id="adjustModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Adjust Stock</h2>
                <button onclick="closeAdjustModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" class="p-5 md:p-6">
                <input type="hidden" name="action" value="adjust">
                <input type="hidden" name="product_id" id="adjustProductId">
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Product</label>
                    <div id="adjustProductName" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-white"></div>
                </div>
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Current Stock</label>
                    <div id="adjustCurrent" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-blue-400 font-bold"></div>
                </div>
                
                <div class="mb-5">
                    <label for="adjustQuantity" class="block text-sm font-semibold text-slate-300 mb-2">New Stock Level *</label>
                    <input type="number" name="new_quantity" id="adjustQuantity" min="0" required 
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                </div>
                
                <div class="mb-5">
                    <label for="adjustNotes" class="block text-sm font-semibold text-slate-300 mb-2">Notes</label>
                    <textarea name="notes" id="adjustNotes" rows="3" 
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all resize-none"
                        placeholder="Reason for adjustment..."></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeAdjustModal()" 
                        class="flex-1 px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="flex-1 px-4 py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30">
                        Adjust Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Minimum Stock Modal -->
    <div id="editMinStockModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Edit Minimum Stock Level</h2>
                <button onclick="closeEditMinStockModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" class="p-5 md:p-6">
                <input type="hidden" name="action" value="edit_min_stock">
                <input type="hidden" name="product_id" id="editMinStockProductId">
                
                <div class="mb-5">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Product</label>
                    <div id="editMinStockProductName" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-white"></div>
                </div>
                
                <div class="mb-5 grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-300 mb-2">Current Stock</label>
                        <div id="editMinStockCurrent" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-green-400 font-bold text-center"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-300 mb-2">Current Minimum</label>
                        <div id="editMinStockCurrentMin" class="px-4 py-3 bg-slate-900/50 border border-slate-800/60 rounded-xl text-amber-400 font-bold text-center"></div>
                    </div>
                </div>
                
                <div class="mb-5">
                    <label for="editMinStockQuantity" class="block text-sm font-semibold text-slate-300 mb-2">
                        New Minimum Level *
                        <span class="text-xs text-slate-500">(Alert when stock falls below this level)</span>
                    </label>
                    <input type="number" name="min_quantity" id="editMinStockQuantity" min="0" required 
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50 focus:border-amber-500/50 transition-all">
                </div>
                
                <div class="mb-5 p-3 bg-slate-900/50 border border-slate-800/60 rounded-xl">
                    <div class="flex gap-2 items-start">
                        <svg class="w-5 h-5 text-slate-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <p class="text-sm text-slate-400">Setting a minimum level helps you track when to reorder stock and prevents running out of items unexpectedly.</p>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeEditMinStockModal()" 
                        class="flex-1 px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="flex-1 px-4 py-3 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-amber-500/30">
                        Update Minimum
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Stock Details Modal -->
    <div id="detailsModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-700/50 rounded-2xl w-full max-w-lg shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-4 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-lg md:text-2xl font-bold text-white">Stock Details</h2>
                <button onclick="closeDetailsModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <div class="p-4 md:p-6 space-y-4">
                <div>
                    <h3 id="detailName" class="text-xl md:text-2xl font-bold text-white mb-2"></h3>
                    <p id="detailCategory" class="text-sm text-slate-400"></p>
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-slate-900/50 p-4 rounded-xl border border-slate-800/50">
                        <div class="text-xs text-slate-400 mb-1">Current Stock</div>
                        <div id="detailStock" class="text-2xl font-bold text-green-400"></div>
                    </div>
                    
                    <div class="bg-slate-900/50 p-4 rounded-xl border border-slate-800/50">
                        <div class="text-xs text-slate-400 mb-1">Min Level</div>
                        <div id="detailMinStock" class="text-2xl font-bold text-slate-300"></div>
                    </div>
                </div>
                
                <div class="bg-slate-900/50 p-4 rounded-xl border border-slate-800/50">
                    <div class="text-xs text-slate-400 mb-1">Last Updated</div>
                    <div id="detailUpdated" class="text-sm text-white"></div>
                </div>
                
                <div id="detailHistory" class="bg-slate-900/50 p-4 rounded-xl border border-slate-800/50">
                    <div class="flex items-center justify-between mb-3">
                        <div class="text-sm font-semibold text-white">Recent Movements</div>
                        <button onclick="viewFullHistory()" class="text-xs text-blue-400 hover:text-blue-300 transition-colors">View All</button>
                    </div>
                    <div id="detailHistoryList" class="space-y-2 max-h-40 overflow-y-auto">
                        <div class="text-xs text-slate-500 text-center py-2">Loading...</div>
                    </div>
                </div>
                
                <div class="flex gap-3 pt-4 border-t border-slate-800/60">
                    <button onclick="closeDetailsModal()" 
                        class="flex-1 px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Close
                    </button>
                    <button onclick="quickStockIn()" 
                        class="flex-1 px-4 py-3 bg-green-500 hover:bg-green-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-green-500/30">
                        + Stock In
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let currentView = localStorage.getItem('inventoryView') || 'grid';
        let selectedProduct = null;
        
        document.addEventListener('DOMContentLoaded', function() {
            switchView(currentView);
            updateActiveFilters();
            
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('input', filterItems);
            }
            
            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                // Ctrl/Cmd + F for search focus
                if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    document.getElementById('searchInput').focus();
                }
                
                // Escape to close modals
                if (e.key === 'Escape') {
                    closeStockInModal();
                    closeStockOutModal();
                    closeAdjustModal();
                    closeEditMinStockModal();
                    closeDetailsModal();
                    const filterMenu = document.getElementById('filterMenu');
                    if (filterMenu && !filterMenu.classList.contains('hidden')) {
                        toggleFilter();
                    }
                }
            });
            
            // Show keyboard shortcuts hint
            setTimeout(() => {
                const hint = document.createElement('div');
                hint.className = 'fixed bottom-4 right-4 bg-slate-900/95 border border-slate-700/50 rounded-lg p-3 text-xs text-slate-400 backdrop-blur-xl shadow-2xl z-40';
                hint.innerHTML = `
                    <div class="font-semibold text-white mb-1">Keyboard Shortcuts</div>
                    <div><kbd class="px-1.5 py-0.5 bg-slate-800 rounded text-slate-300">Ctrl+F</kbd> Focus Search</div>
                    <div><kbd class="px-1.5 py-0.5 bg-slate-800 rounded text-slate-300">Esc</kbd> Close Modal</div>
                `;
                document.body.appendChild(hint);
                setTimeout(() => hint.style.opacity = '0', 3000);
                setTimeout(() => hint.remove(), 3500);
                hint.style.transition = 'opacity 0.5s';
            }, 1000);
        });
        
        function toggleFilter() {
            document.getElementById('filterMenu').classList.toggle('hidden');
        }
        
        function filterByStatus(status) {
            document.getElementById('stockFilter').value = status;
            filterItems();
            // Scroll to grid
            document.getElementById('inventoryGrid').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        
        function clearFilters() {
            document.getElementById('categoryFilter').value = 'all';
            document.getElementById('stockFilter').value = 'all';
            filterItems();
            toggleFilter();
        }
        
        function clearAllFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('categoryFilter').value = 'all';
            document.getElementById('stockFilter').value = 'all';
            filterItems();
        }
        
        function clearFilter(type) {
            if (type === 'category') document.getElementById('categoryFilter').value = 'all';
            else if (type === 'stock') document.getElementById('stockFilter').value = 'all';
            filterItems();
        }
        
        function updateActiveFilters() {
            const container = document.getElementById('activeFilters');
            const badgesContainer = document.getElementById('filterBadges');
            const categoryFilter = document.getElementById('categoryFilter');
            const stockFilter = document.getElementById('stockFilter');
            const filterCountBadge = document.getElementById('filterCount');
            
            let filtersHTML = '';
            let activeFilterCount = 0;
            
            if (categoryFilter.value && categoryFilter.value !== 'all') {
                const categoryName = categoryFilter.options[categoryFilter.selectedIndex].text;
                filtersHTML += `<span class="filter-badge">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                    </svg>
                    ${categoryName}
                    <button onclick="clearFilter('category')">×</button>
                </span>`;
                activeFilterCount++;
            }
            
            if (stockFilter.value && stockFilter.value !== 'all') {
                const stockName = stockFilter.options[stockFilter.selectedIndex].text;
                filtersHTML += `<span class="filter-badge">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    ${stockName}
                    <button onclick="clearFilter('stock')">×</button>
                </span>`;
                activeFilterCount++;
            }
            
            // Update filter count badge
            if (activeFilterCount > 0) {
                filterCountBadge.textContent = activeFilterCount;
                filterCountBadge.classList.remove('hidden');
            } else {
                filterCountBadge.classList.add('hidden');
            }
            
            if (filtersHTML) {
                badgesContainer.innerHTML = filtersHTML;
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
            }
        }
        
        function filterItems() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const category = document.getElementById('categoryFilter').value;
            const stockStatus = document.getElementById('stockFilter').value;
            const items = document.querySelectorAll('.inventory-item');
            
            items.forEach(item => {
                const name = item.dataset.name;
                const itemCategory = item.dataset.category;
                const itemStockStatus = item.dataset.stockStatus;
                
                const matchesSearch = name.includes(searchText);
                const matchesCategory = category === 'all' || itemCategory === category;
                const matchesStock = stockStatus === 'all' || itemStockStatus === stockStatus;
                
                if (matchesSearch && matchesCategory && matchesStock) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
            
            updateActiveFilters();
        }
        
        function switchView(view) {
            const gridBtn = document.getElementById('gridViewBtn');
            const listBtn = document.getElementById('listViewBtn');
            const grid = document.getElementById('inventoryGrid');
            const cardContents = document.querySelectorAll('.card-view-content');
            const listContents = document.querySelectorAll('.list-view-content');
            
            if (view === 'grid') {
                gridBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.remove('hover:bg-slate-700/50', 'text-slate-400');
                listBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.add('hover:bg-slate-700/50', 'text-slate-400');
                
                grid.classList.remove('grid-cols-1', 'md:grid-cols-1', 'lg:grid-cols-1');
                grid.classList.add('grid-cols-2', 'lg:grid-cols-3');
                
                cardContents.forEach(card => card.classList.remove('hidden'));
                listContents.forEach(list => list.classList.add('hidden'));
                
                localStorage.setItem('inventoryView', 'grid');
            } else {
                listBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.remove('hover:bg-slate-700/50', 'text-slate-400');
                gridBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.add('hover:bg-slate-700/50', 'text-slate-400');
                
                grid.classList.remove('grid-cols-2', 'lg:grid-cols-3');
                grid.classList.add('grid-cols-1', 'md:grid-cols-1', 'lg:grid-cols-1');
                
                cardContents.forEach(card => card.classList.add('hidden'));
                listContents.forEach(list => list.classList.remove('hidden'));
                
                localStorage.setItem('inventoryView', 'list');
            }
        }
        
        function stockIn(product) {
            selectedProduct = product;
            document.getElementById('stockInProductId').value = product.id;
            document.getElementById('stockInProductName').textContent = product.name;
            document.getElementById('stockInCurrent').textContent = product.quantity;
            document.getElementById('stockInQuantity').value = '';
            document.getElementById('stockInNotes').value = '';
            
            const modal = document.getElementById('stockInModal');
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.add('show');
                document.getElementById('stockInQuantity').focus();
            }, 10);
            
            // Add real-time preview
            const qtyInput = document.getElementById('stockInQuantity');
            qtyInput.addEventListener('input', function() {
                const newQty = parseInt(this.value) || 0;
                const preview = product.quantity + newQty;
                document.getElementById('stockInCurrent').textContent = product.quantity + ' → ' + preview;
            });
        }
        
        function closeStockInModal() {
            const modal = document.getElementById('stockInModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
        
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 px-6 py-4 rounded-xl shadow-2xl backdrop-blur-xl z-50 transform translate-x-full transition-transform duration-500 ${
                type === 'success' ? 'bg-green-500/20 border border-green-500/30 text-green-400' :
                type === 'error' ? 'bg-red-500/20 border border-red-500/30 text-red-400' :
                'bg-blue-500/20 border border-blue-500/30 text-blue-400'
            }`;
            notification.innerHTML = `
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span class="font-medium">${message}</span>
                </div>
            `;
            document.body.appendChild(notification);
            setTimeout(() => notification.style.transform = 'translateX(0)', 100);
            setTimeout(() => notification.style.transform = 'translateX(150%)', 3000);
            setTimeout(() => notification.remove(), 3500);
        }
        
        function stockOut(product) {
            document.getElementById('stockOutProductId').value = product.id;
            document.getElementById('stockOutProductName').textContent = product.name;
            document.getElementById('stockOutCurrent').textContent = product.quantity;
            document.getElementById('stockOutQuantity').value = '';
            document.getElementById('stockOutNotes').value = '';
            
            const modal = document.getElementById('stockOutModal');
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function closeStockOutModal() {
            const modal = document.getElementById('stockOutModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
        
        function adjustStock(product) {
            document.getElementById('adjustProductId').value = product.id;
            document.getElementById('adjustProductName').textContent = product.name;
            document.getElementById('adjustCurrent').textContent = product.quantity;
            document.getElementById('adjustQuantity').value = product.quantity;
            document.getElementById('adjustNotes').value = '';
            
            const modal = document.getElementById('adjustModal');
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function closeAdjustModal() {
            const modal = document.getElementById('adjustModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
        
        function editMinStock(product) {
            document.getElementById('editMinStockProductId').value = product.id;
            document.getElementById('editMinStockProductName').textContent = product.name;
            document.getElementById('editMinStockCurrent').textContent = product.quantity;
            document.getElementById('editMinStockCurrentMin').textContent = product.min_quantity;
            document.getElementById('editMinStockQuantity').value = product.min_quantity;
            
            const modal = document.getElementById('editMinStockModal');
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.add('show');
                document.getElementById('editMinStockQuantity').focus();
            }, 10);
        }
        
        function closeEditMinStockModal() {
            const modal = document.getElementById('editMinStockModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
        
        function showStockDetails(product) {
            selectedProduct = product;
            document.getElementById('detailName').textContent = product.name;
            document.getElementById('detailCategory').textContent = product.category_name || 'No Category';
            document.getElementById('detailStock').textContent = product.quantity;
            document.getElementById('detailMinStock').textContent = product.min_quantity;
            document.getElementById('detailUpdated').textContent = new Date(product.last_updated).toLocaleString();
            
            // Load recent movements
            loadRecentMovements(product.id);
            
            const modal = document.getElementById('detailsModal');
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function loadRecentMovements(productId) {
            const listEl = document.getElementById('detailHistoryList');
            listEl.innerHTML = '<div class="text-xs text-slate-500 text-center py-2">No recent movements</div>';
            
            // Simulate loading (in real app, fetch from server)
            // You can add an AJAX call here to fetch actual movements from stock_movements table
        }
        
        function quickStockIn() {
            if (selectedProduct) {
                closeDetailsModal();
                setTimeout(() => stockIn(selectedProduct), 300);
            }
        }
        
        function viewFullHistory() {
            if (selectedProduct) {
                alert('Full history view for ' + selectedProduct.name + ' - Feature can be expanded');
            }
        }
        
        function closeDetailsModal() {
            const modal = document.getElementById('detailsModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
    </script>
</body>
</html>
