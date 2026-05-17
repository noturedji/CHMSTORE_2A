<?php
require '../controllers/adminController.php';
require_once '../models/adminModels.php';
MainController::requireLogin();

$category = $_GET['category'] ?? 'all';
$search   = $_GET['q'] ?? '';
$products = ProductModel::getAll($category==='all'?null:$category, $search ?: null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Product List | CHMSTORE</title>
    <link rel="stylesheet" href="../adminSide/css/admin_productlist.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-layout-100vh">

    <nav class="pill-navbar">
        <div class="nav-brand">
            <div class="brand-logo-placeholder">CH</div>
            <span class="brand-text">CHMSTORE</span>
        </div>
        <div class="nav-pills-container">
            <a href="adminDashboard.php"   class="nav-pill <?= basename($_SERVER['PHP_SELF']) == 'adminDashboard.php' ? 'active' : '' ?>"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="adminProductList.php" class="nav-pill <?= (basename($_SERVER['PHP_SELF']) == 'adminProductList.php' || basename($_SERVER['PHP_SELF']) == 'adminAddProduct.php') ? 'active' : '' ?>"><i class="fas fa-box"></i> Products</a>
            <a href="adminOrders.php"      class="nav-pill <?= basename($_SERVER['PHP_SELF']) == 'adminOrders.php' ? 'active' : '' ?>"><i class="fas fa-shopping-cart"></i> Orders</a>
            <a href="adminContacts.php"    class="nav-pill <?= basename($_SERVER['PHP_SELF']) == 'adminContacts.php' ? 'active' : '' ?>"><i class="fas fa-address-book"></i> Messages</a>
            <a href="adminLogout.php" class="nav-pill"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="nav-right-actions">
            <div class="admin-profile-pill">
                <div class="admin-text">
                    <span class="admin-name"><?= htmlspecialchars(UserModel::getCurrentAdmin()) ?></span>
                    <span class="admin-role">Manager</span>
                </div>
            </div>
        </div>
    </nav>

    <!-- Notification panel -->
    <div id="notifPanel" class="notif-panel">
        <div class="notif-header">
            <span>Notifications</span>
            <button id="closeNotif" class="close-notif-btn"><i class="fas fa-times"></i></button>
        </div>
        <div class="notif-tabs">
            <button class="notif-tab active">All</button>
            <button class="notif-tab">Orders</button>
            <button class="notif-tab">Stock</button>
        </div>
        <div class="notif-body">
            <p style="padding:16px;color:#888">No new notifications.</p>
        </div>
    </div>

    <main class="main-content-area">

        <div class="list-header-row">
            <h2 class="page-title">Product Catalog</h2>
            <div class="header-actions">
                <div class="list-search-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" placeholder="Search products..."
                           class="list-search-input" value="<?= htmlspecialchars($search) ?>">
                </div>
                <a href="adminAddProduct.php" class="add-product-btn" data-testid="add-product-btn">
                    <i class="fas fa-plus"></i> Add Product
                </a>
            </div>
        </div>

        <div class="list-filters">
            <button class="filter-pill <?= $category==='all'?'active':'' ?>"           data-filter="all">All Products</button>
            <button class="filter-pill <?= $category==='Uniforms'?'active':'' ?>"      data-filter="uniforms">Uniforms</button>
            <button class="filter-pill <?= $category==='PE Attire'?'active':'' ?>"     data-filter="pe attire">PE Attire</button>
            <button class="filter-pill <?= $category==='Lanyards'?'active':'' ?>"      data-filter="lanyards">Lanyards</button>
            <button class="filter-pill <?= $category==='College Items'?'active':'' ?>" data-filter="college items">College Items</button>
        </div>

        <div class="product-grid-scroll">
            <?php if (empty($products)): ?>
                <p class="empty-state">No products found.</p>
            <?php else: ?>
            <div class="product-grid-3col" id="productGrid">
                <?php foreach ($products as $p):
                    $variantNames = array_map(
                        fn($v)=>trim(($v['size']??'').' '.($v['color']??'')) ?: ($v['variant_name']??''),
                        $p['variants']);
                    $variantNames = array_values(array_filter(array_unique($variantNames)));
                    $genders = array_values(array_unique(array_column($p['variants'],'color')));
                ?>
                <div class="landscape-card"
                     data-id="<?= (int)$p['id'] ?>"
                     data-category="<?= htmlspecialchars($p['category']) ?>"
                     data-status="<?= htmlspecialchars($p['status']) ?>"
                     data-variants="<?= htmlspecialchars(implode(',',$variantNames)) ?>"
                     data-genders="<?= htmlspecialchars(implode(',',$genders) ?: 'U') ?>">
                    <div class="lc-media-section">
                        <div class="lc-main-img">
                            <img src="<?= htmlspecialchars($p['image'] ?: '../assets/images/uniformnobg.png') ?>"
                                 alt="<?= htmlspecialchars($p['name']) ?>">
                        </div>
                    </div>
                    <div class="lc-body">
                        <div class="lc-info-section">
                            <div class="lc-header-row">
                                <div class="lc-text-header">
                                    <span class="lc-category"><?= htmlspecialchars($p['category']) ?></span>
                                    <h3 class="lc-name"><?= htmlspecialchars($p['name']) ?></h3>
                                </div>
                                <span class="lc-status <?= $p['total_stock']>0?'in-stock':'out-of-stock' ?>">
                                    Stock: <?= (int)$p['total_stock'] ?>
                                </span>
                            </div>
                            <p class="lc-description-preview">
                                <?= htmlspecialchars(mb_strimwidth($p['description'] ?? '',0,120,'…')) ?>
                            </p>
                            <div class="lc-mini-row">
                                <div class="lc-mini-boxes" data-type="variants"></div>
                                <div class="lc-mini-boxes" data-type="genders"></div>
                            </div>
                            <div class="lc-bottom-row">
                                <div class="lc-price-rating">
                                    <span class="lc-price">₱<?= number_format($p['price'],2) ?></span>
                                    <span class="lc-rating-unhover"><i class="fas fa-star"></i> 4.9 <span class="sold-text">(45 sold)</span></span>
                                </div>
                                <span class="lc-status-pill <?= $p['status']==='published'?'published':'unpublished' ?>">
                                    <?= htmlspecialchars(ucfirst($p['status'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="lc-click-overlay">
                        <div class="lc-overlay-buttons">
                            <!-- Link to add product view for updating -->
                            <a href="adminAddProduct.php?id=<?= (int)$p['id'] ?>"
                               class="btn-overlay-update"
                               data-testid="update-product-<?= (int)$p['id'] ?>"><i class="fas fa-pen"></i> Update</a>
                            <button type="button" class="btn-overlay-unpublish"
                                    data-product-id="<?= (int)$p['id'] ?>"
                                    data-current-status="<?= htmlspecialchars($p['status']) ?>"
                                    data-testid="unpublish-product-<?= (int)$p['id'] ?>">
                                <i class="fas fa-eye-slash"></i>
                                <?= $p['status']==='published' ? 'Unpublish' : 'Publish' ?>
                            </button>
                            
                            <!-- NEW DELETE BUTTON -->
                            <form action="../controllers/adminController.php" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to completely delete this product? This action cannot be undone!');">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn-overlay-delete">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                            
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script src="../adminSide/js/admin_productlist.js"></script>
</body>
</html>