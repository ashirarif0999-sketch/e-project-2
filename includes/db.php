<?php
// ============================================
// Database Configuration
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'jenny_cosmetics');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// Site Configuration
// ============================================
define('SITE_NAME', "Jenny's Cosmetics & Imitation Jewelry");
define('SITE_URL', 'http://localhost/e-project-2');
define('UPLOAD_DIR_PRODUCTS', __DIR__ . '/../uploads/products/');
define('UPLOAD_DIR_CATEGORIES', __DIR__ . '/../uploads/categories/');
define('ADMIN_EMAIL', 'admin@jennystore.com');

// ============================================
// Session Configuration
// ============================================
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

// ============================================
// Error Reporting (Disable in production)
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// Database Connection using PDO
// ============================================
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>
