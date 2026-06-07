<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                // Log successful login
                logAudit($conn, 'login', 'users', $user['id'], 'User logged in successfully');
                
                header("Location: admin.php");
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        $stmt->close();
    } else {
        $error = 'Please enter both username and password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body.dot-texture-background {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #000000;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(59, 130, 246, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(147, 51, 234, 0.08) 0%, transparent 50%),
                radial-gradient(circle, rgba(255, 255, 255, 0.06) 1.5px, transparent 1.5px);
            background-size: 100% 100%, 100% 100%, 20px 20px;
            background-attachment: fixed;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 50%, rgba(59, 130, 246, 0.03) 0%, transparent 70%);
            pointer-events: none;
            animation: ambient-glow 15s ease-in-out infinite;
        }
        
        @keyframes ambient-glow {
            0%, 100% { opacity: 0.2; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(1.05); }
        }
        
        .font-heading { 
            font-family: 'Space Mono', monospace; 
            letter-spacing: -0.02em;
        }
        
        .content-card {
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(30px) saturate(180%);
            animation: slide-up 0.8s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 
                0 0 0 1px rgba(255, 255, 255, 0.05),
                0 20px 60px rgba(0, 0, 0, 0.7),
                0 40px 100px rgba(59, 130, 246, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
        }
        
        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.3), rgba(147, 51, 234, 0.3), transparent);
            animation: border-shimmer 3s linear infinite;
        }
        
        @keyframes border-shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        
        .left-panel {
            background: 
                linear-gradient(135deg, rgba(59, 130, 246, 0.06) 0%, rgba(147, 51, 234, 0.06) 100%);
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        
        .left-panel::before,
        .left-panel::after {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0;
            animation: orb-float 12s ease-in-out infinite;
        }
        
        .left-panel::before {
            background: radial-gradient(circle, rgba(59, 130, 246, 0.15) 0%, transparent 70%);
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }
        
        .left-panel::after {
            background: radial-gradient(circle, rgba(147, 51, 234, 0.12) 0%, transparent 70%);
            bottom: -100px;
            left: -100px;
            animation-delay: 6s;
        }
        
        @keyframes orb-float {
            0%, 100% { 
                transform: translate(0, 0) scale(1); 
                opacity: 0.3; 
            }
            50% { 
                transform: translate(-20px, -20px) scale(1.1); 
                opacity: 0.5; 
            }
        }
        
        @keyframes slide-up {
            from { 
                opacity: 0; 
                transform: translateY(30px) scale(0.98); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0) scale(1); 
            }
        }
        
        @keyframes float {
            0%, 100% { 
                transform: translateY(0px) rotate(0deg); 
            }
            33% { 
                transform: translateY(-8px) rotate(2deg); 
            }
            66% { 
                transform: translateY(-4px) rotate(-1deg); 
            }
        }
        
        .feature-item {
            animation: fade-in 0.9s ease-out backwards;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        
        .feature-item::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 0.75rem;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(147, 51, 234, 0.1));
            opacity: 0;
            transition: opacity 0.4s ease;
        }
        
        .feature-item:hover::before {
            opacity: 1;
        }
        
        .feature-item:hover {
            transform: translateX(6px) translateY(-1px);
            background-color: rgba(255, 255, 255, 0.06);
            border-color: rgba(59, 130, 246, 0.4);
            box-shadow: 
                0 4px 16px rgba(0, 0, 0, 0.3),
                0 0 16px rgba(59, 130, 246, 0.08);
        }
        
        .feature-item:hover .feature-icon {
            transform: scale(1.1) rotate(-5deg);
            box-shadow: 
                0 0 20px currentColor,
                0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .feature-icon {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        
        .feature-item:nth-child(1) { animation-delay: 0.1s; }
        .feature-item:nth-child(2) { animation-delay: 0.2s; }
        .feature-item:nth-child(3) { animation-delay: 0.3s; }
        .feature-item:nth-child(4) { animation-delay: 0.4s; }
        
        @keyframes fade-in {
            from { 
                opacity: 0; 
                transform: translateX(-24px) translateY(6px); 
            }
            to { 
                opacity: 1; 
                transform: translateX(0) translateY(0); 
            }
        }
        
        .floating-icon {
            animation: float 6s ease-in-out infinite;
            filter: 
                drop-shadow(0 0 40px rgba(59, 130, 246, 0.6)) 
                drop-shadow(0 0 80px rgba(147, 51, 234, 0.4));
            transition: all 0.3s ease;
        }
        
        .floating-icon:hover {
            animation-play-state: paused;
            transform: scale(1.05) rotate(3deg);
        }
        
        .input-glow {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        
        .input-glow:focus {
            box-shadow: 
                0 0 0 2px rgba(0, 0, 0, 0.5), 
                0 0 0 4px rgba(59, 130, 246, 0.3);
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-wrapper::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 0.75rem;
            padding: 2px;
            background: linear-gradient(90deg, rgba(59, 130, 246, 0), rgba(59, 130, 246, 0.5), rgba(59, 130, 246, 0));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: exclude;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .input-wrapper:focus-within::before {
            opacity: 1;
        }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%) skewX(-15deg); }
            100% { transform: translateX(200%) skewX(-15deg); }
        }
        
        .shimmer-effect {
            position: relative;
            overflow: hidden;
        }
        
        .shimmer-effect::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.15), transparent);
            animation: shimmer 3s infinite;
        }
        
        .btn-gradient {
            background: linear-gradient(135deg, rgba(59, 130, 246, 1) 0%, rgba(99, 102, 241, 1) 100%);
            position: relative;
            overflow: hidden;
        }
        
        .btn-gradient::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(147, 51, 234, 0.3) 0%, rgba(59, 130, 246, 0.3) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .btn-gradient:hover::after {
            opacity: 1;
        }
        
        .glass-card {
            backdrop-filter: blur(16px) saturate(180%);
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.3s ease;
        }
        
        .glass-card:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.12);
            transform: translateY(-2px);
        }
        
        @keyframes pulse-glow {
            0%, 100% { 
                box-shadow: 0 0 20px rgba(59, 130, 246, 0.2); 
            }
            50% { 
                box-shadow: 0 0 40px rgba(59, 130, 246, 0.4); 
            }
        }
        
        /* Mobile Enhancements */
        @media (max-width: 768px) {
            body {
                padding: 0;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .content-card {
                border-radius: 1.5rem;
                max-height: 100vh;
                display: flex;
                flex-direction: column;
                margin: 1rem;
            }
            
            .mobile-header {
                padding: 2rem 1.5rem;
                background: linear-gradient(135deg, rgba(59, 130, 246, 0.08) 0%, rgba(147, 51, 234, 0.08) 100%);
                border-bottom: 1px solid rgba(255, 255, 255, 0.06);
                position: relative;
                overflow: hidden;
            }
            
            .mobile-header::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(circle, rgba(59, 130, 246, 0.1) 0%, transparent 60%);
                animation: orb-float 10s ease-in-out infinite;
            }
            
            .mobile-form-container {
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: center;
                padding: 2rem 1.5rem;
            }
            
            .floating-icon {
                display: inline-flex;
                padding: 1rem;
                background: rgba(59, 130, 246, 0.1);
                border-radius: 1.25rem;
                border: 1px solid rgba(59, 130, 246, 0.2);
            }
            
            .mobile-title {
                margin-top: 0;
            }
            
            .mobile-welcome {
                margin-bottom: 2rem;
                padding-bottom: 1.5rem;
                border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            }
            
            .btn-gradient {
                padding: 0.75rem 1rem !important;
                font-size: 0.875rem;
                gap: 0.5rem !important;
                background: rgb(37, 99, 235) !important;
            }
            
            .btn-gradient:hover {
                background: rgb(29, 78, 216) !important;
            }
            
            .btn-gradient span {
                font-size: 0.875rem;
            }
            
            .btn-gradient svg {
                width: 1rem;
                height: 1rem;
            }
        }
    </style>
</head>
<body class="dot-texture-background text-slate-300 min-h-screen flex items-center justify-center p-4">
    <div class="content-card rounded-3xl w-full max-w-5xl shadow-2xl overflow-hidden">
        <div class="grid md:grid-cols-5 md:min-h-[580px]">
            <!-- Left Panel - Branding & Features -->
            <div class="left-panel md:col-span-2 p-6 md:p-10 flex flex-col justify-center hidden md:flex relative z-10">
                <div class="mb-8">
                    <div class="flex items-center gap-4 mb-6">
                        <div>
                            <h1 class="font-heading text-4xl font-bold text-white">
                                Inventory Management
                            </h1>
                            <p class="text-slate-400 text-sm mt-1">Streamline your business operations</p>
                        </div>
                    </div>
                </div>
                
                <div class="space-y-3">
                    <div class="feature-item flex items-start gap-3 p-4 rounded-xl bg-white/[0.03] border border-white/[0.08] backdrop-blur-sm cursor-pointer">
                        <div class="feature-icon w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500/20 to-blue-600/20 flex items-center justify-center flex-shrink-0 border border-blue-500/20">
                            <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-sm mb-1">Real-time Tracking</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">Monitor inventory levels instantly</p>
                        </div>
                    </div>
                    
                    <div class="feature-item flex items-start gap-3 p-4 rounded-xl bg-white/[0.03] border border-white/[0.08] backdrop-blur-sm cursor-pointer">
                        <div class="feature-icon w-10 h-10 rounded-xl bg-gradient-to-br from-purple-500/20 to-purple-600/20 flex items-center justify-center flex-shrink-0 border border-purple-500/20">
                            <svg class="w-5 h-5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-sm mb-1">Smart Analytics</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">Data-driven business insights</p>
                        </div>
                    </div>
                    
                    <div class="feature-item flex items-start gap-3 p-4 rounded-xl bg-white/[0.03] border border-white/[0.08] backdrop-blur-sm cursor-pointer">
                        <div class="feature-icon w-10 h-10 rounded-xl bg-gradient-to-br from-green-500/20 to-green-600/20 flex items-center justify-center flex-shrink-0 border border-green-500/20">
                            <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-sm mb-1">Cost Optimization</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">Maximize profit margins</p>
                        </div>
                    </div>
                    
                    <div class="feature-item flex items-start gap-3 p-4 rounded-xl bg-white/[0.03] border border-white/[0.08] backdrop-blur-sm cursor-pointer">
                        <div class="feature-icon w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500/20 to-amber-600/20 flex items-center justify-center flex-shrink-0 border border-amber-500/20">
                            <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-white font-semibold text-sm mb-1">Secure & Reliable</h3>
                            <p class="text-slate-400 text-xs leading-relaxed">Enterprise-grade security</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 pt-6 border-t border-white/5">
                    <p class="text-xs text-slate-500 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Trusted by 1000+ businesses worldwide
                    </p>
                </div>
            </div>
            
            <!-- Right Panel - Login Form -->
            <div class="md:col-span-3 flex flex-col bg-black/20">
                <!-- Mobile Header -->
                <div class="mobile-header md:hidden">
                    <div class="relative z-10 text-center">
                        <div class="mobile-title">
                            <h1 class="font-heading text-2xl font-bold text-white mb-1">Inventory Management</h1>
                            <p class="text-sm text-slate-400">Streamline your business operations</p>
                        </div>
                    </div>
                </div>
                
                <!-- Form Container -->
                <div class="mobile-form-container md:p-12">
                    <div class="max-w-md mx-auto w-full">
                        <div class="mobile-welcome hidden md:block mb-8">
                            <h2 class="text-2xl md:text-3xl font-bold text-white mb-2">Welcome Back</h2>
                            <p class="text-slate-400">Sign in to access your dashboard</p>
                        </div>
                        
                        <div class="mobile-welcome md:hidden">
                            <h2 class="text-xl font-bold text-white mb-1">Welcome Back</h2>
                            <p class="text-sm text-slate-400">Sign in to continue</p>
                        </div>
        
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-500/10 border border-red-500/20 rounded-xl backdrop-blur-sm">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-red-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <p class="text-red-400 text-sm font-medium"><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-5">
            <div>
                <label for="username" class="block text-sm font-semibold text-slate-300 mb-2.5 flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Username
                </label>
                <div class="input-wrapper">
                    <div class="relative group">
                        <input type="text" id="username" name="username" required autofocus
                            class="input-glow w-full px-4 py-3.5 bg-white/[0.03] border border-white/10 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:border-blue-500/50 transition-all backdrop-blur-sm"
                            placeholder="Enter your username">
                    </div>
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-300 mb-2.5 flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                    Password
                </label>
                <div class="input-wrapper">
                    <div class="relative group">
                        <input type="password" id="password" name="password" required
                            class="input-glow w-full px-4 py-3.5 bg-white/[0.03] border border-white/10 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:border-blue-500/50 transition-all backdrop-blur-sm"
                            placeholder="Enter your password">
                    </div>
                </div>
            </div>
            
            <div class="flex justify-center">
            <button type="submit" 
                class="inline-flex py-3 px-8 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-all duration-200 shadow-lg shadow-blue-500/15 hover:shadow-blue-500/25 hover:scale-[1.01] active:scale-[0.99] items-center justify-center gap-2.5 mt-8 relative overflow-hidden group">
                <span class="relative text-base">Sign In</span>
                <svg class="w-5 h-5 relative group-hover:translate-x-1 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </button>
            </div>
        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-focus username field on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
        
        // Enter key handling
        document.getElementById('password').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.target.form.submit();
            }
        });
    </script>
</body>
</html>
