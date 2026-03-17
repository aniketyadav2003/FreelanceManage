<?php
/**
 * Branding Helper
 * Loads system settings from the database and makes them globally available.
 */

// Global branding array
$branding = [];

try {
    // Fetch all settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $stmt->fetch()) {
        $branding[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Fallback defaults if table doesn't exist yet
    $branding = [
        'product_name' => 'FreelanceManage',
        'company_name' => 'FreelanceManage Inc.',
        'logo_path' => '/assets/img/logo.png',
        'favicon_path' => '/favicon.ico',
        'primary_color' => '#4f46e5',
        'system_email' => 'admin@example.com'
    ];
}

/**
 * Helper function to get branding setting
 */
function getSetting($key, $default = '')
{
    global $branding;
    return $branding[$key] ?? $default;
}

// Define common branding constants for easy access
define('PRODUCT_NAME', getSetting('product_name', 'FreelanceManage'));
define('COMPANY_NAME', getSetting('company_name', 'FreelanceManage Inc.'));
define('LOGO_URL', BASE_URL . getSetting('logo_path', '/assets/img/logo.png'));
define('FAVICON_URL', BASE_URL . getSetting('favicon_path', '/assets/img/favicon.ico'));
define('PRIMARY_COLOR', getSetting('primary_color', '#4f46e5'));
?>