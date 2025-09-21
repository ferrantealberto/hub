<?php
/**
 * Public Dashboard Template
 * 
 * Public-facing dashboard for embedding via shortcode
 * Allows tenants to display their WhatsApp functionality on any page
 *
 * @package WAPowerSaaS
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get shortcode attributes
$atts = isset($atts) ? $atts : array();
$defaults = array(
    'tenant_id' => '',
    'style' => 'default',
    'show_stats' => 'true',
    'show_forms' => 'true',
    'show_contact' => 'true',
    'theme' => 'light',
    'width' => '100%',
    'height' => 'auto'
);
$atts = wp_parse_args($atts, $defaults);

// Get tenant info
$tenant_id = (int) $atts['tenant_id'];
if (!$tenant_id) {
    return '<div class="wapower-error">' . esc_html__('Tenant ID is required for the dashboard.', 'wapower-saas') . '</div>';
}

$tenant_manager = WAPower_Tenant_Manager::get_instance();
$tenant = $tenant_manager->get_tenant($tenant_id);

if (!$tenant || $tenant['status'] !== 'active') {
    return '<div class="wapower-error">' . esc_html__('Tenant not found or inactive.', 'wapower-saas') . '</div>';
}

// Get QR builder and forms
$qr_builder = WAPower_QR_Builder::get_instance();
$forms = $qr_builder->get_active_forms($tenant_id);

// Get usage stats if enabled
$usage_stats = null;
if ($atts['show_stats'] === 'true') {
    $usage_stats = $tenant_manager->get_usage_stats($tenant_id);
}

// Generate unique ID for this widget
$widget_id = 'wapower-public-' . uniqid();

// Determine theme class
$theme_class = $atts['theme'] === 'dark' ? 'wapower-theme-dark' : 'wapower-theme-light';
$style_class = 'wapower-style-' . sanitize_html_class($atts['style']);
?>

<div id="<?php echo esc_attr($widget_id); ?>" 
     class="wapower-public-dashboard <?php echo esc_attr($theme_class . ' ' . $style_class); ?>"
     style="width: <?php echo esc_attr($atts['width']); ?>; height: <?php echo esc_attr($atts['height']); ?>;">
     
    <!-- Dashboard Header -->
    <div class="wapower-public-header">
        <div class="tenant-branding">
            <h3 class="tenant-name"><?php echo esc_html($tenant['name']); ?></h3>
            <p class="tenant-description"><?php echo esc_html__('WhatsApp Communication Hub', 'wapower-saas'); ?></p>
        </div>
        <?php if ($usage_stats && $atts['show_stats'] === 'true'): ?>
        <div class="quick-stats">
            <div class="stat-item">
                <span class="stat-number"><?php echo number_format($usage_stats['messages_sent']); ?></span>
                <span class="stat-label"><?php echo esc_html__('Messages', 'wapower-saas'); ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo number_format($usage_stats['conversations_count']); ?></span>
                <span class="stat-label"><?php echo esc_html__('Chats', 'wapower-saas'); ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Available Forms Section -->
    <?php if ($atts['show_forms'] === 'true' && !empty($forms)): ?>
    <div class="wapower-forms-section">
        <h4><?php echo esc_html__('Contact Forms', 'wapower-saas'); ?></h4>
        <div class="forms-grid">
            <?php foreach ($forms as $form): ?>
            <div class="form-card" data-form-id="<?php echo esc_attr($form['id']); ?>">
                <div class="form-header">
                    <h5><?php echo esc_html($form['name']); ?></h5>
                    <?php if ($form['description']): ?>
                    <p class="form-description"><?php echo esc_html($form['description']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-actions">
                    <button type="button" class="wapower-btn wapower-btn-primary open-form-btn" 
                            data-form-url="<?php echo esc_attr(home_url('/qr-form/' . $form['short_url'])); ?>">
                        <span class="btn-icon">📝</span>
                        <?php echo esc_html__('Fill Form', 'wapower-saas'); ?>
                    </button>
                    <button type="button" class="wapower-btn wapower-btn-secondary show-qr-btn" 
                            data-form-url="<?php echo esc_attr(home_url('/qr-form/' . $form['short_url'])); ?>">
                        <span class="btn-icon">📱</span>
                        <?php echo esc_html__('QR Code', 'wapower-saas'); ?>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Direct Contact Section -->
    <?php if ($atts['show_contact'] === 'true'): ?>
    <div class="wapower-contact-section">
        <h4><?php echo esc_html__('Direct Contact', 'wapower-saas'); ?></h4>
        <div class="contact-options">
            <div class="contact-card whatsapp-contact">
                <div class="contact-icon">
                    <span class="icon-whatsapp">💬</span>
                </div>
                <div class="contact-content">
                    <h5><?php echo esc_html__('WhatsApp Chat', 'wapower-saas'); ?></h5>
                    <p><?php echo esc_html__('Start a conversation directly', 'wapower-saas'); ?></p>
                </div>
                <div class="contact-action">
                    <button type="button" class="wapower-btn wapower-btn-whatsapp start-chat-btn">
                        <?php echo esc_html__('Start Chat', 'wapower-saas'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Powered By -->
    <div class="wapower-footer">
        <p class="powered-by">
            <?php echo sprintf(
                esc_html__('Powered by %s', 'wapower-saas'),
                '<strong>WAPower SaaS</strong>'
            ); ?>
        </p>
    </div>
</div>

<!-- QR Code Modal -->
<div id="<?php echo esc_attr($widget_id); ?>-qr-modal" class="wapower-modal" style="display: none;">
    <div class="wapower-modal-content">
        <div class="wapower-modal-header">
            <h3><?php echo esc_html__('Scan QR Code', 'wapower-saas'); ?></h3>
            <button type="button" class="wapower-modal-close">&times;</button>
        </div>
        <div class="wapower-modal-body">
            <div class="qr-container">
                <div id="qr-code-display"></div>
                <p class="qr-instructions">
                    <?php echo esc_html__('Scan this QR code with your phone to access the form directly.', 'wapower-saas'); ?>
                </p>
            </div>
        </div>
        <div class="wapower-modal-footer">
            <button type="button" class="wapower-btn wapower-btn-secondary wapower-modal-close">
                <?php echo esc_html__('Close', 'wapower-saas'); ?>
            </button>
            <button type="button" class="wapower-btn wapower-btn-primary download-qr-btn">
                <?php echo esc_html__('Download QR', 'wapower-saas'); ?>
            </button>
        </div>
    </div>
</div>

<!-- Chat Modal -->
<div id="<?php echo esc_attr($widget_id); ?>-chat-modal" class="wapower-modal" style="display: none;">
    <div class="wapower-modal-content">
        <div class="wapower-modal-header">
            <h3><?php echo esc_html__('Start WhatsApp Chat', 'wapower-saas'); ?></h3>
            <button type="button" class="wapower-modal-close">&times;</button>
        </div>
        <div class="wapower-modal-body">
            <form id="quick-chat-form" class="wapower-chat-form">
                <div class="form-row">
                    <label for="chat-message"><?php echo esc_html__('Your Message:', 'wapower-saas'); ?></label>
                    <textarea id="chat-message" name="message" rows="4" 
                              placeholder="<?php echo esc_attr__('Type your message here...', 'wapower-saas'); ?>" 
                              class="wapower-input" required></textarea>
                </div>
                <div class="form-row">
                    <label for="chat-name"><?php echo esc_html__('Your Name (optional):', 'wapower-saas'); ?></label>
                    <input type="text" id="chat-name" name="name" 
                           placeholder="<?php echo esc_attr__('Enter your name', 'wapower-saas'); ?>" 
                           class="wapower-input">
                </div>
            </form>
        </div>
        <div class="wapower-modal-footer">
            <button type="button" class="wapower-btn wapower-btn-secondary wapower-modal-close">
                <?php echo esc_html__('Cancel', 'wapower-saas'); ?>
            </button>
            <button type="button" class="wapower-btn wapower-btn-whatsapp send-chat-btn">
                <?php echo esc_html__('Send to WhatsApp', 'wapower-saas'); ?>
            </button>
        </div>
    </div>
</div>

<style>
/* Public Dashboard Styles */
.wapower-public-dashboard {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    margin: 20px 0;
    border: 1px solid #e1e5e9;
}

.wapower-theme-dark .wapower-public-dashboard {
    background: #1a1a1a;
    color: #e1e5e9;
    border-color: #333;
}

.wapower-public-header {
    background: linear-gradient(135deg, #25d366 0%, #128c7e 100%);
    color: white;
    padding: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.tenant-branding h3 {
    margin: 0 0 5px 0;
    font-size: 24px;
    font-weight: 700;
}

.tenant-description {
    margin: 0;
    opacity: 0.9;
    font-size: 14px;
}

.quick-stats {
    display: flex;
    gap: 30px;
}

.stat-item {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 28px;
    font-weight: 700;
    line-height: 1;
    margin-bottom: 4px;
}

.stat-label {
    font-size: 12px;
    opacity: 0.9;
    text-transform: uppercase;
    font-weight: 500;
    letter-spacing: 0.5px;
}

.wapower-forms-section,
.wapower-contact-section {
    padding: 25px;
    border-bottom: 1px solid #f0f0f0;
}

.wapower-theme-dark .wapower-forms-section,
.wapower-theme-dark .wapower-contact-section {
    border-bottom-color: #333;
}

.wapower-forms-section:last-of-type,
.wapower-contact-section:last-of-type {
    border-bottom: none;
}

.wapower-forms-section h4,
.wapower-contact-section h4 {
    margin: 0 0 20px 0;
    font-size: 18px;
    font-weight: 600;
    color: #333;
}

.wapower-theme-dark .wapower-forms-section h4,
.wapower-theme-dark .wapower-contact-section h4 {
    color: #e1e5e9;
}

.forms-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
}

.form-card {
    border: 2px solid #f0f0f0;
    border-radius: 10px;
    padding: 20px;
    background: #fafafa;
    transition: all 0.3s ease;
}

.wapower-theme-dark .form-card {
    background: #2a2a2a;
    border-color: #444;
}

.form-card:hover {
    border-color: #25d366;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(37, 211, 102, 0.15);
}

.form-header h5 {
    margin: 0 0 8px 0;
    font-size: 16px;
    font-weight: 600;
    color: #333;
}

.wapower-theme-dark .form-header h5 {
    color: #e1e5e9;
}

.form-description {
    margin: 0 0 15px 0;
    font-size: 13px;
    color: #666;
    line-height: 1.4;
}

.wapower-theme-dark .form-description {
    color: #aaa;
}

.form-actions {
    display: flex;
    gap: 10px;
}

.wapower-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s ease;
    flex: 1;
    justify-content: center;
}

.wapower-btn-primary {
    background: #25d366;
    color: white;
}

.wapower-btn-primary:hover {
    background: #1da851;
    transform: translateY(-1px);
}

.wapower-btn-secondary {
    background: transparent;
    color: #25d366;
    border: 2px solid #25d366;
}

.wapower-btn-secondary:hover {
    background: #25d366;
    color: white;
}

.wapower-btn-whatsapp {
    background: #25d366;
    color: white;
}

.wapower-btn-whatsapp:hover {
    background: #1da851;
}

.btn-icon {
    font-size: 16px;
}

.contact-options {
    display: grid;
    gap: 15px;
}

.contact-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    border: 2px solid #f0f0f0;
    border-radius: 10px;
    background: #fafafa;
    transition: all 0.3s ease;
}

.wapower-theme-dark .contact-card {
    background: #2a2a2a;
    border-color: #444;
}

.contact-card:hover {
    border-color: #25d366;
    transform: translateY(-1px);
}

.contact-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #25d366, #128c7e);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.contact-content {
    flex: 1;
}

.contact-content h5 {
    margin: 0 0 4px 0;
    font-size: 16px;
    font-weight: 600;
    color: #333;
}

.wapower-theme-dark .contact-content h5 {
    color: #e1e5e9;
}

.contact-content p {
    margin: 0;
    font-size: 13px;
    color: #666;
}

.wapower-theme-dark .contact-content p {
    color: #aaa;
}

.wapower-footer {
    padding: 15px 25px;
    background: #f8f9fa;
    text-align: center;
}

.wapower-theme-dark .wapower-footer {
    background: #0f0f0f;
}

.powered-by {
    margin: 0;
    font-size: 12px;
    color: #666;
}

.wapower-theme-dark .powered-by {
    color: #aaa;
}

/* Modal Styles */
.wapower-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.wapower-modal-content {
    background: white;
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.wapower-theme-dark .wapower-modal-content {
    background: #1a1a1a;
    color: #e1e5e9;
}

.wapower-modal-header {
    padding: 20px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.wapower-theme-dark .wapower-modal-header {
    border-bottom-color: #333;
}

.wapower-modal-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.wapower-modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.3s ease;
}

.wapower-modal-close:hover {
    background: #f0f0f0;
    color: #333;
}

.wapower-theme-dark .wapower-modal-close:hover {
    background: #333;
    color: #e1e5e9;
}

.wapower-modal-body {
    padding: 20px;
}

.wapower-modal-footer {
    padding: 20px;
    border-top: 1px solid #f0f0f0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.wapower-theme-dark .wapower-modal-footer {
    border-top-color: #333;
}

.qr-container {
    text-align: center;
}

#qr-code-display {
    margin-bottom: 15px;
    display: flex;
    justify-content: center;
}

.qr-instructions {
    margin: 0;
    font-size: 14px;
    color: #666;
}

.wapower-theme-dark .qr-instructions {
    color: #aaa;
}

.wapower-chat-form .form-row {
    margin-bottom: 20px;
}

.wapower-chat-form label {
    display: block;
    font-weight: 600;
    margin-bottom: 5px;
    color: #333;
}

.wapower-theme-dark .wapower-chat-form label {
    color: #e1e5e9;
}

.wapower-input {
    width: 100%;
    padding: 12px;
    border: 2px solid #f0f0f0;
    border-radius: 6px;
    font-size: 14px;
    font-family: inherit;
    transition: border-color 0.3s ease;
    box-sizing: border-box;
}

.wapower-theme-dark .wapower-input {
    background: #2a2a2a;
    border-color: #444;
    color: #e1e5e9;
}

.wapower-input:focus {
    outline: none;
    border-color: #25d366;
}

textarea.wapower-input {
    resize: vertical;
    min-height: 100px;
}

/* Compact Style */
.wapower-style-compact .wapower-public-header {
    padding: 15px 20px;
}

.wapower-style-compact .wapower-forms-section,
.wapower-style-compact .wapower-contact-section {
    padding: 15px 20px;
}

.wapower-style-compact .form-card {
    padding: 15px;
}

.wapower-style-compact .contact-card {
    padding: 15px;
}

/* Minimal Style */
.wapower-style-minimal {
    box-shadow: none;
    border: 1px solid #e1e5e9;
}

.wapower-style-minimal .wapower-public-header {
    background: #f8f9fa;
    color: #333;
}

.wapower-theme-dark.wapower-style-minimal .wapower-public-header {
    background: #2a2a2a;
    color: #e1e5e9;
}

/* Responsive Design */
@media (max-width: 768px) {
    .wapower-public-header {
        flex-direction: column;
        text-align: center;
    }
    
    .quick-stats {
        justify-content: center;
    }
    
    .forms-grid {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .contact-card {
        flex-direction: column;
        text-align: center;
    }
    
    .wapower-modal-content {
        width: 95%;
        margin: 10px;
    }
}

@media (max-width: 480px) {
    .wapower-forms-section,
    .wapower-contact-section {
        padding: 15px;
    }
    
    .wapower-public-header {
        padding: 20px 15px;
    }
    
    .tenant-branding h3 {
        font-size: 20px;
    }
    
    .stat-number {
        font-size: 24px;
    }
}
</style>

<script>
(function() {
    'use strict';
    
    const widgetId = '<?php echo esc_js($widget_id); ?>';
    const widget = document.getElementById(widgetId);
    
    if (!widget) return;
    
    // Modal functionality
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }
    
    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }
    
    // QR Code functionality
    widget.addEventListener('click', function(e) {
        if (e.target.classList.contains('show-qr-btn')) {
            const formUrl = e.target.getAttribute('data-form-url');
            if (formUrl) {
                generateQRCode(formUrl);
                openModal(widgetId + '-qr-modal');
            }
        }
        
        if (e.target.classList.contains('open-form-btn')) {
            const formUrl = e.target.getAttribute('data-form-url');
            if (formUrl) {
                window.open(formUrl, '_blank');
            }
        }
        
        if (e.target.classList.contains('start-chat-btn')) {
            openModal(widgetId + '-chat-modal');
        }
        
        if (e.target.classList.contains('wapower-modal-close')) {
            const modal = e.target.closest('.wapower-modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }
        
        if (e.target.classList.contains('send-chat-btn')) {
            sendWhatsAppMessage();
        }
        
        if (e.target.classList.contains('download-qr-btn')) {
            downloadQRCode();
        }
    });
    
    // Close modal on backdrop click
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('wapower-modal')) {
            e.target.style.display = 'none';
            document.body.style.overflow = '';
        }
    });
    
    // Close modal on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModals = document.querySelectorAll('.wapower-modal[style*="flex"]');
            openModals.forEach(modal => {
                modal.style.display = 'none';
            });
            document.body.style.overflow = '';
        }
    });
    
    function generateQRCode(url) {
        const qrContainer = document.getElementById('qr-code-display');
        if (!qrContainer) return;
        
        // Clear previous QR code
        qrContainer.innerHTML = '';
        
        // Generate QR code using QR Server API
        const qrSize = 200;
        const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=${qrSize}x${qrSize}&data=${encodeURIComponent(url)}`;
        
        const img = document.createElement('img');
        img.src = qrUrl;
        img.alt = 'QR Code';
        img.style.maxWidth = '200px';
        img.style.height = 'auto';
        
        qrContainer.appendChild(img);
        
        // Store URL for download
        qrContainer.setAttribute('data-qr-url', qrUrl);
    }
    
    function downloadQRCode() {
        const qrContainer = document.getElementById('qr-code-display');
        const qrUrl = qrContainer ? qrContainer.getAttribute('data-qr-url') : null;
        
        if (qrUrl) {
            const link = document.createElement('a');
            link.href = qrUrl;
            link.download = 'qr-code.png';
            link.target = '_blank';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }
    
    function sendWhatsAppMessage() {
        const messageInput = document.getElementById('chat-message');
        const nameInput = document.getElementById('chat-name');
        
        if (!messageInput) return;
        
        const message = messageInput.value.trim();
        if (!message) {
            alert('<?php echo esc_js(__("Please enter a message", "wapower-saas")); ?>');
            return;
        }
        
        const name = nameInput ? nameInput.value.trim() : '';
        let finalMessage = message;
        
        if (name) {
            finalMessage = `Hi, I'm ${name}. ${message}`;
        }
        
        // Get WhatsApp phone number from tenant settings
        // For now, we'll use a generic WhatsApp URL
        const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(finalMessage)}`;
        
        // Open WhatsApp
        window.open(whatsappUrl, '_blank');
        
        // Close modal
        closeModal(widgetId + '-chat-modal');
        
        // Reset form
        messageInput.value = '';
        if (nameInput) nameInput.value = '';
    }
    
    // Auto-resize for embedded content
    function autoResize() {
        if (window.parent !== window) {
            // We're in an iframe
            const height = widget.offsetHeight;
            window.parent.postMessage({
                type: 'wapower-resize',
                height: height,
                widgetId: widgetId
            }, '*');
        }
    }
    
    // Call auto-resize on load and when content changes
    if (typeof ResizeObserver !== 'undefined') {
        const resizeObserver = new ResizeObserver(autoResize);
        resizeObserver.observe(widget);
    } else {
        // Fallback for older browsers
        window.addEventListener('load', autoResize);
        window.addEventListener('resize', autoResize);
    }
    
    // Initial auto-resize
    setTimeout(autoResize, 100);
})();
</script>

<?php
// Add widget-specific inline styles if custom styles are provided
if (!empty($atts['custom_css'])) {
    echo '<style>' . wp_strip_all_tags($atts['custom_css']) . '</style>';
}
?>