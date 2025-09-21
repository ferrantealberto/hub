<?php
/**
 * WAPower SaaS Database Schema Testing Script
 */

echo "=== WAPower SaaS Database Schema Testing ===\n\n";

// Test database schema by analyzing the installer class
echo "1. Testing database installer class...\n";

$installer_file = '/home/user/webapp/wapower-saas/includes/core/class-wapower-installer.php';

if (file_exists($installer_file)) {
    $content = file_get_contents($installer_file);
    
    // Check for CREATE TABLE statements
    echo "2. Analyzing database tables...\n";
    
    $expected_tables = [
        'wapower_tenants',
        'wapower_plans', 
        'wapower_usage_stats',
        'wapower_conversations',
        'wapower_user_sessions',
        'wapower_forms',
        'wapower_qr_logs'
    ];
    
    foreach ($expected_tables as $table) {
        if (strpos($content, $table) !== false) {
            echo "   ✓ Found table definition: $table\n";
        } else {
            echo "   ✗ Missing table definition: $table\n";
        }
    }
    
    // Check for important database features
    echo "\n3. Checking database features...\n";
    
    $features = [
        'PRIMARY KEY' => 'Primary key constraints',
        'FOREIGN KEY' => 'Foreign key constraints', 
        'INDEX' => 'Database indexes',
        'AUTO_INCREMENT' => 'Auto increment columns',
        'UNIQUE' => 'Unique constraints',
        'utf8mb4_unicode_ci' => 'Unicode charset'
    ];
    
    foreach ($features as $feature => $description) {
        if (strpos($content, $feature) !== false) {
            echo "   ✓ $description found\n";
        } else {
            echo "   ⚠ $description not explicitly found\n";
        }
    }
    
    // Extract and display table creation SQL
    echo "\n4. Extracting table schemas...\n";
    preg_match_all('/CREATE TABLE[^;]+;/s', $content, $matches);
    
    if (!empty($matches[0])) {
        echo "   ✓ Found " . count($matches[0]) . " CREATE TABLE statements\n";
        
        foreach ($matches[0] as $i => $sql) {
            // Extract table name
            preg_match('/CREATE TABLE\s+`?([^`\s]+)`?/', $sql, $table_match);
            if (!empty($table_match[1])) {
                $table_name = str_replace(['{$wpdb->prefix}', '`'], '', $table_match[1]);
                echo "     - Table: $table_name\n";
                
                // Count columns
                $column_count = substr_count($sql, '`');
                echo "       Columns: ~" . ($column_count / 2) . "\n";
            }
        }
    } else {
        echo "   ⚠ No CREATE TABLE statements found in expected format\n";
    }
    
} else {
    echo "   ✗ Installer file not found\n";
}

// Test core classes for database operations
echo "\n5. Testing core class files for database methods...\n";

$core_classes = [
    'class-wapower-tenant-manager.php',
    'class-wapower-plan-manager.php'
];

foreach ($core_classes as $class_file) {
    $file_path = "/home/user/webapp/wapower-saas/includes/core/$class_file";
    
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        
        // Check for CRUD operations
        $crud_methods = [
            'INSERT' => 'Create operations',
            'SELECT' => 'Read operations', 
            'UPDATE' => 'Update operations',
            'DELETE' => 'Delete operations',
            'prepare(' => 'Prepared statements'
        ];
        
        echo "   Testing $class_file:\n";
        foreach ($crud_methods as $method => $description) {
            if (strpos($content, $method) !== false) {
                echo "     ✓ $description found\n";
            } else {
                echo "     ⚠ $description not found\n";
            }
        }
    }
}

echo "\n=== Database Testing Complete ===\n";

// Test JSON functions
echo "\n6. Testing JSON handling functions...\n";

$main_file = '/home/user/webapp/wapower-saas/wapower-saas.php';
if (file_exists($main_file)) {
    $content = file_get_contents($main_file);
    
    if (strpos($content, 'robust_json_decode') !== false) {
        echo "   ✓ Found robust_json_decode function\n";
        
        // Extract the function
        preg_match('/function robust_json_decode.*?^}/ms', $content, $matches);
        
        if (!empty($matches[0])) {
            echo "   ✓ Function definition extracted successfully\n";
            
            // Check for error handling
            if (strpos($matches[0], 'json_last_error') !== false) {
                echo "   ✓ JSON error handling found\n";
            }
            
            // Check for encoding fixes
            if (strpos($matches[0], 'utf8_encode') !== false) {
                echo "   ✓ UTF-8 encoding fixes found\n";
            }
        }
    } else {
        echo "   ✗ robust_json_decode function not found\n";
    }
}

echo "\nDatabase schema analysis complete!\n";