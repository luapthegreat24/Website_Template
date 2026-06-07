<?php
session_start();
require_once 'config.php';

// Fetch all categories
$categories_query = "SELECT * FROM categories ORDER BY name ASC";
$categories_result = $conn->query($categories_query);
$categories = [];
while ($row = $categories_result->fetch_assoc()) {
    $categories[] = $row;
}

// Fetch all unique brands
$brands_query = "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' ORDER BY brand ASC";
$brands_result = $conn->query($brands_query);
$brands = [];
while ($row = $brands_result->fetch_assoc()) {
    if (!empty($row['brand'])) {
        $brands[] = $row['brand'];
    }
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
            --pearl: #000000;
            --rose: #000000;
            --lavender: #000000;
            --mint: #000000;
            --coral: #000000;
            --sand: #FFFFFF;
            --glass: rgba(0, 0, 0, 0.08);
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.12);
            --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.16);
            --shadow-lg: 0 16px 48px rgba(0, 0, 0, 0.20);
            --shadow-xl: 0 24px 64px rgba(0, 0, 0, 0.25);
        }
        
        html {
            scroll-behavior: smooth;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #333333;
            border-radius: 6px;
            transition: background 0.3s ease;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #000000;
        }
        
        body {
            font-family: "Inter", sans-serif;
            background: #ffffff;
            color: var(--pearl);
            overflow-x: hidden;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* Page fade-in transition */
        body.page-visible {
            animation: pageIn 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
        }

        @keyframes pageIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Hero Section */
        .hero {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            position: relative;
            overflow: hidden;
            padding: 120px min(5vw, 80px) 60px;
        }
        
        /* Animated Background */
        .hero::before {
            content: '';
            position: absolute;
            inset: -50%;
            width: 200%;
            height: 200%;
            background: transparent;
            animation: drift 25s ease-in-out infinite;
            will-change: transform;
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

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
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
            background: #f0f0f0;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 2px solid #000000;
            padding: 0.6em 1.5em;
            border-radius: 2px;
            font-size: clamp(0.7rem, 2vw, 0.875rem);
            font-weight: 600;
            color: #000000;
            margin-bottom: clamp(1.5rem, 4vh, 2.5rem);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            animation: fadeInUp 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.5s backwards;
            white-space: nowrap;
        }
        
        .hero-badge:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            background: #000000;
            color: #ffffff;
        }
        
        .hero h1 {
            font-family: "Syne", sans-serif;
            font-size: clamp(2.25rem, 5vw + 1rem, 7rem);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: clamp(1.25rem, 3vh, 2rem);
            letter-spacing: -0.02em;
            color: #000000;
            animation: fadeInUp 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.7s backwards;
            word-wrap: break-word;
            hyphens: auto;
            max-width: 100%;
        }
        
        @keyframes shimmer {
            to { background-position: 200% center; }
        }
        
        .hero p {
            font-size: clamp(1rem, 1vw + 0.5rem, 1.35rem);
            color: #333333;
            margin-bottom: clamp(2rem, 5vh, 3.5rem);
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
            font-weight: 300;
            animation: fadeInUp 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.9s backwards;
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
            color: #666666;
            animation: fadeInUp 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 1.1s backwards, bounce 2s ease-in-out 1.9s infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            50% { transform: translateX(-50%) translateY(10px); }
        }

        /* Section Reveal Animation */
        .section-reveal {
            opacity: 0;
            transform: translateY(40px) translateZ(0);
            transition: opacity 1s cubic-bezier(0.16, 1, 0.3, 1), 
                        transform 1s cubic-bezier(0.16, 1, 0.3, 1);
            backface-visibility: hidden;
        }

        .section-reveal.revealed {
            opacity: 1;
            transform: translateY(0) translateZ(0);
        }

        /* Categories Section */
        .categories-section {
            padding: 4rem 6%;
            background: #ffffff;
        }

        .filters-container {
            max-width: 1200px;
            margin: 0 auto;
            background: #ffffff;
            border: none;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .filter-section-header {
            padding: 2rem;
            border-bottom: 2px solid #000000;
            background: #000000;
            color: white;
        }

        .filter-section-header h2 {
            font-family: "Syne", sans-serif;
            font-size: 1.5rem;
            font-weight: 800;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .filter-section-header h2::before {
            content: '';
            width: 5px;
            height: 32px;
            background: white;
        }

        .filter-section-divider {
            height: 2px;
            background: #000000;
        }

        /* Minimal Accordion-style Filter */
        .filters-container {
            max-width: 100%;
            background: #ffffff;
            border-bottom: 2px solid #000000;
            overflow: visible;
        }

        .filter-section-header {
            padding: 1.5rem 0;
            background: transparent;
            color: #000000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s ease;
            user-select: none;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .filter-section-header:hover {
            opacity: 0.7;
        }

        .filter-section-header h2 {
            font-size: 0.9rem;
            font-weight: 700;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: rgba(0, 0, 0, 0.8);
        }

        .filter-toggle {
            font-size: 1.25rem;
            transition: transform 0.3s ease;
            color: rgba(0, 0, 0, 0.4);
        }

        .filter-toggle.active {
            transform: rotate(180deg);
        }

        .filters-wrapper {
            max-height: 800px;
            overflow: hidden;
            transition: max-height 0.4s ease, opacity 0.4s ease;
            opacity: 1;
        }

        .filters-wrapper.collapsed {
            max-height: 0;
            opacity: 0;
        }

        .filter-subsection {
            padding: 2rem 0 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        .filter-subsection:last-child {
            border-bottom: none;
        }

        .filter-subsection-title {
            font-family: "Inter", sans-serif;
            font-size: 0.8rem;
            font-weight: 700;
            color: rgba(0, 0, 0, 0.7);
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        .category-grid {
            display: flex;
            gap: 0.8rem;
            overflow-x: auto;
            overflow-y: visible;
            scroll-behavior: smooth;
            padding-bottom: 0.5rem;
            -webkit-overflow-scrolling: touch;
        }

        .category-grid::-webkit-scrollbar {
            height: 4px;
        }

        .category-grid::-webkit-scrollbar-track {
            background: #f0f0f0;
            border-radius: 10px;
        }

        .category-grid::-webkit-scrollbar-thumb {
            background: #d0d0d0;
            border-radius: 10px;
        }

        .category-grid::-webkit-scrollbar-thumb:hover {
            background: #999999;
        }

        .section-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            color: #000000;
            margin-bottom: 0.75rem;
            display: inline-block;
            padding: 0.4rem 1.2rem;
            background: #f5f5f5;
            border: 2px solid #000000;
            border-radius: 0px;
        }

        .section-subtitle {
            display: none;
        }

        .category-card {
            background: #ffffff;
            border: 2px solid #e0e0e0;
            border-radius: 0px;
            padding: 0.9rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: visible;
            transform: translateZ(0);
            backface-visibility: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 80px;
            flex-shrink: 0;
            min-width: 100px;
            z-index: 20;
        }

        .category-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: #000000;
            opacity: 0;
            transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            z-index: 0;
        }

        .category-card:hover {
            transform: translateY(-4px) translateZ(0);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
            border-color: #000000;
            background: #f8f8f8;
            z-index: 30;
        }

        .category-card:active {
            transform: translateY(-1px) scale(0.98);
        }

        .category-card.selected {
            background: #000000;
            border-color: #000000;
            color: white;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.25);
            transform: scale(1.01) translateZ(0);
            animation: selectionPulse 0.5s ease-out;
        }

        @keyframes selectionPulse {
            0% { transform: scale(1.01); box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35); }
            50% { transform: scale(1.02); box-shadow: 0 16px 32px rgba(0, 0, 0, 0.40); }
            100% { transform: scale(1.01); box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35); }
        }

        .category-card.selected::before {
            opacity: 0.05;
        }

        .category-card > * {
            position: relative;
            z-index: 1;
        }

        .category-card h3 {
            font-family: "Inter", sans-serif;
            font-size: 0.85rem;
            font-weight: 500;
            margin: 0;
        }

        .category-card p {
            display: none;
        }

        .category-count {
            display: none;
        }

        .clear-filters {
            padding: 0.85rem 1.5rem;
            background: #000000;
            border: 1px solid #000000;
            cursor: pointer;
            font-family: "Inter", sans-serif;
            font-weight: 600;
            font-size: 0.85rem;
            color: #ffffff;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .clear-filters:hover {
            background: #ffffff;
            color: #000000;
            border-color: #000000;
        }

        .clear-filters.disabled {
            opacity: 1;
            cursor: not-allowed;
            background: #000000;
            color: #ffffff;
        }

        /* Filter Chips */
        .filter-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            min-height: 1.5rem;
        }

        .filter-chip {
            background: #000000;
            color: white;
            padding: 0.35rem 0.8rem;
            border-radius: 2px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            animation: chipSlideIn 0.3s ease-out;
        }

        @keyframes chipSlideIn {
            from {
                opacity: 0;
                transform: translateY(-10px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .filter-chip .remove-chip {
            cursor: pointer;
            font-weight: 800;
            font-size: 0.95rem;
            line-height: 1;
            opacity: 0.7;
            transition: opacity 0.2s;
            padding: 0 0.2rem;
        }

        .filter-chip .remove-chip:hover {
            opacity: 1;
        }

        /* Brand Filter Search */
        .brand-search {
            margin-bottom: 0.8rem;
        }

        .search-input {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 0px;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            background: white;
        }

        .search-input:focus {
            outline: none;
            border-color: #000000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.10);
        }

        .search-input::placeholder {
            color: #999999;
        }

        .brand-grid {
            display: flex;
            gap: 0.8rem;
            overflow-x: auto;
            overflow-y: visible;
            scroll-behavior: smooth;
            padding-bottom: 0.5rem;
            -webkit-overflow-scrolling: touch;
        }

        .brand-grid::-webkit-scrollbar {
            height: 4px;
        }

        .brand-grid::-webkit-scrollbar-track {
            background: #f0f0f0;
            border-radius: 10px;
        }

        .brand-grid::-webkit-scrollbar-thumb {
            background: #d0d0d0;
            border-radius: 10px;
        }

        .brand-grid::-webkit-scrollbar-thumb:hover {
            background: #999999;
        }

        /* Filter Status */
        .filter-status {
            font-size: 0.85rem;
            color: #555555;
        }

        .filter-status.active {
            display: block;
        }

        .filter-status strong {
            color: #000000;
            font-weight: 700;
        }

        .brand-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 0px;
            padding: 0.8rem 0.8rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 70px;
            user-select: none;
            overflow: visible;
            flex-shrink: 0;
            min-width: 110px;
            z-index: 20;
        }

        .brand-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle, rgba(0, 0, 0, 0.08) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .brand-card:hover {
            transform: translateY(-4px) translateZ(0);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
            border-color: #000000;
            background: #fafafa;
            z-index: 30;
        }

        .brand-card:hover::before {
            opacity: 1;
        }

        .brand-card:active {
            transform: translateY(-1px) scale(0.98);
        }

        .brand-card.selected {
            background: #000000;
            border-color: #000000;
            color: white;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.25);
            animation: brandSelectPulse 0.4s ease-out;
        }

        @keyframes brandSelectPulse {
            0% { transform: scale(1.03); box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35); }
            50% { transform: scale(1.02); box-shadow: 0 14px 30px rgba(0, 0, 0, 0.38); }
            100% { transform: scale(1); box-shadow: 0 12px 24px rgba(0, 0, 0, 0.30); }
        }

        .brand-card h4 {
            font-family: "Syne", sans-serif;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
            letter-spacing: -0.01em;
        }

        .brand-card p {
            font-size: 0.7rem;
            color: #666666;
            margin: 0;
            display: none;
        }

        .brand-card.selected p {
            color: rgba(255, 255, 255, 0.85);
        }

        /* Filter Status */
        .filter-status {
            max-width: 1400px;
            margin: 1.5rem auto 2rem;
            padding: 1rem;
            background: white;
            border-left: 4px solid #000000;
            font-size: 0.95rem;
            color: #555555;
            display: none;
        }

        .filter-status.active {
            display: block;
        }

        .filter-status strong {
            color: #000000;
            font-weight: 700;
        }

        /* Products Section - Enhanced */
        .products-section {
            padding: 5rem 5% 4rem;
            background: #ffffff;
            min-height: 60vh;
        }

        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            flex-wrap: wrap;
            gap: 1.5rem;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .products-count {
            font-size: 0.9rem;
            color: rgba(0, 0, 0, 0.5);
            font-weight: 500;
        }

        .products-count span {
            font-family: "Syne", sans-serif;
            font-weight: 700;
            font-size: 1.25rem;
            color: #000000;
            margin-right: 0.5rem;
        }

        .view-toggle {
            display: flex;
            gap: 0.5rem;
            background: transparent;
            padding: 0;
            border: none;
        }

        .view-btn {
            padding: 0.5rem 0.75rem;
            background: transparent;
            border: 1px solid rgba(0, 0, 0, 0.15);
            cursor: pointer;
            transition: all 0.3s;
            color: rgba(0, 0, 0, 0.5);
            font-weight: 500;
            font-size: 0.85rem;
        }

        .view-btn.active {
            background: #000000;
            color: white;
            border-color: #000000;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 3rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .products-grid.compact {
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 2rem 1.5rem;
        }

        .product-card {
            background: white;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            display: flex;
            flex-direction: column;
            padding-bottom: 1.5rem;
        }

        .product-card:hover {
            border-color: #000000;
        }

        .product-image-wrapper {
            width: 100%;
            aspect-ratio: 1;
            background: #f5f5f5;
            overflow: hidden;
            position: relative;
            margin-bottom: 1rem;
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

        .product-badge {
            position: absolute;
            top: 0.75rem;
            left: 0.75rem;
            background: #000000;
            color: white;
            padding: 0.35rem 0.75rem;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            z-index: 10;
        }

        .out-of-stock-badge {
            background: rgba(0, 0, 0, 0.8);
        }

        .product-content {
            padding: 0 1rem;
            display: flex;
            flex-direction: column;
            flex: 1;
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
            letter-spacing: -0.02em;
        }

        .product-description {
            font-size: 0.85rem;
            color: rgba(0, 0, 0, 0.6);
            margin-bottom: 1rem;
            line-height: 1.5;
            flex: 1;
        }

        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-top: auto;
            padding-top: 1rem;
            border-top: 2px solid #000000;
        }

        .price-wrapper {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .product-price {
            font-family: "Syne", sans-serif;
            font-size: 1.15rem;
            font-weight: 800;
            color: #000000;
            letter-spacing: -0.02em;
        }

        .original-price {
            font-size: 0.95rem;
            color: #999999;
            text-decoration: line-through;
            font-weight: 500;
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

        /* Scroll to Top Button */
        .scroll-top {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 48px;
            height: 48px;
            background: #000000;
            color: white;
            border: none;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            transition: opacity 0.3s ease;
            z-index: 999;
            opacity: 0;
        }

        .scroll-top.active {
            display: flex;
            opacity: 1;
        }

        .scroll-top:hover {
            opacity: 0.8;
        }

        .scroll-top svg {
            width: 20px;
            height: 20px;
        }

        /* Loading Indicator */
        .loading-indicator {
            text-align: center;
            padding: 3rem 2rem;
            display: none;
        }

        .loading-indicator.active {
            display: block;
        }

        .spinner {
            width: 40px;
            height: 40px;
            margin: 0 auto 1rem;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-top-color: #000000;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .loading-indicator p {
            color: rgba(0, 0, 0, 0.5);
            font-size: 0.9rem;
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
            font-family: "Syne", sans-serif;
            color: #999999;
            font-size: 1.05rem;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        /* Scroll to Top Button */
        .scroll-top {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 56px;
            height: 56px;
            background: #000000;
            color: white;
            border: none;
            border-radius: 0px;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
            transition: all 0.3s;
            z-index: 999;
        }

        .scroll-top.active {
            display: flex;
        }

        .scroll-top:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
        }

        .scroll-top svg {
            width: 24px;
            height: 24px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            nav {
                padding: 1.5rem 4% !important;
                border-bottom: 2px solid #000000;
            }

            .logo {
                font-size: 2.75rem !important;
            }

            .hero {
                padding: 140px 4% 50px;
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

            .filters-container {
                border: 1px solid rgba(0, 0, 0, 0.1);
            }

            .filter-section-header {
                padding: 1.5rem;
            }

            .filter-section-header {
                padding: 0.9rem 1.5rem;
            }

            .filter-section-header h2 {
                font-size: 0.95rem;
            }

            .filter-subsection {
                padding: 1rem 1.2rem;
            }

            .filter-subsection-title {
                font-size: 0.8rem;
                margin-bottom: 0.7rem;
            }

            .category-grid {
                gap: 0.6rem;
            }

            .category-card {
                padding: 0.7rem 0.8rem;
                min-height: 70px;
                min-width: 85px;
                border: 1px solid rgba(0, 0, 0, 0.1);
            }

            .category-card:hover {
                border-color: #000000;
            }

            .category-card.selected {
                border-color: #000000;
            }

            .category-card h3 {
                font-size: 0.8rem;
            }

            .brand-grid {
                gap: 0.6rem;
            }

            .brand-card {
                min-height: 65px;
                padding: 0.7rem;
                min-width: 95px;
                border: 1px solid rgba(0, 0, 0, 0.1);
            }

            .brand-card:hover {
                border-color: #000000;
            }

            .brand-card.selected {
                border-color: #000000;
            }

            .brand-card h4 {
                font-size: 0.8rem;
            }

            .search-input {
                padding: 0.6rem 0.9rem;
                font-size: 0.85rem;
                border: 1px solid rgba(0, 0, 0, 0.1);
            }

            .search-input:focus {
                border-color: #000000;
            }

            .clear-filters {
                padding: 0.45rem 0.9rem;
                font-size: 0.7rem;
            }

            .filter-chip {
                padding: 0.3rem 0.6rem;
                font-size: 0.7rem;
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
                font-size: 1rem;
            }

            .product-description {
                display: none;
            }

            .view-toggle {
                display: none;
            }
        }

        /* Splash Screen */
        .splash-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 1;
            transition: opacity 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            pointer-events: auto;
        }

        .splash-screen.fade-out {
            opacity: 0;
            pointer-events: none;
        }

        .splash-content {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2rem;
            animation: splashFadeIn 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) 0.3s backwards;
        }

        @keyframes splashFadeIn {
            from {
                opacity: 0;
                transform: translateY(20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .splash-logo {
            font-family: "Syne", sans-serif;
            font-size: clamp(3rem, 8vw, 5rem);
            font-weight: 800;
            color: #000000;
            letter-spacing: -0.03em;
            margin: 0;
            line-height: 1.1;
        }

        .splash-subtitle {
            font-family: "Inter", sans-serif;
            font-size: clamp(0.9rem, 2vw, 1.1rem);
            color: #666666;
            font-weight: 300;
            letter-spacing: 0.05em;
            margin: 0;
            text-transform: uppercase;
        }

        .splash-loader {
            width: 40px;
            height: 2px;
            background: linear-gradient(90deg, #000000, transparent);
            border-radius: 10px;
            animation: splashLoad 1.5s ease-in-out infinite;
            margin-top: 1rem;
        }

        @keyframes splashLoad {
            0% {
                opacity: 0.3;
                width: 40px;
            }
            50% {
                opacity: 1;
                width: 60px;
            }
            100% {
                opacity: 0.3;
                width: 40px;
            }
        }
    </style>
</head>
<body>
    <!-- Splash Screen -->
    <div class="splash-screen" id="splashScreen">
        <div class="splash-content">
            <h1 class="splash-logo">Bragie's</h1>
            <p class="splash-subtitle">Discover Premium Skincare</p>
            <div class="splash-loader"></div>
        </div>
    </div>

    <!-- Include Navbar Component -->
    <?php include 'customer_components/navbar.php'; ?>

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

    <!-- Unified Filters Container -->
    <section class="categories-section">
        <div class="filters-container">
            <!-- Collapsible Header -->
            <div class="filter-section-header" onclick="toggleFilters()">
                <h2>Filters</h2>
                <div class="filter-toggle" id="filterToggle">▼</div>
            </div>

            <!-- Collapsible Content -->
            <div class="filters-wrapper collapsed" id="filtersWrapper">
                <!-- Categories Subsection -->
                <div class="filter-subsection">
                    <div class="filter-subsection-title">Categories</div>
                    <div class="category-grid">
                        <div class="category-card selected" data-category-id="" onclick="selectCategory(this, '')">
                            <span class="category-count" id="count-all">0</span>
                            <h3>All</h3>
                        </div>
                        <?php 
                        foreach ($categories as $category): 
                        ?>
                            <div class="category-card" data-category-id="<?php echo $category['id']; ?>" onclick="selectCategory(this, '<?php echo $category['id']; ?>')">
                                <span class="category-count" id="count-<?php echo $category['id']; ?>">0</span>
                                <h3><?php echo htmlspecialchars(substr($category['name'], 0, 12)); ?></h3>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Brands Subsection -->
                <div class="filter-subsection">
                    <div class="filter-subsection-title">Brands</div>
                    
                    <div class="brand-search">
                        <input 
                            type="text" 
                            id="brandSearchInput" 
                            class="search-input" 
                            placeholder="Search..."
                            onkeyup="searchBrands(this.value)"
                        >
                    </div>

                    <div class="brand-grid" id="brandGrid">
                        <!-- Brands will be loaded here -->
                    </div>
                </div>

                <!-- Filter Chips & Actions -->
                <div class="filter-subsection" style="background: transparent; padding: 0.8rem 1.5rem;">
                    <div class="filter-chips" id="filterChips"></div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: 0.8rem; padding-top: 0.8rem; border-top: 1px solid #e0e0e0;">
                        <div class="filter-status" id="filterStatus" style="flex: 1; font-size: 0.8rem;">
                            <span id="activeFiltersText"></span>
                        </div>
                        <button class="clear-filters disabled" id="clearFiltersBtn" onclick="clearAllFilters()">Clear</button>
                    </div>
                </div>
            </div>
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

    <!-- Scroll to Top Button -->
    <button class="scroll-top" id="scrollTopBtn" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 19V5M5 12l7-7 7 7"/>
        </svg>
    </button>

    <script>
        // Splash Screen Handler
        function initializeSplashScreen() {
            const splashScreen = document.getElementById('splashScreen');
            const sessionKey = 'bragie_session_loaded';
            const isFirstLoadInSession = !sessionStorage.getItem(sessionKey);
            
            // Mark that we've loaded the page in this session
            sessionStorage.setItem(sessionKey, 'true');
            
            if (isFirstLoadInSession) {
                // First load in this session, show splash and then fade out
                
                // Auto-dismiss splash after 2.5 seconds
                setTimeout(() => {
                    splashScreen.classList.add('fade-out');
                    // Fade in main content while splash is fading out
                    document.body.classList.add('page-visible');
                    // Remove splash from DOM after fade completes
                    setTimeout(() => {
                        splashScreen.style.display = 'none';
                    }, 800);
                }, 2500);
            } else {
                // Redirect or reload within same session, hide splash immediately
                splashScreen.style.display = 'none';
                document.body.classList.add('page-visible');
            }
        }

        // Initialize splash screen on page load
        document.addEventListener('DOMContentLoaded', initializeSplashScreen);

        let allProducts = [];
        let filteredProducts = [];
        let selectedCategoryId = '';
        let selectedBrands = new Set();
        let displayedProducts = 0;
        const productsPerLoad = 12;
        let isLoading = false;
        let filtersCollapsed = false;

        // Toggle filters collapse/expand
        function toggleFilters() {
            const wrapper = document.getElementById('filtersWrapper');
            const toggle = document.getElementById('filterToggle');
            filtersCollapsed = !filtersCollapsed;
            
            if (filtersCollapsed) {
                wrapper.classList.add('collapsed');
                toggle.classList.remove('active');
            } else {
                wrapper.classList.remove('collapsed');
                toggle.classList.add('active');
            }
        }

        // Load all products initially
        async function loadAllProducts() {
            try {
                const response = await fetch('api/get_products.php');
                const data = await response.json();
                
                console.log('Products loaded:', data.products.length);
                console.log('Sample product:', data.products[0]);
                console.log('Favorites in data:', data.products.filter(p => p.is_favorite == 1).length);
                
                if (data.success) {
                    allProducts = data.products;
                    updateCategoryCounts();
                    initializeBrandFilter();
                    filterProducts();
                }
            } catch (error) {
                console.error('Error loading products:', error);
            }
        }

        // Initialize brand filter
        function initializeBrandFilter() {
            const brandCounts = {};
            const brandGrid = document.getElementById('brandGrid');
            
            window.allBrandCounts = {};
            
            allProducts.forEach(product => {
                if (product.brand) {
                    brandCounts[product.brand] = (brandCounts[product.brand] || 0) + 1;
                }
            });

            window.allBrandCounts = brandCounts;
            const sortedBrands = Object.keys(brandCounts).sort();
            window.allBrands = sortedBrands;
            
            sortedBrands.forEach(brand => {
                const card = document.createElement('div');
                card.className = 'brand-card';
                card.dataset.brand = brand;
                card.dataset.searchName = brand.toLowerCase();
                card.onclick = () => selectBrand(card, brand);
                card.innerHTML = `
                    <h4>${escapeHtml(brand)}</h4>
                    <p><span class="brand-count-${brand}">${brandCounts[brand]}</span> products</p>
                `;
                brandGrid.appendChild(card);
            });
        }

        // Search brands
        function searchBrands(query) {
            const normalizedQuery = query.toLowerCase().trim();
            const brandCards = document.querySelectorAll('.brand-card');
            let visibleCount = 0;
            
            brandCards.forEach(card => {
                const brandName = card.dataset.searchName;
                const matches = brandName.includes(normalizedQuery);
                
                if (matches) {
                    card.style.display = '';
                    card.style.animation = 'fadeInItem 0.3s ease-out';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            
            const brandGrid = document.getElementById('brandGrid');
            if (visibleCount === 0 && query.length > 0) {
                if (!document.getElementById('noResults')) {
                    const noResults = document.createElement('div');
                    noResults.id = 'noResults';
                    noResults.style.cssText = 'grid-column: 1/-1; text-align: center; padding: 2rem; color: #999; font-size: 0.95rem;';
                    noResults.textContent = `No brands found matching "${query}"`;
                    brandGrid.appendChild(noResults);
                }
            } else {
                const noResults = document.getElementById('noResults');
                if (noResults) noResults.remove();
            }
        }

        // Update filter chips
        function updateFilterChips() {
            const chipsContainer = document.getElementById('filterChips');
            chipsContainer.innerHTML = '';
            
            if (selectedCategoryId !== '') {
                const catCard = document.querySelector(`.category-card[data-category-id="${selectedCategoryId}"]`);
                if (catCard) {
                    const categoryName = catCard.querySelector('h3').textContent;
                    const chip = document.createElement('div');
                    chip.className = 'filter-chip';
                    chip.innerHTML = `
                        Category: <strong>${escapeHtml(categoryName)}</strong>
                        <span class="remove-chip" onclick="clearCategoryFilter()">✕</span>
                    `;
                    chipsContainer.appendChild(chip);
                }
            }
            
            selectedBrands.forEach(brand => {
                const chip = document.createElement('div');
                chip.className = 'filter-chip';
                chip.innerHTML = `
                    ${escapeHtml(brand)}
                    <span class="remove-chip" onclick="removeBrandFilter('${brand.replace(/'/g, "\\'")}')">✕</span>
                `;
                chipsContainer.appendChild(chip);
            });
        }

        // Remove single brand filter
        function removeBrandFilter(brand) {
            selectedBrands.delete(brand);
            const brandCard = document.querySelector(`[data-brand="${brand}"]`);
            if (brandCard) {
                brandCard.classList.remove('selected');
            }
            updateClearFilterButton();
            updateFilterStatus();
            updateFilterChips();
            filterProducts();
        }

        // Clear only category filter
        function clearCategoryFilter() {
            selectedCategoryId = '';
            document.querySelectorAll('.category-card').forEach(card => {
                if (card.dataset.categoryId === '') {
                    card.classList.add('selected');
                } else {
                    card.classList.remove('selected');
                }
            });
            updateClearFilterButton();
            updateFilterStatus();
            updateFilterChips();
            filterProducts();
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

        // Select category with optimized animations
        function selectCategory(element, categoryId) {
            // Smooth transition for category cards
            document.querySelectorAll('.category-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            element.classList.add('selected');
            selectedCategoryId = categoryId;
            
            // Smooth fade out before filtering
            const grid = document.getElementById('productsGrid');
            grid.style.opacity = '0';
            grid.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                filterProducts();
                grid.style.opacity = '1';
                grid.style.transform = 'translateY(0)';
            }, 200);
            
            // Smooth scroll with offset for fixed navbar
            const productsSection = document.querySelector('.products-section');
            const navHeight = document.querySelector('nav').offsetHeight;
            const targetPosition = productsSection.offsetTop - navHeight - 20;
            
            window.scrollTo({ 
                top: targetPosition,
                behavior: 'smooth'
            });
        }

        // Select brand
        function selectBrand(element, brand) {
            element.classList.toggle('selected');
            
            if (selectedBrands.has(brand)) {
                selectedBrands.delete(brand);
            } else {
                selectedBrands.add(brand);
            }
            
            updateClearFilterButton();
            updateFilterStatus();
            updateFilterChips();
            
            // Smooth fade out before filtering
            const grid = document.getElementById('productsGrid');
            grid.style.opacity = '0';
            grid.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                filterProducts();
                grid.style.opacity = '1';
                grid.style.transform = 'translateY(0)';
            }, 200);
        }

        // Update clear filters button state
        function updateClearFilterButton() {
            const btn = document.getElementById('clearFiltersBtn');
            if (selectedBrands.size > 0 || selectedCategoryId !== '') {
                btn.classList.remove('disabled');
            } else {
                btn.classList.add('disabled');
            }
        }

        // Update filter status display
        function updateFilterStatus() {
            const statusEl = document.getElementById('filterStatus');
            const textEl = document.getElementById('activeFiltersText');
            
            const filters = [];
            if (selectedCategoryId !== '') {
                const catCard = document.querySelector(`.category-card[data-category-id="${selectedCategoryId}"]`);
                if (catCard) {
                    filters.push(`Category: <strong>${catCard.querySelector('h3').textContent}</strong>`);
                }
            }
            
            if (selectedBrands.size > 0) {
                const brandList = Array.from(selectedBrands).join(', ');
                filters.push(`Brand: <strong>${brandList}</strong>`);
            }
            
            if (filters.length > 0) {
                textEl.innerHTML = filters.join(' • ');
                statusEl.classList.add('active');
            } else {
                statusEl.classList.remove('active');
            }
        }

        // Clear all filters
        function clearAllFilters() {
            selectedCategoryId = '';
            selectedBrands.clear();
            document.getElementById('brandSearchInput').value = '';
            
            // Reset category selection
            document.querySelectorAll('.category-card').forEach((card) => {
                if (card.dataset.categoryId === '') {
                    card.classList.add('selected');
                } else {
                    card.classList.remove('selected');
                }
            });
            
            // Reset brand selection
            document.querySelectorAll('.brand-card').forEach(card => {
                card.classList.remove('selected');
                card.style.display = '';
            });
            
            // Remove "no results" message if visible
            const noResults = document.getElementById('noResults');
            if (noResults) noResults.remove();
            
            updateClearFilterButton();
            updateFilterStatus();
            updateFilterChips();
            
            // Smooth fade out before filtering
            const grid = document.getElementById('productsGrid');
            grid.style.opacity = '0';
            grid.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                filterProducts();
                grid.style.opacity = '1';
                grid.style.transform = 'translateY(0)';
            }, 200);
        }

        // Filter products based on selected category and brands
        function filterProducts() {
            let results = [...allProducts];
            
            // Apply category filter
            if (selectedCategoryId !== '') {
                results = results.filter(product => 
                    product.category_id && product.category_id.toString() === selectedCategoryId
                );
            }
            
            // Apply brand filter
            if (selectedBrands.size > 0) {
                results = results.filter(product => 
                    product.brand && selectedBrands.has(product.brand)
                );
            }
            
            filteredProducts = results;
            
            // Sort products: in-stock first, out-of-stock last
            filteredProducts.sort((a, b) => {
                const aInStock = a.stock_quantity > 0;
                const bInStock = b.stock_quantity > 0;
                
                if (aInStock && !bInStock) return -1;
                if (!aInStock && bInStock) return 1;
                return 0;
            });
            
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
                        <img src="${imageUrl}" alt="${escapeHtml(product.name)}" class="product-image" loading="lazy" onerror="this.src='uploads/products/placeholder.jpg'">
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
                            <button class="favorite-btn ${product.is_favorite == 1 ? 'active' : ''}" data-product-id="${product.id}" onclick="toggleFavorite(event, ${product.id})">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                </svg>
                            </button>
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

        // Toggle favorite with enhanced functionality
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
                    
                    // Update all matching buttons on the page
                    document.querySelectorAll(`[data-product-id="${productId}"]`).forEach(button => {
                        if (data.is_favorite) {
                            button.classList.add('active');
                        } else {
                            button.classList.remove('active');
                        }
                    });
                    
                    // Update product state in memory
                    const product = allProducts.find(p => p.id === productId);
                    if (product) {
                        product.is_favorite = data.is_favorite ? 1 : 0;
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
                btn.style.transition = 'all 0.3s ease';
            });
        }

        // Optimized scroll handler with RAF and debouncing
        let ticking = false;
        let lastScrollY = 0;
        let scrollDirection = 'down';

        function handleScroll() {
            const currentScroll = window.scrollY;
            
            // Determine scroll direction
            if (currentScroll > lastScrollY) {
                scrollDirection = 'down';
            } else {
                scrollDirection = 'up';
            }
            lastScrollY = currentScroll;

            // Infinite scroll
            const scrollPosition = window.innerHeight + currentScroll;
            const threshold = document.documentElement.scrollHeight - 800;
            
            if (scrollPosition >= threshold && !isLoading) {
                loadMoreProducts();
            }

            // Scroll to top button
            const scrollTopBtn = document.getElementById('scrollTopBtn');
            if (currentScroll > 400) {
                scrollTopBtn.classList.add('active');
            } else {
                scrollTopBtn.classList.remove('active');
            }

            // Section reveal
            revealSections();
            
            ticking = false;
        }

        // Use requestAnimationFrame for smooth 60fps scrolling
        window.addEventListener('scroll', () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    handleScroll();
                });
                ticking = true;
            }
        }, { passive: true });

        // Reveal sections on scroll with Intersection Observer
        function revealSections() {
            const sections = document.querySelectorAll('.section-reveal');
            sections.forEach(section => {
                const rect = section.getBoundingClientRect();
                const windowHeight = window.innerHeight;
                
                if (rect.top < windowHeight * 0.85) {
                    section.classList.add('revealed');
                }
            });
        }

        // Initialize with optimizations
        document.addEventListener('DOMContentLoaded', () => {
            loadAllProducts();
            
            // Add section reveal class
            document.querySelectorAll('.categories-section, .products-section').forEach(section => {
                section.classList.add('section-reveal');
            });
            
            // Intersection Observer for better performance
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.1
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('revealed');
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.section-reveal').forEach(section => {
                observer.observe(section);
            });

            // Preload critical images
            const criticalImages = document.querySelectorAll('.hero img, .category-card img');
            criticalImages.forEach(img => {
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                }
            });

            // Add smooth momentum scrolling for iOS
            document.body.style.webkitOverflowScrolling = 'touch';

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
