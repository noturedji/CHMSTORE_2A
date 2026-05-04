<?php
// ====================================================
// DATABASE CONFIGURATION
// ====================================================
require_once __DIR__ . '/../config/db.php';

class Database {
    private static $pdo = null;

    public static function pdo() {
        // Only connect if a connection hasn't been made yet
        if (self::$pdo === null) {
            try {
                // Use the constants from your config/db.php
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

// ====================================================
// MODELS (Database Connected)
// ====================================================

class UserModel {
    public static function login($username, $password) {
        $db = Database::pdo();
        $stmt = $db->prepare("SELECT id, full_name, password_hash FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            MainController::setAdminSession($user['id'], $user['full_name']);
            return true;
        }
        return false;
    }

    public static function getCurrentAdmin() {
        return $_SESSION['admin_name'] ?? 'Admin';
    }
}

class ProductModel {
    public static function getAll($category = null, $search = null) {
        $db = Database::pdo();
        // ⚠️ UPDATED: Now filters out 'archived' products automatically
        $sql = "SELECT * FROM products WHERE status != 'archived'";
        $params = [];

        if ($category) {
            $sql .= " AND LOWER(category) = ?";
            $params[] = strtolower($category);
        }
        if ($search) {
            $sql .= " AND (name LIKE ? OR description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        $sql .= " ORDER BY id DESC";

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

    public static function getById($id) {
        $db = Database::pdo();
        $stmt = $db->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            $vStmt = $db->prepare("SELECT * FROM product_variants WHERE product_id = ?");
            $vStmt->execute([$id]);
            $product['variants'] = $vStmt->fetchAll();
        }
        return $product;
    }

    public static function create($data) {
        $db = Database::pdo();
        $stmt = $db->prepare("INSERT INTO products (name, description, category, price, status, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$data['name'], $data['description'], $data['category'], $data['price'], $data['status'], $data['image']]);
        return $db->lastInsertId();
    }

    public static function update($id, $data) {
        $db = Database::pdo();
        $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, category = ?, price = ?, status = ?, image = ? WHERE id = ?");
        return $stmt->execute([$data['name'], $data['description'], $data['category'], $data['price'], $data['status'], $data['image'], $id]);
    }

    public static function delete($id) {
        $db = Database::pdo();
        try {
            // Attempt to completely delete the product
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            // ⚠️ UPDATED: Catch foreign key errors (code 23000) and soft-delete instead
            if ($e->getCode() == '23000') {
                $stmt = $db->prepare("UPDATE products SET status = 'archived' WHERE id = ?");
                return $stmt->execute([$id]);
            }
            throw $e; // Re-throw if it's a different database error
        }
    }

    public static function setStatus($id, $status) {
        $db = Database::pdo();
        $stmt = $db->prepare("UPDATE products SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public static function deleteVariants($productId) {
        $db = Database::pdo();
        $stmt = $db->prepare("DELETE FROM product_variants WHERE product_id = ?");
        return $stmt->execute([$productId]);
    }

    public static function addVariant($productId, $variant) {
        $db = Database::pdo();
        $sku = $variant['sku'] ?? 'SKU-'.mt_rand(1000,9999);
        $stmt = $db->prepare("INSERT INTO product_variants (product_id, variant_name, size, color, sku, price, stock) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $productId, 
            $variant['variant_name'] ?? '', 
            $variant['size'] ?? '', 
            $variant['color'] ?? '', 
            $sku, 
            $variant['price'] ?? 0, 
            $variant['stock'] ?? 0
        ]);
    }
}

class OrderModel {
    public static function getAll() {
        $db = Database::pdo();
        $orders = $db->query("
            SELECT o.*, s.full_name as student_name, s.email as student_email 
            FROM orders o 
            LEFT JOIN students s ON o.student_id = s.id 
            ORDER BY o.created_at DESC
        ")->fetchAll();

        $iStmt = $db->prepare("
            SELECT oi.*, p.name, pv.variant_name as variant 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            LEFT JOIN product_variants pv ON oi.variant_id = pv.id 
            WHERE oi.order_id = ?
        ");

        foreach ($orders as &$order) {
            $iStmt->execute([$order['id']]);
            $order['items'] = $iStmt->fetchAll();
        }
        return $orders;
    }

    public static function getDashboardStats() {
        $db = Database::pdo();
        return [
            'total_orders' => $db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
            'pending'      => $db->query("SELECT COUNT(*) FROM orders WHERE status IN ('Pending', 'Processing')")->fetchColumn(),
            'ready'        => $db->query("SELECT COUNT(*) FROM orders WHERE status = 'Ready for Pickup'")->fetchColumn(),
            'revenue'      => $db->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'Completed' AND DATE(created_at) = CURDATE()")->fetchColumn()
        ];
    }

    public static function updateStatus($orderId, $status, $meta = []) {
        $db = Database::pdo();
        $sql = "UPDATE orders SET status = ?";
        $params = [$status];

        foreach ($meta as $key => $value) {
            $sql .= ", $key = ?";
            $params[] = $value;
        }

        $sql .= " WHERE order_code = ? OR id = ?";
        $params[] = $orderId;
        $params[] = $orderId;

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    public static function create($studentId, $items, $status, $paymentMethod) {
        $db = Database::pdo();
        $orderCode = 'CHM-' . strtoupper(substr(uniqid(), -6));
        $pickupCode = mt_rand(100000, 999999);
        
        $total = 0;
        foreach($items as $i) { $total += $i['price'] * $i['quantity']; }

        $stmt = $db->prepare("INSERT INTO orders (order_code, pickup_code, student_id, total, status, payment_method) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$orderCode, $pickupCode, $studentId, $total, $status, $paymentMethod]);
        $orderId = $db->lastInsertId();

        $iStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, variant_id, quantity, price) VALUES (?, ?, ?, ?, ?)");
        foreach($items as $i) {
            $iStmt->execute([$orderId, $i['product_id'], $i['variant_id'], $i['quantity'], $i['price']]);
        }
        return $orderId;
    }
}

class MessageModel {
    public static function getAll() {
        $db = Database::pdo();
        $stmt = $db->query("SELECT *, id as msg_id, folder as msg_folder, subject as msg_subject, body as msg_body, created_at as date_added FROM messages ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public static function unreadCount() {
        $db = Database::pdo();
        return $db->query("SELECT COUNT(*) FROM messages WHERE is_read = 0 AND folder = 'inbox'")->fetchColumn();
    }

    public static function star($id, $bool) {
        $db = Database::pdo();
        $stmt = $db->prepare("UPDATE messages SET is_starred = ? WHERE id = ?");
        return $stmt->execute([(int)$bool, $id]);
    }

    public static function markRead($id, $bool) {
        $db = Database::pdo();
        $stmt = $db->prepare("UPDATE messages SET is_read = ? WHERE id = ?");
        return $stmt->execute([(int)$bool, $id]);
    }

    public static function delete($id) {
        $db = Database::pdo();
        $stmt = $db->prepare("DELETE FROM messages WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function moveTo($id, $folder) {
        $db = Database::pdo();
        $stmt = $db->prepare("UPDATE messages SET folder = ? WHERE id = ?");
        return $stmt->execute([$folder, $id]);
    }

    public static function create($data) {
        $db = Database::pdo();
        $stmt = $db->prepare("INSERT INTO messages (sender_type, sender_name, sender_email, receiver_name, receiver_email, subject, body, folder, is_read) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['sender_type'], $data['sender_name'], $data['sender_email'], 
            $data['receiver_name'], $data['receiver_email'], $data['subject'], 
            $data['body'], $data['folder'], (int)$data['is_read']
        ]);
        return $db->lastInsertId();
    }

    public static function getById($id) {
        $db = Database::pdo();
        $stmt = $db->prepare("SELECT *, id as msg_id, folder as msg_folder, subject as msg_subject, body as msg_body, created_at as date_added FROM messages WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
?>