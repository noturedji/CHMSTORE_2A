<?php
require '../controllers/adminController.php';
require_once '../models/adminModels.php';
MainController::requireLogin();

// Reusing the stats model from orders for the dashboard overview
$stats = OrderModel::getDashboardStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Dashboard | CHMSTORE</title>
    <!-- Linked to the NEW dedicated dashboard CSS -->
    <link rel="stylesheet" href="../adminSide/css/admin_dashboard.css"> 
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
            <button class="notif-tab">System</button>
        </div>
        <div class="notif-body">
            <div class="empty-state">
                <i class="fas fa-check-circle" style="font-size: 2rem; color: var(--forest-green); margin-bottom: 10px;"></i>
                <p>All caught up.</p>
            </div>
        </div>
    </div>

    <main class="main-content-area">
        <div class="welcome-banner">
            <div class="welcome-text">
                <h2 class="page-title">Welcome back, <?= htmlspecialchars(UserModel::getCurrentAdmin()) ?>!</h2>
                <p>Here is what is happening in the CHMSTORE today. Review your incoming orders and manage inventory efficiently.</p>
            </div>
            <div class="welcome-icon">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>

        <div class="dashboard-cards-grid">
            <div class="dashboard-card">
                <div class="card-icon" style="color: var(--accent-blue); background: #e0eaf5;">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="card-data">
                    <span class="dash-value"><?= (int)$stats['total_orders'] ?></span>
                    <span class="dash-label">Total Orders Today</span>
                </div>
            </div>
            <div class="dashboard-card">
                <div class="card-icon" style="color: var(--s-pending); background: #fff4e0;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="card-data">
                    <span class="dash-value"><?= (int)$stats['pending'] ?></span>
                    <span class="dash-label">Pending / Processing</span>
                </div>
            </div>
            <div class="dashboard-card">
                <div class="card-icon" style="color: var(--s-ready); background: #f3e8ff;">
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="card-data">
                    <span class="dash-value"><?= (int)$stats['ready'] ?></span>
                    <span class="dash-label">Ready for Pickup</span>
                </div>
            </div>
            <div class="dashboard-card">
                <div class="card-icon" style="color: var(--forest-green); background: #e6f4ea;">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="card-data">
                    <span class="dash-value">₱<?= number_format($stats['revenue'], 2) ?></span>
                    <span class="dash-label">Total Revenue Today</span>
                </div>
            </div>
        </div>

        <div class="quick-actions-section">
            <h3 class="section-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
            <div class="quick-actions-grid">
                <a href="adminAddProduct.php" class="action-card">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add New Product</span>
                </a>
                <a href="adminOrders.php" class="action-card">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Review Pending Orders</span>
                </a>
                <a href="adminContacts.php" class="action-card">
                    <i class="fas fa-envelope-open-text"></i>
                    <span>Check Student Messages</span>
                </a>
                <a href="adminProductList.php" class="action-card">
                    <i class="fas fa-boxes"></i>
                    <span>Manage Inventory</span>
                </a>
            </div>
        </div>
    </main>

</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const notifTrigger = document.getElementById("notifTrigger");
        const notifPanel   = document.getElementById("notifPanel");
        const closeNotif   = document.getElementById("closeNotif");

        if (notifTrigger && notifPanel) {
            notifTrigger.addEventListener("click", e => { 
                e.stopPropagation(); 
                notifPanel.classList.toggle("show"); 
            });
            closeNotif && closeNotif.addEventListener("click", e => { 
                e.stopPropagation(); 
                notifPanel.classList.remove("show"); 
            });
            notifPanel.addEventListener("click", e => e.stopPropagation());
            document.addEventListener("click", () => notifPanel.classList.remove("show"));
        }
    });
</script>
</body>
</html>