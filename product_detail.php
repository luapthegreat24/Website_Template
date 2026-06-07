<?php
session_start();
require_once 'config.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header('Location: products_page.php');
    exit;
}

// Get user ID for favorite check
$userId = isset($_SESSION['customer_id']) ? $_SESSION['customer_id'] : null;

// Fetch product details with category, stock, and favorite status
$query = "SELECT p.*, c.name as category_name, s.quantity as stock_quantity,
          CASE WHEN fi.id IS NOT NULL THEN 1 ELSE 0 END as is_favorite
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          LEFT JOIN stocks s ON p.id = s.product_id 
          LEFT JOIN (
              SELECT f.id, f.user_id 
              FROM favorites f 
              WHERE f.user_id = ?
          ) f ON 1=1
          LEFT JOIN favorite_items fi ON f.id = fi.favorite_id AND fi.product_id = p.id
          WHERE p.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $userId, $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    header('Location: products_page.php');
    exit;
}

// Fetch product specifications
$specs_query = "SELECT spec_key, spec_value FROM product_specifications WHERE product_id = ? ORDER BY display_order ASC";
$specs_stmt = $conn->prepare($specs_query);
$specs_stmt->bind_param("i", $product_id);
$specs_stmt->execute();
$specs_result = $specs_stmt->get_result();
$specifications = [];
while ($spec = $specs_result->fetch_assoc()) {
    $specifications[] = $spec;
}
$specs_stmt->close();

// Calculate discount percentage
$hasDiscount = $product['selling_price'] && floatval($product['selling_price']) < floatval($product['price']);
$discountPercent = 0;
if ($hasDiscount) {
    $discountPercent = round((1 - $product['selling_price'] / $product['price']) * 100);
}

$displayPrice = $hasDiscount ? $product['selling_price'] : $product['price'];
$inStock = $product['stock_quantity'] > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Bragie's</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --noir: #FFFFFF;
            --pearl: #000000;
            --rose: #000000;
            --lavender: #000000;
            --mint: #000000;
            --text-primary: #000000;
            --text-secondary: #666666;
            --border-color: #e0e0e0;
            --bg-light: #f9f9f9;
        }
        
        body {
            font-family: "Inter", sans-serif;
            background: var(--noir);
            color: var(--text-primary);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        /* Product Detail Section */
        .product-detail {
            max-width: 1600px;
            margin: 0 auto;
            padding: 160px clamp(1.5rem, 4vw, 3rem) 4rem;
        }
        
        .product-container {
            display: grid;
            grid-template-columns: 0.95fr 1.05fr;
            gap: 4rem;
            background: transparent;
            padding: 0;
            align-items: start;
        }
        
        /* Image Section */
        .product-images {
            position: sticky;
            top: 120px;
        }
        
        .main-image-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 1;
            background: #FAFAFA;
            border-radius: 0px;
            overflow: hidden;
            margin-bottom: 1.5rem;
            border: 2px solid var(--border-color);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .main-image-wrapper:hover {
            border-color: var(--text-primary);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }

        .main-image-wrapper::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 2rem;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .main-image-wrapper:hover::after {
            content: '\e8b6';
            font-family: 'Material Icons';
            font-size: 2.5rem;
            opacity: 0.3;
        }

        .main-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }
        
        .discount-badge {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            background: #000000;
            color: white;
            padding: 0.625rem 1.25rem;
            border-radius: 0px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
        }
        
        .thumbnail-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 0.75rem;
        }
        
        .thumbnail {
            aspect-ratio: 1;
            background: #fafafa;
            border-radius: 0px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid var(--border-color);
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
        }
        
        .thumbnail:hover {
            border-color: var(--text-primary);
            transform: scale(1.08);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .thumbnail.active {
            border-color: var(--text-primary);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        }
        
        .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* Product Info Section */
        .product-info {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .category-label {
            font-size: 0.6875rem;
            color: var(--text-secondary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            display: inline-block;
            background: #f5f5f5;
            padding: 0.375rem 0.875rem;
            border-radius: 0px;
            border: 2px solid var(--border-color);
            width: fit-content;
        }
        
        .product-title {
            font-family: "Syne", sans-serif;
            font-size: clamp(2rem, 4vw, 3.25rem);
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.1;
            letter-spacing: -0.03em;
            margin-top: 0.5rem;
        }
        
        .price-section {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            padding: 1.75rem 0;
            border-bottom: 2px solid var(--border-color);
            border-top: 2px solid var(--border-color);
        }
        
        .current-price {
            font-family: "Syne", sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.04em;
        }
        
        .price-details {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .original-price {
            font-size: 0.9375rem;
            color: var(--text-secondary);
            text-decoration: line-through;
            font-weight: 600;
        }
        
        .savings {
            background: #000000;
            color: white;
            padding: 0.375rem 0.75rem;
            border-radius: 0px;
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        
        .product-description {
            font-size: 0.9375rem;
            color: var(--text-secondary);
            line-height: 1.75;
            font-weight: 400;
        }
        
        .product-specs {
            padding: 0;
            background: transparent;
            border-radius: 0px;
            border: none;
        }
        
        .specs-title {
            font-family: "Syne", sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: #000000;
            line-height: 1.2;
            letter-spacing: -0.01em;
            margin-bottom: 1.25rem;
        }
        
        .specs-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
        
        .spec-item {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
            padding: 0.875rem;
            background: transparent;
            border-radius: 0px;
            border: 1px solid var(--border-color);
        }
        
        .spec-key {
            font-size: 0.625rem;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .spec-value {
            font-size: 0.875rem;
            color: var(--pearl);
            font-weight: 600;
        }
        
        .product-meta {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            padding: 0;
            margin: 0;
        }
        
        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
            padding: 0.875rem;
            background: #fafafa;
            border-radius: 6px;
            border: 1px solid #f1f5f9;
        }
        
        .meta-label {
            font-size: 0.625rem;
            color: #94a3b8;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .meta-value {
            font-size: 0.9375rem;
            color: var(--pearl);
            font-weight: 700;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.625rem;
            padding: 0.875rem 1.5rem;
            background: var(--pearl);
            border: none;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.875rem;
            transition: background 0.2s ease;
            cursor: pointer;
            width: 100%;
            margin-top: 1rem;
        }
        
        .back-button:hover {
            background: #1e293b;
        }
        
        .back-button svg {
            width: 18px;
            height: 18px;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.75rem;
            margin-top: 0;
            justify-content: center;
        }
        
        .favorite-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .favorite-btn:hover {
            transform: scale(1.1);
        }

        .favorite-btn svg {
            width: 22px;
            height: 22px;
            stroke: #000000;
            fill: transparent;
            stroke-width: 2;
            transition: all 0.3s ease;
        }

        .favorite-btn.active svg {
            fill: #000000;
            stroke: #000000;
        }
        
        @keyframes heartBeat {
            0%, 100% { transform: scale(1); }
            20% { transform: scale(1.3); }
            40% { transform: scale(1.1); }
            60% { transform: scale(1.25); }
            80% { transform: scale(1.05); }
        }
        
        /* Mobile Navigation */
        @media (max-width: 768px) {
            nav {
                padding: 1.5rem 4% !important;
            }

            nav span {
                font-size: 2.75rem !important;
            }
        }

        /* Responsive */
        @media (max-width: 968px) {
            .product-detail {
                padding: 170px 1.5rem 4rem;
            }
            
            .product-container {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
            
            .product-images {
                position: static;
            }
            
            .product-info {
                gap: 1.5rem;
            }
            
            .specs-grid {
                grid-template-columns: 1fr;
            }
            
            .product-meta {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 640px) {
            .product-detail {
                padding: 140px 1rem 3rem;
            }
            
            .product-title {
                font-size: 1.75rem;
            }
            
            .current-price {
                font-size: 2rem;
            }
            
            .thumbnail-grid {
                grid-template-columns: repeat(4, 1fr);
            }
            
            .specs-grid {
                grid-template-columns: 1fr;
            }
            
            .product-meta {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .specs-title {
                font-size: 1.125rem;
            }
        }

        /* Gallery Modal Styles - Modern Design */
        .gallery-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.98);
            backdrop-filter: blur(10px);
            z-index: 2000;
            opacity: 0;
            transition: opacity 0.5s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
        }

        .gallery-modal.active {
            display: flex;
            opacity: 1;
        }

        .gallery-container {
            display: flex;
            width: 100%;
            height: 100%;
            align-items: center;
            justify-content: center;
            position: relative;
            animation: fadeIn 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .gallery-main-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: grab;
            user-select: none;
            max-width: 90%;
            max-height: 90%;
        }

        .gallery-main-image.grabbing {
            cursor: grabbing;
        }

        /* Modern Control Buttons */
        .gallery-close {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: white;
            width: 44px;
            height: 44px;
            border-radius: 8px;
            font-size: 1.3rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            z-index: 2002;
            backdrop-filter: blur(10px);
            font-weight: 300;
        }

        .gallery-close:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.4);
            transform: rotate(90deg);
            box-shadow: 0 8px 24px rgba(255, 255, 255, 0.15);
        }

        .gallery-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: white;
            width: 48px;
            height: 48px;
            border-radius: 8px;
            font-size: 1.4rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            z-index: 2002;
            backdrop-filter: blur(10px);
            font-weight: 300;
        }

        .gallery-nav:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-50%) scale(1.15);
            box-shadow: 0 8px 24px rgba(255, 255, 255, 0.15);
        }

        .gallery-prev {
            left: 1.5rem;
        }

        .gallery-next {
            right: 1.5rem;
        }

        /* Image Counter - Modern Style */
        .gallery-counter {
            position: absolute;
            top: 1.5rem;
            left: 1.5rem;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: white;
            padding: 0.5rem 1.25rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            z-index: 2002;
            backdrop-filter: blur(10px);
        }

        /* Thumbnail Strip - Modern */
        .gallery-thumbnails {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            display: flex;
            gap: 0.5rem;
            padding: 2rem 1.5rem;
            overflow-x: auto;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.95), rgba(0, 0, 0, 0.7), transparent);
            justify-content: center;
            max-height: 140px;
            z-index: 2001;
            scroll-behavior: smooth;
        }

        .gallery-thumbnails::-webkit-scrollbar {
            height: 6px;
        }

        .gallery-thumbnails::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .gallery-thumbnails::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }

        .gallery-thumbnails::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        .gallery-thumb {
            width: 90px;
            height: 90px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            cursor: pointer;
            overflow: hidden;
            flex-shrink: 0;
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            opacity: 0.6;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .gallery-thumb:hover {
            opacity: 0.9;
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-4px) scale(1.05);
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.15);
        }

        .gallery-thumb.active {
            border-color: white;
            opacity: 1;
            transform: scale(1.08);
            box-shadow: 0 8px 24px rgba(255, 255, 255, 0.25);
        }

        .gallery-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Zoom Info - Subtle */
        .zoom-info {
            position: absolute;
            bottom: 2rem;
            right: 1.5rem;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.8rem;
            font-weight: 500;
            letter-spacing: 0.5px;
            z-index: 2001;
            background: rgba(0, 0, 0, 0.3);
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-transform: uppercase;
        }

        /* Material Icons in Gallery */
        .gallery-close .material-icons,
        .gallery-nav .material-icons {
            font-size: 1.5rem;
            line-height: 1;
        }

        .gallery-nav .material-icons {
            font-size: 1.8rem;
        }

        @media (max-width: 768px) {
            .gallery-nav {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }

            .gallery-nav .material-icons {
                font-size: 1.4rem;
            }

            .gallery-close {
                width: 40px;
                height: 40px;
            }

            .gallery-close .material-icons {
                font-size: 1.2rem;
            }

            .gallery-prev {
                left: 1rem;
            }

            .gallery-next {
                right: 1rem;
            }

            .gallery-counter {
                top: 1rem;
                left: 1rem;
                font-size: 0.8rem;
            }

            .zoom-info {
                font-size: 0.75rem;
                bottom: 1.5rem;
                right: 1rem;
            }

            .gallery-thumbnails {
                padding: 1.5rem 1rem;
            }

            .gallery-thumb {
                width: 75px;
                height: 75px;
            }
        }
    </style>
</head>
<body>
    <!-- Simple Logo Navigation -->
    <nav style="position: fixed; top: 0; width: 100%; background: white; backdrop-filter: blur(20px) saturate(180%); -webkit-backdrop-filter: blur(20px) saturate(180%); padding: 1.5rem 4%; display: flex; justify-content: flex-start; align-items: center; z-index: 1000; border-bottom: 2px solid #000000;">
        <a href="index.php" style="font-family: 'Syne', sans-serif; font-size: 2.5rem; font-weight: 800; color: #000000; text-decoration: none; cursor: pointer; user-select: none;">Bragie's</a>
    </nav>

    <!-- Product Detail Section -->
    <section class="product-detail">
        <div class="product-container">
            <!-- Product Images -->
            <div class="product-images">
                <div class="main-image-wrapper" onclick="openGallery()">
                    <?php 
                    $imageUrl = $product['main_image'] ? "uploads/products/" . $product['main_image'] : "uploads/products/placeholder.jpg";
                    ?>
                    <img id="mainImage" src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="main-image" onerror="this.src='uploads/products/placeholder.jpg'">
                    
                    <!-- Discount Badge -->
                    <?php if ($hasDiscount): ?>
                        <span class="discount-badge">-<?php echo $discountPercent; ?>% OFF</span>
                    <?php endif; ?>
                </div>
                
                <!-- Thumbnail Grid -->
                <div class="thumbnail-grid">
                    <?php 
                    // Main image thumbnail
                    $mainImgUrl = $product['main_image'] ? "uploads/products/" . $product['main_image'] : "uploads/products/placeholder.jpg";
                    ?>
                    <div class="thumbnail active" onclick="changeMainImage('<?php echo $mainImgUrl; ?>', this)">
                        <img src="<?php echo $mainImgUrl; ?>" alt="Main Image" onerror="this.src='uploads/products/placeholder.jpg'">
                    </div>
                    
                    <?php 
                    // Extra images
                    for ($i = 1; $i <= 4; $i++) {
                        $imgColumn = "image_" . $i;
                        if (!empty($product[$imgColumn])) {
                            $extraImgUrl = "uploads/products/" . $product[$imgColumn];
                            echo '<div class="thumbnail" onclick="changeMainImage(\'' . $extraImgUrl . '\', this)">';
                            echo '<img src="' . $extraImgUrl . '" alt="Image ' . $i . '" onerror="this.src=\'uploads/products/placeholder.jpg\'">';
                            echo '</div>';
                        }
                    }
                    ?>
                </div>
            </div>

            <!-- Product Info -->
            <div class="product-info">
                <div class="category-label"><?php echo !empty($product['brand']) ? 'By ' . htmlspecialchars($product['brand']) : htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></div>
                
                <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="price-section">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                        <div>
                            <span class="current-price">₱<?php echo number_format($displayPrice, 2); ?></span>
                        </div>
                        <button class="favorite-btn <?php echo ($product['is_favorite'] == 1) ? 'active' : ''; ?>" 
                                data-product-id="<?php echo $product['id']; ?>" 
                                onclick="toggleFavorite(event, <?php echo $product['id']; ?>)">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                        </button>
                    </div>
                    <?php if ($hasDiscount): ?>
                        <div class="price-details">
                            <span class="original-price">₱<?php echo number_format($product['price'], 2); ?></span>
                            <span class="savings">Save ₱<?php echo number_format($product['price'] - $product['selling_price'], 2); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($product['description']): ?>
                    <div class="product-description">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Product Specifications -->
                <?php if (!empty($specifications)): ?>
                    <div class="product-specs">
                        <h3 class="specs-title">Product Specifications</h3>
                        <div class="specs-grid">
                            <?php foreach ($specifications as $spec): ?>
                                <div class="spec-item">
                                    <div class="spec-key"><?php echo htmlspecialchars($spec['spec_key']); ?></div>
                                    <div class="spec-value"><?php echo htmlspecialchars($spec['spec_value']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Product Meta -->
                <div class="product-meta">
                    <div class="meta-item">
                        <span class="meta-label">Status</span>
                        <span class="meta-value"><?php echo $product['status'] === 'active' ? 'Active' : 'Inactive'; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Available Stock</span>
                        <span class="meta-value"><?php echo $product['stock_quantity']; ?> units</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Category</span>
                        <span class="meta-value"><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Product ID</span>
                        <span class="meta-value">#<?php echo str_pad($product['id'], 4, '0', STR_PAD_LEFT); ?></span>
                    </div>
                </div>
                
                <!-- Back Button -->
                <a href="index.php" class="back-button">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Back to Home
                </a>

            </div>
        </div>
    </section>

    <!-- Gallery Modal -->
    <div class="gallery-modal" id="galleryModal">
        <div class="gallery-container" id="galleryContainer">
            <div class="zoom-info" id="zoomInfo">Scroll to Zoom • Drag to Pan</div>
            <img id="galleryImage" src="" alt="Gallery Image" class="gallery-main-image">
            
            <div class="gallery-counter">
                <span id="currentImageIndex">1</span> / <span id="totalImages">1</span>
            </div>
            
            <button class="gallery-close" onclick="closeGallery()" title="Close Gallery">
                <span class="material-icons">close</span>
            </button>
            <button class="gallery-nav gallery-prev" onclick="prevImage()" title="Previous Image">
                <span class="material-icons">chevron_left</span>
            </button>
            <button class="gallery-nav gallery-next" onclick="nextImage()" title="Next Image">
                <span class="material-icons">chevron_right</span>
            </button>
            
            <div class="gallery-thumbnails" id="galleryThumbnails">
                <!-- Thumbnails will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        function addToCart(productId) {
            const quantity = 1;
            
            fetch('api/cart_add.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, quantity: quantity })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'Success');
                } else {
                    showToast(data.message, 'Error');
                }
            })
            .catch(err => {
                showToast('Failed to add to cart', 'Error');
            });
        }
        
        // Change main image function
        function changeMainImage(imageSrc, thumbnailElement) {
            // Update main image
            document.getElementById('mainImage').src = imageSrc;
            
            // Remove active class from all thumbnails
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            
            // Add active class to clicked thumbnail
            thumbnailElement.classList.add('active');
        }

        // Gallery Variables
        let galleryImages = [];
        let currentGalleryIndex = 0;
        let isDragging = false;
        let startX, startY, currentX, currentY;
        let zoomLevel = 1;
        const MAX_ZOOM = 3;
        const MIN_ZOOM = 1;

        // Initialize gallery images
        function initializeGallery() {
            galleryImages = [];
            
            // Add main image
            const mainImgUrl = '<?php echo $product['main_image'] ? "uploads/products/" . $product['main_image'] : "uploads/products/placeholder.jpg"; ?>';
            galleryImages.push(mainImgUrl);
            
            // Add additional images
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <?php if (!empty($product["image_" . $i])): ?>
                    galleryImages.push('uploads/products/<?php echo $product["image_" . $i]; ?>');
                <?php endif; ?>
            <?php endfor; ?>

            // Render thumbnails
            renderGalleryThumbnails();
        }

        // Render gallery thumbnails
        function renderGalleryThumbnails() {
            const thumbContainer = document.getElementById('galleryThumbnails');
            thumbContainer.innerHTML = '';
            
            galleryImages.forEach((img, index) => {
                const thumb = document.createElement('div');
                thumb.className = 'gallery-thumb' + (index === 0 ? ' active' : '');
                thumb.onclick = () => goToImage(index);
                thumb.innerHTML = `<img src="${img}" alt="Thumbnail ${index + 1}" onerror="this.src='uploads/products/placeholder.jpg'">`;
                thumbContainer.appendChild(thumb);
            });
            
            document.getElementById('totalImages').textContent = galleryImages.length;
        }

        // Open gallery
        function openGallery() {
            if (galleryImages.length === 0) {
                initializeGallery();
            }
            
            const modal = document.getElementById('galleryModal');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            currentGalleryIndex = 0;
            updateGalleryImage();
            setupGalleryListeners();
        }

        // Close gallery
        function closeGallery() {
            const modal = document.getElementById('galleryModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
            removeGalleryListeners();
            zoomLevel = 1;
        }

        // Update gallery image
        function updateGalleryImage() {
            const img = document.getElementById('galleryImage');
            img.src = galleryImages[currentGalleryIndex];
            img.onerror = () => { img.src = 'uploads/products/placeholder.jpg'; };
            
            document.getElementById('currentImageIndex').textContent = currentGalleryIndex + 1;
            
            // Update active thumbnail
            document.querySelectorAll('.gallery-thumb').forEach((thumb, index) => {
                thumb.classList.toggle('active', index === currentGalleryIndex);
            });
            
            zoomLevel = 1;
            img.style.transform = `scale(${zoomLevel})`;
        }

        // Navigate gallery
        function nextImage() {
            currentGalleryIndex = (currentGalleryIndex + 1) % galleryImages.length;
            updateGalleryImage();
        }

        function prevImage() {
            currentGalleryIndex = (currentGalleryIndex - 1 + galleryImages.length) % galleryImages.length;
            updateGalleryImage();
        }

        function goToImage(index) {
            currentGalleryIndex = index;
            updateGalleryImage();
        }

        // Gallery event listeners
        function setupGalleryListeners() {
            const img = document.getElementById('galleryImage');
            const container = document.getElementById('galleryContainer');
            
            // Wheel zoom
            container.addEventListener('wheel', handleGalleryZoom);
            
            // Touch swipe
            img.addEventListener('touchstart', handleGalleryTouchStart, false);
            img.addEventListener('touchmove', handleGalleryTouchMove, false);
            img.addEventListener('touchend', handleGalleryTouchEnd, false);
            
            // Mouse drag
            img.addEventListener('mousedown', handleGalleryMouseDown);
            img.addEventListener('mousemove', handleGalleryMouseMove);
            img.addEventListener('mouseup', handleGalleryMouseUp);
            img.addEventListener('mouseleave', handleGalleryMouseUp);
            
            // Keyboard navigation
            document.addEventListener('keydown', handleGalleryKeyDown);
        }

        function removeGalleryListeners() {
            const img = document.getElementById('galleryImage');
            const container = document.getElementById('galleryContainer');
            
            container.removeEventListener('wheel', handleGalleryZoom);
            img.removeEventListener('touchstart', handleGalleryTouchStart);
            img.removeEventListener('touchmove', handleGalleryTouchMove);
            img.removeEventListener('touchend', handleGalleryTouchEnd);
            img.removeEventListener('mousedown', handleGalleryMouseDown);
            img.removeEventListener('mousemove', handleGalleryMouseMove);
            img.removeEventListener('mouseup', handleGalleryMouseUp);
            img.removeEventListener('mouseleave', handleGalleryMouseUp);
            document.removeEventListener('keydown', handleGalleryKeyDown);
        }

        // Zoom handling
        function handleGalleryZoom(e) {
            e.preventDefault();
            const img = document.getElementById('galleryImage');
            const delta = e.deltaY > 0 ? 0.9 : 1.1;
            zoomLevel = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, zoomLevel * delta));
            img.style.transform = `scale(${zoomLevel})`;
        }

        // Touch swipe
        let touchStartX = 0, touchEndX = 0;
        function handleGalleryTouchStart(e) {
            touchStartX = e.changedTouches[0].screenX;
        }

        function handleGalleryTouchMove(e) {
            if (zoomLevel > 1.1) {
                const img = document.getElementById('galleryImage');
                img.style.cursor = 'grab';
            }
        }

        function handleGalleryTouchEnd(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleGallerySwipe();
        }

        function handleGallerySwipe() {
            const diff = touchStartX - touchEndX;
            if (Math.abs(diff) > 50) {
                if (diff > 0) {
                    nextImage();
                } else {
                    prevImage();
                }
            }
        }

        // Mouse drag
        function handleGalleryMouseDown(e) {
            isDragging = true;
            startX = e.clientX;
            startY = e.clientY;
            document.getElementById('galleryImage').classList.add('grabbing');
        }

        function handleGalleryMouseMove(e) {
            if (!isDragging || zoomLevel <= 1.1) return;
            
            const img = document.getElementById('galleryImage');
            currentX = e.clientX - startX;
            currentY = e.clientY - startY;
        }

        function handleGalleryMouseUp() {
            isDragging = false;
            document.getElementById('galleryImage').classList.remove('grabbing');
        }

        // Keyboard navigation
        function handleGalleryKeyDown(e) {
            if (!document.getElementById('galleryModal').classList.contains('active')) return;
            
            if (e.key === 'ArrowRight') nextImage();
            else if (e.key === 'ArrowLeft') prevImage();
            else if (e.key === 'Escape') closeGallery();
        }

        // Show welcome toast if user just logged in
        document.addEventListener('DOMContentLoaded', function() {
            if (localStorage.getItem('showWelcomeToast') === 'true') {
                const userName = localStorage.getItem('welcomeUserName') || 'User';
                const title = localStorage.getItem('welcomeTitle') || 'Welcome back!';
                setTimeout(() => {
                    showToast(userName, title);
                }, 500);
                localStorage.removeItem('showWelcomeToast');
                localStorage.removeItem('welcomeUserName');
                localStorage.removeItem('welcomeTitle');
            }
        });

        // Toggle favorite functionality
        function toggleFavorite(event, productId) {
            event.stopPropagation();
            const btn = event.currentTarget;
            
            // Prevent multiple rapid clicks
            if (btn.disabled) return;
            btn.disabled = true;
            
            // Add loading state
            const wasActive = btn.classList.contains('active');
            btn.style.opacity = '0.5';
            btn.style.pointerEvents = 'none';
            
            fetch('api/favorites_toggle.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Update button state
                    if (data.is_favorite) {
                        btn.classList.add('active');
                        showToast('Added to Favorites', 'Product saved to your favorites list');
                        
                        // Add animation
                        btn.style.transform = 'scale(1.2)';
                        setTimeout(() => {
                            btn.style.transform = 'scale(1)';
                        }, 200);
                    } else {
                        btn.classList.remove('active');
                        showToast('Removed from Favorites', 'Product removed from your favorites');
                    }
                } else {
                    // Handle errors
                    if (data.require_auth) {
                        showToast('Login Required', 'Please login to add favorites');
                        setTimeout(() => {
                            openAuthModal('login');
                        }, 1500);
                    } else {
                        showToast('Error', data.message || 'Failed to update favorites');
                    }
                    // Revert button state
                    btn.classList.toggle('active', wasActive);
                }
            })
            .catch(error => {
                console.error('Error toggling favorite:', error);
                showToast('Connection Error', 'Please check your internet connection');
                // Revert button state
                btn.classList.toggle('active', wasActive);
            })
            .finally(() => {
                // Remove loading state
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.style.pointerEvents = 'auto';
            });
        }
    </script>

    <!-- Navigation -->
    <?php include 'customer_components/navbar.php'; ?>

    <!-- Auth Modal -->
    <?php include 'customer_components/auth_modal.php'; ?>
</body>
</html>
