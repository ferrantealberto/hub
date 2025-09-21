<?php
/**
 * Tenant Dashboard Template
 * 
 * Unified dashboard interface for tenants to manage their WhatsApp functionality
 * Based on wa-dashboard-final-FUNZIONANTE design
 *
 * @package WAPowerSaaS
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current user's tenant info
$current_user = wp_get_current_user();
$tenant_manager = WAPower_Tenant_Manager::get_instance();
$tenant = $tenant_manager->get_tenant_by_user_id($current_user->ID);

if (!$tenant) {
    wp_die(__('Access denied. No tenant associated with your account.', 'wapower-saas'));
}

// Get plan information
$plan_manager = WAPower_Plan_Manager::get_instance();
$plan = $plan_manager->get_plan($tenant['plan_id']);

// Get usage stats
$usage_stats = $tenant_manager->get_usage_stats($tenant['id']);

// Get recent activity
$responder = WAPower_Responder::get_instance();
$recent_conversations = $responder->get_recent_conversations($tenant['id'], 5);

// Get QR forms count
$qr_builder = WAPower_QR_Builder::get_instance();
$qr_forms_count = $qr_builder->get_forms_count($tenant['id']);

// Calculate usage percentages
$message_usage_percent = $plan['message_limit'] > 0 ? 
    min(100, ($usage_stats['messages_sent'] / $plan['message_limit']) * 100) : 0;
    
$conversation_usage_percent = $plan['conversation_limit'] > 0 ? 
    min(100, ($usage_stats['conversations_count'] / $plan['conversation_limit']) * 100) : 0;
?>

<div class="wrap wapower-tenant-dashboard">
    <div class="wapower-header">
        <h1><?php echo esc_html__('WAPower Dashboard', 'wapower-saas'); ?></h1>
        <div class="tenant-info">
            <span class="tenant-name"><?php echo esc_html($tenant['name']); ?></span>
            <span class="tenant-plan"><?php echo esc_html($plan['name']); ?></span>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="wapower-stats-grid">
        <div class="stat-card messages">
            <div class="stat-icon">
                <span class="dashicons dashicons-email-alt"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo esc_html__('Messages Sent', 'wapower-saas'); ?></h3>
                <div class="stat-number">
                    <?php echo number_format($usage_stats['messages_sent']); ?>
                    <?php if ($plan['message_limit'] > 0): ?>
                        <span class="stat-limit">/ <?php echo number_format($plan['message_limit']); ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($plan['message_limit'] > 0): ?>
                <div class="stat-progress">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $message_usage_percent; ?>%"></div>
                    </div>
                    <span class="progress-text"><?php echo round($message_usage_percent, 1); ?>%</span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="stat-card conversations">
            <div class="stat-icon">
                <span class="dashicons dashicons-format-chat"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo esc_html__('Active Conversations', 'wapower-saas'); ?></h3>
                <div class="stat-number">
                    <?php echo number_format($usage_stats['conversations_count']); ?>
                    <?php if ($plan['conversation_limit'] > 0): ?>
                        <span class="stat-limit">/ <?php echo number_format($plan['conversation_limit']); ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($plan['conversation_limit'] > 0): ?>
                <div class="stat-progress">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $conversation_usage_percent; ?>%"></div>
                    </div>
                    <span class="progress-text"><?php echo round($conversation_usage_percent, 1); ?>%</span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="stat-card qr-forms">
            <div class="stat-icon">
                <span class="dashicons dashicons-clipboard"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo esc_html__('QR Forms', 'wapower-saas'); ?></h3>
                <div class="stat-number">
                    <?php echo number_format($qr_forms_count); ?>
                    <?php if ($plan['qr_forms_limit'] > 0): ?>
                        <span class="stat-limit">/ <?php echo number_format($plan['qr_forms_limit']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="stat-card webhook-calls">
            <div class="stat-icon">
                <span class="dashicons dashicons-admin-links"></span>
            </div>
            <div class="stat-content">
                <h3><?php echo esc_html__('API Calls Today', 'wapower-saas'); ?></h3>
                <div class="stat-number">
                    <?php echo number_format($usage_stats['api_calls_today']); ?>
                    <?php if ($plan['api_calls_limit'] > 0): ?>
                        <span class="stat-limit">/ <?php echo number_format($plan['api_calls_limit']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="wapower-quick-actions">
        <h2><?php echo esc_html__('Quick Actions', 'wapower-saas'); ?></h2>
        <div class="actions-grid">
            <a href="<?php echo admin_url('admin.php?page=wapower-tenant-responder'); ?>" class="action-card">
                <div class="action-icon">
                    <span class="dashicons dashicons-admin-comments"></span>
                </div>
                <div class="action-content">
                    <h3><?php echo esc_html__('Auto Responder', 'wapower-saas'); ?></h3>
                    <p><?php echo esc_html__('Configure automated responses and triggers', 'wapower-saas'); ?></p>
                </div>
            </a>

            <a href="<?php echo admin_url('admin.php?page=wapower-tenant-qr-builder'); ?>" class="action-card">
                <div class="action-icon">
                    <span class="dashicons dashicons-admin-page"></span>
                </div>
                <div class="action-content">
                    <h3><?php echo esc_html__('QR Builder', 'wapower-saas'); ?></h3>
                    <p><?php echo esc_html__('Create and manage QR code forms', 'wapower-saas'); ?></p>
                </div>
            </a>

            <a href="<?php echo admin_url('admin.php?page=wapower-tenant-stats'); ?>" class="action-card">
                <div class="action-icon">
                    <span class="dashicons dashicons-chart-bar"></span>
                </div>
                <div class="action-content">
                    <h3><?php echo esc_html__('Statistics', 'wapower-saas'); ?></h3>
                    <p><?php echo esc_html__('View detailed analytics and reports', 'wapower-saas'); ?></p>
                </div>
            </a>

            <div class="action-card webhook-info">
                <div class="action-icon">
                    <span class="dashicons dashicons-admin-tools"></span>
                </div>
                <div class="action-content">
                    <h3><?php echo esc_html__('Webhook URL', 'wapower-saas'); ?></h3>
                    <p><?php echo esc_html__('Your WhatsApp webhook endpoint', 'wapower-saas'); ?></p>
                    <div class="webhook-url">
                        <input type="text" readonly 
                               value="<?php echo esc_attr(home_url('/wp-json/wapower/v1/webhook/' . $tenant['webhook_token'])); ?>"
                               class="webhook-input">
                        <button type="button" class="copy-webhook-btn" 
                                data-clipboard-target=".webhook-input">
                            <?php echo esc_html__('Copy', 'wapower-saas'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="wapower-recent-activity">
        <h2><?php echo esc_html__('Recent Activity', 'wapower-saas'); ?></h2>
        
        <?php if (!empty($recent_conversations)): ?>
        <div class="activity-list">
            <?php foreach ($recent_conversations as $conversation): ?>
            <div class="activity-item">
                <div class="activity-meta">
                    <span class="activity-time">
                        <?php echo human_time_diff(strtotime($conversation['last_message_at']), current_time('timestamp')); ?>
                        <?php echo esc_html__('ago', 'wapower-saas'); ?>
                    </span>
                    <span class="activity-phone"><?php echo esc_html($conversation['phone_number']); ?></span>
                </div>
                <div class="activity-content">
                    <p><?php echo esc_html(wp_trim_words($conversation['last_message'], 15)); ?></p>
                </div>
                <div class="activity-status">
                    <span class="status-badge status-<?php echo esc_attr($conversation['status']); ?>">
                        <?php echo esc_html(ucfirst($conversation['status'])); ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-activity">
            <p><?php echo esc_html__('No recent activity. Start by configuring your auto-responder!', 'wapower-saas'); ?></p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Plan Status -->
    <div class="wapower-plan-status">
        <h2><?php echo esc_html__('Current Plan', 'wapower-saas'); ?></h2>
        <div class="plan-info-card">
            <div class="plan-header">
                <h3><?php echo esc_html($plan['name']); ?></h3>
                <span class="plan-price">
                    <?php if ($plan['price'] > 0): ?>
                        $<?php echo number_format($plan['price'], 2); ?>/<?php echo esc_html__('month', 'wapower-saas'); ?>
                    <?php else: ?>
                        <?php echo esc_html__('Free', 'wapower-saas'); ?>
                    <?php endif; ?>
                </span>
            </div>
            
            <div class="plan-features">
                <ul>
                    <?php if ($plan['message_limit'] > 0): ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php printf(esc_html__('%s messages per month', 'wapower-saas'), number_format($plan['message_limit'])); ?>
                    </li>
                    <?php else: ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php echo esc_html__('Unlimited messages', 'wapower-saas'); ?>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ($plan['conversation_limit'] > 0): ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php printf(esc_html__('%s active conversations', 'wapower-saas'), number_format($plan['conversation_limit'])); ?>
                    </li>
                    <?php else: ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php echo esc_html__('Unlimited conversations', 'wapower-saas'); ?>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ($plan['qr_forms_limit'] > 0): ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php printf(esc_html__('%s QR forms', 'wapower-saas'), number_format($plan['qr_forms_limit'])); ?>
                    </li>
                    <?php else: ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php echo esc_html__('Unlimited QR forms', 'wapower-saas'); ?>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ($plan['api_calls_limit'] > 0): ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php printf(esc_html__('%s API calls per day', 'wapower-saas'), number_format($plan['api_calls_limit'])); ?>
                    </li>
                    <?php else: ?>
                    <li>
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php echo esc_html__('Unlimited API calls', 'wapower-saas'); ?>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <?php if ($plan['name'] !== 'Enterprise'): ?>
            <div class="plan-upgrade">
                <p><?php echo esc_html__('Need more features?', 'wapower-saas'); ?></p>
                <a href="#upgrade-modal" class="button button-primary open-upgrade-modal">
                    <?php echo esc_html__('Upgrade Plan', 'wapower-saas'); ?>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Upgrade Modal -->
<div id="upgrade-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2><?php echo esc_html__('Upgrade Your Plan', 'wapower-saas'); ?></h2>
            <button type="button" class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <p><?php echo esc_html__('Contact your administrator to upgrade your plan and unlock more features.', 'wapower-saas'); ?></p>
            <div class="upgrade-contact">
                <p><strong><?php echo esc_html__('Administrator Contact:', 'wapower-saas'); ?></strong></p>
                <p><?php echo get_option('admin_email'); ?></p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button close-modal">
                <?php echo esc_html__('Close', 'wapower-saas'); ?>
            </button>
        </div>
    </div>
</div>

<style>
.wapower-tenant-dashboard {
    max-width: 1200px;
}

.wapower-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #ddd;
}

.tenant-info {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
}

.tenant-name {
    font-weight: bold;
    color: #23282d;
}

.tenant-plan {
    color: #0073aa;
    font-size: 0.9em;
}

.wapower-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    display: flex;
    align-items: flex-start;
    gap: 15px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stat-icon {
    background: #0073aa;
    color: #fff;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-content {
    flex: 1;
}

.stat-content h3 {
    margin: 0 0 10px 0;
    font-size: 14px;
    color: #666;
    font-weight: normal;
}

.stat-number {
    font-size: 24px;
    font-weight: bold;
    color: #23282d;
    margin-bottom: 10px;
}

.stat-limit {
    font-size: 16px;
    color: #666;
    font-weight: normal;
}

.stat-progress {
    display: flex;
    align-items: center;
    gap: 10px;
}

.progress-bar {
    flex: 1;
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #0073aa;
    transition: width 0.3s ease;
}

.progress-text {
    font-size: 12px;
    color: #666;
    min-width: 35px;
    text-align: right;
}

.wapower-quick-actions {
    margin-bottom: 30px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.action-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    display: flex;
    align-items: flex-start;
    gap: 15px;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.action-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    border-color: #0073aa;
}

.action-card.webhook-info {
    cursor: default;
}

.action-card.webhook-info:hover {
    transform: none;
}

.action-icon {
    background: #f7f7f7;
    color: #0073aa;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.action-content h3 {
    margin: 0 0 8px 0;
    color: #23282d;
}

.action-content p {
    margin: 0;
    color: #666;
    font-size: 14px;
}

.webhook-url {
    display: flex;
    gap: 10px;
    margin-top: 10px;
}

.webhook-input {
    flex: 1;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 12px;
    background: #f9f9f9;
}

.copy-webhook-btn {
    background: #0073aa;
    color: #fff;
    border: none;
    padding: 8px 15px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
}

.copy-webhook-btn:hover {
    background: #005a87;
}

.wapower-recent-activity {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 30px;
}

.activity-list {
    margin-top: 20px;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-meta {
    min-width: 150px;
    font-size: 12px;
    color: #666;
}

.activity-phone {
    display: block;
    font-weight: bold;
    color: #23282d;
    margin-top: 2px;
}

.activity-content {
    flex: 1;
}

.activity-content p {
    margin: 0;
    color: #23282d;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
}

.status-active {
    background: #d4edda;
    color: #155724;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-completed {
    background: #cce5ff;
    color: #0056b3;
}

.no-activity {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.wapower-plan-status {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
}

.plan-info-card {
    margin-top: 20px;
}

.plan-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.plan-header h3 {
    margin: 0;
    color: #23282d;
}

.plan-price {
    font-size: 18px;
    font-weight: bold;
    color: #0073aa;
}

.plan-features ul {
    list-style: none;
    padding: 0;
    margin: 0 0 20px 0;
}

.plan-features li {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
}

.plan-features .dashicons {
    color: #46b450;
    font-size: 16px;
}

.plan-upgrade {
    text-align: center;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.plan-upgrade p {
    margin-bottom: 15px;
    color: #666;
}

/* Modal Styles */
.wapower-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: #fff;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.modal-header h2 {
    margin: 0;
}

.close-modal {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
}

.modal-body {
    padding: 20px;
}

.upgrade-contact {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 4px;
    margin-top: 15px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #eee;
    text-align: right;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Copy webhook URL functionality
    $('.copy-webhook-btn').on('click', function() {
        var input = $(this).siblings('.webhook-input')[0];
        input.select();
        input.setSelectionRange(0, 99999);
        
        try {
            document.execCommand('copy');
            $(this).text('<?php echo esc_js(__("Copied!", "wapower-saas")); ?>');
            
            setTimeout(() => {
                $(this).text('<?php echo esc_js(__("Copy", "wapower-saas")); ?>');
            }, 2000);
        } catch (err) {
            console.error('Failed to copy: ', err);
        }
    });
    
    // Modal functionality
    $('.open-upgrade-modal').on('click', function(e) {
        e.preventDefault();
        $('#upgrade-modal').fadeIn(300);
    });
    
    $('.close-modal').on('click', function() {
        $('#upgrade-modal').fadeOut(300);
    });
    
    // Close modal on outside click
    $('#upgrade-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).fadeOut(300);
        }
    });
    
    // Auto refresh stats every 30 seconds
    setInterval(function() {
        location.reload();
    }, 30000);
});
</script>