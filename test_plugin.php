<?php
/**
 * WAPower SaaS Plugin Testing Script
 * 
 * This script tests the plugin's core functionality outside of WordPress
 */

// Simulate WordPress environment for testing
if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

// Mock WordPress functions for testing
if (!function_exists('plugin_dir_path')) {
    function plugin_dir_path($file) {
        return dirname($file) . '/';
    }
}

if (!function_exists('plugin_dir_url')) {
    function plugin_dir_url($file) {
        return 'http://localhost/wp-content/plugins/' . basename(dirname($file)) . '/';
    }
}

if (!function_exists('plugin_basename')) {
    function plugin_basename($file) {
        return basename(dirname($file)) . '/' . basename($file);
    }
}

if (!function_exists('home_url')) {
    function home_url($path = '') {
        return 'http://localhost' . $path;
    }
}

// Mock $wpdb object
class MockWpdb {
    public $prefix = 'wp_';
}

global $wpdb;
$wpdb = new MockWpdb();

echo "=== WAPower SaaS Plugin Testing ===\n\n";

// Test 1: Check main plugin file syntax
echo "1. Testing main plugin file syntax...\n";
$main_file = '/home/user/webapp/wapower-saas/wapower-saas.php';
if (file_exists($main_file)) {
    $syntax_check = shell_exec("php -l '$main_file' 2>&1");
    if (strpos($syntax_check, 'No syntax errors') !== false) {
        echo "   ✓ Main plugin file syntax is valid\n";
    } else {
        echo "   ✗ Syntax error in main plugin file:\n";
        echo "     $syntax_check\n";
    }
} else {
    echo "   ✗ Main plugin file not found\n";
}

// Test 2: Check all PHP files syntax
echo "\n2. Testing all PHP files syntax...\n";
$php_files = glob('/home/user/webapp/wapower-saas/**/*.php', GLOB_BRACE);
$syntax_errors = 0;

foreach ($php_files as $file) {
    $syntax_check = shell_exec("php -l '$file' 2>&1");
    if (strpos($syntax_check, 'No syntax errors') === false) {
        echo "   ✗ Syntax error in $file:\n";
        echo "     $syntax_check\n";
        $syntax_errors++;
    }
}

if ($syntax_errors == 0) {
    echo "   ✓ All PHP files have valid syntax (" . count($php_files) . " files checked)\n";
} else {
    echo "   ✗ Found $syntax_errors syntax errors\n";
}

// Test 3: Check file structure
echo "\n3. Testing plugin file structure...\n";
$required_files = [
    'wapower-saas.php',
    'includes/core/class-wapower-installer.php',
    'includes/core/class-wapower-tenant-manager.php',
    'includes/core/class-wapower-plan-manager.php',
    'includes/features/class-wapower-responder.php',
    'includes/features/class-wapower-qr-builder.php',
    'includes/api/class-wapower-api-handler.php',
    'includes/api/class-wapower-webhook-handler.php',
    'includes/admin/class-wapower-admin-dashboard.php',
    'includes/tenant/class-wapower-tenant-dashboard.php',
    'includes/tenant/class-wapower-user-integration.php',
    'templates/admin/dashboard.php',
    'templates/admin/tenants.php',
    'templates/admin/plans.php',
    'templates/admin/stats.php',
    'templates/admin/settings.php',
    'templates/tenant/dashboard.php',
    'templates/tenant/responder.php',
    'templates/tenant/qr-builder.php',
    'templates/tenant/stats.php',
    'templates/public/dashboard.php',
    'templates/public/qr-form.php',
    'assets/css/admin-style.css',
    'assets/css/tenant-style.css',
    'assets/js/admin-script.js',
    'assets/js/tenant-script.js'
];

$missing_files = 0;
foreach ($required_files as $file) {
    $full_path = "/home/user/webapp/wapower-saas/$file";
    if (!file_exists($full_path)) {
        echo "   ✗ Missing required file: $file\n";
        $missing_files++;
    }
}

if ($missing_files == 0) {
    echo "   ✓ All required files present (" . count($required_files) . " files)\n";
} else {
    echo "   ✗ Missing $missing_files required files\n";
}

// Test 4: Check constants definition
echo "\n4. Testing plugin constants...\n";
try {
    // Temporarily include the main plugin file to test constants
    ob_start();
    include_once $main_file;
    ob_end_clean();
    
    $required_constants = [
        'WAPOWER_VERSION',
        'WAPOWER_PLUGIN_DIR',
        'WAPOWER_PLUGIN_URL',
        'WAPOWER_PLUGIN_BASENAME',
        'WAPOWER_TENANTS_TABLE',
        'WAPOWER_PLANS_TABLE',
        'WAPOWER_USAGE_STATS_TABLE',
        'WAPOWER_CONVERSATIONS_TABLE',
        'WAPOWER_SESSIONS_TABLE',
        'WAPOWER_FORMS_TABLE',
        'WAPOWER_QR_LOGS_TABLE',
        'WAPOWER_GLOBAL_WEBHOOK_URL'
    ];
    
    $missing_constants = 0;
    foreach ($required_constants as $constant) {
        if (!defined($constant)) {
            echo "   ✗ Missing constant: $constant\n";
            $missing_constants++;
        }
    }
    
    if ($missing_constants == 0) {
        echo "   ✓ All plugin constants defined properly\n";
        echo "     - Version: " . WAPOWER_VERSION . "\n";
        echo "     - Plugin Dir: " . WAPOWER_PLUGIN_DIR . "\n";
        echo "     - Webhook URL: " . WAPOWER_GLOBAL_WEBHOOK_URL . "\n";
    } else {
        echo "   ✗ Missing $missing_constants constants\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error loading main plugin file: " . $e->getMessage() . "\n";
}

// Test 5: Check CSS and JS files
echo "\n5. Testing asset files...\n";
$css_files = [
    '/home/user/webapp/wapower-saas/assets/css/admin-style.css',
    '/home/user/webapp/wapower-saas/assets/css/tenant-style.css'
];

$js_files = [
    '/home/user/webapp/wapower-saas/assets/js/admin-script.js',
    '/home/user/webapp/wapower-saas/assets/js/tenant-script.js'
];

foreach ($css_files as $file) {
    if (file_exists($file)) {
        $size = filesize($file);
        echo "   ✓ CSS file exists: " . basename($file) . " (" . number_format($size) . " bytes)\n";
    } else {
        echo "   ✗ Missing CSS file: " . basename($file) . "\n";
    }
}

foreach ($js_files as $file) {
    if (file_exists($file)) {
        $size = filesize($file);
        echo "   ✓ JS file exists: " . basename($file) . " (" . number_format($size) . " bytes)\n";
    } else {
        echo "   ✗ Missing JS file: " . basename($file) . "\n";
    }
}

echo "\n=== Testing Complete ===\n";

// Test 6: Check template files for basic PHP syntax
echo "\n6. Testing template files...\n";
$template_files = glob('/home/user/webapp/wapower-saas/templates/**/*.php', GLOB_BRACE);
$template_errors = 0;

foreach ($template_files as $file) {
    // Check for common template issues
    $content = file_get_contents($file);
    
    // Check for proper PHP opening tag
    if (strpos($content, '<?php') !== 0) {
        echo "   ⚠ Template missing proper PHP opening tag: " . basename($file) . "\n";
    }
    
    // Check for direct access protection
    if (strpos($content, 'ABSPATH') === false) {
        echo "   ⚠ Template missing direct access protection: " . basename($file) . "\n";
    }
    
    $template_errors++;
}

if ($template_errors == 0) {
    echo "   ✓ All template files checked (" . count($template_files) . " files)\n";
}

echo "\nTesting summary complete!\n";