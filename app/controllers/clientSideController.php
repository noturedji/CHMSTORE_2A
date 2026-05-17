<?php
require_once __DIR__ . '/../models/clientSideModel.php';

class ClientSideController {

    // ==========================================
    // STOREFRONT LOGIC
    // ==========================================
    public static function getHomePageData($getParams) {
        $categoryFilter = $getParams['category'] ?? 'all';
        $search         = trim($getParams['q'] ?? '');
        $chipFilter     = $getParams['chip'] ?? 'best-seller';

        $allProducts = ClientSideModel::getPublishedProducts(null, $search);

        $byCategory = [];
        foreach ($allProducts as $p) {
            $byCategory[$p['category']][] = $p;
        }

        $flashProducts = $allProducts;
        usort($flashProducts, fn($a, $b) => ($b['total_stock'] ?? 0) <=> ($a['total_stock'] ?? 0));
        $flashProducts = array_slice($flashProducts, 0, 4);

        $picks = $allProducts;
        if ($categoryFilter !== 'all' && isset($byCategory[$categoryFilter])) {
            $picks = $byCategory[$categoryFilter];
        }

        switch ($chipFilter) {
            case 'keep-stylish':     
                usort($picks, fn($a, $b) => strtotime($b['created_at'] ?? 'now') <=> strtotime($a['created_at'] ?? 'now')); break;
            case 'special-discount': 
                usort($picks, fn($a, $b) => ($b['price'] ?? 0) <=> ($a['price'] ?? 0)); break;
            case 'official-store':   
                $picks = array_values(array_filter($picks, fn($p) => $p['category'] === 'Uniforms')); break;
            case 'coveted-product':  
                usort($picks, fn($a, $b) => ($a['total_stock'] ?? 0) <=> ($b['total_stock'] ?? 0)); break;
            case 'best-seller':
            default:                 
                usort($picks, fn($a, $b) => ($b['total_stock'] ?? 0) <=> ($a['total_stock'] ?? 0)); break;
        }
        $picks = array_slice($picks, 0, 8);

        return [
            'categoryFilter' => $categoryFilter,
            'search'         => $search,
            'chipFilter'     => $chipFilter,
            'byCategory'     => $byCategory,
            'flashProducts'  => $flashProducts,
            'picks'          => $picks
        ];
    }
    
    public static function stockPct(int $stock, int $sold = 15): int {
        $total = $stock + $sold;
        return $total ? (int)round(($sold / $total) * 100) : 0;
    }

    public static function fakeOldPrice(float $p): int { 
        return (int)round($p * 1.3 / 10) * 10; 
    }

    public static function soldLabel(int $stock): string {
        $sold = max(1, 45 - (int)floor($stock / 4));
        if ($sold > 10000) return '10K+ Sold';
        if ($sold > 5000)  return '5K+ Sold';
        if ($sold > 1000)  return '1K+ Sold';
        if ($sold > 500)   return '500+ Sold';
        if ($sold > 100)   return '100+ Sold';
        return $sold . ' Sold';
    }

    public static function resolveImage(?string $path): string {
        $fallback = '../assets/images/uniformnobg.png'; 
        if (!$path) return $fallback;
        
        $p = trim($path);
        if (preg_match('#^(https?:|data:)#i', $p)) return $p;

        if (str_starts_with($p, 'uploads/')) {
            return '../adminSide/' . $p;
        }

        if (str_starts_with($p, '../')) {
            return $p; 
        }

        return '../' . ltrim($p, '/');
    }

    // ==========================================
    // FLASH MESSAGES FOR CLIENT SIDE
    // ==========================================
    public static function setFlash($type, $message) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['client_flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (isset($_SESSION['client_flash'])) {
            $flash = $_SESSION['client_flash'];
            unset($_SESSION['client_flash']);
            return $flash;
        }
        return null;
    }

    // ==========================================
    // AUTHENTICATION & CHECKOUT ROUTING
    // ==========================================
    public static function handleAuth() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            
            // --- REGISTRATION (Step 1: Generate QR Code) ---
            if ($action === 'register') {
                $studentNo = trim($_POST['school_id'] ?? ''); 
                $name      = trim($_POST['full_name'] ?? '');
                $email     = trim($_POST['email'] ?? '');
                $pass      = $_POST['password'] ?? '';
                
                $result = PendingUsers::registerPendingStudent($studentNo, $name, $email, $pass);
                
                if ($result['success']) {
                    if (session_status() === PHP_SESSION_NONE) session_start();
                    $_SESSION['pending_otp_email'] = $email;
                    // SAVE THE QR CODE TO THE SESSION!
                    $_SESSION['pending_qr_code']   = $result['qr_code'];
                    $_SESSION['pending_secret']    = $result['secret']; 
                    
                    header('Location: ../public/studentLogin.php'); 
                    exit;
                } else {
                    self::setFlash('error_register', $result['error']);
                    header('Location: ../public/studentLogin.php');
                    exit;
                }
            }
            
            // --- OTP VERIFICATION (Step 2: Verify App Code) ---
            elseif ($action === 'verify_otp') {
                if (session_status() === PHP_SESSION_NONE) session_start();
                $email = $_SESSION['pending_otp_email'] ?? '';
                $otp   = trim($_POST['otp_code'] ?? '');

                $result = PendingUsers::verifyOtpAndRegister($email, $otp);

                if ($result['success']) {
                    unset($_SESSION['pending_otp_email']); 
                    unset($_SESSION['pending_qr_code']);
                    unset($_SESSION['pending_secret']);
                    header('Location: ../public/home.php'); 
                    exit;
                } else {
                    self::setFlash('error_otp', $result['error']);
                    header('Location: ../public/studentLogin.php');
                    exit;
                }
            }

            // --- CANCEL REGISTRATION ---
            elseif ($action === 'cancel_registration') {
                if (session_status() === PHP_SESSION_NONE) session_start();
                unset($_SESSION['pending_otp_email']);
                unset($_SESSION['pending_qr_code']);
                unset($_SESSION['pending_secret']);
                header('Location: ../public/studentLogin.php');
                exit;
            }
            
            // --- LOGIN (Step 1: Check Password & Trigger 2FA) ---
            elseif ($action === 'login') {
                $email = trim($_POST['email'] ?? '');
                $pass  = $_POST['password'] ?? '';
                
                $db = Database::pdo();
                // We must grab the auth_secret from the database!
                $stmt = $db->prepare("SELECT id, full_name, password_hash, auth_secret FROM students WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $student = $stmt->fetch();

                if (!$student) {
                    self::setFlash('error_login', "We couldn't find an account matching '{$email}'.");
                    header('Location: ../public/studentLogin.php');
                    exit;
                }

                if (password_verify($pass, $student['password_hash'])) {
                    if (session_status() === PHP_SESSION_NONE) session_start();
                    
                    // INSTEAD OF LOGGING IN, SAVE TEMP DATA AND SHOW 2FA MODAL
                    $_SESSION['pending_login_id']     = $student['id'];
                    $_SESSION['pending_login_name']   = $student['full_name'];
                    $_SESSION['pending_login_secret'] = $student['auth_secret'];
                    
                    header('Location: ../public/studentLogin.php'); 
                    exit;
                } else {
                    self::setFlash('error_login', "Incorrect password. Please try again.");
                    header('Location: ../public/studentLogin.php');
                    exit;
                }
            }

            // --- LOGIN OTP VERIFICATION (Step 2: Verify App Code) ---
            elseif ($action === 'verify_login_otp') {
                if (session_status() === PHP_SESSION_NONE) session_start();
                $pendingId = $_SESSION['pending_login_id'] ?? null;
                $secret    = $_SESSION['pending_login_secret'] ?? null;
                $otp       = trim($_POST['otp_code'] ?? '');

                if (!$pendingId || !$secret) {
                    self::setFlash('error_login', 'Session expired. Please log in again.');
                    header('Location: ../public/studentLogin.php');
                    exit;
                }

                // Verify the 6-digit code using the library
                require_once __DIR__ . '/../vendor/autoload.php';
                $qrcodeprovider = new \RobThree\Auth\Providers\Qr\QRServerProvider();
                $tfa = new \RobThree\Auth\TwoFactorAuth($qrcodeprovider, 'CHMSTORE');

                $isValid = $tfa->verifyCode($secret, $otp);

                if ($isValid) {
                    // Officially log them in!
                    $_SESSION['student_id']   = $pendingId;
                    $_SESSION['student_name'] = $_SESSION['pending_login_name'];

                    // Clean up temp session
                    unset($_SESSION['pending_login_id'], $_SESSION['pending_login_name'], $_SESSION['pending_login_secret']);

                    header('Location: ../public/home.php'); 
                    exit;
                } else {
                    self::setFlash('error_login_otp', 'Invalid Authenticator code. Try the next one!');
                    header('Location: ../public/studentLogin.php');
                    exit;
                }
            }

            // --- CANCEL LOGIN ---
            elseif ($action === 'cancel_login') {
                if (session_status() === PHP_SESSION_NONE) session_start();
                unset($_SESSION['pending_login_id'], $_SESSION['pending_login_name'], $_SESSION['pending_login_secret']);
                header('Location: ../public/studentLogin.php');
                exit;
            }

            // --- PROCESS FINAL CHECKOUT ---
            elseif ($action === 'process_checkout') {
                if (session_status() === PHP_SESSION_NONE) session_start();
                $studentId = $_SESSION['student_id'] ?? null;
                
                if (!$studentId) {
                    header('Location: ../public/studentLogin.php');
                    exit;
                }

                $paymentMethod = $_POST['payment_method'] ?? 'Cash at BOA';
                $proofImagePath = null;

                // Handle GCash Proof Upload
                if ($paymentMethod === 'Online Payment' && isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = '../assets/uploads/receipts/';
                    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);

                    $ext = strtolower(pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION));
                    $filename = 'receipt_' . time() . '_' . $studentId . '.' . $ext;
                    $targetFile = $uploadDir . $filename;

                    if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $targetFile)) {
                        $proofImagePath = $targetFile;
                    } else {
                        self::setFlash('error_checkout', "Failed to upload proof of payment.");
                        header('Location: ../public/orderProcess.php');
                        exit;
                    }
                }

                // Call the checkout model function
                $result = ClientSideModel::checkout($studentId, $paymentMethod, $proofImagePath);

                if ($result['success']) {
                    $_SESSION['last_order'] = $result;
                    header('Location: ../public/home.php?checkout=success');
                    exit;
                } else {
                    self::setFlash('error_checkout', "Checkout failed: " . $result['error']);
                    header('Location: ../public/orderProcess.php');
                    exit;
                }
            }
        }
    }
    // ==========================================
    // PROFILE ROUTING
    // ==========================================
    public static function handleProfile() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            
            if ($action === 'change_password') {
                if (session_status() === PHP_SESSION_NONE) session_start();
                $studentId = $_SESSION['student_id'] ?? null;

                if (!$studentId) {
                    header('Location: ../public/studentLogin.php');
                    exit;
                }

                $current = $_POST['current_password'] ?? '';
                $new     = $_POST['new_password'] ?? '';
                $confirm = $_POST['confirm_password'] ?? '';

                if ($new !== $confirm) {
                    self::setFlash('error_profile', "Your new passwords do not match.");
                } else if (strlen($new) < 6) {
                    self::setFlash('error_profile', "New password must be at least 6 characters.");
                } else if (ClientSideModel::changePassword($studentId, $current, $new)) {
                    self::setFlash('success_profile', "Password updated successfully!");
                } else {
                    self::setFlash('error_profile', "Incorrect current password.");
                }
                
                header('Location: ../public/profile.php');
                exit;
            }
        }
    }
}



// Route POST requests automatically when this file is hit
// ⚠️ Updated the allowed array to include 'verify_otp' and 'cancel_registration'
// Existing auth router...
if (isset($_POST['action']) && in_array($_POST['action'], ['login', 'register', 'verify_otp', 'cancel_registration', 'process_checkout', 'verify_login_otp', 'cancel_login'])) {
    ClientSideController::handleAuth();
}

// NEW profile router...
if (isset($_POST['action']) && in_array($_POST['action'], ['change_password'])) {
    ClientSideController::handleProfile();
}
?>