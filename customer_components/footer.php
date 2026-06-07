<!-- Footer Component -->
<footer id="contact">
    <div class="footer-content">
        <div class="footer-brand">
            <h3>Bragie's</h3>
            <p>Premium skincare that combines nature's wisdom with scientific innovation for transformative results.</p>
            <div class="social-links">
                <a href="#" aria-label="Facebook">
                    <span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                    </span>
                </a>
            </div>
        </div>
    </div>
</footer>

<style>
    /* Footer */
    footer {
        background: linear-gradient(180deg, #F8FAFC 0%, #F1F5F9 100%);
        padding: clamp(4rem, 8vh, 6rem) clamp(1.5rem, 5vw, 6rem) clamp(2rem, 4vh, 3rem);
        border-top: 1px solid rgba(0, 0, 0, 0.08);
        position: relative;
        overflow: hidden;
    }
    
    footer::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, 
            transparent 0%, 
            var(--rose) 25%, 
            var(--lavender) 50%, 
            var(--mint) 75%, 
            transparent 100%);
        opacity: 0.5;
    }
    
    .footer-content {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: clamp(2rem, 4vw, 4rem);
        max-width: 1400px;
        margin: 0 auto clamp(2.5rem, 5vh, 4rem);
        animation: fadeInUp 0.6s ease-out;
    }
    
    .footer-brand {
        padding-right: clamp(1rem, 3vw, 2rem);
    }
    
    .footer-brand h3 {
        font-family: "Syne", sans-serif;
        font-size: clamp(1.75rem, 3vw, 2.25rem);
        font-weight: 800;
        background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: clamp(0.75rem, 2vh, 1rem);
        letter-spacing: -0.02em;
        position: relative;
    }
    
    .footer-brand h3::after {
        content: '✦';
        position: absolute;
        margin-left: 0.5rem;
        font-size: 0.7em;
        color: var(--mint);
        animation: sparkle 3s ease-in-out infinite;
    }
    
    .footer-brand p {
        color: rgba(15, 23, 42, 0.6);
        line-height: 1.75;
        margin-bottom: clamp(1.5rem, 3vh, 2rem);
        font-weight: 300;
        font-size: clamp(0.9rem, 1.5vw, 1rem);
        max-width: 400px;
    }
    
    .social-links {
        display: flex;
        gap: clamp(0.75rem, 1.5vw, 1rem);
        flex-wrap: wrap;
    }
    
    .social-links a {
        width: clamp(44px, 8vw, 48px);
        height: clamp(44px, 8vw, 48px);
        background: rgba(255, 255, 255, 0.6);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: clamp(1.1rem, 2vw, 1.3rem);
        color: rgba(15, 23, 42, 0.6);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        position: relative;
        overflow: hidden;
    }
    
    .social-links a::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, var(--rose) 0%, var(--lavender) 100%);
        opacity: 0;
        transition: opacity 0.3s;
    }
    
    .social-links a:hover::before {
        opacity: 1;
    }
    
    .social-links a:hover {
        color: white;
        border-color: transparent;
        transform: translateY(-4px) scale(1.05);
        box-shadow: 0 8px 24px rgba(255, 107, 157, 0.3);
    }
    
    .social-links a span {
        position: relative;
        z-index: 1;
    }
    
    .footer-section h4 {
        font-family: "Syne", sans-serif;
        font-size: clamp(1rem, 2vw, 1.15rem);
        font-weight: 700;
        margin-bottom: clamp(1.25rem, 2.5vh, 1.75rem);
        letter-spacing: -0.01em;
        color: var(--pearl);
        position: relative;
        padding-bottom: 0.5rem;
    }
    
    .footer-section h4::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 30px;
        height: 2px;
        background: linear-gradient(90deg, var(--rose), var(--lavender));
        border-radius: 2px;
    }
    
    .footer-section ul {
        list-style: none;
    }
    
    .footer-section ul li {
        margin-bottom: clamp(0.65rem, 1.5vh, 0.9rem);
        transform: translateX(0);
        transition: transform 0.3s ease;
    }
    
    .footer-section ul li:hover {
        transform: translateX(4px);
    }
    
    .footer-section a {
        color: rgba(15, 23, 42, 0.6);
        text-decoration: none;
        transition: all 0.3s ease;
        font-weight: 400;
        font-size: clamp(0.9rem, 1.5vw, 0.95rem);
        display: inline-block;
        position: relative;
    }
    
    .footer-section a::before {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 0;
        height: 1px;
        background: var(--rose);
        transition: width 0.3s ease;
    }
    
    .footer-section a:hover {
        color: var(--rose);
    }
    
    .footer-section a:hover::before {
        width: 100%;
    }
    
    .footer-bottom {
        text-align: center;
        padding-top: clamp(2rem, 4vh, 3rem);
        border-top: 1px solid rgba(0, 0, 0, 0.08);
        color: rgba(15, 23, 42, 0.5);
        font-size: clamp(0.85rem, 1.5vw, 0.9rem);
        font-weight: 300;
        animation: fadeInUp 0.8s ease-out 0.2s backwards;
    }
    
    .footer-bottom p {
        margin: 0;
        line-height: 1.6;
    }
    
    /* Responsive Footer */
    @media (max-width: 1024px) {
        .footer-content {
            grid-template-columns: 1fr;
            gap: clamp(2rem, 4vw, 3rem);
        }
        
        .footer-brand {
            padding-right: 0;
            max-width: 600px;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
        }
    }
    
    @media (max-width: 640px) {
        .footer-content {
            grid-template-columns: 1fr;
            gap: clamp(2rem, 4vh, 2.5rem);
        }
        
        .footer-brand {
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
        }
        
        .footer-brand p {
            max-width: 100%;
        }
        
        .footer-section {
            padding-bottom: 1rem;
        }
    }
</style>
