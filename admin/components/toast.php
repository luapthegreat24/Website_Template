<!-- Toast Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-3 pointer-events-none">
    <!-- Toasts will be inserted here -->
</div>

<style>
    .toast {
        min-width: 300px;
        max-width: 500px;
        padding: 1rem 1.5rem;
        border-radius: 0.75rem;
        box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        gap: 0.75rem;
        backdrop-filter: blur(12px);
        border: 1px solid;
        animation: slideIn 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        pointer-events: auto;
        transition: all 0.3s ease;
    }
    
    .toast:hover {
        transform: translateX(-5px);
    }
    
    .toast-success {
        background: rgba(16, 185, 129, 0.15);
        border-color: rgba(16, 185, 129, 0.3);
        color: #10b981;
    }
    
    .toast-error {
        background: rgba(239, 68, 68, 0.15);
        border-color: rgba(239, 68, 68, 0.3);
        color: #ef4444;
    }
    
    .toast-warning {
        background: rgba(245, 158, 11, 0.15);
        border-color: rgba(245, 158, 11, 0.3);
        color: #f59e0b;
    }
    
    .toast-info {
        background: rgba(59, 130, 246, 0.15);
        border-color: rgba(59, 130, 246, 0.3);
        color: #3b82f6;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
    
    .toast-exit {
        animation: slideOut 0.3s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    
    .toast-icon {
        flex-shrink: 0;
        width: 24px;
        height: 24px;
    }
    
    .toast-content {
        flex: 1;
        font-size: 0.875rem;
        font-weight: 500;
        line-height: 1.5;
    }
    
    .toast-close {
        flex-shrink: 0;
        width: 20px;
        height: 20px;
        cursor: pointer;
        opacity: 0.5;
        transition: opacity 0.2s;
    }
    
    .toast-close:hover {
        opacity: 1;
    }
</style>

<script>
    // Toast notification system
    const Toast = {
        show: function(message, type = 'info', duration = 5000) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            
            const icons = {
                success: '<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                error: '<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                warning: '<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>',
                info: '<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'
            };
            
            toast.innerHTML = `
                ${icons[type] || icons.info}
                <div class="toast-content">${message}</div>
                <svg class="toast-close" fill="none" stroke="currentColor" viewBox="0 0 24 24" onclick="Toast.close(this.parentElement)">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            `;
            
            container.appendChild(toast);
            
            if (duration > 0) {
                setTimeout(() => {
                    Toast.close(toast);
                }, duration);
            }
            
            return toast;
        },
        
        close: function(toast) {
            toast.classList.add('toast-exit');
            setTimeout(() => {
                toast.remove();
            }, 300);
        },
        
        success: function(message, duration = 5000) {
            return this.show(message, 'success', duration);
        },
        
        error: function(message, duration = 7000) {
            return this.show(message, 'error', duration);
        },
        
        warning: function(message, duration = 6000) {
            return this.show(message, 'warning', duration);
        },
        
        info: function(message, duration = 5000) {
            return this.show(message, 'info', duration);
        }
    };
    
    // Auto-show toasts from PHP session messages
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_SESSION['toast_message'])): ?>
            Toast.<?php echo $_SESSION['toast_type'] ?? 'info'; ?>('<?php echo addslashes($_SESSION['toast_message']); ?>');
            <?php 
                unset($_SESSION['toast_message']);
                unset($_SESSION['toast_type']);
            ?>
        <?php endif; ?>
    });
</script>
