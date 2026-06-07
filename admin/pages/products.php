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
                $category_id = !empty($_POST['category_id']) && intval($_POST['category_id']) > 0 ? intval($_POST['category_id']) : null;
                $name = trim($_POST['name']);
                $brand = trim($_POST['brand'] ?? '');
                $description = trim($_POST['description']);
                $cost_price = !empty($_POST['cost_price']) ? floatval($_POST['cost_price']) : null;
                $selling_price = floatval($_POST['selling_price']);
                $price = floatval($_POST['price']);
                $tax_percentage = !empty($_POST['tax_percentage']) ? floatval($_POST['tax_percentage']) : 0;
                $sku = !empty($_POST['sku']) ? trim($_POST['sku']) : null;
                $status = $_POST['status'] ?? 'active';
                $initial_stock = intval($_POST['initial_stock'] ?? 0);
                $min_quantity = intval($_POST['min_quantity'] ?? 10);
                
                if (!empty($name) && $price >= 0) {
                    $conn->begin_transaction();
                    try {
                        // Handle image uploads
                        $main_image = null;
                        $images = [null, null, null, null];
                        $additional_images = [];
                        
                        // Upload main image
                        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                            $ext = strtolower(pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION));
                            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                $main_image = 'product_' . time() . '_main.' . $ext;
                                move_uploaded_file($_FILES['main_image']['tmp_name'], '../../uploads/products/' . $main_image);
                            }
                        }
                        
                        // Upload multiple additional images at once
                        if (isset($_FILES['additional_images'])) {
                            $file_count = count($_FILES['additional_images']['name']);
                            for ($i = 0; $i < $file_count; $i++) {
                                if ($_FILES['additional_images']['error'][$i] === UPLOAD_ERR_OK) {
                                    $ext = strtolower(pathinfo($_FILES['additional_images']['name'][$i], PATHINFO_EXTENSION));
                                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                        // Store up to 4 in the main images array for backward compatibility
                                        if ($i < 4) {
                                            $images[$i] = 'product_' . time() . '_' . ($i + 1) . '.' . $ext;
                                            move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], '../../uploads/products/' . $images[$i]);
                                        }
                                        // Store all in the additional_images array
                                        $image_name = 'product_' . time() . '_img_' . $i . '.' . $ext;
                                        move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], '../../uploads/products/' . $image_name);
                                        $additional_images[] = $image_name;
                                    }
                                }
                            }
                        }
                        
                        // Insert product
                        $stmt = $conn->prepare("INSERT INTO products (category_id, name, brand, description, cost_price, selling_price, price, main_image, image_1, image_2, image_3, image_4, status, tax_percentage, sku) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("isssdddsssssdds", $category_id, $name, $brand, $description, $cost_price, $selling_price, $price, $main_image, $images[0], $images[1], $images[2], $images[3], $status, $tax_percentage, $sku);
                        $stmt->execute();
                        $product_id = $conn->insert_id;
                        $stmt->close();
                        
                        // Insert specifications
                        if (isset($_POST['spec_keys']) && is_array($_POST['spec_keys'])) {
                            $spec_keys = $_POST['spec_keys'];
                            $spec_values = $_POST['spec_values'];
                            $spec_stmt = $conn->prepare("INSERT INTO product_specifications (product_id, spec_key, spec_value, display_order) VALUES (?, ?, ?, ?)");
                            foreach ($spec_keys as $index => $key) {
                                if (!empty($key) && !empty($spec_values[$index])) {
                                    $spec_stmt->bind_param("issi", $product_id, $key, $spec_values[$index], $index);
                                    $spec_stmt->execute();
                                }
                            }
                            $spec_stmt->close();
                        }
                        
                        // Insert stock
                        $stmt = $conn->prepare("INSERT INTO stocks (product_id, quantity, min_quantity) VALUES (?, ?, ?)");
                        $stmt->bind_param("iii", $product_id, $initial_stock, $min_quantity);
                        $stmt->execute();
                        $stmt->close();
                        
                        logAudit($conn, 'create', 'products', $product_id, "Created product: $name (Initial stock: $initial_stock, Tax: $tax_percentage%, SKU: $sku, Images: " . count($additional_images) . ")");
                        
                        $conn->commit();
                        setSuccessToast('Product added successfully');
                        header('Location: products.php');
                        exit;
                    } catch (Exception $e) {
                        $conn->rollback();
                        setErrorToast('Error adding product: ' . $e->getMessage());
                    }
                } else {
                    setErrorToast('Product name and valid price are required');
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $category_id = !empty($_POST['category_id']) && intval($_POST['category_id']) > 0 ? intval($_POST['category_id']) : null;
                $name = trim($_POST['name']);
                $brand = trim($_POST['brand'] ?? '');
                $description = trim($_POST['description']);
                $cost_price = !empty($_POST['cost_price']) ? floatval($_POST['cost_price']) : null;
                $selling_price = floatval($_POST['selling_price']);
                $price = floatval($_POST['price']);
                $tax_percentage = !empty($_POST['tax_percentage']) ? floatval($_POST['tax_percentage']) : 0;
                $sku = !empty($_POST['sku']) ? trim($_POST['sku']) : null;
                $status = $_POST['status'] ?? 'active';
                
                if (!empty($name) && $price >= 0) {
                    // Get current product data
                    $stmt = $conn->prepare("SELECT main_image, image_1, image_2, image_3, image_4 FROM products WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $current = $result->fetch_assoc();
                    $stmt->close();
                    
                    // Handle image deletions from form
                    $deleted_images = [];
                    for ($i = 1; $i <= 4; $i++) {
                        $image_key = 'image_' . $i;
                        if (isset($_POST['delete_image_' . $image_key]) && $_POST['delete_image_' . $image_key] == '1') {
                            $image_filename = $current[$image_key];
                            if ($image_filename && file_exists('../../uploads/products/' . $image_filename)) {
                                unlink('../../uploads/products/' . $image_filename);
                                $deleted_images[] = $image_filename;
                            }
                            $current[$image_key] = null;
                        }
                    }
                    
                    // Handle image uploads
                    $main_image = $current['main_image'];
                    $images = [$current['image_1'], $current['image_2'], $current['image_3'], $current['image_4']];
                    
                    // Upload new main image if provided
                    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                            // Delete old image
                            if ($main_image && file_exists('../../uploads/products/' . $main_image)) {
                                unlink('../../uploads/products/' . $main_image);
                            }
                            $main_image = 'product_' . time() . '_main.' . $ext;
                            move_uploaded_file($_FILES['main_image']['tmp_name'], '../../uploads/products/' . $main_image);
                        }
                    }
                    
                    // Upload multiple additional images at once
                    if (isset($_FILES['additional_images']) && count($_FILES['additional_images']['name']) > 0 && $_FILES['additional_images']['name'][0] != '') {
                        // Upload new images - these will be appended or replace existing based on user action
                        $file_count = count($_FILES['additional_images']['name']);
                        $new_images = [null, null, null, null];
                        
                        for ($i = 0; $i < $file_count && $i < 4; $i++) {
                            if ($_FILES['additional_images']['error'][$i] === UPLOAD_ERR_OK) {
                                $ext = strtolower(pathinfo($_FILES['additional_images']['name'][$i], PATHINFO_EXTENSION));
                                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                    // Find the first available slot (those not marked for deletion)
                                    for ($slot = 0; $slot < 4; $slot++) {
                                        if ($images[$slot] === null) {
                                            $images[$slot] = 'product_' . time() . '_' . ($slot + 1) . '.' . $ext;
                                            move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], '../../uploads/products/' . $images[$slot]);
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                    }
                    
                    $stmt = $conn->prepare("UPDATE products SET category_id = ?, name = ?, brand = ?, description = ?, cost_price = ?, selling_price = ?, price = ?, main_image = ?, image_1 = ?, image_2 = ?, image_3 = ?, image_4 = ?, status = ?, tax_percentage = ?, sku = ? WHERE id = ?");
                    $stmt->bind_param("isssdddsssssddsi", $category_id, $name, $brand, $description, $cost_price, $selling_price, $price, $main_image, $images[0], $images[1], $images[2], $images[3], $status, $tax_percentage, $sku, $id);
                    
                    if ($stmt->execute()) {
                        // Update specifications - delete old ones and insert new ones
                        $conn->query("DELETE FROM product_specifications WHERE product_id = $id");
                        
                        if (isset($_POST['spec_keys']) && is_array($_POST['spec_keys'])) {
                            $spec_keys = $_POST['spec_keys'];
                            $spec_values = $_POST['spec_values'];
                            $spec_stmt = $conn->prepare("INSERT INTO product_specifications (product_id, spec_key, spec_value, display_order) VALUES (?, ?, ?, ?)");
                            foreach ($spec_keys as $index => $key) {
                                if (!empty($key) && !empty($spec_values[$index])) {
                                    $spec_stmt->bind_param("issi", $id, $key, $spec_values[$index], $index);
                                    $spec_stmt->execute();
                                }
                            }
                            $spec_stmt->close();
                        }
                        
                        logAudit($conn, 'update', 'products', $id, "Updated product: $name (Tax: $tax_percentage%, SKU: $sku)" . (!empty($deleted_images) ? ". Deleted images: " . implode(', ', $deleted_images) : ""));
                        setSuccessToast('Product updated successfully');
                        $stmt->close();
                        header('Location: products.php');
                        exit;
                    } else {
                        setErrorToast('Error updating product');
                    }
                    $stmt->close();
                } else {
                    setErrorToast('Product name and valid price are required');
                }
                break;
            
            case 'delete':
                $id = intval($_POST['id']);
                
                try {
                    // Get product info and images before deletion
                    $stmt = $conn->prepare("SELECT name, main_image, image_1, image_2, image_3, image_4 FROM products WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $product = $result->fetch_assoc();
                    $product_name = $product['name'];
                    $stmt->close();
                    
                    // Delete the product
                    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    
                    // Delete associated images
                    if ($product) {
                        $images = [$product['main_image'], $product['image_1'], $product['image_2'], $product['image_3'], $product['image_4']];
                        foreach ($images as $image) {
                            if ($image && file_exists('../../uploads/products/' . $image)) {
                                unlink('../../uploads/products/' . $image);
                            }
                        }
                    }
                    
                    logAudit($conn, 'delete', 'products', $id, "Deleted product: $product_name");
                    $stmt->close();
                    setSuccessToast('Product deleted successfully');
                    header('Location: products.php');
                    exit;
                } catch (mysqli_sql_exception $e) {
                    $errorMessage = handleDatabaseError($e, 'products.php - delete');
                    setErrorToast($errorMessage);
                    header('Location: products.php');
                    exit;
                }
                break;
        }
    }
}

// Pagination setup
$items_per_page = 20;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Get total count
$total_result = $conn->query("SELECT COUNT(*) as count FROM products");
$total_products = $total_result->fetch_assoc()['count'];
$total_pages = ceil($total_products / $items_per_page);

// Get products with category and stock info with pagination
$products = $conn->query("
    SELECT p.*, c.name as category_name, s.quantity, s.min_quantity
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN stocks s ON p.id = s.product_id
    ORDER BY p.name ASC
    LIMIT $items_per_page OFFSET $offset
");

// Get categories for dropdown
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Admin App</title>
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
            transform: translateY(-4px);
            background-color: rgba(15, 23, 42, 0.8);
            border-color: rgba(71, 85, 105, 0.8);
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.4);
        }
        .content-card:nth-child(1) { animation-delay: 0.05s; }
        .content-card:nth-child(2) { animation-delay: 0.1s; }
        .content-card:nth-child(3) { animation-delay: 0.15s; }
        .content-card:nth-child(4) { animation-delay: 0.2s; }
        .content-card:nth-child(5) { animation-delay: 0.25s; }
        .content-card:nth-child(6) { animation-delay: 0.3s; }
        @keyframes fade-in-up {
            from { 
                opacity: 0; 
                transform: translateY(20px);
            }
            to { 
                opacity: 1; 
                transform: translateY(0);
            }
        }
        /* Ensure cards maintain size after animation */
        .content-card.animation-complete {
            animation: none;
            opacity: 1;
            transform: translateY(0);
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
        /* List view styling - default to card view */
        .list-view-content {
            display: none;
        }
        /* When hidden class is applied, force hide */
        .card-view-content.hidden,
        .list-view-content.hidden {
            display: none !important;
        }
        /* When list view is shown, ensure it's block */
        .list-view-content:not(.hidden) {
            display: block;
        }
        
        /* Ensure grid maintains consistent sizing and proper wrapping */
        #productsGrid {
            display: grid !important;
        }
        #productsGrid > .content-card {
            display: flex !important;
            flex-direction: column !important;
            min-width: 0;
        }
        
        .product-count {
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
        
        /* Grid View Styling */
        #productsGrid {
            display: grid;
        }
        #productsGrid.hidden {
            display: none !important;
        }
        
        /* List View Styling - Horizontal Cards */
        #tableViewContainer {
            display: none !important;
        }
        #tableViewContainer:not(.hidden) {
            display: block !important;
        }
        
        #tableViewContainer .product-card {
            display: block !important;
            width: 100%;
            animation: slideInCard 0.5s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            opacity: 0;
        }
        
        #tableViewContainer .product-card > div:first-child {
            display: flex !important;
            align-items: center;
            gap: 1rem;
        }
        
        @keyframes slideInCard {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        #tableViewContainer .product-card:nth-child(1) { animation-delay: 0.05s; }
        #tableViewContainer .product-card:nth-child(2) { animation-delay: 0.1s; }
        #tableViewContainer .product-card:nth-child(3) { animation-delay: 0.15s; }
        #tableViewContainer .product-card:nth-child(4) { animation-delay: 0.2s; }
        #tableViewContainer .product-card:nth-child(5) { animation-delay: 0.25s; }
    </style>
</head>
<body class="dot-texture-background text-slate-300">
    <?php include '../components/sidebar_enhanced.php'; ?>
    <?php include '../components/toast.php'; ?>
    
    <div class="lg:pl-[280px]">
        <header class="h-16 bg-slate-900/50 backdrop-blur-md border-b border-slate-700/50 px-6 flex items-center justify-between lg:hidden">
            <h1 class="font-heading text-xl font-bold text-white">Products</h1>
            <button onclick="toggleSidebar()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </header>
        
        <main class="p-4 sm:p-6 md:p-8 lg:pl-12">
            <header class="mb-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <h1 class="font-heading text-3xl md:text-4xl font-bold text-white">Products</h1>
                            <span class="product-count px-3 py-1 bg-blue-500/20 text-blue-400 text-sm font-bold rounded-full border border-blue-500/30">
                                <?php echo $products->num_rows; ?>
                            </span>
                        </div>
                        <p class="text-slate-400 text-sm md:text-base">Manage your product inventory</p>
                    </div>
                    <button onclick="showAddModal()" class="w-full md:w-auto px-4 py-2 md:px-6 md:py-3 bg-blue-500 hover:bg-blue-600 text-white text-sm md:text-base font-semibold rounded-xl transition-all duration-200 shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Add Product</span>
                    </button>
                </div>
                
                <!-- Search and Filter Bar -->
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <input type="text" id="searchInput" placeholder="Search by name, description, or category..."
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
                                        <select id="sortSelect" onchange="sortProducts(this.value)" class="w-full px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-base md:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 mb-4">
                                            <option value="name-asc">Name (A-Z)</option>
                                            <option value="name-desc">Name (Z-A)</option>
                                            <option value="price-asc">Price (Low to High)</option>
                                            <option value="price-desc">Price (High to Low)</option>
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
                                        
                                        <!-- Category Filter -->
                                        <div class="mb-4">
                                            <label class="text-xs text-slate-400 mb-2 block font-medium">Category</label>
                                            <select id="categoryFilter" onchange="filterProducts()" class="w-full px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-base md:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                                <option value="all">All Categories</option>
                                                <?php 
                                                $categories->data_seek(0);
                                                while ($cat = $categories->fetch_assoc()): 
                                                ?>
                                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>

                                        <!-- Stock Status Filter -->
                                        <div class="mb-4">
                                            <label class="text-xs text-slate-400 mb-2 block font-medium">Stock Status</label>
                                            <select id="stockFilter" onchange="filterProducts()" class="w-full px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-base md:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                                <option value="all">All Stock Levels</option>
                                                <option value="in-stock">In Stock</option>
                                                <option value="low-stock">Low Stock</option>
                                                <option value="out-of-stock">Out of Stock</option>
                                            </select>
                                        </div>

                                        <!-- Price Range Filter -->
                                        <div class="mb-4">
                                            <label class="text-xs text-slate-400 mb-2 block font-medium">Price Range</label>
                                            <select id="priceFilter" onchange="filterProducts()" class="w-full px-4 py-3 md:px-3 md:py-2 bg-slate-800/70 border border-slate-700/50 rounded-lg text-white text-base md:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                                                <option value="all">All Prices</option>
                                                <option value="0-50">₱0 - ₱50</option>
                                                <option value="50-100">₱50 - ₱100</option>
                                                <option value="100-500">₱100 - ₱500</option>
                                                <option value="500+">₱500+</option>
                                            </select>
                                        </div>

                                        <!-- Has Description Filter -->
                                        <div class="mb-4 p-3 bg-slate-800/30 rounded-lg">
                                            <label class="flex items-center gap-3 cursor-pointer">
                                                <input type="checkbox" id="hasDescriptionFilter" onchange="filterProducts()" class="w-5 h-5 md:w-4 md:h-4 rounded bg-slate-800/70 border-slate-700/50 text-blue-500 focus:ring-2 focus:ring-blue-500/50">
                                                <span class="text-base md:text-sm text-slate-300">Has Description</span>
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
            
            <!-- Products Grid -->
            <div id="productsGrid" class="grid grid-cols-2 lg:grid-cols-3 gap-3 md:gap-6 list-view-hidden">
                <?php 
                $products->data_seek(0);
                $hasProducts = false;
                while ($product = $products->fetch_assoc()): 
                    $hasProducts = true;
                    $isLowStock = $product['quantity'] <= $product['min_quantity'];
                    $isOutOfStock = $product['quantity'] == 0;
                ?>
                    <div class="content-card p-4 md:p-6 rounded-xl product-card cursor-pointer hover:ring-2 hover:ring-blue-500/30 transition-all flex flex-col h-full" 
                         data-name="<?php echo strtolower($product['name']); ?>" 
                         data-date="<?php echo $product['created_at']; ?>" 
                         data-description="<?php echo htmlspecialchars($product['description'] ?: ''); ?>"
                         data-price="<?php echo $product['price']; ?>"
                         data-category="<?php echo $product['category_id'] ?? 0; ?>"
                         data-stock="<?php echo $product['quantity']; ?>"
                         data-min-stock="<?php echo $product['min_quantity']; ?>"
                         onclick="showDetails(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                        
                        <!-- Product Image -->
                        <div class="relative mb-4 flex-shrink-0">
                            <?php if (!empty($product['main_image']) && file_exists('../../uploads/products/' . $product['main_image'])): ?>
                                <div class="rounded-lg overflow-hidden bg-slate-900/50 border border-slate-800/60">
                                    <img src="../../uploads/products/<?php echo htmlspecialchars($product['main_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="w-full h-40 object-cover">
                                </div>
                            <?php else: ?>
                                <div class="rounded-lg overflow-hidden bg-slate-900/50 border border-slate-800/60 flex items-center justify-center h-40">
                                    <svg class="w-12 h-12 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Product Info -->
                        <!-- Name & Brand -->
                        <div class="flex-1">
                            <h3 class="text-sm md:text-base font-bold text-white mb-1 line-clamp-2">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </h3>
                            <?php if (!empty($product['brand'])): ?>
                                <p class="text-xs text-slate-500 mb-3 truncate">
                                    <?php echo htmlspecialchars($product['brand']); ?>
                                </p>
                            <?php endif; ?>
                            
                            <!-- Stats Row -->
                            <div class="flex flex-wrap gap-2 <?php echo !empty($product['brand']) ? 'mb-4' : 'mb-4 mt-3'; ?>">
                                <span class="inline-flex items-center px-2 py-1 bg-green-500/10 text-green-400 text-xs font-semibold rounded border border-green-500/20">
                                    ₱<?php echo number_format($product['price'], 2); ?>
                                </span>
                                
                                <?php 
                                $isLowStock = $product['quantity'] <= $product['min_quantity'];
                                $isOutOfStock = $product['quantity'] == 0;
                                $stockClass = $isOutOfStock ? 'bg-red-500/10 text-red-400 border-red-500/20' : ($isLowStock ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' : 'bg-blue-500/10 text-blue-400 border-blue-500/20');
                                ?>
                                <span class="inline-flex items-center px-2 py-1 <?php echo $stockClass; ?> text-xs font-semibold rounded border">
                                    <?php echo $product['quantity']; ?> Stock
                                </span>
                                
                                <?php 
                                $status = !empty($product['status']) ? $product['status'] : 'active';
                                $statusClass = $status === 'active' ? 'bg-green-500/10 text-green-400 border-green-500/20' : ($status === 'inactive' ? 'bg-slate-500/10 text-slate-400 border-slate-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20');
                                $statusText = ucfirst($status);
                                ?>
                                <span class="inline-flex items-center px-2 py-1 <?php echo $statusClass; ?> text-xs font-semibold rounded border uppercase">
                                    <?php echo $statusText; ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="flex gap-2 border-t border-slate-700/50 pt-3 mt-auto">
                            <button type="button" onclick='(function(e){e.stopPropagation(); e.preventDefault(); editProduct(<?php echo htmlspecialchars(json_encode($product), ENT_QUOTES); ?>);})(event)' 
                                class="flex-1 px-3 py-2 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all hover:scale-105 flex items-center justify-center gap-1.5 text-xs md:text-sm font-medium"
                                title="Edit product">
                                <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                                <span class="hidden sm:inline">Edit</span>
                            </button>
                            <button type="button" onclick="(function(e){e.stopPropagation(); e.preventDefault(); deleteProduct(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>');}) (event)" 
                                class="flex-1 px-3 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all hover:scale-105 flex items-center justify-center gap-1.5 text-xs md:text-sm font-medium"
                                title="Delete product">
                                <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                                <span class="hidden sm:inline">Delete</span>
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <?php if (!$hasProducts): ?>
                    <div class="col-span-full">
                        <div class="empty-state content-card p-12 md:p-16 rounded-2xl text-center relative overflow-hidden">
                            <!-- Animated gradient background -->
                            <div class="absolute inset-0 bg-gradient-to-br from-blue-500/5 via-purple-500/5 to-pink-500/5 opacity-50"></div>
                            
                            <!-- Content -->
                            <div class="relative z-10 max-w-5xl mx-auto">
                                <!-- Icon -->
                                <div class="w-24 h-24 mx-auto mb-6 bg-slate-800/40 rounded-full flex items-center justify-center border border-slate-700/30">
                                    <svg class="w-12 h-12 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                </div>
                                
                                <h3 class="text-2xl md:text-3xl font-bold text-white mb-3 font-heading">No Products Yet</h3>
                                <p class="text-slate-400 text-base md:text-lg mb-8 max-w-md mx-auto">Start building your inventory by adding your first product</p>
                                
                                <!-- Action button -->
                                <button onclick="showAddModal()" class="group px-6 py-3 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-semibold rounded-xl transition-all shadow-lg shadow-blue-500/30 hover:shadow-blue-500/50 hover:scale-105 inline-flex items-center gap-2">
                                    <svg class="w-4 h-4 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    <span>Create First Product</span>
                                </button>
                                
                                <!-- Quick tips -->
                                <div class="mt-10 pt-8 border-t border-slate-700/50">
                                    <p class="text-sm text-slate-500 mb-4 font-semibold">Quick Tips:</p>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-left max-w-3xl mx-auto">
                                        <div class="flex items-start gap-3 p-4 bg-slate-800/30 rounded-lg border border-slate-700/30">
                                            <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-semibold text-white mb-1">Add Images</h4>
                                                <p class="text-xs text-slate-400">Upload high-quality product photos</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3 p-4 bg-slate-800/30 rounded-lg border border-slate-700/30">
                                            <div class="w-8 h-8 bg-blue-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-semibold text-white mb-1">Set Pricing</h4>
                                                <p class="text-xs text-slate-400">Define cost and selling prices</p>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3 p-4 bg-slate-800/30 rounded-lg border border-slate-700/30">
                                            <div class="w-8 h-8 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-semibold text-white mb-1">Track Stock</h4>
                                                <p class="text-xs text-slate-400">Set initial inventory levels</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- List View for List Mode -->
            <div id="tableViewContainer" class="hidden w-full space-y-3">
                <?php 
                $products->data_seek(0);
                while ($product = $products->fetch_assoc()): 
                    $isLowStock = $product['quantity'] <= $product['min_quantity'];
                    $isOutOfStock = $product['quantity'] == 0;
                ?>
                    <div class="content-card p-4 md:p-5 rounded-xl product-card cursor-pointer hover:bg-slate-800/50 transition-all group" 
                         data-name="<?php echo strtolower($product['name']); ?>" 
                         data-date="<?php echo $product['created_at']; ?>" 
                         data-description="<?php echo htmlspecialchars($product['description'] ?: ''); ?>"
                         data-price="<?php echo $product['price']; ?>"
                         data-category="<?php echo $product['category_id'] ?? 0; ?>"
                         data-stock="<?php echo $product['quantity']; ?>"
                         data-min-stock="<?php echo $product['min_quantity']; ?>"
                         onclick="showDetails(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                        
                        <div class="flex items-center gap-4">
                            <!-- Product Image - Compact -->
                            <div class="relative flex-shrink-0">
                                <?php if (!empty($product['main_image']) && file_exists('../../uploads/products/' . $product['main_image'])): ?>
                                    <div class="w-16 h-16 rounded-lg overflow-hidden bg-slate-900/50 border border-slate-800/60">
                                        <img src="../../uploads/products/<?php echo htmlspecialchars($product['main_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="w-full h-full object-cover">
                                    </div>
                                <?php else: ?>
                                    <div class="w-16 h-16 rounded-lg overflow-hidden bg-slate-900/50 border border-slate-800/60 flex items-center justify-center">
                                        <svg class="w-6 h-6 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Product Info -->
                            <div class="flex-1 min-w-0 grid grid-cols-2 md:grid-cols-12 gap-y-2 gap-x-4 items-center">
                                <!-- Name & Brand (Full width on mobile) -->
                                <div class="col-span-2 md:col-span-4">
                                    <h3 class="text-sm font-bold text-white truncate group-hover:text-blue-400 transition-colors">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </h3>
                                    <div class="flex items-center gap-2 text-xs text-slate-500">
                                        <?php if (!empty($product['brand'])): ?>
                                            <span class="truncate"><?php echo htmlspecialchars($product['brand']); ?></span>
                                            <span class="w-1 h-1 rounded-full bg-slate-700"></span>
                                        <?php endif; ?>
                                        <span class="truncate"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span>
                                    </div>
                                </div>

                                <!-- Price -->
                                <div class="col-span-1 md:col-span-2">
                                    <span class="inline-flex items-center px-2 py-1 bg-green-500/10 text-green-400 text-xs font-semibold rounded border border-green-500/20">
                                        ₱<?php echo number_format($product['price'], 2); ?>
                                    </span>
                                </div>
                                
                                <!-- Stock -->
                                <div class="col-span-1 md:col-span-2">
                                    <?php 
                                    $stockClass = $isOutOfStock ? 'bg-red-500/10 text-red-400 border-red-500/20' : ($isLowStock ? 'bg-amber-500/10 text-amber-400 border-amber-500/20' : 'bg-blue-500/10 text-blue-400 border-blue-500/20');
                                    ?>
                                    <span class="inline-flex items-center px-2 py-1 <?php echo $stockClass; ?> text-xs font-semibold rounded border">
                                        <?php echo $product['quantity']; ?> Stock
                                    </span>
                                </div>

                                <!-- Status -->
                                <div class="col-span-1 md:col-span-2">
                                    <?php 
                                    $status = !empty($product['status']) ? $product['status'] : 'active';
                                    $statusBg = $status === 'active' ? 'bg-green-500/10 text-green-400 border-green-500/20' : ($status === 'inactive' ? 'bg-slate-500/10 text-slate-400 border-slate-500/20' : 'bg-red-500/10 text-red-400 border-red-500/20');
                                    ?>
                                    <span class="inline-flex items-center px-2 py-1 <?php echo $statusBg; ?> text-xs font-semibold rounded border uppercase">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </div>
                                
                                <!-- Actions -->
                                <div class="col-span-1 md:col-span-2 flex justify-end gap-2" onclick="event.stopPropagation();">
                                    <button type="button" onclick='(function(e){e.stopPropagation(); e.preventDefault(); editProduct(<?php echo htmlspecialchars(json_encode($product), ENT_QUOTES); ?>);})(event)' 
                                        class="p-1.5 md:p-2 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all hover:scale-110"
                                        title="Edit product">
                                        <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    <button type="button" onclick="(function(e){e.stopPropagation(); e.preventDefault(); deleteProduct(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>');}) (event)" 
                                        class="p-1.5 md:p-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all hover:scale-110"
                                        title="Delete product">
                                        <svg class="w-3.5 h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <!-- No Results Message for List View -->
                <div id="noResultsList" class="hidden w-full">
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
            </div>
                <!-- No Results Message for Grid View -->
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
            </div>
            
            <!-- Pagination -->
            <div class="mt-8 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="text-sm text-slate-400">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $items_per_page, $total_products); ?> of <?php echo $total_products; ?> products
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
    
    <!-- Add/Edit Product Modal -->
    <div id="modal" class="modal-backdrop hidden fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-800/60 rounded-2xl w-full max-w-2xl shadow-2xl backdrop-blur-xl max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center p-4 md:p-5 border-b border-slate-800/60 sticky top-0 z-10 bg-slate-950/95">
                <h2 id="modalTitle" class="font-heading text-lg md:text-xl font-bold text-white">Add Product</h2>
                <button onclick="closeModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <form id="productForm" method="POST" action="" enctype="multipart/form-data" class="p-4 md:p-5 space-y-3">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="productId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-300 mb-1.5">Product Name *</label>
                        <input type="text" id="name" name="name" required maxlength="200"
                            class="w-full px-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                            placeholder="e.g., iPhone 15 Pro">
                    </div>
                    
                    <div>
                        <label for="brand" class="block text-sm font-semibold text-slate-300 mb-1.5">Brand</label>
                        <input type="text" id="brand" name="brand" maxlength="100"
                            class="w-full px-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                            placeholder="e.g., Apple">
                    </div>
                </div>
                
                <div>
                    <label for="main_image" class="block text-sm font-semibold text-slate-300 mb-1.5">Main Image</label>
                    <input type="file" id="main_image" name="main_image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                        class="w-full px-3 py-2 bg-slate-900/80 border border-slate-800/60 rounded-lg text-slate-300 text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-blue-500 file:text-white hover:file:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all"
                        onchange="displayFileName(this, 'main_image_name')">
                    <div id="main_image_name" class="mt-1.5 hidden">
                        <div class="flex items-center gap-2 p-1.5 bg-blue-500/10 border border-blue-500/30 rounded">
                            <svg class="w-3 h-3 text-blue-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <span class="text-xs text-blue-400 font-medium truncate" id="main_image_filename"></span>
                        </div>
                    </div>
                </div>
                
                <div class="border border-slate-800/60 rounded-lg p-3 bg-slate-900/40">
                    <label class="block text-sm font-semibold text-slate-300 mb-2">Additional Images</label>
                    
                    <!-- Current Images (for editing) -->
                    <div id="currentImagesContainer" class="grid grid-cols-3 gap-2 mb-3 hidden">
                        <div id="noCurrentImages" class="col-span-full text-center text-slate-500 py-4 text-xs">
                            No images yet
                        </div>
                    </div>
                    
                    <!-- Deletion Notice -->
                    <div id="deletionNotice" class="mb-3 p-3 bg-red-500/10 border border-red-500/30 rounded-lg hidden">
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-red-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-red-400"><span id="deletionCount">0</span> image(s) marked for deletion</p>
                                <p class="text-xs text-red-400/70 mt-1">Will be removed when you click Update Product</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Multi-file upload area -->
                    <div id="imageUploadArea" class="border-2 border-dashed border-slate-700/50 hover:border-blue-500/50 rounded-lg p-4 text-center cursor-pointer transition-all bg-slate-950/30 hover:bg-slate-950/50">
                        <input type="file" id="additionalImages" name="additional_images[]" multiple accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" style="display: none;">
                        <div id="uploadPrompt">
                            <svg class="w-8 h-8 text-slate-500 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            <p class="text-slate-400 font-medium text-xs">Click or drag files</p>
                            <p class="text-xs text-slate-500 mt-0.5">JPG, PNG, GIF, WEBP up to 10MB</p>
                        </div>
                    </div>
                    
                    <!-- Image preview grid -->
                    <div id="imagePreviewContainer" class="grid grid-cols-3 gap-2 mt-2 hidden">
                        <div id="noImagesMessage" class="col-span-full text-center text-slate-500 py-4 text-xs">
                            No images selected
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label for="category_id" class="block text-sm font-semibold text-slate-300 mb-1.5">Category</label>
                        <select id="category_id" name="category_id"
                            class="w-full px-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                            <option value="0">No Category</option>
                            <?php 
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="sku" class="block text-sm font-semibold text-slate-300">SKU (Auto-Generated)</label>
                            <button type="button" onclick="generateSKU()" class="px-2 py-1 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded text-xs font-medium transition-all">
                                Regenerate
                            </button>
                        </div>
                        <input type="text" id="sku" name="sku" maxlength="100" readonly
                            class="w-full px-3 py-2.5 bg-slate-900/50 border border-slate-800/60 rounded-lg text-sm text-slate-400 cursor-not-allowed placeholder-slate-500 focus:outline-none transition-all"
                            placeholder="Auto-generated SKU">
                    </div>
                </div>
                
                <div>
                    <label for="description" class="block text-sm font-semibold text-slate-300 mb-1.5">Description</label>
                    <textarea id="description" name="description" rows="5" maxlength="500"
                        class="w-full px-3 py-3 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all resize-none"
                        placeholder="Brief product description"></textarea>
                </div>
                
                <!-- Product Specifications -->
                <div class="border border-slate-800/60 rounded-lg p-3 bg-slate-900/40">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-semibold text-slate-300">Specifications</label>
                        <button type="button" onclick="addSpecification()" class="px-2.5 py-1 bg-green-500/20 hover:bg-green-500/30 text-green-400 rounded transition-all text-xs font-medium flex items-center gap-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Add
                        </button>
                    </div>
                    
                    <div id="specificationsContainer" class="space-y-1.5">
                        <!-- Specifications will be added here dynamically -->
                    </div>
                    
                    <div id="noSpecsMessage" class="text-center py-3 text-slate-500 text-xs">
                        <svg class="w-6 h-6 mx-auto mb-1 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        No specs added
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label for="cost_price" class="block text-sm font-semibold text-slate-300 mb-1.5">Cost Price</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-semibold text-sm">₱</span>
                            <input type="number" id="cost_price" name="cost_price" step="0.01" min="0"
                                class="w-full pl-7 pr-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all"
                                placeholder="0.00">
                        </div>
                    </div>
                    
                    <div>
                        <label for="selling_price" class="block text-sm font-semibold text-slate-300 mb-1.5">Selling Price *</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-semibold text-sm">₱</span>
                            <input type="number" id="selling_price" name="selling_price" step="0.01" min="0" required
                                class="w-full pl-7 pr-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all"
                                placeholder="0.00" oninput="syncDisplayPrice()">
                        </div>
                    </div>
                </div>
                
                <div id="profitMargin" class="p-2.5 bg-slate-900/50 border border-slate-800/60 rounded-lg hidden">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-400">Margin:</span>
                        <span id="profitAmount" class="text-green-400 font-semibold">₱0.00</span>
                        <span id="profitPercent" class="text-blue-400 font-semibold">0%</span>
                    </div>
                </div>
                
                <div>
                    <label for="price" class="block text-sm font-semibold text-slate-300 mb-1.5">Display Price *</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-semibold text-sm">₱</span>
                        <input type="number" id="price" name="price" step="0.01" min="0" required readonly
                            class="w-full pl-7 pr-3 py-2.5 bg-slate-900/50 border border-slate-800/60 rounded-lg text-sm text-slate-400 cursor-not-allowed transition-all"
                            placeholder="0.00">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label for="tax_percentage" class="block text-sm font-semibold text-slate-300 mb-1.5">Tax (%)</label>
                        <input type="number" id="tax_percentage" name="tax_percentage" step="0.01" min="0" max="100" value="0"
                            class="w-full px-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all"
                            placeholder="0.00" oninput="calculateTax()">
                    </div>
                    
                    <div>
                        <label for="tax_amount" class="block text-sm font-semibold text-slate-300 mb-1.5">Tax Amount</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-semibold text-sm">₱</span>
                            <input type="number" id="tax_amount" name="tax_amount" step="0.01" min="0" readonly
                                class="w-full pl-7 pr-3 py-2.5 bg-slate-900/50 border border-slate-800/60 rounded-lg text-sm text-slate-400 cursor-not-allowed transition-all"
                                placeholder="0.00">
                        </div>
                    </div>
                </div>
                
                <div id="taxSummary" class="p-2.5 bg-slate-900/50 border border-slate-800/60 rounded-lg hidden">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="text-slate-400">Base Price:</span>
                        <span id="taxBasePrice" class="text-white font-semibold">₱0.00</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-400">Total with Tax:</span>
                        <span id="taxTotalPrice" class="text-green-400 font-semibold">₱0.00</span>
                    </div>
                </div>
                
                <!-- Currency Converter -->
                <div class="border border-slate-800/60 rounded-lg p-3 bg-slate-900/40">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-semibold text-slate-300">Currency</label>
                        <button type="button" onclick="convertCurrency()" class="px-2.5 py-1 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded transition-all text-xs font-medium">
                            Convert
                        </button>
                    </div>
                    
                    <!-- Price Type Toggle -->
                    <div class="mb-2 flex items-center gap-1 bg-slate-950/50 p-1.5 rounded border border-slate-800/50">
                        <button type="button" id="convertCostBtn" onclick="toggleConvertPrice('cost')" 
                            class="flex-1 px-2 py-1 text-xs font-medium rounded transition-all bg-slate-800/50 text-slate-400 hover:bg-slate-700/50">
                            Cost
                        </button>
                        <button type="button" id="convertSellingBtn" onclick="toggleConvertPrice('selling')" 
                            class="flex-1 px-2 py-1 text-xs font-medium rounded transition-all bg-blue-500 text-white">
                            Selling
                        </button>
                    </div>
                    
                    <div id="currencyResults" class="grid grid-cols-2 gap-2">
                        <!-- Currency conversion results will appear here -->
                    </div>
                </div>
                
                <div id="stockFields">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label for="initial_stock" class="block text-sm font-semibold text-slate-300 mb-1.5">Initial Stock</label>
                            <input type="number" id="initial_stock" name="initial_stock" min="0" value="0"
                                class="w-full px-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        </div>
                        
                        <div>
                            <label for="min_quantity" class="block text-sm font-semibold text-slate-300 mb-1.5">Min Stock Level</label>
                            <input type="number" id="min_quantity" name="min_quantity" min="0" value="10"
                                class="w-full px-3 py-2.5 bg-slate-900/80 border border-slate-800/60 rounded-lg text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        </div>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label for="status" class="block text-sm font-semibold text-slate-300 mb-2">Status *</label>
                    <select id="status" name="status" required
                        class="w-full px-4 py-3 bg-slate-900/80 border border-slate-800/60 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50 transition-all">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="discontinued">Discontinued</option>
                    </select>
                </div>
                
                <div class="flex flex-col-reverse md:flex-row gap-2">
                    <button type="button" onclick="closeModal()" 
                        class="flex-1 px-4 py-2 md:py-2.5 text-sm bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" id="saveButton"
                        class="flex-1 px-4 py-2 md:py-2.5 text-sm bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded-lg transition-all shadow-lg shadow-blue-500/30" onclick="processImageDeletions()">
                        <span id="saveButtonText">Save Product</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-red-500/20 rounded-2xl w-full max-w-md shadow-2xl backdrop-blur-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center p-5 md:p-6 border-b border-slate-800/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-red-500/20 rounded-full flex items-center justify-center">
                        <svg class="w-5 h-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h2 class="font-heading text-xl md:text-2xl font-bold text-white">Delete Product</h2>
                </div>
                <button onclick="closeDeleteModal()" class="text-slate-500 hover:text-white text-3xl leading-none transition-colors" aria-label="Close modal">×</button>
            </div>
            <form method="POST" action="" class="p-5 md:p-6">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteId">
                
                <p class="text-slate-300 mb-2">Are you sure you want to delete this product?</p>
                <div class="p-4 bg-slate-900/70 rounded-xl border border-slate-800/60 mb-6">
                    <p class="text-white font-semibold" id="deleteName"></p>
                </div>
                <p class="text-sm text-red-400 mb-6">This action cannot be undone.</p>
                
                <div class="flex flex-col-reverse md:flex-row gap-3">
                    <button type="button" onclick="closeDeleteModal()" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition-all border border-slate-800">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="flex-1 px-4 py-2.5 md:py-3 text-sm md:text-base bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all shadow-lg shadow-red-500/30">
                        Delete Product
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Product Details Modal -->
    <div id="detailsModal" class="modal-backdrop hidden fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4">
        <div class="modal-content bg-slate-950/98 border border-slate-700/50 rounded-2xl w-full max-w-5xl shadow-2xl backdrop-blur-xl max-h-[95vh] overflow-y-auto">
            <!-- Header -->
            <div class="sticky top-0 flex justify-between items-center px-6 py-4 border-b border-slate-800/60 bg-slate-950/95 backdrop-blur-sm">
                <div class="flex items-center gap-3">
                    <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h2 class="font-heading text-2xl font-bold text-white">Product Details</h2>
                </div>
                <button onclick="closeDetailsModal()" class="text-slate-500 hover:text-white hover:bg-slate-800 w-10 h-10 rounded-lg flex items-center justify-center transition-all" aria-label="Close modal">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-6">
                <!-- HERO SECTION: Image + Product Info + Status -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-6">
                    <!-- Product Image (1 col) -->
                    <div class="flex flex-col items-center">
                        <div id="detailMainImage" class="bg-slate-900/50 border border-slate-800/60 rounded-xl overflow-hidden mb-4 aspect-square w-full flex items-center justify-center">
                            <svg class="w-16 h-16 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <p id="detailBrand" class="text-slate-400 text-xs font-medium text-center">-</p>
                    </div>

                    <!-- Product Info Header (3 cols) -->
                    <div class="md:col-span-3">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <h3 id="detailName" class="text-3xl font-bold text-white mb-1 leading-tight"></h3>
                                <p id="detailCategory" class="text-sm text-slate-400 font-medium"></p>
                            </div>
                        </div>
                        <p id="detailDescription" class="text-slate-400 text-sm leading-relaxed mb-4"></p>
                        
                        <!-- Quick Stats -->
                        <div class="grid grid-cols-3 gap-3">
                            <div class="bg-green-500/10 p-3 rounded-lg border border-green-500/30">
                                <div class="text-xs text-green-400/70 font-medium uppercase tracking-wide mb-0.5">Price</div>
                                <p id="detailPrice" class="text-xl font-bold text-green-400"></p>
                            </div>
                            <div class="bg-blue-500/10 p-3 rounded-lg border border-blue-500/30">
                                <div class="text-xs text-blue-400/70 font-medium uppercase tracking-wide mb-0.5">Stock</div>
                                <p id="detailStock" class="text-xl font-bold text-blue-400"></p>
                            </div>
                            <div class="bg-amber-500/10 p-3 rounded-lg border border-amber-500/30">
                                <div class="text-xs text-amber-400/70 font-medium uppercase tracking-wide mb-0.5">Min</div>
                                <p id="detailMinStock" class="text-xl font-bold text-amber-400"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Status Badge (1 col - Floating) -->
                    <div class="flex items-start justify-end">
                        <div id="detailStatusBadge" class="px-3 py-1.5 rounded-full border text-xs font-semibold whitespace-nowrap"></div>
                    </div>
                </div>

                <!-- DIVIDER -->
                <div class="h-px bg-gradient-to-r from-slate-800/0 via-slate-800/50 to-slate-800/0"></div>

                <!-- SECTION: Key Attributes -->
                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Product Info</h4>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="bg-slate-900/30 p-3 rounded-lg border border-slate-800/50">
                            <div class="text-xs text-slate-400 mb-1.5 flex items-center gap-1.5">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                </svg>
                                Category
                            </div>
                            <p id="detailCategory" class="text-white font-semibold text-sm"></p>
                        </div>
                        <div class="bg-slate-900/30 p-3 rounded-lg border border-slate-800/50">
                            <div class="text-xs text-slate-400 mb-1.5 flex items-center gap-1.5">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                SKU
                            </div>
                            <p id="detailSKU" class="text-white font-semibold text-sm text-ellipsis overflow-hidden">-</p>
                        </div>
                        <div class="bg-slate-900/30 p-3 rounded-lg border border-slate-800/50">
                            <div class="text-xs text-slate-400 mb-1.5 flex items-center gap-1.5">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                Created
                            </div>
                            <p id="detailCreated" class="text-white font-semibold text-sm"></p>
                        </div>
                        <div class="bg-slate-900/30 p-3 rounded-lg border border-slate-800/50">
                            <div class="text-xs text-slate-400 mb-1.5 flex items-center gap-1.5">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                                Updated
                            </div>
                            <p id="detailUpdated" class="text-white font-semibold text-sm"></p>
                        </div>
                    </div>
                </div>

                <!-- DIVIDER -->
                <div class="h-px bg-gradient-to-r from-slate-800/0 via-slate-800/50 to-slate-800/0"></div>

                <!-- SECTION: Pricing & Profit -->
                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Pricing & Profit Analysis</h4>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                        <!-- Pricing -->
                        <div class="lg:col-span-2 bg-slate-900/40 p-4 rounded-xl border border-slate-800/40">
                            <div class="flex items-center gap-2 mb-4">
                                <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="text-sm font-semibold text-white">Pricing Breakdown</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex flex-col bg-slate-950/50 p-3 rounded-lg border border-slate-800/40">
                                    <span class="text-xs text-slate-400 mb-1.5">Cost Price</span>
                                    <span id="detailCostPrice" class="text-lg font-bold text-blue-400">-</span>
                                </div>
                                <div class="flex flex-col bg-slate-950/50 p-3 rounded-lg border border-slate-800/40">
                                    <span class="text-xs text-slate-400 mb-1.5">Selling Price</span>
                                    <span id="detailSellingPrice" class="text-lg font-bold text-purple-400">-</span>
                                </div>
                                <div class="flex flex-col bg-slate-950/50 p-3 rounded-lg border border-slate-800/40">
                                    <span class="text-xs text-slate-400 mb-1.5">Tax %</span>
                                    <span id="detailTaxPercent" class="text-lg font-bold text-orange-400">-</span>
                                </div>
                                <div class="flex flex-col bg-slate-950/50 p-3 rounded-lg border border-slate-800/40">
                                    <span class="text-xs text-slate-400 mb-1.5">Tax Amount</span>
                                    <span id="detailTaxAmount" class="text-lg font-bold text-orange-400">-</span>
                                </div>
                            </div>
                        </div>

                        <!-- Profit -->
                        <div id="detailProfitSection" class="hidden bg-slate-900/40 p-4 rounded-xl border border-slate-800/40">
                            <div class="flex items-center gap-2 mb-4">
                                <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                                <span class="text-sm font-semibold text-white">Profit</span>
                            </div>
                            <div class="space-y-3">
                                <div class="flex flex-col bg-slate-950/50 p-3 rounded-lg border border-slate-800/40">
                                    <span class="text-xs text-slate-400 mb-1.5">Profit Amount</span>
                                    <span id="detailProfitAmount" class="text-lg font-bold text-green-400"></span>
                                </div>
                                <div class="flex flex-col bg-slate-950/50 p-3 rounded-lg border border-slate-800/40">
                                    <span class="text-xs text-slate-400 mb-1.5">Profit Margin %</span>
                                    <span id="detailProfitPercent" class="text-lg font-bold text-blue-400"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DIVIDER -->
                <div class="h-px bg-gradient-to-r from-slate-800/0 via-slate-800/50 to-slate-800/0"></div>

                <!-- SECTION: Currency Converter -->
                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Currency Converter
                    </h4>
                    <div class="bg-slate-900/40 p-4 rounded-xl border border-slate-800/40">
                        <div class="mb-3 flex items-center gap-1 bg-slate-950/50 p-1 rounded border border-slate-800/50">
                            <button type="button" id="detailConvertCostBtn" onclick="toggleDetailConvertPrice('cost')" 
                                class="flex-1 px-2 py-0.5 text-xs font-medium rounded transition-all bg-slate-800/50 text-slate-400 hover:bg-slate-700/50">
                                Cost
                            </button>
                            <button type="button" id="detailConvertSellingBtn" onclick="toggleDetailConvertPrice('selling')" 
                                class="flex-1 px-2 py-0.5 text-xs font-medium rounded transition-all bg-blue-500 text-white">
                                Selling
                            </button>
                        </div>
                        <div id="detailCurrencyResults" class="grid grid-cols-3 gap-2"></div>
                    </div>
                </div>

                <!-- Optional Sections: Gallery & Specs -->
                <div id="detailImagesSection" class="hidden">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        Gallery
                    </h4>
                    <div class="bg-slate-900/40 p-4 rounded-xl border border-slate-800/40">
                        <div id="detailImages" class="grid grid-cols-4 gap-2 mb-3"></div>
                        <button type="button" id="viewGalleryBtn" onclick="openGallery(0)" class="w-full px-3 py-2 bg-blue-500/20 hover:bg-blue-500/30 text-blue-400 rounded-lg transition-all font-medium text-xs">
                            View Gallery
                        </button>
                    </div>
                </div>

                <div id="detailSpecsSection" class="hidden">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        Specifications
                    </h4>
                    <div class="bg-slate-900/40 p-4 rounded-xl border border-slate-800/40">
                        <div id="detailSpecsList" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-3 pt-4 border-t border-slate-800/60">
                    <button type="button" onclick="closeDetailsModal()" 
                        class="flex-1 px-4 py-3 text-sm bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg transition-all border border-slate-800 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Close
                    </button>
                    <button type="button" id="detailsEditBtn" onclick="editProductFromDetails()"
                        class="flex-1 px-4 py-3 text-sm bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-semibold rounded-lg transition-all shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Edit Product
                    </button>
                </div>
            </div>
        </div>
    </div>    <!-- Image Gallery Modal -->
    <div id="galleryModal" class="modal-backdrop hidden fixed inset-0 bg-black/90 backdrop-blur-sm z-[60] flex items-center justify-center p-4">
        <div class="relative w-full max-w-5xl">
            <!-- Close Button -->
            <button onclick="closeGallery()" class="absolute top-4 right-4 z-10 w-12 h-12 bg-slate-900/80 hover:bg-slate-800 text-white rounded-full transition-all flex items-center justify-center border border-slate-700/50" aria-label="Close gallery">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
            
            <!-- Image Container -->
            <div class="bg-slate-950/95 border border-slate-800/60 rounded-2xl overflow-hidden shadow-2xl">
                <div class="relative aspect-video bg-slate-900/50 flex items-center justify-center">
                    <img id="galleryImage" src="" alt="" class="max-w-full max-h-[70vh] object-contain">
                    
                    <!-- Navigation Arrows -->
                    <button id="galleryPrev" onclick="previousImage()" class="absolute left-4 w-12 h-12 bg-slate-900/80 hover:bg-slate-800 text-white rounded-full transition-all flex items-center justify-center border border-slate-700/50 hover:scale-110">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                    </button>
                    
                    <button id="galleryNext" onclick="nextImage()" class="absolute right-4 w-12 h-12 bg-slate-900/80 hover:bg-slate-800 text-white rounded-full transition-all flex items-center justify-center border border-slate-700/50 hover:scale-110">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>
                    
                    <!-- Image Counter -->
                    <div class="absolute bottom-4 left-1/2 -translate-x-1/2 px-4 py-2 bg-slate-900/80 text-white text-sm rounded-full border border-slate-700/50">
                        <span id="galleryCounter">1 / 1</span>
                    </div>
                </div>
                
                <!-- Thumbnail Strip -->
                <div class="p-4 bg-slate-900/50 border-t border-slate-800/60">
                    <div id="galleryThumbnails" class="flex gap-3 overflow-x-auto pb-2"></div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // State management
        let currentView = localStorage.getItem('productsView') || 'grid';
        let currentProduct = null;
        let galleryImages = [];
        let currentGalleryIndex = 0;
        let convertPriceType = 'selling'; // 'cost' or 'selling'
        
        // Display filename when file is selected
        function displayFileName(input, displayId) {
            const container = document.getElementById(displayId);
            const filenameSpan = document.getElementById(displayId.replace('_name', '_filename'));
            
            if (input.files && input.files[0]) {
                const fileName = input.files[0].name;
                const filePath = input.value;
                
                container.classList.remove('hidden');
                filenameSpan.textContent = fileName;
            } else {
                container.classList.add('hidden');
                filenameSpan.textContent = '';
            }
        }
        
        // Toggle between cost and selling price for conversion
        function toggleConvertPrice(type) {
            convertPriceType = type;
            
            const costBtn = document.getElementById('convertCostBtn');
            const sellingBtn = document.getElementById('convertSellingBtn');
            
            if (type === 'cost') {
                costBtn.classList.remove('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
                costBtn.classList.add('bg-blue-500', 'text-white');
                sellingBtn.classList.remove('bg-blue-500', 'text-white');
                sellingBtn.classList.add('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
            } else {
                sellingBtn.classList.remove('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
                sellingBtn.classList.add('bg-blue-500', 'text-white');
                costBtn.classList.remove('bg-blue-500', 'text-white');
                costBtn.classList.add('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
            }
            
            // Auto-convert when toggle is changed
            convertCurrency();
        }
        
        // Currency exchange rates (PHP as base)
        const exchangeRates = {
            'PHP': { rate: 1, symbol: '₱', name: 'Philippine Peso' },
            'USD': { rate: 0.018, symbol: '$', name: 'US Dollar' },
            'EUR': { rate: 0.016, symbol: '€', name: 'Euro' },
            'GBP': { rate: 0.014, symbol: '£', name: 'British Pound' },
            'JPY': { rate: 2.65, symbol: '¥', name: 'Japanese Yen' },
            'KRW': { rate: 23.5, symbol: '₩', name: 'Korean Won' },
            'CNY': { rate: 0.13, symbol: '¥', name: 'Chinese Yuan' },
            'SGD': { rate: 0.024, symbol: 'S$', name: 'Singapore Dollar' },
            'HKD': { rate: 0.14, symbol: 'HK$', name: 'Hong Kong Dollar' },
            'THB': { rate: 0.62, symbol: '฿', name: 'Thai Baht' }
        };
        
        // Format number with commas
        function formatWithCommas(number) {
            return number.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }
        
        // Sync display price with selling price (including tax)
        function syncDisplayPrice() {
            const sellingPrice = parseFloat(document.getElementById('selling_price').value) || 0;
            const taxPercentage = parseFloat(document.getElementById('tax_percentage').value) || 0;
            const taxAmount = (sellingPrice * taxPercentage / 100);
            const displayPriceWithTax = sellingPrice + taxAmount;
            document.getElementById('price').value = displayPriceWithTax.toFixed(2);
            calculateProfit();
            calculateTax();
            // Only auto-convert if we're in selling price mode
            if (convertPriceType === 'selling') {
                convertCurrency();
            }
        }
        
        // Calculate tax and update display price
        function calculateTax() {
            const sellingPrice = parseFloat(document.getElementById('selling_price').value) || 0;
            const taxPercentage = parseFloat(document.getElementById('tax_percentage').value) || 0;
            
            const taxAmount = (sellingPrice * taxPercentage / 100).toFixed(2);
            const totalWithTax = (sellingPrice + parseFloat(taxAmount)).toFixed(2);
            
            // Update tax amount display
            document.getElementById('tax_amount').value = taxAmount;
            
            // Update display price to include tax
            document.getElementById('price').value = totalWithTax;
            
            if (taxPercentage > 0) {
                document.getElementById('taxBasePrice').textContent = '₱' + formatWithCommas(sellingPrice.toFixed(2));
                document.getElementById('taxTotalPrice').textContent = '₱' + formatWithCommas(totalWithTax);
                document.getElementById('taxSummary').classList.remove('hidden');
            } else {
                document.getElementById('taxSummary').classList.add('hidden');
            }
        }
        
        // Calculate profit margin
        function calculateProfit() {
            const costPrice = parseFloat(document.getElementById('cost_price').value) || 0;
            const sellingPrice = parseFloat(document.getElementById('selling_price').value) || 0;
            
            if (costPrice > 0 && sellingPrice > 0) {
                const profit = sellingPrice - costPrice;
                const profitPercent = ((profit / costPrice) * 100).toFixed(2);
                
                document.getElementById('profitAmount').textContent = '₱' + formatWithCommas(profit);
                document.getElementById('profitPercent').textContent = profitPercent + '%';
                document.getElementById('profitMargin').classList.remove('hidden');
                
                // Set profit color based on value
                const profitAmountEl = document.getElementById('profitAmount');
                if (profit > 0) {
                    profitAmountEl.className = 'text-green-400 font-semibold';
                } else if (profit < 0) {
                    profitAmountEl.className = 'text-red-400 font-semibold';
                } else {
                    profitAmountEl.className = 'text-slate-400 font-semibold';
                }
            } else {
                document.getElementById('profitMargin').classList.add('hidden');
            }
        }
        
        // Convert currency
        function convertCurrency() {
            let price = 0;
            const resultsContainer = document.getElementById('currencyResults');
            
            // Get the price based on toggle selection
            if (convertPriceType === 'cost') {
                const costPrice = parseFloat(document.getElementById('cost_price').value) || 0;
                price = costPrice;
            } else {
                const sellingPrice = parseFloat(document.getElementById('selling_price').value) || 0;
                price = sellingPrice;
            }
            
            if (price <= 0) {
                resultsContainer.innerHTML = `<p class="col-span-full text-xs text-slate-500 text-center py-2">Enter a ${convertPriceType === 'cost' ? 'cost' : 'selling'} price to see conversions</p>`;
                return;
            }
            
            resultsContainer.innerHTML = '';
            
            // Convert to selected currencies
            const displayCurrencies = ['USD', 'EUR', 'KRW', 'JPY', 'SGD', 'THB'];
            
            displayCurrencies.forEach(currency => {
                const rate = exchangeRates[currency];
                const converted = price * rate.rate;
                const formattedConverted = formatWithCommas(converted);
                
                const currencyDiv = document.createElement('div');
                currencyDiv.className = 'bg-slate-950/80 p-3 rounded-lg border border-slate-800/60';
                currencyDiv.innerHTML = `
                    <div class="text-xs text-slate-400 mb-1">${rate.name}</div>
                    <div class="text-sm font-semibold text-white">${rate.symbol}${formattedConverted}</div>
                `;
                resultsContainer.appendChild(currencyDiv);
            });
        }
        
        // Initialize view on load
        document.addEventListener('DOMContentLoaded', function() {
            switchView(currentView);
            loadFiltersFromLocalStorage();
            updateActiveFilters();
            initializeImageUpload();
            
            // Fix card animations and ensure consistent sizing
            setTimeout(function() {
                const cards = document.querySelectorAll('.content-card');
                cards.forEach(card => {
                    card.classList.add('animation-complete');
                    // Force reflow to ensure proper sizing
                    card.style.transform = 'none';
                });
            }, 800);
            
            // Add live search with debouncing
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('input', searchProducts);
            }
            
            // Add event listener for cost price changes
            const costPriceInput = document.getElementById('cost_price');
            if (costPriceInput) {
                costPriceInput.addEventListener('input', function() {
                    calculateProfit();
                    if (convertPriceType === 'cost') {
                        convertCurrency();
                    }
                });
            }
        });
        
        // Mobile menu toggle
        function toggleMenu() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('active');
        }
        
        // Filter menu toggle
        function toggleFilter() {
            const filterMenu = document.getElementById('filterMenu');
            filterMenu.classList.toggle('hidden');
        }
        
        function toggleFilterMenu() {
            const filterMenu = document.getElementById('filterMenu');
            filterMenu.classList.toggle('hidden');
        }
        
        function closeFilterOnBackdrop(event) {
            if (event.target.id === 'filterMenu') {
                toggleFilter();
            }
        }
        
        // View switching
        function switchView(view) {
            const gridBtn = document.getElementById('gridViewBtn');
            const listBtn = document.getElementById('listViewBtn');
            const productsGrid = document.getElementById('productsGrid');
            const tableViewContainer = document.getElementById('tableViewContainer');
            
            if (view === 'grid') {
                // Update buttons
                gridBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.remove('hover:bg-slate-700/50', 'text-slate-400');
                listBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.add('hover:bg-slate-700/50', 'text-slate-400');
                
                // Show grid view, hide list view
                productsGrid.classList.remove('hidden');
                if (tableViewContainer) tableViewContainer.classList.add('hidden');
                
                localStorage.setItem('productsView', 'grid');
            } else {
                // Update buttons
                listBtn.classList.add('bg-blue-500/20', 'text-blue-400');
                listBtn.classList.remove('hover:bg-slate-700/50', 'text-slate-400');
                gridBtn.classList.remove('bg-blue-500/20', 'text-blue-400');
                gridBtn.classList.add('hover:bg-slate-700/50', 'text-slate-400');
                
                // Show list view, hide grid view
                productsGrid.classList.add('hidden');
                if (tableViewContainer) tableViewContainer.classList.remove('hidden');
                
                localStorage.setItem('productsView', 'list');
            }
        }
        
        // Modal functions
        function generateSKU() {
            // Generate SKU from timestamp + random number
            // Format: SKU-YYYYMMDD-XXXX (e.g., SKU-20241203-A7F2)
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const randomHex = Math.random().toString(16).substring(2, 6).toUpperCase().padEnd(4, '0');
            
            const sku = `SKU-${year}${month}${day}-${randomHex}`;
            document.getElementById('sku').value = sku;
            
            // Show a brief visual feedback
            const skuInput = document.getElementById('sku');
            skuInput.style.borderColor = '#3b82f6';
            setTimeout(() => {
                skuInput.style.borderColor = '';
            }, 1000);
        }
        
        function showAddModal() {
            const modal = document.getElementById('modal');
            document.getElementById('modalTitle').textContent = 'Add Product';
            document.getElementById('formAction').value = 'add';
            document.getElementById('productId').value = '';
            document.getElementById('productForm').reset();
            document.getElementById('stockFields').style.display = 'block';
            document.getElementById('saveButtonText').textContent = 'Save Product';
            
            // Auto-generate SKU for new products
            generateSKU();
            
            // Clear all file name displays
            ['main_image_name'].forEach(id => {
                const element = document.getElementById(id);
                if (element) element.classList.add('hidden');
            });
            
            // Clear additional images
            selectedFiles = [];
            displayImagePreviews();
            
            // Clear specifications
            clearSpecifications();
            
            // Reset currency converter toggle to selling price
            convertPriceType = 'selling';
            toggleConvertPrice('selling');
            
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function editProduct(product) {
            currentProduct = product;
            const modal = document.getElementById('modal');
            document.getElementById('modalTitle').textContent = 'Edit Product';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('productId').value = product.id;
            document.getElementById('name').value = product.name;
            document.getElementById('brand').value = product.brand || '';
            document.getElementById('category_id').value = product.category_id || 0;
            document.getElementById('description').value = product.description || '';
            document.getElementById('cost_price').value = product.cost_price || '';
            document.getElementById('selling_price').value = product.selling_price || '';
            document.getElementById('price').value = product.price;
            document.getElementById('tax_percentage').value = product.tax_percentage || 0;
            document.getElementById('sku').value = product.sku || '';
            document.getElementById('status').value = product.status || 'active';
            document.getElementById('stockFields').style.display = 'none';
            document.getElementById('saveButtonText').textContent = 'Update Product';
            
            // Clear all file name displays (user can re-upload if needed)
            ['main_image_name'].forEach(id => {
                const element = document.getElementById(id);
                if (element) element.classList.add('hidden');
            });
            
            // Clear additional images
            selectedFiles = [];
            displayImagePreviews();
            
            // Load specifications for this product
            loadSpecifications(product.id);
            
            // Show current images info if available
            if (product.main_image) {
                const mainImageName = document.getElementById('main_image_name');
                const mainImageFilename = document.getElementById('main_image_filename');
                if (mainImageName && mainImageFilename) {
                    mainImageFilename.textContent = product.main_image + ' (current)';
                    mainImageName.classList.remove('hidden');
                }
            }
            
            // Display current additional images with delete buttons
            displayCurrentImages(product);
            
            // Display current additional images with delete buttons
            displayCurrentImages(product);
            
            // Reset currency converter toggle to selling price
            convertPriceType = 'selling';
            toggleConvertPrice('selling');
            
            // Calculate profit and convert currency
            calculateProfit();
            calculateTax();
            convertCurrency();
            
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function closeModal() {
            const modal = document.getElementById('modal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
            currentProduct = null;
        }
        
        function deleteProduct(id, name) {
            const modal = document.getElementById('deleteModal');
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteName').textContent = name;
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
        
        function showDetails(product) {
            const modal = document.getElementById('detailsModal');
            
            // Main product info
            document.getElementById('detailName').textContent = product.name;
            document.getElementById('detailCategory').textContent = product.category_name || 'No Category';
            document.getElementById('detailPrice').textContent = '₱' + parseFloat(product.price).toFixed(2);
            document.getElementById('detailStock').textContent = product.quantity;
            document.getElementById('detailMinStock').textContent = product.min_quantity;
            document.getElementById('detailBrand').textContent = product.brand || '-';
            document.getElementById('detailSKU').textContent = product.sku || '-';
            
            // Description
            const descText = document.getElementById('detailDescription');
            if (product.description) {
                descText.textContent = product.description;
                descText.classList.remove('text-slate-500');
            } else {
                descText.textContent = 'No description provided';
                descText.classList.add('text-slate-500');
            }
            
            // Status Badge
            const status = product.status || 'active';
            const statusBadge = document.getElementById('detailStatusBadge');
            const statusColors = {
                'active': 'bg-green-500/10 text-green-400 border-green-500/30',
                'inactive': 'bg-slate-500/10 text-slate-400 border-slate-500/30',
                'discontinued': 'bg-red-500/10 text-red-400 border-red-500/30'
            };
            statusBadge.className = `px-3 py-2 rounded-xl text-center border text-sm font-semibold mb-4 ${statusColors[status] || statusColors['active']}`;
            statusBadge.textContent = ucfirst(status);
            
            // Main image
            const mainImageContainer = document.getElementById('detailMainImage');
            if (product.main_image && product.main_image.trim()) {
                mainImageContainer.innerHTML = `<img src="../../uploads/products/${product.main_image}" alt="${product.name}" class="w-full h-full object-cover">`;
            }
            
            // Pricing details
            document.getElementById('detailCostPrice').textContent = product.cost_price ? '₱' + parseFloat(product.cost_price).toFixed(2) : '-';
            document.getElementById('detailSellingPrice').textContent = product.selling_price ? '₱' + parseFloat(product.selling_price).toFixed(2) : '-';
            document.getElementById('detailTaxPercent').textContent = product.tax_percentage ? product.tax_percentage + '%' : '0%';
            document.getElementById('detailTaxAmount').textContent = product.tax_amount ? '₱' + parseFloat(product.tax_amount).toFixed(2) : '₱0.00';
            
            // Dates
            document.getElementById('detailCreated').textContent = new Date(product.created_at).toLocaleDateString();
            document.getElementById('detailUpdated').textContent = new Date(product.updated_at || product.created_at).toLocaleDateString();
            
            // Display product images
            const imagesSection = document.getElementById('detailImagesSection');
            const imagesContainer = document.getElementById('detailImages');
            imagesContainer.innerHTML = '';
            
            // Reset gallery images array
            galleryImages = [];
            let hasImages = false;
            const imageFields = ['main_image', 'image_1', 'image_2', 'image_3', 'image_4'];
            
            imageFields.forEach((field, index) => {
                if (product[field]) {
                    hasImages = true;
                    galleryImages.push(`../../uploads/products/${product[field]}`);
                    const imgIndex = galleryImages.length - 1;
                    
                    const imgDiv = document.createElement('div');
                    imgDiv.className = 'rounded-lg overflow-hidden bg-slate-950/80 border border-slate-800/60 hover:border-blue-500/50 transition-all cursor-pointer group';
                    imgDiv.innerHTML = `
                        <img src="../../uploads/products/${product[field]}" 
                             alt="${product.name}" 
                             class="w-full h-32 object-cover group-hover:scale-105 transition-transform"
                             onclick="openGallery(${imgIndex})">
                    `;
                    imagesContainer.appendChild(imgDiv);
                }
            });
            
            if (hasImages) {
                imagesSection.classList.remove('hidden');
                const galleryBtn = document.getElementById('viewGalleryBtn');
                if (galleryBtn) {
                    galleryBtn.textContent = `View Full Gallery (${galleryImages.length} images)`;
                }
            } else {
                imagesSection.classList.add('hidden');
            }
            
            // Display profit margin if cost and selling prices exist
            const profitSection = document.getElementById('detailProfitSection');
            if (product.cost_price && product.selling_price) {
                const costPrice = parseFloat(product.cost_price);
                const sellingPrice = parseFloat(product.selling_price);
                const profit = sellingPrice - costPrice;
                const profitPercent = costPrice > 0 ? ((profit / costPrice) * 100).toFixed(2) : 0;
                
                document.getElementById('detailProfitAmount').textContent = '₱' + formatWithCommas(profit);
                document.getElementById('detailProfitPercent').textContent = profitPercent + '%';
                
                // Set profit color
                const profitAmountEl = document.getElementById('detailProfitAmount');
                if (profit > 0) {
                    profitAmountEl.className = 'text-lg font-bold text-green-400';
                } else if (profit < 0) {
                    profitAmountEl.className = 'text-lg font-bold text-red-400';
                } else {
                    profitAmountEl.className = 'text-lg font-bold text-slate-400';
                }
                
                profitSection.classList.remove('hidden');
            } else {
                profitSection.classList.add('hidden');
            }
            
            // Initialize price toggle buttons
            const detailConvertPriceType = localStorage.getItem('detailConvertPriceType') || 'selling';
            const detailCostBtn = document.getElementById('detailConvertCostBtn');
            const detailSellingBtn = document.getElementById('detailConvertSellingBtn');
            
            if (detailConvertPriceType === 'cost') {
                detailCostBtn.classList.remove('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
                detailCostBtn.classList.add('bg-blue-500', 'text-white');
                detailSellingBtn.classList.remove('bg-blue-500', 'text-white');
                detailSellingBtn.classList.add('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
            } else {
                detailSellingBtn.classList.remove('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
                detailSellingBtn.classList.add('bg-blue-500', 'text-white');
                detailCostBtn.classList.remove('bg-blue-500', 'text-white');
                detailCostBtn.classList.add('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
            }
            
            // Convert currency for display
            convertDetailCurrency();
            
            // Load and display specifications
            fetch(`get_specifications.php?product_id=${product.id}`)
                .then(response => response.json())
                .then(specs => {
                    displaySpecifications(specs);
                })
                .catch(error => {
                    console.error('Error loading specifications:', error);
                    document.getElementById('detailSpecsSection').classList.add('hidden');
                });
            
            currentProduct = product;
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function ucfirst(str) {
            return str.charAt(0).toUpperCase() + str.slice(1);
        }
        
        function closeDetailsModal() {
            const modal = document.getElementById('detailsModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
            currentProduct = null;
        }
        
        // Convert currency for details modal
        function convertDetailCurrency() {
            if (!currentProduct) return;
            
            let price = 0;
            const resultsContainer = document.getElementById('detailCurrencyResults');
            
            // Get the price based on toggle selection (default to selling price)
            let detailConvertPriceType = localStorage.getItem('detailConvertPriceType') || 'selling';
            
            if (detailConvertPriceType === 'cost') {
                const costPrice = parseFloat(currentProduct.cost_price) || 0;
                price = costPrice;
            } else {
                const sellingPrice = parseFloat(currentProduct.selling_price) || 0;
                const displayPrice = parseFloat(currentProduct.price) || 0;
                // Use selling price if available, otherwise use display price
                price = sellingPrice > 0 ? sellingPrice : displayPrice;
            }
            
            if (price <= 0) {
                resultsContainer.innerHTML = '<p class="col-span-full text-xs text-slate-500 text-center py-2">No price available</p>';
                return;
            }
            
            resultsContainer.innerHTML = '';
            
            // Convert to selected currencies
            const displayCurrencies = ['USD', 'EUR', 'KRW', 'JPY', 'SGD', 'THB'];
            
            displayCurrencies.forEach(currency => {
                const rate = exchangeRates[currency];
                const converted = price * rate.rate;
                const formattedConverted = formatWithCommas(converted);
                
                const currencyDiv = document.createElement('div');
                currencyDiv.className = 'bg-slate-950/80 p-2 rounded border border-slate-800/60 text-center';
                currencyDiv.innerHTML = `
                    <div class="text-[10px] text-slate-400 mb-0.5 font-medium">${rate.name}</div>
                    <div class="text-sm font-semibold text-white">${rate.symbol}${formattedConverted}</div>
                `;
                resultsContainer.appendChild(currencyDiv);
            });
        }
        
        // Toggle between cost and selling price for details modal conversion
        function toggleDetailConvertPrice(type) {
            localStorage.setItem('detailConvertPriceType', type);
            
            const costBtn = document.getElementById('detailConvertCostBtn');
            const sellingBtn = document.getElementById('detailConvertSellingBtn');
            
            if (type === 'cost') {
                costBtn.classList.remove('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
                costBtn.classList.add('bg-blue-500', 'text-white');
                sellingBtn.classList.remove('bg-blue-500', 'text-white');
                sellingBtn.classList.add('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
            } else {
                sellingBtn.classList.remove('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
                sellingBtn.classList.add('bg-blue-500', 'text-white');
                costBtn.classList.remove('bg-blue-500', 'text-white');
                costBtn.classList.add('bg-slate-800/50', 'text-slate-400', 'hover:bg-slate-700/50');
            }
            
            // Auto-convert when toggle is changed
            convertDetailCurrency();
        }
        
        function openGallery(index) {
            if (galleryImages.length === 0) return;
            
            currentGalleryIndex = index;
            const modal = document.getElementById('galleryModal');
            
            // Display current image
            updateGalleryImage();
            
            // Create thumbnails
            const thumbnailsContainer = document.getElementById('galleryThumbnails');
            thumbnailsContainer.innerHTML = '';
            
            galleryImages.forEach((imgSrc, idx) => {
                const thumb = document.createElement('div');
                thumb.className = `flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden cursor-pointer border-2 transition-all ${
                    idx === currentGalleryIndex ? 'border-blue-500' : 'border-slate-700 hover:border-slate-600'
                }`;
                thumb.innerHTML = `<img src="${imgSrc}" class="w-full h-full object-cover" alt="Thumbnail ${idx + 1}">`;
                thumb.onclick = () => {
                    currentGalleryIndex = idx;
                    updateGalleryImage();
                };
                thumbnailsContainer.appendChild(thumb);
            });
            
            // Show/hide navigation buttons
            document.getElementById('galleryPrev').style.display = galleryImages.length > 1 ? 'flex' : 'none';
            document.getElementById('galleryNext').style.display = galleryImages.length > 1 ? 'flex' : 'none';
            
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.add('show'), 10);
        }
        
        function closeGallery() {
            const modal = document.getElementById('galleryModal');
            modal.classList.remove('show');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
        
        function updateGalleryImage() {
            const img = document.getElementById('galleryImage');
            const counter = document.getElementById('galleryCounter');
            
            img.src = galleryImages[currentGalleryIndex];
            counter.textContent = `${currentGalleryIndex + 1} / ${galleryImages.length}`;
            
            // Update thumbnail active states
            const thumbnails = document.querySelectorAll('#galleryThumbnails > div');
            thumbnails.forEach((thumb, idx) => {
                if (idx === currentGalleryIndex) {
                    thumb.className = 'flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden cursor-pointer border-2 border-blue-500 transition-all';
                } else {
                    thumb.className = 'flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden cursor-pointer border-2 border-slate-700 hover:border-slate-600 transition-all';
                }
            });
        }
        
        function previousImage() {
            currentGalleryIndex = (currentGalleryIndex - 1 + galleryImages.length) % galleryImages.length;
            updateGalleryImage();
        }
        
        function nextImage() {
            currentGalleryIndex = (currentGalleryIndex + 1) % galleryImages.length;
            updateGalleryImage();
        }
        
        // Keyboard navigation for gallery
        document.addEventListener('keydown', function(e) {
            const galleryModal = document.getElementById('galleryModal');
            if (!galleryModal.classList.contains('hidden')) {
                if (e.key === 'ArrowLeft') {
                    previousImage();
                } else if (e.key === 'ArrowRight') {
                    nextImage();
                } else if (e.key === 'Escape') {
                    closeGallery();
                }
            }
        });
        
        function editProductFromDetails() {
            const productToEdit = currentProduct;
            closeDetailsModal();
            setTimeout(() => {
                if (productToEdit) {
                    editProduct(productToEdit);
                }
            }, 350);
        }
        
        // Search and filter functionality with debouncing
        let searchDebounceTimer;
        const DEBOUNCE_DELAY = 300;
        
        function searchProducts() {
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
                filterProducts();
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
            filterProducts();
        }
        
        function highlightSearchTerm(text, searchTerm) {
            if (!searchTerm) return text;
            const regex = new RegExp(`(${searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
            return text.replace(regex, '<span class="search-highlight">$1</span>');
        }
        
        function removeSearchHighlights() {
            document.querySelectorAll('.search-highlight').forEach(el => {
                const parent = el.parentNode;
                parent.replaceChild(document.createTextNode(el.textContent), el);
                parent.normalize();
            });
        }
        
        function filterProducts() {
            const searchInput = document.getElementById('searchInput');
            const categoryFilter = document.getElementById('categoryFilter');
            const stockFilter = document.getElementById('stockFilter');
            const priceFilter = document.getElementById('priceFilter');
            const hasDescriptionFilter = document.getElementById('hasDescriptionFilter');
            const searchResultCount = document.getElementById('searchResultCount');
            
            const searchTerm = searchInput.value.toLowerCase().trim();
            const productItems = document.querySelectorAll('.product-card');
            let visibleCount = 0;
            
            // Remove previous highlights
            removeSearchHighlights();
            
            console.log('Filtering with category:', categoryFilter.value);
            
            productItems.forEach(item => {
                const name = item.getAttribute('data-name') || '';
                const description = item.getAttribute('data-description') || '';
                const category = item.getAttribute('data-category') || '';
                const price = parseFloat(item.getAttribute('data-price')) || 0;
                const stock = parseInt(item.getAttribute('data-stock')) || 0;
                const minStock = parseInt(item.getAttribute('data-min-stock')) || 0;
                
                console.log('Product:', name, 'Category:', category, 'Filter:', categoryFilter.value);
                
                let show = true;
                
                // Enhanced multi-field search filter
                if (searchTerm) {
                    const nameMatch = name.toLowerCase().includes(searchTerm);
                    const descMatch = description.toLowerCase().includes(searchTerm);
                    
                    if (!nameMatch && !descMatch) {
                        show = false;
                    }
                }
                
                // Category filter
                if (categoryFilter.value && categoryFilter.value !== 'all') {
                    if (category !== categoryFilter.value && parseInt(category) !== parseInt(categoryFilter.value)) {
                        show = false;
                        console.log('Hiding', name, 'because category', category, '!==', categoryFilter.value);
                    }
                }
                
                // Stock filter
                if (stockFilter.value && stockFilter.value !== 'all') {
                    if (stockFilter.value === 'in-stock' && stock <= 0) {
                        show = false;
                    } else if (stockFilter.value === 'low-stock' && (stock === 0 || stock > minStock)) {
                        show = false;
                    } else if (stockFilter.value === 'out-of-stock' && stock > 0) {
                        show = false;
                    }
                }
                
                // Price filter
                if (priceFilter.value && priceFilter.value !== 'all') {
                    if (priceFilter.value.includes('+')) {
                        const min = parseFloat(priceFilter.value.replace('+', ''));
                        if (price < min) show = false;
                    } else {
                        const [min, max] = priceFilter.value.split('-').map(v => parseFloat(v));
                        if (price < min || price > max) show = false;
                    }
                }
                
                // Description filter
                if (hasDescriptionFilter.checked && !description) {
                    show = false;
                }
                
                // Force hide with important flag
                if (show) {
                    item.style.setProperty('display', '', 'important');
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.style.setProperty('display', 'none', 'important');
                    item.classList.add('hidden');
                }
            });
            
            // Apply search highlighting for visible items
            if (searchTerm) {
                document.querySelectorAll('.product-card:not([style*="display: none"])').forEach(item => {
                    const nameElement = item.querySelector('h3');
                    
                    if (nameElement) {
                        const originalName = nameElement.textContent;
                        nameElement.innerHTML = highlightSearchTerm(originalName, searchTerm);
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
            const noResultsList = document.getElementById('noResultsList');
            
            if (visibleCount === 0 && productItems.length > 0) {
                if (noResults) noResults.classList.remove('hidden');
                if (noResultsList) noResultsList.classList.remove('hidden');
            } else {
                if (noResults) noResults.classList.add('hidden');
                if (noResultsList) noResultsList.classList.add('hidden');
            }
            
            updateActiveFilters();
            saveFiltersToLocalStorage();
        }
        
        function sortProducts(sortBy) {
            const gridProducts = Array.from(document.querySelectorAll('#productsGrid .product-card'));
            const listProducts = Array.from(document.querySelectorAll('#tableViewContainer .product-card'));
            
            const sortFn = {
                'name-asc': (a, b) => a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')),
                'name-desc': (a, b) => b.getAttribute('data-name').localeCompare(a.getAttribute('data-name')),
                'price-asc': (a, b) => parseFloat(a.getAttribute('data-price')) - parseFloat(b.getAttribute('data-price')),
                'price-desc': (a, b) => parseFloat(b.getAttribute('data-price')) - parseFloat(a.getAttribute('data-price')),
                'date-desc': (a, b) => new Date(b.getAttribute('data-date')) - new Date(a.getAttribute('data-date')),
                'date-asc': (a, b) => new Date(a.getAttribute('data-date')) - new Date(b.getAttribute('data-date'))
            }[sortBy];
            
            if (sortFn) {
                const gridContainer = document.getElementById('productsGrid');
                const listContainer = document.getElementById('tableViewContainer');
                
                gridProducts.sort(sortFn).forEach(product => gridContainer.appendChild(product));
                listProducts.sort(sortFn).forEach(product => listContainer.appendChild(product));
            }
        }
        
        function updateActiveFilters() {
            const container = document.getElementById('activeFilters');
            const badgesContainer = document.getElementById('filterBadges');
            const categoryFilter = document.getElementById('categoryFilter');
            const stockFilter = document.getElementById('stockFilter');
            const priceFilter = document.getElementById('priceFilter');
            const hasDescription = document.getElementById('hasDescriptionFilter');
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
            
            if (priceFilter.value && priceFilter.value !== 'all') {
                const priceName = priceFilter.options[priceFilter.selectedIndex].text;
                filtersHTML += `<span class="filter-badge">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    ${priceName}
                    <button onclick="clearFilter('price')">×</button>
                </span>`;
                activeFilterCount++;
            }
            
            if (hasDescription.checked) {
                filtersHTML += `<span class="filter-badge">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Has Description
                    <button onclick="clearFilter('description')">×</button>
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
            if (type === 'category') document.getElementById('categoryFilter').value = 'all';
            else if (type === 'stock') document.getElementById('stockFilter').value = 'all';
            else if (type === 'price') document.getElementById('priceFilter').value = 'all';
            else if (type === 'description') document.getElementById('hasDescriptionFilter').checked = false;
            
            filterProducts();
        }
        
        function clearAllFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('categoryFilter').value = 'all';
            document.getElementById('stockFilter').value = 'all';
            document.getElementById('priceFilter').value = 'all';
            document.getElementById('hasDescriptionFilter').checked = false;
            document.getElementById('sortSelect').value = 'name-asc';
            document.getElementById('clearSearchBtn').classList.add('hidden');
            document.getElementById('searchResultCount').classList.add('hidden');
            removeSearchHighlights();
            filterProducts();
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
            filterProducts();
            updateActiveFilters();
            const filterMenu = document.getElementById('filterMenu');
            if (filterMenu) {
                filterMenu.classList.add('hidden');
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
                if (searchInput.value) {
                    clearSearch();
                } else {
                    const addModal = document.getElementById('addProductModal');
                    const editModal = document.getElementById('editProductModal');
                    if (addModal && !addModal.classList.contains('hidden')) {
                        closeAddModal();
                    }
                    if (editModal && !editModal.classList.contains('hidden')) {
                        closeEditModal();
                    }
                }
            }
        });
        
        // Filter persistence with localStorage
        function saveFiltersToLocalStorage() {
            const filters = {
                category: document.getElementById('categoryFilter').value,
                stock: document.getElementById('stockFilter').value,
                price: document.getElementById('priceFilter').value,
                hasDescription: document.getElementById('hasDescriptionFilter').checked,
                sort: document.getElementById('sortSelect').value
            };
            localStorage.setItem('productFilters', JSON.stringify(filters));
        }
        
        function loadFiltersFromLocalStorage() {
            const savedFilters = localStorage.getItem('productFilters');
            if (savedFilters) {
                try {
                    const filters = JSON.parse(savedFilters);
                    document.getElementById('categoryFilter').value = filters.category || 'all';
                    document.getElementById('stockFilter').value = filters.stock || 'all';
                    document.getElementById('priceFilter').value = filters.price || 'all';
                    document.getElementById('hasDescriptionFilter').checked = filters.hasDescription || false;
                    document.getElementById('sortSelect').value = filters.sort || 'name-asc';
                    
                    // Apply the loaded filters
                    filterProducts();
                    sortProducts(filters.sort || 'name-asc');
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
                    closeDetailsModal();
                    const filterMenu = document.getElementById('filterMenu');
                    if (filterMenu && !filterMenu.classList.contains('hidden')) {
                        filterMenu.classList.add('hidden');
                    }
                }
            }
        });
        
        // Initialize search with event listener
        document.getElementById('searchInput').addEventListener('input', searchProducts);
        
        // Load saved filters on page load
        window.addEventListener('DOMContentLoaded', function() {
            loadFiltersFromLocalStorage();
        });
        
        // Specifications Management
        let specCount = 0;
        
        function addSpecification(key = '', value = '') {
            const container = document.getElementById('specificationsContainer');
            const noMessage = document.getElementById('noSpecsMessage');
            
            const specDiv = document.createElement('div');
            specDiv.className = 'spec-row flex gap-2 items-start';
            specDiv.innerHTML = `
                <div class="flex-1">
                    <input type="text" name="spec_keys[]" value="${key}" 
                        class="w-full px-3 py-2 bg-slate-950/80 border border-slate-800/60 rounded-lg text-white placeholder-slate-400 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                        placeholder="e.g., Screen Size, RAM">
                </div>
                <div class="flex-1">
                    <input type="text" name="spec_values[]" value="${value}" 
                        class="w-full px-3 py-2 bg-slate-950/80 border border-slate-800/60 rounded-lg text-white placeholder-slate-400 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500/50 transition-all"
                        placeholder="e.g., 6.1 inches, 8GB">
                </div>
                <button type="button" onclick="removeSpecification(this)" 
                    class="px-3 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded-lg transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            `;
            
            container.appendChild(specDiv);
            noMessage.classList.add('hidden');
            specCount++;
        }
        
        function removeSpecification(button) {
            const row = button.closest('.spec-row');
            row.remove();
            
            const container = document.getElementById('specificationsContainer');
            const noMessage = document.getElementById('noSpecsMessage');
            
            if (container.children.length === 0) {
                noMessage.classList.remove('hidden');
            }
        }
        
        function clearSpecifications() {
            const container = document.getElementById('specificationsContainer');
            container.innerHTML = '';
            document.getElementById('noSpecsMessage').classList.remove('hidden');
            specCount = 0;
        }
        
        // Dynamic Image Upload Handler
        let selectedFiles = [];
        
        function initializeImageUpload() {
            const uploadArea = document.getElementById('imageUploadArea');
            const fileInput = document.getElementById('additionalImages');
            const uploadPrompt = document.getElementById('uploadPrompt');
            const previewContainer = document.getElementById('imagePreviewContainer');
            
            if (!uploadArea || !fileInput) return;
            
            // Click to upload
            uploadArea.addEventListener('click', () => fileInput.click());
            
            // File input change
            fileInput.addEventListener('change', (e) => {
                handleFiles(e.target.files);
            });
            
            // Drag and drop
            uploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadArea.classList.add('border-blue-500', 'bg-blue-500/5');
            });
            
            uploadArea.addEventListener('dragleave', () => {
                uploadArea.classList.remove('border-blue-500', 'bg-blue-500/5');
            });
            
            uploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                uploadArea.classList.remove('border-blue-500', 'bg-blue-500/5');
                handleFiles(e.dataTransfer.files);
            });
        }
        
        function handleFiles(files) {
            selectedFiles = Array.from(files).filter(file => {
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                const maxSize = 10 * 1024 * 1024; // 10MB
                
                if (!validTypes.includes(file.type)) {
                    showToast('Invalid file type: ' + file.name, 'error');
                    return false;
                }
                
                if (file.size > maxSize) {
                    showToast('File too large: ' + file.name, 'error');
                    return false;
                }
                
                return true;
            });
            
            displayImagePreviews();
        }
        
        function displayImagePreviews() {
            const uploadArea = document.getElementById('imageUploadArea');
            const uploadPrompt = document.getElementById('uploadPrompt');
            const previewContainer = document.getElementById('imagePreviewContainer');
            const noImagesMessage = document.getElementById('noImagesMessage');
            
            if (selectedFiles.length === 0) {
                uploadPrompt.classList.remove('hidden');
                previewContainer.classList.add('hidden');
                return;
            }
            
            uploadPrompt.classList.add('hidden');
            previewContainer.classList.remove('hidden');
            
            // Clear previous previews
            previewContainer.innerHTML = '';
            
            selectedFiles.forEach((file, index) => {
                const reader = new FileReader();
                
                reader.onload = (e) => {
                    const preview = document.createElement('div');
                    preview.className = 'relative group rounded-lg overflow-hidden border border-slate-700/50 hover:border-blue-500/50 transition-all bg-slate-950/50 aspect-square';
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="Preview" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                            <button type="button" onclick="removeImagePreview(${index})" class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white text-xs font-medium rounded transition-all">
                                Remove
                            </button>
                        </div>
                        <div class="absolute top-2 right-2 bg-blue-500 text-white text-xs font-semibold px-2 py-1 rounded">
                            ${index + 1}
                        </div>
                        <div class="absolute bottom-2 left-2 bg-black/50 text-white text-xs px-2 py-1 rounded max-w-[calc(100%-1rem)]">
                            <span class="truncate">${file.name}</span>
                        </div>
                    `;
                    previewContainer.appendChild(preview);
                };
                
                reader.readAsDataURL(file);
            });
            
            noImagesMessage.classList.add('hidden');
        }
        
        function removeImagePreview(index) {
            selectedFiles.splice(index, 1);
            displayImagePreviews();
        }
        
        function getImageFormData() {
            const formData = new FormData();
            selectedFiles.forEach((file, index) => {
                formData.append('additional_images[]', file);
            });
            return formData;
        }
        
        // Track images marked for deletion
        let imageDeletions = new Set();
        
        function displayCurrentImages(product) {
            const currentImagesContainer = document.getElementById('currentImagesContainer');
            const noCurrentImages = document.getElementById('noCurrentImages');
            
            // Reset deletions when loading new product
            imageDeletions.clear();
            updateDeletionNotice();
            
            // Collect all current images
            const currentImages = [];
            const imageTypes = ['image_1', 'image_2', 'image_3', 'image_4'];
            
            imageTypes.forEach(type => {
                if (product[type]) {
                    currentImages.push({
                        filename: product[type],
                        type: type,
                        displayType: 'Image ' + type.split('_')[1]
                    });
                }
            });
            
            if (currentImages.length === 0) {
                currentImagesContainer.classList.add('hidden');
                return;
            }
            
            // Display current images with delete buttons
            currentImagesContainer.innerHTML = '';
            currentImagesContainer.classList.remove('hidden');
            
            currentImages.forEach(img => {
                const preview = document.createElement('div');
                preview.id = 'image-' + img.type;
                preview.className = 'relative group rounded-lg overflow-hidden border border-slate-700/50 transition-all bg-slate-950/50 aspect-square';
                preview.innerHTML = `
                    <img src="../../uploads/products/${img.filename}" alt="${img.displayType}" class="w-full h-full object-cover group-hover:opacity-60 transition-opacity">
                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <button type="button" onclick="markImageForDeletion('${img.type}')" class="px-3 py-2 bg-red-500 hover:bg-red-600 text-white text-xs font-medium rounded-lg transition-all flex items-center gap-1 shadow-lg">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            Delete
                        </button>
                    </div>
                    <div class="absolute top-2 right-2 bg-amber-500 text-white text-xs font-semibold px-2 py-1 rounded">
                        Current
                    </div>
                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/80 to-transparent p-2">
                        <p class="text-white text-xs font-medium truncate">${img.displayType}</p>
                    </div>
                `;
                currentImagesContainer.appendChild(preview);
            });
        }
        
        function markImageForDeletion(imageType) {
            const imageElement = document.getElementById('image-' + imageType);
            
            if (imageDeletions.has(imageType)) {
                // Unmark for deletion
                imageDeletions.delete(imageType);
                imageElement.classList.remove('opacity-50', 'border-red-500/50');
                imageElement.classList.add('border-slate-700/50');
            } else {
                // Mark for deletion
                imageDeletions.add(imageType);
                imageElement.classList.add('opacity-50', 'border-red-500/50');
                imageElement.classList.remove('border-slate-700/50');
            }
            
            updateDeletionNotice();
        }
        
        function updateDeletionNotice() {
            const deletionNotice = document.getElementById('deletionNotice');
            const deletionCount = document.getElementById('deletionCount');
            const count = imageDeletions.size;
            
            if (count > 0) {
                deletionCount.textContent = count;
                deletionNotice.classList.remove('hidden');
            } else {
                deletionNotice.classList.add('hidden');
            }
        }
        
        function processImageDeletions() {
            if (imageDeletions.size === 0) return;
            
            // Create hidden inputs for each image to delete
            const form = document.getElementById('productForm');
            
            // Remove any existing deletion inputs
            const existingInputs = form.querySelectorAll('input[name^="delete_image_"]');
            existingInputs.forEach(input => input.remove());
            
            // Add new deletion inputs
            imageDeletions.forEach(imageType => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete_image_' + imageType;
                input.value = '1';
                form.appendChild(input);
            });
        }
        
        function clearSpecifications() {
            const container = document.getElementById('specificationsContainer');
            container.innerHTML = '';
            document.getElementById('noSpecsMessage').classList.remove('hidden');
            specCount = 0;
        }
        
        function loadSpecifications(productId) {
            // Clear existing specifications
            clearSpecifications();
            
            if (!productId) return;
            
            // Fetch specifications from server
            fetch(`get_specifications.php?product_id=${productId}`)
                .then(response => response.json())
                .then(specs => {
                    if (specs && specs.length > 0) {
                        specs.forEach(spec => {
                            addSpecification(spec.spec_key, spec.spec_value);
                        });
                    }
                })
                .catch(error => console.error('Error loading specifications:', error));
        }
        
        function displaySpecifications(specs) {
            const section = document.getElementById('detailSpecsSection');
            const list = document.getElementById('detailSpecsList');
            
            list.innerHTML = '';
            
            if (specs && specs.length > 0) {
                specs.forEach(spec => {
                    const specItem = document.createElement('div');
                    specItem.className = 'flex items-start justify-between p-3 bg-slate-950/50 rounded-lg border border-slate-800/40 hover:border-slate-700/60 transition-all';
                    specItem.innerHTML = `
                        <div class="flex-1">
                            <div class="text-xs text-slate-400 mb-0.5">${spec.spec_key}</div>
                            <div class="text-sm font-medium text-white">${spec.spec_value}</div>
                        </div>
                        <svg class="w-4 h-4 text-blue-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    `;
                    list.appendChild(specItem);
                });
                section.classList.remove('hidden');
            } else {
                section.classList.add('hidden');
            }
        }
    </script>
</body>
</html>
