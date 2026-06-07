<!-- Navigation Component -->
<?php
// Ensure config is loaded for customer authentication
if (!isset($conn)) {
    require_once __DIR__ . '/../config.php';
}

$customer = getCustomerInfo();
?>
<nav>
    <a href="index.php" class="logo">Bragie's</a>
    <ul class="nav-links" id="navLinks">
        <li><a href="index.php">Home</a></li>
        <li><a href="products_page.php">Products</a></li>
        <li><a href="cart.php">Cart</a></li>
        <li><a href="favorites.php">Favorites</a></li>
        <?php if ($customer): ?>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="logout.php" class="nav-logout">Logout</a></li>
        <?php else: ?>
            <li><a href="#" onclick="openAuthModal('login'); return false;">Login</a></li>
        <?php endif; ?>
    </ul>
    <div class="hamburger" id="hamburger">
        <span></span>
        <span></span>
        <span></span>
    </div>
</nav>

<style>
    /* Navigation */
    nav {
        position: fixed;
        top: 0;
        width: 100%;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(24px) saturate(180%);
        padding: 2rem 6%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        z-index: 1000;
        border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    }
    
    .logo {
        font-family: "Syne", sans-serif;
        font-size: 3rem;
        font-weight: 800;
        background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.02em;
        position: relative;
        line-height: 1.4;
        padding: 0.3rem 0;
        overflow: visible;
        display: inline-block;
        text-decoration: none;
        cursor: pointer;
    }
    
    .logo::after {
        content: '✦';
        position: absolute;
        right: -30px;
        top: -8px;
        font-size: 0.9rem;
        color: var(--mint);
        animation: sparkle 3s ease-in-out infinite;
    }
    
    @keyframes sparkle {
        0%, 100% { opacity: 1; transform: scale(1) rotate(0deg); }
        50% { opacity: 0.5; transform: scale(1.2) rotate(180deg); }
    }
    
    .nav-links {
        display: flex;
        gap: 3rem;
        list-style: none;
        align-items: center;
    }
    
    .nav-links a {
        text-decoration: none;
        color: rgba(15, 23, 42, 0.7);
        font-weight: 500;
        font-size: 0.95rem;
        letter-spacing: -0.01em;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        padding: 0.5rem 0;
    }
    
    .nav-links a::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 2px;
        background: linear-gradient(90deg, var(--rose), var(--lavender));
        transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .nav-links a:hover {
        color: var(--pearl);
    }
    
    .nav-links a:hover::before {
        width: 100%;
    }
    
    .nav-cta {
        background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
        color: white !important;
        padding: 0.75rem 1.8rem !important;
        border-radius: 50px;
        font-weight: 600;
        box-shadow: 0 8px 24px rgba(255, 107, 157, 0.3);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .nav-cta:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 32px rgba(255, 107, 157, 0.4);
    }
    
    .nav-cta::before {
        display: none;
    }
    
    .nav-logout {
        color: var(--rose) !important;
        font-weight: 600;
    }
    
    .nav-logout:hover {
        color: var(--lavender) !important;
    }
    
    /* Hamburger Menu */
    .hamburger {
        display: none;
        flex-direction: column;
        gap: 6px;
        cursor: pointer;
        z-index: 1001;
    }
    
    .hamburger span {
        width: 28px;
        height: 2px;
        background: linear-gradient(90deg, var(--rose), var(--lavender));
        border-radius: 3px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .hamburger.active span:nth-child(1) {
        transform: rotate(45deg) translate(9px, 9px);
    }
    
    .hamburger.active span:nth-child(2) {
        opacity: 0;
        transform: translateX(-20px);
    }
    
    .hamburger.active span:nth-child(3) {
        transform: rotate(-45deg) translate(9px, -9px);
    }
    
    /* Responsive Styles */
    @media (max-width: 968px) {
        nav {
            padding: 1.2rem 5%;
        }
        
        .logo {
            font-size: 2rem;
        }
        
        .hamburger {
            display: flex;
        }
        
        .nav-links {
            position: fixed;
            top: 0;
            right: -100%;
            height: 100vh;
            width: 75%;
            max-width: 350px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(24px);
            flex-direction: column;
            align-items: flex-start;
            padding: 6rem 3rem;
            gap: 2.5rem;
            border-left: 1px solid rgba(0, 0, 0, 0.08);
            transition: right 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .nav-links.active {
            right: 0;
        }
        
        .nav-links a {
            font-size: 1.4rem;
        }
        
        .nav-cta {
            width: 100%;
            text-align: center;
        }
    }
    
    @media (max-width: 640px) {
        .logo {
            font-size: 2.5rem;
        }
    }
    
    @media (max-width: 375px) {
        .logo {
            font-size: 1.4rem;
        }
    }
</style>

<script>
    // Mobile menu toggle
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('navLinks');
    
    if (hamburger && navLinks) {
        hamburger.addEventListener('click', (e) => {
            e.stopPropagation();
            hamburger.classList.toggle('active');
            navLinks.classList.toggle('active');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!navLinks.contains(e.target) && !hamburger.contains(e.target)) {
                hamburger.classList.remove('active');
                navLinks.classList.remove('active');
            }
        });
        
        // Close menu when clicking a link
        navLinks.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('active');
                navLinks.classList.remove('active');
            });
        });
    }
</script>
