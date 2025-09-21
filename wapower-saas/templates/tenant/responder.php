<?php
/**
 * Tenant Auto Responder Template
 * 
 * Interface for tenants to configure auto-responder rules and triggers
 * Based on whatsapp-triggers functionality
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

// Get responder instance
$responder = WAPower_Responder::get_instance();

// Handle form submissions
if ($_POST && wp_verify_nonce($_POST['wapower_responder_nonce'], 'wapower_responder_action')) {
    if ($_POST['action'] === 'save_trigger') {
        $result = $responder->save_trigger($tenant['id'], $_POST);
        if ($result) {
            echo '<div class="notice notice-success"><p>' . 
                 esc_html__('Trigger saved successfully!', 'wapower-saas') . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>' . 
                 esc_html__('Error saving trigger.', 'wapower-saas') . '</p></div>';
        }
    }
}

// Get existing triggers
$triggers = $responder->get_triggers($tenant['id']);
$trigger_types = $responder->get_trigger_types();

// Get plan limits
$plan_manager = WAPower_Plan_Manager::get_instance();
$plan = $plan_manager->get_plan($tenant['plan_id']);
?>

<div class="wrap wapower-responder">
    <div class="wapower-header">
        <h1><?php echo esc_html__('Auto Responder', 'wapower-saas'); ?></h1>
        <div class="header-actions">
            <button type="button" class="button button-primary" id="add-trigger-btn">
                <span class="dashicons dashicons-plus-alt2"></span>
                <?php echo esc_html__('Add New Trigger', 'wapower-saas'); ?>
            </button>
        </div>
    </div>

    <!-- Plan Usage Info -->
    <div class="usage-info">
        <div class="usage-card">
            <h3><?php echo esc_html__('Current Usage', 'wapower-saas'); ?></h3>
            <div class="usage-stats">
                <div class="usage-item">
                    <span class="label"><?php echo esc_html__('Active Triggers:', 'wapower-saas'); ?></span>
                    <span class="value"><?php echo count($triggers); ?></span>
                </div>
                <?php if ($plan['triggers_limit'] > 0): ?>
                <div class="usage-item">
                    <span class="label"><?php echo esc_html__('Limit:', 'wapower-saas'); ?></span>
                    <span class="value"><?php echo $plan['triggers_limit']; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Triggers List -->
    <div class="triggers-section">
        <h2><?php echo esc_html__('Your Auto Response Triggers', 'wapower-saas'); ?></h2>
        
        <?php if (empty($triggers)): ?>
        <div class="no-triggers">
            <div class="empty-state">
                <span class="dashicons dashicons-admin-comments"></span>
                <h3><?php echo esc_html__('No Auto Response Triggers Yet', 'wapower-saas'); ?></h3>
                <p><?php echo esc_html__('Create your first trigger to automatically respond to WhatsApp messages based on keywords, time, or other conditions.', 'wapower-saas'); ?></p>
                <button type="button" class="button button-primary" id="add-first-trigger">
                    <?php echo esc_html__('Create Your First Trigger', 'wapower-saas'); ?>
                </button>
            </div>
        </div>
        <?php else: ?>
        <div class="triggers-grid">
            <?php foreach ($triggers as $trigger): ?>
            <div class="trigger-card" data-trigger-id="<?php echo esc_attr($trigger['id']); ?>">
                <div class="trigger-header">
                    <div class="trigger-status">
                        <span class="status-indicator status-<?php echo $trigger['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php echo $trigger['is_active'] ? esc_html__('Active', 'wapower-saas') : esc_html__('Inactive', 'wapower-saas'); ?>
                        </span>
                    </div>
                    <div class="trigger-actions">
                        <button type="button" class="edit-trigger" title="<?php echo esc_attr__('Edit Trigger', 'wapower-saas'); ?>">
                            <span class="dashicons dashicons-edit"></span>
                        </button>
                        <button type="button" class="delete-trigger" title="<?php echo esc_attr__('Delete Trigger', 'wapower-saas'); ?>">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </div>
                </div>
                
                <div class="trigger-content">
                    <h3><?php echo esc_html($trigger['name'] ?: __('Unnamed Trigger', 'wapower-saas')); ?></h3>
                    
                    <div class="trigger-details">
                        <div class="detail-item">
                            <span class="label"><?php echo esc_html__('Type:', 'wapower-saas'); ?></span>
                            <span class="value"><?php echo esc_html(ucfirst($trigger['trigger_type'])); ?></span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="label"><?php echo esc_html__('Keywords:', 'wapower-saas'); ?></span>
                            <span class="value"><?php echo esc_html($trigger['keywords'] ?: __('Any', 'wapower-saas')); ?></span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="label"><?php echo esc_html__('Response:', 'wapower-saas'); ?></span>
                            <span class="value"><?php echo esc_html(wp_trim_words($trigger['response_message'], 10)); ?></span>
                        </div>
                        
                        <?php if ($trigger['frequency_limit'] > 0): ?>
                        <div class="detail-item">
                            <span class="label"><?php echo esc_html__('Frequency:', 'wapower-saas'); ?></span>
                            <span class="value">
                                <?php printf(esc_html__('Max %d per day', 'wapower-saas'), $trigger['frequency_limit']); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="trigger-stats">
                    <div class="stat-item">
                        <span class="label"><?php echo esc_html__('Triggered:', 'wapower-saas'); ?></span>
                        <span class="value"><?php echo number_format($trigger['trigger_count'] ?? 0); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="label"><?php echo esc_html__('Last:', 'wapower-saas'); ?></span>
                        <span class="value">
                            <?php 
                            if ($trigger['last_triggered']) {
                                echo human_time_diff(strtotime($trigger['last_triggered']), current_time('timestamp')) . ' ' . esc_html__('ago', 'wapower-saas');
                            } else {
                                echo esc_html__('Never', 'wapower-saas');
                            }
                            ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Trigger Form Modal -->
<div id="trigger-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content large-modal">
        <div class="modal-header">
            <h2 id="modal-title"><?php echo esc_html__('Add New Trigger', 'wapower-saas'); ?></h2>
            <button type="button" class="close-modal">&times;</button>
        </div>
        
        <form id="trigger-form" method="post">
            <?php wp_nonce_field('wapower_responder_action', 'wapower_responder_nonce'); ?>
            <input type="hidden" name="action" value="save_trigger">
            <input type="hidden" name="trigger_id" id="trigger_id" value="">
            
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-section">
                        <h3><?php echo esc_html__('Basic Settings', 'wapower-saas'); ?></h3>
                        
                        <div class="form-row">
                            <label for="trigger_name"><?php echo esc_html__('Trigger Name', 'wapower-saas'); ?></label>
                            <input type="text" id="trigger_name" name="trigger_name" 
                                   placeholder="<?php echo esc_attr__('e.g., Welcome Message', 'wapower-saas'); ?>" required>
                        </div>
                        
                        <div class="form-row">
                            <label for="trigger_type"><?php echo esc_html__('Trigger Type', 'wapower-saas'); ?></label>
                            <select id="trigger_type" name="trigger_type" required>
                                <?php foreach ($trigger_types as $type => $label): ?>
                                <option value="<?php echo esc_attr($type); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <label for="keywords"><?php echo esc_html__('Keywords (comma separated)', 'wapower-saas'); ?></label>
                            <input type="text" id="keywords" name="keywords" 
                                   placeholder="<?php echo esc_attr__('hello, hi, start, info', 'wapower-saas'); ?>">
                            <small><?php echo esc_html__('Leave empty to respond to any message', 'wapower-saas'); ?></small>
                        </div>
                        
                        <div class="form-row checkbox-row">
                            <label>
                                <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                                <?php echo esc_html__('Active', 'wapower-saas'); ?>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><?php echo esc_html__('Response Settings', 'wapower-saas'); ?></h3>
                        
                        <div class="form-row">
                            <label for="response_message"><?php echo esc_html__('Response Message', 'wapower-saas'); ?></label>
                            <textarea id="response_message" name="response_message" rows="5" required
                                      placeholder="<?php echo esc_attr__('Enter your response message...', 'wapower-saas'); ?>"></textarea>
                            <small><?php echo esc_html__('Use {name} for customer name, {phone} for phone number', 'wapower-saas'); ?></small>
                        </div>
                        
                        <div class="form-row">
                            <label for="response_delay"><?php echo esc_html__('Response Delay (seconds)', 'wapower-saas'); ?></label>
                            <input type="number" id="response_delay" name="response_delay" value="0" min="0" max="300">
                            <small><?php echo esc_html__('Wait before sending response (0 = immediate)', 'wapower-saas'); ?></small>
                        </div>
                        
                        <div class="form-row">
                            <label for="media_url"><?php echo esc_html__('Media URL (optional)', 'wapower-saas'); ?></label>
                            <input type="url" id="media_url" name="media_url" 
                                   placeholder="<?php echo esc_attr__('https://example.com/image.jpg', 'wapower-saas'); ?>">
                            <small><?php echo esc_html__('Image, video or document URL to send with response', 'wapower-saas'); ?></small>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><?php echo esc_html__('Advanced Settings', 'wapower-saas'); ?></h3>
                        
                        <div class="form-row">
                            <label for="frequency_limit"><?php echo esc_html__('Daily Frequency Limit', 'wapower-saas'); ?></label>
                            <input type="number" id="frequency_limit" name="frequency_limit" value="0" min="0">
                            <small><?php echo esc_html__('Maximum triggers per day per contact (0 = unlimited)', 'wapower-saas'); ?></small>
                        </div>
                        
                        <div class="form-row">
                            <label for="time_restrictions"><?php echo esc_html__('Time Restrictions', 'wapower-saas'); ?></label>
                            <div class="time-range">
                                <input type="time" id="start_time" name="start_time" placeholder="09:00">
                                <span><?php echo esc_html__('to', 'wapower-saas'); ?></span>
                                <input type="time" id="end_time" name="end_time" placeholder="17:00">
                            </div>
                            <small><?php echo esc_html__('Leave empty for 24/7 operation', 'wapower-saas'); ?></small>
                        </div>
                        
                        <div class="form-row">
                            <label for="days_of_week"><?php echo esc_html__('Days of Week', 'wapower-saas'); ?></label>
                            <div class="checkbox-group">
                                <?php 
                                $days = array(
                                    'monday' => __('Monday', 'wapower-saas'),
                                    'tuesday' => __('Tuesday', 'wapower-saas'),
                                    'wednesday' => __('Wednesday', 'wapower-saas'),
                                    'thursday' => __('Thursday', 'wapower-saas'),
                                    'friday' => __('Friday', 'wapower-saas'),
                                    'saturday' => __('Saturday', 'wapower-saas'),
                                    'sunday' => __('Sunday', 'wapower-saas')
                                );
                                foreach ($days as $day => $label): ?>
                                <label class="day-checkbox">
                                    <input type="checkbox" name="days_of_week[]" value="<?php echo esc_attr($day); ?>" checked>
                                    <?php echo esc_html($label); ?>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="form-row checkbox-row">
                            <label>
                                <input type="checkbox" id="stop_processing" name="stop_processing" value="1">
                                <?php echo esc_html__('Stop processing other triggers after this one', 'wapower-saas'); ?>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="button close-modal">
                    <?php echo esc_html__('Cancel', 'wapower-saas'); ?>
                </button>
                <button type="submit" class="button button-primary">
                    <?php echo esc_html__('Save Trigger', 'wapower-saas'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.wapower-responder {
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

.usage-info {
    margin-bottom: 30px;
}

.usage-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.usage-card h3 {
    margin: 0 0 15px 0;
    color: #23282d;
}

.usage-stats {
    display: flex;
    gap: 30px;
}

.usage-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.usage-item .label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
}

.usage-item .value {
    font-size: 20px;
    font-weight: bold;
    color: #0073aa;
}

.triggers-section h2 {
    margin-bottom: 20px;
    color: #23282d;
}

.no-triggers {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 40px;
    text-align: center;
}

.empty-state .dashicons {
    font-size: 48px;
    color: #ddd;
    margin-bottom: 20px;
}

.empty-state h3 {
    color: #23282d;
    margin-bottom: 10px;
}

.empty-state p {
    color: #666;
    margin-bottom: 25px;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

.triggers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
}

.trigger-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.trigger-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.trigger-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #eee;
}

.status-indicator {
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

.status-inactive {
    background: #f8d7da;
    color: #721c24;
}

.trigger-actions {
    display: flex;
    gap: 5px;
}

.trigger-actions button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 5px;
    border-radius: 3px;
    color: #666;
}

.trigger-actions button:hover {
    background: #e0e0e0;
    color: #333;
}

.trigger-content {
    padding: 20px;
}

.trigger-content h3 {
    margin: 0 0 15px 0;
    color: #23282d;
}

.trigger-details {
    margin-bottom: 15px;
}

.detail-item {
    display: flex;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 13px;
}

.detail-item .label {
    font-weight: bold;
    color: #666;
    min-width: 70px;
}

.detail-item .value {
    color: #23282d;
    flex: 1;
}

.trigger-stats {
    display: flex;
    justify-content: space-between;
    padding: 15px 20px;
    background: #f8f9fa;
    border-top: 1px solid #eee;
}

.stat-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
    text-align: center;
}

.stat-item .label {
    font-size: 11px;
    color: #666;
    text-transform: uppercase;
}

.stat-item .value {
    font-size: 14px;
    font-weight: bold;
    color: #23282d;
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

.large-modal {
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-content {
    background: #fff;
    border-radius: 8px;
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

.form-grid {
    display: grid;
    gap: 30px;
}

.form-section h3 {
    margin: 0 0 20px 0;
    color: #23282d;
    border-bottom: 1px solid #eee;
    padding-bottom: 10px;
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

.form-row input,
.form-row select,
.form-row textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.form-row textarea {
    resize: vertical;
}

.form-row small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
}

.checkbox-row label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: normal;
}

.checkbox-row input[type="checkbox"] {
    width: auto;
}

.time-range {
    display: flex;
    align-items: center;
    gap: 10px;
}

.time-range input {
    flex: 1;
}

.checkbox-group {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 10px;
    margin-top: 5px;
}

.day-checkbox {
    display: flex;
    align-items: center;
    gap: 5px;
    font-weight: normal;
    font-size: 13px;
}

.day-checkbox input {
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
    
    .usage-stats {
        flex-direction: column;
        gap: 15px;
    }
    
    .triggers-grid {
        grid-template-columns: 1fr;
    }
    
    .large-modal {
        width: 95%;
        max-height: 95vh;
    }
    
    .checkbox-group {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Add/Edit trigger modal
    $('#add-trigger-btn, #add-first-trigger, .edit-trigger').on('click', function() {
        var isEdit = $(this).hasClass('edit-trigger');
        
        if (isEdit) {
            var triggerCard = $(this).closest('.trigger-card');
            var triggerId = triggerCard.data('trigger-id');
            
            // Load trigger data via AJAX
            loadTriggerData(triggerId);
            $('#modal-title').text('<?php echo esc_js(__("Edit Trigger", "wapower-saas")); ?>');
        } else {
            // Reset form for new trigger
            $('#trigger-form')[0].reset();
            $('#trigger_id').val('');
            $('#modal-title').text('<?php echo esc_js(__("Add New Trigger", "wapower-saas")); ?>');
            
            // Check all days by default
            $('input[name="days_of_week[]"]').prop('checked', true);
        }
        
        $('#trigger-modal').fadeIn(300);
    });
    
    // Close modal
    $('.close-modal').on('click', function() {
        $('.wapower-modal').fadeOut(300);
    });
    
    // Close on outside click
    $('.wapower-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).fadeOut(300);
        }
    });
    
    // Delete trigger
    $('.delete-trigger').on('click', function() {
        var triggerCard = $(this).closest('.trigger-card');
        var triggerId = triggerCard.data('trigger-id');
        
        if (confirm('<?php echo esc_js(__("Are you sure you want to delete this trigger?", "wapower-saas")); ?>')) {
            deleteTrigger(triggerId, triggerCard);
        }
    });
    
    // Form submission
    $('#trigger-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData + '&action=wapower_save_trigger',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data || '<?php echo esc_js(__("Error saving trigger", "wapower-saas")); ?>');
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error processing request", "wapower-saas")); ?>');
            }
        });
    });
    
    function loadTriggerData(triggerId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_get_trigger',
                trigger_id: triggerId,
                nonce: '<?php echo wp_create_nonce("wapower_responder_action"); ?>'
            },
            success: function(response) {
                if (response.success && response.data) {
                    var trigger = response.data;
                    
                    $('#trigger_id').val(trigger.id);
                    $('#trigger_name').val(trigger.name);
                    $('#trigger_type').val(trigger.trigger_type);
                    $('#keywords').val(trigger.keywords);
                    $('#response_message').val(trigger.response_message);
                    $('#response_delay').val(trigger.response_delay || 0);
                    $('#media_url').val(trigger.media_url);
                    $('#frequency_limit').val(trigger.frequency_limit || 0);
                    $('#start_time').val(trigger.start_time);
                    $('#end_time').val(trigger.end_time);
                    $('#is_active').prop('checked', trigger.is_active == 1);
                    $('#stop_processing').prop('checked', trigger.stop_processing == 1);
                    
                    // Handle days of week
                    $('input[name="days_of_week[]"]').prop('checked', false);
                    if (trigger.days_of_week) {
                        var days = trigger.days_of_week.split(',');
                        days.forEach(function(day) {
                            $('input[name="days_of_week[]"][value="' + day.trim() + '"]').prop('checked', true);
                        });
                    }
                }
            }
        });
    }
    
    function deleteTrigger(triggerId, triggerCard) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_delete_trigger',
                trigger_id: triggerId,
                nonce: '<?php echo wp_create_nonce("wapower_responder_action"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    triggerCard.fadeOut(300, function() {
                        $(this).remove();
                        
                        // Check if no triggers left
                        if ($('.trigger-card').length === 0) {
                            location.reload();
                        }
                    });
                } else {
                    alert(response.data || '<?php echo esc_js(__("Error deleting trigger", "wapower-saas")); ?>');
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error processing request", "wapower-saas")); ?>');
            }
        });
    }
});
</script>