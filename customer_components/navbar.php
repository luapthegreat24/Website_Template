<style>
    /* Minimalist Navigation */
    nav {
        position: fixed;
        top: 0;
        width: 100%;
        background: #ffffff;
        padding: 1.5rem 4%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        z-index: 1000;
        border-bottom: 2px solid #000000;
    }

    .logo {
        font-family: 'Syne', sans-serif;
        font-size: 2.5rem;
        font-weight: 800;
        color: #000000;
        cursor: default;
        user-select: none;
    }
    
    .nav-links {
        display: flex;
        gap: 2rem;
        list-style: none;
        align-items: center;
    }
    
    .nav-links a {
        text-decoration: none;
        color: rgba(0, 0, 0, 0.7);
        font-weight: 500;
        font-size: 0.9rem;
        transition: color 0.2s ease;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .nav-links a:hover {
        color: #000000;
    }

    .nav-icon {
        width: 24px;
        height: 24px;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        transition: all 0.3s ease;
    }

    .nav-links a:hover .nav-icon {
        transform: scale(1.1);
    }

    .nav-tooltip {
        position: absolute;
        bottom: -35px;
        left: 50%;
        transform: translateX(-50%) translateY(5px);
        background: #000000;
        color: #ffffff;
        padding: 0.4rem 0.8rem;
        font-size: 0.75rem;
        font-weight: 500;
        white-space: nowrap;
        border-radius: 4px;
        opacity: 0;
        pointer-events: none;
        transition: all 0.3s ease;
        z-index: 1001;
    }

    .nav-tooltip::before {
        content: '';
        position: absolute;
        top: -4px;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
        height: 0;
        border-left: 4px solid transparent;
        border-right: 4px solid transparent;
        border-bottom: 4px solid #000000;
    }

    .nav-links a:hover .nav-tooltip {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }
    
    .hamburger {
        display: none;
        flex-direction: column;
        gap: 5px;
        cursor: pointer;
    }
    
    .hamburger span {
        width: 24px;
        height: 2px;
        background: #000000;
        transition: all 0.3s ease;
    }
    
    .hamburger.active span:nth-child(1) {
        transform: rotate(45deg) translate(7px, 7px);
    }
    
    .hamburger.active span:nth-child(2) {
        opacity: 0;
    }
    
    .hamburger.active span:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -7px);
    }
    
    @media (max-width: 968px) {
        .hamburger {
            display: flex;
        }
        
        .nav-links {
            position: fixed;
            top: 0;
            right: -100%;
            height: 100vh;
            width: 70%;
            max-width: 300px;
            background: #ffffff;
            flex-direction: column;
            align-items: flex-start;
            padding: 5rem 2rem;
            gap: 2rem;
            border-left: 1px solid rgba(0, 0, 0, 0.1);
            transition: right 0.3s ease;
        }
        
        .nav-links.active {
            right: 0;
        }
        
        .nav-links a {
            font-size: 1.1rem;
        }

        .nav-links .nav-icon {
            display: none;
        }

        .nav-links a::after {
            content: attr(data-label);
            display: block;
        }

        .nav-tooltip {
            display: none;
        }
    }
</style>

<!-- Navigation -->
<nav>
    <a href="index.php" class="logo" style="text-decoration: none; color: inherit;">Bragie's</a>
    <ul class="nav-links" id="navLinks">
        <li>
            <a href="index.php" data-label="Home">
                <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                    <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                </svg>
                <span class="nav-tooltip">Home</span>
            </a>
        </li>
        <?php if (isset($_SESSION['customer_id'])): ?>
            <li>
                <a href="favorites.php" data-label="Favorites">
                    <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                    <span class="nav-tooltip">Favorites</span>
                </a>
            </li>
            <li>
                <a href="profile.php" data-label="Profile">
                    <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span class="nav-tooltip">Profile</span>
                </a>
            </li>
        <?php else: ?>
            <li>
                <a href="#" onclick="openAuthModal('login'); return false;" data-label="Login">
                    <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                        <polyline points="10 17 15 12 10 7"></polyline>
                        <line x1="15" y1="12" x2="3" y2="12"></line>
                    </svg>
                    <span class="nav-tooltip">Login</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
    <div class="hamburger" id="hamburger">
        <span></span>
        <span></span>
        <span></span>
    </div>
</nav>

<script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', function() {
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
    });
</script>
