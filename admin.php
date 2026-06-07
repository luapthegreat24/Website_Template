<?php
require_once 'config.php';
requireLogin();

// Get date range from URL parameters or set defaults
$date_range = $_GET['range'] ?? 'last_30_days';
$start_date = null;
$end_date = null;

// Calculate date range based on selection
if ($date_range === 'last_7_days') {
    $start_date = date('Y-m-d', strtotime('-7 days'));
    $end_date = date('Y-m-d');
    $days_in_range = 7;
} elseif ($date_range === 'last_30_days') {
    $start_date = date('Y-m-d', strtotime('-30 days'));
    $end_date = date('Y-m-d');
    $days_in_range = 30;
} elseif ($date_range === 'custom') {
    $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    
    // Validate dates
    if (strtotime($start_date) > strtotime($end_date)) {
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
    }
    
    // Calculate days in range as integer (round to whole days)
    $days_in_range = round((strtotime($end_date) - strtotime($start_date)) / 86400) + 1;
} else {
    // Default to last 30 days
    $start_date = date('Y-m-d', strtotime('-30 days'));
    $end_date = date('Y-m-d');
    $days_in_range = 30;
}

// Calculate days in range for comparison period (only for custom range if not already set)
if (!isset($days_in_range)) {
    $days_in_range = round((strtotime($end_date) - strtotime($start_date)) / 86400) + 1;
}
$comparison_start = date('Y-m-d', strtotime($start_date . " -$days_in_range days"));
$comparison_end = date('Y-m-d', strtotime($start_date . " -1 day"));

// Get dashboard statistics
$stats = [];

// Count categories
$result = $conn->query("SELECT COUNT(*) as count FROM categories");
$stats['categories'] = $result->fetch_assoc()['count'];

// Count products
$result = $conn->query("SELECT COUNT(*) as count FROM products");
$stats['products'] = $result->fetch_assoc()['count'];

// Count users
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$stats['users'] = $result->fetch_assoc()['count'];

// Count low stock items
$result = $conn->query("SELECT COUNT(*) as count FROM stocks WHERE quantity <= min_quantity");
$stats['low_stock'] = $result->fetch_assoc()['count'];

// Count out of stock items
$result = $conn->query("SELECT COUNT(*) as count FROM stocks WHERE quantity = 0");
$stats['out_of_stock'] = $result->fetch_assoc()['count'];

// Get total stock value
$result = $conn->query("SELECT SUM(p.cost_price * s.quantity) as total_value 
                        FROM products p 
                        INNER JOIN stocks s ON p.id = s.product_id");
$stats['stock_value'] = $result->fetch_assoc()['total_value'] ?? 0;

// Get recent orders stats for selected date range
$result = $conn->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
    SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as total_revenue,
    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN total_amount ELSE 0 END) as today_revenue,
    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_orders,
    AVG(CASE WHEN status = 'completed' THEN total_amount ELSE NULL END) as avg_order_value
    FROM orders 
    WHERE DATE(created_at) >= '$start_date' AND DATE(created_at) <= '$end_date'");
$order_stats = $result->fetch_assoc();
$stats['total_orders'] = $order_stats['total_orders'] ?? 0;
$stats['pending_orders'] = $order_stats['pending_orders'] ?? 0;
$stats['completed_orders'] = $order_stats['completed_orders'] ?? 0;
$stats['processing_orders'] = $order_stats['processing_orders'] ?? 0;
$stats['cancelled_orders'] = $order_stats['cancelled_orders'] ?? 0;
$stats['total_revenue'] = $order_stats['total_revenue'] ?? 0;
$stats['today_revenue'] = $order_stats['today_revenue'] ?? 0;
$stats['today_orders'] = $order_stats['today_orders'] ?? 0;
$stats['avg_order_value'] = $order_stats['avg_order_value'] ?? 0;

// Get previous period data for comparison
$result = $conn->query("SELECT 
    SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as prev_revenue,
    COUNT(*) as prev_orders
    FROM orders 
    WHERE DATE(created_at) >= '$comparison_start' 
    AND DATE(created_at) <= '$comparison_end'");
$prev_stats = $result->fetch_assoc();
$stats['prev_revenue'] = $prev_stats['prev_revenue'] ?? 0;
$stats['prev_orders'] = $prev_stats['prev_orders'] ?? 0;

// Calculate percentage changes
$stats['revenue_change'] = 0;
$stats['orders_change'] = 0;
if ($stats['prev_revenue'] > 0) {
    $stats['revenue_change'] = (($stats['total_revenue'] - $stats['prev_revenue']) / $stats['prev_revenue']) * 100;
}
if ($stats['prev_orders'] > 0) {
    $stats['orders_change'] = (($stats['total_orders'] - $stats['prev_orders']) / $stats['prev_orders']) * 100;
}

// Get sales data for date range with completed orders only
$sales_data = [];
$orders_data = [];
$dates_labels = [];

// Calculate number of days to show (max 30 for readability)
$days_to_show = min($days_in_range, 30);
$date_interval = max(1, ceil($days_in_range / $days_to_show));

for ($i = 0; $i < $days_in_range; $i += $date_interval) {
    $date = date('Y-m-d', strtotime("$start_date +$i days"));
    if (strtotime($date) > strtotime($end_date)) break;
    
    $dates_labels[] = date('M j', strtotime($date));
    
    $result = $conn->query("SELECT 
        COUNT(*) as orders,
        COALESCE(SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END), 0) as revenue
        FROM orders 
        WHERE DATE(created_at) = '$date'");
    $day_data = $result->fetch_assoc();
    $orders_data[] = (int)$day_data['orders'];
    $sales_data[] = (float)$day_data['revenue'];
}

// Get low stock items details
$low_stock_items = [];
$result = $conn->query("SELECT p.name, s.quantity, s.min_quantity, c.name as category 
                        FROM stocks s 
                        INNER JOIN products p ON s.product_id = p.id 
                        LEFT JOIN categories c ON p.category_id = c.id
                        WHERE s.quantity <= s.min_quantity 
                        ORDER BY s.quantity ASC 
                        LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $low_stock_items[] = $row;
}

// Get top selling products (selected date range)
$top_products = [];
$result = $conn->query("SELECT 
    p.name, 
    p.main_image,
    SUM(oi.quantity) as total_sold,
    SUM(oi.subtotal) as revenue
    FROM order_items oi
    INNER JOIN products p ON oi.product_id = p.id
    INNER JOIN orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) >= '$start_date' AND DATE(o.created_at) <= '$end_date'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $top_products[] = $row;
}

// Get recent orders (filtered by date range)
$recent_orders = [];
$result = $conn->query("SELECT 
    order_number, 
    customer_name, 
    total_amount, 
    status,
    created_at
    FROM orders 
    WHERE DATE(created_at) >= '$start_date' 
    AND DATE(created_at) <= '$end_date'
    ORDER BY created_at DESC 
    LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_orders[] = $row;
}

// Get category-wise sales distribution (based on date range, actual revenue)
$category_data = [];
$result = $conn->query("SELECT 
    c.name, 
    COALESCE(SUM(oi.subtotal), 0) as revenue,
    COALESCE(SUM(oi.quantity), 0) as items_sold
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'completed'
    AND DATE(o.created_at) >= '$start_date' 
    AND DATE(o.created_at) <= '$end_date'
    GROUP BY c.id, c.name
    HAVING revenue > 0
    ORDER BY revenue DESC
    LIMIT 8");
while ($row = $result->fetch_assoc()) {
    $category_data[] = $row;
}

// Calculate total revenue for percentage calculation
$total_category_revenue = array_sum(array_column($category_data, 'revenue'));

// Get order status distribution for Overview chart (selected date range)
$order_status_data = [];
$result = $conn->query("SELECT 
    status,
    COUNT(*) as count,
    SUM(total_amount) as total
    FROM orders 
    WHERE DATE(created_at) >= '$start_date' AND DATE(created_at) <= '$end_date'
    GROUP BY status
    ORDER BY count DESC");
while ($row = $result->fetch_assoc()) {
    $order_status_data[] = $row;
}

// Get sales data based on selected date range (adaptive time periods)
$monthly_sales_data = [];
$monthly_labels = [];

// Calculate appropriate time periods based on date range
if ($days_in_range <= 14) {
    // Daily view for 14 days or less
    for ($i = 0; $i < $days_in_range; $i++) {
        $date = date('Y-m-d', strtotime("$start_date +$i days"));
        $monthly_labels[] = date('M j', strtotime($date));
        
        $result = $conn->query("SELECT 
            COALESCE(SUM(total_amount), 0) as revenue,
            COUNT(*) as orders
            FROM orders 
            WHERE DATE(created_at) = '$date'
            AND status = 'completed'");
        $day_data = $result->fetch_assoc();
        $monthly_sales_data['revenue'][] = (float)$day_data['revenue'];
        $monthly_sales_data['orders'][] = (int)$day_data['orders'];
    }
} elseif ($days_in_range <= 90) {
    // Weekly view for up to 90 days
    $weeks = ceil($days_in_range / 7);
    for ($i = 0; $i < $weeks; $i++) {
        $week_start = date('Y-m-d', strtotime("$start_date +" . ($i * 7) . " days"));
        $week_end = date('Y-m-d', strtotime("$week_start +6 days"));
        if (strtotime($week_end) > strtotime($end_date)) {
            $week_end = $end_date;
        }
        $monthly_labels[] = date('M j', strtotime($week_start));
        
        $result = $conn->query("SELECT 
            COALESCE(SUM(total_amount), 0) as revenue,
            COUNT(*) as orders
            FROM orders 
            WHERE DATE(created_at) >= '$week_start'
            AND DATE(created_at) <= '$week_end'
            AND status = 'completed'");
        $week_data = $result->fetch_assoc();
        $monthly_sales_data['revenue'][] = (float)$week_data['revenue'];
        $monthly_sales_data['orders'][] = (int)$week_data['orders'];
    }
} else {
    // Monthly view for longer periods
    $start_month = new DateTime($start_date);
    $end_month = new DateTime($end_date);
    $start_month->modify('first day of this month');
    
    while ($start_month <= $end_month) {
        $month_start = max($start_date, $start_month->format('Y-m-01'));
        $month_end = min($end_date, $start_month->format('Y-m-t'));
        
        $monthly_labels[] = $start_month->format('M Y');
        
        $result = $conn->query("SELECT 
            COALESCE(SUM(total_amount), 0) as revenue,
            COUNT(*) as orders
            FROM orders 
            WHERE DATE(created_at) >= '$month_start'
            AND DATE(created_at) <= '$month_end'
            AND status = 'completed'");
        $month_data = $result->fetch_assoc();
        $monthly_sales_data['revenue'][] = (float)$month_data['revenue'];
        $monthly_sales_data['orders'][] = (int)$month_data['orders'];
        
        $start_month->modify('+1 month');
    }
}

// Get stock statistics
$result = $conn->query("SELECT 
    COUNT(*) as total_items,
    SUM(quantity) as total_units,
    SUM(CASE WHEN quantity > min_quantity THEN 1 ELSE 0 END) as healthy_stock,
    SUM(CASE WHEN quantity <= min_quantity AND quantity > 0 THEN 1 ELSE 0 END) as low_stock_count,
    SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) as out_of_stock_count
    FROM stocks");
$stock_stats = $result->fetch_assoc();
$stats['total_stock_items'] = $stock_stats['total_items'] ?? 0;
$stats['total_units'] = $stock_stats['total_units'] ?? 0;
$stats['healthy_stock'] = $stock_stats['healthy_stock'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin App</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body.dot-texture-background {
            font-family: 'Inter', sans-serif;
            background-color: #000000;
            background-image: radial-gradient(circle, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 12px 12px;
        }
        .font-heading { font-family: 'Roboto Mono', monospace; }
        
        /* Enhanced Card Styles */
        .content-card {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(71, 85, 105, 0.4);
            backdrop-filter: blur(8px);
            transition: all 0.3s ease;
            animation: fade-in-up 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            opacity: 0;
            position: relative;
            overflow: hidden;
        }
        
        .content-card:hover {
            transform: translateY(-3px);
            background: rgba(15, 23, 42, 0.85);
            border-color: rgba(100, 116, 139, 0.6);
            box-shadow: 0 8px 25px -5px rgba(0, 0, 0, 0.4);
        }
        
        /* Stat cards with colored accents */
        .stat-card-green { border-left: 3px solid #22c55e; }
        .stat-card-blue { border-left: 3px solid #3b82f6; }
        .stat-card-yellow { border-left: 3px solid #eab308; }
        .stat-card-purple { border-left: 3px solid #a855f7; }
        
        .stat-card-green:hover { box-shadow: 0 10px 40px -10px rgba(34, 197, 94, 0.3); }
        .stat-card-blue:hover { box-shadow: 0 10px 40px -10px rgba(59, 130, 246, 0.3); }
        .stat-card-yellow:hover { box-shadow: 0 10px 40px -10px rgba(234, 179, 8, 0.3); }
        .stat-card-purple:hover { box-shadow: 0 10px 40px -10px rgba(168, 85, 247, 0.3); }
        
        .content-card:nth-child(1) { animation-delay: 0.05s; }
        .content-card:nth-child(2) { animation-delay: 0.1s; }
        .content-card:nth-child(3) { animation-delay: 0.15s; }
        .content-card:nth-child(4) { animation-delay: 0.2s; }
        .content-card:nth-child(5) { animation-delay: 0.25s; }
        .content-card:nth-child(6) { animation-delay: 0.3s; }
        .content-card:nth-child(7) { animation-delay: 0.35s; }
        .content-card:nth-child(8) { animation-delay: 0.4s; }
        
        @keyframes fade-in-up {
            from { 
                opacity: 0; 
                transform: translateY(30px) scale(0.96);
            }
            to { 
                opacity: 1; 
                transform: translateY(0) scale(1);
            }
        }
        
        /* Icon containers */
        .icon-container {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        
        .content-card:hover .icon-container {
            transform: scale(1.05);
        }
        
        .stat-number {
            transition: all 0.3s ease;
            color: #ffffff;
        }
        
        .content-card:hover .stat-number {
            transform: scale(1.03);
        }
        
        .pulse-dot {
            animation: pulse-animation 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        
        @keyframes pulse-animation {
            0%, 100% { 
                opacity: 1; 
                transform: scale(1);
            }
            50% { 
                opacity: 0.5; 
                transform: scale(1.2);
            }
        }
        
        .progress-bar {
            transition: width 1.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            right: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            animation: shimmer 2s infinite;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.025em;
            text-transform: capitalize;
            transition: all 0.2s ease;
        }
        
        .status-badge:hover {
            transform: scale(1.05);
        }
        
        .status-pending { 
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.15), rgba(251, 191, 36, 0.05)); 
            color: #fbbf24; 
            border: 1px solid rgba(251, 191, 36, 0.3);
            box-shadow: 0 0 10px rgba(251, 191, 36, 0.1);
        }
        .status-completed { 
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(34, 197, 94, 0.05)); 
            color: #22c55e; 
            border: 1px solid rgba(34, 197, 94, 0.3);
            box-shadow: 0 0 10px rgba(34, 197, 94, 0.1);
        }
        .status-processing { 
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(59, 130, 246, 0.05)); 
            color: #3b82f6; 
            border: 1px solid rgba(59, 130, 246, 0.3);
            box-shadow: 0 0 10px rgba(59, 130, 246, 0.1);
        }
        .status-cancelled { 
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(239, 68, 68, 0.05)); 
            color: #ef4444; 
            border: 1px solid rgba(239, 68, 68, 0.3);
            box-shadow: 0 0 10px rgba(239, 68, 68, 0.1);
        }
        
        .trend-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            transition: all 0.2s ease;
        }
        
        .trend-up { 
            color: #22c55e; 
            background: rgba(34, 197, 94, 0.1);
        }
        
        .trend-down { 
            color: #ef4444; 
            background: rgba(239, 68, 68, 0.1);
        }
        
        .trend-neutral {
            color: #94a3b8;
            background: rgba(148, 163, 184, 0.1);
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        /* Info panel enhancements */
        .info-panel-item {
            background: rgba(30, 41, 59, 0.3);
            border: 1px solid rgba(71, 85, 105, 0.2);
            transition: all 0.3s ease;
        }
        
        .info-panel-item:hover {
            background: rgba(30, 41, 59, 0.5);
            border-color: rgba(71, 85, 105, 0.4);
            transform: translateX(4px);
        }
        
        /* Quick action cards */
        .quick-action-card {
            position: relative;
            overflow: hidden;
        }
        
        .quick-action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, currentColor, transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .quick-action-card:hover::before {
            opacity: 1;
        }
        
        /* Icon colors */
        .icon-green { color: #22c55e; }
        .icon-blue { color: #3b82f6; }
        .icon-yellow { color: #eab308; }
        .icon-purple { color: #a855f7; }
        .icon-red { color: #ef4444; }
        
        /* Tab Navigation */
        .tab-button {
            padding: 0.75rem 1.5rem;
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(71, 85, 105, 0.3);
            color: #94a3b8;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .tab-button:hover {
            background: rgba(30, 41, 59, 0.7);
            color: #cbd5e1;
        }
        
        .tab-button.active {
            background: rgba(59, 130, 246, 0.15);
            border-color: #3b82f6;
            color: #3b82f6;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fade-in 0.4s ease;
        }
        
        /* Enhanced Chart Container Styles */
        .chart-container {
            position: relative;
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.4), rgba(15, 23, 42, 0.6));
            border: 1px solid rgba(71, 85, 105, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(71, 85, 105, 0.2);
        }
        
        .chart-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #f1f5f9;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .chart-subtitle {
            font-size: 0.875rem;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .chart-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .chart-badge.primary {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }
        
        .chart-badge.success {
            background: rgba(34, 197, 94, 0.15);
            color: #22c55e;
        }
        
        .chart-badge.warning {
            background: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
        }
        
        .chart-legend-custom {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.75rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(71, 85, 105, 0.2);
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background: rgba(30, 41, 59, 0.3);
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        
        .legend-item:hover {
            background: rgba(30, 41, 59, 0.5);
            transform: translateY(-2px);
        }
        
        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 3px;
            flex-shrink: 0;
        }
        
        .legend-label {
            font-size: 0.875rem;
            color: #cbd5e1;
            flex: 1;
        }
        
        .legend-value {
            font-size: 0.875rem;
            font-weight: 600;
            color: #f1f5f9;
        }
        
        @keyframes fade-in {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Date Range Filter Enhanced Styles */
        input[type="date"] {
            color-scheme: dark;
        }
        
        .date-range-btn {
            position: relative;
            overflow: hidden;
        }
        
        .date-range-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .date-range-btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .scale-102 {
            transform: scale(1.02);
        }
        
        .scale-105 {
            transform: scale(1.05);
        }
        
        #customRangePicker {
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                max-height: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                max-height: 500px;
                transform: translateY(0);
            }
        }
        
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
        }
        
        .date-range-btn {
            position: relative;
            overflow: hidden;
        }
        
        .date-range-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transform: translate(-50%, -50%);
            transition: width 0.4s, height 0.4s;
        }
        
        .date-range-btn:hover::before {
            width: 300px;
            height: 300px;
        }
    </style>
</head>
<body class="dot-texture-background text-slate-300">
    
    <?php include 'admin/components/sidebar_enhanced.php'; ?>

    <!-- Main Content -->
    <div class="lg:pl-[280px]">
        <!-- Mobile Header -->
        <header class="h-16 bg-slate-900/50 backdrop-blur-md border-b border-slate-700/50 px-6 flex items-center justify-between lg:hidden">
            <h1 class="font-heading text-xl font-bold text-white">Dashboard</h1>
            <button onclick="toggleSidebar()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </header>
        
        <main class="p-4 sm:p-6 md:p-8">
            <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="font-heading text-4xl font-bold text-white">Dashboard</h1>
                    <p class="text-slate-400 mt-1">Real-time overview of your store performance</p>
                </div>
                <div class="flex gap-3 mt-4 md:mt-0">
                    <?php if ($stats['low_stock'] > 0): ?>
                    <a href="stocks.php" class="flex items-center px-3 py-1 bg-red-500/10 border border-red-500/20 rounded-full hover:bg-red-500/20 transition">
                        <span class="w-2 h-2 bg-red-500 rounded-full pulse-dot mr-2"></span>
                        <span class="text-xs font-medium text-red-400"><?php echo $stats['low_stock']; ?> Low Stock</span>
                    </a>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Date Range Filter -->
            <div class="bg-gradient-to-br from-slate-800/60 to-slate-900/60 backdrop-blur-sm border border-slate-700/50 rounded-xl p-4 md:p-5 mb-6 shadow-lg">
                <div class="space-y-4">
                    <!-- Header Section -->
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="p-2 bg-blue-500/10 rounded-lg">
                                <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-200">Date Range Filter</h3>
                                <p class="text-xs text-slate-500 hidden sm:block">Select time period for analytics</p>
                            </div>
                        </div>
                        <!-- Current Range Badge (Mobile) -->
                        <div class="block lg:hidden">
                            <div class="px-3 py-1.5 bg-blue-500/10 border border-blue-500/20 rounded-lg">
                                <p class="text-xs font-medium text-blue-400"><?php echo $days_in_range; ?> days</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Date Range Buttons -->
                    <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                        <button onclick="setDateRange('last_7_days')" 
                                class="date-range-btn group relative px-3 sm:px-4 py-2.5 rounded-lg text-xs sm:text-sm font-medium transition-all duration-300 <?php echo $date_range === 'last_7_days' ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-lg shadow-blue-500/30 scale-105' : 'bg-slate-700/50 text-slate-300 hover:bg-slate-700 hover:scale-102'; ?>">
                            <span class="flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="hidden sm:inline">Last</span> 7D
                            </span>
                        </button>
                        <button onclick="setDateRange('last_30_days')" 
                                class="date-range-btn group relative px-3 sm:px-4 py-2.5 rounded-lg text-xs sm:text-sm font-medium transition-all duration-300 <?php echo $date_range === 'last_30_days' ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-lg shadow-blue-500/30 scale-105' : 'bg-slate-700/50 text-slate-300 hover:bg-slate-700 hover:scale-102'; ?>">
                            <span class="flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span class="hidden sm:inline">Last</span> 30D
                            </span>
                        </button>
                        <button onclick="toggleCustomRange()" 
                                class="date-range-btn group relative px-3 sm:px-4 py-2.5 rounded-lg text-xs sm:text-sm font-medium transition-all duration-300 <?php echo $date_range === 'custom' ? 'bg-gradient-to-r from-purple-600 to-purple-700 text-white shadow-lg shadow-purple-500/30 scale-105' : 'bg-slate-700/50 text-slate-300 hover:bg-slate-700 hover:scale-102'; ?>">
                            <span class="flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path>
                                </svg>
                                Custom
                            </span>
                        </button>
                    </div>

                    <!-- Custom Date Range Picker -->
                    <div id="customRangePicker" class="<?php echo $date_range !== 'custom' ? 'hidden' : ''; ?> bg-slate-800/50 border border-slate-700/50 rounded-lg p-3 sm:p-4 space-y-3">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-1 h-4 bg-purple-500 rounded"></div>
                            <span class="text-xs font-medium text-slate-400">Select Custom Period</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label class="text-xs font-medium text-slate-400 flex items-center gap-1.5">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                    </svg>
                                    Start Date
                                </label>
                                <input type="date" 
                                       id="startDate" 
                                       value="<?php echo $start_date; ?>" 
                                       max="<?php echo date('Y-m-d'); ?>"
                                       class="w-full bg-slate-900/50 border border-slate-600/50 text-white text-sm rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-purple-500 focus:border-transparent transition">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-medium text-slate-400 flex items-center gap-1.5">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                    </svg>
                                    End Date
                                </label>
                                <input type="date" 
                                       id="endDate" 
                                       value="<?php echo $end_date; ?>" 
                                       max="<?php echo date('Y-m-d'); ?>"
                                       class="w-full bg-slate-900/50 border border-slate-600/50 text-white text-sm rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-purple-500 focus:border-transparent transition">
                            </div>
                        </div>
                        <button onclick="applyCustomRange()" 
                                class="w-full sm:w-auto bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition-all duration-300 shadow-lg hover:shadow-green-500/30 flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Apply Range
                        </button>
                    </div>

                    <!-- Selected Date Range Display -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pt-3 border-t border-slate-700/50">
                        <div class="flex items-center gap-2 text-sm">
                            <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-700/30 rounded-lg">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span class="font-medium text-slate-300 text-xs sm:text-sm"><?php echo date('M j', strtotime($start_date)); ?></span>
                            </div>
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                            </svg>
                            <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-700/30 rounded-lg">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span class="font-medium text-slate-300 text-xs sm:text-sm"><?php echo date('M j, Y', strtotime($end_date)); ?></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="flex items-center gap-1.5 px-3 py-1.5 bg-green-500/10 border border-green-500/20 rounded-lg">
                                <svg class="w-3.5 h-3.5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span class="text-xs font-medium text-green-400">Live Data</span>
                            </div>
                            <div class="hidden lg:flex items-center gap-1.5 px-3 py-1.5 bg-blue-500/10 border border-blue-500/20 rounded-lg">
                                <svg class="w-3.5 h-3.5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                </svg>
                                <span class="text-xs font-medium text-blue-400"><?php echo $days_in_range; ?> days</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="flex gap-2 mb-8 overflow-x-auto pb-2">
                <button class="tab-button active rounded-lg" onclick="switchTab('overview', this)">
                    <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                    Overview
                </button>
                <button class="tab-button rounded-lg" onclick="switchTab('sales', this)">
                    <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    Sales & Revenue
                </button>
                <button class="tab-button rounded-lg" onclick="switchTab('products', this)">
                    <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    Products & Stock
                </button>
                <button class="tab-button rounded-lg" onclick="switchTab('customers', this)">
                    <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    Customers & Orders
                </button>
            </div>

            <!-- Overview Tab -->
            <div id="tab-overview" class="tab-content active">
            <!-- Primary Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Revenue -->
                <div class="content-card stat-card-green p-6 rounded-xl">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-slate-400 mb-1">Total Revenue</p>
                            <p class="font-heading text-3xl font-bold text-white stat-number">₱<?php echo number_format($stats['total_revenue'], 2); ?></p>
                        </div>
                        <div class="icon-container icon-green">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col gap-1">
                            <span class="text-xs text-slate-500">Today: <span class="text-green-400 font-semibold">₱<?php echo number_format($stats['today_revenue'], 2); ?></span></span>
                            <span class="text-xs text-slate-500">Avg Order: <span class="text-slate-300">₱<?php echo number_format($stats['avg_order_value'], 2); ?></span></span>
                        </div>
                        <?php 
                        $rev_change = $stats['revenue_change'];
                        $trend_class = $rev_change > 0 ? 'trend-up' : ($rev_change < 0 ? 'trend-down' : 'trend-neutral');
                        $arrow = $rev_change > 0 ? '↑' : ($rev_change < 0 ? '↓' : '→');
                        ?>
                        <div class="trend-indicator <?php echo $trend_class; ?>">
                            <span><?php echo $arrow; ?></span>
                            <span><?php echo abs(round($rev_change, 1)); ?>%</span>
                        </div>
                    </div>
                </div>

                <!-- Total Orders -->
                <div class="content-card stat-card-blue p-6 rounded-xl">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-slate-400 mb-1">Total Orders</p>
                            <p class="font-heading text-3xl font-bold text-white stat-number"><?php echo $stats['total_orders']; ?></p>
                        </div>
                        <div class="icon-container icon-blue">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex gap-2 text-xs">
                            <span class="px-2 py-1 bg-green-500/10 text-green-400 rounded">✓ <?php echo $stats['completed_orders']; ?></span>
                            <span class="px-2 py-1 bg-yellow-500/10 text-yellow-400 rounded">⏱ <?php echo $stats['pending_orders']; ?></span>
                            <span class="px-2 py-1 bg-blue-500/10 text-blue-400 rounded">⚙ <?php echo $stats['processing_orders']; ?></span>
                        </div>
                        <?php 
                        $ord_change = $stats['orders_change'];
                        $trend_class = $ord_change > 0 ? 'trend-up' : ($ord_change < 0 ? 'trend-down' : 'trend-neutral');
                        $arrow = $ord_change > 0 ? '↑' : ($ord_change < 0 ? '↓' : '→');
                        ?>
                        <div class="trend-indicator <?php echo $trend_class; ?>">
                            <span><?php echo $arrow; ?></span>
                            <span><?php echo abs(round($ord_change, 1)); ?>%</span>
                        </div>
                    </div>
                </div>

                <!-- Products -->
                <div class="content-card stat-card-yellow p-6 rounded-xl">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-slate-400 mb-1">Total Products</p>
                            <p class="font-heading text-3xl font-bold text-white stat-number"><?php echo $stats['products']; ?></p>
                        </div>
                        <div class="icon-container icon-yellow">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col gap-1">
                            <span class="text-xs text-slate-500">Categories: <span class="text-slate-300"><?php echo $stats['categories']; ?></span></span>
                            <span class="text-xs text-slate-500">Stock Units: <span class="text-slate-300"><?php echo number_format($stats['total_units']); ?></span></span>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <?php if ($stats['out_of_stock'] > 0): ?>
                            <span class="text-xs px-2 py-0.5 bg-red-500/10 text-red-400 rounded-full inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                <?php echo $stats['out_of_stock']; ?> out
                            </span>
                            <?php endif; ?>
                            <?php if ($stats['low_stock'] > 0): ?>
                            <span class="text-xs px-2 py-0.5 bg-orange-500/10 text-orange-400 rounded-full inline-flex items-center gap-1">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
                                </svg>
                                <?php echo $stats['low_stock']; ?> low
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Stock Value -->
                <div class="content-card stat-card-purple p-6 rounded-xl">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-slate-400 mb-1">Stock Value</p>
                            <p class="font-heading text-3xl font-bold text-white stat-number">₱<?php echo number_format($stats['stock_value'], 0); ?></p>
                        </div>
                        <div class="icon-container icon-purple">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col gap-1">
                            <span class="text-xs text-slate-500">Items: <span class="text-slate-300"><?php echo $stats['total_stock_items']; ?></span></span>
                            <span class="text-xs text-slate-500">Healthy: <span class="text-green-400"><?php echo $stats['healthy_stock']; ?></span></span>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-slate-400 mb-1">Total Users</div>
                            <div class="text-lg font-bold text-purple-400"><?php echo $stats['users']; ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chart Insights Panel -->
            <div class="bg-gradient-to-r from-blue-600/10 to-purple-600/10 border border-blue-500/20 rounded-xl p-4 mb-6">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-sm font-semibold text-white mb-1">Interactive Charts</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            <span class="text-blue-400">Click</span> any chart segment for detailed stats • 
                            <span class="text-green-400">Hover</span> for tooltips • 
                            <span class="text-yellow-400">Legend items</span> to toggle datasets • 
                            <span class="text-purple-400">All percentages add to 100%</span> for accurate representation
                        </p>
                    </div>
                </div>
            </div>

            <!-- Overview Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Order Status Distribution Chart -->
                <div class="chart-container">
                    <div class="chart-header">
                        <div>
                            <h2 class="chart-title">
                                <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                Order Status Distribution
                            </h2>
                            <p class="chart-subtitle mt-1"><?php echo date('M j', strtotime($start_date)); ?> to <?php echo date('M j, Y', strtotime($end_date)); ?> • <?php echo $stats['total_orders']; ?> orders</p>
                        </div>
                        <div>
                            <span class="chart-badge primary"><?php echo $stats['total_orders']; ?> Total Orders</span>
                        </div>
                    </div>
                    <div class="relative" style="height: 280px;"><canvas id="overviewOrderChart"></canvas></div>
                </div>

                <!-- Stock Health Distribution Chart -->
                <div class="chart-container">
                    <div class="chart-header">
                        <div>
                            <h2 class="chart-title">
                                <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                                Sales Trend Overview
                            </h2>
                            <p class="chart-subtitle mt-1"><?php echo date('M j', strtotime($start_date)); ?> to <?php echo date('M j, Y', strtotime($end_date)); ?> • ₱<?php echo number_format($stats['total_revenue'], 0); ?></p>
                        </div>
                        <div>
                            <span class="chart-badge success">₱<?php echo number_format($stats['total_revenue'], 0); ?></span>
                        </div>
                    </div>
                    <div class="relative" style="height: 280px;"><canvas id="overviewSalesChart"></canvas></div>
                </div>
            </div>

            <!-- Chart Statistics Summary -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-lg p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Completed Orders</p>
                            <p class="text-xl font-bold text-white"><?php echo $stats['completed_orders']; ?></p>
                            <p class="text-xs text-green-400"><?php echo $stats['total_orders'] > 0 ? round(($stats['completed_orders'] / $stats['total_orders']) * 100, 1) : 0; ?>% of total</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-lg p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Pending + Processing</p>
                            <p class="text-xl font-bold text-white"><?php echo $stats['pending_orders'] + $stats['processing_orders']; ?></p>
                            <p class="text-xs text-blue-400">Requires attention</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-lg p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Average Order Value</p>
                            <p class="text-xl font-bold text-white">₱<?php echo number_format($stats['avg_order_value'], 0); ?></p>
                            <p class="text-xs text-purple-400">Per completed order</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <a href="categories.php" class="content-card quick-action-card p-6 rounded-xl text-center hover:border-blue-500/50 transition group">
                    <div class="mb-3 flex justify-center">
                        <div class="icon-container icon-blue">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                        </div>
                    </div>
                    <div class="text-white font-bold text-base mb-2">Categories</div>
                    <div class="flex items-center justify-center gap-2">
                        <div class="text-2xl font-bold text-blue-400"><?php echo $stats['categories']; ?></div>
                        <span class="text-xs text-slate-500">total</span>
                    </div>
                    <div class="mt-2 text-xs text-slate-400 group-hover:text-blue-400 transition">Manage →</div>
                </a>
                <a href="products.php" class="content-card quick-action-card p-6 rounded-xl text-center hover:border-yellow-500/50 transition group">
                    <div class="mb-3 flex justify-center">
                        <div class="icon-container icon-yellow">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                    </div>
                    <div class="text-white font-bold text-base mb-2">Products</div>
                    <div class="flex items-center justify-center gap-2">
                        <div class="text-2xl font-bold text-yellow-400"><?php echo $stats['products']; ?></div>
                        <span class="text-xs text-slate-500">items</span>
                    </div>
                    <div class="mt-2 text-xs text-slate-400 group-hover:text-yellow-400 transition">Manage →</div>
                </a>
                <a href="stocks.php" class="content-card quick-action-card p-6 rounded-xl text-center hover:border-green-500/50 transition group">
                    <div class="mb-3 flex justify-center">
                        <div class="icon-container icon-green">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                    </div>
                    <div class="text-white font-bold text-base mb-2">Stock</div>
                    <div class="flex items-center justify-center gap-2">
                        <?php if ($stats['low_stock'] > 0): ?>
                            <div class="text-2xl font-bold text-orange-400"><?php echo $stats['low_stock']; ?></div>
                            <span class="text-xs text-orange-400">low</span>
                        <?php else: ?>
                            <div class="text-2xl font-bold text-green-400">✓</div>
                            <span class="text-xs text-green-400">healthy</span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-2 text-xs text-slate-400 group-hover:text-green-400 transition">Manage →</div>
                </a>
                <a href="users.php" class="content-card quick-action-card p-6 rounded-xl text-center hover:border-purple-500/50 transition group">
                    <div class="mb-3 flex justify-center">
                        <div class="icon-container icon-purple">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        </div>
                    </div>
                    <div class="text-white font-bold text-base mb-2">Users</div>
                    <div class="flex items-center justify-center gap-2">
                        <div class="text-2xl font-bold text-purple-400"><?php echo $stats['users']; ?></div>
                        <span class="text-xs text-slate-500">active</span>
                    </div>
                    <div class="mt-2 text-xs text-slate-400 group-hover:text-purple-400 transition">Manage →</div>
                </a>
            </div>
            </div>
            <!-- End Overview Tab -->

            <!-- Sales & Revenue Tab -->
            <div id="tab-sales" class="tab-content">
                <!-- Charts Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Sales Trend Chart -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <div>
                                <h2 class="chart-title">
                                    <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                    Sales & Revenue Trend
                                </h2>
                                <p class="chart-subtitle mt-1"><?php echo date('M j', strtotime($start_date)); ?> - <?php echo date('M j, Y', strtotime($end_date)); ?> (<?php echo $days_in_range; ?> days)</p>
                            </div>
                            <div>
                                <span class="chart-badge success">₱<?php echo number_format($stats['total_revenue'], 0); ?></span>
                            </div>
                        </div>
                        <div class="relative" style="height: 320px;"><canvas id="salesChart"></canvas></div>
                    </div>

                    <!-- Category Distribution Chart -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <div>
                                <h2 class="chart-title">
                                    <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                                    Category Revenue Distribution
                                </h2>
                                <p class="chart-subtitle mt-1"><?php echo date('M j', strtotime($start_date)); ?> - <?php echo date('M j, Y', strtotime($end_date)); ?> • Adds to 100%</p>
                            </div>
                            <div>
                                <span class="chart-badge primary"><?php echo $stats['products']; ?> Products</span>
                            </div>
                        </div>
                        <div class="relative" style="height: 320px;"><canvas id="categoryChart"></canvas></div>
                    </div>
                </div>

                <!-- Revenue Metrics -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Today's Revenue</h3>
                        <p class="text-3xl font-bold text-green-400">₱<?php echo number_format($stats['today_revenue'], 2); ?></p>
                        <p class="text-xs text-slate-500 mt-1"><?php echo $stats['today_orders']; ?> orders</p>
                    </div>
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Monthly Revenue</h3>
                        <p class="text-3xl font-bold text-white">₱<?php echo number_format($stats['total_revenue'], 2); ?></p>
                        <p class="text-xs text-slate-500 mt-1">Last 30 days</p>
                    </div>
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Avg Order Value</h3>
                        <p class="text-3xl font-bold text-blue-400">₱<?php echo number_format($stats['avg_order_value'], 2); ?></p>
                        <p class="text-xs text-slate-500 mt-1">Per completed order</p>
                    </div>
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Stock Value</h3>
                        <p class="text-3xl font-bold text-purple-400">₱<?php echo number_format($stats['stock_value'], 0); ?></p>
                        <p class="text-xs text-slate-500 mt-1">Total inventory</p>
                    </div>
                </div>

                <!-- Sales Performance Analysis -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Revenue Breakdown -->
                    <div class="content-card p-6 rounded-lg">
                        <h3 class="font-heading text-lg font-semibold text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Revenue Analysis
                        </h3>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center p-3 bg-slate-700/30 rounded-lg">
                                <span class="text-sm text-slate-300">Total Revenue</span>
                                <span class="text-lg font-bold text-green-400">₱<?php echo number_format($stats['total_revenue'], 2); ?></span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-slate-700/30 rounded-lg">
                                <span class="text-sm text-slate-300">Completed Orders</span>
                                <span class="text-lg font-bold text-blue-400"><?php echo $stats['completed_orders']; ?></span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-slate-700/30 rounded-lg">
                                <span class="text-sm text-slate-300">Average Per Order</span>
                                <span class="text-lg font-bold text-purple-400">₱<?php echo number_format($stats['avg_order_value'], 2); ?></span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-gradient-to-r from-green-500/10 to-blue-500/10 border border-green-500/20 rounded-lg">
                                <span class="text-sm text-slate-300 font-medium">Revenue vs Previous Period</span>
                                <span class="text-lg font-bold <?php echo $stats['revenue_change'] >= 0 ? 'text-green-400' : 'text-red-400'; ?>">
                                    <?php echo $stats['revenue_change'] >= 0 ? '↑' : '↓'; ?> <?php echo abs(round($stats['revenue_change'], 1)); ?>%
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Order Performance -->
                    <div class="content-card p-6 rounded-lg">
                        <h3 class="font-heading text-lg font-semibold text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            Order Performance
                        </h3>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center p-3 bg-slate-700/30 rounded-lg">
                                <span class="text-sm text-slate-300">Total Orders</span>
                                <span class="text-lg font-bold text-white"><?php echo $stats['total_orders']; ?></span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3 bg-yellow-500/10 border border-yellow-500/20 rounded-lg">
                                    <p class="text-xs text-slate-400 mb-1">Pending</p>
                                    <p class="text-xl font-bold text-yellow-400"><?php echo $stats['pending_orders']; ?></p>
                                </div>
                                <div class="p-3 bg-blue-500/10 border border-blue-500/20 rounded-lg">
                                    <p class="text-xs text-slate-400 mb-1">Processing</p>
                                    <p class="text-xl font-bold text-blue-400"><?php echo $stats['processing_orders']; ?></p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3 bg-green-500/10 border border-green-500/20 rounded-lg">
                                    <p class="text-xs text-slate-400 mb-1">Completed</p>
                                    <p class="text-xl font-bold text-green-400"><?php echo $stats['completed_orders']; ?></p>
                                    <p class="text-xs text-green-400 mt-1"><?php echo $stats['total_orders'] > 0 ? round(($stats['completed_orders'] / $stats['total_orders']) * 100, 1) : 0; ?>%</p>
                                </div>
                                <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-lg">
                                    <p class="text-xs text-slate-400 mb-1">Cancelled</p>
                                    <p class="text-xl font-bold text-red-400"><?php echo $stats['cancelled_orders']; ?></p>
                                    <p class="text-xs text-red-400 mt-1"><?php echo $stats['total_orders'] > 0 ? round(($stats['cancelled_orders'] / $stats['total_orders']) * 100, 1) : 0; ?>%</p>
                                </div>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-gradient-to-r from-blue-500/10 to-purple-500/10 border border-blue-500/20 rounded-lg">
                                <span class="text-sm text-slate-300 font-medium">Order Growth Rate</span>
                                <span class="text-lg font-bold <?php echo $stats['orders_change'] >= 0 ? 'text-green-400' : 'text-red-400'; ?>">
                                    <?php echo $stats['orders_change'] >= 0 ? '↑' : '↓'; ?> <?php echo abs(round($stats['orders_change'], 1)); ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Key Insights -->
                <div class="content-card p-6 rounded-lg mb-8">
                    <h3 class="font-heading text-lg font-semibold text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                        </svg>
                        Performance Insights
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 bg-gradient-to-br from-green-500/10 to-green-600/5 border border-green-500/20 rounded-lg">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-400">Success Rate</p>
                                    <p class="text-2xl font-bold text-green-400"><?php echo $stats['total_orders'] > 0 ? round(($stats['completed_orders'] / $stats['total_orders']) * 100, 1) : 0; ?>%</p>
                                </div>
                            </div>
                            <p class="text-xs text-slate-400">Orders successfully completed</p>
                        </div>
                        
                        <div class="p-4 bg-gradient-to-br from-blue-500/10 to-blue-600/5 border border-blue-500/20 rounded-lg">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"/>
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-400">Today's Sales</p>
                                    <p class="text-2xl font-bold text-blue-400">₱<?php echo number_format($stats['today_revenue'], 0); ?></p>
                                </div>
                            </div>
                            <p class="text-xs text-slate-400">Revenue generated today</p>
                        </div>
                        
                        <div class="p-4 bg-gradient-to-br from-purple-500/10 to-purple-600/5 border border-purple-500/20 rounded-lg">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-purple-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-400">Active Orders</p>
                                    <p class="text-2xl font-bold text-purple-400"><?php echo $stats['pending_orders'] + $stats['processing_orders']; ?></p>
                                </div>
                            </div>
                            <p class="text-xs text-slate-400">Orders being processed</p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End Sales Tab -->

            <!-- Products & Stock Tab -->
            <div id="tab-products" class="tab-content">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Top Products -->
                    <div class="content-card p-6 rounded-lg">
                        <h2 class="font-heading text-lg font-semibold text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                            Top Selling Products (30d)
                        </h2>
                        <div class="space-y-3">
                            <?php if (count($top_products) > 0): ?>
                                <?php foreach ($top_products as $index => $product): ?>
                                <div class="info-panel-item flex items-center justify-between p-3 rounded-lg">
                                    <div class="flex items-center space-x-3 flex-1 min-w-0">
                                        <div class="relative">
                                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-slate-700 to-slate-800 flex-shrink-0 flex items-center justify-center overflow-hidden border border-slate-600/50">
                                                <?php if (!empty($product['main_image'])): ?>
                                                <img src="uploads/products/<?php echo htmlspecialchars($product['main_image']); ?>" alt="" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                                                <?php endif; ?>
                                            </div>
                                            <div class="absolute -top-1 -left-1 w-5 h-5 bg-yellow-500 rounded-full flex items-center justify-center text-[10px] font-bold text-black">
                                                <?php echo $index + 1; ?>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-white truncate"><?php echo htmlspecialchars($product['name']); ?></p>
                                            <p class="text-xs text-slate-400"><span class="text-yellow-400"><?php echo $product['total_sold']; ?></span> units sold</p>
                                        </div>
                                    </div>
                                    <div class="text-right ml-3">
                                        <p class="text-sm font-bold text-green-400">₱<?php echo number_format($product['revenue'], 0); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8 text-slate-500">
                                    <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                                    <p class="text-sm">No sales data available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Low Stock Alert -->
                    <div class="content-card p-6 rounded-lg">
                        <h2 class="font-heading text-lg font-semibold text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            Low Stock Alert
                        </h2>
                        <div class="space-y-3">
                            <?php if (count($low_stock_items) > 0): ?>
                                <?php foreach ($low_stock_items as $item): ?>
                                <div class="info-panel-item p-3 rounded-lg border-l-2 border-red-500/50">
                                    <div class="flex justify-between items-start mb-2">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-semibold text-white truncate"><?php echo htmlspecialchars($item['name']); ?></p>
                                            <p class="text-xs text-slate-400"><?php echo htmlspecialchars($item['category'] ?? 'Uncategorized'); ?></p>
                                        </div>
                                        <span class="ml-2 px-2 py-1 bg-red-500/10 text-red-400 text-xs font-bold rounded">
                                            <?php echo $item['quantity']; ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-xs text-slate-500">Stock Level</span>
                                            <span class="text-xs font-medium text-red-400">
                                                <?php echo round(($item['quantity'] / max($item['min_quantity'], 1)) * 100); ?>%
                                            </span>
                                        </div>
                                        <div class="w-full bg-slate-700/50 rounded-full h-2 overflow-hidden">
                                            <?php 
                                                $percentage = ($item['quantity'] / max($item['min_quantity'], 1)) * 100;
                                                $barColor = $percentage <= 25 ? 'bg-red-500' : ($percentage <= 50 ? 'bg-orange-500' : 'bg-yellow-500');
                                                $barWidth = min(100, $percentage);
                                            ?>
                                            <div class="h-2 rounded-full progress-bar transition-all duration-1000 <?php echo $barColor; ?>" style="width: <?php echo $barWidth; ?>%"></div>
                                        </div>
                                        <div class="flex justify-between mt-1">
                                            <span class="text-xs text-slate-600">0</span>
                                            <span class="text-xs text-slate-500">Min: <?php echo $item['min_quantity']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8 text-slate-500">
                                    <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <p class="text-sm">All stocks are healthy</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Product Stats -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Total Products</h3>
                        <p class="text-3xl font-bold text-white"><?php echo $stats['products']; ?></p>
                        <p class="text-xs text-slate-500 mt-1"><?php echo $stats['categories']; ?> categories</p>
                    </div>
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Stock Units</h3>
                        <p class="text-3xl font-bold text-blue-400"><?php echo number_format($stats['total_units']); ?></p>
                        <p class="text-xs text-slate-500 mt-1">Total in inventory</p>
                    </div>
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Stock Health</h3>
                        <p class="text-3xl font-bold text-green-400"><?php echo $stats['healthy_stock']; ?></p>
                        <p class="text-xs text-slate-500 mt-1"><?php echo $stats['low_stock']; ?> low, <?php echo $stats['out_of_stock']; ?> out</p>
                    </div>
                </div>
            </div>
            <!-- End Products Tab -->

            <!-- Customers & Orders Tab -->
            <div id="tab-customers" class="tab-content">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Recent Orders -->
                    <div class="content-card p-6 rounded-lg">
                        <h2 class="font-heading text-lg font-semibold text-white mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                            Recent Orders
                        </h2>
                        <div class="space-y-3">
                            <?php if (count($recent_orders) > 0): ?>
                                <?php foreach ($recent_orders as $order): ?>
                                <div class="info-panel-item p-3 rounded-lg">
                                    <div class="flex justify-between items-start mb-2">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-semibold text-white truncate"><?php echo htmlspecialchars($order['customer_name']); ?></p>
                                            <p class="text-xs text-slate-400 font-mono mt-0.5">#<?php echo htmlspecialchars($order['order_number']); ?></p>
                                        </div>
                                        <span class="status-badge status-<?php echo $order['status']; ?> ml-2"><?php echo ucfirst($order['status']); ?></span>
                                    </div>
                                    <div class="flex justify-between items-center mt-2 pt-2 border-t border-slate-700/50">
                                        <p class="text-sm font-bold text-green-400">₱<?php echo number_format($order['total_amount'], 2); ?></p>
                                        <p class="text-xs text-slate-500"><?php echo date('M j, g:i A', strtotime($order['created_at'])); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8 text-slate-500">
                                    <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <p class="text-sm">No orders yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Order Statistics -->
                    <div class="content-card p-6 rounded-lg">
                        <h2 class="font-heading text-lg font-semibold text-white mb-4">Order Status Overview</h2>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between p-3 bg-green-500/10 rounded-lg border border-green-500/20">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-green-500/20 rounded-full flex items-center justify-center">
                                        <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-white">Completed</p>
                                        <p class="text-xs text-slate-400">Successfully delivered</p>
                                    </div>
                                </div>
                                <p class="text-2xl font-bold text-green-400"><?php echo $stats['completed_orders']; ?></p>
                            </div>

                            <div class="flex items-center justify-between p-3 bg-yellow-500/10 rounded-lg border border-yellow-500/20">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-yellow-500/20 rounded-full flex items-center justify-center">
                                        <svg class="w-5 h-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-white">Pending</p>
                                        <p class="text-xs text-slate-400">Awaiting processing</p>
                                    </div>
                                </div>
                                <p class="text-2xl font-bold text-yellow-400"><?php echo $stats['pending_orders']; ?></p>
                            </div>

                            <div class="flex items-center justify-between p-3 bg-blue-500/10 rounded-lg border border-blue-500/20">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-500/20 rounded-full flex items-center justify-center">
                                        <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-white">Processing</p>
                                        <p class="text-xs text-slate-400">Being prepared</p>
                                    </div>
                                </div>
                                <p class="text-2xl font-bold text-blue-400"><?php echo $stats['processing_orders']; ?></p>
                            </div>

                            <div class="flex items-center justify-between p-3 bg-red-500/10 rounded-lg border border-red-500/20">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-red-500/20 rounded-full flex items-center justify-center">
                                        <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-white">Cancelled</p>
                                        <p class="text-xs text-slate-400">Not completed</p>
                                    </div>
                                </div>
                                <p class="text-2xl font-bold text-red-400"><?php echo $stats['cancelled_orders']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Stats -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Total Users</h3>
                        <p class="text-3xl font-bold text-purple-400"><?php echo $stats['users']; ?></p>
                        <p class="text-xs text-slate-500 mt-1">Registered accounts</p>
                    </div>
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Total Orders</h3>
                        <p class="text-3xl font-bold text-white"><?php echo $stats['total_orders']; ?></p>
                        <p class="text-xs text-slate-500 mt-1">Last 30 days</p>
                    </div>
                    <div class="content-card p-5 rounded-lg">
                        <h3 class="text-sm font-medium text-slate-400 mb-2">Avg per Order</h3>
                        <p class="text-3xl font-bold text-blue-400">₱<?php echo number_format($stats['avg_order_value'], 2); ?></p>
                        <p class="text-xs text-slate-500 mt-1">Order value</p>
                    </div>
                </div>
            </div>
            <!-- End Customers Tab -->
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        document.addEventListener("DOMContentLoaded", function() {
            // Chart.js global configuration for better readability
            Chart.defaults.color = '#ffffff';
            Chart.defaults.borderColor = 'rgba(71, 85, 105, 0.3)';
            Chart.defaults.font.family = "'Inter', -apple-system, sans-serif";
            Chart.defaults.font.size = 13;
            Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(15, 23, 42, 0.95)';
            Chart.defaults.plugins.tooltip.titleColor = '#ffffff';
            Chart.defaults.plugins.tooltip.bodyColor = '#ffffff';
            Chart.defaults.plugins.tooltip.borderColor = 'rgba(71, 85, 105, 0.5)';
            Chart.defaults.plugins.tooltip.borderWidth = 1;
            Chart.defaults.plugins.tooltip.padding = 12;
            Chart.defaults.plugins.tooltip.displayColors = true;
            Chart.defaults.plugins.tooltip.boxWidth = 12;
            Chart.defaults.plugins.tooltip.boxHeight = 12;

            // Initialize chart variables
            let salesChartInstance = null;
            let categoryChartInstance = null;
            let orderStatusChart = null;
            let overviewSalesChart = null;

            // Sales Trend Chart (Line + Bar combination) - Enhanced with interactions
            const salesCtx = document.getElementById('salesChart');
            if (salesCtx) {
                const gradient = salesCtx.getContext('2d').createLinearGradient(0, 0, 0, 300);
                gradient.addColorStop(0, 'rgba(34, 197, 94, 0.3)');
                gradient.addColorStop(1, 'rgba(34, 197, 94, 0.0)');

                salesChartInstance = new Chart(salesCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($dates_labels); ?>,
                        datasets: [
                            {
                                label: 'Revenue (₱)',
                                data: <?php echo json_encode($sales_data); ?>,
                                borderColor: '#22c55e',
                                backgroundColor: gradient,
                                borderWidth: 3,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 6,
                                pointHoverRadius: 9,
                                pointBackgroundColor: '#22c55e',
                                pointBorderColor: '#0f172a',
                                pointBorderWidth: 2,
                                pointHoverBackgroundColor: '#fff',
                                pointHoverBorderColor: '#22c55e',
                                pointHoverBorderWidth: 3,
                                yAxisID: 'y',
                                pointStyle: 'circle'
                            },
                            {
                                label: 'Orders',
                                data: <?php echo json_encode($orders_data); ?>,
                                type: 'bar',
                                backgroundColor: 'rgba(59, 130, 246, 0.6)',
                                borderColor: '#3b82f6',
                                borderWidth: 2,
                                borderRadius: 8,
                                borderSkipped: false,
                                yAxisID: 'y1',
                                hoverBackgroundColor: 'rgba(59, 130, 246, 0.8)'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        onClick: (event, elements) => {
                            if (elements.length > 0) {
                                const dataIndex = elements[0].index;
                                const label = salesChartInstance.data.labels[dataIndex];
                                const revenue = salesChartInstance.data.datasets[0].data[dataIndex];
                                const orders = salesChartInstance.data.datasets[1].data[dataIndex];
                                alert(`${label}\n\n💰 Revenue: ₱${revenue.toLocaleString()}\n📦 Orders: ${orders}\n\n📈 Avg per Order: ₱${(revenue/orders || 0).toLocaleString(undefined, {maximumFractionDigits: 2})}`);
                            }
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    boxHeight: 12,
                                    padding: 15,
                                    font: { size: 12, weight: '500' },
                                    color: '#ffffff',
                                    usePointStyle: true
                                },
                                onClick: (e, legendItem, legend) => {
                                    const index = legendItem.datasetIndex;
                                    const chart = legend.chart;
                                    const meta = chart.getDatasetMeta(index);
                                    meta.hidden = !meta.hidden;
                                    chart.update();
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                titleColor: '#ffffff',
                                bodyColor: '#ffffff',
                                borderColor: 'rgba(71, 85, 105, 0.5)',
                                borderWidth: 1,
                                padding: 15,
                                displayColors: true,
                                titleFont: { size: 14, weight: 'bold' },
                                bodyFont: { size: 13 },
                                callbacks: {
                                    title: function(context) {
                                        return '📅 ' + context[0].label;
                                    },
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed.y !== null) {
                                            if (context.datasetIndex === 0) {
                                                label += '₱' + context.parsed.y.toLocaleString();
                                            } else {
                                                label += context.parsed.y + ' orders';
                                            }
                                        }
                                        return label;
                                    },
                                    afterBody: function(context) {
                                        if (context.length > 1) {
                                            const revenue = context[0].parsed.y;
                                            const orders = context[1].parsed.y;
                                            if (orders > 0) {
                                                return '\nAvg/Order: ₱' + (revenue / orders).toLocaleString(undefined, {maximumFractionDigits: 2});
                                            }
                                        }
                                        return '';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                beginAtZero: true,
                                grid: { color: 'rgba(51, 65, 85, 0.3)' },
                                ticks: {
                                    color: '#ffffff',
                                    callback: function(value) {
                                        return '₱' + value.toLocaleString();
                                    }
                                }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                beginAtZero: true,
                                grid: { drawOnChartArea: false },
                                ticks: {
                                    color: '#ffffff',
                                    callback: function(value) {
                                        return value;
                                    }
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { color: '#ffffff' }
                            }
                        },
                        animation: {
                            duration: 2000,
                            easing: 'easeInOutCubic',
                            onComplete: function() {
                                this.options.animation.duration = 800;
                            }
                        }
                    }
                });
            }

            // Category Distribution Doughnut Chart (Revenue-based with accurate percentages)
            const categoryCtx = document.getElementById('categoryChart');
            if (categoryCtx) {
                const categoryData = <?php echo json_encode(array_column($category_data, 'revenue')); ?>;
                const categoryLabels = <?php echo json_encode(array_column($category_data, 'name')); ?>;
                const categoryItemsSold = <?php echo json_encode(array_column($category_data, 'items_sold')); ?>;
                
                // Calculate total for accurate percentage
                const totalRevenue = categoryData.reduce((a, b) => a + b, 0);
                
                // Generate colors with hover variants
                const colors = [
                    '#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', 
                    '#ef4444', '#06b6d4', '#ec4899', '#14b8a6'
                ];
                const hoverColors = [
                    '#60a5fa', '#34d399', '#fbbf24', '#a78bfa',
                    '#f87171', '#22d3ee', '#f472b6', '#2dd4bf'
                ];

                categoryChartInstance = new Chart(categoryCtx, {
                    type: 'doughnut',
                    data: {
                        labels: categoryLabels,
                        datasets: [{
                            data: categoryData,
                            backgroundColor: colors,
                            hoverBackgroundColor: hoverColors,
                            borderColor: '#0f172a',
                            borderWidth: 4,
                            hoverOffset: 20,
                            hoverBorderColor: '#fff',
                            hoverBorderWidth: 3,
                            spacing: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    padding: 18,
                                    font: { size: 13, weight: '500' },
                                    color: '#ffffff',
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    boxWidth: 10,
                                    boxHeight: 10,
                                    generateLabels: function(chart) {
                                        const data = chart.data;
                                        if (data.labels.length && data.datasets.length) {
                                            const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                                            
                                            if (total === 0) return [];
                                            
                                            // Calculate exact percentages
                                            const exactPercentages = data.datasets[0].data.map(v => (v / total) * 100);
                                            
                                            // Round to 1 decimal place
                                            let percentages = exactPercentages.map(p => Math.round(p * 10) / 10);
                                            
                                            // Calculate sum and adjust to exactly 100%
                                            let sum = percentages.reduce((a, b) => a + b, 0);
                                            let diff = 100 - sum;
                                            
                                            // If difference exists, add it to the largest value
                                            if (Math.abs(diff) > 0.05) {
                                                const maxIndex = exactPercentages.indexOf(Math.max(...exactPercentages));
                                                percentages[maxIndex] = Math.round((percentages[maxIndex] + diff) * 10) / 10;
                                            }
                                            
                                            return data.labels.map((label, i) => {
                                                return {
                                                    text: `${label}: ${percentages[i].toFixed(1)}%`,
                                                    fillStyle: data.datasets[0].backgroundColor[i],
                                                    strokeStyle: data.datasets[0].backgroundColor[i],
                                                    fontColor: '#ffffff',
                                                    hidden: false,
                                                    index: i
                                                };
                                            });
                                        }
                                        return [];
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                titleColor: '#ffffff',
                                bodyColor: '#ffffff',
                                borderColor: 'rgba(71, 85, 105, 0.5)',
                                borderWidth: 1,
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        // Proportional percentage: (value/total)*100
                                        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                        const items = categoryItemsSold[context.dataIndex];
                                        return [
                                            label,
                                            'Revenue: ₱' + value.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}),
                                            'Items Sold: ' + items.toLocaleString(),
                                            'Percentage: ' + percentage + '%'
                                        ];
                                    }
                                }
                            }
                        },
                        cutout: '65%',
                        animation: {
                            animateRotate: true,
                            animateScale: true,
                            duration: 1500,
                            easing: 'easeInOutQuart'
                        }
                    }
                });
            }

            // Overview Order Status Chart
            const overviewOrderCtx = document.getElementById('overviewOrderChart');
            if (overviewOrderCtx) {
                const orderStatusData = <?php echo json_encode(array_column($order_status_data, 'count')); ?>;
                const orderStatusLabels = <?php echo json_encode(array_column($order_status_data, 'status')); ?>;
                
                const statusColors = {
                    'pending': '#f59e0b',
                    'processing': '#3b82f6',
                    'completed': '#10b981',
                    'cancelled': '#ef4444',
                    'refunded': '#8b5cf6'
                };
                
                const bgColors = orderStatusLabels.map(status => statusColors[status] || '#64748b');
                const hoverBgColors = {
                    'pending': '#fbbf24',
                    'processing': '#60a5fa',
                    'completed': '#34d399',
                    'cancelled': '#f87171',
                    'refunded': '#a78bfa'
                };
                const hoverColors = orderStatusLabels.map(status => hoverBgColors[status] || '#94a3b8');

                orderStatusChart = new Chart(overviewOrderCtx, {
                    type: 'doughnut',
                    data: {
                        labels: orderStatusLabels.map(s => s.charAt(0).toUpperCase() + s.slice(1)),
                        datasets: [{
                            data: orderStatusData,
                            backgroundColor: bgColors,
                            hoverBackgroundColor: hoverColors,
                            borderColor: '#0f172a',
                            borderWidth: 4,
                            hoverOffset: 20,
                            hoverBorderColor: '#fff',
                            hoverBorderWidth: 3,
                            spacing: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    padding: 18,
                                    font: { size: 13, weight: '500' },
                                    color: '#ffffff',
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    boxWidth: 10,
                                    boxHeight: 10,
                                    generateLabels: function(chart) {
                                        const data = chart.data;
                                        if (data.labels.length && data.datasets.length) {
                                            const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                                            
                                            if (total === 0) return [];
                                            
                                            // Calculate exact percentages
                                            const exactPercentages = data.datasets[0].data.map(v => (v / total) * 100);
                                            
                                            // Round to 1 decimal place
                                            let percentages = exactPercentages.map(p => Math.round(p * 10) / 10);
                                            
                                            // Calculate sum and adjust to exactly 100%
                                            let sum = percentages.reduce((a, b) => a + b, 0);
                                            let diff = 100 - sum;
                                            
                                            // If difference exists, add it to the largest value
                                            if (Math.abs(diff) > 0.05) {
                                                const maxIndex = exactPercentages.indexOf(Math.max(...exactPercentages));
                                                percentages[maxIndex] = Math.round((percentages[maxIndex] + diff) * 10) / 10;
                                            }
                                            
                                            return data.labels.map((label, i) => {
                                                const value = data.datasets[0].data[i];
                                                return {
                                                    text: `${label}: ${value} (${percentages[i].toFixed(1)}%)`,
                                                    fillStyle: data.datasets[0].backgroundColor[i],
                                                    strokeStyle: data.datasets[0].backgroundColor[i],
                                                    fontColor: '#ffffff',
                                                    hidden: false,
                                                    index: i
                                                };
                                            });
                                        }
                                        return [];
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                titleColor: '#ffffff',
                                bodyColor: '#ffffff',
                                borderColor: 'rgba(71, 85, 105, 0.5)',
                                borderWidth: 1,
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        // Proportional percentage: (value/total)*100
                                        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                        return `${label}: ${value} orders (${percentage}%)`;
                                    }
                                }
                            }
                        },
                        cutout: '68%',
                        animation: {
                            animateRotate: true,
                            animateScale: true,
                            duration: 1800,
                            easing: 'easeInOutCubic'
                        }
                    }
                });
            }

            // Overview Monthly Sales Chart
            const overviewSalesCtx = document.getElementById('overviewSalesChart');
            if (overviewSalesCtx) {
                const monthlyRevenueData = <?php echo json_encode($monthly_sales_data['revenue']); ?>;
                const monthlyOrdersData = <?php echo json_encode($monthly_sales_data['orders']); ?>;
                const monthlyLabels = <?php echo json_encode($monthly_labels); ?>;
                
                const gradient = overviewSalesCtx.getContext('2d').createLinearGradient(0, 0, 0, 280);
                gradient.addColorStop(0, 'rgba(139, 92, 246, 0.3)');
                gradient.addColorStop(1, 'rgba(139, 92, 246, 0.0)');
                
                const gradient2 = overviewSalesCtx.getContext('2d').createLinearGradient(0, 0, 0, 280);
                gradient2.addColorStop(0, 'rgba(6, 182, 212, 0.2)');
                gradient2.addColorStop(1, 'rgba(6, 182, 212, 0.0)');

                overviewSalesChart = new Chart(overviewSalesCtx, {
                    type: 'line',
                    data: {
                        labels: monthlyLabels,
                        datasets: [
                            {
                                label: 'Revenue (₱)',
                                data: monthlyRevenueData,
                                borderColor: '#8b5cf6',
                                backgroundColor: gradient,
                                borderWidth: 3,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 6,
                                pointHoverRadius: 9,
                                pointBackgroundColor: '#8b5cf6',
                                pointBorderColor: '#0f172a',
                                pointBorderWidth: 2,
                                pointHoverBackgroundColor: '#fff',
                                pointHoverBorderColor: '#8b5cf6',
                                pointHoverBorderWidth: 3,
                                yAxisID: 'y'
                            },
                            {
                                label: 'Orders',
                                data: monthlyOrdersData,
                                borderColor: '#06b6d4',
                                backgroundColor: gradient2,
                                borderWidth: 2,
                                fill: true,
                                tension: 0.4,
                                pointRadius: 5,
                                pointHoverRadius: 8,
                                pointBackgroundColor: '#06b6d4',
                                pointBorderColor: '#0f172a',
                                pointBorderWidth: 2,
                                pointHoverBackgroundColor: '#fff',
                                pointHoverBorderColor: '#06b6d4',
                                pointHoverBorderWidth: 3,
                                yAxisID: 'y1',
                                pointStyle: 'rectRounded'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        onClick: (event, elements) => {
                            if (elements.length > 0) {
                                const dataIndex = elements[0].index;
                                const period = monthlyLabels[dataIndex];
                                const revenue = monthlyRevenueData[dataIndex];
                                const orders = monthlyOrdersData[dataIndex];
                                const avgOrder = orders > 0 ? (revenue / orders) : 0;
                                alert(`📅 ${period}\n\n💰 Revenue: ₱${revenue.toLocaleString()}\n📦 Orders: ${orders}\nAvg/Order: ₱${avgOrder.toLocaleString(undefined, {maximumFractionDigits: 2})}\n\n💡 Period performance summary`);
                            }
                        },
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    boxHeight: 12,
                                    padding: 15,
                                    font: { size: 13 },
                                    color: '#ffffff',
                                    usePointStyle: true
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed.y !== null) {
                                            if (context.datasetIndex === 0) {
                                                label += '₱' + context.parsed.y.toLocaleString();
                                            } else {
                                                label += context.parsed.y + ' orders';
                                            }
                                        }
                                        return label;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                beginAtZero: true,
                                grid: { color: 'rgba(51, 65, 85, 0.3)' },
                                ticks: {
                                    color: '#ffffff',
                                    callback: function(value) {
                                        return '₱' + (value / 1000).toFixed(0) + 'k';
                                    }
                                }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                beginAtZero: true,
                                grid: { drawOnChartArea: false },
                                ticks: {
                                    color: '#ffffff',
                                    callback: function(value) {
                                        return value;
                                    }
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { color: '#ffffff' }
                            }
                        },
                        animation: {
                            duration: 1800,
                            easing: 'easeInOutCubic'
                        }
                    }
                });
            }

            // Add click-to-copy functionality for order numbers
            document.querySelectorAll('.font-mono').forEach(el => {
                el.style.cursor = 'pointer';
                el.title = 'Click to copy';
                el.addEventListener('click', function() {
                    const text = this.textContent;
                    navigator.clipboard.writeText(text.replace('#', '')).then(() => {
                        const original = this.textContent;
                        this.textContent = '✓ Copied!';
                        this.style.color = '#22c55e';
                        setTimeout(() => {
                            this.textContent = original;
                            this.style.color = '';
                        }, 1500);
                    });
                });
            });

            // Store chart instances for potential future use
            window.chartInstances = {
                sales: salesChartInstance,
                category: categoryChartInstance,
                orderStatus: orderStatusChart,
                overviewSales: overviewSalesChart
            };

            // Tab switching function
            window.switchTab = function(tabName, buttonElement) {
                // Hide all tab contents
                document.querySelectorAll('.tab-content').forEach(tab => {
                    tab.classList.remove('active');
                });
                
                // Remove active class from all tab buttons
                document.querySelectorAll('.tab-button').forEach(btn => {
                    btn.classList.remove('active');
                });
                
                // Show the selected tab
                const selectedTab = document.getElementById('tab-' + tabName);
                if (selectedTab) {
                    selectedTab.classList.add('active');
                }
                
                // Add active class to the clicked button
                if (buttonElement) {
                    buttonElement.classList.add('active');
                }
            };

            // Date range filter functions
            window.setDateRange = function(range) {
                // Show loading indicator
                showLoadingIndicator();
                
                const url = new URL(window.location.href);
                url.searchParams.set('range', range);
                url.searchParams.delete('start_date');
                url.searchParams.delete('end_date');
                window.location.href = url.toString();
            };

            window.toggleCustomRange = function() {
                const picker = document.getElementById('customRangePicker');
                const isHidden = picker.classList.contains('hidden');
                
                if (isHidden) {
                    picker.classList.remove('hidden');
                    // Update button state
                    document.querySelectorAll('.date-range-btn').forEach(btn => {
                        btn.classList.remove('bg-blue-600', 'text-white');
                        btn.classList.add('bg-slate-700/50', 'text-slate-300');
                    });
                    event.target.classList.remove('bg-slate-700/50', 'text-slate-300');
                    event.target.classList.add('bg-blue-600', 'text-white');
                }
            };

            window.applyCustomRange = function() {
                const startDate = document.getElementById('startDate').value;
                const endDate = document.getElementById('endDate').value;
                
                if (!startDate || !endDate) {
                    alert('Please select both start and end dates');
                    return;
                }
                
                if (new Date(startDate) > new Date(endDate)) {
                    alert('Start date must be before or equal to end date');
                    return;
                }
                
                // Show loading indicator
                showLoadingIndicator();
                
                const url = new URL(window.location.href);
                url.searchParams.set('range', 'custom');
                url.searchParams.set('start_date', startDate);
                url.searchParams.set('end_date', endDate);
                window.location.href = url.toString();
            };

            function showLoadingIndicator() {
                const overlay = document.createElement('div');
                overlay.id = 'loading-overlay';
                overlay.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0, 0, 0, 0.7);
                    backdrop-filter: blur(4px);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 9999;
                `;
                overlay.innerHTML = `
                    <div style="text-align: center;">
                        <div style="border: 4px solid rgba(59, 130, 246, 0.3); border-top: 4px solid #3b82f6; border-radius: 50%; width: 50px; height: 50px; animation: spin 1s linear infinite; margin: 0 auto;"></div>
                        <p style="color: white; margin-top: 16px; font-size: 14px;">Updating statistics...</p>
                    </div>
                `;
                document.body.appendChild(overlay);
                
                const style = document.createElement('style');
                style.textContent = '@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }';
                document.head.appendChild(style);
            }

            // Allow Enter key to apply custom range
            document.getElementById('startDate')?.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') applyCustomRange();
            });
            document.getElementById('endDate')?.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') applyCustomRange();
            });

            // Animate progress bars on load
            setTimeout(() => {
                document.querySelectorAll('.progress-bar').forEach(bar => {
                    const width = bar.style.width;
                    bar.style.width = '0%';
                    setTimeout(() => {
                        bar.style.width = width;
                    }, 100);
                });
            }, 500);

            // Real-time clock in header
            function updateTime() {
                const now = new Date();
                const timeStr = now.toLocaleTimeString('en-US', { 
                    hour: '2-digit', 
                    minute: '2-digit',
                    second: '2-digit'
                });
                const dateStr = now.toLocaleDateString('en-US', { 
                    weekday: 'short',
                    month: 'short', 
                    day: 'numeric',
                    year: 'numeric'
                });
                
                // Update if element exists
                const timeEl = document.getElementById('current-time');
                if (timeEl) {
                    timeEl.textContent = timeStr;
                }
                const dateEl = document.getElementById('current-date');
                if (dateEl) {
                    dateEl.textContent = dateStr;
                }
            }
            
            // Update time every second
            updateTime();
            setInterval(updateTime, 1000);
        });
    </script>
</body>
</html>
