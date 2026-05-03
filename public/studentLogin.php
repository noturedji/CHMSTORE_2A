<?php
require_once '../controllers/clientSideController.php';

// If they are already logged in, send them straight to the store
if (ClientSideModel::isStudentLoggedIn()) {
    header('Location: home.php');
    exit;
}

// Grab any specific flash errors from the controller
$flash = ClientSideController::getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CHMSTORE - Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/studentLogin.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-visual">
        <div class="brand-logo">CHMSTORE.</div>
        <div class="visual-text">
            <h2>Campus style,<br>simplified.</h2>
            <p>Access official uniforms, department merchandise, and campus essentials all in one place.</p>
        </div>
    </div>

    <div class="auth-forms">
        
        <!-- LOGIN FORM -->
        <!-- If there is a register error, we want the register form active instead -->
        <div class="form-wrapper <?= ($flash && $flash['type'] === 'error_register') ? '' : 'active' ?>" id="loginForm">
            <div class="form-header">
                <h3>Welcome back</h3>
                <p>Please enter your details to sign in.</p>
            </div>
            
            <?php if ($flash && $flash['type'] === 'error_login'): ?>
                <div class="error-banner"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>

            <form action="../controllers/clientSideController.php" method="POST">
                <input type="hidden" name="action" value="login">
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="student@chmsu.edu.ph" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-submit">Sign In</button>
            </form>
            <div class="form-footer">
                Don't have an account? <a onclick="toggleForms()">Create one</a>
            </div>
        </div>

        <!-- REGISTER FORM -->
        <div class="form-wrapper <?= ($flash && $flash['type'] === 'error_register') ? 'active' : '' ?>" id="registerForm">
            <div class="form-header">
                <h3>Create Account</h3>
                <p>Join the CHMSTORE portal today.</p>
            </div>

            <?php if ($flash && $flash['type'] === 'error_register'): ?>
                <div class="error-banner"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>

            <form action="../controllers/clientSideController.php" method="POST">
                <input type="hidden" name="action" value="register">
                
                <div class="input-group">
                    <label>School ID</label>
                    <input type="text" name="school_id" placeholder="e.g. LAI01202945" required>
                </div>

                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="Juan Dela Cruz" required>
                </div>
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="student@chmsu.edu.ph" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Create a secure password" required minlength="6">
                </div>
                <button type="submit" class="btn-submit">Register</button>
            </form>
            <div class="form-footer">
                Already have an account? <a onclick="toggleForms()">Sign in</a>
            </div>
        </div>

    </div>
</div>

<script src="js/studentLogin.js"></script>
</body>
</html>