<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: index.php');
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Debug: Check what's in the database
$debug_stmt = $conn->prepare("SELECT f.id as fav_id, f.user_id, fi.id as item_id, fi.product_id, p.name as product_name FROM favorites f LEFT JOIN favorite_items fi ON f.id = fi.favorite_id LEFT JOIN products p ON fi.product_id = p.id WHERE f.user_id = ?");
$debug_stmt->bind_param("i", $customer_id);
$debug_stmt->execute();
$debug_result = $debug_stmt->get_result();
$debug_data = $debug_result->fetch_all(MYSQLI_ASSOC);
error_log("Debug - Customer ID: " . $customer_id . ", Raw data: " . print_r($debug_data, true));

// Fetch customer favorites with stock and pricing info
$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name, COALESCE(s.quantity, 0) as stock_quantity
    FROM favorites f
    JOIN favorite_items fi ON f.id = fi.favorite_id
    JOIN products p ON fi.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN stocks s ON p.id = s.product_id
    WHERE f.user_id = ? AND (p.status = 'active' OR p.status IS NULL OR p.status = '')
    ORDER BY fi.created_at DESC
");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$favorites = $result->fetch_all(MYSQLI_ASSOC);

// Debug: Check if we're getting any data
error_log("Customer ID: " . $customer_id);
error_log("Favorites count: " . count($favorites));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - Bragie's</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: #000000;
            min-height: 100vh;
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
            min-height: 50vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 120px 5% 40px;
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

        .page-header h1 {
            font-family: 'Syne', sans-serif;
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.25rem;
            letter-spacing: -0.02em;
            color: #000000;
        }

        .page-header p {
            font-size: clamp(1rem, 1vw + 0.5rem, 1.25rem);
            color: #333333;
            margin-bottom: 0.75rem;
            line-height: 1.7;
            font-weight: 300;
        }

        .favorites-count {
            font-size: 1rem;
            color: rgba(0, 0, 0, 0.5);
            font-weight: 500;
        }

        /* Products Section */
        .products-section {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 5% 6rem;
        }

        .section-header {
            margin-bottom: 3rem;
            text-align: center;
        }

        .section-header h2 {
            font-family: 'Syne', sans-serif;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .empty-state {
            text-align: center;
            padding: 6rem 2rem;
            animation: fadeInUp 0.8s ease-out;
        }

        .empty-state h2 {
            font-family: 'Syne', sans-serif;
            font-size: 2rem;
            margin-bottom: 1rem;
            color: rgba(0, 0, 0, 0.7);
            font-weight: 700;
        }

        .empty-state p {
            color: rgba(0, 0, 0, 0.5);
            margin-bottom: 2.5rem;
            font-size: 1.1rem;
        }

        .empty-state a {
            display: inline-block;
            padding: 1rem 2.5rem;
            background: #000000;
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            transition: all 0.3s ease;
        }

        .empty-state a:hover {
            background: #ffffff;
            color: #000000;
            border: 2px solid #000000;
            transform: translateY(-2px);
        }

        .products-grid {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            animation: fadeInUp 0.8s ease-out 0.2s backwards;
        }

        .product-card {
            background: white;
            border: 2px solid rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            animation: fadeInItem 0.5s ease-out backwards;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 1rem;
        }

        @keyframes fadeInItem {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .product-card:hover {
            border-color: #000000;
            transform: translateX(4px);
        }

        .product-image-wrapper {
            width: 120px;
            height: 120px;
            flex-shrink: 0;
            background: #f5f5f5;
            overflow: hidden;
            position: relative;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .product-card:hover .product-image {
            transform: scale(1.05);
        }

        .product-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .product-category {
            font-size: 0.7rem;
            font-weight: 600;
            color: rgba(0, 0, 0, 0.5);
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 0.5rem;
        }

        .product-name {
            font-family: "Syne", sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #000000;
            line-height: 1.3;
        }

        .product-footer {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: center;
            gap: 1rem;
        }

        .product-price {
            font-family: "Syne", sans-serif;
            font-size: 1.25rem;
            font-weight: 800;
            color: #000000;
        }

        .remove-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
        }

        .remove-btn svg {
            width: 20px;
            height: 20px;
            stroke: #000000;
            fill: #000000;
            transition: all 0.3s ease;
        }

        .remove-btn:hover svg {
            transform: scale(1.1);
        }

        .remove-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }

        .product-badge {
            position: absolute;
            top: 0.5rem;
            left: 0.5rem;
            background: #000000;
            color: #ffffff;
            padding: 0.3rem 0.6rem;
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            z-index: 10;
        }

        .out-of-stock-badge {
            background: rgba(220, 38, 38, 0.9);
        }

        .price-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .original-price {
            font-size: 0.8rem;
            color: rgba(0, 0, 0, 0.4);
            text-decoration: line-through;
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-overlay.active {
            display: flex;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(0, 0, 0, 0.1);
            border-top-color: #000000;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: #000000;
            color: #ffffff;
            padding: 1rem 1.5rem;
            border-radius: 4px;
            z-index: 10000;
            display: none;
            animation: slideUp 0.3s ease;
        }

        .toast.active {
            display: block;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .product-card.removing {
            animation: fadeOut 0.5s ease-out forwards;
        }

        @media (max-width: 768px) {
            .product-card {
                flex-direction: column;
                align-items: stretch;
            }

            .product-image-wrapper {
                width: 100%;
                height: 200px;
            }

            .product-footer {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: scale(0.9);
            }
        }

        /* Confirmation Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10001;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            opacity: 1;
        }

        .modal-content {
            background: #ffffff;
            padding: 0;
            max-width: 400px;
            width: 90%;
            transform: scale(0.9);
            transition: transform 0.3s ease;
            border: 2px solid #000000;
        }

        .modal-overlay.active .modal-content {
            transform: scale(1);
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .modal-header h3 {
            font-family: 'Syne', sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0;
            color: #000000;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-body p {
            margin: 0;
            color: rgba(0, 0, 0, 0.7);
            line-height: 1.6;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
        }

        .modal-btn {
            padding: 0.75rem 1.5rem;
            border: 1px solid #000000;
            background: transparent;
            color: #000000;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        .modal-btn:hover {
            background: #000000;
            color: #ffffff;
        }

        .modal-btn.primary {
            background: #000000;
            color: #ffffff;
        }

        .modal-btn.primary:hover {
            background: #ffffff;
            color: #000000;
        }

        @media (max-width: 768px) {
            .container {
                padding: 100px 1.5rem 3rem;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'customer_components/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <div class="hero-badge">Your Collection</div>
            <div class="page-header">
                <h1>My Favorites</h1>
                <p>Your saved products for quick access</p>
                <div class="favorites-count"><?php echo count($favorites); ?> <?php echo count($favorites) == 1 ? 'item' : 'items'; ?></div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section">
        <?php if (empty($favorites)): ?>
            <div class="empty-state">
                <h2>No favorites yet</h2>
                <p>Start adding products to your favorites to see them here</p>
                <a href="index.php">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="products-grid" id="favoritesGrid">
                <?php foreach ($favorites as $product): 
                    $inStock = $product['stock_quantity'] > 0;
                    $hasDiscount = !empty($product['selling_price']) && floatval($product['selling_price']) < floatval($product['price']);
                    $displayPrice = $hasDiscount ? $product['selling_price'] : $product['price'];
                    $imageField = !empty($product['main_image']) ? $product['main_image'] : $product['image'];
                    $image_path = 'uploads/products/' . $imageField;
                    if (!file_exists($image_path) || empty($imageField)) {
                        $image_path = 'https://via.placeholder.com/400x400?text=No+Image';
                    }
                ?>
                    <div class="product-card" data-product-id="<?php echo $product['id']; ?>" onclick="viewProduct(<?php echo $product['id']; ?>)">
                        <div class="product-image-wrapper">
                            <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                            <?php if (!$inStock): ?>
                                <span class="product-badge out-of-stock-badge">Out of Stock</span>
                            <?php elseif ($hasDiscount): ?>
                                <span class="product-badge">Sale</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-content">
                            <div class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></div>
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        </div>
                        <div class="product-footer">
                            <div class="price-wrapper">
                                <div class="product-price">₱<?php echo number_format($displayPrice, 2); ?></div>
                                <?php if ($hasDiscount): ?>
                                    <span class="original-price">₱<?php echo number_format($product['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <button class="remove-btn" onclick="removeFavorite(event, <?php echo $product['id']; ?>)" title="Remove from favorites">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <div class="toast" id="toast"></div>

    <!-- Confirmation Modal -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Remove from Favorites</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to remove this product from your favorites?</p>
            </div>
            <div class="modal-footer">
                <button class="modal-btn" onclick="closeModal()">Cancel</button>
                <button class="modal-btn primary" onclick="confirmRemove()">Remove</button>
            </div>
        </div>
    </div>

    <script>
        let pendingRemovalButton = null;
        let pendingRemovalProductId = null;

        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.classList.add('active');
            setTimeout(() => {
                toast.classList.remove('active');
            }, 3000);
        }

        function viewProduct(productId) {
            window.location.href = `product_detail.php?id=${productId}`;
        }

        function openModal() {
            document.getElementById('confirmModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('confirmModal').classList.remove('active');
            pendingRemovalButton = null;
            pendingRemovalProductId = null;
        }

        function removeFavorite(event, productId) {
            event.stopPropagation();
            
            pendingRemovalButton = event.currentTarget;
            pendingRemovalProductId = productId;
            openModal();
        }

        function confirmRemove() {
            if (!pendingRemovalButton || !pendingRemovalProductId) return;

            const button = pendingRemovalButton;
            const productId = pendingRemovalProductId;
            const card = button.closest('.product-card');
            
            closeModal();

            // Disable button and show loading state
            button.disabled = true;
            button.style.opacity = '0.5';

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
                    // Add removing animation
                    card.classList.add('removing');
                    
                    // Wait for animation to complete
                    setTimeout(() => {
                        // Remove the card from DOM
                        card.remove();
                        
                        // Update favorites count
                        const grid = document.getElementById('favoritesGrid');
                        const remainingCards = grid.querySelectorAll('.product-card').length;
                        
                        document.querySelector('.favorites-count').textContent = `${remainingCards} ${remainingCards === 1 ? 'item' : 'items'}`;
                        
                        // Show empty state if no items left
                        if (remainingCards === 0) {
                            location.reload();
                        } else {
                            showToast('Product removed from favorites');
                        }
                    }, 300);
                } else {
                    showToast(data.message || 'Failed to remove favorite');
                    button.disabled = false;
                    button.style.opacity = '1';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.');
                button.disabled = false;
                button.style.opacity = '1';
            });
        }
    </script>
</body>
</html>
