<?php
require_once 'config.php';

// Fetch all categories for filter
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
    <title>Shop Products - Bragie's</title>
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
        
        /* Products Page Section */
        .products-page {
            min-height: 100vh;
            background: linear-gradient(180deg, #FFFFFF 0%, #F8FAFC 100%);
            padding: max(200px, 18vh) clamp(1.5rem, 5vw, 6rem) clamp(4rem, 8vh, 6rem);
        }
        
        .page-header {
            text-align: center;
            margin-bottom: clamp(3rem, 6vh, 5rem);
            animation: fadeInUp 0.6s ease-out;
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
        
        .page-badge {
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
            margin-bottom: clamp(1rem, 2vh, 1.5rem);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }
        
        .page-title {
            font-family: "Syne", sans-serif;
            font-size: clamp(2.5rem, 5vw + 1rem, 5rem);
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: clamp(1rem, 2vh, 1.5rem);
            letter-spacing: -0.02em;
            background: linear-gradient(135deg, 
                var(--pearl) 0%, 
                var(--rose) 30%, 
                var(--lavender) 60%, 
                var(--mint) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .page-subtitle {
            font-size: clamp(1rem, 1vw + 0.5rem, 1.2rem);
            color: rgba(15, 23, 42, 0.65);
            max-width: 600px;
            margin: 0 auto;
            font-weight: 300;
        }
        
        /* Filter and Sort Controls */
        .controls-wrapper {
            display: flex;
            gap: 1.5rem;
            margin-bottom: clamp(2rem, 4vh, 3rem);
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            animation: fadeInUp 0.8s ease-out 0.2s backwards;
        }
        
        .filters-group {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            a        }
        
        .results-count {
            font-size: 0.875rem;
            color: #64748b;
            font-weight: 500;
        }
        
        .filter-select, .sort-select, .view-toggle {
            background: white;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-family: "Inter", sans-serif;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--pearl);
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            min-width: 160px;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            position: relative;
        }
        
        .filter-select, .sort-select {
            pointer-events: none;
            opacity: 0;
            position: absolute;
        }
        
        .filter-main-button {
            background: var(--pearl);
            border: none;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
            border-radius: 100px;
            padding: 0.875rem 1.5rem;
            font-family: "Inter", sans-serif;
            font-size: 0.875rem;
            font-weight: 600;
            color: white;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            letter-spacing: 0.01em;
        }
        
        .filter-main-button svg {
            width: 18px;
            height: 18px;
        }
        
        .filter-main-button:hover {
            background: #1e293b;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
            transform: translateY(-1px);
        }
        
        .filter-main-button:active {
            transform: translateY(0);
        }
        
        /* Modal Overlay */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 9998;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }
        
        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        /* Glass Modal */
        .filter-modal {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: -8px 0 32px rgba(15, 23, 42, 0.1);
            z-index: 9999;
            padding: 0;
            overflow: hidden;
            transform: translateX(100%);
            transition: transform 0.3s ease;
            border-left: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .filter-modal.active {
            transform: translateX(0);
        }
        
        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 2rem 2rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: relative;
            background: transparent;
        }
        
        .modal-title {
            font-family: "Syne", sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(
                135deg,
                #0F172A 0%,
                #8B5CF6 50%,
                #E63E7B 100%
            );
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.03em;
        }
        
        .modal-close {
            background: rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.08);
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            color: #64748b;
        }
        
        .modal-close svg {
            width: 20px;
            height: 20px;
        }
        
        .modal-close:hover {
            background: rgba(139, 92, 246, 0.1);
            border-color: rgba(139, 92, 246, 0.2);
            color: var(--lavender);
        }
        
        .modal-close:active {
            transform: scale(0.95);
        }
        
        .modal-search {
            padding: 0.5rem 2rem 1.5rem;
            background: transparent;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 1.5px solid rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            font-size: 0.9375rem;
            font-family: "Inter", sans-serif;
            color: var(--pearl);
            background: white;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="%238B5CF6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.35-4.35"></path></svg>');
            background-repeat: no-repeat;
            background-position: 1rem center;
            background-size: 18px;
        }
        
        .search-input::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--lavender);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
        }
        
        .search-suggestions {
            position: absolute;
            top: calc(100% - 1rem);
            left: 2rem;
            right: 2rem;
            background: white;
            border: 1.5px solid rgba(139, 92, 246, 0.2);
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            max-height: 240px;
            overflow-y: auto;
            z-index: 10;
            display: none;
        }
        
        .search-suggestions.active {
            display: block;
        }
        
        .suggestion-item {
            padding: 0.875rem 1.125rem;
            cursor: pointer;
            transition: all 0.15s ease;
            font-size: 0.875rem;
            color: var(--pearl);
            border-bottom: 1px solid rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .suggestion-item:last-child {
            border-bottom: none;
        }
        
        .suggestion-item:hover,
        .suggestion-item.highlighted {
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.08) 0%, rgba(230, 62, 123, 0.05) 100%);
            color: var(--lavender);
        }
        
        .suggestion-icon {
            width: 16px;
            height: 16px;
            color: #94a3b8;
            flex-shrink: 0;
        }
        
        .suggestion-item:hover .suggestion-icon,
        .suggestion-item.highlighted .suggestion-icon {
            color: var(--lavender);
        }
        
        .suggestion-text {
            flex: 1;
        }
        
        .suggestion-match {
            font-weight: 600;
            color: var(--lavender);
        }
        
        .search-suggestions::-webkit-scrollbar {
            width: 6px;
        }
        
        .search-suggestions::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .search-suggestions::-webkit-scrollbar-thumb {
            background: rgba(139, 92, 246, 0.2);
            border-radius: 100px;
        }
        
        .search-suggestions::-webkit-scrollbar-thumb:hover {
            background: rgba(139, 92, 246, 0.3);
        }
        
        .modal-section {
            padding: 1.25rem 2rem 1.5rem;
        }
        
        .modal-section:last-child {
            padding-bottom: 2rem;
        }
        
        .section-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            background: linear-gradient(135deg, var(--lavender) 0%, var(--rose) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.875rem;
        }
        
        .options-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
        }
        
        .modal-options {
            display: flex;
            flex-direction: column;
            gap: 0;
            height: calc(100vh - 290px);
            overflow-y: auto;
            overscroll-behavior: contain;
        }
        
        .modal-options::-webkit-scrollbar {
            width: 4px;
        }
        
        .modal-options::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .modal-options::-webkit-scrollbar-thumb {
            background: rgba(15, 23, 42, 0.15);
            border-radius: 100px;
        }
        
        .modal-option {
            background: transparent;
            backdrop-filter: blur(12px);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 100px;
            padding: 0.875rem 1rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--pearl);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: center;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            overflow: visible;
            letter-spacing: 0.3px;
        }
        
        .modal-option:hover {
            background: rgba(0, 0, 0, 0.05);
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-3px);
        }
        
        .modal-option.active {
            background: white;
            color: var(--pearl);
            font-weight: 700;
            border: none;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(139, 92, 246, 0.15);
        }
        
        .modal-option.active::before {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: 100px;
            padding: 2px;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            z-index: -1;
            opacity: 1;
        }
        
        .modal-option:active {
            transform: translateY(-1px);
        }
        
        .modal-footer {
            padding: 1.5rem 2rem 2rem;
            border-top: 1px solid rgba(0, 0, 0, 0.06);
            background: transparent;
            display: flex;
            gap: 1rem;
        }
        
        .apply-btn {
            flex: 1;
            background: linear-gradient(135deg, var(--lavender) 0%, #7c3aed 100%);
            color: white;
            border: none;
            border-radius: 100px;
            padding: 1.125rem 2rem;
            font-size: 0.9375rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 8px 24px rgba(139, 92, 246, 0.35);
            letter-spacing: 0.3px;
            position: relative;
            overflow: hidden;
        }
        
        .apply-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }
        
        .apply-btn:hover::before {
            left: 100%;
        }
        
        .apply-btn:hover {
            box-shadow: 0 12px 32px rgba(139, 92, 246, 0.45);
            transform: translateY(-3px);
        }
        
        .apply-btn:active {
            transform: translateY(-1px);
        }
        
        .clear-btn {
            background: white;
            color: #64748b;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: 100px;
            padding: 1.125rem 1.5rem;
            font-size: 0.9375rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            letter-spacing: 0.3px;
            position: relative;
        }
        
        .clear-btn:hover {
            background: white;
            border-color: rgba(139, 92, 246, 0.3);
            color: var(--lavender);
            box-shadow: 0 4px 16px rgba(139, 92, 246, 0.15);
            transform: translateY(-3px);
        }
        
        .clear-btn:active {
            transform: translateY(-1px);
        }
        
        .selected-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--lavender) 0%, var(--rose) 100%);
            color: white;
            border-radius: 100px;
            min-width: 22px;
            height: 22px;
            font-size: 0.6875rem;
            font-weight: 700;
            padding: 0 0.4375rem;
            margin-left: 0.5rem;
            box-shadow: 0 2px 6px rgba(139, 92, 246, 0.2);
        }
        
        .view-controls {
            display: none;
        }
        
        .view-controls.mobile-view {
            display: none;
        }
        
        @media (max-width: 768px) {
            .controls-wrapper {
                gap: 1rem;
            }
            
            .filters-group {
                width: 100%;
                gap: 0.75rem;
            }
            
            .filter-select, .sort-select {
                min-width: 0;
                flex: 1;
                font-size: 0.8125rem;
                padding: 0.625rem 0.75rem;
                padding-right: 2.25rem;
                background-size: 0.875rem;
                background-position: right 0.75rem center;
            }
            
            .view-controls.desktop-view {
                display: none;
            }
            
            .view-controls.mobile-view {
                display: flex;
                gap: 0.5rem;
                align-items: center;
            }
            
            .view-toggle {
                width: 40px;
                height: 40px;
            }
        }
        
        .view-toggle {
            min-width: auto;
            width: 42px;
            height: 42px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }
        
        .view-toggle svg {
            pointer-events: none;
        }
        
        .view-toggle.active {
            background: var(--pearl);
            color: white;
            border-color: var(--pearl);
        }
        
        .view-toggle:hover:not(.active) {
            background: #f8fafc;
            border-color: #cbd5e1;
        }
        
        .results-count {
            font-size: clamp(0.875rem, 1.5vw, 0.95rem);
            color: rgba(15, 23, 42, 0.6);
            font-weight: 500;
        }
        
        /* Product Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr));
            gap: clamp(1.5rem, 3vw, 2rem);
            margin-bottom: clamp(3rem, 6vh, 5rem);
            animation: fadeInUp 1s ease-out 0.4s backwards;
        }
        
        .products-grid.grid-2-col {
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr));
        }
        
        .products-grid.mobile-1-col {
            grid-template-columns: 1fr;
        }
        
        .products-grid.mobile-2-col {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .products-grid.grid-1-col {
            grid-template-columns: 1fr;
        }
        
        /* Product Card */
        .product-item {
            background: white;
            border: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 24px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04), 0 0 0 1px rgba(0, 0, 0, 0.02);
            height: 100%;
        }
        
        .product-item::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 24px;
            padding: 1px;
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(230, 62, 123, 0.2));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            transition: opacity 0.4s ease;
            pointer-events: none;
        }
        
        .product-item:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 48px rgba(230, 62, 123, 0.12), 0 8px 24px rgba(139, 92, 246, 0.08);
            border-color: rgba(139, 92, 246, 0.15);
        }
        
        .product-item:hover::before {
            opacity: 1;
        }
        
        .product-item > * {
            position: relative;
            z-index: 1;
        }
        
        .product-image-wrapper {
            width: 100%;
            aspect-ratio: 1;
            background: linear-gradient(135deg, #fafafa 0%, #f1f5f9 100%);
            overflow: hidden;
            position: relative;
        }
        
        .products-grid.grid-wide .product-image-wrapper {
            width: 320px;
            flex-shrink: 0;
            aspect-ratio: 1;
        }
        
        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .product-item:hover .product-image {
            transform: scale(1.03);
        }
        
        .product-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: rgba(15, 23, 42, 0.92);
            backdrop-filter: blur(8px);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 10;
        }
        
        .out-of-stock-badge {
            background: rgba(239, 68, 68, 0.92);
        }
        
        .product-content {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            flex-grow: 1;
            background: white;
        }
        
        .products-grid.grid-wide .product-content {
            padding: 2rem 2.5rem;
            gap: 0.75rem;
        }
        
        .product-category {
            font-size: 0.6875rem;
            color: var(--lavender);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 0;
            display: inline-block;
            width: fit-content;
            opacity: 0.9;
        }
        
        .product-name {
            font-family: "Syne", sans-serif;
            font-size: 1.125rem;
            font-weight: 700;
            margin: 0.25rem 0 0 0;
            color: var(--pearl);
            letter-spacing: -0.02em;
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.7rem;
            transition: color 0.3s ease;
        }
        
        .products-grid.grid-wide .product-name {
            font-size: 1.5rem;
            min-height: auto;
            -webkit-line-clamp: 2;
            margin-bottom: 0.25rem;
        }
        
        .product-item:hover .product-name {
            color: var(--lavender);
        }
        
        .product-description {
            font-size: 0.875rem;
            color: #64748b;
            margin: 0.25rem 0 0 0;
            line-height: 1.6;
            flex-grow: 1;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .products-grid.grid-wide .product-description {
            font-size: 0.95rem;
            -webkit-line-clamp: 3;
            margin-top: 0.5rem;
        }
        
        .product-footer {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid #f1f5f9;
        }
        
        .products-grid.grid-wide .product-footer {
            padding-top: 1.5rem;
            gap: 1.25rem;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
        
        .products-grid.grid-wide .action-buttons {
            order: 2;
            flex-shrink: 0;
        }
        
        .products-grid.grid-wide .price-wrapper {
            order: 1;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.625rem;
            justify-content: flex-end;
        }
        
        .price-wrapper {
            display: flex;
            align-items: baseline;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        .product-price {
            font-family: "Syne", sans-serif;
            font-size: 1.625rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--pearl), #334155);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.03em;
        }
        
        .original-price {
            font-family: "Inter", sans-serif;
            font-size: 1rem;
            color: #cbd5e1;
            text-decoration: line-through;
            font-weight: 500;
        }
        
        .add-to-cart-btn {
            flex: 1;
            background: white;
            color: var(--pearl);
            border: none;
            backdrop-filter: blur(12px);
            border-radius: 100px;
            padding: 1rem 2rem;
            font-family: "Inter", sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: visible;
            letter-spacing: 0.3px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .add-to-cart-btn::before {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: 100px;
            padding: 2px;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            z-index: -1;
            opacity: 1;
        }
        
        .add-to-cart-btn svg {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            transition: transform 0.3s ease;
        }
        
        .add-to-cart-btn:hover svg {
            transform: scale(1.1);
        }
        
        .add-to-cart-btn:hover {
            background: rgba(15, 23, 42, 0.04);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(139, 92, 246, 0.15);
        }
        
        .add-to-cart-btn:active {
            transform: translateY(0);
        }
        
        .add-to-cart-btn:disabled {
            background: #f8f9fa;
            color: #94a3b8;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .add-to-cart-btn:disabled::before {
            background: #e5e7eb;
        }
        
        .add-to-cart-btn:disabled:hover {
            background: #f8f9fa;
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
        
        /* Single Column Layout */
        .products-grid.grid-1-col .product-item {
            flex-direction: row;
            gap: 2rem;
        }
        
        .products-grid.grid-1-col .product-image-wrapper {
            width: 250px;
            flex-shrink: 0;
            margin-bottom: 0;
        }
        
        .products-grid.grid-1-col .product-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        /* Loading State */
        .loading {
            text-align: center;
            padding: 3rem;
            font-size: 1.1rem;
            color: rgba(15, 23, 42, 0.5);
        }
        
        .loading::after {
            content: '';
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(230, 62, 123, 0.3);
            border-top-color: var(--rose);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-left: 0.75rem;
            vertical-align: middle;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* No Results */
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .no-results-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }
        
        .no-results h3 {
            font-family: "Syne", sans-serif;
            font-size: 1.75rem;
            margin-bottom: 0.5rem;
            color: var(--pearl);
        }
        
        .no-results p {
            color: rgba(15, 23, 42, 0.5);
            font-size: 1.05rem;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .products-page {
                padding: max(130px, 11vh) clamp(1.5rem, 4vw, 4rem) clamp(3rem, 6vh, 5rem);
            }
            
            .page-header {
                margin-bottom: clamp(2.5rem, 5vh, 4rem);
            }
            
            .page-title {
                font-size: clamp(2.25rem, 4.5vw, 4rem);
            }
        }
        
        @media (max-width: 968px) {
            .products-page {
                padding: max(120px, 10vh) clamp(1.25rem, 3.5vw, 3rem) clamp(3rem, 6vh, 4rem);
            }
            
            .controls-wrapper {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filters-group {
                width: 100%;
            }
            
            .filter-select, .sort-select {
                flex: 1;
                min-width: 0;
            }
            
            .view-controls {
                justify-content: flex-end;
            }
        }
        
        @media (max-width: 640px) {
            .products-page {
                padding: max(140px, 16vh) 1.25rem clamp(3rem, 6vh, 4rem);
            }
            
            .page-header {
                margin-bottom: clamp(2rem, 4vh, 3rem);
            }
            
            .page-title {
                font-size: clamp(2rem, 8vw, 2.75rem);
                line-height: 1.15;
            }
            
            .page-subtitle {
                font-size: clamp(0.9rem, 3.5vw, 1.05rem);
            }
            
            .page-badge {
                font-size: 0.75rem;
                padding: 0.5em 1.25em;
            }
            
            /* Improved mobile dropdown styling */
            .controls-wrapper {
                gap: 1rem;
                margin-bottom: 1.5rem;
            }
            
            .filters-group {
                flex: 0 0 auto;
            }
            
            .filter-select, .sort-select {
                width: 100%;
                min-width: unset;
                padding: 0.625rem 0.75rem;
                padding-right: 2.25rem;
                font-size: 0.8125rem;
            }
            
            .products-grid.grid-1-col .product-item {
                flex-direction: column;
            }
            
            .products-grid.grid-1-col .product-image-wrapper {
                width: 100%;
            }
            
            /* Scale down fonts and buttons for mobile 2-column view */
            .products-grid.mobile-2-col .product-category {
                font-size: 0.6rem;
                letter-spacing: 1px;
                padding-bottom: 0.25rem;
            }
            
            .products-grid.mobile-2-col .product-name {
                font-size: 0.9rem;
                min-height: 1.8rem;
                line-height: 1.2;
            }
            
            .products-grid.mobile-2-col .product-description {
                font-size: 0.7rem;
                line-height: 1.4;
            }
            
            .products-grid.mobile-2-col .product-price {
                font-size: 1.1rem;
            }
            
            .products-grid.mobile-2-col .original-price {
                font-size: 0.75rem;
            }
            
            .products-grid.mobile-2-col .add-to-cart-btn {
                padding: 0.7rem 0.9rem;
                font-size: 0.65rem;
                border-radius: 10px;
                letter-spacing: 0.5px;
            }
            
            .products-grid.mobile-2-col .product-content {
                padding: 0.85rem;
                gap: 0.4rem;
            }
            
            .products-grid.mobile-2-col .product-footer {
                padding-top: 0.6rem;
                gap: 0.7rem;
            }
            
            .products-grid.mobile-2-col .product-badge {
                padding: 0.35rem 0.7rem;
                font-size: 0.55rem;
                top: 0.6rem;
                right: 0.6rem;
                letter-spacing: 0.5px;
            }
        }
        
        @media (max-width: 480px) {
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .products-grid.grid-2-col {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'customer_components/navigation.php'; ?>

    <!-- Products Page -->
    <section class="products-page">
        <div class="page-header">
            <div class="page-badge">Premium Skincare Collection</div>
            <h1 class="page-title">Shop Our Products</h1>
            <p class="page-subtitle">Discover our curated selection of premium skincare products designed to elevate your natural beauty</p>
        </div>

        <!-- Filter and Sort Controls -->
        <div class="controls-wrapper">
            <div class="filters-group">
                <button class="filter-main-button" id="filterButton">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    <span>Filter</span>
                </button>
                <span class="results-count" id="resultsCount">Loading...</span>
            </div>
            
            <div class="view-controls desktop-view">
                <button class="view-toggle active" data-view="grid" title="Grid View">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                </button>
                <button class="view-toggle" data-view="grid-2" title="2 Column View">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="18"></rect>
                        <rect x="14" y="3" width="7" height="18"></rect>
                    </svg>
                </button>
            </div>
            
            <div class="view-controls mobile-view">
                <button class="view-toggle" data-view="mobile-1" title="1 Column View">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18"></rect>
                    </svg>
                </button>
                <button class="view-toggle active" data-view="mobile-2" title="2 Column View">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="7" height="18"></rect>
                        <rect x="14" y="3" width="7" height="18"></rect>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Products Grid -->
        <div id="productsGrid" class="products-grid">
            <div class="loading">Loading products...</div>
        </div>
    </section>
    
    <!-- Modal Overlay -->
    <div class="modal-overlay" id="modalOverlay"></div>
    
    <!-- Unified Filter Modal -->
    <div class="filter-modal" id="filterModal">
        <div class="modal-header">
            <h3 class="modal-title">Filter & Sort</h3>
            <button class="modal-close" onclick="closeModal()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        
        <!-- Search Section -->
        <div class="modal-search">
            <input type="text" id="searchInput" class="search-input" placeholder="Search products..." autocomplete="off">
            <div class="search-suggestions" id="searchSuggestions"></div>
        </div>
        
        <div class="modal-options">
            <!-- Category Section -->
            <div class="modal-section">
                <div class="section-title">Category <span class="selected-count" id="categoryCount" style="display: none;">0</span></div>
                <div class="options-container" id="categoryOptions">
                    <button class="modal-option active" data-value="" data-type="category">All</button>
                    <?php foreach ($categories as $category): ?>
                        <button class="modal-option" data-value="<?php echo $category['id']; ?>" data-type="category"><?php echo htmlspecialchars($category['name']); ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Sort Section -->
            <div class="modal-section">
                <div class="section-title">Sort By</div>
                <div class="options-container" id="sortOptions">
                    <button class="modal-option active" data-value="newest" data-type="sort">Newest</button>
                    <button class="modal-option" data-value="price_low" data-type="sort">Price: Low</button>
                    <button class="modal-option" data-value="price_high" data-type="sort">Price: High</button>
                    <button class="modal-option" data-value="name_asc" data-type="sort">A to Z</button>
                    <button class="modal-option" data-value="name_desc" data-type="sort">Z to A</button>
                </div>
            </div>
        </div>
        
        <!-- Modal Footer -->
        <div class="modal-footer">
            <button class="clear-btn" id="clearFilters">Clear All</button>
            <button class="apply-btn" id="applyFilters">Apply Filters</button>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'customer_components/footer.php'; ?>
    
    <!-- Auth Modal -->
    <?php include 'customer_components/auth_modal.php'; ?>

    <script>
        // Product data and filtering
        let allProducts = [];
        let filteredProducts = [];
        let currentView = 'grid';
        let selectedCategories = [];
        let currentSort = 'newest';
        
        // Modal functions
        function openModal() {
            const overlay = document.getElementById('modalOverlay');
            const modal = document.getElementById('filterModal');
            overlay.classList.add('active');
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal() {
            const overlay = document.getElementById('modalOverlay');
            const modal = document.getElementById('filterModal');
            overlay.classList.remove('active');
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Filter button
        document.getElementById('filterButton').addEventListener('click', openModal);
        
        // Overlay click to close
        document.getElementById('modalOverlay').addEventListener('click', closeModal);
        
        // Search input with suggestions
        const searchInput = document.getElementById('searchInput');
        const searchSuggestions = document.getElementById('searchSuggestions');
        
        searchInput.addEventListener('input', (e) => {
            const value = e.target.value.toLowerCase().trim();
            highlightedIndex = -1;
            
            if (value.length < 2) {
                hideSuggestions();
                return;
            }
            
            // Get unique product suggestions
            const suggestions = allProducts
                .filter(product => 
                    product.name.toLowerCase().includes(value) ||
                    (product.description && product.description.toLowerCase().includes(value))
                )
                .slice(0, 6);
            
            if (suggestions.length > 0) {
                showSuggestions(suggestions, value);
            } else {
                hideSuggestions();
            }
        });
        
        // Keyboard navigation
        searchInput.addEventListener('keydown', (e) => {
            const items = searchSuggestions.querySelectorAll('.suggestion-item');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightedIndex = Math.min(highlightedIndex + 1, items.length - 1);
                updateHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightedIndex = Math.max(highlightedIndex - 1, -1);
                updateHighlight(items);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (highlightedIndex >= 0 && items[highlightedIndex]) {
                    items[highlightedIndex].click();
                }
            } else if (e.key === 'Escape') {
                hideSuggestions();
            }
        });
        
        // Close suggestions when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.modal-search')) {
                hideSuggestions();
            }
        });
        
        function showSuggestions(suggestions, searchTerm) {
            currentSuggestions = suggestions;
            const html = suggestions.map(product => {
                const name = highlightMatch(product.name, searchTerm);
                return `
                    <div class="suggestion-item" data-product-id="${product.id}">
                        <svg class="suggestion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.35-4.35"></path>
                        </svg>
                        <span class="suggestion-text">${name}</span>
                    </div>
                `;
            }).join('');
            
            searchSuggestions.innerHTML = html;
            searchSuggestions.classList.add('active');
            
            // Add click handlers
            searchSuggestions.querySelectorAll('.suggestion-item').forEach(item => {
                item.addEventListener('click', () => {
                    const productName = allProducts.find(p => p.id == item.dataset.productId)?.name || '';
                    searchInput.value = productName;
                    hideSuggestions();
                });
            });
        }
        
        function hideSuggestions() {
            searchSuggestions.classList.remove('active');
            currentSuggestions = [];
            highlightedIndex = -1;
        }
        
        function updateHighlight(items) {
            items.forEach((item, index) => {
                item.classList.toggle('highlighted', index === highlightedIndex);
            });
            
            if (highlightedIndex >= 0 && items[highlightedIndex]) {
                items[highlightedIndex].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }
        }
        
        function highlightMatch(text, searchTerm) {
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            return text.replace(regex, '<span class="suggestion-match">$1</span>');
        }
        
        // Category options (multi-select)
        document.querySelectorAll('[data-type="category"]').forEach(option => {
            option.addEventListener('click', function() {
                const value = this.dataset.value;
                
                if (value === '') {
                    // "All" clicked - deselect everything
                    selectedCategories = [];
                    document.querySelectorAll('[data-type="category"]').forEach(opt => {
                        opt.classList.remove('active');
                    });
                    this.classList.add('active');
                } else {
                    // Deselect "All"
                    document.querySelector('[data-type="category"][data-value=""]').classList.remove('active');
                    
                    // Toggle this category
                    if (selectedCategories.includes(value)) {
                        selectedCategories = selectedCategories.filter(c => c !== value);
                        this.classList.remove('active');
                        
                        // If nothing selected, activate "All"
                        if (selectedCategories.length === 0) {
                            document.querySelector('[data-type="category"][data-value=""]').classList.add('active');
                        }
                    } else {
                        selectedCategories.push(value);
                        this.classList.add('active');
                    }
                }
                
                // Update count badge
                updateCategoryCount();
            });
        });
        
        // Update category count badge
        function updateCategoryCount() {
            const countBadge = document.getElementById('categoryCount');
            if (selectedCategories.length > 0) {
                countBadge.textContent = selectedCategories.length;
                countBadge.style.display = 'inline-flex';
            } else {
                countBadge.style.display = 'none';
            }
        }
        
        // Sort options
        document.querySelectorAll('[data-type="sort"]').forEach(option => {
            option.addEventListener('click', function() {
                const value = this.dataset.value;
                
                // Update active state
                document.querySelectorAll('[data-type="sort"]').forEach(opt => {
                    opt.classList.remove('active');
                });
                this.classList.add('active');
                
                // Apply sort
                currentSort = value;
            });
        });
        
        // Apply Filters button
        document.getElementById('applyFilters').addEventListener('click', () => {
            applyFilters();
            closeModal();
        });
        
        // Clear All button
        document.getElementById('clearFilters').addEventListener('click', () => {
            // Reset categories
            selectedCategories = [];
            document.querySelectorAll('[data-type="category"]').forEach(opt => {
                opt.classList.remove('active');
            });
            document.querySelector('[data-type="category"][data-value=""]').classList.add('active');
            
            // Reset sort
            currentSort = 'newest';
            document.querySelectorAll('[data-type="sort"]').forEach(opt => {
                opt.classList.remove('active');
            });
            document.querySelector('[data-type="sort"][data-value="newest"]').classList.add('active');
            
            // Clear search
            document.getElementById('searchInput').value = '';
            hideSuggestions();
            
            // Update count
            updateCategoryCount();
            
            // Apply filters
            applyFilters();
        });

        // Load products from database
        async function loadProducts() {
            try {
                const response = await fetch('api/get_products.php');
                const data = await response.json();
                
                if (data.success) {
                    allProducts = data.products;
                    filteredProducts = [...allProducts];
                    renderProducts();
                    updateResultsCount();
                } else {
                    showNoResults('Failed to load products');
                }
            } catch (error) {
                console.error('Error loading products:', error);
                showNoResults('Error loading products. Please try again.');
            }
        }

        // Filter products
        function applyFilters() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            
            filteredProducts = allProducts.filter(product => {
                const matchesSearch = !searchTerm || 
                    product.name.toLowerCase().includes(searchTerm) ||
                    (product.description && product.description.toLowerCase().includes(searchTerm));
                const matchesCategory = selectedCategories.length === 0 || selectedCategories.includes(product.category_id.toString());
                return matchesSearch && matchesCategory;
            });
            
            sortProducts();
        }

        // Sort products
        function sortProducts() {
            switch(currentSort) {
                case 'price_low':
                    filteredProducts.sort((a, b) => parseFloat(a.price) - parseFloat(b.price));
                    break;
                case 'price_high':
                    filteredProducts.sort((a, b) => parseFloat(b.price) - parseFloat(a.price));
                    break;
                case 'name_asc':
                    filteredProducts.sort((a, b) => a.name.localeCompare(b.name));
                    break;
                case 'name_desc':
                    filteredProducts.sort((a, b) => b.name.localeCompare(a.name));
                    break;
                case 'newest':
                default:
                    filteredProducts.sort((a, b) => b.id - a.id);
                    break;
            }
            
            renderProducts();
            updateResultsCount();
        }

        // Render products
        function renderProducts() {
            const grid = document.getElementById('productsGrid');
            
            if (filteredProducts.length === 0) {
                showNoResults();
                return;
            }
            
            grid.innerHTML = filteredProducts.map(product => {
                const inStock = product.stock_quantity > 0;
                const hasDiscount = product.selling_price && parseFloat(product.selling_price) < parseFloat(product.price);
                const displayPrice = hasDiscount ? product.selling_price : product.price;
                const imageUrl = product.main_image ? `uploads/products/${product.main_image}` : 'uploads/products/placeholder.jpg';
                
                return `
                    <div class="product-item" onclick="viewProduct(${product.id})">
                        <div class="product-image-wrapper">
                            <img src="${imageUrl}" alt="${escapeHtml(product.name)}" class="product-image" onerror="this.src='uploads/products/placeholder.jpg'">
                            ${!inStock ? '<span class="product-badge out-of-stock-badge">Out of Stock</span>' : ''}
                        </div>
                        <div class="product-content">
                            <div class="product-category">${product.brand ? 'By ' + escapeHtml(product.brand) : escapeHtml(product.category_name || 'Uncategorized')}</div>
                            <h3 class="product-name">${escapeHtml(product.name)}</h3>
                            ${product.description ? `<p class="product-description">${escapeHtml(product.description.substring(0, 100))}${product.description.length > 100 ? '...' : ''}</p>` : ''}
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

        // Update results count
        function updateResultsCount() {
            const count = filteredProducts.length;
            const text = `${count} ${count === 1 ? 'Product' : 'Products'}`;
            document.getElementById('resultsCount').textContent = text;
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            // Setup view toggle listeners
            document.querySelectorAll('.view-toggle').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    const view = btn.getAttribute('data-view');
                    const grid = document.getElementById('productsGrid');
                    grid.className = 'products-grid';
                    
                    if (view === 'grid-2') {
                        grid.classList.add('grid-2-col');
                    } else if (view === 'mobile-1') {
                        grid.classList.add('mobile-1-col');
                    } else if (view === 'mobile-2') {
                        grid.classList.add('mobile-2-col');
                    }
                    
                    // Update active button within same container
                    const container = btn.closest('.view-controls');
                    container.querySelectorAll('.view-toggle').forEach(b => {
                        b.classList.remove('active');
                    });
                    btn.classList.add('active');
                });
            });
            
            // Load products and set default mobile view
            loadProducts().then(() => {
                // Set default mobile view to 2-column after products are loaded
                if (window.innerWidth <= 768) {
                    const grid = document.getElementById('productsGrid');
                    grid.classList.add('mobile-2-col');
                }
            });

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
            // Implement product detail view
            window.location.href = `product_detail.php?id=${productId}`;
        }

        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
