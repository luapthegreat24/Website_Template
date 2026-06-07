<!-- Enhanced Sidebar -->
<?php
// Determine the base path based on where this file is included from
$current_file = basename($_SERVER['PHP_SELF']);
$base_path = ($current_file == 'admin.php') ? 'admin/pages/' : '';
?>
<aside id="sidebar" class="sidebar">
    <!-- Header Section -->
    <div class="sidebar-header">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-500/10 rounded-lg flex items-center justify-center border border-blue-500/20">
                <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                </svg>
            </div>
            <div>
                <h1 class="font-heading text-lg font-bold text-white">Admin Panel</h1>
                <p class="text-xs text-slate-500">Management System</p>
            </div>
        </div>
    </div>
    
    <!-- User Info -->
    <div class="user-card">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-slate-700/50 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs text-slate-500 mb-0.5">Welcome back,</p>
                <p class="text-sm font-semibold text-white truncate"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Navigation -->
    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Main Menu</div>
            <a href="<?php echo ($current_file == 'admin.php') ? 'admin.php' : '../../admin.php'; ?>" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                </div>
                <span>Dashboard</span>
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Inventory</div>
            <a href="<?php echo $base_path; ?>categories.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                    </svg>
                </div>
                <span>Categories</span>
            </a>
            <a href="<?php echo $base_path; ?>products.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                </div>
                <span>Products</span>
            </a>
            <a href="<?php echo $base_path; ?>stocks.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'stocks.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <span>Stocks</span>
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Sales</div>
            <a href="<?php echo $base_path; ?>orders.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                </div>
                <span>Orders</span>
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">System</div>
            <a href="<?php echo $base_path; ?>users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
                <span>Users</span>
            </a>
            <a href="<?php echo $base_path; ?>audit_logs.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'audit_logs.php' ? 'active' : ''; ?>">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <span>Audit Logs</span>
            </a>
        </div>
        
        <!-- Logout -->
        <div class="logout-section">
            <a href="<?php echo $base_path; ?>logout.php" class="logout-link">
                <div class="nav-icon">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </div>
                <span>Logout</span>
            </a>
        </div>
    </nav>
</aside>

<style>
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        bottom: 0;
        width: 280px;
        background: rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(20px) saturate(180%);
        border-right: 1px solid rgba(255, 255, 255, 0.1);
        z-index: 50;
        transform: translateX(-100%);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        overflow-y: auto;
        overflow-x: hidden;
        box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
    }
    
    /* Scrollbar */
    .sidebar::-webkit-scrollbar {
        width: 6px;
    }
    
    .sidebar::-webkit-scrollbar-track {
        background: transparent;
    }
    
    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 3px;
    }
    
    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.2);
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    @media (min-width: 1024px) {
        .sidebar {
            transform: translateX(0);
        }
    }
    
    /* Header */
    .sidebar-header {
        padding: 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(255, 255, 255, 0.02);
        animation: fadeInDown 0.5s ease-out;
    }
    
    /* User Card */
    .user-card {
        margin: 1rem;
        padding: 1rem;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 0.75rem;
        backdrop-filter: blur(10px);
        animation: fadeInUp 0.6s ease-out 0.1s both;
        transition: all 0.3s ease;
    }
    
    .user-card:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.15);
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
    }
    
    /* Navigation */
    .sidebar-nav {
        padding: 1rem;
    }
    
    .nav-section {
        margin-bottom: 1.5rem;
        animation: fadeInUp 0.5s ease-out both;
    }
    
    .nav-section:nth-child(1) { animation-delay: 0.2s; }
    .nav-section:nth-child(2) { animation-delay: 0.3s; }
    .nav-section:nth-child(3) { animation-delay: 0.4s; }
    .nav-section:nth-child(4) { animation-delay: 0.5s; }
    
    .nav-section-title {
        font-size: 0.625rem;
        font-weight: 700;
        color: rgb(100, 116, 139);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 0 0.75rem;
        margin-bottom: 0.5rem;
        opacity: 0;
        animation: fadeIn 0.5s ease-out forwards;
    }
    
    .nav-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.625rem 0.75rem;
        margin-bottom: 0.25rem;
        color: rgb(148, 163, 184);
        border-radius: 0.5rem;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
        overflow: hidden;
    }
    
    .nav-link::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transition: left 0.5s ease;
    }
    
    .nav-link:hover::before {
        left: 100%;
    }
    
    .nav-link:hover {
        color: rgb(226, 232, 240);
        background: rgba(255, 255, 255, 0.08);
        transform: translateX(4px);
        backdrop-filter: blur(10px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }
    
    .nav-link.active {
        color: white;
        background: rgba(59, 130, 246, 0.15);
        border: 1px solid rgba(59, 130, 246, 0.3);
        border-left: 3px solid rgb(59, 130, 246);
        padding-left: calc(0.75rem - 3px);
        backdrop-filter: blur(10px);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        animation: slideInLeft 0.3s ease-out;
    }
    
    .nav-link.active::after {
        content: '';
        position: absolute;
        right: 1rem;
        width: 4px;
        height: 4px;
        background: rgb(59, 130, 246);
        border-radius: 50%;
        box-shadow: 0 0 8px rgb(59, 130, 246);
        animation: blink 2s ease-in-out infinite;
    }
    
    .nav-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .nav-link:hover .nav-icon {
        transform: scale(1.15) translateY(-1px);
        filter: drop-shadow(0 0 8px currentColor);
    }
    
    .nav-link.active .nav-icon {
        animation: pulse 2s ease-in-out infinite;
    }
    
    .nav-link.active .nav-icon {
        color: rgb(96, 165, 250);
    }
    
    /* Logout Section */
    .logout-section {
        margin-top: 2rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        animation: fadeInUp 0.6s ease-out 0.6s both;
    }
    
    .logout-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem;
        color: rgb(248, 113, 113);
        background: rgba(239, 68, 68, 0.05);
        border: 1px solid rgba(239, 68, 68, 0.1);
        border-radius: 0.5rem;
        transition: all 0.15s ease;
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 600;
    }
    
    .logout-link:hover {
        color: rgb(252, 165, 165);
        background: rgba(239, 68, 68, 0.15);
        border-color: rgba(239, 68, 68, 0.3);
        transform: translateX(4px) scale(1.02);
        backdrop-filter: blur(10px);
        box-shadow: 0 4px 16px rgba(239, 68, 68, 0.2);
    }
    
    .logout-link:active {
        transform: translateX(2px) scale(0.98);
    }
    
    /* Keyframe Animations */
    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
    
    @keyframes fadeInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes slideInLeft {
        from {
            transform: translateX(-10px);
            opacity: 0.5;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.7;
        }
    }
    
    @keyframes blink {
        0%, 100% {
            opacity: 1;
            transform: scale(1);
        }
        50% {
            opacity: 0.5;
            transform: scale(0.8);
        }
    }
</style>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const toggle = event.target.closest('[onclick*="toggleSidebar"]');
        
        if (!sidebar.contains(event.target) && !toggle && window.innerWidth < 1024) {
            sidebar.classList.remove('active');
        }
    });
</script>
