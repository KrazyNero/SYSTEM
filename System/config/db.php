<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change to your MySQL user
define('DB_PASS', '');           // Change to your MySQL password
define('DB_NAME', 'nightmarket');

define('SITE_NAME', 'Night Market');
define('SITE_URL', '[localhost](http://localhost/nightmarket)');

// PayPal Config (Sandbox)
define('PAYPAL_CLIENT_ID', 'YOUR_PAYPAL_SANDBOX_CLIENT_ID');
define('PAYPAL_SECRET', 'YOUR_PAYPAL_SANDBOX_SECRET');
define('PAYPAL_MODE', 'sandbox'); // 'live' for production

// GCash / PayMongo Config
define('PAYMONGO_SECRET', 'YOUR_PAYMONGO_SECRET_KEY');
define('PAYMONGO_PUBLIC', 'YOUR_PAYMONGO_PUBLIC_KEY');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}
?>
