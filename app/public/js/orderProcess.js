document.addEventListener('DOMContentLoaded', () => {
    const optCash = document.getElementById('optCash');
    const optGcash = document.getElementById('optGcash');
    const cashRadio = optCash.querySelector('input[type="radio"]');
    const gcashRadio = optGcash.querySelector('input[type="radio"]');
    
    const gcashWindow = document.getElementById('gcashWindow');
    const proofInput = document.getElementById('proof_image');
    const submitBtn = document.getElementById('submitBtn');
    const form = document.getElementById('checkoutForm');

    function updateView() {
        if (gcashRadio.checked) {
            optGcash.classList.add('active');
            optCash.classList.remove('active');
            gcashWindow.style.display = 'block';
            proofInput.setAttribute('required', 'true'); // Force image upload
        } else {
            optCash.classList.add('active');
            optGcash.classList.remove('active');
            gcashWindow.style.display = 'none';
            proofInput.removeAttribute('required'); // Remove requirement for Cash
        }
    }

    optCash.addEventListener('click', () => { cashRadio.checked = true; updateView(); });
    optGcash.addEventListener('click', () => { gcashRadio.checked = true; updateView(); });

    // Loading state on submit
    form.addEventListener('submit', () => {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        submitBtn.style.opacity = '0.7';
        submitBtn.style.pointerEvents = 'none';
    });
});