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
    <title>Product Catalog - Bragie's</title>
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
            background: #fafbfc;
            color: var(--pearl);
            overflow-x: hidden;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Enhanced Navigation */
        nav {
            position: fixed;
            top: 0;
            width: 100%;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            padding: 1.5rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04);
        }

        .logo {
            font-family: "Syne", sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            cursor: default;
            user-select: none;
        }

        .nav-hint {
            font-size: 0.875rem;
            color: rgba(15, 23, 42, 0.5);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-hint::before {
            content: '✨';
            font-size: 1.2rem;
        }

        /* Hero Section */
        .hero {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            position: relative;
            overflow: hidden;
            padding: 100px min(5vw, 80px) max(40px, 5vh);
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
            max-width: 1200px;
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
            margin-bottom: clamp(1.5rem, 4vh, 2.5rem);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            animation: fadeInUp 0.8s ease-out 0.2s backwards;
            white-space: nowrap;
        }
        
        .hero-badge:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .hero h1 {
            font-family: "Syne", sans-serif;
            font-size: clamp(2.25rem, 5vw + 1rem, 7rem);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: clamp(1.25rem, 3vh, 2rem);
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
            font-size: clamp(1rem, 1vw + 0.5rem, 1.35rem);
            color: rgba(15, 23, 42, 0.65);
            margin-bottom: clamp(2rem, 5vh, 3.5rem);
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
            font-weight: 300;
            animation: fadeInUp 0.8s ease-out 0.6s backwards;
        }

        .scroll-indicator {
            position: absolute;
            bottom: 3rem;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: rgba(15, 23, 42, 0.4);
            animation: bounce 2s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            50% { transform: translateX(-50%) translateY(10px); }
        }

        /* Categories Section - Improved */
        .categories-section {
            padding: 4rem 5%;
            background: white;
        }

        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            color: var(--lavender);
            margin-bottom: 0.75rem;
            display: inline-block;
            padding: 0.4rem 1.2rem;
            background: rgba(139, 92, 246, 0.08);
            border-radius: 50px;
        }

        .section-title {
            font-family: "Syne", sans-serif;
            font-size: clamp(2rem, 4vw, 3.5rem);
            font-weight: 800;
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
            color: var(--pearl);
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: rgba(15, 23, 42, 0.6);
            max-width: 600px;
            margin: 0 auto;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.25rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .category-card {
            background: #fafbfc;
            border: 2px solid transparent;
            border-radius: 20px;
            padding: 2rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .category-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            opacity: 0;
            transition: opacity 0.35s;
        }

        .category-card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 20px 40px rgba(139, 92, 246, 0.12);
            border-color: rgba(139, 92, 246, 0.2);
        }

        .category-card.selected {
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            border-color: transparent;
            color: white;
            box-shadow: 0 16px 40px rgba(139, 92, 246, 0.3);
            transform: scale(1.05);
        }

        .category-card > * {
            position: relative;
            z-index: 1;
        }

        .category-card h3 {
            font-family: "Syne", sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            letter-spacing: -0.01em;
        }

        .category-card.selected h3,
        .category-card.selected p {
            color: white;
        }

        .category-card p {
            font-size: 0.8rem;
            color: rgba(15, 23, 42, 0.5);
            line-height: 1.4;
        }

        .category-count {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: white;
            color: var(--lavender);
            padding: 0.3rem 0.65rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .category-card.selected .category-count {
            background: rgba(255, 255, 255, 0.25);
            color: white;
            backdrop-filter: blur(10px);
        }

        /* Products Section - Enhanced */
        .products-section {
            padding: 4rem 5%;
            background: #fafbfc;
            min-height: 60vh;
        }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            gap: 1.5rem;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }

        .products-count {
            font-size: 1.05rem;
            color: rgba(15, 23, 42, 0.6);
            font-weight: 500;
        }

        .products-count span {
            font-family: "Syne", sans-serif;
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--pearl);
            margin-right: 0.25rem;
        }

        .view-toggle {
            display: flex;
            gap: 0.5rem;
            background: white;
            padding: 0.4rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .view-btn {
            padding: 0.6rem 1rem;
            background: transparent;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            color: rgba(15, 23, 42, 0.5);
            font-weight: 600;
            font-size: 0.875rem;
        }

        .view-btn.active {
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.25);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .products-grid.compact {
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 1.5rem;
        }

        /* Product Card - Premium Design */
        .product-card {
            background: white;
            border: 1px solid rgba(0, 0, 0, 0.04);
            border-radius: 24px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInItem 0.6s ease forwards;
        }

        @keyframes fadeInItem {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .product-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 24px;
            padding: 2px;
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.4), rgba(230, 62, 123, 0.4));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            transition: opacity 0.4s;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 24px 48px rgba(139, 92, 246, 0.15);
            border-color: rgba(139, 92, 246, 0.15);
        }

        .product-card:hover::after {
            opacity: 1;
        }

        .product-image-wrapper {
            width: 100%;
            aspect-ratio: 1;
            background: linear-gradient(135deg, #f8f9fa 0%, #f0f2f5 100%);
            overflow: hidden;
            position: relative;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .product-card:hover .product-image {
            transform: scale(1.08);
        }

        .product-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(10px);
            color: white;
            padding: 0.4rem 0.9rem;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 10;
        }

        .out-of-stock-badge {
            background: rgba(239, 68, 68, 0.9);
        }

        .product-content {
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-category {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--lavender);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.6rem;
        }

        .product-name {
            font-family: "Syne", sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            color: var(--pearl);
            line-height: 1.3;
            letter-spacing: -0.01em;
        }

        .product-description {
            font-size: 0.9rem;
            color: rgba(15, 23, 42, 0.6);
            margin-bottom: 1.25rem;
            line-height: 1.6;
            flex: 1;
        }

        .product-footer {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            gap: 1rem;
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .price-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .product-price {
            font-family: "Syne", sans-serif;
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--pearl);
            letter-spacing: -0.02em;
        }

        .original-price {
            font-size: 0.95rem;
            color: rgba(15, 23, 42, 0.35);
            text-decoration: line-through;
            font-weight: 500;
        }

        /* Loading Indicator */
        .loading-indicator {
            text-align: center;
            padding: 4rem 2rem;
            display: none;
        }

        .loading-indicator.active {
            display: block;
        }

        .spinner {
            width: 60px;
            height: 60px;
            margin: 0 auto 1.5rem;
            border: 5px solid rgba(139, 92, 246, 0.1);
            border-top-color: var(--lavender);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .loading-indicator p {
            color: rgba(15, 23, 42, 0.5);
            font-size: 1rem;
            font-weight: 500;
        }

        .no-more-products {
            text-align: center;
            padding: 4rem 2rem;
            display: none;
        }

        .no-more-products.active {
            display: block;
        }

        .no-more-products p {
            color: rgba(15, 23, 42, 0.6);
            font-size: 1.05rem;
            font-weight: 500;
        }

        /* Scroll to Top Button */
        .scroll-top {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 24px rgba(139, 92, 246, 0.3);
            transition: all 0.3s;
            z-index: 999;
        }

        .scroll-top.active {
            display: flex;
        }

        .scroll-top:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(139, 92, 246, 0.4);
        }

        .scroll-top svg {
            width: 24px;
            height: 24px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            nav {
                padding: 1.25rem 4%;
            }

            .logo {
                font-size: 2rem;
            }

            .nav-hint {
                display: none;
            }

            .hero {
                padding: 100px 4% 40px;
            }

            .hero-stats {
                gap: 2rem;
            }

            .stat-number {
                font-size: 2rem;
            }

            .categories-section,
            .products-section {
                padding: 3rem 4%;
            }

            .category-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 1rem;
            }

            .category-card {
                padding: 1.5rem 1rem;
            }

            .products-grid,
            .products-grid.compact {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 1rem;
            }

            .product-content {
                padding: 1.25rem;
            }

            .product-name {
                font-size: 1.05rem;
            }

            .product-price {
                font-size: 1.4rem;
            }

            .view-toggle {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Simple Logo Navigation -->
    <nav style="position: fixed; top: 0; width: 100%; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(24px); padding: 2rem 6%; display: flex; justify-content: flex-start; align-items: center; z-index: 1000; border-bottom: 1px solid rgba(0, 0, 0, 0.08);">
        <span style="font-family: 'Syne', sans-serif; font-size: 3rem; font-weight: 800; background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; cursor: default;">Bragie's</span>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <div class="hero-badge">New Collection 2025</div>
            <h1>Discover Our Complete Collection</h1>
            <p>Browse through our curated selection of premium skincare products. Select a category to filter, and scroll to explore more.</p>
        </div>
        
        <div class="scroll-indicator">
            Scroll
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories-section">
        <div class="section-header">
            <div class="section-label">Browse by Category</div>
            <h2 class="section-title">Choose Your Category</h2>
            <p class="section-subtitle">Click on any category to filter products</p>
        </div>
        
        <div class="category-grid">
            <div class="category-card selected" data-category-id="" onclick="selectCategory(this, '')">
                <span class="category-count" id="count-all">0</span>
                <h3>All Products</h3>
                <p>View everything</p>
            </div>
            <?php 
            foreach ($categories as $category): 
            ?>
                <div class="category-card" data-category-id="<?php echo $category['id']; ?>" onclick="selectCategory(this, '<?php echo $category['id']; ?>')">
                    <span class="category-count" id="count-<?php echo $category['id']; ?>">0</span>
                    <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($category['description'] ?? 'Premium products', 0, 30)); ?></p>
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
        
        <div class="products-grid" id="productsGrid">
            <!-- Products will be loaded here -->
        </div>

        <div class="loading-indicator" id="loadingIndicator">
            <div class="spinner"></div>
            <p>Loading more products...</p>
        </div>

        <div class="no-more-products" id="noMoreProducts">
            You've reached the end of our collection
        </div>
    </section>

    <?php include 'customer_components/footer.php'; ?>
    <?php include 'customer_components/auth_modal.php'; ?>

    <script>
        let allProducts = [];
        let filteredProducts = [];
        let selectedCategoryId = '';
        let displayedProducts = 0;
        const productsPerLoad = 12;
        let isLoading = false;

        // Load all products initially
        async function loadAllProducts() {
            try {
                const response = await fetch('api/get_products.php');
                const data = await response.json();
                
                if (data.success) {
                    allProducts = data.products;
                    updateCategoryCounts();
                    filterProducts();
                }
            } catch (error) {
                console.error('Error loading products:', error);
            }
        }

        // Update category counts
        function updateCategoryCounts() {
            document.getElementById('count-all').textContent = allProducts.length;
            
            const categoryCounts = {};
            allProducts.forEach(product => {
                const catId = product.category_id;
                if (catId) {
                    categoryCounts[catId] = (categoryCounts[catId] || 0) + 1;
                }
            });
            
            Object.keys(categoryCounts).forEach(catId => {
                const countEl = document.getElementById('count-' + catId);
                if (countEl) {
                    countEl.textContent = categoryCounts[catId];
                }
            });
        }

        // Select category
        function selectCategory(element, categoryId) {
            document.querySelectorAll('.category-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            element.classList.add('selected');
            selectedCategoryId = categoryId;
            
            filterProducts();
            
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
            
            displayedProducts = 0;
            document.getElementById('productsGrid').innerHTML = '';
            document.getElementById('noMoreProducts').classList.remove('active');
            
            loadMoreProducts();
            updateProductsCount();
        }

        // Load more products (infinite scroll)
        function loadMoreProducts() {
            if (isLoading) return;
            
            const remaining = filteredProducts.length - displayedProducts;
            if (remaining <= 0) {
                document.getElementById('loadingIndicator').classList.remove('active');
                if (displayedProducts > 0) {
                    document.getElementById('noMoreProducts').classList.add('active');
                }
                return;
            }
            
            isLoading = true;
            document.getElementById('loadingIndicator').classList.add('active');
            
            setTimeout(() => {
                const nextBatch = filteredProducts.slice(displayedProducts, displayedProducts + productsPerLoad);
                renderProducts(nextBatch);
                displayedProducts += nextBatch.length;
                isLoading = false;
                document.getElementById('loadingIndicator').classList.remove('active');
                
                if (displayedProducts >= filteredProducts.length) {
                    document.getElementById('noMoreProducts').classList.add('active');
                }
            }, 500);
        }

        // Render products
        function renderProducts(products) {
            const grid = document.getElementById('productsGrid');
            
            products.forEach((product, index) => {
                const inStock = product.stock_quantity > 0;
                const hasDiscount = product.selling_price && parseFloat(product.selling_price) < parseFloat(product.price);
                const displayPrice = hasDiscount ? product.selling_price : product.price;
                const imageUrl = product.main_image ? `uploads/products/${product.main_image}` : 'uploads/products/placeholder.jpg';
                
                const card = document.createElement('div');
                card.className = 'product-card';
                card.style.animationDelay = `${index * 0.05}s`;
                card.onclick = () => viewProduct(product.id);
                
                card.innerHTML = `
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
                        </div>
                    </div>
                `;
                
                grid.appendChild(card);
            });
        }

        // Update products count
        function updateProductsCount() {
            document.getElementById('productsCount').textContent = filteredProducts.length;
        }

        // View product details
        function viewProduct(productId) {
            window.location.href = `product_detail.php?id=${productId}`;
        }

        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Infinite scroll
        window.addEventListener('scroll', () => {
            const scrollPosition = window.innerHeight + window.scrollY;
            const threshold = document.documentElement.scrollHeight - 500;
            
            if (scrollPosition >= threshold && !isLoading) {
                loadMoreProducts();
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            loadAllProducts();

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
    </script>
</body>
</html>
