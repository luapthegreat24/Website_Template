<?php
require_once '../../config.php';
requireLogin();

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
                
                if (!empty($name)) {
                    $stmt = $conn->prepare("INSERT INTO categories (name, description, parent_id) VALUES (?, ?, ?)");
                    $stmt->bind_param("ssi", $name, $description, $parent_id);
                    
                    if ($stmt->execute()) {
                        $category_id = $conn->insert_id;
                        logAudit($conn, 'create', 'categories', $category_id, "Created category: $name");
                        setSuccessToast('Category added successfully');
                        header('Location: categories.php');
                        exit;
                    } else {
                        setErrorToast('Error adding category');
                    }
                    $stmt->close();
                } else {
                    $error = 'Category name is required';
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
                
                if (!empty($name)) {
                    $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ?, parent_id = ? WHERE id = ?");
                    $stmt->bind_param("ssii", $name, $description, $parent_id, $id);
                    
                    if ($stmt->execute()) {
                        logAudit($conn, 'update', 'categories', $id, "Updated category: $name");
                        setSuccessToast('Category updated successfully');
                        header('Location: categories.php');
                        exit;
                    } else {
                        setErrorToast('Error updating category');
                    }
                    $stmt->close();
                } else {
                    $error = 'Category name is required';
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                // Get category info before deletion
                $cat_info = $conn->query("SELECT name FROM categories WHERE id = $id")->fetch_assoc();
                
                $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    logAudit($conn, 'delete', 'categories', $id, "Deleted category: {$cat_info['name']}");
                    setSuccessToast('Category deleted successfully');
                    header('Location: categories.php');
                    exit;
                } else {
                    setErrorToast('Error deleting category');
                }
                $stmt->close();
                break;
        }
    }
}

// Pagination setup
$items_per_page = 20;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Get total count
$total_result = $conn->query("SELECT COUNT(*) as count FROM categories");
$total_categories = $total_result->fetch_assoc()['count'];
$total_pages = ceil($total_categories / $items_per_page);

// Get categories for current page with product counts and parent category info
$categories = $conn->query("
    SELECT 
        c.*,
        COUNT(DISTINCT p.id) as product_count,
        parent.name as parent_category_name,
        COUNT(DISTINCT child.id) as subcategory_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    LEFT JOIN categories parent ON c.parent_id = parent.id
    LEFT JOIN categories child ON c.id = child.parent_id
    GROUP BY c.id
    ORDER BY c.name ASC 
    LIMIT $items_per_page OFFSET $offset
");

// Get all categories for parent dropdown
$all_categories = $conn->query("SELECT id, name, parent_id FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Admin App</title>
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
        }
        .content-card:hover {
            transform: translateY(-6px);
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
        .modal-backdrop {
            transition: opacity 0.3s cubic-bezier(0.22, 1, 0.36, 1);
            opacity: 0;
        }
        .modal-backdrop.show {
            opacity: 1;
        }
        .modal-content {
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            transform: translateY(30px) scale(0.95);
            opacity: 0;
        }
        .modal-backdrop.show .modal-content {
            transform: translateY(0) scale(1);
            opacity: 1;
        }
        /* Custom scrollbar for modals */
        .modal-content::-webkit-scrollbar {
            width: 8px;
        }
        .modal-content::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.3);
            border-radius: 10px;
        }
        .modal-content::-webkit-scrollbar-thumb {
            background: rgba(71, 85, 105, 0.5);
            border-radius: 10px;
            border: 2px solid rgba(15, 23, 42, 0.3);
        }
        .modal-content::-webkit-scrollbar-thumb:hover {
            background: rgba(71, 85, 105, 0.7);
        }
        /* Custom scrollbar for filter menu */
        #filterMenu > div::-webkit-scrollbar {
            width: 8px;
        }
        #filterMenu > div::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.3);
            border-radius: 10px;
        }
        #filterMenu > div::-webkit-scrollbar-thumb {
            background: rgba(71, 85, 105, 0.5);
            border-radius: 10px;
            border: 2px solid rgba(15, 23, 42, 0.3);
        }
        #filterMenu > div::-webkit-scrollbar-thumb:hover {
            background: rgba(71, 85, 105, 0.7);
        }
        .search-input {
            transition: all 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .search-input:focus {
            transform: translateY(-2px);
        }
        .empty-state {
            animation: fade-in-up 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .category-count {
            display: inline-block;
            animation: countUp 0.5s cubic-bezier(0.22, 1, 0.36, 1);
        }
        @keyframes countUp {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }
        .search-highlight {
            background: rgba(59, 130, 246, 0.3);
            padding: 2px 0;
            border-radius: 2px;
            font-weight: 600;
        }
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
        .search-input::placeholder {
            transition: opacity 0.2s;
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
    
    <div class="lg:pl-[280px]">
        <header class="h-16 bg-slate-900/50 backdrop-blur-md border-b border-slate-700/50 px-6 flex items-center justify-between lg:hidden">
            <h1 class="font-heading text-xl font-bold text-white">Categories</h1>
            <button onclick="toggleSidebar()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </header>
        </header>
        
        <main class="p-4 sm:p-6 md:p-8">
            <header class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <h1 class="font-heading text-3xl md:text-4xl font-bold text-white">Categories</h1>
                            <span class="category-count px-3 py-1 bg-blue-500/20 text-blue-400 text-sm font-bold rounded-full border border-blue-500/30">
                                <?php echo $categories->num_rows; ?>
                            </span>
                        </div>
                        <p class="text-slate-400 text-sm md:text-base">Organize and manage product categories</p>
                    </div>
                    <button onclick="showAddModal()" class="w-full md:w-auto px-4 py-2 md:px-6 md:py-3 bg-blue-500 hover:bg-blue-600 text-white text-sm md:text-base font-semibold rounded-xl transition-all duration-200 shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Add Category</span>
                    </button>
                </div>
                
                <!-- Search and Filter Bar -->
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <input type="text" id="searchInput" placeholder="Search by name, description, or products..." 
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
                            <button id="filterBtn" onclick="toggleFilterMenu()" class="px-4 py-3 bg-slate-800/50 border border-slate-700/50 rounded-xl text-white hover:bg-slate-700/50 transition-all flex items-center gap-2">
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
                                        <select id="sortSelect" class="w-full px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-base md:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 mb-4">
                                            <option value="name-asc">Name (A-Z)</option>
                                            <option value="name-desc">Name (Z-A)</option>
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
                                
                                <!-- Date Range Filter -->
                                <div class="mb-3">
                                    <label class="text-xs text-slate-400 mb-1.5 block">Created Date</label>
                                    <select id="dateFilter" class="w-full px-3 py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                        <option value="all">All Time</option>
                                        <option value="today">Today</option>
                                        <option value="week">This Week</option>
                                        <option value="month">This Month</option>
                                        <option value="year">This Year</option>
                                    </select>
                                </div>

                                <!-- Parent Category Filter -->
                                <div class="mb-3">
                                    <label class="text-xs text-slate-400 mb-1.5 block">Parent Category</label>
                                    <select id="parentFilter" class="w-full px-3 py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                        <option value="all">All Categories</option>
                                        <option value="main">Main Categories Only</option>
                                        <option value="sub">Subcategories Only</option>
                                    </select>
                                </div>

                                <!-- Product Count Filter -->
                                <div class="mb-3">
                                    <label class="text-xs text-slate-400 mb-1.5 block">Product Count</label>
                                    <select id="productCountFilter" class="w-full px-3 py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                        <option value="all">Any Amount</option>
                                        <option value="none">No Products (0)</option>
                                        <option value="low">Low (1-5)</option>
                                        <option value="medium">Medium (6-20)</option>
                                        <option value="high">High (20+)</option>
                                    </select>
                                </div>

                                <!-- Has Description Filter -->
                                <div class="mb-4">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" id="hasDescriptionFilter" class="w-4 h-4 rounded bg-slate-800/70 border-slate-700/50 text-blue-500 focus:ring-2 focus:ring-blue-500/50">
                                        <span class="text-sm text-slate-300">Has Description</span>
                                    </label>
                                </div>

                                <!-- Has Subcategories Filter -->
                                <div class="mb-4">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" id="hasSubcategoriesFilter" class="w-4 h-4 rounded bg-slate-800/70 border-slate-700/50 text-blue-500 focus:ring-2 focus:ring-blue-500/50">
                                        <span class="text-sm text-slate-300">Has Subcategories</span>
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
            
            <!-- Categories Grid -->
            <div id="categoriesGrid" class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-6">
                <?php 
                $categories->data_seek(0); // Reset pointer
                $hasCategories = false;
                while ($category = $categories->fetch_assoc()): 
                    $hasCategories = true;
                ?>
                    <div class="content-card p-4 md:p-6 rounded-xl category-item cursor-pointer hover:ring-2 hover:ring-blue-500/30 transition-all" 
                         data-name="<?php echo strtolower($category['name']); ?>" 
                         data-date="<?php echo $category['created_at']; ?>" 
                         data-description="<?php echo htmlspecialchars($category['description'] ?: ''); ?>"
                         onclick="showDetailsModal(<?php echo htmlspecialchars(json_encode($category)); ?>)">
                        <!-- Card View Content -->
                        <div class="card-view-content flex flex-col h-full">
                            <!-- Category Header -->
                            <div class="mb-3 md:mb-4 flex-1">
                                <h3 class="text-base md:text-xl font-bold text-white break-words leading-tight mb-2">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </h3>
                                <p class="text-xs md:text-sm text-slate-400 line-clamp-2 mb-2.5 md:mb-3">
                                    <?php echo htmlspecialchars($category['description'] ?: 'No description'); ?>
                                </p>
                                
                                <!-- Category Stats -->
                                <div class="flex flex-wrap gap-1.5 md:gap-2">
                                    <?php if ($category['parent_category_name']): ?>
                                        <span class="inline-flex items-center gap-1 px-1.5 md:px-2 py-0.5 md:py-1 bg-purple-500/10 text-purple-400 text-[10px] md:text-xs rounded-md border border-purple-500/20">
                                            <svg class="w-2.5 h-2.5 md:w-3 md:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                            </svg>
                                            <span class="truncate max-w-[80px] md:max-w-none"><?php echo htmlspecialchars($category['parent_category_name']); ?></span>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <span class="inline-flex items-center gap-1 px-1.5 md:px-2 py-0.5 md:py-1 bg-blue-500/10 text-blue-400 text-[10px] md:text-xs rounded-md border border-blue-500/20">
                                        <svg class="w-2.5 h-2.5 md:w-3 md:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                        <?php echo $category['product_count']; ?> Products
                                    </span>
                                    
                                    <?php if ($category['subcategory_count'] > 0): ?>
                                        <span class="inline-flex items-center gap-1 px-1.5 md:px-2 py-0.5 md:py-1 bg-green-500/10 text-green-400 text-[10px] md:text-xs rounded-md border border-green-500/20">
                                            <svg class="w-2.5 h-2.5 md:w-3 md:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                            </svg>
                                            <?php echo $category['subcategory_count']; ?> Subs
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Category Footer -->
                            <div class="border-t border-slate-700/50 pt-2.5 md:pt-3 mt-auto">
                                <div class="flex items-center justify-between text-[10px] md:text-xs text-slate-500 mb-2.5 md:mb-3">
                                    <div class="flex items-center gap-1 md:gap-1.5">
                                        <svg class="w-3 h-3 md:w-3.5 md:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <span class="truncate"><?php echo date('M d, Y', strtotime($category['created_at'])); ?></span>
                                    </div>
                                    <span class="px-1.5 md:px-2 py-0.5 md:py-1 bg-slate-700/50 rounded text-[10px] md:text-xs whitespace-nowrap">ID: <?php echo $category['id']; ?></span>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" onclick='(function(e){e.stopPropagation(); e.preventDefault(); editCategory(<?php echo json_encode($category); ?>);})(event)' 
                                        class="flex-1 px-3 py-2 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all hover:scale-105 flex items-center justify-center gap-1.5 text-xs md:text-sm font-medium"
                                        title="Edit category">
                                        <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        <span class="hidden sm:inline">Edit</span>
                                    </button>
                                    <button type="button" onclick="(function(e){e.stopPropagation(); e.preventDefault(); deleteCategory(<?php echo $category['id']; ?>, '<?php echo addslashes($category['name']); ?>');}) (event)" 
                                        class="flex-1 px-3 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all hover:scale-105 flex items-center justify-center gap-1.5 text-xs md:text-sm font-medium"
                                        title="Delete category">
                                        <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        <span class="hidden sm:inline">Delete</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- List View Content -->
                        <div class="list-view-content hidden">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-base md:text-lg font-bold text-white truncate mb-1">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </h3>
                                    <p class="text-sm text-slate-400 truncate">
                                        <?php echo htmlspecialchars($category['description'] ?: 'No description'); ?>
                                    </p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <div class="hidden md:flex items-center gap-2 text-xs text-slate-500">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <span><?php echo date('M d, Y', strtotime($category['created_at'])); ?></span>
                                    </div>
                                    <span class="hidden md:inline px-2 py-1 bg-slate-700/50 rounded text-xs text-slate-400">ID: <?php echo $category['id']; ?></span>
                                    <div class="flex gap-2">
                                        <button type="button" onclick='(function(e){e.stopPropagation(); e.preventDefault(); editCategory(<?php echo json_encode($category); ?>);})(event)' 
                                            class="p-1.5 md:p-2 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all hover:scale-110"
                                            title="Edit category">
                                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </button>
                                        <button type="button" onclick="(function(e){e.stopPropagation(); e.preventDefault(); deleteCategory(<?php echo $category['id']; ?>, '<?php echo addslashes($category['name']); ?>');}) (event)" 
                                            class="p-1.5 md:p-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all hover:scale-110"
                                            title="Delete category">
                                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <?php if (!$hasCategories): ?>
                    <div class="col-span-full">
                        <div class="empty-state content-card p-12 md:p-16 rounded-2xl text-center relative overflow-hidden">
                            <!-- Animated gradient background -->
                            <div class="absolute inset-0 bg-gradient-to-br from-blue-500/5 via-purple-500/5 to-pink-500/5 opacity-50"></div>
                            
                            <!-- Content -->
                            <div class="relative z-10">
                                <!-- Icon -->
                                <div class="w-24 h-24 mx-auto mb-6 bg-slate-800/40 rounded-full flex items-center justify-center border border-slate-700/30">
                                    <svg class="w-12 h-12 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                    </svg>
                                </div>
                                
                                <h3 class="text-2xl md:text-3xl font-bold text-white mb-3 font-heading">No Categories Yet</h3>
                                <p class="text-slate-400 text-base md:text-lg mb-8 max-w-md mx-auto">Start organizing your products by creating your first category</p>
                                
                                <!-- Action button -->
                                <button onclick="showAddModal()" class="group px-6 py-3 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30 hover:shadow-blue-500/50 hover:scale-105 inline-flex items-center gap-2">
                                    <svg class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span>Create First Category</span>
                                </button>
                                
                                <!-- Quick tips -->
                                <div class="mt-10 pt-8 border-t border-slate-700/50">
                                    <p class="text-sm text-slate-500 mb-4 font-semibold">Quick Tips:</p>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-left max-w-3xl mx-auto">
                                        <div class="flex items-start gap-3 p-4 bg-slate-800/30 rounded-lg border border-slate-700/30">
                                            <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-semibold text-white mb-1">Organize Products</h4>
                                                <p class="text-xs text-slate-400">Group similar products together</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3 p-4 bg-slate-800/30 rounded-lg border border-slate-700/30">
                                            <div class="w-8 h-8 bg-blue-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 16a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3zM14 16a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1h-4a1 1 0 01-1-1v-3z"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-semibold text-white mb-1">Create Hierarchies</h4>
                                                <p class="text-xs text-slate-400">Build parent-child relationships</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3 p-4 bg-slate-800/30 rounded-lg border border-slate-700/30">
                                            <div class="w-8 h-8 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-semibold text-white mb-1">Easy Navigation</h4>
                                                <p class="text-xs text-slate-400">Help customers find products faster</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <div class="mt-8 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="text-sm text-slate-400">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $items_per_page, $total_categories); ?> of <?php echo $total_categories; ?> categories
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
            
            <!-- No Results Message (Hidden by default) -->
            <div id="noResults" class="hidden col-span-full">
                <div class="content-card p-12 rounded-xl text-center">
                    <div class="w-20 h-20 mx-auto mb-4 bg-slate-800/50 rounded-full flex items-center justify-center">
                        <svg class="w-10 h-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">No Results Found</h3>
                    <p class="text-slate-400">Try adjusting your search or filter criteria</p>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add/Edit Modal -->
    <div id="modal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <h2 id="modalTitle" class="font-heading text-xl md:text-2xl font-bold text-white">Add Category</h2>
                <button onclick="closeModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <form id="categoryForm" method="POST" action="" class="p-5 md:p-6">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="categoryId">
                
                <div class="mb-5">
                    <label for="name" class="block text-sm font-semibold text-slate-300 mb-2">Category Name *</label>
                    <input type="text" id="name" name="name" required maxlength="100"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                        placeholder="e.g., Electronics">
                </div>
                
                <div class="mb-5">
                    <label for="parentCategory" class="block text-sm font-semibold text-slate-300 mb-2">Parent Category</label>
                    <select id="parentCategory" name="parent_id" class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all">
                        <option value="">None (Main Category)</option>
                        <?php 
                        $all_categories->data_seek(0);
                        while ($cat = $all_categories->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Optional - Select a parent to make this a subcategory</p>
                </div>
                
                <div class="mb-6">
                    <label for="description" class="block text-sm font-semibold text-slate-300 mb-2">Description</label>
                    <textarea id="description" name="description" rows="3" maxlength="500"
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all resize-none"
                        placeholder="Brief description of this category"></textarea>
                    <p class="text-xs text-slate-600 mt-1">Optional - Max 500 characters</p>
                </div>
                
                <div class="flex flex-col-reverse md:flex-row gap-3">
                    <button type="button" onclick="closeModal()" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30">
                        Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Details Modal -->
    <div id="detailsModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-700/50 rounded-2xl w-full max-w-lg shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-4 md:p-6 border-b border-slate-800/60">
                <h2 class="font-heading text-lg md:text-2xl font-bold text-white">Category Details</h2>
                <button onclick="closeDetailsModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <div class="p-4 md:p-6 space-y-4 md:space-y-6">
                <!-- Category Name -->
                <div>
                    <h3 id="detailsName" class="text-xl md:text-2xl font-bold text-white mb-1 md:mb-2"></h3>
                    <p id="detailsDescription" class="text-slate-400 text-sm md:text-base"></p>
                </div>

                <!-- Details Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4">
                    <!-- ID -->
                    <div class="bg-slate-900/50 p-3 md:p-4 rounded-xl border border-slate-800/50">
                        <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm mb-1">
                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path>
                            </svg>
                            <span>Category ID</span>
                        </div>
                        <p id="detailsId" class="text-white font-semibold text-sm md:text-base"></p>
                    </div>

                    <!-- Created Date -->
                    <div class="bg-slate-900/50 p-3 md:p-4 rounded-xl border border-slate-800/50">
                        <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm mb-1">
                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            <span>Created Date</span>
                        </div>
                        <p id="detailsCreated" class="text-white font-semibold text-sm md:text-base"></p>
                    </div>

                    <!-- Last Updated -->
                    <div class="bg-slate-900/50 p-3 md:p-4 rounded-xl border border-slate-800/50">
                        <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm mb-1">
                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            <span>Last Updated</span>
                        </div>
                        <p id="detailsUpdated" class="text-white font-semibold text-sm md:text-base"></p>
                    </div>

                    <!-- Updated By -->
                    <div class="bg-slate-900/50 p-3 md:p-4 rounded-xl border border-slate-800/50">
                        <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm mb-1">
                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            <span>Updated By</span>
                        </div>
                        <p id="detailsUpdatedBy" class="text-white font-semibold text-sm md:text-base"></p>
                    </div>
                    
                    <!-- Product Count -->
                    <div class="bg-slate-900/50 p-3 md:p-4 rounded-xl border border-slate-800/50">
                        <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm mb-1">
                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                            <span>Products</span>
                        </div>
                        <p id="detailsProducts" class="text-white font-semibold text-sm md:text-base"></p>
                    </div>
                    
                    <!-- Subcategories Count -->
                    <div class="bg-slate-900/50 p-3 md:p-4 rounded-xl border border-slate-800/50">
                        <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm mb-1">
                            <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            <span>Subcategories</span>
                        </div>
                        <p id="detailsSubcategories" class="text-white font-semibold text-sm md:text-base"></p>
                    </div>
                </div>
                
                <!-- Parent Category Info -->
                <div id="detailsParentSection" class="hidden bg-slate-900/50 p-3 md:p-4 rounded-xl border border-slate-800/50">
                    <div class="flex items-center gap-2 text-slate-500 text-xs md:text-sm mb-1">
                        <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                        </svg>
                        <span>Parent Category</span>
                    </div>
                    <p id="detailsParent" class="text-white font-semibold text-sm md:text-base"></p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col-reverse md:flex-row gap-3 pt-4 pb-4 px-4 border-t border-slate-800/60">
                    <button type="button" onclick="closeDetailsModal()" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Close
                    </button>
                    <button type="button" id="detailsEditBtn" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30">
                        Edit Category
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Modal -->
    <div id="deleteModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 backdrop-blur-md z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-red-500/20 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-red-500/20 rounded-full flex items-center justify-center">
                        <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Delete Category</h2>
                </div>
                <button onclick="closeDeleteModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <form method="POST" action="" class="p-5 md:p-6">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteId">
                
                <p class="text-slate-300 mb-2">Are you sure you want to delete this category?</p>
                <div class="p-4 bg-slate-900/70 rounded-xl border border-slate-800/60 mb-6">
                    <p class="text-white font-semibold" id="deleteName"></p>
                </div>
                <p class="text-sm text-red-400 mb-6">This action cannot be undone. All products in this category will need to be reassigned.</p>
                
                <div class="flex flex-col-reverse md:flex-row gap-3">
                    <button type="button" onclick="closeDeleteModal()" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-red-500/30">
                        Delete Category
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Modal Functions
        function showAddModal() {
            const modal = document.getElementById('modal');
            document.getElementById('modalTitle').textContent = 'Add Category';
            document.getElementById('formAction').value = 'add';
            document.getElementById('categoryForm').reset();
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.add('show');
            });
            setTimeout(() => document.getElementById('name').focus(), 400);
        }
        
        // Details Modal Functions
        function showDetailsModal(category) {
            const modal = document.getElementById('detailsModal');
            
            // Populate details
            document.getElementById('detailsName').textContent = category.name;
            document.getElementById('detailsDescription').textContent = category.description || 'No description provided';
            document.getElementById('detailsId').textContent = '#' + category.id;
            
            // Format dates
            const createdDate = new Date(category.created_at);
            const updatedDate = new Date(category.updated_at || category.created_at);
            
            document.getElementById('detailsCreated').textContent = createdDate.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            document.getElementById('detailsUpdated').textContent = updatedDate.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            // Updated by (using session username or 'Admin' as default)
            document.getElementById('detailsUpdatedBy').textContent = '<?php echo $_SESSION['username'] ?? 'Admin'; ?>';
            
            // Product count and subcategories
            document.getElementById('detailsProducts').textContent = category.product_count || '0';
            document.getElementById('detailsSubcategories').textContent = category.subcategory_count || '0';
            
            // Parent category
            const parentSection = document.getElementById('detailsParentSection');
            if (category.parent_category_name) {
                parentSection.classList.remove('hidden');
                document.getElementById('detailsParent').textContent = category.parent_category_name;
            } else {
                parentSection.classList.add('hidden');
            }
            
            // Setup edit button
            document.getElementById('detailsEditBtn').onclick = function() {
                closeDetailsModal();
                editCategory(category);
            };
            
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.add('show');
            });
        }
        
        function closeDetailsModal() {
            const modal = document.getElementById('detailsModal');
            modal.classList.remove('show');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }
        
        // Filter Menu Toggle
        function toggleFilterMenu() {
            const menu = document.getElementById('filterMenu');
            menu.classList.toggle('hidden');
        }
        
        // Close filter menu on backdrop click (mobile)
        function closeFilterOnBackdrop(event) {
            if (event.target.id === 'filterMenu') {
                document.getElementById('filterMenu').classList.add('hidden');
            }
        }
        
        // Close filter menu when clicking outside
        document.addEventListener('click', function(e) {
            const filterBtn = document.getElementById('filterBtn');
            const filterMenu = document.getElementById('filterMenu');
            if (!filterBtn.contains(e.target) && !filterMenu.contains(e.target)) {
                filterMenu.classList.add('hidden');
            }
        });
        
        function editCategory(category) {
            const modal = document.getElementById('modal');
            document.getElementById('modalTitle').textContent = 'Edit Category';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('categoryId').value = category.id;
            document.getElementById('name').value = category.name;
            document.getElementById('description').value = category.description;
            document.getElementById('parentCategory').value = category.parent_id || '';
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.add('show');
            });
            setTimeout(() => document.getElementById('name').focus(), 400);
        }
        
        function closeModal() {
            const modal = document.getElementById('modal');
            modal.classList.remove('show');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }
        
        function deleteCategory(id, name) {
            const modal = document.getElementById('deleteModal');
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteName').textContent = name;
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.add('show');
            });
        }
        
        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('show');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }
        
        // View switching functionality
        function switchView(view) {
            const gridBtn = document.getElementById('gridViewBtn');
            const listBtn = document.getElementById('listViewBtn');
            const categoriesGrid = document.getElementById('categoriesGrid');
            const cardContents = document.querySelectorAll('.card-view-content');
            const listContents = document.querySelectorAll('.list-view-content');
            
            if (view === 'grid') {
                // Update buttons
                gridBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.remove('hover:bg-slate-700/50', 'text-slate-400');
                listBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.add('hover:bg-slate-700/50', 'text-slate-400');
                
                // Update grid layout - 2 cols on mobile, 2 on tablet, 3 on desktop
                categoriesGrid.classList.remove('grid-cols-1');
                categoriesGrid.classList.add('grid-cols-2', 'lg:grid-cols-3');
                
                // Show card view, hide list view
                cardContents.forEach(card => card.classList.remove('hidden'));
                listContents.forEach(list => list.classList.add('hidden'));
                
                localStorage.setItem('categoryView', 'grid');
            } else {
                // Update buttons
                listBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.remove('hover:bg-slate-700/50', 'text-slate-400');
                gridBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.add('hover:bg-slate-700/50', 'text-slate-400');
                
                // Update grid layout to single column only
                categoriesGrid.classList.remove('grid-cols-2', 'md:grid-cols-2', 'lg:grid-cols-3');
                categoriesGrid.classList.add('grid-cols-1');
                
                // Show list view, hide card view
                cardContents.forEach(card => card.classList.add('hidden'));
                listContents.forEach(list => list.classList.remove('hidden'));
                
                localStorage.setItem('categoryView', 'list');
            }
        }
        
        // Restore saved view on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedView = localStorage.getItem('categoryView') || 'grid';
            if (savedView === 'list') {
                switchView('list');
            }
        });
        
        // Search and filter functionality with debouncing
        let searchDebounceTimer;
        const DEBOUNCE_DELAY = 300;
        
        function searchCategories() {
            clearTimeout(searchDebounceTimer);
            const searchInput = document.getElementById('searchInput');
            const clearBtn = document.getElementById('clearSearchBtn');
            const searchIcon = document.getElementById('searchIcon');
            const searchLoading = document.getElementById('searchLoading');
            
            // Show/hide clear button
            if (searchInput.value.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }
            
            // Show loading indicator
            searchIcon.classList.add('hidden');
            searchLoading.classList.remove('hidden');
            
            searchDebounceTimer = setTimeout(() => {
                filterCategories();
                searchIcon.classList.remove('hidden');
                searchLoading.classList.add('hidden');
            }, DEBOUNCE_DELAY);
        }
        
        function clearSearch() {
            const searchInput = document.getElementById('searchInput');
            searchInput.value = '';
            document.getElementById('clearSearchBtn').classList.add('hidden');
            document.getElementById('searchResultCount').classList.add('hidden');
            removeSearchHighlights();
            filterCategories();
        }
        
        function highlightSearchTerm(text, searchTerm) {
            if (!searchTerm) return text;
            const regex = new RegExp(`(${searchTerm.replace(/[.*+?^${}()|[\\]\\\\]/g, '\\\\$&')})`, 'gi');
            return text.replace(regex, '<span class="search-highlight">$1</span>');
        }
        
        function removeSearchHighlights() {
            document.querySelectorAll('.search-highlight').forEach(el => {
                const parent = el.parentNode;
                parent.replaceChild(document.createTextNode(el.textContent), el);
                parent.normalize();
            });
        }
        
        function filterCategories() {
            const searchInput = document.getElementById('searchInput');
            const dateFilter = document.getElementById('dateFilter');
            const parentFilter = document.getElementById('parentFilter');
            const productCountFilter = document.getElementById('productCountFilter');
            const hasDescriptionFilter = document.getElementById('hasDescriptionFilter');
            const hasSubcategoriesFilter = document.getElementById('hasSubcategoriesFilter');
            const searchResultCount = document.getElementById('searchResultCount');
            
            const searchTerm = searchInput.value.toLowerCase().trim();
            const categoryItems = document.querySelectorAll('.category-item');
            let visibleCount = 0;
            
            // Remove previous highlights
            removeSearchHighlights();
            
            const now = new Date();
            const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
            const monthAgo = new Date(today.getFullYear(), today.getMonth() - 1, today.getDate());
            const yearAgo = new Date(today.getFullYear() - 1, today.getMonth(), today.getDate());
            
            categoryItems.forEach(item => {
                const name = item.getAttribute('data-name').toLowerCase();
                const description = item.getAttribute('data-description').toLowerCase();
                const itemDate = new Date(item.getAttribute('data-date'));
                
                let show = true;
                
                // Enhanced multi-field search filter
                if (searchTerm) {
                    const nameMatch = name.includes(searchTerm);
                    const descMatch = description.includes(searchTerm);
                    
                    if (!nameMatch && !descMatch) {
                        show = false;
                    }
                }
                
                // Date filter
                if (dateFilter.value !== 'all') {
                    if (dateFilter.value === 'today' && itemDate < today) show = false;
                    else if (dateFilter.value === 'week' && itemDate < weekAgo) show = false;
                    else if (dateFilter.value === 'month' && itemDate < monthAgo) show = false;
                    else if (dateFilter.value === 'year' && itemDate < yearAgo) show = false;
                }
                
                // Parent filter
                const parentBadge = item.querySelector('.bg-purple-500\\/10');
                if (parentFilter.value === 'main' && parentBadge) show = false;
                else if (parentFilter.value === 'sub' && !parentBadge) show = false;
                
                // Product count filter
                if (productCountFilter.value !== 'all') {
                    const productBadge = item.querySelector('.bg-blue-500\\/10');
                    if (productBadge) {
                        const productText = productBadge.textContent.trim();
                        const productCount = parseInt(productText.match(/\\d+/)?.[0] || '0');
                        
                        if (productCountFilter.value === 'none' && productCount !== 0) show = false;
                        else if (productCountFilter.value === 'low' && (productCount < 1 || productCount > 5)) show = false;
                        else if (productCountFilter.value === 'medium' && (productCount < 6 || productCount > 20)) show = false;
                        else if (productCountFilter.value === 'high' && productCount <= 20) show = false;
                    }
                }
                
                // Description filter
                if (hasDescriptionFilter.checked && !description) show = false;
                
                // Subcategories filter
                if (hasSubcategoriesFilter.checked) {
                    const subcategoryBadge = item.querySelector('.bg-green-500\\/10');
                    if (!subcategoryBadge) show = false;
                }
                
                item.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });
            
            // Apply search highlighting for visible items
            if (searchTerm) {
                document.querySelectorAll('.category-item:not([style*=\"display: none\"])').forEach(item => {
                    const nameElement = item.querySelector('h3');
                    const descElement = item.querySelector('p.text-slate-400');
                    
                    if (nameElement) {
                        const originalName = nameElement.textContent;
                        nameElement.innerHTML = highlightSearchTerm(originalName, searchTerm);
                    }
                    if (descElement) {
                        const originalDesc = descElement.textContent;
                        descElement.innerHTML = highlightSearchTerm(originalDesc, searchTerm);
                    }
                });
                
                // Show search result count
                searchResultCount.textContent = visibleCount;
                searchResultCount.classList.remove('hidden');
            } else {
                searchResultCount.classList.add('hidden');
            }
            
            // Show/hide no results message
            const noResults = document.getElementById('noResults');
            if (visibleCount === 0 && categoryItems.length > 0) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
            
            updateActiveFilters();
            saveFiltersToLocalStorage();
        }
        
        function sortCategories(sortBy) {
            const categoriesGrid = document.getElementById('categoriesGrid');
            const categoryItems = Array.from(document.querySelectorAll('.category-item'));
            
            const sortFn = {
                'name-asc': (a, b) => a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')),
                'name-desc': (a, b) => b.getAttribute('data-name').localeCompare(a.getAttribute('data-name')),
                'date-desc': (a, b) => new Date(b.getAttribute('data-date')) - new Date(a.getAttribute('data-date')),
                'date-asc': (a, b) => new Date(a.getAttribute('data-date')) - new Date(b.getAttribute('data-date'))
            }[sortBy];
            
            if (sortFn) {
                categoryItems.sort(sortFn).forEach(item => categoriesGrid.appendChild(item));
            }
        }
        
        function updateActiveFilters() {
            const container = document.getElementById('activeFilters');
            const badgesContainer = document.getElementById('filterBadges');
            const dateFilter = document.getElementById('dateFilter');
            const parentFilter = document.getElementById('parentFilter');
            const productCountFilter = document.getElementById('productCountFilter');
            const hasDescription = document.getElementById('hasDescriptionFilter');
            const hasSubcategories = document.getElementById('hasSubcategoriesFilter');
            const filterCountBadge = document.getElementById('filterCount');
            
            let filtersHTML = '';
            let activeFilterCount = 0;
            
            if (dateFilter.value && dateFilter.value !== 'all') {
                const dateName = dateFilter.options[dateFilter.selectedIndex].text;
                filtersHTML += `<span class=\"filter-badge\">
                    <svg class=\"w-3.5 h-3.5\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\">
                        <path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z\"></path>
                    </svg>
                    ${dateName}
                    <button onclick=\"clearFilter('date')\">×</button>
                </span>`;
                activeFilterCount++;
            }
            
            if (parentFilter.value && parentFilter.value !== 'all') {
                const parentName = parentFilter.options[parentFilter.selectedIndex].text;
                filtersHTML += `<span class=\"filter-badge\">
                    <svg class=\"w-3.5 h-3.5\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\">
                        <path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z\"></path>
                    </svg>
                    ${parentName}
                    <button onclick=\"clearFilter('parent')\">×</button>
                </span>`;
                activeFilterCount++;
            }
            
            if (productCountFilter.value && productCountFilter.value !== 'all') {
                const countName = productCountFilter.options[productCountFilter.selectedIndex].text;
                filtersHTML += `<span class=\"filter-badge\">
                    <svg class=\"w-3.5 h-3.5\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\">
                        <path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4\"></path>
                    </svg>
                    ${countName}
                    <button onclick=\"clearFilter('productCount')\">×</button>
                </span>`;
                activeFilterCount++;
            }
            
            if (hasDescription.checked) {
                filtersHTML += `<span class=\"filter-badge\">
                    <svg class=\"w-3.5 h-3.5\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\">
                        <path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z\"></path>
                    </svg>
                    Has Description
                    <button onclick=\"clearFilter('description')\">×</button>
                </span>`;
                activeFilterCount++;
            }
            
            if (hasSubcategories.checked) {
                filtersHTML += `<span class=\"filter-badge\">
                    <svg class=\"w-3.5 h-3.5\" fill=\"none\" stroke=\"currentColor\" viewBox=\"0 0 24 24\">
                        <path stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"2\" d=\"M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2\"></path>
                    </svg>
                    Has Subcategories
                    <button onclick=\"clearFilter('subcategories')\">×</button>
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
        
        function clearFilter(type) {
            if (type === 'date') document.getElementById('dateFilter').value = 'all';
            else if (type === 'parent') document.getElementById('parentFilter').value = 'all';
            else if (type === 'productCount') document.getElementById('productCountFilter').value = 'all';
            else if (type === 'description') document.getElementById('hasDescriptionFilter').checked = false;
            else if (type === 'subcategories') document.getElementById('hasSubcategoriesFilter').checked = false;
            
            filterCategories();
        }
        
        function clearAllFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('dateFilter').value = 'all';
            document.getElementById('parentFilter').value = 'all';
            document.getElementById('productCountFilter').value = 'all';
            document.getElementById('hasDescriptionFilter').checked = false;
            document.getElementById('hasSubcategoriesFilter').checked = false;
            document.getElementById('sortSelect').value = 'name-asc';
            document.getElementById('clearSearchBtn').classList.add('hidden');
            document.getElementById('searchResultCount').classList.add('hidden');
            removeSearchHighlights();
            filterCategories();
            saveFiltersToLocalStorage();
        }
        
        function clearFilters() {
            clearAllFilters();
            const filterMenu = document.getElementById('filterMenu');
            if (filterMenu) {
                filterMenu.classList.add('hidden');
            }
        }
        
        function applyFilters() {
            filterCategories();
            updateActiveFilters();
            const filterMenu = document.getElementById('filterMenu');
            if (filterMenu) {
                filterMenu.classList.add('hidden');
            }
        }
        
        // Filter persistence with localStorage
        function saveFiltersToLocalStorage() {
            const filters = {
                date: document.getElementById('dateFilter').value,
                parent: document.getElementById('parentFilter').value,
                productCount: document.getElementById('productCountFilter').value,
                hasDescription: document.getElementById('hasDescriptionFilter').checked,
                hasSubcategories: document.getElementById('hasSubcategoriesFilter').checked,
                sort: document.getElementById('sortSelect').value
            };
            localStorage.setItem('categoryFilters', JSON.stringify(filters));
        }
        
        function loadFiltersFromLocalStorage() {
            const savedFilters = localStorage.getItem('categoryFilters');
            if (savedFilters) {
                try {
                    const filters = JSON.parse(savedFilters);
                    document.getElementById('dateFilter').value = filters.date || 'all';
                    document.getElementById('parentFilter').value = filters.parent || 'all';
                    document.getElementById('productCountFilter').value = filters.productCount || 'all';
                    document.getElementById('hasDescriptionFilter').checked = filters.hasDescription || false;
                    document.getElementById('hasSubcategoriesFilter').checked = filters.hasSubcategories || false;
                    document.getElementById('sortSelect').value = filters.sort || 'name-asc';
                    
                    // Apply the loaded filters
                    filterCategories();
                    sortCategories(filters.sort || 'name-asc');
                } catch (e) {
                    console.error('Error loading filters:', e);
                }
            }
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K to open add modal
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                showAddModal();
            }
            
            // Ctrl/Cmd + F to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
            
            // Escape to close modals or clear search
            if (e.key === 'Escape') {
                const searchInput = document.getElementById('searchInput');
                if (document.activeElement === searchInput && searchInput.value) {
                    clearSearch();
                } else {
                    closeModal();
                    closeDeleteModal();
                    const filterMenu = document.getElementById('filterMenu');
                    if (filterMenu && !filterMenu.classList.contains('hidden')) {
                        filterMenu.classList.add('hidden');
                    }
                }
            }
        });
        
        // Initialize search with event listener
        document.getElementById('searchInput').addEventListener('input', searchCategories);
        document.getElementById('sortSelect').addEventListener('change', function() {
            sortCategories(this.value);
            saveFiltersToLocalStorage();
        });
        
        // Load saved filters and view on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedView = localStorage.getItem('categoryView') || 'grid';
            if (savedView === 'list') {
                switchView('list');
            }
            loadFiltersFromLocalStorage();
        });
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.bg-green-500\\/10, .bg-red-500\\/10');
            alerts.forEach(alert => {
                if (alert.querySelector('.text-green-400, .text-red-400')) {
                    alert.style.transition = 'opacity 0.5s, transform 0.5s';
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => alert.remove(), 500);
                }
            });
        }, 5000);
    </script>
</body>
</html>
