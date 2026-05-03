document.addEventListener("DOMContentLoaded", () => {
    
    // ==========================================
    // 1. TOAST NOTIFICATION SYSTEM
    // ==========================================
    function showToast(message) {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = `<i class="fas fa-check-circle"></i> <span>${message}</span>`;
        container.appendChild(toast);
        
        // Trigger reflow to start animation
        setTimeout(() => toast.classList.add('show'), 10);
        
        // Remove the toast after 3 seconds
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 400); // Wait for sliding animation to finish
        }, 3000);
    }

    // ==========================================
    // 2. SINGLE PAGE APP (SPA) ROUTING LOGIC
    // ==========================================
    const storeMain = document.getElementById('storeMain');

    async function navigateTo(url) {
        storeMain.classList.add('loading'); 
        try {
            const response = await fetch(url);
            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newMain = doc.querySelector('#storeMain');
            if(newMain) {
                storeMain.innerHTML = newMain.innerHTML;
                window.history.pushState({path: url}, '', url);
                initCarousel();
            }
        } catch (error) { console.error("Navigation failed", error); }
        storeMain.classList.remove('loading'); 
    }

    // STRICT EVENT DELEGATION
    document.addEventListener('click', (e) => {
        const chip = e.target.closest('.chip');
        if (chip) { e.preventDefault(); navigateTo(chip.getAttribute('href')); return; }

        const catLink = e.target.closest('.cat-link');
        if (catLink) { e.preventDefault(); navigateTo(catLink.getAttribute('href')); return; }
        
        const wishlistBtn = e.target.closest('.wishlist-btn');
        if (wishlistBtn) {
            e.preventDefault(); e.stopPropagation();
            wishlistBtn.classList.toggle('active');
            const icon = wishlistBtn.querySelector('i');
            if (wishlistBtn.classList.contains('active')) icon.classList.replace('far', 'fas');
            else icon.classList.replace('fas', 'far');
            return;
        }

        const viewBtn = e.target.closest('.view-product-btn');
        if (viewBtn) {
            e.preventDefault(); e.stopPropagation(); 
            openProductModal(viewBtn.getAttribute('data-product-id'));
            return;
        }

        const removeBtn = e.target.closest('.remove-item-btn');
        if (removeBtn) {
            removeFromCart(removeBtn.getAttribute('data-cart-id'));
        }
    });

    // ==========================================
    // 3. PRODUCT QUICK VIEW MODAL LOGIC
    // ==========================================
    const productModal = document.getElementById('productModal');
    const closeProductModal = document.getElementById('closeProductModal');
    const addToCartBtn = document.getElementById('modalAddToCartBtn');
    let currentProductId = null; 

    async function openProductModal(id) {
        currentProductId = id;
        document.getElementById('modalTitle').innerText = "Loading...";
        productModal.classList.add('show');
        document.getElementById('qtyInput').value = 1; 

        try {
            const response = await fetch(`home.php?ajax_product_id=${id}`);
            const data = await response.json();

            if (data.success) {
                const p = data.product;
                document.getElementById('modalImg').src = p.image_resolved;
                document.getElementById('modalCategory').innerText = p.category;
                document.getElementById('modalTitle').innerText = p.name;
                document.getElementById('modalPrice').innerText = '₱' + parseFloat(p.price).toFixed(2);
                
                const oldPriceEl = document.getElementById('modalOldPrice');
                if (p.old_price > p.price) {
                    oldPriceEl.innerText = '₱' + parseFloat(p.old_price).toFixed(2);
                    oldPriceEl.style.display = 'inline';
                } else { oldPriceEl.style.display = 'none'; }

                document.getElementById('modalSold').innerText = p.sold_label;
                document.getElementById('modalDesc').innerText = p.description || 'No description available.';
                
                const stockBadge = document.getElementById('modalStockStatus');
                if (p.total_stock > 0) {
                    stockBadge.innerText = 'In Stock (' + p.total_stock + ')';
                    stockBadge.className = 'stock-badge';
                    addToCartBtn.disabled = false;
                    addToCartBtn.style.opacity = '1';
                } else {
                    stockBadge.innerText = 'Out of Stock';
                    stockBadge.className = 'stock-badge out';
                    addToCartBtn.disabled = true;
                    addToCartBtn.style.opacity = '0.5';
                }

                const variantsList = document.getElementById('modalVariantsList');
                variantsList.innerHTML = ''; 
                if (p.variants && p.variants.length > 0) {
                    p.variants.forEach((v, index) => {
                        const name = (v.size + ' ' + v.color).trim() || v.variant_name || 'Standard';
                        const chip = document.createElement('div');
                        chip.className = 'variant-chip' + (index === 0 ? ' active' : '');
                        chip.innerText = name;
                        chip.onclick = () => {
                            document.querySelectorAll('.variant-chip').forEach(c => c.classList.remove('active'));
                            chip.classList.add('active');
                        };
                        variantsList.appendChild(chip);
                    });
                } else {
                    variantsList.innerHTML = '<span style="color:#888; font-size:0.85rem;">Standard Issue</span>';
                }
            } else {
                alert("Failed to load product.");
                productModal.classList.remove('show');
            }
        } catch (error) { console.error(error); productModal.classList.remove('show'); }
    }

    if (closeProductModal) {
        closeProductModal.addEventListener('click', () => productModal.classList.remove('show'));
        productModal.addEventListener('click', (e) => { if (e.target === productModal) productModal.classList.remove('show'); });
    }

    const qtyInput = document.getElementById('qtyInput');
    document.getElementById('qtyMinus')?.addEventListener('click', () => { if(qtyInput.value > 1) qtyInput.value--; });
    document.getElementById('qtyPlus')?.addEventListener('click', () => { qtyInput.value++; });

    // ==========================================
    // 4. CART & CHECKOUT LOGIC (AJAX)
    // ==========================================
    const cartTrigger = document.getElementById('cartTrigger');
    const cartSidebar = document.getElementById('cartSidebar');
    const cartSidebarOverlay = document.getElementById('cartSidebarOverlay');
    const closeCartBtn = document.getElementById('closeCartBtn');
    const navCartCount = document.getElementById('navCartCount');
    const cartItemsList = document.getElementById('cartItemsList');
    const cartTotalPrice = document.getElementById('cartTotalPrice');
    const checkoutBtn = document.getElementById('checkoutBtn');

    function openCart() {
        cartSidebarOverlay.classList.add('show');
        cartSidebar.classList.add('open');
        loadCartItems();
    }
    function closeCart() {
        cartSidebarOverlay.classList.remove('show');
        cartSidebar.classList.remove('open');
    }
    
    // THIS BINDS THE CART CLICK TO OPEN THE SIDEBAR
    if (cartTrigger) cartTrigger.addEventListener('click', openCart);
    if (closeCartBtn) closeCartBtn.addEventListener('click', closeCart);
    if (cartSidebarOverlay) cartSidebarOverlay.addEventListener('click', closeCart);

    // Add To Cart Action + Animation
    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', async () => {
            const qty = parseInt(qtyInput.value);
            const formData = new URLSearchParams();
            formData.append('ajax_action', 'add_to_cart');
            formData.append('product_id', currentProductId);
            formData.append('quantity', qty);

            try {
                const response = await fetch('home.php', { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) {
                    navCartCount.innerText = data.cartCount;
                    productModal.classList.remove('show'); // Close Modal
                    
                    // 1. Show the beautiful Toast Notification
                    showToast("Item added to your cart!");
                    
                    // 2. Bounce the Cart Icon
                    const cartIcon = cartTrigger.querySelector('i');
                    cartIcon.classList.remove('cart-bounce');
                    void cartIcon.offsetWidth; // Trigger magic reflow to restart animation
                    cartIcon.classList.add('cart-bounce');
                }
            } catch (err) { console.error(err); }
        });
    }

    async function loadCartItems() {
        cartItemsList.innerHTML = '<div style="text-align:center; padding:40px; color:#999;">Loading...</div>';
        try {
            const formData = new URLSearchParams();
            formData.append('ajax_action', 'load_cart');
            
            const response = await fetch('home.php', { method: 'POST', body: formData });
            const data = await response.json();
            
            if (data.success) {
                cartItemsList.innerHTML = '';
                let total = 0;

                if (data.items.length === 0) {
                    cartItemsList.innerHTML = '<div style="text-align:center; padding:40px; color:#999;"><i class="fas fa-shopping-cart" style="font-size:3rem; margin-bottom:15px; opacity:0.5;"></i><br>Your cart is empty.</div>';
                    checkoutBtn.style.opacity = '0.5';
                    checkoutBtn.disabled = true;
                } else {
                    checkoutBtn.style.opacity = '1';
                    checkoutBtn.disabled = false;

                    data.items.forEach(item => {
                        total += (parseFloat(item.price) * parseInt(item.quantity));
                        cartItemsList.innerHTML += `
                            <div class="cart-item">
                                <div class="cart-item-img" style="background-image: url('${item.image}')"></div>
                                <div class="cart-item-info">
                                    <div class="cart-item-title">${item.name}</div>
                                    <div class="cart-item-price">₱${parseFloat(item.price).toFixed(2)}</div>
                                    <div class="cart-item-controls">
                                        <span class="cart-item-qty">Qty: ${item.quantity}</span>
                                        <button class="remove-item-btn" data-cart-id="${item.cart_id}">Remove</button>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                }
                cartTotalPrice.innerText = '₱' + total.toFixed(2);
            }
        } catch (err) { console.error(err); }
    }

    async function removeFromCart(cartId) {
        const formData = new URLSearchParams();
        formData.append('ajax_action', 'remove_item');
        formData.append('cart_id', cartId);

        try {
            const response = await fetch('home.php', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                navCartCount.innerText = data.cartCount || 0;
                loadCartItems(); 
            }
        } catch (err) { console.error(err); }
    }

    // ==========================================
    // Updated Checkout Action (Redirect to Order Process)
    // ==========================================
    if (checkoutBtn) {
        // We remove any old listeners by cloning and replacing the button
        const newCheckoutBtn = checkoutBtn.cloneNode(true);
        checkoutBtn.parentNode.replaceChild(newCheckoutBtn, checkoutBtn);

        newCheckoutBtn.addEventListener('click', (e) => {
            e.preventDefault(); // Stop any background AJAX
            e.stopPropagation();

            // Provide immediate visual feedback
            newCheckoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Moving to Checkout...';
            newCheckoutBtn.style.backgroundColor = "#0a5c36";
            newCheckoutBtn.disabled = true;

            // Force the browser to go to the new page
            window.location.href = 'orderProcess.php';
        });
    }

    // ==========================================
    // 5. CAROUSEL & TIMERS
    // ==========================================
    function initCarousel() {
        const carousel = document.getElementById('productCarousel');
        const slideLeftBtn = document.getElementById('slideLeft');
        const slideRightBtn = document.getElementById('slideRight');
        if (carousel && slideLeftBtn && slideRightBtn) {
            const scrollAmount = 300; 
            const newLeft = slideLeftBtn.cloneNode(true);
            slideLeftBtn.parentNode.replaceChild(newLeft, slideLeftBtn);
            const newRight = slideRightBtn.cloneNode(true);
            slideRightBtn.parentNode.replaceChild(newRight, slideRightBtn);
            newLeft.addEventListener('click', () => carousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' }));
            newRight.addEventListener('click', () => carousel.scrollBy({ left: scrollAmount, behavior: 'smooth' }));
        }
    }
    initCarousel(); 

    const smartNav = document.getElementById("smartNav");
    let lastScrollY = window.scrollY;
    if (smartNav) {
        window.addEventListener("scroll", () => {
            const currentScrollY = window.scrollY;
            if (currentScrollY > 45) smartNav.classList.add("sticky");
            else smartNav.classList.remove("sticky");
            if (currentScrollY > lastScrollY && currentScrollY > 150) smartNav.classList.add("hidden");
            else smartNav.classList.remove("hidden");
            lastScrollY = currentScrollY;
        });
    }

    function closeSuccessModal() {
    const modal = document.getElementById('successModal');
    if (modal) {
        modal.style.opacity = '0';
        modal.style.transition = '0.3s';
        setTimeout(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
            modal.remove();
        }, 300);
    }
}

    const hoursEl = document.getElementById('hours');
    if (hoursEl) {
        const minutesEl = document.getElementById('minutes');
        const secondsEl = document.getElementById('seconds');
        let totalSeconds = (8 * 3600) + (17 * 60) + 56;
        setInterval(() => {
            if (totalSeconds <= 0) return; 
            totalSeconds--;
            hoursEl.innerText = Math.floor(totalSeconds / 3600).toString().padStart(2, '0');
            minutesEl.innerText = Math.floor((totalSeconds % 3600) / 60).toString().padStart(2, '0');
            secondsEl.innerText = (totalSeconds % 60).toString().padStart(2, '0');
        }, 1000);
    }
});

