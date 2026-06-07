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
            case 'delete':
                $id = intval($_POST['id']);
                
                $stmt = $conn->prepare("DELETE FROM audit_logs WHERE id = ?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    setSuccessToast('Audit log deleted successfully');
                } else {
                    setErrorToast('Error deleting audit log');
                }
                $stmt->close();
                header('Location: audit_logs.php');
                exit;
                break;
                
            case 'clear_old':
                $days = intval($_POST['days']);
                $date = date('Y-m-d H:i:s', strtotime("-$days days"));
                
                $stmt = $conn->prepare("DELETE FROM audit_logs WHERE created_at < ?");
                $stmt->bind_param("s", $date);
                
                if ($stmt->execute()) {
                    $affected = $stmt->affected_rows;
                    setSuccessToast("Deleted $affected old audit logs");
                } else {
                    setErrorToast('Error clearing old logs');
                }
                $stmt->close();
                header('Location: audit_logs.php');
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
$action_filter = isset($_GET['action']) ? $_GET['action'] : '';
$table_filter = isset($_GET['table_name']) ? $_GET['table_name'] : '';
$user_filter = isset($_GET['user_id']) ? $_GET['user_id'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';

// Build WHERE clause
$where_conditions = [];
$params = [];
$types = '';

if (!empty($action_filter)) {
    $where_conditions[] = "a.action = ?";
    $params[] = $action_filter;
    $types .= 's';
}

if (!empty($table_filter)) {
    $where_conditions[] = "a.table_name = ?";
    $params[] = $table_filter;
    $types .= 's';
}

if (!empty($user_filter)) {
    $where_conditions[] = "a.user_id = ?";
    $params[] = $user_filter;
    $types .= 'i';
}

if (!empty($search)) {
    $where_conditions[] = "(a.username LIKE ? OR a.description LIKE ? OR a.ip_address LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Build ORDER BY clause
$order_clause = match($sort_by) {
    'date_asc' => 'ORDER BY a.created_at ASC',
    'date_desc' => 'ORDER BY a.created_at DESC',
    'user_asc' => 'ORDER BY a.username ASC',
    'user_desc' => 'ORDER BY a.username DESC',
    'action_asc' => 'ORDER BY a.action ASC',
    'action_desc' => 'ORDER BY a.action DESC',
    default => 'ORDER BY a.created_at DESC'
};

// Get total count
$count_query = "SELECT COUNT(*) as count FROM audit_logs a $where_clause";
if (!empty($params)) {
    $stmt = $conn->prepare($count_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total_result = $stmt->get_result();
    $total_logs = $total_result->fetch_assoc()['count'];
    $stmt->close();
} else {
    $total_result = $conn->query($count_query);
    $total_logs = $total_result->fetch_assoc()['count'];
}
$total_pages = ceil($total_logs / $items_per_page);

// Get audit logs
$logs_query = "
    SELECT a.*, u.full_name
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.id
    $where_clause
    $order_clause
    LIMIT $items_per_page OFFSET $offset
";

if (!empty($params)) {
    $stmt = $conn->prepare($logs_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $logs = $stmt->get_result();
} else {
    $logs = $conn->query($logs_query);
}

// Get distinct actions for filter
$actions = $conn->query("SELECT DISTINCT action FROM audit_logs ORDER BY action");

// Get distinct tables for filter
$tables = $conn->query("SELECT DISTINCT table_name FROM audit_logs ORDER BY table_name");

// Get users for filter
$users = $conn->query("SELECT DISTINCT a.user_id, u.full_name, a.username 
                       FROM audit_logs a 
                       LEFT JOIN users u ON a.user_id = u.id 
                       WHERE a.user_id IS NOT NULL 
                       GROUP BY a.user_id, u.full_name, a.username 
                       ORDER BY u.full_name");

// Get audit log statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_logs,
        COUNT(DISTINCT user_id) as unique_users,
        SUM(CASE WHEN action = 'create' THEN 1 ELSE 0 END) as create_actions,
        SUM(CASE WHEN action = 'update' THEN 1 ELSE 0 END) as update_actions,
        SUM(CASE WHEN action = 'delete' THEN 1 ELSE 0 END) as delete_actions,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END) as last_24h
    FROM audit_logs
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs - Admin App</title>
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
        
        /* Dark scrollbar styling */
        .content-card::-webkit-scrollbar,
        .overflow-x-auto::-webkit-scrollbar {
            height: 12px;
            width: 12px;
        }
        
        .content-card::-webkit-scrollbar-track,
        .overflow-x-auto::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.5);
            border-radius: 6px;
        }
        
        .content-card::-webkit-scrollbar-thumb,
        .overflow-x-auto::-webkit-scrollbar-thumb {
            background: rgba(71, 85, 105, 0.6);
            border-radius: 6px;
            border: 2px solid rgba(15, 23, 42, 0.5);
            transition: background 0.3s ease;
        }
        
        .content-card::-webkit-scrollbar-thumb:hover,
        .overflow-x-auto::-webkit-scrollbar-thumb:hover {
            background: rgba(100, 116, 139, 0.8);
        }
        
        .content-card::-webkit-scrollbar-corner,
        .overflow-x-auto::-webkit-scrollbar-corner {
            background: rgba(15, 23, 42, 0.5);
        }
        
        /* Firefox scrollbar */
        .content-card,
        .overflow-x-auto {
            scrollbar-width: thin;
            scrollbar-color: rgba(71, 85, 105, 0.6) rgba(15, 23, 42, 0.5);
        }
    </style>
</head>
<body class="dot-texture-background text-slate-300">
    <?php include '../components/sidebar_enhanced.php'; ?>
    <?php include '../components/toast.php'; ?>
    
    <div class="lg:pl-[280px]">
        <header class="h-16 bg-slate-900/50 backdrop-blur-md border-b border-slate-700/50 px-6 flex items-center justify-between lg:hidden">
            <h1 class="font-heading text-xl font-bold text-white">Audit Logs</h1>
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
                            <h1 class="font-heading text-3xl md:text-4xl font-bold text-white">Audit Logs</h1>
                            <span class="px-3 py-1 bg-blue-500/20 text-blue-400 text-sm font-bold rounded-full border border-blue-500/30">
                                <?php echo $total_logs; ?>
                            </span>
                        </div>
                        <p class="text-slate-400 text-sm md:text-base">Track all system activities and changes</p>
                    </div>
                    <button onclick="showClearModal()" class="w-full md:w-auto px-4 py-2 md:px-6 md:py-3 bg-red-500 hover:bg-red-600 text-white text-sm md:text-base font-semibold rounded-xl transition-all duration-200 shadow-lg shadow-red-500/30 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                        <span>Clear Old Logs</span>
                    </button>
                </div>
                
                <!-- Live Search Bar -->
                <div class="flex flex-col md:flex-row gap-4 mb-6">
                    <div class="flex-1 relative">
                        <input type="text" id="liveSearchInput" placeholder="Search by username, description, IP address, action, or table..."
                            class="w-full px-4 py-3 pl-11 bg-slate-800/50 border border-slate-700/50 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        <svg class="w-5 h-5 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <?php if (!empty($action_filter) || !empty($table_filter) || !empty($user_filter)): ?>
                            <a href="audit_logs.php" class="absolute right-3 top-1/2 -translate-y-1/2 px-3 py-1.5 bg-slate-700/50 hover:bg-slate-600/50 text-white text-sm font-medium rounded-lg transition-all flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                                Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Filters and Sort -->
                <div class="flex flex-col sm:flex-row gap-3 mb-6">
                    <div class="flex-1 flex flex-wrap gap-3">
                        <select onchange="window.location.href='?action='+this.value+'<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($table_filter) ? '&table_name='.$table_filter : ''; ?><?php echo !empty($user_filter) ? '&user_id='.$user_filter : ''; ?><?php echo !empty($sort_by) ? '&sort='.$sort_by : ''; ?>'" 
                            class="px-4 py-2 bg-slate-800/50 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="">All Actions</option>
                            <?php while ($action = $actions->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($action['action']); ?>" <?php echo $action_filter === $action['action'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($action['action']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <select onchange="window.location.href='?table_name='+this.value+'<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($action_filter) ? '&action='.$action_filter : ''; ?><?php echo !empty($user_filter) ? '&user_id='.$user_filter : ''; ?><?php echo !empty($sort_by) ? '&sort='.$sort_by : ''; ?>'"
                            class="px-4 py-2 bg-slate-800/50 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="">All Tables</option>
                            <?php while ($table = $tables->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($table['table_name']); ?>" <?php echo $table_filter === $table['table_name'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($table['table_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <select onchange="window.location.href='?user_id='+this.value+'<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($action_filter) ? '&action='.$action_filter : ''; ?><?php echo !empty($table_filter) ? '&table_name='.$table_filter : ''; ?><?php echo !empty($sort_by) ? '&sort='.$sort_by : ''; ?>'"
                            class="px-4 py-2 bg-slate-800/50 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="">All Users</option>
                            <?php while ($user = $users->fetch_assoc()): ?>
                                <option value="<?php echo $user['user_id']; ?>" <?php echo $user_filter == $user['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <select onchange="window.location.href='?sort='+this.value+'<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($action_filter) ? '&action='.$action_filter : ''; ?><?php echo !empty($table_filter) ? '&table_name='.$table_filter : ''; ?><?php echo !empty($user_filter) ? '&user_id='.$user_filter : ''; ?>'"
                            class="px-4 py-2 bg-slate-800/50 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="date_desc" <?php echo $sort_by === 'date_desc' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="date_asc" <?php echo $sort_by === 'date_asc' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="user_asc" <?php echo $sort_by === 'user_asc' ? 'selected' : ''; ?>>User A-Z</option>
                            <option value="user_desc" <?php echo $sort_by === 'user_desc' ? 'selected' : ''; ?>>User Z-A</option>
                            <option value="action_asc" <?php echo $sort_by === 'action_asc' ? 'selected' : ''; ?>>Action A-Z</option>
                            <option value="action_desc" <?php echo $sort_by === 'action_desc' ? 'selected' : ''; ?>>Action Z-A</option>
                        </select>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 md:gap-4 mb-6">
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Total Logs</span>
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-white"><?php echo number_format($stats['total_logs']); ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Create</span>
                            <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-green-400"><?php echo $stats['create_actions']; ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Update</span>
                            <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-purple-400"><?php echo $stats['update_actions']; ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Delete</span>
                            <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-red-400"><?php echo $stats['delete_actions']; ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Unique Users</span>
                            <svg class="w-5 h-5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-white"><?php echo number_format($stats['unique_users']); ?></div>
                    </div>
                    
                    <div class="content-card p-4 rounded-xl">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs text-slate-400 font-medium">Last 24h</span>
                            <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="text-2xl font-bold text-amber-400"><?php echo $stats['last_24h']; ?></div>
                    </div>
                </div>
                
            </header>
            
            <!-- Audit Logs Table -->
            <div class="content-card rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-900/50 border-b border-slate-800/60">
                            <tr>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">User</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Action</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Table</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Description</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">IP Address</th>
                                <th class="text-left p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Date/Time</th>
                                <th class="text-center p-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60" id="logsTableBody">
                            <?php while ($log = $logs->fetch_assoc()): ?>
                                <tr class="hover:bg-slate-900/30 transition-colors log-row" 
                                    data-username="<?php echo strtolower($log['username'] ?? ''); ?>"
                                    data-description="<?php echo strtolower($log['description'] ?? ''); ?>"
                                    data-ip="<?php echo strtolower($log['ip_address'] ?? ''); ?>"
                                    data-action="<?php echo strtolower($log['action']); ?>"
                                    data-table="<?php echo strtolower($log['table_name']); ?>">
                                    <td class="p-4">
                                        <div>
                                            <p class="text-white font-semibold"><?php echo htmlspecialchars($log['full_name'] ?? $log['username'] ?? 'System'); ?></p>
                                            <p class="text-xs text-slate-500">@<?php echo htmlspecialchars($log['username'] ?? 'system'); ?></p>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <?php
                                        $actionClass = '';
                                        switch ($log['action']) {
                                            case 'create':
                                                $actionClass = 'bg-green-500/10 text-green-400 border-green-500/20';
                                                break;
                                            case 'update':
                                                $actionClass = 'bg-purple-500/10 text-purple-400 border-purple-500/20';
                                                break;
                                            case 'delete':
                                                $actionClass = 'bg-red-500/10 text-red-400 border-red-500/20';
                                                break;
                                            case 'login':
                                                $actionClass = 'bg-blue-500/10 text-blue-400 border-blue-500/20';
                                                break;
                                            case 'logout':
                                                $actionClass = 'bg-gray-500/10 text-gray-400 border-gray-500/20';
                                                break;
                                            default:
                                                $actionClass = 'bg-slate-500/10 text-slate-400 border-slate-500/20';
                                        }
                                        ?>
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-md border <?php echo $actionClass; ?>">
                                            <?php echo ucfirst($log['action']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span class="text-white font-medium"><?php echo htmlspecialchars($log['table_name']); ?></span>
                                    </td>
                                    <td class="p-4">
                                        <p class="text-slate-300 text-sm max-w-md truncate" title="<?php echo htmlspecialchars($log['description']); ?>">
                                            <?php echo htmlspecialchars($log['description']); ?>
                                        </p>
                                    </td>
                                    <td class="p-4">
                                        <span class="text-slate-400 text-sm font-mono"><?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?></span>
                                    </td>
                                    <td class="p-4">
                                        <div>
                                            <p class="text-white text-sm"><?php echo date('M d, Y', strtotime($log['created_at'])); ?></p>
                                            <p class="text-xs text-slate-500"><?php echo date('h:i A', strtotime($log['created_at'])); ?></p>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <button onclick='viewLog(<?php echo json_encode($log); ?>)' 
                                                class="p-1.5 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all"
                                                title="View details">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                            <button onclick="deleteLog(<?php echo $log['id']; ?>, '<?php echo addslashes($log['action']); ?>')" 
                                                class="p-1.5 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all"
                                                title="Delete log">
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
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $items_per_page, $total_logs); ?> of <?php echo $total_logs; ?> logs
                </div>
                <?php if ($total_pages > 1): ?>
                <div class="flex items-center gap-2">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($action_filter) ? '&action='.$action_filter : ''; ?><?php echo !empty($table_filter) ? '&table_name='.$table_filter : ''; ?><?php echo !empty($user_filter) ? '&user_id='.$user_filter : ''; ?><?php echo !empty($sort_by) ? '&sort='.$sort_by : ''; ?>" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">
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
                        
                        $query_params = [];
                        if (!empty($search)) $query_params[] = 'search='.urlencode($search);
                        if (!empty($action_filter)) $query_params[] = 'action='.$action_filter;
                        if (!empty($table_filter)) $query_params[] = 'table_name='.$table_filter;
                        if (!empty($user_filter)) $query_params[] = 'user_id='.$user_filter;
                        if (!empty($sort_by)) $query_params[] = 'sort='.$sort_by;
                        $query_string = !empty($query_params) ? '&'.implode('&', $query_params) : '';
                        
                        if ($start_page > 1) {
                            echo '<a href="?page=1'.$query_string.'" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">1</a>';
                            if ($start_page > 2) {
                                echo '<span class="px-3 py-2 text-slate-500">...</span>';
                            }
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++) {
                            if ($i == $current_page) {
                                echo '<span class="px-3 py-2 bg-blue-500 text-white rounded-lg font-semibold">' . $i . '</span>';
                            } else {
                                echo '<a href="?page=' . $i . $query_string . '" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">' . $i . '</a>';
                            }
                        }
                        
                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<span class="px-3 py-2 text-slate-500">...</span>';
                            }
                            echo '<a href="?page=' . $total_pages . $query_string . '" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">' . $total_pages . '</a>';
                        }
                        ?>
                    </div>
                    
                    <?php if ($current_page < $total_pages): ?>
                        <a href="?page=<?php echo $current_page + 1; ?><?php echo $query_string; ?>" class="px-3 py-2 bg-slate-800/50 hover:bg-slate-700/50 text-white rounded-lg transition-all">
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
    
    <!-- View Log Modal -->
    <div id="viewModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-2xl shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Log Details</h2>
                <button onclick="closeViewModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <div id="viewModalContent" class="p-5 md:p-6">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>
    
    <!-- Clear Old Logs Modal -->
    <div id="clearModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Clear Old Logs</h2>
                <button onclick="closeClearModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors">×</button>
            </div>
            <form method="POST" action="" class="p-5 md:p-6">
                <input type="hidden" name="action" value="clear_old">
                
                <p class="text-slate-300 mb-4">Delete audit logs older than:</p>
                
                <div class="space-y-3 mb-6">
                    <label class="flex items-center gap-3 p-3 bg-slate-900/50 rounded-lg cursor-pointer hover:bg-slate-900/70 transition-all">
                        <input type="radio" name="days" value="30" checked class="w-4 h-4 text-blue-500">
                        <span class="text-white">30 days</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 bg-slate-900/50 rounded-lg cursor-pointer hover:bg-slate-900/70 transition-all">
                        <input type="radio" name="days" value="60" class="w-4 h-4 text-blue-500">
                        <span class="text-white">60 days</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 bg-slate-900/50 rounded-lg cursor-pointer hover:bg-slate-900/70 transition-all">
                        <input type="radio" name="days" value="90" class="w-4 h-4 text-blue-500">
                        <span class="text-white">90 days</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 bg-slate-900/50 rounded-lg cursor-pointer hover:bg-slate-900/70 transition-all">
                        <input type="radio" name="days" value="180" class="w-4 h-4 text-blue-500">
                        <span class="text-white">180 days (6 months)</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 bg-slate-900/50 rounded-lg cursor-pointer hover:bg-slate-900/70 transition-all">
                        <input type="radio" name="days" value="365" class="w-4 h-4 text-blue-500">
                        <span class="text-white">365 days (1 year)</span>
                    </label>
                </div>
                
                <p class="text-red-400 text-sm mb-4">⚠ This action cannot be undone.</p>
                
                <div class="flex gap-3 pt-5 border-t border-slate-800/60">
                    <button type="button" onclick="closeClearModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-red-500/30">
                        Clear Logs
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
                
                <p class="text-slate-300 mb-2">Are you sure you want to delete this log entry:</p>
                <p class="text-white font-bold text-lg mb-6" id="deleteLogAction"></p>
                <p class="text-red-400 text-sm">This action cannot be undone.</p>
                
                <div class="flex gap-3 pt-5 border-t border-slate-800/60 mt-6">
                    <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-red-500/30">
                        Delete Log
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Live search functionality with debounce
        const liveSearchInput = document.getElementById('liveSearchInput');
        let searchTimeout;
        
        liveSearchInput.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            
            searchTimeout = setTimeout(() => {
                const searchTerm = e.target.value.toLowerCase().trim();
                const rows = document.querySelectorAll('.log-row');
                let visibleCount = 0;
                
                rows.forEach(row => {
                    const username = row.dataset.username || '';
                    const description = row.dataset.description || '';
                    const ip = row.dataset.ip || '';
                    
                    // Get action and table text from the row
                    const actionText = row.querySelector('td:nth-child(2)')?.textContent.toLowerCase() || '';
                    const tableText = row.querySelector('td:nth-child(3)')?.textContent.toLowerCase() || '';
                    
                    const matches = username.includes(searchTerm) || 
                                   description.includes(searchTerm) || 
                                   ip.includes(searchTerm) ||
                                   actionText.includes(searchTerm) ||
                                   tableText.includes(searchTerm);
                    
                    if (matches || searchTerm === '') {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Show message if no results
                const tableBody = document.getElementById('logsTableBody');
                let noResultsRow = document.getElementById('noResultsRow');
                
                if (visibleCount === 0 && searchTerm !== '') {
                    if (!noResultsRow) {
                        noResultsRow = document.createElement('tr');
                        noResultsRow.id = 'noResultsRow';
                        noResultsRow.innerHTML = `
                            <td colspan="7" class="p-8 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <svg class="w-12 h-12 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <p class="text-slate-400 text-lg">No audit logs found matching "${searchTerm}"</p>
                                </div>
                            </td>
                        `;
                        tableBody.appendChild(noResultsRow);
                    }
                } else if (noResultsRow) {
                    noResultsRow.remove();
                }
            }, 300); // 300ms debounce
        });
        
        // Modal functions
        function viewLog(log) {
            let html = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs text-slate-500 uppercase tracking-wider">Log ID</label>
                            <p class="text-white font-semibold">#${log.id}</p>
                        </div>
                        <div>
                            <label class="text-xs text-slate-500 uppercase tracking-wider">Date/Time</label>
                            <p class="text-white">${new Date(log.created_at).toLocaleString()}</p>
                        </div>
                        <div>
                            <label class="text-xs text-slate-500 uppercase tracking-wider">User</label>
                            <p class="text-white font-semibold">${log.full_name || log.username || 'System'}</p>
                            <p class="text-xs text-slate-400">@${log.username || 'system'}</p>
                        </div>
                        <div>
                            <label class="text-xs text-slate-500 uppercase tracking-wider">Action</label>
                            <p class="text-white font-semibold">${log.action.toUpperCase()}</p>
                        </div>
                        <div>
                            <label class="text-xs text-slate-500 uppercase tracking-wider">Table</label>
                            <p class="text-white">${log.table_name}</p>
                        </div>
                        <div>
                            <label class="text-xs text-slate-500 uppercase tracking-wider">Record ID</label>
                            <p class="text-white">${log.record_id || 'N/A'}</p>
                        </div>
                        <div class="col-span-2">
                            <label class="text-xs text-slate-500 uppercase tracking-wider">IP Address</label>
                            <p class="text-white font-mono">${log.ip_address || 'N/A'}</p>
                        </div>
                        <div class="col-span-2">
                            <label class="text-xs text-slate-500 uppercase tracking-wider">Description</label>
                            <p class="text-white">${log.description || 'N/A'}</p>
                        </div>
                    </div>
                    
                    ${log.user_agent ? `
                    <div class="border-t border-slate-800/60 pt-4">
                        <label class="text-xs text-slate-500 uppercase tracking-wider">User Agent</label>
                        <p class="text-slate-400 text-sm break-all mt-2">${log.user_agent}</p>
                    </div>
                    ` : ''}
                </div>
            `;
            document.getElementById('viewModalContent').innerHTML = html;
            const modal = document.getElementById('viewModal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeViewModal() {
            const modal = document.getElementById('viewModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        
        function showClearModal() {
            const modal = document.getElementById('clearModal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeClearModal() {
            const modal = document.getElementById('clearModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        
        function deleteLog(id, action) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteLogAction').textContent = action.toUpperCase() + ' action';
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
                closeViewModal();
                closeClearModal();
                closeDeleteModal();
            }
        });
        
        // Close modals when clicking outside
        document.querySelectorAll('.modal-backdrop').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeViewModal();
                    closeClearModal();
                    closeDeleteModal();
                }
            });
        });
    </script>
</body>
</html>

