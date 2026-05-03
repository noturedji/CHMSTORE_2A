<?php
require_once __DIR__ . '/../config/db.php'; 

class Database {
    private static $pdo = null;

    public static function pdo() {
        if (self::$pdo === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS);
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                die("Database Connection Failed: " . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}

class ClientSideModel {
    
    // ==========================================
    // STOREFRONT LOGIC
    // ==========================================
    public static function getPublishedProducts($category = null, $search = null) {
        $db = Database::pdo();
        $sql = "SELECT * FROM products WHERE status = 'published'";
        $params = [];

        if ($category && $category !== 'all') {
            $sql .= " AND LOWER(category) = ?";
            $params[] = strtolower($category);
        }
        
        if ($search) {
            $sql .= " AND (name LIKE ? OR description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $sql .= " ORDER BY created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        $vStmt = $db->prepare("SELECT * FROM product_variants WHERE product_id = ?");
        foreach ($products as &$product) {
            $vStmt->execute([$product['id']]);
            $product['variants'] = $vStmt->fetchAll();
            $product['total_stock'] = array_sum(array_column($product['variants'], 'stock'));
        }
        
        return $products;
    }

    public static function getProductById($id) {
        $db = Database::pdo();
        $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND status = 'published' LIMIT 1");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            $vStmt = $db->prepare("SELECT * FROM product_variants WHERE product_id = ?");
            $vStmt->execute([$id]);
            $product['variants'] = $vStmt->fetchAll();
            $product['total_stock'] = array_sum(array_column($product['variants'], 'stock'));
        }
        return $product;
    }

    public static function getUnreadNotificationsCount() {
        $db = Database::pdo();
        try {
            return $db->query("SELECT COUNT(*) FROM messages WHERE is_read = 0 AND folder = 'inbox'")->fetchColumn();
        } catch (PDOException $e) { return 0; }
    }

    // ==========================================
    // AUTHENTICATION LOGIC
    // ==========================================

    public static function registerStudent($studentNo, $fullName, $email, $password) {
        $db = Database::pdo();
        
        // 1. Check if the email OR student_no is already registered
        $stmt = $db->prepare("SELECT id FROM students WHERE email = ? OR student_no = ?");
        $stmt->execute([$email, $studentNo]);
        if ($stmt->fetch()) {
            return false; 
        }

        // 2. Hash the password securely
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // 3. Insert using your exact table columns
        $stmt = $db->prepare("INSERT INTO students (student_no, full_name, email, password_hash) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$studentNo, $fullName, $email, $hashedPassword]);
    }

    public static function loginStudent($email, $password) {
        $db = Database::pdo();
        
        $stmt = $db->prepare("SELECT id, full_name, password_hash FROM students WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $student = $stmt->fetch();

        // Verify the password
        if ($student && password_verify($password, $student['password_hash'])) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $_SESSION['student_id']   = $student['id'];
            $_SESSION['student_name'] = $student['full_name'];
            return true;
        }
        return false;
    }
    
    public static function isStudentLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return isset($_SESSION['student_id']);
    }

    // ==========================================
    // CART & ORDER LOGIC
    // ==========================================

    public static function getCartCount($studentId) {
        $db = Database::pdo();
        try {
            $stmt = $db->prepare("SELECT SUM(quantity) FROM cart WHERE student_id = ?");
            $stmt->execute([$studentId]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) { return 0; }
    }

    public static function getCartItems($studentId) {
        $db = Database::pdo();
        try {
            $stmt = $db->prepare("
                SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.student_id = ?
            ");
            $stmt->execute([$studentId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) { return []; }
    }

    public static function addToCart($studentId, $productId, $qty) {
        $db = Database::pdo();
        
        $stmt = $db->prepare("SELECT id, quantity FROM cart WHERE student_id = ? AND product_id = ?");
        $stmt->execute([$studentId, $productId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $newQty = $existing['quantity'] + $qty;
            $update = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            return $update->execute([$newQty, $existing['id']]);
        } else {
            $insert = $db->prepare("INSERT INTO cart (student_id, product_id, quantity) VALUES (?, ?, ?)");
            return $insert->execute([$studentId, $productId, $qty]);
        }
    }

    public static function removeCartItem($cartId, $studentId) {
        $db = Database::pdo();
        $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND student_id = ?");
        return $stmt->execute([$cartId, $studentId]);
    }

    // This is the updated checkout function that handles the dynamic QR proof
    public static function checkout($studentId, $paymentMethod = 'Cash at BOA', $proofImagePath = null) {
        $db = Database::pdo();
        
        $items = self::getCartItems($studentId);
        if (empty($items)) return ['success' => false, 'error' => 'Cart is empty'];

        $total = 0;
        foreach ($items as $item) {
            $total += ($item['price'] * $item['quantity']);
        }

        $orderCode = 'ORD-' . strtoupper(uniqid()); 
        $pickupCode = strtoupper(substr(md5(uniqid()), 0, 6)); 
        
        // If they pay online, we mark it Paid pending verification. Otherwise, Unpaid.
        $paymentStatus = ($paymentMethod === 'Online Payment') ? 'Paid' : 'Unpaid';

        try {
            $db->beginTransaction();

            // Updated INSERT to include the new payment columns
            $stmt = $db->prepare("
                INSERT INTO orders (order_code, pickup_code, student_id, total, status, payment_method, payment_status, reference_number) 
                VALUES (?, ?, ?, ?, 'Pending', ?, ?, ?)
            ");
            $stmt->execute([$orderCode, $pickupCode, $studentId, $total, $paymentMethod, $paymentStatus, $proofImagePath]);
            $orderId = $db->lastInsertId();

            $itemStmt = $db->prepare("
                INSERT INTO order_items (order_id, product_id, variant_id, quantity, price) 
                VALUES (?, ?, NULL, ?, ?)
            ");
            
            foreach ($items as $item) {
                $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            }

            $clearStmt = $db->prepare("DELETE FROM cart WHERE student_id = ?");
            $clearStmt->execute([$studentId]);

            $db->commit();
            return [
                'success' => true,
                'order_code' => $orderCode,
                'pickup_code' => $pickupCode
            ];
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Checkout Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Database error during checkout'];
        }
    }
}
?>