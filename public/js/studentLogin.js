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