<?php
// 1. Ensure session is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Load the Database connection
require_once '../controllers/adminController.php';

// 3. Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: adminDashboard.php");
    exit;
}

$error = '';

// 4. Integrated Login Function
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        try {
            $db = Database::pdo(); // Ensure your config/database.php has the correct DB_NAME
            
            // Search for the user by username
            $stmt = $db->prepare("SELECT id, full_name, password_hash, role FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                // Verify against the bcrypt hash
                if (password_verify($password, $user['password_hash'])) {
                    // Success: Set Session
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_name'] = $user['full_name'];
                    $_SESSION['admin_role'] = $user['role'];
                    
                    header("Location: adminDashboard.php");
                    exit;
                } else {
                    $error = 'Invalid username or password.';
                }
            } else {
                // This specifically handles the "cannot find in database" scenario
                $error = 'User not found in the system.';
            }
        } catch (PDOException $e) {
            $error = 'Connection failed. Please check your database settings.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | CHMSTORE</title>
    <link rel="stylesheet" href="../adminSide/css/adminLogin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-body">

    <div class="login-container fade-in-up">
        <div class="login-brand-side">
            <div class="brand-glass-card fade-in-up delay-1">
                <div class="brand-logo-large"><i class="fas fa-store"></i></div>
                <h1>CHMSTORE</h1>
                <p>Inventory & Management Portal</p>
                <div class="brand-divider"></div>
                <p class="brand-subtext">Secure access for authorized personnel only.</p>
            </div>
            <div class="ambient-shape shape-1"></div>
            <div class="ambient-shape shape-2"></div>
        </div>

        <div class="login-form-side">
            <div class="form-wrapper">
                <div class="form-header fade-in-up delay-1">
                    <h2>Welcome Back</h2>
                    <p class="subtitle">Enter your admin credentials</p>
                </div>

                <!-- Styled Error Message -->
                <?php if ($error): ?>
                    <div class="login-error-banner shake-animation">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <!-- Form submits to itself -->
                <form id="adminLoginForm" method="POST" action="" novalidate>
                    <div class="input-container fade-in-up delay-2">
                        <label for="adminUsername">Username</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" id="adminUsername" name="username" placeholder="e.g., admin" required autocomplete="off">
                        </div>
                    </div>

                    <div class="input-container fade-in-up delay-3">
                        <label for="adminPassword">Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="adminPassword" name="password" placeholder="Enter password" required>
                            <button type="button" id="togglePasswordBtn" class="password-toggle">
                                <i id="eyeIcon" class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="fade-in-up delay-4">
                        <button type="submit" id="loginSubmitBtn" class="btn-login">
                            <span>Sign In</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../adminSide/js/adminLogin.js"></script>
</body>
</html>