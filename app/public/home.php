<?php
/**
 * home.php — CHMSTORE Student Storefront
 */
require_once '../controllers/clientSideController.php';

// ========================================================
// SECURITY GUARD: Kick them out if they aren't logged in
// ========================================================
if (!ClientSideModel::isStudentLoggedIn()) {
    header('Location: studentLogin.php');
    exit;
}

// Grab the logged-in student's ID and name from the session
$studentId   = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
// ========================================================

// ========================================================
// AJAX API: HANDLE ALL STOREFRONT ACTIONS (Cart & Checkout)
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];

    if ($action === 'add_to_cart') {
        $pid = (int)$_POST['product_id'];
        $qty = (int)$_POST['quantity'];
        $success = ClientSideModel::addToCart($studentId, $pid, $qty);
        echo json_encode(['success' => $success, 'cartCount' => ClientSideModel::getCartCount($studentId)]);
        exit;
    }

    if ($action === 'load_cart') {
        $items = ClientSideModel::getCartItems($studentId);
        foreach($items as &$item) {
            $item['image'] = ClientSideController::resolveImage($item['image']);
        }
        echo json_encode(['success' => true, 'items' => $items]);
        exit;
    }

    if ($action === 'remove_item') {
        $cartId = (int)$_POST['cart_id'];
        $success = ClientSideModel::removeCartItem($cartId, $studentId);
        echo json_encode(['success' => $success, 'cartCount' => ClientSideModel::getCartCount($studentId)]);
        exit;
    }

    if ($action === 'checkout') {
        $result = ClientSideModel::checkout($studentId);
        echo json_encode($result);
        exit;
    }
}

// ========================================================
// AJAX API: FETCH PRODUCT DATA FOR THE QUICK-VIEW MODAL
// ========================================================
if (isset($_GET['ajax_product_id'])) {
    header('Content-Type: application/json');
    $id = (int)$_GET['ajax_product_id'];
    $product = ClientSideModel::getProductById($id);
    
    if ($product) {
        $product['image_resolved'] = ClientSideController::resolveImage($product['image']);
        $product['old_price'] = ClientSideController::fakeOldPrice($product['price']);
        $product['sold_label'] = ClientSideController::soldLabel($product['total_stock']);
        echo json_encode(['success' => true, 'product' => $product]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Product not found']);
    }
    exit;
}
// ========================================================

$storeData = ClientSideController::getHomePageData($_GET);

$categoryFilter = $storeData['categoryFilter'];
$search         = $storeData['search'];
$chipFilter     = $storeData['chipFilter'];
$byCategory     = $storeData['byCategory'];
$flashProducts  = $storeData['flashProducts'];
$picks          = $storeData['picks'];

// Fetch the real cart count from the database
$cartCount = ClientSideModel::getCartCount($studentId); 

$featured = [
    'Official Uniforms'   => ['icon' => 'fa-university',     'sub' => 'Standard daily wear',   'db_cat' => 'Uniforms'],
    'Athletic Department' => ['icon' => 'fa-running',        'sub' => 'Unleash your energy',   'db_cat' => 'PE Attire'],
    'CCS Department'      => ['icon' => 'fa-laptop-code',    'sub' => 'Tech & Code Exclusives','db_cat' => 'College Items'],
    'Alumni Essentials'   => ['icon' => 'fa-graduation-cap', 'sub' => 'Chic, Bold, Confident', 'db_cat' => 'Lanyards'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CHMSTORE - Shop</title>
    <link rel="stylesheet" href="css/home.css?v=4">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

    <!-- Utility Top Bar -->
    <div class="top-bar">
        <div class="top-bar-left">
            <span><i class="fas fa-mobile-alt"></i> CHMSTORE App</span>
        </div>
        <div class="top-bar-right">
            <a href="javascript:void(0);">About BAO</a>
            <a href="javascript:void(0);">Pick-up Guidelines</a>
            <span class="divider">|</span>
            
            <a href="profile.php" class="auth-link" style="text-decoration: none; font-weight: 600;">
                <i class="fas fa-user-circle"></i> <?= htmlspecialchars($studentName) ?>
            </a>
            
            <a href="studentLogout.php" class="auth-link" style="color: var(--crimson) !important;">Logout</a>
        </div>
    </div>

    <!-- Smart Pill Navigation -->
    <nav class="smart-nav" id="smartNav">
        <div class="nav-container">
            <div class="nav-brand">CHMSTORE</div>

            <form class="nav-search-wrapper" id="searchForm" method="GET" action="home.php">
                <select class="category-select" name="category">
                    <option value="all" <?= $categoryFilter==='all'?'selected':'' ?>>All Category</option>
                    <option value="Uniforms"      <?= $categoryFilter==='Uniforms'?'selected':'' ?>>Uniforms</option>
                    <option value="PE Attire"     <?= $categoryFilter==='PE Attire'?'selected':'' ?>>PE Attire</option>
                    <option value="Lanyards"      <?= $categoryFilter==='Lanyards'?'selected':'' ?>>Lanyard</option>
                    <option value="College Items" <?= $categoryFilter==='College Items'?'selected':'' ?>>College Items</option>
                </select>
                <div class="search-divider"></div>
                <input type="text" name="q" class="search-input" placeholder="Search product here..." value="<?= htmlspecialchars($search) ?>">
                <button class="search-btn" type="submit"><i class="fas fa-search"></i></button>
            </form>

            <div class="nav-icons">
                <!-- Notifications Removed. Cart is now the primary action -->
                <div class="icon-btn" id="cartTrigger">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="badge" id="navCartCount"><?= $cartCount ?></span>
                </div>
            </div>
        </div>
    </nav>

    <!-- WRAPPER FOR SPA UPDATES -->
    <main class="store-layout" id="storeMain">
        
        <!-- Personalized Hero Section -->
        <section class="hero-banner">
            <div class="hero-content">
                <span class="hero-hashtag">#CampusEssentials</span>
                <h1 class="hero-title">Ready for<br>Next Semester,<br><span><?= htmlspecialchars(explode(' ', trim($studentName))[0]) ?>?</span></h1>
                <p class="hero-subtitle">Redefine your everyday style. Official uniforms and merchandise available for pick-up.</p>
            </div>
            <div class="hero-visuals">
                <div class="display-item item-1"></div>
                <div class="display-item item-2"></div>
                <div class="display-item item-3"></div>
            </div>
        </section>

        <!-- Circular Category Strip -->
        <section class="category-strip">
            <a class="cat-circle-wrapper cat-link" href="home.php?category=Uniforms">
                <div class="cat-circle cat-img-1"></div>
                <span>Uniforms</span>
            </a>
            <a class="cat-circle-wrapper cat-link" href="home.php?category=PE Attire">
                <div class="cat-circle cat-img-2"></div>
                <span>PE Attire</span>
            </a>
            <a class="cat-circle-wrapper cat-link" href="home.php?category=Lanyards">
                <div class="cat-circle cat-img-3"></div>
                <span>Lanyards</span>
            </a>
            <a class="cat-circle-wrapper cat-link" href="home.php?category=College Items">
                <div class="cat-circle cat-img-4"></div>
                <span>College Items</span>
            </a>
            <a class="cat-circle-wrapper cat-link" href="home.php?category=all">
                <div class="cat-circle all-cat"><i class="fas fa-th-large"></i></div>
                <span>All Category</span>
            </a>
        </section>

        <!-- Flash Sale -->
        <section class="flash-sale">
            <div class="flash-header">
                <div class="flash-title-group">
                    <div class="flash-icon"><i class="fas fa-bolt"></i></div>
                    <h2>Flash Sale</h2>
                    <div class="flash-timer">
                        <span class="time-box" id="hours">08</span> <span class="colon">:</span>
                        <span class="time-box" id="minutes">17</span> <span class="colon">:</span>
                        <span class="time-box" id="seconds">56</span>
                    </div>
                </div>
                <div class="flash-controls">
                    <button class="slider-btn" id="slideLeft"><i class="fas fa-arrow-left"></i></button>
                    <button class="slider-btn dark" id="slideRight"><i class="fas fa-arrow-right"></i></button>
                </div>
            </div>

            <div class="product-carousel" id="productCarousel">
                <?php foreach ($flashProducts as $p):
                    $stock  = (int)$p['total_stock'];
                    $pct    = ClientSideController::stockPct($stock); 
                    $low    = $pct >= 90;
                    $img    = ClientSideController::resolveImage($p['image']);
                    $sold   = max(1, 15 - (int)floor($stock/3));
                    $denom  = $sold + $stock;
                ?>
                <a href="javascript:void(0);" data-product-id="<?= (int)$p['id'] ?>" class="store-card view-product-btn" style="text-decoration: none;">
                    <div class="card-image" style="background-image: url('<?= htmlspecialchars($img) ?>');">
                        <button class="wishlist-btn"><i class="fas fa-heart"></i></button>
                    </div>
                    <div class="card-details">
                        <h3 class="card-title"><?= htmlspecialchars($p['name']) ?></h3>
                        <div class="card-pricing">
                            <span class="current-price">₱<?= number_format($p['price'], 2) ?></span>
                            <span class="old-price">₱<?= number_format(ClientSideController::fakeOldPrice($p['price']), 2) ?></span>
                        </div>
                        <div class="stock-indicator">
                            <div class="stock-bar-bg">
                                <div class="stock-bar-fill" style="width: <?= $pct ?>%; <?= $low ? 'background-color: var(--crimson);' : '' ?>"></div>
                            </div>
                            <span class="stock-text" <?= $low ? 'style="color: var(--crimson); font-weight: bold;"' : '' ?>>
                                <?= $sold ?>/<?= $denom ?> Sold<?= $low ? '!' : '' ?>
                            </span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Todays Picks -->
        <section class="todays-picks">
            <div class="picks-header">
                <h2>Todays For You!</h2>
                <div class="filter-chips">
                    <?php
                    $chips = [
                        'best-seller'      => 'Best Seller',
                        'keep-stylish'     => 'Keep Stylish',
                        'special-discount' => 'Special Discount',
                        'official-store'   => 'Official Store',
                        'coveted-product'  => 'Coveted Product',
                    ];
                    foreach ($chips as $key => $label):
                        $href = 'home.php?chip=' . urlencode($key)
                              . ($categoryFilter !== 'all' ? '&category=' . urlencode($categoryFilter) : '')
                              . ($search ? '&q=' . urlencode($search) : '');
                    ?>
                        <a class="chip <?= $chipFilter === $key ? 'active' : '' ?>" href="<?= $href ?>"><?= $label ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="picks-grid">
                <?php if (empty($picks)): ?>
                    <p style="color:var(--text-muted);grid-column:1/-1;padding:30px;text-align:center;">
                        No products found<?= $search ? ' for "'.htmlspecialchars($search).'"' : '' ?>.
                    </p>
                <?php else: ?>
                    <?php foreach ($picks as $p):
                        $img = ClientSideController::resolveImage($p['image']);
                        $stock = (int)$p['total_stock'];
                        $hasDiscount = $chipFilter === 'special-discount' || ($stock >= 15);
                    ?>
                    <div class="store-card">
                        <a href="javascript:void(0);" data-product-id="<?= (int)$p['id'] ?>" class="card-clickable-area view-product-btn">
                            <div class="card-image" style="background-image: url('<?= htmlspecialchars($img) ?>');"></div>
                            <div class="card-details">
                                <h3 class="card-title"><?= htmlspecialchars($p['name']) ?></h3>
                                <div class="rating-sold">
                                    <i class="fas fa-star"></i>
                                    <span class="rating-score">4.9</span>
                                    <span class="dot-separator">•</span>
                                    <span class="sold-count"><?= ClientSideController::soldLabel($stock) ?></span>
                                </div>
                                <div class="card-pricing">
                                    <span class="current-price">₱<?= number_format($p['price'], 2) ?></span>
                                    <?php if ($hasDiscount): ?>
                                        <span class="old-price">₱<?= number_format(ClientSideController::fakeOldPrice($p['price']), 2) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                        <button class="wishlist-btn"><i class="far fa-heart"></i></button>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Featured Collections -->
        <section class="best-selling-collections">
            <h2 class="section-title" style="text-align: center; margin-bottom: 40px;">Featured Collections</h2>
            <div class="collections-wrapper">
                <div class="promo-tall-card glass-card">
                    <?php $heroProduct = $flashProducts[0] ?? null; ?>
                    <div class="promo-floating-img" style="background-image: url('<?= htmlspecialchars(ClientSideController::resolveImage($heroProduct['image'] ?? null)) ?>');"></div>
                    <div class="promo-tall-text">
                        <h3>CHMSU Varsity</h3>
                        <p>Shop, Explore, and Show your School Pride with our premium athletic gear!</p>
                        <a href="home.php?category=PE Attire" class="btn-outline cat-link" style="text-decoration:none;display:inline-block;">Explore More</a>
                    </div>
                </div>

                <div class="collections-grid">
                    <?php $idx = 1; foreach ($featured as $title => $meta):
                        $rows = $byCategory[$meta['db_cat']] ?? [];
                        $mini = array_slice($rows, 0, 3); ?>
                    <a class="collection-box cat-link" href="home.php?category=<?= urlencode($meta['db_cat']) ?>" style="text-decoration:none;color:inherit;">
                        <div class="coll-header">
                            <div class="coll-logo">
                                <i class="fas <?= $meta['icon'] ?>"></i>
                                <div class="verified-badge"><i class="fas fa-check"></i></div>
                            </div>
                            <div class="coll-info">
                                <h4><?= htmlspecialchars($title) ?></h4>
                                <p><?= htmlspecialchars($meta['sub']) ?></p>
                            </div>
                        </div>
                        <div class="coll-products">
                            <?php foreach ($mini as $m):
                                $mImg = ClientSideController::resolveImage($m['image']); ?>
                            <div class="mini-prod">
                                <div class="m-img m-<?= $idx++ ?>" style="background-image:url('<?= htmlspecialchars($mImg) ?>');background-size:cover;background-position:center;"></div>
                                <span>₱<?= number_format($m['price'], 0) ?></span>
                            </div>
                            <?php endforeach; ?>
                            <?php for ($k = count($mini); $k < 3; $k++): ?>
                            <div class="mini-prod">
                                <div class="m-img m-<?= $idx++ ?>"></div>
                                <span>—</span>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- CHECKOUT SUCCESS MODAL -->
<?php if (isset($_GET['checkout']) && $_GET['checkout'] === 'success' && isset($_SESSION['last_order'])): 
    $lastOrder = $_SESSION['last_order'];
    // Clear the session data so the modal doesn't keep appearing
    unset($_SESSION['last_order']); 
?>
<div class="success-modal-overlay" id="successModal">
    <div class="success-modal-card">
        <div class="success-animation">
            <div class="checkmark-circle">
                <div class="checkmark draw"></div>
            </div>
        </div>
        
        <h2>Order Successful!</h2>
        <p>Your order has been placed and is now being processed.</p>

        <div class="success-details-box">
            <div class="detail-item">
                <span>Order Code</span>
                <strong><?= htmlspecialchars($lastOrder['order_code']) ?></strong>
            </div>
            <div class="detail-item primary">
                <span>Pickup Code</span>
                <strong><?= htmlspecialchars($lastOrder['pickup_code']) ?></strong>
            </div>
        </div>

        <div class="success-notice">
            <i class="fas fa-info-circle"></i>
            <p>Please take a screenshot of your <strong>Pickup Code</strong>. You will need it to claim your items at the BOA office.</p>
        </div>

        <button class="btn-done" id="btnDoneManual">Great, thanks!</button>
    </div>
</div>
<?php endif; ?>

        <footer class="footer">
            <h2 class="footer-brand">CHMSTORE</h2>
            <div class="footer-bottom">
                <span class="footer-school">CHMSU</span>
                <div class="footer-socials">
                    <a href="javascript:void(0);"><i class="fab fa-facebook-f"></i></a>
                    <a href="javascript:void(0);"><i class="fab fa-instagram"></i></a>
                    <a href="javascript:void(0);"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
        </footer>
    </main>

    <!-- ========================================= -->
    <!-- SLIDE-OUT CART SIDEBAR                    -->
    <!-- ========================================= -->
    <div class="cart-sidebar-overlay" id="cartSidebarOverlay"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h3>Your Shopping Cart</h3>
            <button class="close-cart-btn" id="closeCartBtn"><i class="fas fa-times"></i></button>
        </div>
        
        <div class="cart-items-container" id="cartItemsList">
            <!-- Items loaded via AJAX -->
            <div style="text-align:center; padding:40px; color:#999;">Loading cart...</div>
        </div>

        <div class="cart-footer">
            <div class="cart-total">
                <span>Total:</span>
                <span id="cartTotalPrice">₱0.00</span>
            </div>
            <button class="checkout-btn" id="checkoutBtn">
                Proceed to Checkout <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </div>

    <!-- QUICK VIEW PRODUCT MODAL -->
    <div class="product-modal-overlay" id="productModal">
        <div class="product-modal-card">
            <button class="modal-close-btn" id="closeProductModal"><i class="fas fa-times"></i></button>
            <div class="modal-layout">
                <div class="modal-img-col">
                    <img id="modalImg" src="" alt="Product Image">
                </div>
                <div class="modal-info-col">
                    <span class="modal-category" id="modalCategory">Category</span>
                    <h2 class="modal-title" id="modalTitle">Product Name</h2>
                    
                    <div class="modal-rating">
                        <i class="fas fa-star"></i> 4.9 <span class="dot">•</span> <span id="modalSold">0 Sold</span>
                        <span class="stock-badge" id="modalStockStatus">In Stock</span>
                    </div>

                    <div class="modal-price-box">
                        <span class="modal-price" id="modalPrice">₱0.00</span>
                        <span class="modal-old-price" id="modalOldPrice">₱0.00</span>
                    </div>

                    <p class="modal-desc" id="modalDesc">Product description will appear here.</p>

                    <div class="modal-variants-section" id="modalVariantsContainer">
                        <h4>Available Options</h4>
                        <div class="variant-chips" id="modalVariantsList"></div>
                    </div>

                    <div class="modal-actions">
                        <div class="qty-selector">
                            <button id="qtyMinus"><i class="fas fa-minus"></i></button>
                            <input type="number" id="qtyInput" value="1" min="1">
                            <button id="qtyPlus"><i class="fas fa-plus"></i></button>
                        </div>
                        <!-- IMPORTANT: ADDED ID FOR AJAX ADD TO CART -->
                        <button class="add-to-cart-btn" id="modalAddToCartBtn">
                            <i class="fas fa-shopping-bag"></i> Add to Cart
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TOAST NOTIFICATION CONTAINER -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
    document.getElementById('btnDoneManual').addEventListener('click', function() {
        const modal = document.getElementById('successModal');
        if (modal) {
            modal.style.opacity = '0';
            setTimeout(() => {
                window.history.replaceState({}, document.title, window.location.pathname);
                modal.remove();
            }, 300);
        }
    });
</script>

    <script src="js/home.js"></script>
    
</body>
</html>