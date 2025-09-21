<?php
/**
 * Public QR Form Template
 * 
 * Public form accessible via QR code or short URL
 * Processes form submissions and sends to WhatsApp
 *
 * @package WAPowerSaaS
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get form from query vars
$form_id = get_query_var('wapower_form_id');
if (!$form_id) {
    wp_die(__('Form not found.', 'wapower-saas'));
}

// Get QR builder instance and form data
$qr_builder = WAPower_QR_Builder::get_instance();
$form = $qr_builder->get_public_form($form_id);

if (!$form || !$form['is_active']) {
    wp_die(__('Form not found or inactive.', 'wapower-saas'));
}

// Get tenant info
$tenant_manager = WAPower_Tenant_Manager::get_instance();
$tenant = $tenant_manager->get_tenant($form['tenant_id']);

if (!$tenant || $tenant['status'] !== 'active') {
    wp_die(__('Form not available.', 'wapower-saas'));
}

// Parse form fields
$fields_config = json_decode($form['fields_config'], true);
if (!$fields_config) {
    wp_die(__('Form configuration error.', 'wapower-saas'));
}

// Handle form submission
$submitted = false;
$submission_success = false;
$error_message = '';

if ($_POST && wp_verify_nonce($_POST['wapower_form_nonce'], 'wapower_form_submit_' . $form['id'])) {
    $submission_data = array();
    $validation_errors = array();
    
    // Validate and collect form data
    foreach ($fields_config as $field) {
        $field_name = $field['name'];
        $field_value = '';
        
        if (isset($_POST[$field_name])) {
            if (is_array($_POST[$field_name])) {
                $field_value = implode(', ', array_map('sanitize_text_field', $_POST[$field_name]));
            } else {
                $field_value = sanitize_text_field($_POST[$field_name]);
            }
        }
        
        // Check required fields
        if (!empty($field['required']) && empty($field_value)) {
            $validation_errors[] = sprintf(__('Field "%s" is required.', 'wapower-saas'), $field['label']);
        }
        
        // Validate email fields
        if ($field['type'] === 'email' && !empty($field_value) && !is_email($field_value)) {
            $validation_errors[] = sprintf(__('Field "%s" must be a valid email address.', 'wapower-saas'), $field['label']);
        }
        
        // Validate URL fields
        if ($field['type'] === 'url' && !empty($field_value) && !filter_var($field_value, FILTER_VALIDATE_URL)) {
            $validation_errors[] = sprintf(__('Field "%s" must be a valid URL.', 'wapower-saas'), $field['label']);
        }
        
        $submission_data[$field_name] = array(
            'label' => $field['label'],
            'value' => $field_value
        );
    }
    
    if (empty($validation_errors)) {
        // Process successful submission
        $result = $qr_builder->process_form_submission($form['id'], $submission_data);
        
        if ($result['success']) {
            $submitted = true;
            $submission_success = true;
        } else {
            $error_message = $result['message'] ?: __('Error processing form submission.', 'wapower-saas');
        }
    } else {
        $error_message = implode('<br>', $validation_errors);
    }
    
    $submitted = true;
}

// Get page title
$page_title = $form['name'] ?: __('Contact Form', 'wapower-saas');
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($page_title . ' - ' . get_bloginfo('name')); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💬</text></svg>">
    
    <!-- Open Graph meta tags -->
    <meta property="og:title" content="<?php echo esc_attr($page_title); ?>">
    <meta property="og:description" content="<?php echo esc_attr($form['description'] ?: __('Fill out this form to get in touch via WhatsApp', 'wapower-saas')); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo esc_url(get_permalink()); ?>">
    
    <!-- Twitter Card meta tags -->
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?php echo esc_attr($page_title); ?>">
    <meta name="twitter:description" content="<?php echo esc_attr($form['description'] ?: __('Fill out this form to get in touch via WhatsApp', 'wapower-saas')); ?>">
    
    <?php wp_head(); ?>
</head>

<body class="wapower-qr-form-page">
    <div class="wapower-form-container">
        <?php if ($submission_success): ?>
        <!-- Success Message -->
        <div class="wapower-success-container">
            <div class="success-icon">
                <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
            </div>
            <h1><?php echo esc_html__('Thank You!', 'wapower-saas'); ?></h1>
            <div class="success-message">
                <?php 
                $success_msg = $form['success_message'] ?: __('Your message has been sent successfully! We\'ll get back to you via WhatsApp soon.', 'wapower-saas');
                echo wp_kses_post(wpautop($success_msg));
                ?>
            </div>
            <div class="success-actions">
                <button type="button" class="wapower-btn wapower-btn-primary" onclick="window.close();">
                    <?php echo esc_html__('Close', 'wapower-saas'); ?>
                </button>
                <button type="button" class="wapower-btn wapower-btn-secondary" onclick="location.reload();">
                    <?php echo esc_html__('Submit Another', 'wapower-saas'); ?>
                </button>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Form -->
        <div class="wapower-form-wrapper">
            <div class="form-header">
                <div class="tenant-branding">
                    <h1><?php echo esc_html($form['name']); ?></h1>
                    <?php if ($form['description']): ?>
                    <p class="form-description"><?php echo esc_html($form['description']); ?></p>
                    <?php endif; ?>
                    <div class="powered-by">
                        <?php echo sprintf(
                            esc_html__('Powered by %s', 'wapower-saas'),
                            '<strong>' . esc_html($tenant['name']) . '</strong>'
                        ); ?>
                    </div>
                </div>
                <div class="whatsapp-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.51 3.488"/>
                    </svg>
                </div>
            </div>

            <?php if ($submitted && !$submission_success): ?>
            <div class="wapower-error-message">
                <div class="error-icon">⚠️</div>
                <div class="error-text"><?php echo wp_kses_post($error_message); ?></div>
            </div>
            <?php endif; ?>

            <form method="post" class="wapower-qr-form" novalidate>
                <?php wp_nonce_field('wapower_form_submit_' . $form['id'], 'wapower_form_nonce'); ?>
                
                <?php foreach ($fields_config as $field): ?>
                <div class="form-field">
                    <label for="field_<?php echo esc_attr($field['name']); ?>">
                        <?php echo esc_html($field['label']); ?>
                        <?php if (!empty($field['required'])): ?>
                            <span class="required">*</span>
                        <?php endif; ?>
                    </label>
                    
                    <?php
                    $field_id = 'field_' . esc_attr($field['name']);
                    $field_name = esc_attr($field['name']);
                    $field_placeholder = esc_attr($field['placeholder'] ?? '');
                    $field_required = !empty($field['required']) ? 'required' : '';
                    $field_value = isset($_POST[$field['name']]) ? esc_attr($_POST[$field['name']]) : '';
                    ?>
                    
                    <?php if ($field['type'] === 'textarea'): ?>
                        <textarea id="<?php echo $field_id; ?>" 
                                  name="<?php echo $field_name; ?>" 
                                  placeholder="<?php echo $field_placeholder; ?>"
                                  <?php echo $field_required; ?>><?php echo $field_value; ?></textarea>
                                  
                    <?php elseif ($field['type'] === 'select'): ?>
                        <select id="<?php echo $field_id; ?>" 
                                name="<?php echo $field_name; ?>" 
                                <?php echo $field_required; ?>>
                            <option value=""><?php echo esc_html__('Select an option', 'wapower-saas'); ?></option>
                            <?php if (!empty($field['options'])): ?>
                                <?php foreach (explode("\n", $field['options']) as $option): ?>
                                    <?php $option = trim($option); ?>
                                    <?php if ($option): ?>
                                        <option value="<?php echo esc_attr($option); ?>" 
                                                <?php selected($field_value, $option); ?>>
                                            <?php echo esc_html($option); ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        
                    <?php elseif ($field['type'] === 'radio'): ?>
                        <div class="radio-group">
                            <?php if (!empty($field['options'])): ?>
                                <?php foreach (explode("\n", $field['options']) as $index => $option): ?>
                                    <?php $option = trim($option); ?>
                                    <?php if ($option): ?>
                                        <label class="radio-option">
                                            <input type="radio" 
                                                   name="<?php echo $field_name; ?>" 
                                                   value="<?php echo esc_attr($option); ?>"
                                                   <?php checked($field_value, $option); ?>
                                                   <?php echo $field_required; ?>>
                                            <span class="radio-label"><?php echo esc_html($option); ?></span>
                                        </label>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                    <?php elseif ($field['type'] === 'checkbox'): ?>
                        <div class="checkbox-group">
                            <?php if (!empty($field['options'])): ?>
                                <?php 
                                $selected_values = is_array($_POST[$field['name']] ?? null) ? $_POST[$field['name']] : array();
                                ?>
                                <?php foreach (explode("\n", $field['options']) as $index => $option): ?>
                                    <?php $option = trim($option); ?>
                                    <?php if ($option): ?>
                                        <label class="checkbox-option">
                                            <input type="checkbox" 
                                                   name="<?php echo $field_name; ?>[]" 
                                                   value="<?php echo esc_attr($option); ?>"
                                                   <?php checked(in_array($option, $selected_values)); ?>>
                                            <span class="checkbox-label"><?php echo esc_html($option); ?></span>
                                        </label>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                    <?php else: ?>
                        <input type="<?php echo esc_attr($field['type']); ?>" 
                               id="<?php echo $field_id; ?>" 
                               name="<?php echo $field_name; ?>" 
                               value="<?php echo $field_value; ?>"
                               placeholder="<?php echo $field_placeholder; ?>"
                               <?php echo $field_required; ?>>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <div class="form-submit">
                    <button type="submit" class="wapower-btn wapower-btn-whatsapp">
                        <span class="btn-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.51 3.488"/>
                            </svg>
                        </span>
                        <?php echo esc_html__('Send to WhatsApp', 'wapower-saas'); ?>
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body.wapower-qr-form-page {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            line-height: 1.6;
        }

        .wapower-form-container {
            width: 100%;
            max-width: 500px;
        }

        .wapower-form-wrapper,
        .wapower-success-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, #25d366 0%, #128c7e 100%);
            color: white;
            padding: 30px 30px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .tenant-branding h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .form-description {
            margin-bottom: 12px;
            opacity: 0.9;
            font-size: 15px;
        }

        .powered-by {
            font-size: 12px;
            opacity: 0.8;
        }

        .whatsapp-icon {
            flex-shrink: 0;
            margin-left: 20px;
        }

        .whatsapp-icon svg {
            color: rgba(255, 255, 255, 0.9);
        }

        .wapower-error-message {
            background: #fee;
            border: 1px solid #fcc;
            color: #c66;
            padding: 15px 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .error-icon {
            font-size: 20px;
            flex-shrink: 0;
        }

        .wapower-qr-form {
            padding: 30px;
        }

        .form-field {
            margin-bottom: 25px;
        }

        .form-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 15px;
        }

        .required {
            color: #e74c3c;
            margin-left: 2px;
        }

        .form-field input,
        .form-field select,
        .form-field textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
        }

        .form-field input:focus,
        .form-field select:focus,
        .form-field textarea:focus {
            outline: none;
            border-color: #25d366;
            box-shadow: 0 0 0 3px rgba(37, 211, 102, 0.1);
        }

        .form-field textarea {
            resize: vertical;
            min-height: 120px;
        }

        .radio-group,
        .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .radio-option,
        .checkbox-option {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .radio-option:hover,
        .checkbox-option:hover {
            border-color: #25d366;
            background: rgba(37, 211, 102, 0.05);
        }

        .radio-option input,
        .checkbox-option input {
            width: auto;
            margin: 0;
        }

        .radio-label,
        .checkbox-label {
            flex: 1;
            font-weight: 500;
        }

        .form-submit {
            margin-top: 30px;
        }

        .wapower-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 18px 24px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .wapower-btn-whatsapp {
            background: #25d366;
            color: white;
        }

        .wapower-btn-whatsapp:hover {
            background: #1da851;
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(37, 211, 102, 0.3);
        }

        .wapower-btn-primary {
            background: #667eea;
            color: white;
        }

        .wapower-btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }

        .wapower-btn-secondary {
            background: transparent;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .wapower-btn-secondary:hover {
            background: #667eea;
            color: white;
        }

        .btn-icon svg {
            width: 20px;
            height: 20px;
        }

        /* Success Page Styles */
        .wapower-success-container {
            text-align: center;
            padding: 60px 30px;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #25d366, #128c7e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .wapower-success-container h1 {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
        }

        .success-message {
            color: #666;
            font-size: 16px;
            margin-bottom: 40px;
            line-height: 1.7;
        }

        .success-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .success-actions .wapower-btn {
            width: auto;
            min-width: 140px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body.wapower-qr-form-page {
                padding: 10px;
            }

            .form-header {
                flex-direction: column;
                text-align: center;
                padding: 25px 20px;
            }

            .whatsapp-icon {
                margin: 15px 0 0 0;
            }

            .wapower-qr-form {
                padding: 20px;
            }

            .tenant-branding h1 {
                font-size: 20px;
            }

            .success-actions {
                flex-direction: column;
            }

            .success-actions .wapower-btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .form-header {
                padding: 20px 15px;
            }

            .wapower-qr-form {
                padding: 15px;
            }

            .wapower-success-container {
                padding: 40px 15px;
            }

            .form-field input,
            .form-field select,
            .form-field textarea {
                padding: 12px;
            }

            .wapower-btn {
                padding: 15px 20px;
            }
        }

        /* Print Styles */
        @media print {
            body.wapower-qr-form-page {
                background: white;
                padding: 0;
            }

            .wapower-form-wrapper,
            .wapower-success-container {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .form-header {
                background: #f8f9fa !important;
                color: #333 !important;
            }
        }
    </style>

    <script>
        // Form validation and enhancement
        (function() {
            const form = document.querySelector('.wapower-qr-form');
            if (!form) return;

            // Real-time validation
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('blur', validateField);
                input.addEventListener('input', clearFieldError);
            });

            function validateField(e) {
                const field = e.target;
                const fieldContainer = field.closest('.form-field');
                
                // Remove existing error
                clearFieldError(e);
                
                // Check if required field is empty
                if (field.hasAttribute('required') && !field.value.trim()) {
                    showFieldError(fieldContainer, '<?php echo esc_js(__("This field is required", "wapower-saas")); ?>');
                    return false;
                }
                
                // Validate email
                if (field.type === 'email' && field.value && !isValidEmail(field.value)) {
                    showFieldError(fieldContainer, '<?php echo esc_js(__("Please enter a valid email address", "wapower-saas")); ?>');
                    return false;
                }
                
                // Validate URL
                if (field.type === 'url' && field.value && !isValidUrl(field.value)) {
                    showFieldError(fieldContainer, '<?php echo esc_js(__("Please enter a valid URL", "wapower-saas")); ?>');
                    return false;
                }
                
                return true;
            }

            function clearFieldError(e) {
                const fieldContainer = e.target.closest('.form-field');
                const existingError = fieldContainer.querySelector('.field-error');
                if (existingError) {
                    existingError.remove();
                }
                fieldContainer.classList.remove('has-error');
            }

            function showFieldError(fieldContainer, message) {
                fieldContainer.classList.add('has-error');
                const errorEl = document.createElement('div');
                errorEl.className = 'field-error';
                errorEl.textContent = message;
                errorEl.style.cssText = 'color: #e74c3c; font-size: 14px; margin-top: 5px;';
                fieldContainer.appendChild(errorEl);
            }

            function isValidEmail(email) {
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            }

            function isValidUrl(url) {
                try {
                    new URL(url);
                    return true;
                } catch {
                    return false;
                }
            }

            // Form submission
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                // Validate all fields
                inputs.forEach(input => {
                    if (!validateField({ target: input })) {
                        isValid = false;
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    
                    // Scroll to first error
                    const firstError = form.querySelector('.has-error');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });

            // Auto-resize textareas
            const textareas = form.querySelectorAll('textarea');
            textareas.forEach(textarea => {
                textarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });
            });

            // Focus management
            const firstInput = form.querySelector('input, select, textarea');
            if (firstInput) {
                setTimeout(() => firstInput.focus(), 100);
            }

            // Add CSS for field errors
            const style = document.createElement('style');
            style.textContent = `
                .form-field.has-error input,
                .form-field.has-error select,
                .form-field.has-error textarea {
                    border-color: #e74c3c;
                    box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
                }
            `;
            document.head.appendChild(style);
        })();
    </script>

    <?php wp_footer(); ?>
</body>
</html>