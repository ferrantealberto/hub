<?php
/**
 * Tenant Statistics Template
 * 
 * Detailed analytics and reporting interface for tenants
 * Comprehensive statistics with charts and export functionality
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

// Get instances
$responder = WAPower_Responder::get_instance();
$qr_builder = WAPower_QR_Builder::get_instance();

// Get date range from query params
$date_range = isset($_GET['range']) ? sanitize_text_field($_GET['range']) : '7days';
$custom_start = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : '';
$custom_end = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : '';

// Calculate date range
switch ($date_range) {
    case '1day':
        $start_date = date('Y-m-d', strtotime('-1 day'));
        $end_date = date('Y-m-d');
        break;
    case '7days':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
        break;
    case '30days':
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
        break;
    case '90days':
        $start_date = date('Y-m-d', strtotime('-90 days'));
        $end_date = date('Y-m-d');
        break;
    case 'custom':
        $start_date = $custom_start ?: date('Y-m-d', strtotime('-30 days'));
        $end_date = $custom_end ?: date('Y-m-d');
        break;
    default:
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
}

// Get comprehensive statistics
$stats = $tenant_manager->get_detailed_stats($tenant['id'], $start_date, $end_date);

// Get plan information
$plan_manager = WAPower_Plan_Manager::get_instance();
$plan = $plan_manager->get_plan($tenant['plan_id']);

// Get top performing triggers and forms
$top_triggers = $responder->get_top_triggers($tenant['id'], $start_date, $end_date, 5);
$top_forms = $qr_builder->get_top_forms($tenant['id'], $start_date, $end_date, 5);

// Get daily statistics for charts
$daily_stats = $tenant_manager->get_daily_stats($tenant['id'], $start_date, $end_date);

// Prepare chart data
$chart_labels = array();
$messages_data = array();
$conversations_data = array();
$qr_submissions_data = array();

foreach ($daily_stats as $day_stat) {
    $chart_labels[] = date('M j', strtotime($day_stat['date']));
    $messages_data[] = (int) $day_stat['messages_sent'];
    $conversations_data[] = (int) $day_stat['conversations_count'];
    $qr_submissions_data[] = (int) $day_stat['qr_submissions'];
}
?>

<div class="wrap wapower-stats">
    <div class="wapower-header">
        <h1><?php echo esc_html__('Statistics & Analytics', 'wapower-saas'); ?></h1>
        <div class="header-actions">
            <button type="button" class="button" id="export-stats-btn">
                <span class="dashicons dashicons-download"></span>
                <?php echo esc_html__('Export Report', 'wapower-saas'); ?>
            </button>
        </div>
    </div>

    <!-- Date Range Filter -->
    <div class="date-range-filter">
        <div class="filter-card">
            <form method="get" id="date-range-form">
                <input type="hidden" name="page" value="wapower-tenant-stats">
                
                <div class="filter-row">
                    <label for="range"><?php echo esc_html__('Date Range:', 'wapower-saas'); ?></label>
                    <select name="range" id="range">
                        <option value="1day" <?php selected($date_range, '1day'); ?>><?php echo esc_html__('Last 24 Hours', 'wapower-saas'); ?></option>
                        <option value="7days" <?php selected($date_range, '7days'); ?>><?php echo esc_html__('Last 7 Days', 'wapower-saas'); ?></option>
                        <option value="30days" <?php selected($date_range, '30days'); ?>><?php echo esc_html__('Last 30 Days', 'wapower-saas'); ?></option>
                        <option value="90days" <?php selected($date_range, '90days'); ?>><?php echo esc_html__('Last 90 Days', 'wapower-saas'); ?></option>
                        <option value="custom" <?php selected($date_range, 'custom'); ?>><?php echo esc_html__('Custom Range', 'wapower-saas'); ?></option>
                    </select>
                </div>
                
                <div class="custom-range" style="<?php echo $date_range === 'custom' ? '' : 'display: none;'; ?>">
                    <input type="date" name="start_date" value="<?php echo esc_attr($start_date); ?>" max="<?php echo date('Y-m-d'); ?>">
                    <span><?php echo esc_html__('to', 'wapower-saas'); ?></span>
                    <input type="date" name="end_date" value="<?php echo esc_attr($end_date); ?>" max="<?php echo date('Y-m-d'); ?>">
                </div>
                
                <button type="submit" class="button button-primary">
                    <?php echo esc_html__('Update', 'wapower-saas'); ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Overview Cards -->
    <div class="stats-overview">
        <div class="overview-grid">
            <div class="stat-card messages">
                <div class="stat-icon">
                    <span class="dashicons dashicons-email-alt"></span>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('Messages Sent', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format($stats['total_messages']); ?>
                    </div>
                    <div class="stat-change">
                        <?php if ($stats['messages_change'] > 0): ?>
                            <span class="change-positive">
                                <span class="dashicons dashicons-arrow-up-alt"></span>
                                +<?php echo number_format($stats['messages_change']); ?>
                            </span>
                        <?php elseif ($stats['messages_change'] < 0): ?>
                            <span class="change-negative">
                                <span class="dashicons dashicons-arrow-down-alt"></span>
                                <?php echo number_format($stats['messages_change']); ?>
                            </span>
                        <?php else: ?>
                            <span class="change-neutral">
                                <span class="dashicons dashicons-minus"></span>
                                <?php echo esc_html__('No change', 'wapower-saas'); ?>
                            </span>
                        <?php endif; ?>
                        <small><?php echo esc_html__('vs previous period', 'wapower-saas'); ?></small>
                    </div>
                </div>
                <div class="usage-indicator">
                    <?php if ($plan['message_limit'] > 0): ?>
                        <?php $usage_percent = min(100, ($stats['total_messages'] / $plan['message_limit']) * 100); ?>
                        <div class="usage-bar">
                            <div class="usage-fill" style="width: <?php echo $usage_percent; ?>%"></div>
                        </div>
                        <small><?php echo round($usage_percent, 1); ?>% <?php echo esc_html__('of limit', 'wapower-saas'); ?></small>
                    <?php else: ?>
                        <small><?php echo esc_html__('Unlimited', 'wapower-saas'); ?></small>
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
                        <?php echo number_format($stats['total_conversations']); ?>
                    </div>
                    <div class="stat-change">
                        <?php if ($stats['conversations_change'] > 0): ?>
                            <span class="change-positive">
                                <span class="dashicons dashicons-arrow-up-alt"></span>
                                +<?php echo number_format($stats['conversations_change']); ?>
                            </span>
                        <?php elseif ($stats['conversations_change'] < 0): ?>
                            <span class="change-negative">
                                <span class="dashicons dashicons-arrow-down-alt"></span>
                                <?php echo number_format($stats['conversations_change']); ?>
                            </span>
                        <?php else: ?>
                            <span class="change-neutral">
                                <span class="dashicons dashicons-minus"></span>
                                <?php echo esc_html__('No change', 'wapower-saas'); ?>
                            </span>
                        <?php endif; ?>
                        <small><?php echo esc_html__('vs previous period', 'wapower-saas'); ?></small>
                    </div>
                </div>
            </div>

            <div class="stat-card qr-submissions">
                <div class="stat-icon">
                    <span class="dashicons dashicons-clipboard"></span>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('QR Form Submissions', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format($stats['total_qr_submissions']); ?>
                    </div>
                    <div class="stat-change">
                        <?php if ($stats['qr_submissions_change'] > 0): ?>
                            <span class="change-positive">
                                <span class="dashicons dashicons-arrow-up-alt"></span>
                                +<?php echo number_format($stats['qr_submissions_change']); ?>
                            </span>
                        <?php elseif ($stats['qr_submissions_change'] < 0): ?>
                            <span class="change-negative">
                                <span class="dashicons dashicons-arrow-down-alt"></span>
                                <?php echo number_format($stats['qr_submissions_change']); ?>
                            </span>
                        <?php else: ?>
                            <span class="change-neutral">
                                <span class="dashicons dashicons-minus"></span>
                                <?php echo esc_html__('No change', 'wapower-saas'); ?>
                            </span>
                        <?php endif; ?>
                        <small><?php echo esc_html__('vs previous period', 'wapower-saas'); ?></small>
                    </div>
                </div>
            </div>

            <div class="stat-card api-calls">
                <div class="stat-icon">
                    <span class="dashicons dashicons-admin-links"></span>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('API Calls', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format($stats['total_api_calls']); ?>
                    </div>
                    <div class="stat-change">
                        <?php if ($stats['api_calls_change'] > 0): ?>
                            <span class="change-positive">
                                <span class="dashicons dashicons-arrow-up-alt"></span>
                                +<?php echo number_format($stats['api_calls_change']); ?>
                            </span>
                        <?php elseif ($stats['api_calls_change'] < 0): ?>
                            <span class="change-negative">
                                <span class="dashicons dashicons-arrow-down-alt"></span>
                                <?php echo number_format($stats['api_calls_change']); ?>
                            </span>
                        <?php else: ?>
                            <span class="change-neutral">
                                <span class="dashicons dashicons-minus"></span>
                                <?php echo esc_html__('No change', 'wapower-saas'); ?>
                            </span>
                        <?php endif; ?>
                        <small><?php echo esc_html__('vs previous period', 'wapower-saas'); ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-section">
        <div class="chart-container">
            <div class="chart-header">
                <h2><?php echo esc_html__('Activity Over Time', 'wapower-saas'); ?></h2>
                <div class="chart-legend">
                    <div class="legend-item">
                        <span class="legend-color messages"></span>
                        <?php echo esc_html__('Messages', 'wapower-saas'); ?>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color conversations"></span>
                        <?php echo esc_html__('Conversations', 'wapower-saas'); ?>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color qr-submissions"></span>
                        <?php echo esc_html__('QR Submissions', 'wapower-saas'); ?>
                    </div>
                </div>
            </div>
            <div class="chart-canvas">
                <canvas id="activity-chart" width="800" height="400"></canvas>
            </div>
        </div>
    </div>

    <!-- Performance Tables -->
    <div class="performance-section">
        <div class="performance-grid">
            <!-- Top Performing Triggers -->
            <div class="performance-card">
                <h3><?php echo esc_html__('Top Performing Triggers', 'wapower-saas'); ?></h3>
                
                <?php if (!empty($top_triggers)): ?>
                <div class="performance-table">
                    <table>
                        <thead>
                            <tr>
                                <th><?php echo esc_html__('Trigger Name', 'wapower-saas'); ?></th>
                                <th><?php echo esc_html__('Activations', 'wapower-saas'); ?></th>
                                <th><?php echo esc_html__('Success Rate', 'wapower-saas'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_triggers as $trigger): ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($trigger['name'] ?: __('Unnamed Trigger', 'wapower-saas')); ?></strong>
                                    <br><small><?php echo esc_html($trigger['keywords'] ?: __('Any keyword', 'wapower-saas')); ?></small>
                                </td>
                                <td><?php echo number_format($trigger['activations']); ?></td>
                                <td>
                                    <span class="success-rate rate-<?php echo $trigger['success_rate'] >= 80 ? 'high' : ($trigger['success_rate'] >= 60 ? 'medium' : 'low'); ?>">
                                        <?php echo round($trigger['success_rate'], 1); ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <p><?php echo esc_html__('No trigger data available for this period.', 'wapower-saas'); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Top Performing QR Forms -->
            <div class="performance-card">
                <h3><?php echo esc_html__('Top Performing QR Forms', 'wapower-saas'); ?></h3>
                
                <?php if (!empty($top_forms)): ?>
                <div class="performance-table">
                    <table>
                        <thead>
                            <tr>
                                <th><?php echo esc_html__('Form Name', 'wapower-saas'); ?></th>
                                <th><?php echo esc_html__('Submissions', 'wapower-saas'); ?></th>
                                <th><?php echo esc_html__('Conversion', 'wapower-saas'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_forms as $form): ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($form['name'] ?: __('Unnamed Form', 'wapower-saas')); ?></strong>
                                    <br><small><?php echo esc_html($form['short_url']); ?></small>
                                </td>
                                <td><?php echo number_format($form['submissions']); ?></td>
                                <td>
                                    <span class="conversion-rate rate-<?php echo $form['conversion_rate'] >= 15 ? 'high' : ($form['conversion_rate'] >= 5 ? 'medium' : 'low'); ?>">
                                        <?php echo round($form['conversion_rate'], 1); ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <p><?php echo esc_html__('No QR form data available for this period.', 'wapower-saas'); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Additional Metrics -->
    <div class="metrics-section">
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-header">
                    <h4><?php echo esc_html__('Response Time', 'wapower-saas'); ?></h4>
                </div>
                <div class="metric-value">
                    <span class="big-number"><?php echo round($stats['avg_response_time'], 1); ?>s</span>
                    <small><?php echo esc_html__('Average response time', 'wapower-saas'); ?></small>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <h4><?php echo esc_html__('Active Users', 'wapower-saas'); ?></h4>
                </div>
                <div class="metric-value">
                    <span class="big-number"><?php echo number_format($stats['unique_users']); ?></span>
                    <small><?php echo esc_html__('Unique users this period', 'wapower-saas'); ?></small>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <h4><?php echo esc_html__('Peak Hour', 'wapower-saas'); ?></h4>
                </div>
                <div class="metric-value">
                    <span class="big-number"><?php echo $stats['peak_hour']; ?>:00</span>
                    <small><?php echo esc_html__('Most active hour', 'wapower-saas'); ?></small>
                </div>
            </div>

            <div class="metric-card">
                <div class="metric-header">
                    <h4><?php echo esc_html__('Success Rate', 'wapower-saas'); ?></h4>
                </div>
                <div class="metric-value">
                    <span class="big-number success-rate rate-<?php echo $stats['overall_success_rate'] >= 80 ? 'high' : ($stats['overall_success_rate'] >= 60 ? 'medium' : 'low'); ?>">
                        <?php echo round($stats['overall_success_rate'], 1); ?>%
                    </span>
                    <small><?php echo esc_html__('Overall success rate', 'wapower-saas'); ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div id="export-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2><?php echo esc_html__('Export Statistics Report', 'wapower-saas'); ?></h2>
            <button type="button" class="close-modal">&times;</button>
        </div>
        
        <div class="modal-body">
            <form id="export-form">
                <div class="form-row">
                    <label for="export_format"><?php echo esc_html__('Export Format:', 'wapower-saas'); ?></label>
                    <select id="export_format" name="format">
                        <option value="csv"><?php echo esc_html__('CSV (Comma Separated)', 'wapower-saas'); ?></option>
                        <option value="pdf"><?php echo esc_html__('PDF Report', 'wapower-saas'); ?></option>
                        <option value="json"><?php echo esc_html__('JSON Data', 'wapower-saas'); ?></option>
                    </select>
                </div>
                
                <div class="form-row">
                    <label><?php echo esc_html__('Include Sections:', 'wapower-saas'); ?></label>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="overview" checked>
                            <?php echo esc_html__('Overview Statistics', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="triggers" checked>
                            <?php echo esc_html__('Trigger Performance', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="forms" checked>
                            <?php echo esc_html__('QR Form Analytics', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="daily" checked>
                            <?php echo esc_html__('Daily Breakdown', 'wapower-saas'); ?>
                        </label>
                    </div>
                </div>
                
                <input type="hidden" name="start_date" value="<?php echo esc_attr($start_date); ?>">
                <input type="hidden" name="end_date" value="<?php echo esc_attr($end_date); ?>">
                <input type="hidden" name="tenant_id" value="<?php echo esc_attr($tenant['id']); ?>">
            </form>
        </div>
        
        <div class="modal-footer">
            <button type="button" class="button close-modal">
                <?php echo esc_html__('Cancel', 'wapower-saas'); ?>
            </button>
            <button type="button" class="button button-primary" id="export-download">
                <span class="dashicons dashicons-download"></span>
                <?php echo esc_html__('Download Report', 'wapower-saas'); ?>
            </button>
        </div>
    </div>
</div>

<style>
.wapower-stats {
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

.header-actions .button {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.date-range-filter {
    margin-bottom: 30px;
}

.filter-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.filter-row {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.filter-row label {
    font-weight: bold;
    color: #23282d;
    min-width: 100px;
}

.filter-row select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.custom-range {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-left: 115px;
}

.custom-range input[type="date"] {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.stats-overview {
    margin-bottom: 30px;
}

.overview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.stat-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stat-card .stat-icon {
    background: #0073aa;
    color: #fff;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.stat-card h3 {
    margin: 0 0 10px 0;
    font-size: 14px;
    color: #666;
    font-weight: normal;
    text-transform: uppercase;
}

.stat-number {
    font-size: 28px;
    font-weight: bold;
    color: #23282d;
    margin-bottom: 10px;
}

.stat-change {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 13px;
}

.change-positive {
    color: #46b450;
}

.change-negative {
    color: #d63638;
}

.change-neutral {
    color: #666;
}

.stat-change .dashicons {
    font-size: 14px;
}

.stat-change small {
    color: #666;
    margin-left: 5px;
}

.usage-indicator {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #eee;
}

.usage-bar {
    height: 6px;
    background: #e0e0e0;
    border-radius: 3px;
    overflow: hidden;
    margin-bottom: 5px;
}

.usage-fill {
    height: 100%;
    background: #0073aa;
    transition: width 0.3s ease;
}

.charts-section {
    margin-bottom: 30px;
}

.chart-container {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.chart-header h2 {
    margin: 0;
    color: #23282d;
}

.chart-legend {
    display: flex;
    gap: 20px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
}

.legend-color {
    width: 16px;
    height: 16px;
    border-radius: 2px;
}

.legend-color.messages {
    background: #0073aa;
}

.legend-color.conversations {
    background: #46b450;
}

.legend-color.qr-submissions {
    background: #f56e28;
}

.chart-canvas {
    position: relative;
    height: 400px;
}

.performance-section {
    margin-bottom: 30px;
}

.performance-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
    gap: 20px;
}

.performance-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.performance-card h3 {
    margin: 0 0 20px 0;
    color: #23282d;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.performance-table table {
    width: 100%;
    border-collapse: collapse;
}

.performance-table th,
.performance-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.performance-table th {
    background: #f8f9fa;
    font-weight: bold;
    color: #23282d;
    font-size: 13px;
    text-transform: uppercase;
}

.performance-table td {
    font-size: 14px;
}

.performance-table strong {
    color: #23282d;
}

.performance-table small {
    color: #666;
    font-size: 12px;
}

.success-rate,
.conversion-rate {
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: bold;
    font-size: 12px;
}

.rate-high {
    background: #d4edda;
    color: #155724;
}

.rate-medium {
    background: #fff3cd;
    color: #856404;
}

.rate-low {
    background: #f8d7da;
    color: #721c24;
}

.no-data {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.metrics-section {
    margin-bottom: 30px;
}

.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.metric-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.metric-header h4 {
    margin: 0 0 15px 0;
    color: #666;
    font-size: 13px;
    font-weight: normal;
    text-transform: uppercase;
}

.metric-value .big-number {
    display: block;
    font-size: 24px;
    font-weight: bold;
    color: #23282d;
    margin-bottom: 5px;
}

.metric-value small {
    color: #666;
    font-size: 12px;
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

.form-row {
    margin-bottom: 20px;
}

.form-row label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
    color: #23282d;
}

.form-row select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 10px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: normal;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Responsive */
@media (max-width: 768px) {
    .wapower-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .filter-row {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .custom-range {
        margin-left: 0;
        flex-wrap: wrap;
    }
    
    .overview-grid {
        grid-template-columns: 1fr;
    }
    
    .chart-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .chart-legend {
        flex-wrap: wrap;
    }
    
    .performance-grid {
        grid-template-columns: 1fr;
    }
    
    .metrics-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
jQuery(document).ready(function($) {
    // Initialize chart
    var ctx = document.getElementById('activity-chart').getContext('2d');
    var chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: '<?php echo esc_js(__("Messages", "wapower-saas")); ?>',
                data: <?php echo json_encode($messages_data); ?>,
                borderColor: '#0073aa',
                backgroundColor: 'rgba(0, 115, 170, 0.1)',
                fill: true,
                tension: 0.3
            }, {
                label: '<?php echo esc_js(__("Conversations", "wapower-saas")); ?>',
                data: <?php echo json_encode($conversations_data); ?>,
                borderColor: '#46b450',
                backgroundColor: 'rgba(70, 180, 80, 0.1)',
                fill: true,
                tension: 0.3
            }, {
                label: '<?php echo esc_js(__("QR Submissions", "wapower-saas")); ?>',
                data: <?php echo json_encode($qr_submissions_data); ?>,
                borderColor: '#f56e28',
                backgroundColor: 'rgba(245, 110, 40, 0.1)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e0e0e0'
                    }
                },
                x: {
                    grid: {
                        color: '#e0e0e0'
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
    
    // Date range selector
    $('#range').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('.custom-range').toggle(isCustom);
        
        if (!isCustom) {
            $('#date-range-form').submit();
        }
    });
    
    // Export functionality
    $('#export-stats-btn').on('click', function() {
        $('#export-modal').fadeIn(300);
    });
    
    $('.close-modal').on('click', function() {
        $('.wapower-modal').fadeOut(300);
    });
    
    $('.wapower-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).fadeOut(300);
        }
    });
    
    $('#export-download').on('click', function() {
        var formData = $('#export-form').serialize();
        var url = ajaxurl + '?' + formData + '&action=wapower_export_stats';
        
        // Create temporary link for download
        var link = document.createElement('a');
        link.href = url;
        link.download = 'wapower-stats-export';
        link.click();
        
        $('#export-modal').fadeOut(300);
    });
    
    // Auto-refresh every 5 minutes
    setInterval(function() {
        // Only refresh if on default date range
        var currentRange = $('#range').val();
        if (currentRange === '7days' || currentRange === '1day') {
            location.reload();
        }
    }, 300000); // 5 minutes
});
</script>