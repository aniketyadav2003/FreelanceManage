<?php
// Database configuration
$host = 'localhost';
$db = 'freelance_manage';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // If database doesn't exist, you might need to run the database.sql first
    die("Connection failed: " . $e->getMessage());
}

// Global constants
define('BASE_URL', '/FreelanceManage');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

session_start();

// Fetch dynamic settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    if ($stmt) {
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
} catch (PDOException $e) {
    // If settings table doesn't exist yet
}

// Default values if not set
$product_name = $settings['product_name'] ?? 'FreelanceManage';
$company_name = $settings['company_name'] ?? 'FreelanceManage Inc.';
$primary_color = $settings['primary_color'] ?? '#4f46e5';
$logo_path = $settings['logo_path'] ?? '';
$favicon_path = $settings['favicon_path'] ?? '';
?>
