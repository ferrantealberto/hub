<?php
/**
 * Classe per il QR Code Builder
 * Basata su WAsender_Form_Builder da wasender-multi
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_QR_Builder {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_QR_Builder
     */
    private static $instance = null;
    
    /**
     * Campi API disponibili
     *
     * @var array
     */
    private $api_fields = array();
    
    /**
     * Tipi di campo supportati
     *
     * @var array
     */
    private $field_types = array();
    
    /**
     * Libreria di icone
     *
     * @var array
     */
    private $icon_library = array();
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_QR_Builder
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Alias per compatibilità
     *
     * @return WAPower_QR_Builder
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        
        // Registra gli endpoint AJAX
        add_action('wp_ajax_wapower_save_form', array($this, 'ajax_save_form'));
        add_action('wp_ajax_wapower_load_form', array($this, 'ajax_load_form'));
        add_action('wp_ajax_wapower_delete_form', array($this, 'ajax_delete_form'));
        add_action('wp_ajax_wapower_duplicate_form', array($this, 'ajax_duplicate_form'));
        add_action('wp_ajax_wapower_get_form_preview', array($this, 'ajax_get_form_preview'));
        add_action('wp_ajax_nopriv_wapower_get_form_preview', array($this, 'ajax_get_form_preview'));
        
        // QR Generation endpoints
        add_action('wp_ajax_wapower_generate_qr_hash', array($this, 'ajax_generate_qr_hash'));
        add_action('wp_ajax_nopriv_wapower_generate_qr_hash', array($this, 'ajax_generate_qr_hash'));
        add_action('wp_ajax_wapower_qr_direct_send', array($this, 'ajax_qr_direct_send'));
        add_action('wp_ajax_nopriv_wapower_qr_direct_send', array($this, 'ajax_qr_direct_send'));
        add_action('wp_ajax_wapower_check_api_status', array($this, 'ajax_check_api_status'));
        add_action('wp_ajax_nopriv_wapower_check_api_status', array($this, 'ajax_check_api_status'));
        
        // Shortcodes
        add_shortcode('wapower_qr_form', array($this, 'render_qr_form'));
        add_shortcode('wapower_qr_simple', array($this, 'render_qr_simple'));
    }
    
    /**
     * Inizializzazione
     */
    public function init() {
        $this->init_api_fields();
        $this->init_field_types();
        $this->init_icon_library();
        
        // Crea i form di default se non esistono
        $this->maybe_create_default_forms();
    }
    
    /**
     * Inizializza i campi API
     */
    private function init_api_fields() {
        $this->api_fields = array(
            'to' => array(
                'label' => 'Numero destinatario',
                'type' => 'tel',
                'required' => true,
                'description' => 'Numero WhatsApp del destinatario',
                'icon' => '📱'
            ),
            'text' => array(
                'label' => 'Messaggio',
                'type' => 'textarea',
                'required' => true,
                'description' => 'Testo del messaggio da inviare',
                'icon' => '💬'
            ),
            'media_url' => array(
                'label' => 'URL Media',
                'type' => 'url',
                'required' => false,
                'description' => 'URL del file media (immagine, video, audio)',
                'icon' => '📸'
            ),
            'caption' => array(
                'label' => 'Didascalia',
                'type' => 'text',
                'required' => false,
                'description' => 'Didascalia per il media',
                'icon' => '📝'
            ),
            'location' => array(
                'label' => 'Posizione',
                'type' => 'location',
                'required' => false,
                'description' => 'Coordinate geografiche (lat,lng)',
                'icon' => '📍'
            ),
            'contact' => array(
                'label' => 'Contatto',
                'type' => 'contact',
                'required' => false,
                'description' => 'Informazioni di contatto',
                'icon' => '👤'
            ),
            'buttons' => array(
                'label' => 'Bottoni',
                'type' => 'json',
                'required' => false,
                'description' => 'Array di bottoni interattivi',
                'icon' => '🔘'
            ),
            'list' => array(
                'label' => 'Lista',
                'type' => 'json',
                'required' => false,
                'description' => 'Lista interattiva con opzioni',
                'icon' => '📋'
            ),
            'template_name' => array(
                'label' => 'Nome Template',
                'type' => 'text',
                'required' => false,
                'description' => 'Nome del template WhatsApp',
                'icon' => '📄'
            ),
            'template_params' => array(
                'label' => 'Parametri Template',
                'type' => 'json',
                'required' => false,
                'description' => 'Parametri del template',
                'icon' => '⚙️'
            ),
            'delay' => array(
                'label' => 'Ritardo (secondi)',
                'type' => 'number',
                'required' => false,
                'description' => 'Ritardo prima dell\'invio',
                'icon' => '⏰'
            ),
            'webhook_url' => array(
                'label' => 'Webhook URL',
                'type' => 'url',
                'required' => false,
                'description' => 'URL per notifiche webhook',
                'icon' => '🔗'
            ),
            'campaign_id' => array(
                'label' => 'ID Campagna',
                'type' => 'text',
                'required' => false,
                'description' => 'Identificativo della campagna',
                'icon' => '🎯'
            ),
            'schedule_time' => array(
                'label' => 'Ora Programmata',
                'type' => 'datetime-local',
                'required' => false,
                'description' => 'Data e ora per l\'invio programmato',
                'icon' => '📅'
            )
        );
    }
    
    /**
     * Inizializza i tipi di campo
     */
    private function init_field_types() {
        $this->field_types = array(
            'text' => 'Testo',
            'textarea' => 'Area di testo',
            'tel' => 'Telefono',
            'email' => 'Email',
            'url' => 'URL',
            'number' => 'Numero',
            'date' => 'Data',
            'time' => 'Ora',
            'datetime-local' => 'Data e Ora',
            'select' => 'Lista a discesa',
            'radio' => 'Opzioni radio',
            'checkbox' => 'Checkbox',
            'file' => 'File',
            'color' => 'Colore',
            'range' => 'Slider',
            'hidden' => 'Campo nascosto',
            'location' => 'Posizione GPS',
            'contact' => 'Contatto',
            'buttons' => 'Bottoni',
            'list' => 'Lista',
            'json' => 'JSON'
        );
    }
    
    /**
     * Inizializza la libreria di icone
     */
    private function init_icon_library() {
        $this->icon_library = array(
            'comunicazione' => array('📱', '💬', '📞', '✉️', '📧', '💌', '📮', '📪', '📫', '📬'),
            'social' => array('👥', '👤', '🤝', '💼', '🏢', '🌐', '📊', '📈', '📉', '⭐'),
            'tecnologia' => array('💻', '🖥️', '⌨️', '🖱️', '💾', '💿', '📀', '🔌', '🔋', '📡'),
            'documenti' => array('📄', '📃', '📑', '📋', '📝', '📊', '📈', '📉', '📰', '🗞️'),
            'tempo' => array('⏰', '⏱️', '⏲️', '🕐', '📅', '📆', '🗓️', '⌛', '⏳', '🔄'),
            'posizione' => array('📍', '🗺️', '🌍', '🌎', '🌏', '🏠', '🏢', '🏪', '🏬', '🏭'),
            'pagamento' => array('💰', '💳', '💸', '💵', '💴', '💶', '💷', '🏦', '💎', '🔒'),
            'vario' => array('🎯', '🔗', '⚙️', '🛠️', '🔧', '🔨', '⚡', '🔥', '💡', '🎨')
        );
    }
    
    /**
     * Crea i form di default se non esistono
     */
    private function maybe_create_default_forms() {
        global $wpdb;
        
        // Verifica se esistono già form
        $count = $wpdb->get_var("SELECT COUNT(*) FROM " . WAPOWER_FORMS_TABLE);
        
        if ($count == 0) {
            $this->insert_default_forms();
        }
    }
    
    /**
     * Inserisce i form di default
     */
    private function insert_default_forms() {
        $default_forms = array(
            array(
                'tenant_id' => 0, // Form globali
                'name' => 'Form Completo',
                'slug' => 'form-completo',
                'form_config' => array(
                    'fields' => array(
                        array(
                            'name' => 'to',
                            'label' => 'Numero WhatsApp',
                            'type' => 'tel',
                            'required' => true,
                            'placeholder' => '+39 123 456 7890',
                            'icon' => '📱'
                        ),
                        array(
                            'name' => 'text',
                            'label' => 'Il tuo messaggio',
                            'type' => 'textarea',
                            'required' => true,
                            'placeholder' => 'Scrivi qui il tuo messaggio...',
                            'icon' => '💬'
                        ),
                        array(
                            'name' => 'name',
                            'label' => 'Nome completo',
                            'type' => 'text',
                            'required' => false,
                            'placeholder' => 'Mario Rossi',
                            'icon' => '👤'
                        ),
                        array(
                            'name' => 'email',
                            'label' => 'Email (opzionale)',
                            'type' => 'email',
                            'required' => false,
                            'placeholder' => 'mario@email.com',
                            'icon' => '✉️'
                        )
                    )
                ),
                'form_settings' => array(
                    'title' => 'Contattaci su WhatsApp',
                    'description' => 'Compila il form e ti contatteremo subito su WhatsApp',
                    'button_text' => 'Invia Messaggio',
                    'success_message' => 'Messaggio inviato! Ti contatteremo a breve.',
                    'show_qr' => true,
                    'qr_title' => 'Scansiona il QR Code',
                    'qr_description' => 'Inquadra il codice con la fotocamera per aprire WhatsApp'
                )
            ),
            array(
                'tenant_id' => 0, // Form globali
                'name' => 'Form Semplice',
                'slug' => 'form-semplice',
                'form_config' => array(
                    'fields' => array(
                        array(
                            'name' => 'to',
                            'label' => 'Numero di telefono',
                            'type' => 'tel',
                            'required' => true,
                            'placeholder' => '+39 123 456 7890',
                            'icon' => '📱'
                        ),
                        array(
                            'name' => 'text',
                            'label' => 'Messaggio',
                            'type' => 'textarea',
                            'required' => true,
                            'placeholder' => 'Ciao! Sono interessato ai vostri servizi...',
                            'icon' => '💬'
                        )
                    )
                ),
                'form_settings' => array(
                    'title' => 'Contatto Rapido',
                    'description' => 'Inviaci un messaggio diretto su WhatsApp',
                    'button_text' => 'Contattaci',
                    'success_message' => 'Perfetto! A breve riceverai il QR Code.',
                    'show_qr' => true,
                    'qr_title' => 'Il tuo QR Code',
                    'qr_description' => 'Scansiona per aprire WhatsApp con il tuo messaggio'
                )
            )
        );
        
        foreach ($default_forms as $form_data) {
            $this->save_form(0, $form_data); // Tenant ID 0 per form globali
        }
    }
    
    /**
     * Enqueue degli script pubblici
     */
    public function enqueue_public_scripts() {
        // QR Code library
        wp_enqueue_script(
            'qrious',
            'https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js',
            array(),
            '4.0.2',
            true
        );
        
        // Script pubblico per i form QR
        wp_enqueue_script(
            'wapower-public',
            WAPowerSaaS::get_plugin_url('assets/js/wapower-public.js'),
            array('jquery', 'qrious'),
            WAPOWER_VERSION,
            true
        );
        
        // Style pubblico
        wp_enqueue_style(
            'wapower-public',
            WAPowerSaaS::get_plugin_url('assets/css/wapower-public.css'),
            array(),
            WAPOWER_VERSION
        );
        
        // Localizza le variabili per JavaScript
        wp_localize_script('wapower-public', 'wapower_public', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wapower_public_nonce'),
            'messages' => array(
                'generating_qr' => 'Generazione QR Code in corso...',
                'qr_ready' => 'QR Code pronto!',
                'error_occurred' => 'Si è verificato un errore. Riprova.',
                'fill_required' => 'Compila tutti i campi obbligatori',
                'invalid_phone' => 'Numero di telefono non valido'
            )
        ));
    }
    
    /**
     * AJAX: Salva un form
     */
    public function ajax_save_form() {
        check_ajax_referer('wapower_form_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $tenant_id = intval($_POST['tenant_id']);
        $form_data = array(
            'name' => sanitize_text_field($_POST['name']),
            'slug' => sanitize_title($_POST['slug']),
            'form_config' => $_POST['form_config'], // Sarà validato nella save_form
            'form_settings' => $_POST['form_settings'],
            'is_active' => isset($_POST['is_active']) ? intval($_POST['is_active']) : 1
        );
        
        if (isset($_POST['form_id']) && $_POST['form_id']) {
            $result = $this->update_form($_POST['form_id'], $form_data);
        } else {
            $result = $this->save_form($tenant_id, $form_data);
        }
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array('form_id' => $result));
        }
    }
    
    /**
     * AJAX: Carica un form
     */
    public function ajax_load_form() {
        check_ajax_referer('wapower_form_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $form_id = intval($_POST['form_id']);
        $form = $this->get_form($form_id);
        
        if (!$form) {
            wp_send_json_error('Form non trovato');
        }
        
        wp_send_json_success($form);
    }
    
    /**
     * AJAX: Elimina un form
     */
    public function ajax_delete_form() {
        check_ajax_referer('wapower_form_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $form_id = intval($_POST['form_id']);
        $result = $this->delete_form($form_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success();
        }
    }
    
    /**
     * AJAX: Duplica un form
     */
    public function ajax_duplicate_form() {
        check_ajax_referer('wapower_form_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $form_id = intval($_POST['form_id']);
        $result = $this->duplicate_form($form_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array('new_form_id' => $result));
        }
    }
    
    /**
     * AJAX: Ottieni anteprima form
     */
    public function ajax_get_form_preview() {
        $form_id = intval($_GET['form_id']);
        $form = $this->get_form($form_id);
        
        if (!$form) {
            wp_send_json_error('Form non trovato');
        }
        
        $html = $this->render_form_html($form);
        wp_send_json_success(array('html' => $html));
    }
    
    /**
     * AJAX: Genera QR Code Hash
     */
    public function ajax_generate_qr_hash() {
        check_ajax_referer('wapower_public_nonce', 'nonce');
        
        $tenant_id = intval($_POST['tenant_id']);
        $form_data = $_POST['form_data'];
        
        // Verifica che il tenant esista
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant($tenant_id);
        
        if (!$tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        // Verifica i limiti del piano
        $plan_manager = WAPower_Plan_Manager::getInstance();
        if ($plan_manager->check_plan_limit($tenant_id, 'qr_codes_per_month')) {
            wp_send_json_error('Limite mensile QR Code raggiunto');
        }
        
        $result = $this->generate_qr_code($tenant, $form_data);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success($result);
        }
    }
    
    /**
     * AJAX: Invio diretto
     */
    public function ajax_qr_direct_send() {
        check_ajax_referer('wapower_public_nonce', 'nonce');
        
        $tenant_id = intval($_POST['tenant_id']);
        $phone = sanitize_text_field($_POST['phone']);
        $message = sanitize_textarea_field($_POST['message']);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant($tenant_id);
        
        if (!$tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $api_handler = WAPower_API_Handler::getInstance();
        $result = $api_handler->send_message($tenant, $phone, $message);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            // Log dell'invio
            $this->log_qr_action($tenant_id, null, $phone, $message, 'direct');
            wp_send_json_success($result);
        }
    }
    
    /**
     * AJAX: Verifica stato API
     */
    public function ajax_check_api_status() {
        $tenant_id = intval($_POST['tenant_id']);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant($tenant_id);
        
        if (!$tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $api_handler = WAPower_API_Handler::getInstance();
        $result = $api_handler->check_api_status($tenant);
        
        wp_send_json($result);
    }
    
    /**
     * Salva un form nel database
     *
     * @param int $tenant_id ID del tenant
     * @param array $form_data Dati del form
     * @return int|WP_Error ID del form salvato o errore
     */
    public function save_form($tenant_id, $form_data) {
        global $wpdb;
        
        // Validazione
        if (empty($form_data['name'])) {
            return new WP_Error('missing_name', 'Il nome del form è obbligatorio');
        }
        
        if (empty($form_data['slug'])) {
            $form_data['slug'] = sanitize_title($form_data['name']);
        }
        
        // Verifica unicità slug per il tenant
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM " . WAPOWER_FORMS_TABLE . " WHERE tenant_id = %d AND slug = %s",
            $tenant_id, $form_data['slug']
        ));
        
        if ($existing) {
            return new WP_Error('duplicate_slug', 'Questo slug è già in uso per questo tenant');
        }
        
        $insert_data = array(
            'tenant_id' => $tenant_id,
            'name' => sanitize_text_field($form_data['name']),
            'slug' => sanitize_title($form_data['slug']),
            'form_config' => wp_json_encode($form_data['form_config']),
            'form_settings' => wp_json_encode(isset($form_data['form_settings']) ? $form_data['form_settings'] : array()),
            'form_style' => isset($form_data['form_style']) ? $form_data['form_style'] : '',
            'is_active' => isset($form_data['is_active']) ? intval($form_data['is_active']) : 1,
            'created_by' => get_current_user_id()
        );
        
        $result = $wpdb->insert(WAPOWER_FORMS_TABLE, $insert_data);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante il salvataggio del form');
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Aggiorna un form esistente
     *
     * @param int $form_id ID del form
     * @param array $form_data Nuovi dati
     * @return bool|WP_Error True se successo
     */
    public function update_form($form_id, $form_data) {
        global $wpdb;
        
        $update_data = array();
        
        if (isset($form_data['name'])) {
            $update_data['name'] = sanitize_text_field($form_data['name']);
        }
        
        if (isset($form_data['form_config'])) {
            $update_data['form_config'] = wp_json_encode($form_data['form_config']);
        }
        
        if (isset($form_data['form_settings'])) {
            $update_data['form_settings'] = wp_json_encode($form_data['form_settings']);
        }
        
        if (isset($form_data['is_active'])) {
            $update_data['is_active'] = intval($form_data['is_active']);
        }
        
        $result = $wpdb->update(
            WAPOWER_FORMS_TABLE,
            $update_data,
            array('id' => $form_id),
            null,
            array('%d')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante l\'aggiornamento del form');
        }
        
        return true;
    }
    
    /**
     * Elimina un form
     *
     * @param int $form_id ID del form
     * @return bool|WP_Error True se successo
     */
    public function delete_form($form_id) {
        global $wpdb;
        
        $result = $wpdb->delete(WAPOWER_FORMS_TABLE, array('id' => $form_id), array('%d'));
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante l\'eliminazione del form');
        }
        
        return true;
    }
    
    /**
     * Duplica un form
     *
     * @param int $form_id ID del form da duplicare
     * @return int|WP_Error ID del nuovo form o errore
     */
    public function duplicate_form($form_id) {
        $form = $this->get_form($form_id);
        
        if (!$form) {
            return new WP_Error('form_not_found', 'Form non trovato');
        }
        
        $new_data = array(
            'name' => $form->name . ' (Copia)',
            'slug' => $form->slug . '-copy-' . time(),
            'form_config' => WAPowerSaaS::robust_json_decode($form->form_config, true),
            'form_settings' => WAPowerSaaS::robust_json_decode($form->form_settings, true),
            'form_style' => $form->form_style
        );
        
        return $this->save_form($form->tenant_id, $new_data);
    }
    
    /**
     * Ottiene un form per ID
     *
     * @param int $form_id ID del form
     * @return object|null
     */
    public function get_form($form_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_FORMS_TABLE . " WHERE id = %d",
            $form_id
        ));
    }
    
    /**
     * Ottiene tutti i form per un tenant
     *
     * @param int $tenant_id ID del tenant
     * @return array
     */
    public function get_forms_by_tenant($tenant_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_FORMS_TABLE . " WHERE tenant_id = %d ORDER BY created_at DESC",
            $tenant_id
        ));
    }
    
    /**
     * Genera un QR Code
     *
     * @param object $tenant Oggetto tenant
     * @param array $form_data Dati del form
     * @return array|WP_Error Dati del QR o errore
     */
    public function generate_qr_code($tenant, $form_data) {
        // Costruisci l'URL WhatsApp
        $phone = sanitize_text_field($form_data['to']);
        $message = sanitize_textarea_field($form_data['text']);
        
        // Rimuovi caratteri non numerici dal telefono
        $clean_phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Costruisci URL WhatsApp
        $whatsapp_url = "https://wa.me/{$clean_phone}?text=" . urlencode($message);
        
        // Crea short URL se disponibile
        $short_url = $this->create_short_url($whatsapp_url, $tenant->id);
        
        // Log dell'azione
        $this->log_qr_action($tenant->id, null, $phone, $message, 'qr');
        
        // Registra utilizzo
        WAPower_Tenant_Manager::getInstance()->log_usage($tenant->id, 'qr_codes_generated', 1);
        
        return array(
            'qr_url' => $short_url ?: $whatsapp_url,
            'whatsapp_url' => $whatsapp_url,
            'short_url' => $short_url,
            'phone' => $clean_phone,
            'message' => $message
        );
    }
    
    /**
     * Crea un short URL
     *
     * @param string $long_url URL lungo
     * @param int $tenant_id ID del tenant
     * @return string|null Short URL o null se fallisce
     */
    private function create_short_url($long_url, $tenant_id) {
        // Genera un codice unico
        $custom_code = 'wp' . $tenant_id . '_' . substr(md5($long_url . time()), 0, 6);
        
        // Verifica se esiste plugin BetterLinks per integrazione
        if (function_exists('betterlinks')) {
            // Integrazione con BetterLinks
            global $wpdb;
            
            $betterlinks_table = $wpdb->prefix . 'betterlinks';
            
            // Verifica se la tabella esiste
            if ($wpdb->get_var("SHOW TABLES LIKE '$betterlinks_table'") === $betterlinks_table) {
                $result = $wpdb->insert(
                    $betterlinks_table,
                    array(
                        'short_url' => $custom_code,
                        'target_url' => $long_url,
                        'title' => 'WAPower QR - Tenant ' . $tenant_id,
                        'created_at' => current_time('mysql')
                    )
                );
                
                if ($result) {
                    return home_url('/' . $custom_code);
                }
            }
        }
        
        // Fallback: usa sistema interno
        $internal_redirects = get_option('wapower_internal_redirects', array());
        
        // Mantieni solo gli ultimi 500 redirect per evitare sovraccarico
        if (count($internal_redirects) >= 500) {
            $internal_redirects = array_slice($internal_redirects, -450, null, true);
        }
        
        $internal_redirects[$custom_code] = array(
            'url' => $long_url,
            'created' => time(),
            'tenant_id' => $tenant_id
        );
        
        update_option('wapower_internal_redirects', $internal_redirects);
        
        return home_url('/wapower-redirect/' . $custom_code);
    }
    
    /**
     * Log di un'azione QR
     *
     * @param int $tenant_id ID del tenant
     * @param int $form_id ID del form (opzionale)
     * @param string $phone Numero di telefono
     * @param string $message Messaggio
     * @param string $method Metodo ('qr', 'direct', 'api')
     */
    private function log_qr_action($tenant_id, $form_id, $phone, $message, $method) {
        global $wpdb;
        
        $wpdb->insert(
            WAPOWER_QR_LOGS_TABLE,
            array(
                'tenant_id' => $tenant_id,
                'form_id' => $form_id,
                'phone_number' => $phone,
                'message_text' => $message,
                'qr_generated' => ($method === 'qr') ? 1 : 0,
                'message_sent' => ($method === 'direct') ? 1 : 0,
                'send_method' => $method,
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '',
                'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''
            )
        );
    }
    
    /**
     * Shortcode per form QR completo
     *
     * @param array $atts Attributi dello shortcode
     * @return string HTML del form
     */
    public function render_qr_form($atts) {
        $atts = shortcode_atts(array(
            'id' => '',
            'tenant_id' => '',
            'style' => 'default'
        ), $atts);
        
        if (empty($atts['id']) || empty($atts['tenant_id'])) {
            return '<p>Errore: ID form o tenant non specificato</p>';
        }
        
        $form = $this->get_form($atts['id']);
        
        if (!$form || $form->tenant_id != $atts['tenant_id']) {
            return '<p>Form non trovato o non autorizzato</p>';
        }
        
        return $this->render_form_html($form);
    }
    
    /**
     * Shortcode per form QR semplice
     *
     * @param array $atts Attributi dello shortcode
     * @return string HTML del form
     */
    public function render_qr_simple($atts) {
        $atts = shortcode_atts(array(
            'tenant_id' => '',
            'phone' => '',
            'message' => 'Ciao! Sono interessato ai vostri servizi.',
            'button_text' => 'Contattaci su WhatsApp'
        ), $atts);
        
        if (empty($atts['tenant_id'])) {
            return '<p>Errore: Tenant ID non specificato</p>';
        }
        
        ob_start();
        ?>
        <div class="wapower-simple-form" data-tenant-id="<?php echo esc_attr($atts['tenant_id']); ?>">
            <form class="wapower-qr-form">
                <input type="hidden" name="tenant_id" value="<?php echo esc_attr($atts['tenant_id']); ?>">
                <div class="form-group">
                    <label for="phone">Numero WhatsApp:</label>
                    <input type="tel" name="to" id="phone" required 
                           value="<?php echo esc_attr($atts['phone']); ?>"
                           placeholder="+39 123 456 7890">
                </div>
                <div class="form-group">
                    <label for="message">Messaggio:</label>
                    <textarea name="text" id="message" required 
                              placeholder="Il tuo messaggio..."><?php echo esc_textarea($atts['message']); ?></textarea>
                </div>
                <button type="submit"><?php echo esc_html($atts['button_text']); ?></button>
            </form>
            <div class="wapower-qr-result"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Renderizza l'HTML di un form
     *
     * @param object $form Oggetto form
     * @return string HTML del form
     */
    private function render_form_html($form) {
        $config = WAPowerSaaS::robust_json_decode($form->form_config, true, array());
        $settings = WAPowerSaaS::robust_json_decode($form->form_settings, true, array());
        
        ob_start();
        ?>
        <div class="wapower-form-container" data-form-id="<?php echo esc_attr($form->id); ?>" 
             data-tenant-id="<?php echo esc_attr($form->tenant_id); ?>">
            
            <?php if (!empty($settings['title'])): ?>
                <h3 class="wapower-form-title"><?php echo esc_html($settings['title']); ?></h3>
            <?php endif; ?>
            
            <?php if (!empty($settings['description'])): ?>
                <p class="wapower-form-description"><?php echo esc_html($settings['description']); ?></p>
            <?php endif; ?>
            
            <form class="wapower-qr-form">
                <input type="hidden" name="tenant_id" value="<?php echo esc_attr($form->tenant_id); ?>">
                <input type="hidden" name="form_id" value="<?php echo esc_attr($form->id); ?>">
                
                <?php if (isset($config['fields']) && is_array($config['fields'])): ?>
                    <?php foreach ($config['fields'] as $field): ?>
                        <div class="form-group">
                            <?php if (!empty($field['icon'])): ?>
                                <span class="field-icon"><?php echo $field['icon']; ?></span>
                            <?php endif; ?>
                            
                            <label for="<?php echo esc_attr($field['name']); ?>">
                                <?php echo esc_html($field['label']); ?>
                                <?php if (!empty($field['required'])): ?>
                                    <span class="required">*</span>
                                <?php endif; ?>
                            </label>
                            
                            <?php
                            $field_type = $field['type'];
                            $field_name = $field['name'];
                            $field_id = $field['name'];
                            $required = !empty($field['required']) ? 'required' : '';
                            $placeholder = !empty($field['placeholder']) ? $field['placeholder'] : '';
                            
                            switch ($field_type):
                                case 'textarea': ?>
                                    <textarea name="<?php echo esc_attr($field_name); ?>" 
                                              id="<?php echo esc_attr($field_id); ?>" 
                                              <?php echo $required; ?>
                                              placeholder="<?php echo esc_attr($placeholder); ?>"></textarea>
                                    <?php break;
                                
                                case 'select': ?>
                                    <select name="<?php echo esc_attr($field_name); ?>" 
                                            id="<?php echo esc_attr($field_id); ?>" 
                                            <?php echo $required; ?>>
                                        <?php if (isset($field['options']) && is_array($field['options'])): ?>
                                            <?php foreach ($field['options'] as $option): ?>
                                                <option value="<?php echo esc_attr($option['value']); ?>">
                                                    <?php echo esc_html($option['label']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                    <?php break;
                                
                                default: ?>
                                    <input type="<?php echo esc_attr($field_type); ?>" 
                                           name="<?php echo esc_attr($field_name); ?>" 
                                           id="<?php echo esc_attr($field_id); ?>" 
                                           <?php echo $required; ?>
                                           placeholder="<?php echo esc_attr($placeholder); ?>">
                                    <?php break;
                            endswitch; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <button type="submit" class="wapower-submit-btn">
                    <?php echo esc_html(!empty($settings['button_text']) ? $settings['button_text'] : 'Genera QR Code'); ?>
                </button>
            </form>
            
            <div class="wapower-qr-result"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Ottiene i campi API
     *
     * @return array
     */
    public function get_api_fields() {
        return $this->api_fields;
    }
    
    /**
     * Ottiene i tipi di campo
     *
     * @return array
     */
    public function get_field_types() {
        return $this->field_types;
    }
    
    /**
     * Ottiene la libreria di icone
     *
     * @return array
     */
    public function get_icon_library() {
        return $this->icon_library;
    }
}