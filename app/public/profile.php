<?php
require_once '../controllers/clientSideController.php';

// Force login
if (!ClientSideModel::isStudentLoggedIn()) {
    header('Location: studentLogin.php');
    exit;
}

if (session_status() === PHP_SESSION_NONE) session_start();
$studentId   = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';

// Fetch Data
$profile = ClientSideModel::getStudentProfile($studentId);
$orders  = ClientSideModel::getStudentOrders($studentId);
$flash   = ClientSideController::getFlash();
$cartCount = ClientSideModel::getCartCount($studentId); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | CHMSTORE</title>
    <link rel="stylesheet" href="css/home.css?v=5">
    <link rel="stylesheet" href="css/profile.css?v=2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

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

    <nav class="smart-nav" id="smartNav">
        <div class="nav-container">
            <a href="home.php" class="nav-brand" style="text-decoration: none;">CHMSTORE</a>

            <div class="nav-search-wrapper" style="opacity: 0; pointer-events: none;">
                </div>

            <div class="nav-icons">
                <a href="home.php" class="icon-btn" style="text-decoration: none; margin-right: 15px;" title="Back to Store">
                    <i class="fas fa-store"></i>
                </a>
                <div class="icon-btn" onclick="window.location.href='home.php'">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="badge" id="navCartCount"><?= $cartCount ?></span>
                </div>
            </div>
        </div>
    </nav>

    <main class="store-layout" style="padding-top: 100px;">
        <div class="profile-container">
            
            <div class="profile-sidebar">
                <div class="user-card">
                    <div class="user-avatar">
                        <?= strtoupper(substr($profile['full_name'], 0, 1)) ?>
                    </div>
                    <h3><?= htmlspecialchars($profile['full_name']) ?></h3>
                    <p><?= htmlspecialchars($profile['student_no']) ?></p>
                </div>
                
                <div class="nav-menu">
                    <button class="nav-btn active" onclick="switchTab('orders')"><i class="fas fa-box"></i> My Orders</button>
                    <button class="nav-btn" onclick="switchTab('security')"><i class="fas fa-shield-alt"></i> Security</button>
                </div>
            </div>

            <div class="profile-content">
                
                <?php if ($flash): ?>
                    <div class="flash-banner <?= strpos($flash['type'], 'error') !== false ? 'error' : 'success' ?>">
                        <i class="fas <?= strpos($flash['type'], 'error') !== false ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i> 
                        <?= htmlspecialchars($flash['message']) ?>
                    </div>
                <?php endif; ?>

                <div id="orders-tab" class="tab-pane active">
                    <h2>Order History</h2>
                    
                    <?php if (empty($orders)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-bag"></i>
                            <p>You haven't placed any orders yet.</p>
                            <a href="home.php" class="btn-outline" style="margin-top:20px; display:inline-block; text-decoration:none;">Start Shopping</a>
                        </div>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach ($orders as $order): ?>
                                <div class="order-card">
                                    <div class="order-header">
                                        <div>
                                            <span class="order-id"><?= htmlspecialchars($order['order_code']) ?></span>
                                            <span class="order-date"><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span>
                                        </div>
                                        <div>
                                            <span class="status-pill status-<?= strtolower(str_replace(' ', '-', $order['status'])) ?>">
                                                <?= htmlspecialchars($order['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="order-items">
                                        <?php foreach ($order['items'] as $item): ?>
                                            <div class="item-row">
                                                <img src="<?= htmlspecialchars(ClientSideController::resolveImage($item['image'])) ?>" alt="Product">
                                                <div class="item-details">
                                                    <h4><?= htmlspecialchars($item['name']) ?></h4>
                                                    <p class="variant-text"><?= htmlspecialchars($item['variant_name'] ?: 'Standard') ?> x <?= $item['quantity'] ?></p>
                                                </div>
                                                <div class="item-price">
                                                    ₱<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="order-footer">
                                        <?php if ($order['status'] === 'Ready for Pickup'): ?>
                                            <div class="pickup-code">Pickup Code: <strong><?= htmlspecialchars($order['pickup_code']) ?></strong></div>
                                        <?php else: ?>
                                            <div></div>
                                        <?php endif; ?>
                                        <div class="order-total">
                                            Total: <span>₱<?= number_format($order['total'], 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="security-tab" class="tab-pane">
                    <h2>Security Settings</h2>
                    
                    <div class="form-card">
                        <h3>Change Password</h3>
                        <form action="../controllers/clientSideController.php" method="POST">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="input-group">
                                <label>Current Password</label>
                                <input type="password" name="current_password" required>
                            </div>
                            
                            <div class="input-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" required minlength="6">
                            </div>
                            
                            <div class="input-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" required minlength="6">
                            </div>
                            
                            <button type="submit" class="btn-save">Update Password</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </main>

<script>
// Handle Tab Switching
function switchTab(tabId) {
    document.querySelectorAll('.tab-pane').forEach(tab => tab.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
    
    document.getElementById(tabId + '-tab').classList.add('active');
    event.currentTarget.classList.add('active');
}

// Handle Sticky Nav Bar Scroll Effect
window.addEventListener('scroll', function() {
    const nav = document.getElementById('smartNav');
    if (window.scrollY > 10) {
        nav.classList.add('sticky');
    } else {
        nav.classList.remove('sticky');
    }
});
</script>

</body>
</html>