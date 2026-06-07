<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bragie's - Elevate Your Natural Beauty</title>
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
        
        /* Custom Cursor */
        body::before {
            content: '';
            position: fixed;
            width: 20px;
            height: 20px;
            border: 2px solid var(--rose);
            border-radius: 50%;
            pointer-events: none;
            z-index: 9999;
            transition: transform 0.15s ease;
            opacity: 0;
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            min-height: 100dvh; /* Dynamic viewport height for mobile browsers */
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
        
        .cta-buttons {
            display: flex;
            gap: clamp(1rem, 2vw, 1.5rem);
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            max-width: 600px;
            margin: 0 auto;
            animation: fadeInUp 0.8s ease-out 0.8s backwards;
        }
        
        .btn {
            padding: 1em 2.5em;
            border: none;
            border-radius: 50px;
            font-size: clamp(0.9rem, 1.5vw, 1rem);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: "Inter", sans-serif;
            letter-spacing: -0.01em;
            position: relative;
            overflow: hidden;
            min-height: 48px;
            min-width: 160px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            color: white;
            box-shadow: 0 12px 32px rgba(255, 107, 157, 0.3);
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }
        
        .btn-primary:hover::before {
            left: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 40px rgba(255, 107, 157, 0.4);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--pearl);
            border: 2px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(12px);
        }
        
        .btn-secondary:hover {
            background: var(--glass);
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-3px);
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
        
        .floating-3 {
            width: clamp(150px, 18vw, 200px);
            height: clamp(150px, 18vw, 200px);
            background: var(--mint);
            top: 60%;
            left: 50%;
            animation-delay: 4s;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(30px, -30px); }
        }
        
        /* Scroll Indicator */
        .scroll-indicator {
            position: absolute;
            bottom: max(2rem, 5vh);
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            color: rgba(15, 23, 42, 0.4);
            font-size: clamp(0.65rem, 1.5vw, 0.75rem);
            text-transform: uppercase;
            letter-spacing: 0.15em;
            font-weight: 600;
            animation: fadeInUp 1s ease-out 1s backwards;
        }
        
        .scroll-indicator::after {
            content: '';
            width: 2px;
            height: 40px;
            background: linear-gradient(to bottom, var(--rose), transparent);
            animation: scroll 2s ease-in-out infinite;
        }
        
        @keyframes scroll {
            0%, 100% { opacity: 0; transform: translateY(-10px); }
            50% { opacity: 1; transform: translateY(10px); }
        }
        
        /* Featured Section */
        .featured {
            padding: clamp(4rem, 10vh, 8rem) clamp(1rem, 5vw, 6rem);
            background: linear-gradient(180deg, #FFFFFF 0%, #F8FAFC 100%);
            position: relative;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 6rem;
        }
        
        .section-label {
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: var(--mint);
            margin-bottom: 1rem;
        }
        
        .section-title {
            font-family: "Syne", sans-serif;
            font-size: clamp(2.5rem, 5vw, 4.5rem);
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            letter-spacing: -0.02em;
        }
        
        .section-subtitle {
            font-size: 1.2rem;
            color: rgba(15, 23, 42, 0.5);
            max-width: 600px;
            margin: 0 auto;
            font-weight: 300;
        }
        
        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr));
            gap: clamp(1.5rem, 3vw, 2rem);
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .product-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.8) 0%, rgba(248, 250, 252, 0.9) 100%);
            border: 1px solid rgba(0, 0, 0, 0.08);
            border-radius: clamp(16px, 3vw, 24px);
            padding: clamp(2rem, 4vw, 3rem) clamp(1.5rem, 3vw, 2.5rem);
            text-align: center;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(12px);
        }
        
        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100%;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            opacity: 0;
            transition: opacity 0.5s;
        }
        
        .product-card:hover::before {
            opacity: 0.1;
        }
        
        .product-card:hover {
            transform: translateY(-12px);
            border-color: rgba(0, 0, 0, 0.15);
            box-shadow: var(--shadow-xl);
        }
        
        .product-card > * {
            position: relative;
            z-index: 1;
        }
        
        .product-number {
            position: absolute;
            top: 1.5rem;
            right: 2rem;
            font-family: "Syne", sans-serif;
            font-size: 3rem;
            font-weight: 700;
            color: rgba(0, 0, 0, 0.04);
        }
        
        .product-icon {
            width: 100px;
            height: 100px;
            margin: 0 auto 2rem;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            border-radius: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 12px 32px rgba(255, 107, 157, 0.3);
        }
        
        .product-card:hover .product-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 16px 48px rgba(255, 107, 157, 0.5);
        }
        
        .product-card h3 {
            font-family: "Syne", sans-serif;
            font-size: 1.8rem;
            margin-bottom: 1rem;
            font-weight: 600;
            letter-spacing: -0.01em;
        }
        
        .product-tag {
            display: inline-block;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            color: white;
            padding: 0.4rem 1.2rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .product-card p {
            color: rgba(15, 23, 42, 0.6);
            line-height: 1.8;
            font-size: 0.95rem;
            font-weight: 300;
        }
        
        /* Stats Section */
        .stats {
            padding: 8rem 6%;
            background: #FFFFFF;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 4rem;
            max-width: 1200px;
            margin: 0 auto;
            text-align: center;
        }
        
        .stat-item h4 {
            font-family: "Syne", sans-serif;
            font-size: 4rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            line-height: 1;
        }
        
        .stat-item p {
            color: rgba(15, 23, 42, 0.5);
            font-size: 1.1rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }
        
        /* CTA Section */
        .cta-section {
            padding: 10rem 6%;
            background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
            position: relative;
            overflow: hidden;
        }
        
        .cta-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .cta-content {
            position: relative;
            z-index: 1;
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .cta-section h2 {
            font-family: "Syne", sans-serif;
            font-size: clamp(2.5rem, 5vw, 4.5rem);
            font-weight: 800;
            margin-bottom: 2rem;
            line-height: 1.1;
            letter-spacing: -0.02em;
        }
        
        .cta-section p {
            font-size: 1.3rem;
            opacity: 0.95;
            margin-bottom: 3rem;
            line-height: 1.7;
            font-weight: 300;
        }
        
        .cta-section .btn {
            background: var(--noir);
            color: var(--pearl);
            box-shadow: 0 16px 48px rgba(0, 0, 0, 0.4);
        }
        
        .cta-section .btn:hover {
            background: #1A1A1A;
            transform: translateY(-4px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .product-grid {
                grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
            }
        }
        
        @media (max-width: 968px) {
            .hero {
                padding: 90px clamp(1.5rem, 4vw, 5rem) clamp(2rem, 4vh, 3rem);
                min-height: 90vh;
            }
            
            .floating-element {
                display: none;
            }
            
            .featured, .stats, .cta-section {
                padding: clamp(4rem, 8vh, 6rem) clamp(1.5rem, 4vw, 5rem);
            }
            
            .product-grid {
                gap: clamp(1.25rem, 2.5vw, 1.5rem);
            }
            
            .stats-grid {
                gap: clamp(2rem, 4vw, 3rem);
            }
            
            .section-header {
                margin-bottom: clamp(3rem, 6vh, 4rem);
            }
        }
        
        /* Tablet optimization */
        @media (max-width: 768px) {
            .hero-content {
                max-width: 100%;
            }
            
            .cta-buttons {
                gap: 1rem;
            }
            
            .product-card:hover {
                transform: translateY(-6px);
            }
        }
        
        @media (max-width: 640px) {
            .hero {
                padding: 75px 1rem 40px;
                min-height: 100vh;
                min-height: 100dvh;
            }
            
            .hero-content {
                padding: 0;
                max-width: 100%;
            }
            
            .hero h1 {
                font-size: clamp(1.85rem, 9vw, 2.5rem);
                margin-bottom: 1rem;
                line-height: 1.1;
                letter-spacing: -0.03em;
            }
            
            .hero p {
                font-size: clamp(0.9rem, 4.2vw, 1.05rem);
                margin-bottom: 1.75rem;
                line-height: 1.6;
                max-width: 100%;
                opacity: 0.95;
            }
            
            .hero-badge {
                font-size: clamp(0.65rem, 3.2vw, 0.75rem);
                padding: 0.45em 1.1em;
                margin-bottom: 1.25rem;
            }
            
            .cta-buttons {
                flex-direction: column;
                width: 100%;
                gap: 0.875rem;
                max-width: 100%;
            }
            
            .btn {
                width: 100%;
                max-width: 100%;
                padding: 0.95em 1.75em;
                font-size: 0.95rem;
            }
            
            .featured, .stats, .cta-section {
                padding: 3rem 1rem;
            }
            
            .product-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .product-card {
                padding: 1.75rem 1.25rem;
            }
            
            .product-icon {
                width: 70px;
                height: 70px;
                font-size: 2.25rem;
                margin-bottom: 1.25rem;
            }
            
            .product-card h3 {
                font-size: 1.35rem;
                margin-bottom: 0.75rem;
            }
            
            .product-card p {
                font-size: 0.9rem;
                line-height: 1.5;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1.75rem;
            }
            
            .stat-item h4 {
                font-size: clamp(2.25rem, 10vw, 2.75rem);
            }
            
            .stat-item p {
                font-size: 0.9rem;
            }
            
            .scroll-indicator {
                display: none;
            }
            
            .section-header {
                margin-bottom: 2rem;
            }
            
            .section-header h2 {
                font-size: clamp(1.85rem, 7vw, 2.25rem);
                line-height: 1.15;
            }
            
            .section-header p {
                font-size: 0.9rem;
                line-height: 1.55;
            }
        }
        
        @media (max-width: 375px) {
            .hero {
                padding: 80px 1rem 40px;
            }
            
            .hero-content {
                padding: 0 0.25rem;
            }
            
            .hero-badge {
                padding: 0.4em 1em;
                font-size: 0.65rem;
                margin-bottom: 1rem;
            }
            
            .hero h1 {
                font-size: clamp(1.5rem, 10vw, 2.25rem);
                margin-bottom: 0.875rem;
                line-height: 1.15;
            }
            
            .hero p {
                font-size: 0.875rem;
                margin-bottom: 1.5rem;
                line-height: 1.5;
            }
            
            .btn {
                padding: 0.85em 1.5em;
                font-size: 0.875rem;
                min-width: 130px;
            }
            
            .featured, .stats, .cta-section {
                padding: 2.5rem 1rem;
            }
            
            .product-card {
                padding: 1.5rem 1rem;
            }
            
            .product-number {
                font-size: 2rem;
                top: 0.75rem;
                right: 1rem;
            }
            
            .product-icon {
                width: 60px;
                height: 60px;
                font-size: 1.75rem;
                margin-bottom: 1rem;
            }
            
            .section-header {
                margin-bottom: 1.75rem;
            }

            .section-header h2 {
                font-size: 1.75rem;
            }

            .section-header p {
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'customer_components/navigation.php'; ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="floating-element floating-1"></div>
        <div class="floating-element floating-2"></div>
        <div class="floating-element floating-3"></div>
        
        <div class="hero-content">
            <div class="hero-badge">New Collection 2025</div>
            <h1>Elevate Your Natural Beauty</h1>
            <p>Premium skincare crafted with cutting-edge science and nature's finest ingredients. Experience the transformation your skin deserves.</p>
            <div class="cta-buttons">
                <button class="btn btn-primary" onclick="window.location.href='products_page.php'">Explore Collection</button>
                <button class="btn btn-secondary" onclick="window.location.href='products_page.php'">Shop Now</button>
            </div>
        </div>
        
        <div class="scroll-indicator">
            Scroll
        </div>
    </section>

    <!-- Featured Products -->
    <section id="featured" class="featured">
        <div class="section-header">
            <div class="section-label">Featured Collection</div>
            <h2 class="section-title">Our Signature Line</h2>
            <p class="section-subtitle">Meticulously formulated products that deliver visible results</p>
        </div>
        
        <div class="product-grid">
            <div class="product-card">
                <div class="product-number">01</div>
                <div class="product-icon">✨</div>
                <h3>Luminous Serum</h3>
                <div class="product-tag">Bestseller</div>
                <p>Revolutionary age-defying formula with advanced peptides and vitamin C for radiant, youthful skin.</p>
            </div>
            
            <div class="product-card">
                <div class="product-number">02</div>
                <div class="product-icon">💧</div>
                <h3>Hydra Essence</h3>
                <div class="product-tag">New</div>
                <p>Intensive moisture therapy infused with hyaluronic acid and marine botanicals for deep hydration.</p>
            </div>
            
            <div class="product-card">
                <div class="product-number">03</div>
                <div class="product-icon">🌙</div>
                <h3>Night Revival</h3>
                <div class="product-tag">Premium</div>
                <p>Overnight regeneration treatment that works while you sleep to restore and rejuvenate skin.</p>
            </div>
            
            <div class="product-card">
                <div class="product-number">04</div>
                <div class="product-icon">☀️</div>
                <h3>Defense Shield</h3>
                <div class="product-tag">Essential</div>
                <p>Broad-spectrum SPF protection with antioxidants to shield skin from environmental damage.</p>
            </div>
            
            <div class="product-card">
                <div class="product-number">05</div>
                <div class="product-icon">🌸</div>
                <h3>Rose Elixir</h3>
                <div class="product-tag">Luxury</div>
                <p>Exquisite facial oil blend with rare botanicals for ultimate nourishment and glow.</p>
            </div>
            
            <div class="product-card">
                <div class="product-number">06</div>
                <div class="product-icon">🍃</div>
                <h3>Pure Cleanser</h3>
                <div class="product-tag">Daily</div>
                <p>Gentle yet effective cleansing formula that purifies without stripping natural moisture.</p>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section id="stats" class="stats">
        <div class="stats-grid">
            <div class="stat-item">
                <h4>50K+</h4>
                <p>Happy Customers</p>
            </div>
            <div class="stat-item">
                <h4>98%</h4>
                <p>Natural Ingredients</p>
            </div>
            <div class="stat-item">
                <h4>15+</h4>
                <p>Years Excellence</p>
            </div>
            <div class="stat-item">
                <h4>100%</h4>
                <p>Cruelty Free</p>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-content">
            <h2>Ready to Transform Your Skin?</h2>
            <p>Join thousands of satisfied customers who've discovered the secret to radiant, healthy skin. Start your journey today.</p>
            <button class="btn" onclick="window.location.href='products_page.php'">Get Started Now</button>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'customer_components/footer.php'; ?>

    <script>
        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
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
        
        // Observe product cards
        document.querySelectorAll('.product-card, .stat-item').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(40px) scale(0.95)';
            el.style.transition = 'all 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
            observer.observe(el);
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
        
        // Add stagger effect to product cards
        document.querySelectorAll('.product-card').forEach((card, index) => {
            card.style.transitionDelay = `${index * 0.1}s`;
        });
        
        // Auto-open auth modal based on URL hash
        window.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash.substring(1);
            if (hash === 'login') {
                openAuthModal('login');
                history.replaceState(null, null, ' ');
            } else if (hash === 'signup') {
                openAuthModal('signup');
                history.replaceState(null, null, ' ');
            }
            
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
    </script>

    <!-- Auth Modal -->
    <?php include 'customer_components/auth_modal.php'; ?>
</body>
</html>
