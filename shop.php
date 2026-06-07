<?php
require_once 'config.php';

// Fetch all categories
$categories_query = "SELECT * FROM categories ORDER BY name ASC";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop All Products - Bragie's</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            /* Light Mode Premium Color System */
            --noir: #FFFFFF;
            --pearl: #0F172A;
            --rose: #E63E7B;
            --lavender: #8B5CF6;
            --mint: #14B8A6;
            --coral: #F97316;
            --sand: #FFF8F0;
            --glass: rgba(0, 0, 0, 0.05);
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.10);
            --shadow-lg: 0 16px 48px rgba(0, 0, 0, 0.14);
            --shadow-xl: 0 24px 64px rgba(0, 0, 0, 0.18);
        }
        
        html {
            scroll-behavior: smooth;
        }
        
        body {
            font-family: "Inter", sans-serif;
            background: var(--noir);
            color: var(--pearl);
            overflow-x: hidden;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        /* Container for better content width control */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 clamp(1rem, 5vw, 6rem);
        }

        /* Hero Section */
        .hero {
            min-height: 60vh;
            min-height: 60dvh;
            display: grid;
            place-items: center;
            position: relative;
            overflow: hidden;
            padding: 120px min(5vw, 80px) max(40px, 5vh);
            background: linear-gradient(180deg, #FFFFFF 0%, #F8FAFC 100%);
        }
        
        /* Animated Background */
        .hero::before {
            content: '';
            position: absolute;
            inset: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 30% 40%, rgba(255, 107, 157, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 70% 60%, rgba(157, 124, 227, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 50% 50%, rgba(94, 234, 212, 0.1) 0%, transparent 50%);
            animation: drift 20s ease-in-out infinite;
            will-change: transform;
        }
        
        @keyframes drift {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(5%, -5%) rotate(5deg); }
            66% { transform: translate(-5%, 5%) rotate(-5deg); }
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
            padding: 0 clamp(1rem, 3vw, 2rem);
            animation: fadeInUp 0.8s ease-out;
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
        
        .hero-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: var(--glass);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(0, 0, 0, 0.08);
            padding: 0.6em 1.5em;
            border-radius: 50px;
            font-size: clamp(0.7rem, 2vw, 0.875rem);
            font-weight: 600;
            color: var(--mint);
            margin-bottom: clamp(1.5rem, 4vh, 2rem);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            animation: fadeInUp 0.8s ease-out 0.2s backwards;
            white-space: nowrap;
        }
        
        .hero h1 {
            font-family: "Syne", sans-serif;
            font-size: clamp(2.5rem, 5vw + 1rem, 5rem);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: clamp(1rem, 3vh, 1.5rem);
            letter-spacing: -0.02em;
            background: linear-gradient(135deg, 
                var(--pearl) 0%, 
                var(--rose) 30%, 
                var(--lavender) 60%, 
                var(--mint) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            background-size: 200% auto;
            animation: shimmer 8s linear infinite, fadeInUp 0.8s ease-out 0.4s backwards;
            word-wrap: break-word;
            hyphens: auto;
            max-width: 100%;
        }
        
        @keyframes shimmer {
            to { background-position: 200% center; }
        }
        
        .hero p {
            font-size: clamp(1rem, 1vw + 0.5rem, 1.2rem);
            color: rgba(15, 23, 42, 0.65);
            margin-bottom: clamp(2rem, 4vh, 2.5rem);
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
            font-weight: 300;
            animation: fadeInUp 0.8s ease-out 0.6s backwards;
        }

        /* Categories Section */
        .categories-section {
            padding: clamp(3rem, 8vh, 5rem) clamp(1.5rem, 5vw, 6rem);
            background: linear-gradient(180deg, #F8FAFC 0%, #FFFFFF 100%);
        }

        .section-header {
            text-align: center;
            margin-bottom: clamp(3rem, 6vh, 4rem);
        }

        .section-label {
            font-size: clamp(0.75rem, 2vw, 0.875rem);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--lavender);
            margin-bottom: 1rem;
        }

        .section-title {
            font-family: "Syne", sans-serif;
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--pearl) 0%, var(--rose) 50%, var(--lavender) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.02em;
        }

        .section-subtitle {
            font-size: clamp(0.95rem, 1.5vw, 1.1rem);
            color: rgba(15, 23, 42, 0.65);
            max-width: 600px;
            margin: 0 auto;
            font-weight: 300;
        }

        /* Category Cards Grid */
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: clamp(1.5rem, 3vw, 2rem);
            margin-bottom: clamp(3rem, 6vh, 5rem);
        }

        .category-card {
            background: white;
            border-radius: 24px;
            padding: 2.5rem 2rem;
            box-shadow: var(--shadow-sm);
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            transform: scaleX(0);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: rgba(139, 92, 246, 0.2);
        }

        .category-card:hover::before {
            transform: scaleX(1);
        }

        .category-card.selected {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.1) 0%, rgba(230, 62, 123, 0.05) 100%);
            border-color: var(--lavender);
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .category-card.selected::before {
            transform: scaleX(1);
        }

        .category-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
            filter: grayscale(100%);
            transition: filter 0.3s ease;
        }

        .category-card:hover .category-icon,
        .category-card.selected .category-icon {
            filter: grayscale(0%);
        }

        .category-card h3 {
            font-family: "Syne", sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--pearl);
        }

        .category-card p {
            font-size: 0.9rem;
            color: rgba(15, 23, 42, 0.6);
            line-height: 1.6;
        }

        .category-count {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            background: var(--glass);
            backdrop-filter: blur(8px);
            padding: 0.4em 0.8em;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--lavender);
        }

        .category-card.selected .category-count {
            background: var(--lavender);
            color: white;
        }

        /* Products Display Section */
        .products-section {
            padding: clamp(3rem, 6vh, 5rem) clamp(1.5rem, 5vw, 6rem);
            background: white;
        }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: clamp(2rem, 4vh, 3rem);
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .products-count {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--pearl);
        }

        .products-count span {
            color: var(--lavender);
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: clamp(1.5rem, 3vw, 2rem);
        }

        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(0, 0, 0, 0.06);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
            border-color: rgba(139, 92, 246, 0.2);
        }

        .product-image-wrapper {
            position: relative;
            width: 100%;
            padding-top: 100%;
            overflow: hidden;
            background: #f8fafc;
        }

        .product-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .product-card:hover .product-image {
            transform: scale(1.05);
        }

        .product-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            color: white;
            padding: 0.4em 0.9em;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .out-of-stock-badge {
            background: rgba(0, 0, 0, 0.7);
        }

        .product-content {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .product-category {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--lavender);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .product-name {
            font-family: "Syne", sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--pearl);
            line-height: 1.3;
        }

        .product-description {
            font-size: 0.875rem;
            color: rgba(15, 23, 42, 0.6);
            margin-bottom: 1rem;
            line-height: 1.6;
            flex: 1;
        }

        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-top: auto;
        }

        .price-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .product-price {
            font-family: "Syne", sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--pearl);
        }

        .original-price {
            font-size: 0.9rem;
            color: rgba(15, 23, 42, 0.4);
            text-decoration: line-through;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .add-to-cart-btn,
        .favorite-btn {
            background: transparent;
            border: 2px solid rgba(139, 92, 246, 0.2);
            border-radius: 12px;
            padding: 0.6rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: var(--lavender);
            font-size: 0.875rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .add-to-cart-btn {
            flex: 1;
            justify-content: center;
        }

        .add-to-cart-btn svg,
        .favorite-btn svg {
            width: 18px;
            height: 18px;
        }

        .add-to-cart-btn:hover {
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            color: white;
            border-color: transparent;
        }

        .favorite-btn {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            background: white;
            color: #64748b;
            border: none;
            border-radius: 50%;
            padding: 0;
            font-family: "Inter", sans-serif;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: visible;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        
        .favorite-btn::before {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: 50%;
            padding: 2px;
            background: linear-gradient(135deg, rgba(230, 62, 123, 0.3) 0%, rgba(139, 92, 246, 0.3) 100%);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            transition: opacity 0.4s ease;
        }
        
        .favorite-btn svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            fill: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            z-index: 1;
            stroke-width: 2.5;
        }
        
        .favorite-btn:hover::before {
            opacity: 1;
        }
        
        .favorite-btn:hover {
            color: var(--rose);
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 8px 20px rgba(230, 62, 123, 0.25);
        }
        
        .favorite-btn:hover svg {
            transform: scale(1.1);
        }
        
        .favorite-btn.active {
            background: linear-gradient(135deg, var(--rose) 0%, #ff6b9d 100%);
            color: white;
            box-shadow: 0 4px 16px rgba(230, 62, 123, 0.4);
        }
        
        .favorite-btn.active::before {
            opacity: 0;
        }
        
        .favorite-btn.active svg {
            fill: currentColor;
            animation: heartBeat 0.6s ease;
        }
        
        .favorite-btn.active:hover {
            background: linear-gradient(135deg, #d63669 0%, #ff5a8f 100%);
            box-shadow: 0 8px 24px rgba(230, 62, 123, 0.5);
        }
        
        .favorite-btn:active {
            transform: translateY(-1px) scale(1.02);
        }
        
        @keyframes heartBeat {
            0%, 100% { transform: scale(1); }
            20% { transform: scale(1.3); }
            40% { transform: scale(1.1); }
            60% { transform: scale(1.25); }
            80% { transform: scale(1.05); }
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: clamp(3rem, 8vh, 5rem) 2rem;
            grid-column: 1 / -1;
        }

        .no-results-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }

        .no-results h3 {
            font-family: "Syne", sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--pearl);
        }

        .no-results p {
            color: rgba(15, 23, 42, 0.6);
            font-size: 1rem;
        }

        /* Loading State */
        .loading {
            text-align: center;
            padding: 3rem;
            font-size: 1.1rem;
            color: rgba(15, 23, 42, 0.6);
            grid-column: 1 / -1;
        }

        /* Floating Elements */
        .floating-element {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.6;
            animation: float 8s ease-in-out infinite;
            will-change: transform;
            pointer-events: none;
        }
        
        .floating-1 {
            width: clamp(200px, 25vw, 300px);
            height: clamp(200px, 25vw, 300px);
            background: var(--rose);
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .floating-2 {
            width: clamp(180px, 22vw, 250px);
            height: clamp(180px, 22vw, 250px);
            background: var(--lavender);
            bottom: 20%;
            right: 10%;
            animation-delay: 2s;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(20px, -20px); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .category-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 1rem;
            }

            .category-card {
                padding: 1.5rem 1rem;
            }

            .category-icon {
                font-size: 2rem;
            }

            .category-card h3 {
                font-size: 1.1rem;
            }

            .category-card p {
                font-size: 0.8rem;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 1rem;
            }

            .product-content {
                padding: 1rem;
            }

            .product-name {
                font-size: 1rem;
            }

            .product-price {
                font-size: 1.2rem;
            }
        }

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow-lg);
            z-index: 10000;
            animation: slideInUp 0.3s ease-out;
            max-width: 400px;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'customer_components/navigation_shop.php'; ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="floating-element floating-1"></div>
        <div class="floating-element floating-2"></div>
        
        <div class="hero-content">
            <div class="hero-badge">Complete Collection 2025</div>
            <h1>Shop All Products</h1>
            <p>Explore our entire range of premium skincare products. Browse by category and find your perfect match.</p>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories-section">
        <div class="section-header">
            <div class="section-label">Browse by Category</div>
            <h2 class="section-title">Find Your Perfect Product</h2>
            <p class="section-subtitle">Select a category to view products or browse all</p>
        </div>
        
        <div class="category-grid" id="categoryGrid">
            <div class="category-card selected" data-category-id="" onclick="selectCategory(this, '')">
                <span class="category-count" id="count-all">0</span>
                <div class="category-icon">🌟</div>
                <h3>All Products</h3>
                <p>View our complete collection</p>
            </div>
            <?php 
            $icons = ['✨', '💧', '🌸', '🍃', '☀️', '🌙', '💎', '🌺', '🧴', '💫'];
            $iconIndex = 0;
            foreach ($categories as $category): 
                $icon = $icons[$iconIndex % count($icons)];
                $iconIndex++;
            ?>
                <div class="category-card" data-category-id="<?php echo $category['id']; ?>" onclick="selectCategory(this, '<?php echo $category['id']; ?>')">
                    <span class="category-count" id="count-<?php echo $category['id']; ?>">0</span>
                    <div class="category-icon"><?php echo $icon; ?></div>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p><?php echo htmlspecialchars($category['description'] ?? 'Premium products'); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section">
        <div class="products-header">
            <div class="products-count">
                Showing <span id="productsCount">0</span> products
            </div>
        </div>
        
        <div id="productsGrid" class="products-grid">
            <div class="loading">Loading products...</div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'customer_components/footer.php'; ?>

    <script>
        let allProducts = [];
        let filteredProducts = [];
        let selectedCategoryId = '';

        // Load products from API
        async function loadProducts() {
            try {
                const response = await fetch('api/get_products.php');
                const data = await response.json();
                
                if (data.success) {
                    allProducts = data.products;
                    updateCategoryCounts();
                    filterProducts();
                } else {
                    showNoResults('Failed to load products');
                }
            } catch (error) {
                console.error('Error loading products:', error);
                showNoResults('Failed to load products');
            }
        }

        // Update category counts
        function updateCategoryCounts() {
            // Count all products
            document.getElementById('count-all').textContent = allProducts.length;
            
            // Count by category
            const categoryCounts = {};
            allProducts.forEach(product => {
                const catId = product.category_id;
                if (catId) {
                    categoryCounts[catId] = (categoryCounts[catId] || 0) + 1;
                }
            });
            
            // Update counts in UI
            Object.keys(categoryCounts).forEach(catId => {
                const countEl = document.getElementById('count-' + catId);
                if (countEl) {
                    countEl.textContent = categoryCounts[catId];
                }
            });
        }

        // Select category
        function selectCategory(element, categoryId) {
            // Remove selected class from all cards
            document.querySelectorAll('.category-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            element.classList.add('selected');
            
            // Update selected category
            selectedCategoryId = categoryId;
            
            // Filter products
            filterProducts();
            
            // Scroll to products
            document.querySelector('.products-section').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }

        // Filter products based on selected category
        function filterProducts() {
            if (selectedCategoryId === '') {
                filteredProducts = [...allProducts];
            } else {
                filteredProducts = allProducts.filter(product => 
                    product.category_id && product.category_id.toString() === selectedCategoryId
                );
            }
            
            renderProducts();
            updateProductsCount();
        }

        // Render products
        function renderProducts() {
            const grid = document.getElementById('productsGrid');
            
            if (filteredProducts.length === 0) {
                showNoResults('No products found in this category');
                return;
            }
            
            grid.innerHTML = filteredProducts.map(product => {
                const inStock = product.stock_quantity > 0;
                const hasDiscount = product.selling_price && parseFloat(product.selling_price) < parseFloat(product.price);
                const displayPrice = hasDiscount ? product.selling_price : product.price;
                const imageUrl = product.main_image ? `uploads/products/${product.main_image}` : 'uploads/products/placeholder.jpg';
                
                return `
                    <div class="product-card" onclick="viewProduct(${product.id})">
                        <div class="product-image-wrapper">
                            <img src="${imageUrl}" alt="${escapeHtml(product.name)}" class="product-image" onerror="this.src='uploads/products/placeholder.jpg'">
                            ${!inStock ? '<span class="product-badge out-of-stock-badge">Out of Stock</span>' : ''}
                            ${hasDiscount && inStock ? '<span class="product-badge">Sale</span>' : ''}
                        </div>
                        <div class="product-content">
                            <div class="product-category">${product.brand ? escapeHtml(product.brand) : escapeHtml(product.category_name || 'Uncategorized')}</div>
                            <h3 class="product-name">${escapeHtml(product.name)}</h3>
                            ${product.description ? `<p class="product-description">${escapeHtml(product.description.substring(0, 80))}${product.description.length > 80 ? '...' : ''}</p>` : ''}
                            <div class="product-footer">
                                <div class="price-wrapper">
                                    <div class="product-price">₱${parseFloat(displayPrice).toFixed(2)}</div>
                                    ${hasDiscount ? `<span class="original-price">₱${parseFloat(product.price).toFixed(2)}</span>` : ''}
                                </div>
                                <div class="action-buttons">
                                    <button class="favorite-btn" onclick="toggleFavorite(event, ${product.id})" title="Add to Favorites">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Show no results message
        function showNoResults(message = 'No products found') {
            const grid = document.getElementById('productsGrid');
            grid.innerHTML = `
                <div class="no-results">
                    <div class="no-results-icon">🔍</div>
                    <h3>No Products Found</h3>
                    <p>${message}</p>
                </div>
            `;
        }

        // Update products count
        function updateProductsCount() {
            const count = filteredProducts.length;
            document.getElementById('productsCount').textContent = count;
        }

        // Add to cart function
        function addToCart(event, productId) {
            event.stopPropagation();
            
            fetch('api/cart_add.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, quantity: 1 })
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
        
        // Toggle favorite function
        function toggleFavorite(event, productId) {
            event.stopPropagation();
            const btn = event.currentTarget;
            
            fetch('api/favorites_toggle.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (data.is_favorite) {
                        btn.classList.add('active');
                    } else {
                        btn.classList.remove('active');
                    }
                    showToast(data.message, 'Success');
                } else {
                    if (data.require_auth) {
                        showToast(data.message, 'Login Required');
                    } else {
                        showToast(data.message, 'Error');
                    }
                }
            })
            .catch(err => {
                showToast('Failed to update favorites', 'Error');
            });
        }

        // View product details
        function viewProduct(productId) {
            window.location.href = `product_detail.php?id=${productId}`;
        }

        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Show toast notification
        function showToast(message, title = '') {
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `
                ${title ? `<strong>${title}</strong><br>` : ''}
                ${message}
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideInUp 0.3s ease-out reverse';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            loadProducts();

            // Show welcome toast if user just logged in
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

        // Parallax effect on scroll
        let ticking = false;
        
        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    const scrolled = window.pageYOffset;
                    const floatingElements = document.querySelectorAll('.floating-element');
                    
                    floatingElements.forEach((el, index) => {
                        const speed = 0.5 + (index * 0.2);
                        el.style.transform = `translateY(${scrolled * speed}px)`;
                    });
                    
                    ticking = false;
                });
                
                ticking = true;
            }
        });

        // Scroll animations with Intersection Observer
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0) scale(1)';
                }
            });
        }, observerOptions);
        
        // Observe category cards
        document.querySelectorAll('.category-card').forEach((el, index) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(40px) scale(0.95)';
            el.style.transition = 'all 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
            el.style.transitionDelay = `${index * 0.05}s`;
            observer.observe(el);
        });
    </script>

    <!-- Auth Modal -->
    <?php include 'customer_components/auth_modal.php'; ?>
</body>
</html>
