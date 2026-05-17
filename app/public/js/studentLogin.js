document.addEventListener("DOMContentLoaded", () => {
    // Check URL parameters for registration errors on load
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('error') === 'email_exists') {
        toggleForms();
    }
});

// Function to slide between Login and Register views
function toggleForms() {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    
    if (loginForm.classList.contains('active')) {
        loginForm.classList.remove('active');
        registerForm.classList.add('active');
    } else {
        registerForm.classList.remove('active');
        loginForm.classList.add('active');
    }
}

document.addEventListener("DOMContentLoaded", function() {
    // Look for ANY OTP input on the page (works for both Register and Login modals)
    const otpInput = document.querySelector('input[name="otp_code"]');
    
    if (otpInput) {
        const otpForm = otpInput.closest('form');
        
        // Auto-focus the input as soon as the modal appears
        setTimeout(() => { 
            otpInput.focus(); 
        }, 100);

        // Filter input to ONLY allow numbers
        otpInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');

            // Auto-submit when exactly 6 digits are entered
            if (this.value.length === 6) {
                const btn = otpForm.querySelector('.btn-verify');
                if (btn) {
                    btn.innerHTML = 'Verifying <i class="fas fa-spinner fa-spin"></i>';
                    btn.style.opacity = '0.8';
                }
                otpForm.submit();
            }
        });
    }

    // Smooth close animation when clicking Cancel (Works for both cancel forms)
    const cancelForms = document.querySelectorAll('form[action*="cancel_"]');
    cancelForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault(); 
            
            const modalOverlay = this.closest('.otp-modal-overlay');
            if (modalOverlay) {
                modalOverlay.style.opacity = '0';
                modalOverlay.style.visibility = 'hidden';
                modalOverlay.querySelector('.otp-modal-card').style.transform = 'translateY(20px) scale(0.95)';
                modalOverlay.querySelector('.otp-modal-card').style.transition = 'all 0.3s ease';
            }

            setTimeout(() => { this.submit(); }, 300);
        });
    });
});