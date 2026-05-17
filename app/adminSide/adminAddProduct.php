<?php
require '../controllers/adminController.php';
require_once '../models/adminModels.php';
MainController::requireLogin();

$editing  = false;
$product  = null;
$variants = [];

// Keep GET logic for fetching product details to prefill the form
if (!empty($_GET['id'])) {
    $product = ProductModel::getById((int)$_GET['id']);
    if ($product) { 
        $editing = true; 
        $variants = $product['variants']; 
    }
}

$initialImage = $product['image'] ?? '../assets/images/uniformnobg.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?= $editing?'Edit':'Add' ?> Product | CHMSTORE</title>
    <link rel="stylesheet" href="../adminSide/css/admin_addproduct.css">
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
        <a href="adminLogout.php"      class="nav-pill"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    
    <div class="nav-right-actions">
        <!-- The bell icon ensures the layout doesn't shift -->
        <button id="notifTrigger" class="notification-bell">
            <i class="fas fa-bell"></i>
        </button>
        <div class="admin-profile-pill">
            <div class="admin-text">
                <span class="admin-name"><?= htmlspecialchars(UserModel::getCurrentAdmin()) ?></span>
                <span class="admin-role">Manager</span>
            </div>
        </div>
    </div>
</nav>

    <!-- Notification panel (gin hukas ko) -->


    <main class="main-content-area">
        <div class="page-title-row">
            <h2><?= $editing?'Edit Product':'Add New Product' ?></h2>
            <a href="adminProductList.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to list</a>
        </div>

        <!-- FORM ACTION ROUTES TO CONTROLLER -->
        <form id="productForm" action="../controllers/adminController.php?method=addProduct" method="POST" enctype="multipart/form-data" data-testid="product-form">
            
            <?php if($editing): ?>
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <?php endif; ?>

            <!-- IMAGE UPLOADER -->
            <section class="form-card">
                <h3>Product Images</h3>
                <div class="image-uploader-wrapper">
                    <div id="mainPreviewContainer" class="main-preview <?= $editing?'has-image':'' ?>">
                        <img id="mainPreviewImage" src="<?= htmlspecialchars($initialImage) ?>" alt="Main preview">
                    </div>
                    <div class="thumb-strip">
                        <div class="thumb-box <?= $editing?'active':'empty' ?>">
                            <?php if ($editing): ?>
                                <img src="<?= htmlspecialchars($initialImage) ?>" alt="thumb">
                            <?php endif; ?>
                        </div>
                        <div class="thumb-box empty"></div>
                        <div class="thumb-box empty"></div>
                        <div class="thumb-box empty"></div>
                    </div>
                    <input type="file" id="imageUploadInput" name="image" accept="image/*" hidden>
                    <input type="hidden" name="existing_image" value="<?= htmlspecialchars($initialImage) ?>">
                </div>
            </section>

            <!-- BASIC INFO -->
            <section class="form-card">
                <h3>Basic Information</h3>
                <div class="input-group">
                    <label>Product Name <span id="nameWarning" class="warning-inline" style="display:none">— required</span></label>
                    <input id="mainProductName" type="text" name="name"
                           value="<?= htmlspecialchars($product['name'] ?? '') ?>"
                           placeholder="e.g. BSIT Polo Shirt" required>
                </div>

                <div class="input-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>

                <div class="input-row">
                    <div class="input-group">
                        <label>Category</label>
                        <select id="categorySelect" name="category">
                            <?php foreach (['Uniforms','PE Attire','Lanyards','College Items'] as $c): ?>
                                <option value="<?= $c ?>" <?= (($product['category'] ?? 'Uniforms')===$c)?'selected':'' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="categoryActionBtns" class="category-action-btns">
                            <button id="addCategoryBtn" type="button"    class="btn-mini"><i class="fas fa-plus"></i> Add</button>
                            <button id="deleteCategoryBtn" type="button" class="btn-mini danger"><i class="fas fa-trash"></i> Delete</button>
                        </div>
                        <div id="newCategoryInputArea" style="display:none;margin-top:8px">
                            <input id="newCategoryName" type="text" placeholder="New category name">
                            <button id="confirmAddCategory" type="button" class="btn-mini">OK</button>
                            <button id="cancelAddCategory"  type="button" class="btn-mini">Cancel</button>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Base Price (₱)</label>
                        <input type="number" step="0.01" min="0" name="price"
                               value="<?= htmlspecialchars($product['price'] ?? '0.00') ?>" required>
                    </div>

                    <div class="input-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="published"   <?= (($product['status']??'published')==='published')?'selected':'' ?>>Published</option>
                            <option value="unpublished" <?= (($product['status']??'')==='unpublished')?'selected':'' ?>>Unpublished</option>
                        </select>
                    </div>
                </div>
            </section>

            <!-- VARIANTS MATRIX -->
            <section class="form-card">
                <h3>Variants</h3>

                <div id="apparelControls" class="variant-picker-row">
                    <div class="picker-column">
                        <label>Size</label>
                        <div class="size-boxes">
                            <?php foreach (['XS','S','M','L','XL','XXL'] as $sz): ?>
                                <div class="size-box" data-size="<?= $sz ?>"><?= $sz ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="picker-column">
                        <label>Gender</label>
                        <div class="gender-boxes">
                            <div class="gender-box" data-gender="Male">Male</div>
                            <div class="gender-box" data-gender="Female">Female</div>
                            <div class="gender-box active" data-gender="Unisex">Unisex</div>
                        </div>
                    </div>
                    <div class="picker-column">
                        <label>&nbsp;</label>
                        <button id="addApparelVariantBtn" type="button" class="btn-primary btn-mini" disabled>
                            <i class="fas fa-plus"></i> Add Variant
                        </button>
                    </div>
                </div>

                <div id="nonApparelControls" style="display:none">
                    <p class="hint">For Lanyards / College Items use "Add Custom Variant" below.</p>
                </div>

                <button id="addCustomVariantBtn" type="button" class="btn-secondary btn-mini">
                    <i class="fas fa-plus"></i> Add Custom Variant
                </button>

                <div class="matrix-wrapper">
                    <table class="variant-matrix">
                        <thead>
                            <tr>
                                <th>Variant</th><th>SKU</th><th>Price (₱)</th><th>Stock</th><th>Low-stock threshold</th><th></th>
                            </tr>
                        </thead>
                        <tbody id="variantTableBody">
                            <?php if ($editing && $variants): ?>
                                <?php foreach ($variants as $v):
                                    $vname = $v['variant_name'] ?: trim(($v['size']??'').' '.($v['color']??'')); ?>
                                <tr data-variant="<?= htmlspecialchars($vname) ?>">
                                    <td><input type="text"   name="variants[<?= (int)$v['id'] ?>][variant_name]" class="matrix-input" value="<?= htmlspecialchars($vname) ?>"></td>
                                    <td><input type="text"   name="variants[<?= (int)$v['id'] ?>][sku]"          class="matrix-input" value="<?= htmlspecialchars($v['sku']) ?>"></td>
                                    <td><input type="number" step="0.01" name="variants[<?= (int)$v['id'] ?>][price]" class="matrix-input" value="<?= htmlspecialchars($v['price']) ?>"></td>
                                    <td><input type="number" name="variants[<?= (int)$v['id'] ?>][stock]"        class="matrix-input" value="<?= (int)$v['stock'] ?>"></td>
                                    <td><input type="number" name="variants[<?= (int)$v['id'] ?>][low_stock]"    class="matrix-input" value="5"></td>
                                    <td>
                                        <input type="hidden" name="variants[<?= (int)$v['id'] ?>][size]"  value="<?= htmlspecialchars($v['size']) ?>">
                                        <input type="hidden" name="variants[<?= (int)$v['id'] ?>][color]" value="<?= htmlspecialchars($v['color']) ?>">
                                        <button type="button" class="btn-delete-variant"><i class="fas fa-trash-alt"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr class="empty-matrix-row"><td colspan="6">Select size &amp; gender to add variant</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- TAGS DRAWER (optional) -->
            <section class="form-card">
                <div class="drawer-toggle-row">
                    <button id="openTagsDrawerBtn" type="button" class="btn-secondary">
                        <i class="fas fa-tags"></i> Manage Tags & Collections
                    </button>
                    <div class="collection-toggle-row">
                        <label class="switch">
                            <input id="collectionToggle" type="checkbox">
                            <span class="slider"></span>
                        </label>
                        <span>Collection: <strong id="collectionStatusLabel">Off</strong></span>
                    </div>
                </div>
                <div id="collectionGroupArea" style="display:none">
                    <input type="text" placeholder="Collection name" name="collection_name">
                </div>
            </section>

            <!-- ACTION BAR -->
            <div class="form-action-bar">
                <a href="adminProductList.php" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary" data-testid="save-product-btn">
                    <?= $editing ? 'Update Product' : 'Add Product' ?>
                </button>
            </div>
        </form>
    </main>
</div>

<!-- TAGS DRAWER -->
<div id="tagsDrawerOverlay" class="drawer-overlay">
    <div class="drawer-panel">
        <div class="drawer-header">
            <h3>Tags</h3>
            <button id="closeTagsDrawerBtn" type="button"><i class="fas fa-times"></i></button>
        </div>
        <div class="drawer-body">
            <div class="tags-chip-grid">
                <?php foreach (['new','sale','bestseller','limited','restock','bulk-discount'] as $t): ?>
                    <span class="tag-chip"><?= $t ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="drawer-footer">
            <button id="cancelTagsDrawer" type="button" class="btn-secondary">Cancel</button>
            <button id="saveTagsDrawer"   type="button" class="btn-primary">Save</button>
        </div>
    </div>
</div>

<script src="../adminSide/js/admin_addproduct.js"></script>
</body>
</html>