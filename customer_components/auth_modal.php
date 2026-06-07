<!-- Authentication Modal Component -->
<style>
    /* Auth Modal Styles */
    .auth-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        z-index: 10000;
        display: none;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .auth-modal-overlay.active {
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 1;
        padding: 1rem;
    }
    
    .auth-modal {
        background: white;
        border-radius: 0;
        box-shadow: 0 24px 64px rgba(0, 0, 0, 0.25);
        width: 100%;
        max-width: 1000px;
        max-height: 90vh;
        overflow: hidden;
        transform: scale(0.9) translateY(20px);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        position: relative;
        border: 2px solid #000000;
    }
    
    .auth-modal-overlay.active .auth-modal {
        transform: scale(1) translateY(0);
    }
    
    .auth-modal-close {
        position: absolute;
        top: 1.5rem;
        right: 1.5rem;
        width: 40px;
        height: 40px;
        border-radius: 0;
        background: #ffffff;
        border: 2px solid #000000;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        z-index: 10;
    }
    
    .auth-modal-close:hover {
        background: #000000;
        transform: rotate(90deg);
    }
    
    .auth-modal-close svg {
        width: 20px;
        height: 20px;
        stroke: #000000;
        transition: stroke 0.3s ease;
    }
    
    .auth-modal-close:hover svg {
        stroke: #ffffff;
    }
    
    /* Left Side - Visual */
    .auth-visual {
        flex: 1;
        background: #000000;
        padding: 3rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        color: white;
        position: relative;
        overflow: hidden;
    }
    
    .auth-visual::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
        animation: float 8s ease-in-out infinite;
    }
    
    @keyframes float {
        0%, 100% { transform: translate(0, 0) rotate(0deg); }
        50% { transform: translate(20px, -20px) rotate(5deg); }
    }
    
    .auth-visual-content {
        position: relative;
        z-index: 1;
    }
    
    .auth-visual h2 {
        font-family: "Syne", sans-serif;
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 1rem;
        line-height: 1.2;
        letter-spacing: -0.02em;
    }
    
    .auth-visual p {
        font-size: 1.1rem;
        opacity: 0.8;
        line-height: 1.6;
        max-width: 400px;
    }
    
    .auth-visual-icon {
        font-size: 5rem;
        margin-bottom: 1.5rem;
        opacity: 0.9;
    }
    
    /* Right Side - Forms */
    .auth-forms {
        flex: 1;
        padding: 3rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow-y: auto;
        max-height: 90vh;
        background: #ffffff;
    }
    
    .auth-forms::-webkit-scrollbar {
        width: 6px;
    }
    
    .auth-forms::-webkit-scrollbar-thumb {
        background: rgba(0, 0, 0, 0.2);
        border-radius: 0;
    }
    
    .auth-forms::-webkit-scrollbar-thumb:hover {
        background: rgba(0, 0, 0, 0.4);
    }
    
    .auth-form-container {
        display: none;
    }
    
    .auth-form-container.active {
        display: block;
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .auth-form-header {
        margin-bottom: 2rem;
    }
    
    .auth-form-title {
        font-family: "Syne", sans-serif;
        font-size: 2rem;
        font-weight: 800;
        color: #000000;
        margin-bottom: 0.5rem;
        letter-spacing: -0.02em;
    }
    
    .auth-form-subtitle {
        color: rgba(0, 0, 0, 0.6);
        font-size: 0.95rem;
    }
    
    .auth-form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .auth-form-grid.single {
        grid-template-columns: 1fr;
    }
    
    .auth-form-group {
        margin-bottom: 1rem;
    }
    
    .auth-form-label {
        display: block;
        font-weight: 600;
        color: #000000;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }
    
    .auth-required {
        color: #000000;
    }
    
    .auth-form-input {
        width: 100%;
        padding: 0.875rem 1rem;
        border: 2px solid #000000;
        border-radius: 0;
        font-size: 0.95rem;
        font-family: 'Inter', sans-serif;
        transition: all 0.3s ease;
        background: white;
    }
    
    .auth-form-input:focus {
        outline: none;
        border-color: #000000;
        background: rgba(0, 0, 0, 0.02);
    }
    
    .auth-form-input::placeholder {
        color: rgba(0, 0, 0, 0.4);
    }
    
    .auth-submit-btn {
        width: 100%;
        padding: 1rem;
        background: #000000;
        color: white;
        border: 2px solid #000000;
        border-radius: 0;
        font-size: 1rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s ease;
        font-family: 'Inter', sans-serif;
        margin-top: 0.5rem;
        letter-spacing: 0.3px;
    }
    
    .auth-submit-btn:hover {
        background: #ffffff;
        color: #000000;
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
    }
    
    .auth-submit-btn:active {
        transform: translateY(0);
    }
    
    .auth-divider {
        text-align: center;
        margin: 1.5rem 0;
        position: relative;
    }
    
    .auth-divider::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        width: 100%;
        height: 2px;
        background: #000000;
    }
    
    .auth-divider span {
        background: white;
        padding: 0 1rem;
        position: relative;
        color: rgba(0, 0, 0, 0.7);
        font-size: 0.875rem;
        font-weight: 600;
    }
    
    .auth-switch-link {
        text-align: center;
        color: rgba(0, 0, 0, 0.7);
        font-size: 0.95rem;
    }
    
    .auth-switch-link a {
        color: #000000;
        text-decoration: none;
        font-weight: 700;
        cursor: pointer;
        border-bottom: 2px solid #000000;
        padding-bottom: 2px;
        transition: all 0.3s ease;
    }
    
    .auth-switch-link a:hover {
        opacity: 0.7;
    }
    
    .auth-alert {
        padding: 0.875rem 1rem;
        border-radius: 0;
        margin-bottom: 1.25rem;
        font-size: 0.9rem;
        border: 2px solid;
    }
    
    .auth-alert-error {
        background: #fff5f5;
        color: #000000;
        border-color: #000000;
    }
    
    .auth-alert-success {
        background: #f0fff4;
        color: #000000;
        border-color: #000000;
    }
    
    .auth-password-hint {
        font-size: 0.8rem;
        color: rgba(0, 0, 0, 0.6);
        margin-top: 0.25rem;
    }
    
    /* Toast Notification */
    .auth-toast {
        position: fixed;
        top: 100px;
        right: 2rem;
        background: white;
        border-left: 4px solid #000000;
        border: 2px solid #000000;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.25);
        border-radius: 0;
        padding: 1.25rem 1.5rem;
        min-width: 300px;
        max-width: 400px;
        z-index: 10001;
        transform: translateX(450px);
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .auth-toast.show {
        transform: translateX(0);
    }
    
    .auth-toast-icon {
        width: 40px;
        height: 40px;
        background: #000000;
        border-radius: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .auth-toast-icon svg {
        width: 20px;
        height: 20px;
        stroke: white;
    }
    
    .auth-toast-content {
        flex: 1;
    }
    
    .auth-toast-title {
        font-weight: 700;
        color: #000000;
        margin-bottom: 0.25rem;
        font-size: 0.95rem;
    }
    
    .auth-toast-message {
        color: rgba(0, 0, 0, 0.7);
        font-size: 0.875rem;
    }
    
    .auth-toast-close {
        background: none;
        border: none;
        cursor: pointer;
        padding: 0.25rem;
        color: rgba(0, 0, 0, 0.5);
        transition: color 0.2s;
    }
    
    .auth-toast-close:hover {
        color: #000000;
    }
    
    .auth-toast-close svg {
        width: 18px;
        height: 18px;
    }
    
    /* Responsive */
    @media (max-width: 968px) {
        .auth-modal {
            flex-direction: column;
            max-width: 600px;
        }
        
        .auth-toast {
            top: 80px;
            right: 1rem;
            left: 1rem;
            min-width: auto;
            max-width: none;
            padding: 1rem;
            transform: translateX(calc(100% + 2rem));
        }
        
        .auth-toast-icon {
            width: 32px;
            height: 32px;
        }
        
        .auth-toast-icon svg {
            width: 16px;
            height: 16px;
        }
        
        .auth-toast-title {
            font-size: 0.875rem;
        }
        
        .auth-toast-message {
            font-size: 0.8125rem;
        }
        
        .auth-toast-close svg {
            width: 16px;
            height: 16px;
        }
        
        .auth-visual {
            padding: 2rem;
            min-height: 200px;
        }
        
        .auth-visual h2 {
            font-size: 2rem;
        }
        
        .auth-visual p {
            font-size: 1rem;
        }
        
        .auth-visual-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
        }
        
        .auth-forms {
            padding: 2rem;
        }
        
        .auth-form-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 640px) {
        .auth-modal {
            max-width: 100%;
            border-radius: 0;
        }
        
        .auth-visual {
            padding: 1.5rem;
            min-height: 150px;
        }
        
        .auth-visual h2 {
            font-size: 1.5rem;
        }
        
        .auth-visual-icon {
            font-size: 2.5rem;
        }
        
        .auth-forms {
            padding: 1.5rem;
        }
        
        .auth-form-title {
            font-size: 1.5rem;
        }
    }
</style>

<!-- Auth Modal HTML -->
<div class="auth-modal-overlay" id="authModal">
    <div class="auth-modal">
        <button class="auth-modal-close" onclick="closeAuthModal()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
        
        <!-- Left Visual Side -->
        <div class="auth-visual">
            <div class="auth-visual-content">
                <h2>Welcome to Bragie's</h2>
                <p>Discover premium skincare products designed to elevate your natural beauty</p>
            </div>
        </div>
        
        <!-- Right Forms Side -->
        <div class="auth-forms">
            <!-- Login Form -->
            <div class="auth-form-container active" id="loginForm">
                <div class="auth-form-header">
                    <h3 class="auth-form-title">Welcome Back</h3>
                    <p class="auth-form-subtitle">Please login to your account</p>
                </div>
                
                <div id="loginError" class="auth-alert auth-alert-error" style="display: none;"></div>
                
                <form method="POST" action="api/auth_login.php" onsubmit="handleLogin(event)">
                    <div class="auth-form-group">
                        <label class="auth-form-label" for="login_username">Username <span class="auth-required">*</span></label>
                        <input type="text" id="login_username" name="username" class="auth-form-input" required autocomplete="username">
                    </div>
                    
                    <div class="auth-form-group">
                        <label class="auth-form-label" for="login_password">Password <span class="auth-required">*</span></label>
                        <input type="password" id="login_password" name="password" class="auth-form-input" required autocomplete="current-password">
                    </div>
                    
                    <button type="submit" class="auth-submit-btn">Login</button>
                </form>
                
                <div class="auth-divider">
                    <span>Don't have an account?</span>
                </div>
                
                <div class="auth-switch-link">
                    <a onclick="switchToSignup()">Create an account</a>
                </div>
            </div>
            
            <!-- Signup Form -->
            <div class="auth-form-container" id="signupForm">
                <div class="auth-form-header">
                    <h3 class="auth-form-title">Create Account</h3>
                    <p class="auth-form-subtitle">Join us and start shopping</p>
                </div>
                
                <div id="signupError" class="auth-alert auth-alert-error" style="display: none;"></div>
                
                <form method="POST" action="api/auth_signup.php" onsubmit="handleSignup(event)">
                    <div class="auth-form-grid">
                        <div class="auth-form-group">
                            <label class="auth-form-label" for="signup_full_name">Full Name <span class="auth-required">*</span></label>
                            <input type="text" id="signup_full_name" name="full_name" class="auth-form-input" required autocomplete="name">
                        </div>
                        
                        <div class="auth-form-group">
                            <label class="auth-form-label" for="signup_username">Username <span class="auth-required">*</span></label>
                            <input type="text" id="signup_username" name="username" class="auth-form-input" required autocomplete="username">
                        </div>
                    </div>
                    
                    <div class="auth-form-grid">
                        <div class="auth-form-group">
                            <label class="auth-form-label" for="signup_email">Email <span class="auth-required">*</span></label>
                            <input type="email" id="signup_email" name="email" class="auth-form-input" required autocomplete="email">
                        </div>
                        
                        <div class="auth-form-group">
                            <label class="auth-form-label" for="signup_phone">Phone Number</label>
                            <input type="tel" id="signup_phone" name="phone" class="auth-form-input" autocomplete="tel">
                        </div>
                    </div>
                    
                    <div class="auth-form-grid">
                        <div class="auth-form-group">
                            <label class="auth-form-label" for="signup_password">Password <span class="auth-required">*</span></label>
                            <input type="password" id="signup_password" name="password" class="auth-form-input" required autocomplete="new-password" minlength="6">
                            <p class="auth-password-hint">Minimum 6 characters</p>
                        </div>
                        
                        <div class="auth-form-group">
                            <label class="auth-form-label" for="signup_confirm_password">Confirm Password <span class="auth-required">*</span></label>
                            <input type="password" id="signup_confirm_password" name="confirm_password" class="auth-form-input" required autocomplete="new-password">
                        </div>
                    </div>
                    
                    <button type="submit" class="auth-submit-btn">Create Account</button>
                </form>
                
                <div class="auth-divider">
                    <span>Already have an account?</span>
                </div>
                
                <div class="auth-switch-link">
                    <a onclick="switchToLogin()">Login here</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div class="auth-toast" id="authToast">
    <div class="auth-toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
    </div>
    <div class="auth-toast-content">
        <div class="auth-toast-title">Welcome back!</div>
        <div class="auth-toast-message" id="authToastMessage"></div>
    </div>
    <button class="auth-toast-close" onclick="hideToast()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
    </button>
</div>

<script>
    function showToast(message, title = 'Welcome back!') {
        const toast = document.getElementById('authToast');
        const messageEl = document.getElementById('authToastMessage');
        const titleEl = toast.querySelector('.auth-toast-title');
        
        titleEl.textContent = title;
        messageEl.textContent = message;
        
        // Show toast
        setTimeout(() => {
            toast.classList.add('show');
        }, 100);
        
        // Auto hide after 5 seconds
        setTimeout(() => {
            hideToast();
        }, 5000);
    }
    
    function hideToast() {
        const toast = document.getElementById('authToast');
        toast.classList.remove('show');
    }
    
    function openAuthModal(mode = 'login', redirect = '') {
        const modal = document.getElementById('authModal');
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Store redirect URL if provided
        if (redirect) {
            modal.setAttribute('data-redirect', redirect);
        } else {
            modal.removeAttribute('data-redirect');
        }
        
        if (mode === 'signup') {
            switchToSignup();
        } else {
            switchToLogin();
        }
    }
    
    function closeAuthModal() {
        const modal = document.getElementById('authModal');
        modal.classList.remove('active');
        document.body.style.overflow = '';
        
        // Clear forms and errors
        document.getElementById('loginForm').querySelector('form').reset();
        document.getElementById('signupForm').querySelector('form').reset();
        document.getElementById('loginError').style.display = 'none';
        document.getElementById('signupError').style.display = 'none';
    }
    
    function switchToLogin() {
        document.getElementById('loginForm').classList.add('active');
        document.getElementById('signupForm').classList.remove('active');
    }
    
    function switchToSignup() {
        document.getElementById('signupForm').classList.add('active');
        document.getElementById('loginForm').classList.remove('active');
    }
    
    // Close modal when clicking overlay
    document.getElementById('authModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeAuthModal();
        }
    });
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('authModal').classList.contains('active')) {
            closeAuthModal();
        }
    });
    
    async function handleLogin(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const errorDiv = document.getElementById('loginError');
        const modal = document.getElementById('authModal');
        const redirectUrl = modal.getAttribute('data-redirect');
        
        // Add redirect URL to form data if specified
        if (redirectUrl) {
            formData.append('redirect', redirectUrl);
        }
        
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Show welcome toast before redirect
                const userName = data.user_name || 'User';
                localStorage.setItem('showWelcomeToast', 'true');
                localStorage.setItem('welcomeUserName', userName);
                localStorage.setItem('welcomeTitle', 'Welcome back!');
                
                // Force a full page reload to update navigation
                window.location.replace(data.redirect || 'index.php');
            } else {
                errorDiv.textContent = data.message || 'Login failed. Please try again.';
                errorDiv.style.display = 'block';
            }
        } catch (error) {
            errorDiv.textContent = 'An error occurred. Please try again.';
            errorDiv.style.display = 'block';
        }
    }
    
    async function handleSignup(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        const errorDiv = document.getElementById('signupError');
        
        // Check password match
        const password = formData.get('password');
        const confirmPassword = formData.get('confirm_password');
        
        if (password !== confirmPassword) {
            errorDiv.textContent = 'Passwords do not match';
            errorDiv.style.display = 'block';
            return;
        }
        
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Show welcome toast before redirect
                const userName = data.user_name || 'User';
                localStorage.setItem('showWelcomeToast', 'true');
                localStorage.setItem('welcomeUserName', userName);
                localStorage.setItem('welcomeTitle', 'Account Created!');
                
                // Force a full page reload to update navigation
                window.location.replace(data.redirect || 'index.php');
            } else {
                errorDiv.textContent = data.message || 'Registration failed. Please try again.';
                errorDiv.style.display = 'block';
            }
        } catch (error) {
            errorDiv.textContent = 'An error occurred. Please try again.';
            errorDiv.style.display = 'block';
        }
    }
</script>
