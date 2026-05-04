<?php
// Adjust this path if your db.php is located somewhere else
require_once '../config/db.php'; 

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

// 1. Connect to the database
$db = Database::pdo();

// 2. Define your constant admin credentials
$username = 'admin';
$password = 'admin123';
$fullName = 'System Administrator';

// 3. Hash the password securely
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {
    // 4. Check if the admin already exists so we don't duplicate it
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->fetch()) {
        echo "<h3 style='color: #d97706;'>The admin account already exists!</h3>";
    } else {
        // 5. Insert the new admin into the database
        $insert = $db->prepare("INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, 'admin')");
        $insert->execute([$username, $hashedPassword, $fullName]);
        
        echo "<h3 style='color: #0a5c36;'>Success! Default admin account created.</h3>";
        echo "<p><strong>Username:</strong> admin<br><strong>Password:</strong> admin123</p>";
        echo "<p style='color: red;'><strong>SECURITY WARNING:</strong> Please delete this setupAdmin.php file immediately!</p>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>