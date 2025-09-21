<?php
/**
 * Admin Settings Template
 * 
 * System configuration and settings management interface
 * Global settings, API configuration, and system maintenance
 *
 * @package WAPowerSaaS
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check admin capabilities
if (!current_user_can('manage_options')) {
    wp_die(__('Access denied.', 'wapower-saas'));
}

// Handle form submissions
if ($_POST && wp_verify_nonce($_POST['wapower_settings_nonce'], 'wapower_settings_action')) {
    $settings_updated = false;
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'save_general_settings':
                $general_settings = array(
                    'plugin_name' => sanitize_text_field($_POST['plugin_name']),
                    'default_plan' => (int) $_POST['default_plan'],
                    'allow_registration' => isset($_POST['allow_registration']) ? 1 : 0,
                    'require_approval' => isset($_POST['require_approval']) ? 1 : 0,
                    'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0,
                    'debug_mode' => isset($_POST['debug_mode']) ? 1 : 0
                );
                update_option('wapower_general_settings', $general_settings);
                $settings_updated = true;
                break;
                
            case 'save_api_settings':
                $api_settings = array(
                    'whatsapp_api_url' => sanitize_url($_POST['whatsapp_api_url']),
                    'whatsapp_api_token' => sanitize_text_field($_POST['whatsapp_api_token']),
                    'webhook_secret' => sanitize_text_field($_POST['webhook_secret']),
                    'rate_limit_enabled' => isset($_POST['rate_limit_enabled']) ? 1 : 0,
                    'rate_limit_requests' => (int) $_POST['rate_limit_requests'],
                    'rate_limit_window' => (int) $_POST['rate_limit_window'],
                    'api_timeout' => (int) $_POST['api_timeout']
                );
                update_option('wapower_api_settings', $api_settings);
                $settings_updated = true;
                break;
                
            case 'save_notification_settings':
                $notification_settings = array(
                    'admin_notifications' => isset($_POST['admin_notifications']) ? 1 : 0,
                    'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
                    'notification_email' => sanitize_email($_POST['notification_email']),
                    'tenant_limit_alerts' => isset($_POST['tenant_limit_alerts']) ? 1 : 0,
                    'system_health_alerts' => isset($_POST['system_health_alerts']) ? 1 : 0,
                    'usage_reports' => isset($_POST['usage_reports']) ? 1 : 0,
                    'report_frequency' => sanitize_text_field($_POST['report_frequency'])
                );
                update_option('wapower_notification_settings', $notification_settings);
                $settings_updated = true;
                break;
                
            case 'save_security_settings':
                $security_settings = array(
                    'enable_2fa' => isset($_POST['enable_2fa']) ? 1 : 0,
                    'password_policy' => isset($_POST['password_policy']) ? 1 : 0,
                    'session_timeout' => (int) $_POST['session_timeout'],
                    'login_attempts' => (int) $_POST['login_attempts'],
                    'lockout_duration' => (int) $_POST['lockout_duration'],
                    'ip_whitelist' => sanitize_textarea_field($_POST['ip_whitelist']),
                    'data_retention_days' => (int) $_POST['data_retention_days']
                );
                update_option('wapower_security_settings', $security_settings);
                $settings_updated = true;
                break;
        }
    }
    
    if ($settings_updated) {
        echo '<div class="notice notice-success"><p>' . 
             esc_html__('Settings saved successfully!', 'wapower-saas') . '</p></div>';
    }
}

// Get current settings
$general_settings = get_option('wapower_general_settings', array());
$api_settings = get_option('wapower_api_settings', array());
$notification_settings = get_option('wapower_notification_settings', array());
$security_settings = get_option('wapower_security_settings', array());

// Set defaults
$general_settings = wp_parse_args($general_settings, array(
    'plugin_name' => 'WAPower SaaS',
    'default_plan' => 1,
    'allow_registration' => 1,
    'require_approval' => 0,
    'maintenance_mode' => 0,
    'debug_mode' => 0
));

$api_settings = wp_parse_args($api_settings, array(
    'whatsapp_api_url' => '',
    'whatsapp_api_token' => '',
    'webhook_secret' => wp_generate_password(32, false),
    'rate_limit_enabled' => 1,
    'rate_limit_requests' => 1000,
    'rate_limit_window' => 3600,
    'api_timeout' => 30
));

$notification_settings = wp_parse_args($notification_settings, array(
    'admin_notifications' => 1,
    'email_notifications' => 1,
    'notification_email' => get_option('admin_email'),
    'tenant_limit_alerts' => 1,
    'system_health_alerts' => 1,
    'usage_reports' => 1,
    'report_frequency' => 'weekly'
));

$security_settings = wp_parse_args($security_settings, array(
    'enable_2fa' => 0,
    'password_policy' => 1,
    'session_timeout' => 24,
    'login_attempts' => 5,
    'lockout_duration' => 30,
    'ip_whitelist' => '',
    'data_retention_days' => 365
));

// Get available plans
$plan_manager = WAPower_Plan_Manager::get_instance();
$available_plans = $plan_manager->get_all_plans();

// Get system information
$system_info = array(
    'plugin_version' => '1.0.0',
    'wordpress_version' => get_bloginfo('version'),
    'php_version' => PHP_VERSION,
    'database_version' => $GLOBALS['wpdb']->db_version(),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'upload_max_filesize' => ini_get('upload_max_filesize')
);
?>

<div class="wrap wapower-admin-settings">
    <div class="wapower-header">
        <h1><?php echo esc_html__('WAPower SaaS Settings', 'wapower-saas'); ?></h1>
        <div class="header-actions">
            <button type="button" class="button" id="export-settings-btn">
                <span class="dashicons dashicons-download"></span>
                <?php echo esc_html__('Export Settings', 'wapower-saas'); ?>
            </button>
            <button type="button" class="button" id="import-settings-btn">
                <span class="dashicons dashicons-upload"></span>
                <?php echo esc_html__('Import Settings', 'wapower-saas'); ?>
            </button>
        </div>
    </div>

    <!-- Settings Tabs -->
    <div class="wapower-tabs">
        <nav class="tab-nav">
            <button class="tab-item active" data-tab="general">
                <span class="dashicons dashicons-admin-settings"></span>
                <?php echo esc_html__('General', 'wapower-saas'); ?>
            </button>
            <button class="tab-item" data-tab="api">
                <span class="dashicons dashicons-admin-links"></span>
                <?php echo esc_html__('API & Integration', 'wapower-saas'); ?>
            </button>
            <button class="tab-item" data-tab="notifications">
                <span class="dashicons dashicons-email-alt"></span>
                <?php echo esc_html__('Notifications', 'wapower-saas'); ?>
            </button>
            <button class="tab-item" data-tab="security">
                <span class="dashicons dashicons-lock"></span>
                <?php echo esc_html__('Security', 'wapower-saas'); ?>
            </button>
            <button class="tab-item" data-tab="maintenance">
                <span class="dashicons dashicons-admin-tools"></span>
                <?php echo esc_html__('Maintenance', 'wapower-saas'); ?>
            </button>
        </nav>
    </div>

    <!-- General Settings Tab -->
    <div id="general" class="wapower-tab-content active">
        <div class="wapower-card">
            <div class="wapower-card-header">
                <h3><?php echo esc_html__('General Settings', 'wapower-saas'); ?></h3>
            </div>
            <div class="wapower-card-body">
                <form method="post" class="wapower-settings-form">
                    <?php wp_nonce_field('wapower_settings_action', 'wapower_settings_nonce'); ?>
                    <input type="hidden" name="action" value="save_general_settings">
                    
                    <div class="wapower-form-row">
                        <label for="plugin_name"><?php echo esc_html__('Plugin Name', 'wapower-saas'); ?></label>
                        <input type="text" id="plugin_name" name="plugin_name" 
                               value="<?php echo esc_attr($general_settings['plugin_name']); ?>" 
                               class="wapower-input" required>
                        <div class="wapower-form-help">
                            <?php echo esc_html__('Display name for the plugin throughout the system', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="wapower-form-row">
                        <label for="default_plan"><?php echo esc_html__('Default Plan for New Tenants', 'wapower-saas'); ?></label>
                        <select id="default_plan" name="default_plan" class="wapower-select">
                            <?php foreach ($available_plans as $plan): ?>
                            <option value="<?php echo esc_attr($plan['id']); ?>" 
                                    <?php selected($general_settings['default_plan'], $plan['id']); ?>>
                                <?php echo esc_html($plan['name']); ?> - $<?php echo number_format($plan['price'], 2); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="wapower-form-help">
                            <?php echo esc_html__('Plan automatically assigned to new tenants', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('Registration Settings', 'wapower-saas'); ?></h4>
                        
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="allow_registration" value="1" 
                                       <?php checked($general_settings['allow_registration'], 1); ?>>
                                <?php echo esc_html__('Allow tenant self-registration', 'wapower-saas'); ?>
                            </label>
                            
                            <label class="checkbox-label">
                                <input type="checkbox" name="require_approval" value="1" 
                                       <?php checked($general_settings['require_approval'], 1); ?>>
                                <?php echo esc_html__('Require admin approval for new tenants', 'wapower-saas'); ?>
                            </label>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('System Settings', 'wapower-saas'); ?></h4>
                        
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="maintenance_mode" value="1" 
                                       <?php checked($general_settings['maintenance_mode'], 1); ?>>
                                <?php echo esc_html__('Enable maintenance mode', 'wapower-saas'); ?>
                            </label>
                            
                            <label class="checkbox-label">
                                <input type="checkbox" name="debug_mode" value="1" 
                                       <?php checked($general_settings['debug_mode'], 1); ?>>
                                <?php echo esc_html__('Enable debug mode (logs additional information)', 'wapower-saas'); ?>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-submit-row">
                        <button type="submit" class="button button-primary">
                            <?php echo esc_html__('Save General Settings', 'wapower-saas'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- API & Integration Settings Tab -->
    <div id="api" class="wapower-tab-content">
        <div class="wapower-card">
            <div class="wapower-card-header">
                <h3><?php echo esc_html__('WhatsApp API Configuration', 'wapower-saas'); ?></h3>
            </div>
            <div class="wapower-card-body">
                <form method="post" class="wapower-settings-form">
                    <?php wp_nonce_field('wapower_settings_action', 'wapower_settings_nonce'); ?>
                    <input type="hidden" name="action" value="save_api_settings">
                    
                    <div class="wapower-form-row">
                        <label for="whatsapp_api_url"><?php echo esc_html__('WhatsApp API URL', 'wapower-saas'); ?></label>
                        <input type="url" id="whatsapp_api_url" name="whatsapp_api_url" 
                               value="<?php echo esc_attr($api_settings['whatsapp_api_url']); ?>" 
                               class="wapower-input" placeholder="https://api.whatsapp.com/v1/">
                        <div class="wapower-form-help">
                            <?php echo esc_html__('Base URL for WhatsApp Business API calls', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="wapower-form-row">
                        <label for="whatsapp_api_token"><?php echo esc_html__('API Access Token', 'wapower-saas'); ?></label>
                        <input type="password" id="whatsapp_api_token" name="whatsapp_api_token" 
                               value="<?php echo esc_attr($api_settings['whatsapp_api_token']); ?>" 
                               class="wapower-input" placeholder="Your WhatsApp API token">
                        <div class="wapower-form-help">
                            <?php echo esc_html__('Access token for authenticating API requests', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="wapower-form-row">
                        <label for="webhook_secret"><?php echo esc_html__('Webhook Secret', 'wapower-saas'); ?></label>
                        <div class="input-with-button">
                            <input type="text" id="webhook_secret" name="webhook_secret" 
                                   value="<?php echo esc_attr($api_settings['webhook_secret']); ?>" 
                                   class="wapower-input" readonly>
                            <button type="button" class="button" id="generate-webhook-secret">
                                <?php echo esc_html__('Generate New', 'wapower-saas'); ?>
                            </button>
                        </div>
                        <div class="wapower-form-help">
                            <?php echo esc_html__('Secret key used to validate incoming webhooks', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('Rate Limiting', 'wapower-saas'); ?></h4>
                        
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="rate_limit_enabled" value="1" 
                                       <?php checked($api_settings['rate_limit_enabled'], 1); ?>>
                                <?php echo esc_html__('Enable API rate limiting', 'wapower-saas'); ?>
                            </label>
                        </div>
                        
                        <div class="form-grid">
                            <div class="wapower-form-row">
                                <label for="rate_limit_requests"><?php echo esc_html__('Max Requests', 'wapower-saas'); ?></label>
                                <input type="number" id="rate_limit_requests" name="rate_limit_requests" 
                                       value="<?php echo esc_attr($api_settings['rate_limit_requests']); ?>" 
                                       class="wapower-input" min="1" max="10000">
                            </div>
                            
                            <div class="wapower-form-row">
                                <label for="rate_limit_window"><?php echo esc_html__('Time Window (seconds)', 'wapower-saas'); ?></label>
                                <input type="number" id="rate_limit_window" name="rate_limit_window" 
                                       value="<?php echo esc_attr($api_settings['rate_limit_window']); ?>" 
                                       class="wapower-input" min="60" max="86400">
                            </div>
                        </div>
                    </div>
                    
                    <div class="wapower-form-row">
                        <label for="api_timeout"><?php echo esc_html__('API Timeout (seconds)', 'wapower-saas'); ?></label>
                        <input type="number" id="api_timeout" name="api_timeout" 
                               value="<?php echo esc_attr($api_settings['api_timeout']); ?>" 
                               class="wapower-input" min="5" max="300">
                        <div class="wapower-form-help">
                            <?php echo esc_html__('Maximum time to wait for API responses', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="form-submit-row">
                        <button type="submit" class="button button-primary">
                            <?php echo esc_html__('Save API Settings', 'wapower-saas'); ?>
                        </button>
                        <button type="button" class="button" id="test-api-connection">
                            <?php echo esc_html__('Test API Connection', 'wapower-saas'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Notifications Settings Tab -->
    <div id="notifications" class="wapower-tab-content">
        <div class="wapower-card">
            <div class="wapower-card-header">
                <h3><?php echo esc_html__('Notification Settings', 'wapower-saas'); ?></h3>
            </div>
            <div class="wapower-card-body">
                <form method="post" class="wapower-settings-form">
                    <?php wp_nonce_field('wapower_settings_action', 'wapower_settings_nonce'); ?>
                    <input type="hidden" name="action" value="save_notification_settings">
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('General Notifications', 'wapower-saas'); ?></h4>
                        
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="admin_notifications" value="1" 
                                       <?php checked($notification_settings['admin_notifications'], 1); ?>>
                                <?php echo esc_html__('Enable admin notifications', 'wapower-saas'); ?>
                            </label>
                            
                            <label class="checkbox-label">
                                <input type="checkbox" name="email_notifications" value="1" 
                                       <?php checked($notification_settings['email_notifications'], 1); ?>>
                                <?php echo esc_html__('Send email notifications', 'wapower-saas'); ?>
                            </label>
                        </div>
                        
                        <div class="wapower-form-row">
                            <label for="notification_email"><?php echo esc_html__('Notification Email', 'wapower-saas'); ?></label>
                            <input type="email" id="notification_email" name="notification_email" 
                                   value="<?php echo esc_attr($notification_settings['notification_email']); ?>" 
                                   class="wapower-input" required>
                            <div class="wapower-form-help">
                                <?php echo esc_html__('Email address for receiving system notifications', 'wapower-saas'); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('Alert Types', 'wapower-saas'); ?></h4>
                        
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="tenant_limit_alerts" value="1" 
                                       <?php checked($notification_settings['tenant_limit_alerts'], 1); ?>>
                                <?php echo esc_html__('Tenant usage limit alerts', 'wapower-saas'); ?>
                            </label>
                            
                            <label class="checkbox-label">
                                <input type="checkbox" name="system_health_alerts" value="1" 
                                       <?php checked($notification_settings['system_health_alerts'], 1); ?>>
                                <?php echo esc_html__('System health alerts', 'wapower-saas'); ?>
                            </label>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('Usage Reports', 'wapower-saas'); ?></h4>
                        
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="usage_reports" value="1" 
                                       <?php checked($notification_settings['usage_reports'], 1); ?>>
                                <?php echo esc_html__('Send periodic usage reports', 'wapower-saas'); ?>
                            </label>
                        </div>
                        
                        <div class="wapower-form-row">
                            <label for="report_frequency"><?php echo esc_html__('Report Frequency', 'wapower-saas'); ?></label>
                            <select id="report_frequency" name="report_frequency" class="wapower-select">
                                <option value="daily" <?php selected($notification_settings['report_frequency'], 'daily'); ?>>
                                    <?php echo esc_html__('Daily', 'wapower-saas'); ?>
                                </option>
                                <option value="weekly" <?php selected($notification_settings['report_frequency'], 'weekly'); ?>>
                                    <?php echo esc_html__('Weekly', 'wapower-saas'); ?>
                                </option>
                                <option value="monthly" <?php selected($notification_settings['report_frequency'], 'monthly'); ?>>
                                    <?php echo esc_html__('Monthly', 'wapower-saas'); ?>
                                </option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-submit-row">
                        <button type="submit" class="button button-primary">
                            <?php echo esc_html__('Save Notification Settings', 'wapower-saas'); ?>
                        </button>
                        <button type="button" class="button" id="test-email-notification">
                            <?php echo esc_html__('Send Test Email', 'wapower-saas'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Security Settings Tab -->
    <div id="security" class="wapower-tab-content">
        <div class="wapower-card">
            <div class="wapower-card-header">
                <h3><?php echo esc_html__('Security Settings', 'wapower-saas'); ?></h3>
            </div>
            <div class="wapower-card-body">
                <form method="post" class="wapower-settings-form">
                    <?php wp_nonce_field('wapower_settings_action', 'wapower_settings_nonce'); ?>
                    <input type="hidden" name="action" value="save_security_settings">
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('Authentication', 'wapower-saas'); ?></h4>
                        
                        <div class="checkbox-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="enable_2fa" value="1" 
                                       <?php checked($security_settings['enable_2fa'], 1); ?>>
                                <?php echo esc_html__('Enable two-factor authentication', 'wapower-saas'); ?>
                            </label>
                            
                            <label class="checkbox-label">
                                <input type="checkbox" name="password_policy" value="1" 
                                       <?php checked($security_settings['password_policy'], 1); ?>>
                                <?php echo esc_html__('Enforce strong password policy', 'wapower-saas'); ?>
                            </label>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('Session Management', 'wapower-saas'); ?></h4>
                        
                        <div class="wapower-form-row">
                            <label for="session_timeout"><?php echo esc_html__('Session Timeout (hours)', 'wapower-saas'); ?></label>
                            <input type="number" id="session_timeout" name="session_timeout" 
                                   value="<?php echo esc_attr($security_settings['session_timeout']); ?>" 
                                   class="wapower-input" min="1" max="168">
                            <div class="wapower-form-help">
                                <?php echo esc_html__('Automatically log out users after this period of inactivity', 'wapower-saas'); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="settings-section">
                        <h4><?php echo esc_html__('Brute Force Protection', 'wapower-saas'); ?></h4>
                        
                        <div class="form-grid">
                            <div class="wapower-form-row">
                                <label for="login_attempts"><?php echo esc_html__('Max Login Attempts', 'wapower-saas'); ?></label>
                                <input type="number" id="login_attempts" name="login_attempts" 
                                       value="<?php echo esc_attr($security_settings['login_attempts']); ?>" 
                                       class="wapower-input" min="3" max="20">
                            </div>
                            
                            <div class="wapower-form-row">
                                <label for="lockout_duration"><?php echo esc_html__('Lockout Duration (minutes)', 'wapower-saas'); ?></label>
                                <input type="number" id="lockout_duration" name="lockout_duration" 
                                       value="<?php echo esc_attr($security_settings['lockout_duration']); ?>" 
                                       class="wapower-input" min="5" max="1440">
                            </div>
                        </div>
                    </div>
                    
                    <div class="wapower-form-row">
                        <label for="ip_whitelist"><?php echo esc_html__('IP Whitelist', 'wapower-saas'); ?></label>
                        <textarea id="ip_whitelist" name="ip_whitelist" class="wapower-textarea" rows="4"
                                  placeholder="192.168.1.1&#10;10.0.0.0/8"><?php echo esc_textarea($security_settings['ip_whitelist']); ?></textarea>
                        <div class="wapower-form-help">
                            <?php echo esc_html__('One IP address or CIDR range per line. Leave empty to allow all IPs.', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="wapower-form-row">
                        <label for="data_retention_days"><?php echo esc_html__('Data Retention (days)', 'wapower-saas'); ?></label>
                        <input type="number" id="data_retention_days" name="data_retention_days" 
                               value="<?php echo esc_attr($security_settings['data_retention_days']); ?>" 
                               class="wapower-input" min="30" max="3650">
                        <div class="wapower-form-help">
                            <?php echo esc_html__('Automatically delete old data after this many days', 'wapower-saas'); ?>
                        </div>
                    </div>
                    
                    <div class="form-submit-row">
                        <button type="submit" class="button button-primary">
                            <?php echo esc_html__('Save Security Settings', 'wapower-saas'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Maintenance Tab -->
    <div id="maintenance" class="wapower-tab-content">
        <div class="wapower-grid wapower-grid-2">
            <!-- System Information -->
            <div class="wapower-card">
                <div class="wapower-card-header">
                    <h3><?php echo esc_html__('System Information', 'wapower-saas'); ?></h3>
                </div>
                <div class="wapower-card-body">
                    <div class="system-info-list">
                        <?php foreach ($system_info as $key => $value): ?>
                        <div class="system-info-item">
                            <span class="info-label"><?php echo esc_html(ucfirst(str_replace('_', ' ', $key))); ?>:</span>
                            <span class="info-value"><?php echo esc_html($value); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Maintenance Actions -->
            <div class="wapower-card">
                <div class="wapower-card-header">
                    <h3><?php echo esc_html__('Maintenance Actions', 'wapower-saas'); ?></h3>
                </div>
                <div class="wapower-card-body">
                    <div class="maintenance-actions">
                        <button type="button" class="button button-primary maintenance-btn" data-action="clear_cache">
                            <span class="dashicons dashicons-update"></span>
                            <?php echo esc_html__('Clear Cache', 'wapower-saas'); ?>
                        </button>
                        
                        <button type="button" class="button maintenance-btn" data-action="optimize_database">
                            <span class="dashicons dashicons-database"></span>
                            <?php echo esc_html__('Optimize Database', 'wapower-saas'); ?>
                        </button>
                        
                        <button type="button" class="button maintenance-btn" data-action="cleanup_logs">
                            <span class="dashicons dashicons-trash"></span>
                            <?php echo esc_html__('Clean Up Logs', 'wapower-saas'); ?>
                        </button>
                        
                        <button type="button" class="button maintenance-btn" data-action="reset_stats">
                            <span class="dashicons dashicons-chart-bar"></span>
                            <?php echo esc_html__('Reset Statistics', 'wapower-saas'); ?>
                        </button>
                        
                        <button type="button" class="button button-secondary maintenance-btn" data-action="backup_settings">
                            <span class="dashicons dashicons-download"></span>
                            <?php echo esc_html__('Backup Settings', 'wapower-saas'); ?>
                        </button>
                        
                        <button type="button" class="button button-secondary maintenance-btn" data-action="export_data">
                            <span class="dashicons dashicons-migrate"></span>
                            <?php echo esc_html__('Export All Data', 'wapower-saas'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Database Status -->
        <div class="wapower-card">
            <div class="wapower-card-header">
                <h3><?php echo esc_html__('Database Status', 'wapower-saas'); ?></h3>
            </div>
            <div class="wapower-card-body">
                <div id="database-status">
                    <?php echo esc_html__('Loading database status...', 'wapower-saas'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Import Settings Modal -->
<div id="import-modal" class="wapower-modal" style="display: none;">
    <div class="wapower-modal-content">
        <div class="wapower-modal-header">
            <h2><?php echo esc_html__('Import Settings', 'wapower-saas'); ?></h2>
            <button type="button" class="wapower-modal-close">&times;</button>
        </div>
        
        <div class="wapower-modal-body">
            <form id="import-form" enctype="multipart/form-data">
                <div class="wapower-form-row">
                    <label for="settings_file"><?php echo esc_html__('Settings File:', 'wapower-saas'); ?></label>
                    <input type="file" id="settings_file" name="settings_file" 
                           accept=".json,.txt" class="wapower-input" required>
                    <div class="wapower-form-help">
                        <?php echo esc_html__('Upload a JSON file exported from WAPower SaaS', 'wapower-saas'); ?>
                    </div>
                </div>
                
                <div class="wapower-form-row">
                    <label><?php echo esc_html__('Import Options:', 'wapower-saas'); ?></label>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="import_general" value="1" checked>
                            <?php echo esc_html__('General Settings', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="import_api" value="1" checked>
                            <?php echo esc_html__('API Settings', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="import_notifications" value="1" checked>
                            <?php echo esc_html__('Notification Settings', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="import_security" value="1">
                            <?php echo esc_html__('Security Settings', 'wapower-saas'); ?>
                        </label>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="wapower-modal-footer">
            <button type="button" class="button wapower-modal-close">
                <?php echo esc_html__('Cancel', 'wapower-saas'); ?>
            </button>
            <button type="button" class="button button-primary" id="import-confirm">
                <?php echo esc_html__('Import Settings', 'wapower-saas'); ?>
            </button>
        </div>
    </div>
</div>

<style>
.wapower-admin-settings {
    max-width: 1200px;
}

.wapower-tabs {
    margin-bottom: 30px;
}

.tab-nav {
    display: flex;
    border-bottom: 2px solid var(--wapower-gray-200);
    margin-bottom: 0;
}

.tab-item {
    background: none;
    border: none;
    padding: 15px 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--wapower-gray-600);
    font-weight: 500;
    border-bottom: 3px solid transparent;
    transition: var(--wapower-transition);
}

.tab-item:hover {
    color: var(--wapower-primary);
    background: var(--wapower-gray-50);
}

.tab-item.active {
    color: var(--wapower-primary);
    border-bottom-color: var(--wapower-primary);
    background: var(--wapower-gray-50);
}

.wapower-tab-content {
    display: none;
}

.wapower-tab-content.active {
    display: block;
}

.settings-section {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--wapower-gray-200);
}

.settings-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.settings-section h4 {
    margin: 0 0 15px 0;
    color: var(--wapower-gray-800);
    font-size: 16px;
    font-weight: 600;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.form-submit-row {
    display: flex;
    gap: 15px;
    padding-top: 20px;
    border-top: 1px solid var(--wapower-gray-200);
    margin-top: 20px;
}

.input-with-button {
    display: flex;
    gap: 10px;
}

.input-with-button .wapower-input {
    flex: 1;
}

.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: normal;
    cursor: pointer;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin: 0;
}

.system-info-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.system-info-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid var(--wapower-gray-200);
}

.system-info-item:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: var(--wapower-gray-700);
}

.info-value {
    color: var(--wapower-gray-600);
    font-family: 'Courier New', monospace;
}

.maintenance-actions {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.maintenance-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    text-align: left;
    justify-content: flex-start;
}

.maintenance-btn .dashicons {
    font-size: 16px;
}

#database-status {
    background: var(--wapower-gray-50);
    padding: 20px;
    border-radius: var(--wapower-border-radius);
    border: 1px solid var(--wapower-gray-200);
}

@media (max-width: 768px) {
    .tab-nav {
        flex-wrap: wrap;
    }
    
    .tab-item {
        flex: 1;
        min-width: 120px;
        justify-content: center;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .maintenance-actions {
        grid-template-columns: 1fr;
    }
    
    .system-info-item {
        flex-direction: column;
        gap: 4px;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Tab switching
    $('.tab-item').on('click', function() {
        var targetTab = $(this).data('tab');
        
        // Update active tab
        $('.tab-item').removeClass('active');
        $(this).addClass('active');
        
        // Show target content
        $('.wapower-tab-content').removeClass('active');
        $('#' + targetTab).addClass('active');
    });
    
    // Generate new webhook secret
    $('#generate-webhook-secret').on('click', function() {
        if (confirm('<?php echo esc_js(__("Generate a new webhook secret? This will invalidate existing webhooks.", "wapower-saas")); ?>')) {
            var newSecret = Math.random().toString(36).substring(2) + Math.random().toString(36).substring(2);
            $('#webhook_secret').val(newSecret);
        }
    });
    
    // Test API connection
    $('#test-api-connection').on('click', function() {
        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.prop('disabled', true).text('<?php echo esc_js(__("Testing...", "wapower-saas")); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_test_api_connection',
                api_url: $('#whatsapp_api_url').val(),
                api_token: $('#whatsapp_api_token').val(),
                nonce: '<?php echo wp_create_nonce("wapower_test_api"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__("API connection successful!", "wapower-saas")); ?>');
                } else {
                    alert('<?php echo esc_js(__("API connection failed: ", "wapower-saas")); ?>' + (response.data || ''));
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error testing API connection", "wapower-saas")); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Test email notification
    $('#test-email-notification').on('click', function() {
        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.prop('disabled', true).text('<?php echo esc_js(__("Sending...", "wapower-saas")); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_test_email_notification',
                email: $('#notification_email').val(),
                nonce: '<?php echo wp_create_nonce("wapower_test_email"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__("Test email sent successfully!", "wapower-saas")); ?>');
                } else {
                    alert('<?php echo esc_js(__("Failed to send test email: ", "wapower-saas")); ?>' + (response.data || ''));
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error sending test email", "wapower-saas")); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Maintenance actions
    $('.maintenance-btn').on('click', function() {
        var action = $(this).data('action');
        var $btn = $(this);
        var originalText = $btn.text();
        
        if (!confirm('<?php echo esc_js(__("Are you sure you want to perform this action?", "wapower-saas")); ?>')) {
            return;
        }
        
        $btn.prop('disabled', true).text('<?php echo esc_js(__("Processing...", "wapower-saas")); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_maintenance_action',
                maintenance_action: action,
                nonce: '<?php echo wp_create_nonce("wapower_maintenance"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message || '<?php echo esc_js(__("Action completed successfully!", "wapower-saas")); ?>');
                    
                    if (action === 'backup_settings' && response.data.download_url) {
                        window.location.href = response.data.download_url;
                    }
                } else {
                    alert(response.data || '<?php echo esc_js(__("Action failed", "wapower-saas")); ?>');
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error performing action", "wapower-saas")); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Export settings
    $('#export-settings-btn').on('click', function() {
        window.location.href = ajaxurl + '?action=wapower_export_settings&nonce=' + 
                              '<?php echo wp_create_nonce("wapower_export_settings"); ?>';
    });
    
    // Import settings modal
    $('#import-settings-btn').on('click', function() {
        $('#import-modal').fadeIn(300);
    });
    
    $('.wapower-modal-close').on('click', function() {
        $('.wapower-modal').fadeOut(300);
    });
    
    $('.wapower-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).fadeOut(300);
        }
    });
    
    // Import settings
    $('#import-confirm').on('click', function() {
        var formData = new FormData($('#import-form')[0]);
        formData.append('action', 'wapower_import_settings');
        formData.append('nonce', '<?php echo wp_create_nonce("wapower_import_settings"); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    alert('<?php echo esc_js(__("Settings imported successfully!", "wapower-saas")); ?>');
                    location.reload();
                } else {
                    alert('<?php echo esc_js(__("Import failed: ", "wapower-saas")); ?>' + (response.data || ''));
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error importing settings", "wapower-saas")); ?>');
            }
        });
    });
    
    // Load database status
    function loadDatabaseStatus() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_get_database_status',
                nonce: '<?php echo wp_create_nonce("wapower_database_status"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    $('#database-status').html(response.data.html);
                }
            }
        });
    }
    
    // Load database status when maintenance tab is shown
    $('[data-tab="maintenance"]').on('click', function() {
        setTimeout(loadDatabaseStatus, 100);
    });
});
</script>