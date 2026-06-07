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
                $username = trim($_POST['username']);
                $password = $_POST['password'];
                $full_name = trim($_POST['full_name']);
                $email = trim($_POST['email']);
                $phone = trim($_POST['phone'] ?? '');
                $role = $_POST['role'];
                $status = $_POST['status'] ?? 'active';
                
                if (!empty($username) && !empty($password) && !empty($full_name)) {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssssss", $username, $hashed_password, $full_name, $email, $phone, $role, $status);
                    
                    if ($stmt->execute()) {
                        $new_user_id = $conn->insert_id;
                        logAudit($conn, 'create', 'users', $new_user_id, "Created user: $username ($full_name)");
                        setSuccessToast('User added successfully');
                        header('Location: users.php');
                        exit;
                    } else {
                        setErrorToast('Error adding user. Username may already exist.');
                    }
                    $stmt->close();
                } else {
                    $error = 'Username, password, and full name are required';
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $username = trim($_POST['username']);
                $full_name = trim($_POST['full_name']);
                $email = trim($_POST['email']);
                $phone = trim($_POST['phone'] ?? '');
                $role = $_POST['role'];
                $status = $_POST['status'] ?? 'active';
                $password = $_POST['password'];
                
                if (!empty($username) && !empty($full_name)) {
                    if (!empty($password)) {
                        // Update with new password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, full_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?");
                        $stmt->bind_param("sssssssi", $username, $hashed_password, $full_name, $email, $phone, $role, $status, $id);
                    } else {
                        // Update without changing password
                        $stmt = $conn->prepare("UPDATE users SET username = ?, full_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?");
                        $stmt->bind_param("ssssssi", $username, $full_name, $email, $phone, $role, $status, $id);
                    }
                    
                    if ($stmt->execute()) {
                        logAudit($conn, 'update', 'users', $id, "Updated user: $username ($full_name)");
                        setSuccessToast('User updated successfully');
                        header('Location: users.php');
                        exit;
                    } else {
                        $error = 'Error updating user';
                    }
                    $stmt->close();
                } else {
                    $error = 'Username and full name are required';
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                // Prevent deleting current user
                if ($id == $_SESSION['user_id']) {
                    $error = 'You cannot delete your own account';
                } else {
                    // Get user info before deletion
                    $user_info = $conn->query("SELECT username, full_name FROM users WHERE id = $id")->fetch_assoc();
                    
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    
                    if ($stmt->execute()) {
                        logAudit($conn, 'delete', 'users', $id, "Deleted user: {$user_info['username']} ({$user_info['full_name']})");
                        setSuccessToast('User deleted successfully');
                        header('Location: users.php');
                        exit;
                    } else {
                        $error = 'Error deleting user';
                    }
                    $stmt->close();
                }
                break;
        }
    }
}

// Pagination setup
$items_per_page = 12;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Get total count
$total_result = $conn->query("SELECT COUNT(*) as count FROM users");
$total_users = $total_result->fetch_assoc()['count'];
$total_pages = ceil($total_users / $items_per_page);

// Get paginated users
$users = $conn->query("SELECT * FROM users ORDER BY full_name ASC LIMIT $items_per_page OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Admin App</title>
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
        .user-card {
            transition: all 0.3s ease;
        }
        .list-view-content {
            display: none;
        }
        .card-view-content {
            display: block;
        }
        .view-list .list-view-content {
            display: block;
        }
        .view-list .card-view-content {
            display: none;
        }
        .view-list #usersGrid {
            grid-template-columns: 1fr;
        }
        .search-input:focus::placeholder {
            opacity: 0.5;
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
            font-size: 11px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgb(15, 23, 42);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
    </style>
</head>
<body class="dot-texture-background text-slate-300">
    
    <?php include '../components/sidebar_enhanced.php'; ?>
    <?php include '../components/toast.php'; ?>
    
    <!-- Main Content -->
    <div class="lg:pl-[280px]">
        <!-- Mobile Header -->
        <header class="h-16 bg-slate-900/50 backdrop-blur-md border-b border-slate-700/50 px-6 flex items-center justify-between lg:hidden">
            <h1 class="font-heading text-xl font-bold text-white">Users</h1>
            <button onclick="toggleSidebar()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </header>
        
        <main class="p-4 sm:p-6 md:p-8">
            <header class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <h1 class="font-heading text-3xl md:text-4xl font-bold text-white">Users</h1>
                            <span class="user-count px-3 py-1 bg-blue-500/20 text-blue-400 text-sm font-bold rounded-full border border-blue-500/30">
                                <?php echo $users->num_rows; ?>
                            </span>
                        </div>
                        <p class="text-slate-400 text-sm md:text-base">Manage user accounts and permissions</p>
                    </div>
                    <button onclick="showAddModal()" class="w-full md:w-auto px-4 py-2 md:px-6 md:py-3 bg-blue-500 hover:bg-blue-600 text-white text-sm md:text-base font-semibold rounded-xl transition-all duration-200 shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Add User</span>
                    </button>
                </div>
                
                <!-- Search and Filter Bar -->
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <input type="text" id="searchInput" placeholder="Search by name, username, or email..."
                            class="search-input w-full px-4 py-3 pl-11 pr-24 bg-slate-800/50 border border-slate-700/50 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <svg id="searchIcon" class="w-5 h-5 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <div id="searchLoading" class="hidden absolute left-3.5 top-1/2 -translate-y-1/2">
                            <svg class="animate-spin h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <button id="clearSearchBtn" onclick="clearSearch()" class="hidden absolute right-14 top-1/2 -translate-y-1/2 p-1.5 hover:bg-slate-700/50 rounded-lg transition-all text-slate-400 hover:text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                        <span id="searchResultCount" class="hidden absolute right-3 top-1/2 -translate-y-1/2 px-2 py-1 bg-blue-500/20 text-blue-400 text-xs font-bold rounded-md"></span>
                    </div>
                    <div class="flex gap-3">
                        <div class="relative">
                            <button id="filterBtn" onclick="toggleFilter()" class="px-4 py-3 bg-slate-800/50 border border-slate-700/50 rounded-xl text-white hover:bg-slate-700/50 transition-all flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                                </svg>
                                <span class="hidden sm:inline">Filter</span>
                            </button>
                            <span id="filterCount" class="filter-count hidden">0</span>
                            <!-- Filter Dropdown/Modal -->
                            <div id="filterMenu" class="hidden fixed inset-0 md:inset-auto md:absolute md:left-auto md:right-0 md:mt-2 md:w-72 bg-black/50 md:bg-transparent z-50 flex items-end md:items-start justify-center md:justify-end" onclick="closeFilterOnBackdrop(event)">
                                <div class="w-full md:w-72 bg-slate-900/98 md:border border-slate-700/50 rounded-t-2xl md:rounded-xl shadow-2xl backdrop-blur-xl max-h-[85vh] md:max-h-[80vh] overflow-y-auto" onclick="event.stopPropagation()">
                                    <!-- Mobile Header -->
                                    <div class="sticky top-0 bg-slate-900/98 backdrop-blur-xl border-b border-slate-700/50 p-4 flex items-center justify-between md:hidden">
                                        <h2 class="text-lg font-bold text-white">Filters & Sort</h2>
                                        <button onclick="toggleFilterMenu()" class="p-2 hover:bg-slate-800/50 rounded-lg transition-colors">
                                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                            </svg>
                                        </button>
                                    </div>
                                    
                                    <div class="p-4">
                                        <!-- Sort Section -->
                                        <h3 class="text-white font-semibold mb-3 flex items-center gap-2 text-sm md:text-base">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path>
                                            </svg>
                                            Sort By
                                        </h3>
                                        <select id="sortSelect" onchange="sortUsers(this.value)" class="w-full px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-base md:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 mb-4">
                                            <option value="name-asc">Name (A-Z)</option>
                                            <option value="name-desc">Name (Z-A)</option>
                                            <option value="username-asc">Username (A-Z)</option>
                                            <option value="username-desc">Username (Z-A)</option>
                                            <option value="date-desc">Newest First</option>
                                            <option value="date-asc">Oldest First</option>
                                        </select>

                                        <!-- Divider -->
                                        <div class="border-t border-slate-700/50 mb-4"></div>

                                        <!-- Filter Section -->
                                        <h3 class="text-white font-semibold mb-3 flex items-center gap-2 text-sm md:text-base">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                                            </svg>
                                            Filter By
                                        </h3>
                                        
                                        <!-- Role Filter -->
                                        <div class="mb-4">
                                            <label class="text-xs text-slate-400 mb-2 block font-medium">Role</label>
                                            <select id="roleFilter" onchange="filterUsers()" class="w-full px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-base md:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                                <option value="all">All Roles</option>
                                                <option value="admin">Admin</option>
                                                <option value="user">User</option>
                                                <option value="customer">Customer</option>
                                            </select>
                                        </div>

                                        <!-- Has Email Filter -->
                                        <div class="mb-4 p-3 bg-slate-800/30 rounded-lg">
                                            <label class="flex items-center gap-3 cursor-pointer">
                                                <input type="checkbox" id="hasEmailFilter" onchange="filterUsers()" class="w-5 h-5 md:w-4 md:h-4 rounded bg-slate-800/70 border-slate-700/50 text-blue-500 focus:ring-2 focus:ring-blue-500/50">
                                                <span class="text-base md:text-sm text-slate-300">Has Email</span>
                                            </label>
                                        </div>

                                        <!-- Actions -->
                                        <div class="flex gap-3 pt-4 border-t border-slate-700/50">
                                            <button onclick="clearFilters()" class="flex-1 px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 hover:bg-slate-700/70 text-slate-300 text-base md:text-sm font-medium rounded-lg transition-all">
                                                Clear
                                            </button>
                                            <button onclick="applyFilters()" class="flex-1 px-4 py-3 md:px-3 md:py-2 bg-blue-500 hover:bg-blue-600 text-white text-base md:text-sm font-medium rounded-lg transition-all shadow-lg shadow-blue-500/30">
                                                Apply
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-2 bg-slate-800/50 border border-slate-700/50 rounded-xl p-1">
                            <button id="gridViewBtn" onclick="switchView('grid')" class="p-2 rounded-lg bg-blue-500/20 text-blue-400 transition-all" title="Grid View">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                                </svg>
                            </button>
                            <button id="listViewBtn" onclick="switchView('list')" class="p-2 rounded-lg hover:bg-slate-700/50 text-slate-400 transition-all" title="List View">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </header>
            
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
            
            <!-- Users Grid -->
            <!-- Users Grid -->
            <div id="usersGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-6">
                <?php 
                $users->data_seek(0);
                $hasUsers = false;
                while ($user = $users->fetch_assoc()): 
                    $hasUsers = true;
                    $isCurrentUser = $user['id'] == $_SESSION['user_id'];
                ?>
                    <div class="content-card p-4 md:p-6 rounded-xl user-card cursor-pointer hover:ring-2 hover:ring-blue-500/30 transition-all" 
                         data-name="<?php echo strtolower($user['full_name']); ?>" 
                         data-username="<?php echo strtolower($user['username']); ?>"
                         data-email="<?php echo strtolower($user['email'] ?? ''); ?>"
                         data-date="<?php echo $user['created_at']; ?>" 
                         data-role="<?php echo $user['role']; ?>"
                         data-has-email="<?php echo !empty($user['email']) ? 'yes' : 'no'; ?>"
                         onclick="viewUserDetails(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                        <!-- Card View Content -->
                        <div class="card-view-content flex flex-col h-full">
                            <!-- User Avatar -->
                            <div class="mb-4 flex justify-center">
                                <div class="w-20 h-20 md:w-24 md:h-24 rounded-full bg-slate-700 flex items-center justify-center text-white text-2xl md:text-3xl font-bold shadow-lg">
                                    <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                                </div>
                            </div>
                            
                            <!-- User Info -->
                            <div class="mb-4 flex-1 text-center">
                                <h3 class="text-lg md:text-xl font-bold text-white mb-1">
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </h3>
                                <p class="text-sm text-slate-400 mb-3">
                                    @<?php echo htmlspecialchars($user['username']); ?>
                                </p>
                                
                                <!-- User Stats -->
                                <div class="flex flex-wrap justify-center gap-2 mb-3">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 <?php 
                                        echo $user['role'] === 'admin' ? 'bg-purple-500/10 text-purple-400 border-purple-500/20' : 
                                            ($user['role'] === 'customer' ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' : 
                                            'bg-blue-500/10 text-blue-400 border-blue-500/20'); 
                                    ?> text-xs rounded-md border font-semibold">
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                            </svg>
                                        <?php elseif ($user['role'] === 'customer'): ?>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                            </svg>
                                        <?php else: ?>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                            </svg>
                                        <?php endif; ?>
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                    
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 <?php 
                                        $status = $user['status'] ?? 'active';
                                        echo $status === 'active' ? 'bg-green-500/10 text-green-400 border-green-500/20' : 
                                            ($status === 'suspended' ? 'bg-orange-500/10 text-orange-400 border-orange-500/20' : 
                                            'bg-red-500/10 text-red-400 border-red-500/20'); 
                                    ?> text-xs rounded-md border font-semibold">
                                        <?php 
                                        $status = $user['status'] ?? 'active';
                                        if ($status === 'active'): ?>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                        <?php elseif ($status === 'suspended'): ?>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                        <?php else: ?>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                            </svg>
                                        <?php endif; ?>
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                    
                                    <?php if ($isCurrentUser): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-cyan-500/10 text-cyan-400 border-cyan-500/20 text-xs rounded-md border font-semibold">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                            </svg>
                                            You
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!empty($user['email'])): ?>
                                    <div class="flex items-center justify-center gap-2 text-sm text-slate-400 mb-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                        </svg>
                                        <span class="truncate"><?php echo htmlspecialchars($user['email']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- User Footer -->
                            <div class="border-t border-slate-700/50 pt-3 mt-auto">
                                <div class="flex items-center justify-center text-xs text-slate-500 mb-3">
                                    <div class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <span>Joined <?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" onclick='(function(e){e.stopPropagation(); e.preventDefault(); editUser(<?php echo json_encode($user); ?>);})(event)' 
                                        class="flex-1 px-3 py-2 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all hover:scale-105 flex items-center justify-center gap-1.5 text-sm font-medium"
                                        title="Edit user">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        <span>Edit</span>
                                    </button>
                                    <?php if (!$isCurrentUser): ?>
                                        <button type="button" onclick="(function(e){e.stopPropagation(); e.preventDefault(); deleteUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>');}) (event)" 
                                            class="flex-1 px-3 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all hover:scale-105 flex items-center justify-center gap-1.5 text-sm font-medium"
                                            title="Delete user">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                            <span>Delete</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- List View Content -->
                        <div class="list-view-content">
                            <div class="flex items-center justify-between gap-4">
                                <!-- User Avatar -->
                                <div class="w-12 h-12 md:w-16 md:h-16 rounded-full bg-slate-700 flex items-center justify-center text-white text-lg md:text-xl font-bold shadow-lg flex-shrink-0">
                                    <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                                </div>
                                
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-base md:text-lg font-bold text-white truncate mb-1">
                                        <?php echo htmlspecialchars($user['full_name']); ?>
                                    </h3>
                                    <p class="text-sm text-slate-400 truncate mb-2">
                                        @<?php echo htmlspecialchars($user['username']); ?>
                                        <?php if (!empty($user['email'])): ?>
                                            • <?php echo htmlspecialchars($user['email']); ?>
                                        <?php endif; ?>
                                    </p>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 <?php 
                                            echo $user['role'] === 'admin' ? 'bg-purple-500/10 text-purple-400 border-purple-500/20' : 
                                                ($user['role'] === 'customer' ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' : 
                                                'bg-blue-500/10 text-blue-400 border-blue-500/20'); 
                                        ?> text-xs rounded-md border">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 <?php 
                                            $status = $user['status'] ?? 'active';
                                            echo $status === 'active' ? 'bg-green-500/10 text-green-400 border-green-500/20' : 
                                                ($status === 'suspended' ? 'bg-orange-500/10 text-orange-400 border-orange-500/20' : 
                                                'bg-red-500/10 text-red-400 border-red-500/20'); 
                                        ?> text-xs rounded-md border">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                        <?php if ($isCurrentUser): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-cyan-500/10 text-cyan-400 border-cyan-500/20 text-xs rounded-md border">
                                                You
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4">
                                    <div class="hidden md:flex items-center gap-2 text-xs text-slate-500">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <span><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                                    </div>
                                    <span class="hidden md:inline px-2 py-1 bg-slate-700/50 rounded text-xs text-slate-400">ID: <?php echo $user['id']; ?></span>
                                    <div class="flex gap-2">
                                        <button type="button" onclick='(function(e){e.stopPropagation(); e.preventDefault(); editUser(<?php echo json_encode($user); ?>);})(event)' 
                                            class="p-2 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all hover:scale-110"
                                            title="Edit user">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </button>
                                        <?php if (!$isCurrentUser): ?>
                                            <button type="button" onclick="(function(e){e.stopPropagation(); e.preventDefault(); deleteUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>');}) (event)" 
                                                class="p-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all hover:scale-110"
                                                title="Delete user">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <?php if (!$hasUsers): ?>
                    <div class="col-span-full text-center py-12">
                        <svg class="w-16 h-16 text-slate-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <p class="text-slate-400 text-lg">No users found</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div id="noResults" class="hidden text-center py-12">
                <svg class="w-16 h-16 text-slate-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <p class="text-slate-400 text-lg font-medium mb-2">No users found</p>
                <p class="text-slate-500 text-sm">Try adjusting your search or filters</p>
            </div>
            
            <!-- Pagination -->
            <div class="mt-8 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="text-sm text-slate-400">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $items_per_page, $total_users); ?> of <?php echo $total_users; ?> users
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
    
    <!-- Add/Edit Modal -->
    <div id="modal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 id="modalTitle" class="font-heading text-xl md:text-2xl font-bold text-white">Add User</h2>
                <button onclick="closeModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <form id="userForm" method="POST" action="" class="p-5 md:p-6 space-y-5">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="userId">
                
                <div>
                    <label for="username" class="block text-sm font-semibold text-slate-300 mb-2">Username <span class="text-red-400">*</span></label>
                    <input type="text" id="username" name="username" required
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-300 mb-2">Password <span id="passwordRequired" class="text-red-400">*</span></label>
                    <input type="password" id="password" name="password"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                    <small id="passwordHint" class="hidden text-xs text-slate-500 mt-1">Leave blank to keep current password</small>
                </div>
                
                <div>
                    <label for="full_name" class="block text-sm font-semibold text-slate-300 mb-2">Full Name <span class="text-red-400">*</span></label>
                    <input type="text" id="full_name" name="full_name" required
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                </div>
                
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-300 mb-2">Email</label>
                    <input type="email" id="email" name="email"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                </div>
                
                <div>
                    <label for="phone" class="block text-sm font-semibold text-slate-300 mb-2">Phone</label>
                    <input type="tel" id="phone" name="phone"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                </div>
                
                <div>
                    <label for="role" class="block text-sm font-semibold text-slate-300 mb-2">Role <span class="text-red-400">*</span></label>
                    <select id="role" name="role" required
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                        <option value="customer">Customer</option>
                    </select>
                </div>
                
                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-300 mb-2">Status <span class="text-red-400">*</span></label>
                    <select id="status" name="status" required
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                        <option value="banned">Banned</option>
                    </select>
                </div>
                
                <div class="flex gap-3 pt-5 border-t border-slate-800/60">
                    <button type="button" onclick="closeModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30">
                        Save User
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Confirm Delete</h2>
                <button type="button" onclick="closeDeleteModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <form method="POST" action="" class="p-5 md:p-6">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteId">
                
                <p class="text-slate-300 mb-2">Are you sure you want to delete the user:</p>
                <p class="text-white font-bold text-lg mb-6" id="deleteName"></p>
                <p class="text-red-400 text-sm">This action cannot be undone.</p>
                
                <div class="flex gap-3 pt-5 border-t border-slate-800/60 mt-6">
                    <button type="button" onclick="closeDeleteModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-red-500/30">
                        Delete User
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- User Details Modal -->
    <div id="detailsModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-2xl shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-xl md:text-2xl font-bold text-white">User Details</h2>
                <button onclick="closeDetailsModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <div class="p-5 md:p-6">
                <!-- User Avatar -->
                <div class="flex justify-center mb-6">
                    <div id="detailsAvatar" class="w-32 h-32 rounded-full bg-slate-700 flex items-center justify-center text-white text-4xl font-bold shadow-lg">
                    </div>
                </div>
                
                <!-- User Info Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">Full Name</label>
                        <p id="detailsFullName" class="text-white text-lg font-semibold"></p>
                    </div>
                    
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">Username</label>
                        <p id="detailsUsername" class="text-white text-lg font-semibold"></p>
                    </div>
                    
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">Email</label>
                        <p id="detailsEmail" class="text-white text-lg font-semibold break-all"></p>
                    </div>
                    
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">Phone</label>
                        <p id="detailsPhone" class="text-white text-lg font-semibold"></p>
                    </div>
                    
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">Role</label>
                        <div id="detailsRole" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm rounded-lg border font-semibold"></div>
                    </div>
                    
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">Status</label>
                        <div id="detailsStatus" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm rounded-lg border font-semibold"></div>
                    </div>
                    
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">User ID</label>
                        <p id="detailsId" class="text-white text-lg font-semibold"></p>
                    </div>
                    
                    <div class="p-4 bg-slate-900/80 border border-slate-800/60 rounded-xl">
                        <label class="text-xs text-slate-500 uppercase tracking-wider mb-1 block">Created Date</label>
                        <p id="detailsCreatedAt" class="text-white text-lg font-semibold"></p>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="flex gap-3 pt-5 border-t border-slate-800/60">
                    <button onclick="closeDetailsModal()" class="flex-1 px-4 py-3 bg-slate-900/70 hover:bg-slate-800/70 text-slate-300 font-semibold rounded-xl transition-all">
                        Close
                    </button>
                    <button id="detailsEditBtn" onclick="editFromDetails()" class="flex-1 px-4 py-3 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Edit User
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let currentView = 'grid';
        let searchTimeout;
        let currentUserDetails = null;
        
        // View switching
        function switchView(view) {
            currentView = view;
            const grid = document.getElementById('usersGrid');
            const gridBtn = document.getElementById('gridViewBtn');
            const listBtn = document.getElementById('listViewBtn');
            
            if (view === 'grid') {
                grid.classList.remove('view-list');
                grid.classList.add('grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-3');
                gridBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.remove('text-slate-400');
                listBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.add('text-slate-400');
            } else {
                grid.classList.add('view-list');
                grid.classList.remove('grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-3');
                listBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.remove('text-slate-400');
                gridBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.add('text-slate-400');
            }
        }
        
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', function(e) {
            const searchIcon = document.getElementById('searchIcon');
            const searchLoading = document.getElementById('searchLoading');
            const clearBtn = document.getElementById('clearSearchBtn');
            const searchResultCount = document.getElementById('searchResultCount');
            
            searchIcon.classList.add('hidden');
            searchLoading.classList.remove('hidden');
            
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const searchTerm = e.target.value.toLowerCase().trim();
                const users = document.querySelectorAll('.user-card');
                let visibleCount = 0;
                
                users.forEach(user => {
                    const name = user.dataset.name || '';
                    const username = user.dataset.username || '';
                    const email = user.dataset.email || '';
                    
                    const matches = name.includes(searchTerm) || 
                                  username.includes(searchTerm) || 
                                  email.includes(searchTerm);
                    
                    if (matches || searchTerm === '') {
                        user.style.display = 'block';
                        visibleCount++;
                    } else {
                        user.style.display = 'none';
                    }
                });
                
                searchLoading.classList.add('hidden');
                searchIcon.classList.remove('hidden');
                
                if (searchTerm) {
                    clearBtn.classList.remove('hidden');
                    searchResultCount.classList.remove('hidden');
                    searchResultCount.textContent = visibleCount;
                } else {
                    clearBtn.classList.add('hidden');
                    searchResultCount.classList.add('hidden');
                }
                
                document.getElementById('noResults').classList.toggle('hidden', visibleCount > 0);
                document.getElementById('usersGrid').classList.toggle('hidden', visibleCount === 0);
                
                updateFilterCount();
            }, 300);
        });
        
        function clearSearch() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
        }
        
        // Filter functionality
        function toggleFilter() {
            toggleFilterMenu();
        }
        
        function toggleFilterMenu() {
            const filterMenu = document.getElementById('filterMenu');
            filterMenu.classList.toggle('hidden');
        }
        
        function closeFilterOnBackdrop(event) {
            if (event.target.id === 'filterMenu') {
                toggleFilterMenu();
            }
        }
        
        function filterUsers() {
            const roleFilter = document.getElementById('roleFilter').value;
            const hasEmailFilter = document.getElementById('hasEmailFilter').checked;
            
            const users = document.querySelectorAll('.user-card');
            let visibleCount = 0;
            
            users.forEach(user => {
                const role = user.dataset.role;
                const hasEmail = user.dataset.hasEmail;
                
                let matchesRole = roleFilter === 'all' || role === roleFilter;
                let matchesEmail = !hasEmailFilter || hasEmail === 'yes';
                
                if (matchesRole && matchesEmail && user.style.display !== 'none') {
                    visibleCount++;
                }
            });
            
            updateFilterCount();
            updateActiveFilters();
        }
        
        function applyFilters() {
            const roleFilter = document.getElementById('roleFilter').value;
            const hasEmailFilter = document.getElementById('hasEmailFilter').checked;
            
            const users = document.querySelectorAll('.user-card');
            let visibleCount = 0;
            
            users.forEach(user => {
                const role = user.dataset.role;
                const hasEmail = user.dataset.hasEmail;
                
                let matchesRole = roleFilter === 'all' || role === roleFilter;
                let matchesEmail = !hasEmailFilter || hasEmail === 'yes';
                
                // Check if search is also active
                const searchTerm = searchInput.value.toLowerCase().trim();
                let matchesSearch = true;
                if (searchTerm) {
                    const name = user.dataset.name || '';
                    const username = user.dataset.username || '';
                    const email = user.dataset.email || '';
                    matchesSearch = name.includes(searchTerm) || 
                                  username.includes(searchTerm) || 
                                  email.includes(searchTerm);
                }
                
                if (matchesRole && matchesEmail && matchesSearch) {
                    user.style.display = 'block';
                    visibleCount++;
                } else {
                    user.style.display = 'none';
                }
            });
            
            document.getElementById('noResults').classList.toggle('hidden', visibleCount > 0);
            document.getElementById('usersGrid').classList.toggle('hidden', visibleCount === 0);
            
            updateFilterCount();
            updateActiveFilters();
            toggleFilterMenu();
        }
        
        function clearFilters() {
            document.getElementById('roleFilter').value = 'all';
            document.getElementById('hasEmailFilter').checked = false;
            applyFilters();
        }
        
        function clearAllFilters() {
            clearFilters();
            clearSearch();
        }
        
        function updateFilterCount() {
            const roleFilter = document.getElementById('roleFilter').value;
            const hasEmailFilter = document.getElementById('hasEmailFilter').checked;
            
            let count = 0;
            if (roleFilter !== 'all') count++;
            if (hasEmailFilter) count++;
            
            const filterCount = document.getElementById('filterCount');
            if (count > 0) {
                filterCount.textContent = count;
                filterCount.classList.remove('hidden');
            } else {
                filterCount.classList.add('hidden');
            }
        }
        
        function updateActiveFilters() {
            const roleFilter = document.getElementById('roleFilter').value;
            const hasEmailFilter = document.getElementById('hasEmailFilter').checked;
            
            const activeFiltersDiv = document.getElementById('activeFilters');
            const filterBadges = document.getElementById('filterBadges');
            
            let badges = [];
            
            if (roleFilter !== 'all') {
                badges.push(`<span class="px-3 py-1.5 bg-purple-500/20 text-purple-400 text-sm rounded-lg border border-purple-500/30 flex items-center gap-2">
                    <span>Role: ${roleFilter.charAt(0).toUpperCase() + roleFilter.slice(1)}</span>
                    <button onclick="document.getElementById('roleFilter').value='all'; applyFilters();" class="hover:bg-purple-500/30 rounded p-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </span>`);
            }
            
            if (hasEmailFilter) {
                badges.push(`<span class="px-3 py-1.5 bg-blue-500/20 text-blue-400 text-sm rounded-lg border border-blue-500/30 flex items-center gap-2">
                    <span>Has Email</span>
                    <button onclick="document.getElementById('hasEmailFilter').checked=false; applyFilters();" class="hover:bg-blue-500/30 rounded p-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </span>`);
            }
            
            if (badges.length > 0) {
                filterBadges.innerHTML = badges.join('');
                activeFiltersDiv.classList.remove('hidden');
            } else {
                activeFiltersDiv.classList.add('hidden');
            }
        }
        
        // Sort functionality
        function sortUsers(sortBy) {
            const grid = document.getElementById('usersGrid');
            const users = Array.from(document.querySelectorAll('.user-card'));
            
            users.sort((a, b) => {
                switch(sortBy) {
                    case 'name-asc':
                        return a.dataset.name.localeCompare(b.dataset.name);
                    case 'name-desc':
                        return b.dataset.name.localeCompare(a.dataset.name);
                    case 'username-asc':
                        return a.dataset.username.localeCompare(b.dataset.username);
                    case 'username-desc':
                        return b.dataset.username.localeCompare(a.dataset.username);
                    case 'date-asc':
                        return new Date(a.dataset.date) - new Date(b.dataset.date);
                    case 'date-desc':
                        return new Date(b.dataset.date) - new Date(a.dataset.date);
                    default:
                        return 0;
                }
            });
            
            users.forEach(user => grid.appendChild(user));
        }
        
        // Modal functions
        function showAddModal() {
            document.getElementById('modalTitle').textContent = 'Add User';
            document.getElementById('formAction').value = 'add';
            document.getElementById('userForm').reset();
            document.getElementById('password').required = true;
            document.getElementById('passwordRequired').classList.remove('hidden');
            document.getElementById('passwordHint').classList.add('hidden');
            const modal = document.getElementById('modal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function editUser(user) {
            document.getElementById('modalTitle').textContent = 'Edit User';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('userId').value = user.id;
            document.getElementById('username').value = user.username;
            document.getElementById('password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('passwordRequired').classList.add('hidden');
            document.getElementById('passwordHint').classList.remove('hidden');
            document.getElementById('full_name').value = user.full_name;
            document.getElementById('email').value = user.email || '';
            document.getElementById('phone').value = user.phone || '';
            document.getElementById('role').value = user.role;
            document.getElementById('status').value = user.status || 'active';
            const modal = document.getElementById('modal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeModal() {
            const modal = document.getElementById('modal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        
        function deleteUser(id, name) {
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteName').textContent = name;
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
        
        function viewUserDetails(user) {
            currentUserDetails = user;
            
            // Set avatar
            const initials = user.full_name.substring(0, 2).toUpperCase();
            document.getElementById('detailsAvatar').textContent = initials;
            
            // Set user info
            document.getElementById('detailsFullName').textContent = user.full_name;
            document.getElementById('detailsUsername').textContent = user.username;
            document.getElementById('detailsEmail').textContent = user.email || 'No email provided';
            document.getElementById('detailsPhone').textContent = user.phone || 'No phone provided';
            document.getElementById('detailsId').textContent = user.id;
            
            // Format date
            const date = new Date(user.created_at);
            const formattedDate = date.toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            document.getElementById('detailsCreatedAt').textContent = formattedDate;
            
            // Set role badge
            const roleDiv = document.getElementById('detailsRole');
            let roleClass = '';
            let roleIcon = '';
            
            if (user.role === 'admin') {
                roleClass = 'bg-purple-500/10 text-purple-400 border-purple-500/20';
                roleIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>';
            } else if (user.role === 'customer') {
                roleClass = 'bg-amber-500/10 text-amber-400 border-amber-500/20';
                roleIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>';
            } else {
                roleClass = 'bg-blue-500/10 text-blue-400 border-blue-500/20';
                roleIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>';
            }
            
            roleDiv.className = 'inline-flex items-center gap-2 px-3 py-1.5 text-sm rounded-lg border font-semibold ' + roleClass;
            roleDiv.innerHTML = roleIcon + '<span>' + user.role.charAt(0).toUpperCase() + user.role.slice(1) + '</span>';
            
            // Set status badge
            const statusDiv = document.getElementById('detailsStatus');
            const userStatus = user.status || 'active';
            let statusClass = '';
            let statusIcon = '';
            
            if (userStatus === 'active') {
                statusClass = 'bg-green-500/10 text-green-400 border-green-500/20';
                statusIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
            } else if (userStatus === 'suspended') {
                statusClass = 'bg-orange-500/10 text-orange-400 border-orange-500/20';
                statusIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
            } else {
                statusClass = 'bg-red-500/10 text-red-400 border-red-500/20';
                statusIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>';
            }
            
            statusDiv.className = 'inline-flex items-center gap-2 px-3 py-1.5 text-sm rounded-lg border font-semibold ' + statusClass;
            statusDiv.innerHTML = statusIcon + '<span>' + userStatus.charAt(0).toUpperCase() + userStatus.slice(1) + '</span>';
            
            // Show modal
            const modal = document.getElementById('detailsModal');
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
        }
        
        function closeDetailsModal() {
            const modal = document.getElementById('detailsModal');
            modal.classList.add('hidden');
            modal.style.display = 'none';
            currentUserDetails = null;
        }
        
        function editFromDetails() {
            if (currentUserDetails) {
                const userToEdit = currentUserDetails;
                closeDetailsModal();
                editUser(userToEdit);
            }
        }
        
        // Close modals on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeDeleteModal();
                closeDetailsModal();
                const filterMenu = document.getElementById('filterMenu');
                if (!filterMenu.classList.contains('hidden')) {
                    toggleFilterMenu();
                }
            }
        });
    </script>
</body>
</html>