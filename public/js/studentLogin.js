// js/studentLogin.js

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
    const otpInput = document.querySelector('input[name="otp_code"]');
    const otpForm = otpInput ? otpInput.closest('form') : null;
    const cancelForm = document.querySelector('form[action*="cancel_registration"]');
    const modalOverlay = document.getElementById('otpModal');

    if (otpInput) {
        // Auto-focus the input as soon as the modal appears
        setTimeout(() => {
            otpInput.focus();
        }, 100);

        // Filter input to ONLY allow numbers
        otpInput.addEventListener('input', function(e) {
            // Remove any non-numeric characters
            this.value = this.value.replace(/[^0-9]/g, '');

            // Auto-submit when exactly 6 digits are entered
            if (this.value.length === 6) {
                // Optional: Add a brief loading state to the button
                const btn = otpForm.querySelector('.btn-verify');
                btn.innerHTML = 'Verifying <i class="fas fa-spinner fa-spin"></i>';
                btn.style.opacity = '0.8';
                
                // Submit the form
                otpForm.submit();
            }
        });
    }

    // Smooth close animation when clicking Cancel
    if (cancelForm && modalOverlay) {
        cancelForm.addEventListener('submit', function(e) {
            e.preventDefault(); // Stop instant submission
            
            // Fade out the modal
            modalOverlay.style.opacity = '0';
            modalOverlay.style.visibility = 'hidden';
            modalOverlay.querySelector('.otp-modal-card').style.transform = 'translateY(20px) scale(0.95)';
            modalOverlay.querySelector('.otp-modal-card').style.transition = 'all 0.3s ease';

            // Wait for animation to finish, then submit the cancel request to PHP
            setTimeout(() => {
                this.submit();
            }, 300);
        });
    }
});