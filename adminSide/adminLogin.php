<?php
require '../controller/Controller.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['adminUsername'] ?? '');
    $p = trim($_POST['adminPassword'] ?? '');
    if (UserModel::login($u, $p)) {
        MainController::redirect('admin_productlist.php');
    }
    $error = 'Invalid username or password';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | CHMSTORE</title>
    <link rel="stylesheet" href="css/adminLogin.css">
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
                <a class="nav-pill nav-disabled"><i class="fas fa-th-large"></i> Dashboard</a>
                <a class="nav-pill nav-disabled"><i class="fas fa-box"></i> Products</a>
                <a class="nav-pill nav-disabled"><i class="fas fa-shopping-cart"></i> Orders</a>
                <a class="nav-pill nav-disabled"><i class="fas fa-clipboard-list"></i> Inventory</a>
                <a class="nav-pill nav-disabled"><i class="fas fa-address-book"></i> Contact</a>
                <a href="#" class="nav-pill active"><i class="fas fa-key"></i> Pass</a>
            </div>
            <div class="nav-right-actions">
                <i class="fas fa-lock lock-icon"></i>
            </div>
        </nav>

        <main class="login-centered-area">
            <div class="login-wrapper">
                <div class="login-header-text"><h2>Login</h2></div>

                <?php if ($error): ?>
                    <div class="login-error-banner" data-testid="login-error">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form id="adminLoginForm" class="login-card" method="POST" action="adminLogin.php" novalidate>
                    <div class="input-group">
                        <label>Username</label>
                        <input type="text" id="adminUsername" name="adminUsername"
                               class="input-field minimal-input"
                               placeholder="iamsuperadmin" required autocomplete="username">
                    </div>

                    <div class="input-group" style="margin-top: 20px;">
                        <label>Password</label>
                        <div class="password-wrapper">
                            <input type="password" id="adminPassword" name="adminPassword"
                                   class="input-field minimal-input"
                                   placeholder="Enter password" required autocomplete="current-password">
                            <button type="button" id="togglePasswordBtn" class="password-toggle">
                                <i class="fas fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="login-actions">
                        <button id="loginSubmitBtn" type="submit" class="btn-primary login-btn-green" data-testid="login-submit-btn">
                            Log in
                        </button>
                        <a href="#" class="forgot-link">Forgot your password?</a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="js/adminLogin.js"></script>
</body>
</html>
