<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ====================================================
// CONNECT TO MODELS
// ====================================================
require_once '../models/adminModels.php';

// ====================================================
// MAIN CONTROLLER (Utilities & Auth)
// ====================================================
class MainController {
    public static function redirect($page) {
        if (!headers_sent()) {
            header("Location: $page");
        }
        exit;
    }

    public static function requireLogin() {
        if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
            self::redirect('../adminSide/adminLogin.php');
        }
    }

    public static function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        self::redirect('../adminSide/adminLogin.php');
    }

    public static function getCurrentAdminName() {
        return $_SESSION['admin_name'] ?? 'Admin';
    }

    public static function setAdminSession($adminId, $adminName, $adminEmail = '') {
        $_SESSION['admin_id']      = (int)$adminId;
        $_SESSION['admin_name']    = $adminName;
        $_SESSION['admin_email']   = $adminEmail;
        $_SESSION['last_activity'] = time();
    }

    public static function isLoggedIn() {
        return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
    }

    public static function setFlash($type, $message) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    public static function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrfToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function isAjax() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
}

// ====================================================
// ADMIN ACTIONS
// ====================================================
class AdminController {
    
    public static function adminLogin() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            $db = Database::pdo();
            $stmt = $db->prepare("SELECT id, full_name, password_hash FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // Verify user exists and password is correct
            if ($user && password_verify($password, $user['password_hash'])) {
                // Success: Set session and redirect to dashboard
                MainController::setAdminSession($user['id'], $user['full_name']);
                MainController::redirect('../adminSide/adminDashboard.php');
            } else {
                // Failure: Redirect back to login with an error
                MainController::redirect('../adminSide/adminLogin.php?error=invalid');
            }
        }
    }

    public static function addProduct() {
        MainController::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $editing = !empty($_POST['product_id']);
            $productId = $editing ? (int)$_POST['product_id'] : null;

            $data = [
                'name'        => $_POST['name']        ?? '',
                'description' => $_POST['description'] ?? '',
                'category'    => $_POST['category']    ?? 'Uniforms',
                'price'       => $_POST['price']       ?? 0,
                'status'      => $_POST['status']      ?? 'published',
                'image'       => '../assets/images/uniformnobg.png', 
            ];

            // Handle Image Upload
            if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
                $uploadDir = '../assets/uploads/';
                if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);
                
                $ext   = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION) ?: 'jpg');
                $fname = 'p_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fname)) {
                    $data['image'] = $uploadDir . $fname;
                }
            } elseif (!empty($_POST['existing_image'])) {
                $data['image'] = $_POST['existing_image'];
            }

            // Database Execution
            if ($editing) {
                ProductModel::update($productId, $data);
                ProductModel::deleteVariants($productId);
                $pid = $productId;
            } else {
                $pid = ProductModel::create($data);
            }

            // Save Variants
            if (!empty($_POST['variants']) && is_array($_POST['variants'])) {
                foreach ($_POST['variants'] as $v) {
                    if (empty($v['size']) && empty($v['color']) && empty($v['variant_name'])) continue;
                    ProductModel::addVariant($pid, $v);
                }
            }

            MainController::redirect('../adminSide/adminProductList.php');
        }
    }

    // ==========================================
    // NEW: COMPLETE PRODUCT DELETION
    // ==========================================
    public static function deleteProduct() {
        MainController::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $productId = $_POST['product_id'] ?? null;
            
            if ($productId) {
                // Wipe the variants first so we don't leave ghost data
                ProductModel::deleteVariants($productId);
                // Wipe the main product
                ProductModel::delete($productId);
                
                MainController::setFlash('success', 'Product completely deleted.');
            }
            
            // Send them right back to the product list
            MainController::redirect('../adminSide/adminProductList.php');
        }
    }

    public static function handleInboxAction() {
        MainController::requireLogin();

        $input = [];
        $raw = file_get_contents('php://input');
        if ($raw) {
            $json = json_decode($raw, true);
            if (is_array($json)) $input = $json;
        }
        $input = array_merge($input, $_POST);

        $action = $input['action'] ?? '';
        $id     = (int)($input['id'] ?? 0);

        switch ($action) {
            case 'star':        MainController::json(['ok'=>MessageModel::star($id,true)]);
            case 'unstar':      MainController::json(['ok'=>MessageModel::star($id,false)]);
            case 'mark_read':   MainController::json(['ok'=>MessageModel::markRead($id,true)]);
            case 'mark_unread': MainController::json(['ok'=>MessageModel::markRead($id,false)]);
            case 'delete':      MainController::json(['ok'=>MessageModel::delete($id)]);
            case 'move':
                $f = $input['folder'] ?? '';
                MainController::json(['ok'=>MessageModel::moveTo($id,$f)]);
            case 'send':
                $receiver = trim($input['receiver_email'] ?? '');
                $body     = trim($input['body'] ?? '');
                if (!$receiver || !$body) MainController::json(['ok'=>false,'error'=>'receiver + body required'],400);
                
                $newId = MessageModel::create([
                    'sender_type'    => 'admin',
                    'sender_name'    => UserModel::getCurrentAdmin(),
                    'sender_email'   => 'admin@chmstore.edu.ph',
                    'receiver_name'  => trim($input['receiver_name'] ?? ($receiver ? explode('@',$receiver)[0] : '')),
                    'receiver_email' => $receiver,
                    'subject'        => trim($input['subject'] ?? '(No subject)'),
                    'body'           => $body,
                    'folder'         => 'sent',
                    'is_read'        => true,
                ]);
                $msg = MessageModel::getById($newId);
                MainController::json(['ok'=>true,'message'=>$msg]);
            default:
                MainController::json(['ok'=>false,'error'=>'unknown action'],400);
        }
    }

    public static function updateOrderStatus() {
        MainController::requireLogin();

        $orderId = $_POST['order_id']       ?? $_GET['order_id']       ?? null;
        $status  = $_POST['status']         ?? $_GET['status']         ?? null;
        if (!$orderId || !$status) {
            MainController::json(['ok'=>false,'error'=>'order_id & status required'],400);
        }

        $admin = UserModel::getCurrentAdmin();
        $now   = date('M j, Y / g:i A');

        $meta = [];
        if (!empty($_POST['payment_status'])) $meta['payment_status'] = $_POST['payment_status'];

        switch ($status) {
            case 'Processing':
                $meta['accepted_by']   = $admin;
                $meta['accepted_date'] = $now;
                break;
            case 'Ready for Pickup':
                $meta['processed_by']   = $admin;
                $meta['processed_date'] = $now;
                break;
            case 'Completed':
                $meta['completed_by']   = $admin;
                $meta['completed_date'] = $now;
                break;
            case 'Cancelled':
                $meta['cancel_reason']      = $_POST['cancel_reason'] ?? 'Not specified';
                $meta['cancel_reason_date'] = $now;
                break;
        }

        $ok = OrderModel::updateStatus($orderId, $status, $meta);

        if (MainController::isAjax()) {
            MainController::json([
                'ok'         => $ok,
                'order_id'   => $orderId,
                'status'     => $status,
                'admin_name' => $admin,
                'timestamp'  => $now,
                'meta'       => $meta,
            ]);
        }
        MainController::redirect('../adminSide/adminOrders.php');
    }

    public static function handleProductAction() {
        MainController::requireLogin();

        $id     = (int)($_REQUEST['id'] ?? 0);
        $action = (string)($_REQUEST['action'] ?? 'unpublish');
        if ($id <= 0) MainController::json(['ok'=>false,'error'=>'invalid id'],400);

        switch ($action) {
            case 'delete':    ProductModel::delete($id); break;
            case 'publish':   ProductModel::setStatus($id,'published'); break;
            case 'unpublish':
            default:          ProductModel::setStatus($id,'unpublished'); break;
        }

        if (MainController::isAjax()) {
            MainController::json(['ok'=>true,'id'=>$id,'action'=>$action]);
        }
        MainController::redirect('../adminSide/adminProductList.php');
    }
}

// ====================================================
// CENTRAL ROUTER
// ====================================================
// ⚠️ UPDATED: Added $_POST['action'] here so it catches the Delete Form!
$method = $_GET['method'] ?? $_POST['method'] ?? $_POST['action'] ?? $_GET['action'] ?? '';

switch ($method) {
    case 'login':
        AdminController::adminLogin();
        break;
        
    case 'logout':
    case 'adminLogout': 
        MainController::logout();
        break;
        
    case 'addProduct':
    case 'adminAddProductFunction': 
        AdminController::addProduct();
        break;

    // ⚠️ NEW CASE FOR THE DELETE BUTTON
    case 'delete_product':
        AdminController::deleteProduct();
        break;

    case 'handleInboxAction':
    case 'inbox':
        AdminController::handleInboxAction();
        break;

    case 'updateOrderStatus':
    case 'order':
        AdminController::updateOrderStatus();
        break;

    case 'handleProductAction':
    case 'product':
        AdminController::handleProductAction();
        break;
}
?>