<?php
/**
 * Admin Statistics Template
 * 
 * Comprehensive analytics and reporting interface for administrators
 * System-wide statistics with detailed breakdowns by tenant and plan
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

// Get instances
$tenant_manager = WAPower_Tenant_Manager::get_instance();
$plan_manager = WAPower_Plan_Manager::get_instance();

// Get date range from query params
$date_range = isset($_GET['range']) ? sanitize_text_field($_GET['range']) : '30days';
$custom_start = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : '';
$custom_end = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : '';

// Calculate date range
switch ($date_range) {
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
    case '1year':
        $start_date = date('Y-m-d', strtotime('-1 year'));
        $end_date = date('Y-m-d');
        break;
    case 'custom':
        $start_date = $custom_start ?: date('Y-m-d', strtotime('-30 days'));
        $end_date = $custom_end ?: date('Y-m-d');
        break;
    default:
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
}

// Get comprehensive system statistics with safe defaults
$system_stats = $tenant_manager->get_system_stats($start_date, $end_date);
if (!is_array($system_stats)) {
    $system_stats = array(
        'total_tenants' => 0,
        'active_tenants' => 0, 
        'total_messages' => 0,
        'total_conversations' => 0,
        'tenants_change' => 0,
        'messages_change' => 0,
        'conversations_change' => 0,
        'avg_messages_per_tenant' => 0
    );
}

// Get tenant performance data with safe defaults
$tenant_performance = $tenant_manager->get_tenant_performance($start_date, $end_date, 10);
if (!is_array($tenant_performance)) {
    $tenant_performance = array();
}

// Get plan usage statistics with safe defaults
$plan_stats = $plan_manager->get_plan_usage_stats($start_date, $end_date);
if (!is_array($plan_stats)) {
    $plan_stats = array();
}

// Get daily system statistics for charts with safe defaults
$daily_system_stats = $tenant_manager->get_daily_system_stats($start_date, $end_date);
if (!is_array($daily_system_stats)) {
    $daily_system_stats = array();
}

// Prepare chart data
$chart_labels = array();
$total_messages_data = array();
$total_conversations_data = array();
$active_tenants_data = array();
$api_calls_data = array();

if (!empty($daily_system_stats)) {
    foreach ($daily_system_stats as $day_stat) {
        if (is_array($day_stat)) {
            $chart_labels[] = date('M j', strtotime($day_stat['date'] ?? date('Y-m-d')));
            $total_messages_data[] = (int) ($day_stat['total_messages'] ?? 0);
            $total_conversations_data[] = (int) ($day_stat['total_conversations'] ?? 0);
            $active_tenants_data[] = (int) ($day_stat['active_tenants'] ?? 0);
            $api_calls_data[] = (int) ($day_stat['api_calls'] ?? 0);
        }
    }
}

// Get revenue data if available with safe defaults
$revenue_data = $plan_manager->get_revenue_stats($start_date, $end_date);
if (!is_array($revenue_data)) {
    $revenue_data = array();
}

// Get top performing features with safe defaults
$feature_usage = $tenant_manager->get_feature_usage_stats($start_date, $end_date);
if (!is_array($feature_usage)) {
    $feature_usage = array();
}
?>

<div class="wrap wapower-admin-stats">
    <div class="wapower-header">
        <h1><?php echo esc_html__('System Statistics & Analytics', 'wapower-saas'); ?></h1>
        <div class="header-actions">
            <button type="button" class="button" id="export-system-stats">
                <span class="dashicons dashicons-download"></span>
                <?php echo esc_html__('Export Report', 'wapower-saas'); ?>
            </button>
            <button type="button" class="button" id="refresh-stats">
                <span class="dashicons dashicons-update"></span>
                <?php echo esc_html__('Refresh', 'wapower-saas'); ?>
            </button>
        </div>
    </div>

    <!-- Date Range Filter -->
    <div class="date-range-filter">
        <div class="filter-card">
            <form method="get" id="admin-date-range-form">
                <input type="hidden" name="page" value="wapower-admin-stats">
                
                <div class="filter-row">
                    <label for="range"><?php echo esc_html__('Date Range:', 'wapower-saas'); ?></label>
                    <select name="range" id="range">
                        <option value="7days" <?php selected($date_range, '7days'); ?>><?php echo esc_html__('Last 7 Days', 'wapower-saas'); ?></option>
                        <option value="30days" <?php selected($date_range, '30days'); ?>><?php echo esc_html__('Last 30 Days', 'wapower-saas'); ?></option>
                        <option value="90days" <?php selected($date_range, '90days'); ?>><?php echo esc_html__('Last 90 Days', 'wapower-saas'); ?></option>
                        <option value="1year" <?php selected($date_range, '1year'); ?>><?php echo esc_html__('Last Year', 'wapower-saas'); ?></option>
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

    <!-- System Overview Cards -->
    <div class="stats-overview">
        <div class="stats-grid">
            <div class="stat-card total-tenants">
                <div class="stat-header">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-groups"></span>
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('Total Tenants', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format(isset($system_stats['total_tenants']) ? $system_stats['total_tenants'] : 0); ?>
                    </div>
                    <div class="stat-change <?php 
                        $tenants_change = isset($system_stats['tenants_change']) ? $system_stats['tenants_change'] : 0;
                        echo $tenants_change > 0 ? 'positive' : ($tenants_change < 0 ? 'negative' : 'neutral'); 
                    ?>">
                        <?php if ($tenants_change > 0): ?>
                            <span class="dashicons dashicons-arrow-up-alt"></span>
                            +<?php echo number_format($tenants_change); ?>
                        <?php elseif ($tenants_change < 0): ?>
                            <span class="dashicons dashicons-arrow-down-alt"></span>
                            <?php echo number_format($tenants_change); ?>
                        <?php else: ?>
                            <span class="dashicons dashicons-minus"></span>
                            <?php echo esc_html__('No change', 'wapower-saas'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="stat-description">
                        <?php printf(esc_html__('%d active this period', 'wapower-saas'), isset($system_stats['active_tenants']) ? $system_stats['active_tenants'] : 0); ?>
                    </div>
                </div>
            </div>

            <div class="stat-card total-messages">
                <div class="stat-header">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-email-alt"></span>
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('Messages Sent', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format(isset($system_stats['total_messages']) ? $system_stats['total_messages'] : 0); ?>
                    </div>
                    <div class="stat-change <?php 
                        $messages_change = isset($system_stats['messages_change']) ? $system_stats['messages_change'] : 0;
                        echo $messages_change > 0 ? 'positive' : ($messages_change < 0 ? 'negative' : 'neutral'); 
                    ?>">
                        <?php if ($messages_change > 0): ?>
                            <span class="dashicons dashicons-arrow-up-alt"></span>
                            +<?php echo number_format($messages_change); ?>
                        <?php elseif ($messages_change < 0): ?>
                            <span class="dashicons dashicons-arrow-down-alt"></span>
                            <?php echo number_format($messages_change); ?>
                        <?php else: ?>
                            <span class="dashicons dashicons-minus"></span>
                            <?php echo esc_html__('No change', 'wapower-saas'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="stat-description">
                        <?php printf(esc_html__('%.1f avg per tenant', 'wapower-saas'), isset($system_stats['avg_messages_per_tenant']) ? $system_stats['avg_messages_per_tenant'] : 0); ?>
                    </div>
                </div>
            </div>

            <div class="stat-card total-conversations">
                <div class="stat-header">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-format-chat"></span>
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('Conversations', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format(isset($system_stats['total_conversations']) ? $system_stats['total_conversations'] : 0); ?>
                    </div>
                    <div class="stat-change <?php 
                        $conversations_change = isset($system_stats['conversations_change']) ? $system_stats['conversations_change'] : 0;
                        echo $conversations_change > 0 ? 'positive' : ($conversations_change < 0 ? 'negative' : 'neutral'); 
                    ?>">
                        <?php if ($system_stats['conversations_change'] > 0): ?>
                            <span class="dashicons dashicons-arrow-up-alt"></span>
                            +<?php echo number_format($system_stats['conversations_change']); ?>
                        <?php elseif ($system_stats['conversations_change'] < 0): ?>
                            <span class="dashicons dashicons-arrow-down-alt"></span>
                            <?php echo number_format($system_stats['conversations_change']); ?>
                        <?php else: ?>
                            <span class="dashicons dashicons-minus"></span>
                            <?php echo esc_html__('No change', 'wapower-saas'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="stat-description">
                        <?php printf(esc_html__('%.1f%% success rate', 'wapower-saas'), $system_stats['conversation_success_rate']); ?>
                    </div>
                </div>
            </div>

            <div class="stat-card total-api-calls">
                <div class="stat-header">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-admin-links"></span>
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('API Calls', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format($system_stats['total_api_calls']); ?>
                    </div>
                    <div class="stat-change <?php echo $system_stats['api_calls_change'] > 0 ? 'positive' : ($system_stats['api_calls_change'] < 0 ? 'negative' : 'neutral'); ?>">
                        <?php if ($system_stats['api_calls_change'] > 0): ?>
                            <span class="dashicons dashicons-arrow-up-alt"></span>
                            +<?php echo number_format($system_stats['api_calls_change']); ?>
                        <?php elseif ($system_stats['api_calls_change'] < 0): ?>
                            <span class="dashicons dashicons-arrow-down-alt"></span>
                            <?php echo number_format($system_stats['api_calls_change']); ?>
                        <?php else: ?>
                            <span class="dashicons dashicons-minus"></span>
                            <?php echo esc_html__('No change', 'wapower-saas'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="stat-description">
                        <?php printf(esc_html__('%.2fs avg response time', 'wapower-saas'), $system_stats['avg_response_time']); ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($revenue_data)): ?>
            <div class="stat-card total-revenue">
                <div class="stat-header">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-money-alt"></span>
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('Revenue', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        $<?php echo number_format($revenue_data['total_revenue'], 2); ?>
                    </div>
                    <div class="stat-change <?php echo $revenue_data['revenue_change'] > 0 ? 'positive' : ($revenue_data['revenue_change'] < 0 ? 'negative' : 'neutral'); ?>">
                        <?php if ($revenue_data['revenue_change'] > 0): ?>
                            <span class="dashicons dashicons-arrow-up-alt"></span>
                            +$<?php echo number_format($revenue_data['revenue_change'], 2); ?>
                        <?php elseif ($revenue_data['revenue_change'] < 0): ?>
                            <span class="dashicons dashicons-arrow-down-alt"></span>
                            -$<?php echo number_format(abs($revenue_data['revenue_change']), 2); ?>
                        <?php else: ?>
                            <span class="dashicons dashicons-minus"></span>
                            <?php echo esc_html__('No change', 'wapower-saas'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="stat-description">
                        $<?php echo number_format($revenue_data['monthly_recurring_revenue'], 2); ?> MRR
                    </div>
                </div>
            </div>

            <div class="stat-card churn-rate">
                <div class="stat-header">
                    <div class="stat-icon">
                        <span class="dashicons dashicons-chart-line"></span>
                    </div>
                </div>
                <div class="stat-content">
                    <h3><?php echo esc_html__('Churn Rate', 'wapower-saas'); ?></h3>
                    <div class="stat-number">
                        <?php echo number_format($revenue_data['churn_rate'], 1); ?>%
                    </div>
                    <div class="stat-change <?php echo $revenue_data['churn_change'] < 0 ? 'positive' : ($revenue_data['churn_change'] > 0 ? 'negative' : 'neutral'); ?>">
                        <?php if ($revenue_data['churn_change'] < 0): ?>
                            <span class="dashicons dashicons-arrow-down-alt"></span>
                            <?php echo number_format($revenue_data['churn_change'], 1); ?>%
                        <?php elseif ($revenue_data['churn_change'] > 0): ?>
                            <span class="dashicons dashicons-arrow-up-alt"></span>
                            +<?php echo number_format($revenue_data['churn_change'], 1); ?>%
                        <?php else: ?>
                            <span class="dashicons dashicons-minus"></span>
                            <?php echo esc_html__('No change', 'wapower-saas'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="stat-description">
                        <?php printf(esc_html__('%d tenants churned', 'wapower-saas'), $revenue_data['churned_tenants']); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- System Activity Chart -->
    <div class="charts-section">
        <div class="chart-container">
            <div class="chart-header">
                <h2><?php echo esc_html__('System Activity Over Time', 'wapower-saas'); ?></h2>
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
                        <span class="legend-color tenants"></span>
                        <?php echo esc_html__('Active Tenants', 'wapower-saas'); ?>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color api-calls"></span>
                        <?php echo esc_html__('API Calls', 'wapower-saas'); ?>
                    </div>
                </div>
            </div>
            <div class="chart-canvas">
                <canvas id="system-activity-chart" width="800" height="400"></canvas>
            </div>
        </div>
    </div>

    <!-- Performance Tables -->
    <div class="performance-section">
        <div class="performance-grid">
            <!-- Top Performing Tenants -->
            <div class="performance-card">
                <h3><?php echo esc_html__('Top Performing Tenants', 'wapower-saas'); ?></h3>
                
                <?php if (!empty($tenant_performance)): ?>
                <div class="performance-table">
                    <table class="wapower-table">
                        <thead>
                            <tr>
                                <th><?php echo esc_html__('Tenant', 'wapower-saas'); ?></th>
                                <th><?php echo esc_html__('Plan', 'wapower-saas'); ?></th>
                                <th><?php echo esc_html__('Messages', 'wapower-saas'); ?></th>
                                <th><?php echo esc_html__('Success Rate', 'wapower-saas'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tenant_performance as $tenant): ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($tenant['name']); ?></strong>
                                    <br><small><?php echo esc_html($tenant['domain']); ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo esc_attr(strtolower($tenant['plan_name'])); ?>">
                                        <?php echo esc_html($tenant['plan_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo number_format($tenant['messages_sent']); ?></td>
                                <td>
                                    <span class="success-rate rate-<?php echo $tenant['success_rate'] >= 80 ? 'high' : ($tenant['success_rate'] >= 60 ? 'medium' : 'low'); ?>">
                                        <?php echo round($tenant['success_rate'], 1); ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="wapower-empty-state">
                    <p><?php echo esc_html__('No tenant performance data available for this period.', 'wapower-saas'); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Plan Usage Statistics -->
            <div class="performance-card">
                <h3><?php echo esc_html__('Plan Usage Distribution', 'wapower-saas'); ?></h3>
                
                <?php if (!empty($plan_stats)): ?>
                <div class="plan-stats-list">
                    <?php foreach ($plan_stats as $plan_stat): ?>
                    <div class="plan-stat-item">
                        <div class="plan-stat-header">
                            <span class="plan-name"><?php echo esc_html($plan_stat['name']); ?></span>
                            <span class="plan-count"><?php echo number_format($plan_stat['tenant_count']); ?> tenants</span>
                        </div>
                        <div class="plan-stat-bar">
                            <div class="stat-progress">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo min(100, ($plan_stat['tenant_count'] / max(1, $system_stats['total_tenants'])) * 100); ?>%"></div>
                                </div>
                                <span class="progress-text">
                                    <?php echo round(($plan_stat['tenant_count'] / max(1, $system_stats['total_tenants'])) * 100, 1); ?>%
                                </span>
                            </div>
                        </div>
                        <div class="plan-stat-details">
                            <small>
                                $<?php echo number_format($plan_stat['total_revenue'], 2); ?> revenue • 
                                <?php echo number_format($plan_stat['avg_usage']); ?>% avg usage
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="wapower-empty-state">
                    <p><?php echo esc_html__('No plan usage data available.', 'wapower-saas'); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Feature Usage Analysis -->
    <div class="feature-usage-section">
        <div class="wapower-card">
            <div class="wapower-card-header">
                <h3><?php echo esc_html__('Feature Usage Analysis', 'wapower-saas'); ?></h3>
            </div>
            <div class="wapower-card-body">
                <?php if (!empty($feature_usage)): ?>
                <div class="feature-usage-grid">
                    <div class="feature-usage-item">
                        <div class="feature-icon">
                            <span class="dashicons dashicons-admin-comments"></span>
                        </div>
                        <div class="feature-content">
                            <h4><?php echo esc_html__('Auto Responder', 'wapower-saas'); ?></h4>
                            <div class="feature-stats">
                                <span class="usage-percent"><?php echo round($feature_usage['responder_usage'], 1); ?>%</span>
                                <small><?php printf(esc_html__('%d tenants using', 'wapower-saas'), $feature_usage['responder_tenants']); ?></small>
                            </div>
                            <div class="feature-bar">
                                <div class="progress-fill" style="width: <?php echo $feature_usage['responder_usage']; ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="feature-usage-item">
                        <div class="feature-icon">
                            <span class="dashicons dashicons-admin-page"></span>
                        </div>
                        <div class="feature-content">
                            <h4><?php echo esc_html__('QR Builder', 'wapower-saas'); ?></h4>
                            <div class="feature-stats">
                                <span class="usage-percent"><?php echo round($feature_usage['qr_builder_usage'], 1); ?>%</span>
                                <small><?php printf(esc_html__('%d tenants using', 'wapower-saas'), $feature_usage['qr_builder_tenants']); ?></small>
                            </div>
                            <div class="feature-bar">
                                <div class="progress-fill" style="width: <?php echo $feature_usage['qr_builder_usage']; ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="feature-usage-item">
                        <div class="feature-icon">
                            <span class="dashicons dashicons-admin-links"></span>
                        </div>
                        <div class="feature-content">
                            <h4><?php echo esc_html__('API Integration', 'wapower-saas'); ?></h4>
                            <div class="feature-stats">
                                <span class="usage-percent"><?php echo round($feature_usage['api_usage'], 1); ?>%</span>
                                <small><?php printf(esc_html__('%d tenants using', 'wapower-saas'), $feature_usage['api_tenants']); ?></small>
                            </div>
                            <div class="feature-bar">
                                <div class="progress-fill" style="width: <?php echo $feature_usage['api_usage']; ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="feature-usage-item">
                        <div class="feature-icon">
                            <span class="dashicons dashicons-chart-bar"></span>
                        </div>
                        <div class="feature-content">
                            <h4><?php echo esc_html__('Analytics', 'wapower-saas'); ?></h4>
                            <div class="feature-stats">
                                <span class="usage-percent"><?php echo round($feature_usage['analytics_usage'], 1); ?>%</span>
                                <small><?php printf(esc_html__('%d tenants using', 'wapower-saas'), $feature_usage['analytics_tenants']); ?></small>
                            </div>
                            <div class="feature-bar">
                                <div class="progress-fill" style="width: <?php echo $feature_usage['analytics_usage']; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="wapower-empty-state">
                    <div class="wapower-empty-icon">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    <div class="wapower-empty-title"><?php echo esc_html__('No Feature Usage Data', 'wapower-saas'); ?></div>
                    <div class="wapower-empty-description">
                        <?php echo esc_html__('Feature usage statistics will appear here once tenants start using the system.', 'wapower-saas'); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- System Health Metrics -->
    <div class="health-metrics-section">
        <div class="wapower-grid wapower-grid-4">
            <div class="wapower-card">
                <div class="wapower-card-body">
                    <div class="metric-item">
                        <div class="metric-icon">
                            <span class="dashicons dashicons-performance"></span>
                        </div>
                        <div class="metric-content">
                            <h4><?php echo esc_html__('System Load', 'wapower-saas'); ?></h4>
                            <div class="metric-value">
                                <span class="big-number"><?php echo round($system_stats['system_load'], 1); ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wapower-card">
                <div class="wapower-card-body">
                    <div class="metric-item">
                        <div class="metric-icon">
                            <span class="dashicons dashicons-clock"></span>
                        </div>
                        <div class="metric-content">
                            <h4><?php echo esc_html__('Uptime', 'wapower-saas'); ?></h4>
                            <div class="metric-value">
                                <span class="big-number"><?php echo round($system_stats['uptime_percentage'], 2); ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wapower-card">
                <div class="wapower-card-body">
                    <div class="metric-item">
                        <div class="metric-icon">
                            <span class="dashicons dashicons-database"></span>
                        </div>
                        <div class="metric-content">
                            <h4><?php echo esc_html__('Storage Used', 'wapower-saas'); ?></h4>
                            <div class="metric-value">
                                <span class="big-number"><?php echo round($system_stats['storage_used_gb'], 1); ?>GB</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="wapower-card">
                <div class="wapower-card-body">
                    <div class="metric-item">
                        <div class="metric-icon">
                            <span class="dashicons dashicons-warning"></span>
                        </div>
                        <div class="metric-content">
                            <h4><?php echo esc_html__('Error Rate', 'wapower-saas'); ?></h4>
                            <div class="metric-value">
                                <span class="big-number"><?php echo round($system_stats['error_rate'], 2); ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div id="export-modal" class="wapower-modal" style="display: none;">
    <div class="wapower-modal-content">
        <div class="wapower-modal-header">
            <h2><?php echo esc_html__('Export System Statistics', 'wapower-saas'); ?></h2>
            <button type="button" class="wapower-modal-close">&times;</button>
        </div>
        
        <div class="wapower-modal-body">
            <form id="export-form">
                <div class="wapower-form-row">
                    <label for="export_format"><?php echo esc_html__('Export Format:', 'wapower-saas'); ?></label>
                    <select id="export_format" name="format" class="wapower-select">
                        <option value="csv"><?php echo esc_html__('CSV (Comma Separated)', 'wapower-saas'); ?></option>
                        <option value="xlsx"><?php echo esc_html__('Excel Spreadsheet', 'wapower-saas'); ?></option>
                        <option value="pdf"><?php echo esc_html__('PDF Report', 'wapower-saas'); ?></option>
                        <option value="json"><?php echo esc_html__('JSON Data', 'wapower-saas'); ?></option>
                    </select>
                </div>
                
                <div class="wapower-form-row">
                    <label><?php echo esc_html__('Include Sections:', 'wapower-saas'); ?></label>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="overview" checked>
                            <?php echo esc_html__('System Overview', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="tenants" checked>
                            <?php echo esc_html__('Tenant Performance', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="plans" checked>
                            <?php echo esc_html__('Plan Statistics', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="features" checked>
                            <?php echo esc_html__('Feature Usage', 'wapower-saas'); ?>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="sections[]" value="health" checked>
                            <?php echo esc_html__('System Health', 'wapower-saas'); ?>
                        </label>
                    </div>
                </div>
                
                <input type="hidden" name="start_date" value="<?php echo esc_attr($start_date); ?>">
                <input type="hidden" name="end_date" value="<?php echo esc_attr($end_date); ?>">
            </form>
        </div>
        
        <div class="wapower-modal-footer">
            <button type="button" class="button wapower-modal-close">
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
.wapower-admin-stats {
    max-width: 1400px;
}

.plan-stats-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.plan-stat-item {
    border: 1px solid var(--wapower-gray-200);
    border-radius: var(--wapower-border-radius);
    padding: 16px;
    background: var(--wapower-gray-50);
}

.plan-stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.plan-name {
    font-weight: 600;
    color: var(--wapower-gray-800);
}

.plan-count {
    font-size: 13px;
    color: var(--wapower-gray-600);
}

.plan-stat-bar {
    margin-bottom: 8px;
}

.plan-stat-details {
    font-size: 12px;
    color: var(--wapower-gray-500);
}

.feature-usage-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.feature-usage-item {
    display: flex;
    gap: 15px;
    padding: 20px;
    border: 1px solid var(--wapower-gray-200);
    border-radius: var(--wapower-border-radius);
    background: var(--wapower-gray-50);
}

.feature-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--wapower-primary);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.feature-content {
    flex: 1;
}

.feature-content h4 {
    margin: 0 0 10px 0;
    font-size: 14px;
    color: var(--wapower-gray-800);
}

.feature-stats {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.usage-percent {
    font-size: 18px;
    font-weight: 600;
    color: var(--wapower-primary);
}

.feature-stats small {
    font-size: 11px;
    color: var(--wapower-gray-500);
}

.feature-bar {
    height: 6px;
    background: var(--wapower-gray-200);
    border-radius: 3px;
    overflow: hidden;
}

.feature-bar .progress-fill {
    height: 100%;
    background: var(--wapower-primary);
    transition: width 0.3s ease;
}

.health-metrics-section {
    margin-bottom: 30px;
}

.metric-item {
    display: flex;
    gap: 15px;
    align-items: center;
}

.metric-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--wapower-gray-100);
    color: var(--wapower-gray-600);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.metric-content h4 {
    margin: 0 0 8px 0;
    font-size: 13px;
    color: var(--wapower-gray-600);
    text-transform: uppercase;
    font-weight: 600;
}

.metric-value .big-number {
    font-size: 24px;
    font-weight: 700;
    color: var(--wapower-gray-800);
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

/* Chart legend colors for admin */
.legend-color.tenants {
    background: var(--wapower-info);
}

.legend-color.api-calls {
    background: #9b59b6;
}

@media (max-width: 768px) {
    .feature-usage-grid {
        grid-template-columns: 1fr;
    }
    
    .wapower-grid-4 {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .plan-stat-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}

@media (max-width: 480px) {
    .wapower-grid-4 {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Initialize system activity chart
    var ctx = document.getElementById('system-activity-chart');
    if (ctx) {
        ctx = ctx.getContext('2d');
        var chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: '<?php echo esc_js(__("Messages", "wapower-saas")); ?>',
                    data: <?php echo json_encode($total_messages_data); ?>,
                    borderColor: '#0073aa',
                    backgroundColor: 'rgba(0, 115, 170, 0.1)',
                    fill: false,
                    tension: 0.3
                }, {
                    label: '<?php echo esc_js(__("Conversations", "wapower-saas")); ?>',
                    data: <?php echo json_encode($total_conversations_data); ?>,
                    borderColor: '#46b450',
                    backgroundColor: 'rgba(70, 180, 80, 0.1)',
                    fill: false,
                    tension: 0.3
                }, {
                    label: '<?php echo esc_js(__("Active Tenants", "wapower-saas")); ?>',
                    data: <?php echo json_encode($active_tenants_data); ?>,
                    borderColor: '#00a0d2',
                    backgroundColor: 'rgba(0, 160, 210, 0.1)',
                    fill: false,
                    tension: 0.3
                }, {
                    label: '<?php echo esc_js(__("API Calls", "wapower-saas")); ?>',
                    data: <?php echo json_encode($api_calls_data); ?>,
                    borderColor: '#9b59b6',
                    backgroundColor: 'rgba(155, 89, 182, 0.1)',
                    fill: false,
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
    }
    
    // Date range selector
    $('#range').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('.custom-range').toggle(isCustom);
        
        if (!isCustom) {
            $('#admin-date-range-form').submit();
        }
    });
    
    // Export functionality
    $('#export-system-stats').on('click', function() {
        $('#export-modal').fadeIn(300);
    });
    
    $('.wapower-modal-close').on('click', function() {
        $('.wapower-modal').fadeOut(300);
    });
    
    $('.wapower-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).fadeOut(300);
        }
    });
    
    $('#export-download').on('click', function() {
        var formData = $('#export-form').serialize();
        var url = ajaxurl + '?' + formData + '&action=wapower_export_system_stats';
        
        // Create temporary link for download
        var link = document.createElement('a');
        link.href = url;
        link.download = 'wapower-system-stats-export';
        link.click();
        
        $('#export-modal').fadeOut(300);
    });
    
    // Refresh stats
    $('#refresh-stats').on('click', function() {
        location.reload();
    });
    
    // Auto-refresh every 5 minutes
    setInterval(function() {
        // Only refresh if on default date range
        var currentRange = $('#range').val();
        if (currentRange === '30days' || currentRange === '7days') {
            location.reload();
        }
    }, 300000); // 5 minutes
});
</script>