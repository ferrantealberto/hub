<?php
/**
 * Tenant QR Builder Template
 * 
 * Interface for tenants to create and manage QR code forms
 * Based on wasender-multi QR form functionality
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

// Get QR builder instance
$qr_builder = WAPower_QR_Builder::get_instance();

// Handle form submissions
if ($_POST && wp_verify_nonce($_POST['wapower_qr_nonce'], 'wapower_qr_action')) {
    if ($_POST['action'] === 'save_form') {
        $result = $qr_builder->save_form($tenant['id'], $_POST);
        if ($result) {
            echo '<div class="notice notice-success"><p>' . 
                 esc_html__('Form saved successfully!', 'wapower-saas') . '</p></div>';
        } else {
            echo '<div class="notice notice-error"><p>' . 
                 esc_html__('Error saving form.', 'wapower-saas') . '</p></div>';
        }
    }
}

// Get existing forms
$forms = $qr_builder->get_forms($tenant['id']);

// Get plan limits
$plan_manager = WAPower_Plan_Manager::get_instance();
$plan = $plan_manager->get_plan($tenant['plan_id']);

// Get field types
$field_types = array(
    'text' => __('Text Input', 'wapower-saas'),
    'email' => __('Email', 'wapower-saas'),
    'tel' => __('Phone Number', 'wapower-saas'),
    'textarea' => __('Long Text', 'wapower-saas'),
    'select' => __('Dropdown', 'wapower-saas'),
    'radio' => __('Radio Buttons', 'wapower-saas'),
    'checkbox' => __('Checkboxes', 'wapower-saas'),
    'date' => __('Date', 'wapower-saas'),
    'time' => __('Time', 'wapower-saas'),
    'url' => __('Website URL', 'wapower-saas'),
    'number' => __('Number', 'wapower-saas')
);
?>

<div class="wrap wapower-qr-builder">
    <div class="wapower-header">
        <h1><?php echo esc_html__('QR Code Builder', 'wapower-saas'); ?></h1>
        <div class="header-actions">
            <button type="button" class="button button-primary" id="add-form-btn">
                <span class="dashicons dashicons-plus-alt2"></span>
                <?php echo esc_html__('Create New Form', 'wapower-saas'); ?>
            </button>
        </div>
    </div>

    <!-- Plan Usage Info -->
    <div class="usage-info">
        <div class="usage-card">
            <h3><?php echo esc_html__('Current Usage', 'wapower-saas'); ?></h3>
            <div class="usage-stats">
                <div class="usage-item">
                    <span class="label"><?php echo esc_html__('Active Forms:', 'wapower-saas'); ?></span>
                    <span class="value"><?php echo count($forms); ?></span>
                </div>
                <?php if ($plan['qr_forms_limit'] > 0): ?>
                <div class="usage-item">
                    <span class="label"><?php echo esc_html__('Limit:', 'wapower-saas'); ?></span>
                    <span class="value"><?php echo $plan['qr_forms_limit']; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Forms List -->
    <div class="forms-section">
        <h2><?php echo esc_html__('Your QR Forms', 'wapower-saas'); ?></h2>
        
        <?php if (empty($forms)): ?>
        <div class="no-forms">
            <div class="empty-state">
                <span class="dashicons dashicons-admin-page"></span>
                <h3><?php echo esc_html__('No QR Forms Yet', 'wapower-saas'); ?></h3>
                <p><?php echo esc_html__('Create your first QR form to collect information from customers via WhatsApp. Forms can be accessed via QR codes or short URLs.', 'wapower-saas'); ?></p>
                <button type="button" class="button button-primary" id="add-first-form">
                    <?php echo esc_html__('Create Your First Form', 'wapower-saas'); ?>
                </button>
            </div>
        </div>
        <?php else: ?>
        <div class="forms-grid">
            <?php foreach ($forms as $form): ?>
            <div class="form-card" data-form-id="<?php echo esc_attr($form['id']); ?>">
                <div class="form-header">
                    <div class="form-status">
                        <span class="status-indicator status-<?php echo $form['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php echo $form['is_active'] ? esc_html__('Active', 'wapower-saas') : esc_html__('Inactive', 'wapower-saas'); ?>
                        </span>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="preview-form" title="<?php echo esc_attr__('Preview Form', 'wapower-saas'); ?>">
                            <span class="dashicons dashicons-visibility"></span>
                        </button>
                        <button type="button" class="edit-form" title="<?php echo esc_attr__('Edit Form', 'wapower-saas'); ?>">
                            <span class="dashicons dashicons-edit"></span>
                        </button>
                        <button type="button" class="duplicate-form" title="<?php echo esc_attr__('Duplicate Form', 'wapower-saas'); ?>">
                            <span class="dashicons dashicons-admin-page"></span>
                        </button>
                        <button type="button" class="delete-form" title="<?php echo esc_attr__('Delete Form', 'wapower-saas'); ?>">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </div>
                </div>
                
                <div class="form-content">
                    <h3><?php echo esc_html($form['name'] ?: __('Unnamed Form', 'wapower-saas')); ?></h3>
                    
                    <div class="form-description">
                        <?php if ($form['description']): ?>
                            <p><?php echo esc_html(wp_trim_words($form['description'], 15)); ?></p>
                        <?php else: ?>
                            <p class="no-description"><?php echo esc_html__('No description', 'wapower-saas'); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-details">
                        <div class="detail-item">
                            <span class="label"><?php echo esc_html__('Fields:', 'wapower-saas'); ?></span>
                            <span class="value">
                                <?php 
                                $fields_config = json_decode($form['fields_config'], true);
                                echo count($fields_config ?: []); 
                                ?>
                            </span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="label"><?php echo esc_html__('Submissions:', 'wapower-saas'); ?></span>
                            <span class="value"><?php echo number_format($form['submissions_count'] ?? 0); ?></span>
                        </div>
                        
                        <div class="detail-item">
                            <span class="label"><?php echo esc_html__('Created:', 'wapower-saas'); ?></span>
                            <span class="value">
                                <?php echo date('M j, Y', strtotime($form['created_at'])); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="form-links">
                    <div class="link-section">
                        <label><?php echo esc_html__('Public URL:', 'wapower-saas'); ?></label>
                        <div class="url-container">
                            <input type="text" readonly 
                                   value="<?php echo esc_attr(home_url('/qr-form/' . $form['short_url'])); ?>"
                                   class="form-url-input">
                            <button type="button" class="copy-url-btn" 
                                    data-clipboard-target=".form-url-input">
                                <?php echo esc_html__('Copy', 'wapower-saas'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <div class="qr-section">
                        <button type="button" class="button generate-qr-btn" 
                                data-form-url="<?php echo esc_attr(home_url('/qr-form/' . $form['short_url'])); ?>">
                            <span class="dashicons dashicons-download"></span>
                            <?php echo esc_html__('Download QR Code', 'wapower-saas'); ?>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Form Builder Modal -->
<div id="form-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content extra-large-modal">
        <div class="modal-header">
            <h2 id="modal-title"><?php echo esc_html__('Create New Form', 'wapower-saas'); ?></h2>
            <button type="button" class="close-modal">&times;</button>
        </div>
        
        <form id="form-builder" method="post">
            <?php wp_nonce_field('wapower_qr_action', 'wapower_qr_nonce'); ?>
            <input type="hidden" name="action" value="save_form">
            <input type="hidden" name="form_id" id="form_id" value="">
            
            <div class="modal-body">
                <div class="builder-layout">
                    <!-- Left Panel - Form Settings -->
                    <div class="settings-panel">
                        <h3><?php echo esc_html__('Form Settings', 'wapower-saas'); ?></h3>
                        
                        <div class="form-row">
                            <label for="form_name"><?php echo esc_html__('Form Name', 'wapower-saas'); ?></label>
                            <input type="text" id="form_name" name="form_name" 
                                   placeholder="<?php echo esc_attr__('e.g., Contact Form', 'wapower-saas'); ?>" required>
                        </div>
                        
                        <div class="form-row">
                            <label for="form_description"><?php echo esc_html__('Description', 'wapower-saas'); ?></label>
                            <textarea id="form_description" name="form_description" rows="3"
                                      placeholder="<?php echo esc_attr__('Briefly describe this form...', 'wapower-saas'); ?>"></textarea>
                        </div>
                        
                        <div class="form-row">
                            <label for="whatsapp_message"><?php echo esc_html__('WhatsApp Message Template', 'wapower-saas'); ?></label>
                            <textarea id="whatsapp_message" name="whatsapp_message" rows="4"
                                      placeholder="<?php echo esc_attr__('Hello! Here are the details from the form...', 'wapower-saas'); ?>"></textarea>
                            <small><?php echo esc_html__('Use {field_name} to include form data. Example: Name: {name}', 'wapower-saas'); ?></small>
                        </div>
                        
                        <div class="form-row">
                            <label for="whatsapp_phone"><?php echo esc_html__('WhatsApp Phone Number', 'wapower-saas'); ?></label>
                            <input type="tel" id="whatsapp_phone" name="whatsapp_phone" 
                                   placeholder="<?php echo esc_attr__('+1234567890', 'wapower-saas'); ?>" required>
                            <small><?php echo esc_html__('Include country code (e.g., +1 for US)', 'wapower-saas'); ?></small>
                        </div>
                        
                        <div class="form-row">
                            <label for="success_message"><?php echo esc_html__('Success Message', 'wapower-saas'); ?></label>
                            <textarea id="success_message" name="success_message" rows="3"
                                      placeholder="<?php echo esc_attr__('Thank you! Your message has been sent.', 'wapower-saas'); ?>"></textarea>
                        </div>
                        
                        <div class="form-row checkbox-row">
                            <label>
                                <input type="checkbox" id="form_is_active" name="is_active" value="1" checked>
                                <?php echo esc_html__('Active', 'wapower-saas'); ?>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Right Panel - Field Builder -->
                    <div class="builder-panel">
                        <div class="builder-header">
                            <h3><?php echo esc_html__('Form Fields', 'wapower-saas'); ?></h3>
                            <button type="button" class="button add-field-btn">
                                <span class="dashicons dashicons-plus-alt2"></span>
                                <?php echo esc_html__('Add Field', 'wapower-saas'); ?>
                            </button>
                        </div>
                        
                        <div class="fields-container" id="fields-container">
                            <!-- Fields will be added dynamically -->
                        </div>
                        
                        <!-- Field Template (Hidden) -->
                        <div id="field-template" style="display: none;">
                            <div class="field-item">
                                <div class="field-header">
                                    <div class="field-handle">
                                        <span class="dashicons dashicons-menu"></span>
                                    </div>
                                    <div class="field-title">
                                        <span class="field-label">New Field</span>
                                        <span class="field-type-label">(Text)</span>
                                    </div>
                                    <div class="field-actions">
                                        <button type="button" class="toggle-field" title="<?php echo esc_attr__('Toggle Field', 'wapower-saas'); ?>">
                                            <span class="dashicons dashicons-arrow-down-alt2"></span>
                                        </button>
                                        <button type="button" class="delete-field" title="<?php echo esc_attr__('Delete Field', 'wapower-saas'); ?>">
                                            <span class="dashicons dashicons-trash"></span>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="field-config">
                                    <div class="field-config-row">
                                        <label>Field Type</label>
                                        <select name="fields[{index}][type]" class="field-type">
                                            <?php foreach ($field_types as $type => $label): ?>
                                            <option value="<?php echo esc_attr($type); ?>"><?php echo esc_html($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="field-config-row">
                                        <label>Field Label</label>
                                        <input type="text" name="fields[{index}][label]" class="field-label-input" 
                                               placeholder="<?php echo esc_attr__('Enter field label', 'wapower-saas'); ?>" required>
                                    </div>
                                    
                                    <div class="field-config-row">
                                        <label>Field Name</label>
                                        <input type="text" name="fields[{index}][name]" class="field-name-input" 
                                               placeholder="<?php echo esc_attr__('field_name', 'wapower-saas'); ?>" required>
                                        <small><?php echo esc_html__('Used in WhatsApp message template', 'wapower-saas'); ?></small>
                                    </div>
                                    
                                    <div class="field-config-row">
                                        <label>Placeholder</label>
                                        <input type="text" name="fields[{index}][placeholder]" class="field-placeholder" 
                                               placeholder="<?php echo esc_attr__('Enter placeholder text', 'wapower-saas'); ?>">
                                    </div>
                                    
                                    <div class="field-config-row options-row" style="display: none;">
                                        <label>Options (one per line)</label>
                                        <textarea name="fields[{index}][options]" class="field-options" rows="3"
                                                  placeholder="<?php echo esc_attr__("Option 1\nOption 2\nOption 3", 'wapower-saas'); ?>"></textarea>
                                    </div>
                                    
                                    <div class="field-config-row checkbox-row">
                                        <label>
                                            <input type="checkbox" name="fields[{index}][required]" value="1">
                                            <?php echo esc_html__('Required', 'wapower-saas'); ?>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="button close-modal">
                    <?php echo esc_html__('Cancel', 'wapower-saas'); ?>
                </button>
                <button type="button" class="button" id="preview-form-btn">
                    <?php echo esc_html__('Preview', 'wapower-saas'); ?>
                </button>
                <button type="submit" class="button button-primary">
                    <?php echo esc_html__('Save Form', 'wapower-saas'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Form Preview Modal -->
<div id="preview-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content large-modal">
        <div class="modal-header">
            <h2><?php echo esc_html__('Form Preview', 'wapower-saas'); ?></h2>
            <button type="button" class="close-modal">&times;</button>
        </div>
        
        <div class="modal-body">
            <div id="form-preview-container">
                <!-- Preview will be generated here -->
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
.wapower-qr-builder {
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

.forms-section h2 {
    margin-bottom: 20px;
    color: #23282d;
}

.no-forms {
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

.forms-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 20px;
}

.form-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.form-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.form-header {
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

.form-actions {
    display: flex;
    gap: 5px;
}

.form-actions button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 5px;
    border-radius: 3px;
    color: #666;
}

.form-actions button:hover {
    background: #e0e0e0;
    color: #333;
}

.form-content {
    padding: 20px;
}

.form-content h3 {
    margin: 0 0 10px 0;
    color: #23282d;
}

.form-description {
    margin-bottom: 15px;
}

.form-description p {
    margin: 0;
    color: #666;
    font-size: 14px;
}

.no-description {
    font-style: italic;
    color: #999 !important;
}

.form-details {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 13px;
}

.detail-item .label {
    color: #666;
    font-size: 11px;
    text-transform: uppercase;
}

.detail-item .value {
    color: #23282d;
    font-weight: bold;
}

.form-links {
    padding: 15px 20px;
    background: #f8f9fa;
    border-top: 1px solid #eee;
}

.link-section {
    margin-bottom: 15px;
}

.link-section label {
    display: block;
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
    text-transform: uppercase;
}

.url-container {
    display: flex;
    gap: 5px;
}

.form-url-input {
    flex: 1;
    padding: 6px 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 12px;
    background: #fff;
}

.copy-url-btn {
    background: #0073aa;
    color: #fff;
    border: none;
    padding: 6px 12px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 11px;
}

.copy-url-btn:hover {
    background: #005a87;
}

.qr-section {
    text-align: center;
}

.generate-qr-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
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

.extra-large-modal {
    width: 95%;
    max-width: 1200px;
    max-height: 90vh;
    overflow-y: auto;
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
    padding: 0;
}

.builder-layout {
    display: grid;
    grid-template-columns: 300px 1fr;
}

.settings-panel {
    padding: 20px;
    border-right: 1px solid #eee;
    background: #f8f9fa;
}

.settings-panel h3 {
    margin: 0 0 20px 0;
    color: #23282d;
}

.builder-panel {
    padding: 20px;
}

.builder-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.builder-header h3 {
    margin: 0;
    color: #23282d;
}

.add-field-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.fields-container {
    min-height: 200px;
}

.field-item {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 6px;
    margin-bottom: 15px;
    overflow: hidden;
}

.field-header {
    display: flex;
    align-items: center;
    padding: 12px 15px;
    background: #f8f9fa;
    border-bottom: 1px solid #eee;
    cursor: pointer;
}

.field-handle {
    margin-right: 10px;
    color: #666;
    cursor: move;
}

.field-title {
    flex: 1;
}

.field-label {
    font-weight: bold;
    color: #23282d;
}

.field-type-label {
    color: #666;
    font-size: 12px;
    margin-left: 5px;
}

.field-actions {
    display: flex;
    gap: 5px;
}

.field-actions button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 3px;
    border-radius: 3px;
    color: #666;
}

.field-actions button:hover {
    background: #e0e0e0;
    color: #333;
}

.field-config {
    padding: 15px;
    display: none;
}

.field-config.active {
    display: block;
}

.field-config-row {
    margin-bottom: 15px;
}

.field-config-row label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
    color: #23282d;
    font-size: 13px;
}

.field-config-row input,
.field-config-row select,
.field-config-row textarea {
    width: 100%;
    padding: 6px 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 13px;
}

.field-config-row textarea {
    resize: vertical;
}

.field-config-row small {
    display: block;
    margin-top: 3px;
    color: #666;
    font-size: 11px;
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

.modal-footer {
    padding: 20px;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Form Preview Styles */
#form-preview-container {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 8px;
}

.preview-form {
    background: #fff;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    max-width: 500px;
    margin: 0 auto;
}

.preview-form h2 {
    margin: 0 0 10px 0;
    color: #23282d;
}

.preview-form .form-description {
    color: #666;
    margin-bottom: 25px;
}

.preview-field {
    margin-bottom: 20px;
}

.preview-field label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
    color: #23282d;
}

.preview-field label .required {
    color: #d63638;
    margin-left: 2px;
}

.preview-field input,
.preview-field select,
.preview-field textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.preview-field textarea {
    resize: vertical;
    min-height: 80px;
}

.preview-checkbox-group,
.preview-radio-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.preview-checkbox-item,
.preview-radio-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.preview-checkbox-item input,
.preview-radio-item input {
    width: auto;
}

.preview-submit {
    background: #0073aa;
    color: #fff;
    border: none;
    padding: 12px 25px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 16px;
    width: 100%;
    margin-top: 10px;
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
    
    .forms-grid {
        grid-template-columns: 1fr;
    }
    
    .form-details {
        grid-template-columns: 1fr;
    }
    
    .extra-large-modal {
        width: 95%;
        max-height: 95vh;
    }
    
    .builder-layout {
        grid-template-columns: 1fr;
    }
    
    .settings-panel {
        border-right: none;
        border-bottom: 1px solid #eee;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    var fieldIndex = 0;
    
    // Add/Edit form modal
    $('#add-form-btn, #add-first-form, .edit-form').on('click', function() {
        var isEdit = $(this).hasClass('edit-form');
        
        if (isEdit) {
            var formCard = $(this).closest('.form-card');
            var formId = formCard.data('form-id');
            
            // Load form data via AJAX
            loadFormData(formId);
            $('#modal-title').text('<?php echo esc_js(__("Edit Form", "wapower-saas")); ?>');
        } else {
            // Reset form for new form
            $('#form-builder')[0].reset();
            $('#form_id').val('');
            $('#modal-title').text('<?php echo esc_js(__("Create New Form", "wapower-saas")); ?>');
            $('#fields-container').empty();
            fieldIndex = 0;
        }
        
        $('#form-modal').fadeIn(300);
    });
    
    // Close modals
    $('.close-modal').on('click', function() {
        $('.wapower-modal').fadeOut(300);
    });
    
    // Close on outside click
    $('.wapower-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).fadeOut(300);
        }
    });
    
    // Add field functionality
    $('.add-field-btn').on('click', function() {
        addField();
    });
    
    // Copy URL functionality
    $('.copy-url-btn').on('click', function() {
        var input = $(this).siblings('.form-url-input')[0];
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
    
    // Generate QR code
    $('.generate-qr-btn').on('click', function() {
        var formUrl = $(this).data('form-url');
        
        // Generate QR code using a service or library
        var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(formUrl);
        
        // Create download link
        var link = document.createElement('a');
        link.href = qrUrl;
        link.download = 'qr-code.png';
        link.click();
    });
    
    // Delete form
    $('.delete-form').on('click', function() {
        var formCard = $(this).closest('.form-card');
        var formId = formCard.data('form-id');
        
        if (confirm('<?php echo esc_js(__("Are you sure you want to delete this form?", "wapower-saas")); ?>')) {
            deleteForm(formId, formCard);
        }
    });
    
    // Preview form
    $('.preview-form, #preview-form-btn').on('click', function(e) {
        e.preventDefault();
        
        var formData = gatherFormData();
        generatePreview(formData);
        $('#preview-modal').fadeIn(300);
    });
    
    // Field event handlers (using delegation)
    $(document).on('click', '.toggle-field', function() {
        var config = $(this).closest('.field-item').find('.field-config');
        config.toggleClass('active');
        
        var icon = $(this).find('.dashicons');
        if (config.hasClass('active')) {
            icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
        } else {
            icon.removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
        }
    });
    
    $(document).on('click', '.delete-field', function() {
        $(this).closest('.field-item').fadeOut(300, function() {
            $(this).remove();
        });
    });
    
    $(document).on('change', '.field-type', function() {
        var type = $(this).val();
        var fieldItem = $(this).closest('.field-item');
        var optionsRow = fieldItem.find('.options-row');
        
        // Show/hide options for select, radio, checkbox
        if (['select', 'radio', 'checkbox'].indexOf(type) !== -1) {
            optionsRow.show();
        } else {
            optionsRow.hide();
        }
        
        // Update type label
        var typeLabel = fieldItem.find('.field-type-label');
        var selectedOption = $(this).find('option:selected');
        typeLabel.text('(' + selectedOption.text() + ')');
    });
    
    $(document).on('input', '.field-label-input', function() {
        var label = $(this).val() || 'New Field';
        var fieldItem = $(this).closest('.field-item');
        fieldItem.find('.field-label').text(label);
        
        // Auto-generate field name if empty
        var nameInput = fieldItem.find('.field-name-input');
        if (!nameInput.val()) {
            var name = label.toLowerCase().replace(/[^a-z0-9]/g, '_').replace(/__+/g, '_');
            nameInput.val(name);
        }
    });
    
    // Form submission
    $('#form-builder').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        var fieldsData = gatherFieldsData();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData + '&fields_config=' + encodeURIComponent(JSON.stringify(fieldsData)) + '&action=wapower_save_qr_form',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data || '<?php echo esc_js(__("Error saving form", "wapower-saas")); ?>');
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error processing request", "wapower-saas")); ?>');
            }
        });
    });
    
    function addField() {
        var template = $('#field-template .field-item').clone();
        var html = template.prop('outerHTML');
        
        // Replace placeholders
        html = html.replace(/{index}/g, fieldIndex);
        
        var $field = $(html);
        $('#fields-container').append($field);
        
        // Focus on the label input
        $field.find('.field-label-input').focus();
        
        fieldIndex++;
    }
    
    function gatherFieldsData() {
        var fields = [];
        
        $('.field-item').each(function() {
            var $field = $(this);
            var fieldData = {
                type: $field.find('.field-type').val(),
                label: $field.find('.field-label-input').val(),
                name: $field.find('.field-name-input').val(),
                placeholder: $field.find('.field-placeholder').val(),
                required: $field.find('input[name*="[required]"]').is(':checked'),
                options: $field.find('.field-options').val()
            };
            
            if (fieldData.label && fieldData.name) {
                fields.push(fieldData);
            }
        });
        
        return fields;
    }
    
    function gatherFormData() {
        return {
            name: $('#form_name').val(),
            description: $('#form_description').val(),
            fields: gatherFieldsData()
        };
    }
    
    function generatePreview(formData) {
        var html = '<div class="preview-form">';
        html += '<h2>' + (formData.name || '<?php echo esc_js(__("Unnamed Form", "wapower-saas")); ?>') + '</h2>';
        
        if (formData.description) {
            html += '<div class="form-description">' + formData.description + '</div>';
        }
        
        formData.fields.forEach(function(field) {
            html += '<div class="preview-field">';
            html += '<label>' + field.label;
            if (field.required) {
                html += ' <span class="required">*</span>';
            }
            html += '</label>';
            
            switch (field.type) {
                case 'textarea':
                    html += '<textarea placeholder="' + (field.placeholder || '') + '"></textarea>';
                    break;
                    
                case 'select':
                    html += '<select><option value=""><?php echo esc_js(__("Select an option", "wapower-saas")); ?></option>';
                    if (field.options) {
                        field.options.split('\n').forEach(function(option) {
                            if (option.trim()) {
                                html += '<option value="' + option.trim() + '">' + option.trim() + '</option>';
                            }
                        });
                    }
                    html += '</select>';
                    break;
                    
                case 'radio':
                    html += '<div class="preview-radio-group">';
                    if (field.options) {
                        field.options.split('\n').forEach(function(option, index) {
                            if (option.trim()) {
                                html += '<div class="preview-radio-item">';
                                html += '<input type="radio" id="radio_' + field.name + '_' + index + '" name="' + field.name + '" value="' + option.trim() + '">';
                                html += '<label for="radio_' + field.name + '_' + index + '">' + option.trim() + '</label>';
                                html += '</div>';
                            }
                        });
                    }
                    html += '</div>';
                    break;
                    
                case 'checkbox':
                    html += '<div class="preview-checkbox-group">';
                    if (field.options) {
                        field.options.split('\n').forEach(function(option, index) {
                            if (option.trim()) {
                                html += '<div class="preview-checkbox-item">';
                                html += '<input type="checkbox" id="checkbox_' + field.name + '_' + index + '" name="' + field.name + '[]" value="' + option.trim() + '">';
                                html += '<label for="checkbox_' + field.name + '_' + index + '">' + option.trim() + '</label>';
                                html += '</div>';
                            }
                        });
                    }
                    html += '</div>';
                    break;
                    
                default:
                    html += '<input type="' + field.type + '" placeholder="' + (field.placeholder || '') + '">';
            }
            
            html += '</div>';
        });
        
        html += '<button type="submit" class="preview-submit"><?php echo esc_js(__("Send to WhatsApp", "wapower-saas")); ?></button>';
        html += '</div>';
        
        $('#form-preview-container').html(html);
    }
    
    function loadFormData(formId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_get_qr_form',
                form_id: formId,
                nonce: '<?php echo wp_create_nonce("wapower_qr_action"); ?>'
            },
            success: function(response) {
                if (response.success && response.data) {
                    var form = response.data;
                    
                    $('#form_id').val(form.id);
                    $('#form_name').val(form.name);
                    $('#form_description').val(form.description);
                    $('#whatsapp_message').val(form.whatsapp_message);
                    $('#whatsapp_phone').val(form.whatsapp_phone);
                    $('#success_message').val(form.success_message);
                    $('#form_is_active').prop('checked', form.is_active == 1);
                    
                    // Load fields
                    $('#fields-container').empty();
                    fieldIndex = 0;
                    
                    if (form.fields_config) {
                        var fields = JSON.parse(form.fields_config);
                        fields.forEach(function(field) {
                            addField();
                            var $field = $('.field-item').last();
                            
                            $field.find('.field-type').val(field.type).trigger('change');
                            $field.find('.field-label-input').val(field.label).trigger('input');
                            $field.find('.field-name-input').val(field.name);
                            $field.find('.field-placeholder').val(field.placeholder);
                            $field.find('.field-options').val(field.options);
                            $field.find('input[name*="[required]"]').prop('checked', field.required);
                        });
                    }
                }
            }
        });
    }
    
    function deleteForm(formId, formCard) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'wapower_delete_qr_form',
                form_id: formId,
                nonce: '<?php echo wp_create_nonce("wapower_qr_action"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    formCard.fadeOut(300, function() {
                        $(this).remove();
                        
                        // Check if no forms left
                        if ($('.form-card').length === 0) {
                            location.reload();
                        }
                    });
                } else {
                    alert(response.data || '<?php echo esc_js(__("Error deleting form", "wapower-saas")); ?>');
                }
            },
            error: function() {
                alert('<?php echo esc_js(__("Error processing request", "wapower-saas")); ?>');
            }
        });
    }
});
</script>