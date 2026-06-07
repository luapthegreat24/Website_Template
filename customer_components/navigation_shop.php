<!-- Navigation Component for Shop Page -->
<?php
// Ensure config is loaded for customer authentication
if (!isset($conn)) {
    require_once __DIR__ . '/../config.php';
}

$customer = getCustomerInfo();

// Get current page to set active class
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav>
    <a href="index.php" class="logo">Bragie's</a>
    <ul class="nav-links" id="navLinks">
        <li><a href="shop.php" class="<?php echo ($current_page == 'shop.php') ? 'active' : ''; ?>">Shop</a></li>
        <li><a href="favorites.php" class="<?php echo ($current_page == 'favorites.php') ? 'active' : ''; ?>">Favorites</a></li>
        <?php if ($customer): ?>
            <li><a href="profile.php" class="<?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">Profile</a></li>
            <li><a href="logout.php" class="nav-logout">Logout</a></li>
        <?php else: ?>
            <li><a href="#" onclick="openAuthModal('login', 'shop.php'); return false;">Login</a></li>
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
        background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
        transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .nav-links a:hover,
    .nav-links a.active {
        color: var(--pearl);
    }
    
    .nav-links a:hover::before,
    .nav-links a.active::before {
        width: 100%;
    }
    
    .nav-logout {
        color: var(--rose) !important;
    }
    
    .nav-logout:hover {
        color: var(--lavender) !important;
    }
    
    .hamburger {
        display: none;
        flex-direction: column;
        gap: 0.4rem;
        cursor: pointer;
        padding: 0.5rem;
        z-index: 1001;
    }
    
    .hamburger span {
        width: 25px;
        height: 2.5px;
        background: var(--pearl);
        border-radius: 3px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .hamburger.active span:nth-child(1) {
        transform: rotate(45deg) translate(8px, 8px);
    }
    
    .hamburger.active span:nth-child(2) {
        opacity: 0;
        transform: translateX(-20px);
    }
    
    .hamburger.active span:nth-child(3) {
        transform: rotate(-45deg) translate(8px, -8px);
    }
    
    /* Mobile Navigation */
    @media (max-width: 768px) {
        nav {
            padding: 1.5rem 5%;
        }
        
        .logo {
            font-size: 2.2rem;
        }
        
        .logo::after {
            right: -20px;
            top: -5px;
            font-size: 0.7rem;
        }
        
        .hamburger {
            display: flex;
        }
        
        .nav-links {
            position: fixed;
            top: 0;
            right: -100%;
            width: min(300px, 80vw);
            height: 100vh;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(24px);
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 2.5rem;
            transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: -8px 0 32px rgba(0, 0, 0, 0.1);
            border-left: 1px solid rgba(0, 0, 0, 0.08);
        }
        
        .nav-links.active {
            right: 0;
        }
        
        .nav-links a {
            font-size: 1.2rem;
            padding: 1rem 0;
        }
        
        .nav-links a::before {
            left: 50%;
            transform: translateX(-50%);
        }
    }
    
    @media (max-width: 480px) {
        nav {
            padding: 1.25rem 4%;
        }
        
        .logo {
            font-size: 1.8rem;
        }
        
        .nav-links {
            width: 100%;
        }
    }
</style>

<script>
    // Mobile menu toggle
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('navLinks');
    
    if (hamburger && navLinks) {
        hamburger.addEventListener('click', () => {
            hamburger.classList.toggle('active');
            navLinks.classList.toggle('active');
        });
        
        // Close menu when clicking on a link
        navLinks.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('active');
                navLinks.classList.remove('active');
            });
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('nav')) {
                hamburger.classList.remove('active');
                navLinks.classList.remove('active');
            }
        });
    }
</script>
