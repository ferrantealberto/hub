<?php
/**
 * Classe per la dashboard tenant unificata
 * Basata su WA_Tenant_Dashboard_Working da wa-dashboard-final-FUNZIONANTE
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_Tenant_Dashboard {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_Tenant_Dashboard
     */
    private static $instance = null;
    
    /**
     * Tenant corrente per l'utente loggato
     *
     * @var object|null
     */
    private $current_tenant = null;
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_Tenant_Dashboard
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
     * @return WAPower_Tenant_Dashboard
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_tenant_scripts'));
        
        // Menu admin per i tenant (solo se l'utente ha un tenant associato)
        add_action('admin_menu', array($this, 'add_tenant_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // AJAX endpoints per la dashboard tenant
        add_action('wp_ajax_wapower_get_tenant_dashboard_data', array($this, 'ajax_get_dashboard_data'));
        add_action('wp_ajax_wapower_save_responder_commands', array($this, 'ajax_save_responder_commands'));
        add_action('wp_ajax_wapower_save_responder_settings', array($this, 'ajax_save_responder_settings'));
        add_action('wp_ajax_wapower_save_qr_form_fields', array($this, 'ajax_save_qr_form_fields'));
        add_action('wp_ajax_wapower_test_api_connection', array($this, 'ajax_test_api_connection'));
        add_action('wp_ajax_wapower_send_test_message', array($this, 'ajax_send_test_message'));
        add_action('wp_ajax_wapower_get_tenant_stats', array($this, 'ajax_get_tenant_stats'));
        add_action('wp_ajax_wapower_get_usage_data', array($this, 'ajax_get_usage_data'));
        
        // Shortcode per la dashboard pubblica
        add_shortcode('wapower_tenant_dashboard', array($this, 'render_public_dashboard'));
    }
    
    /**
     * Inizializzazione
     */
    public function init() {
        // Carica il tenant per l'utente corrente se loggato
        if (is_user_logged_in()) {
            $this->load_current_tenant();
        }
    }
    
    /**
     * Carica il tenant associato all'utente corrente
     */
    private function load_current_tenant() {
        $user_id = get_current_user_id();
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $this->current_tenant = $tenant_manager->get_tenant_by_user($user_id);
    }
    
    /**
     * Aggiunge il menu admin per i tenant
     */
    public function add_tenant_menu() {
        // Solo se l'utente ha un tenant associato
        if (!$this->current_tenant) {
            return;
        }
        
        // Verifica che il tenant sia attivo
        if ($this->current_tenant->status !== 'active') {
            return;
        }
        
        $capability = 'read'; // Capacità minima per gli utenti registrati
        
        // Menu principale
        add_menu_page(
            'Area WhatsApp',
            'Area WhatsApp',
            $capability,
            'wapower-tenant',
            array($this, 'render_tenant_dashboard'),
            'dashicons-whatsapp',
            25
        );
        
        // Sottomenu Dashboard
        add_submenu_page(
            'wapower-tenant',
            'Dashboard WhatsApp',
            'Dashboard',
            $capability,
            'wapower-tenant',
            array($this, 'render_tenant_dashboard')
        );
        
        // Sottomenu Risponditore
        add_submenu_page(
            'wapower-tenant',
            'Risponditore Automatico',
            'Risponditore',
            $capability,
            'wapower-responder',
            array($this, 'render_responder_page')
        );
        
        // Sottomenu QR Builder
        add_submenu_page(
            'wapower-tenant',
            'QR Code Builder',
            'QR Builder',
            $capability,
            'wapower-qr-builder',
            array($this, 'render_qr_builder_page')
        );
        
        // Sottomenu Statistiche
        add_submenu_page(
            'wapower-tenant',
            'Statistiche',
            'Statistiche',
            $capability,
            'wapower-tenant-stats',
            array($this, 'render_tenant_stats_page')
        );
    }
    
    /**
     * Enqueue script per area admin
     */
    public function enqueue_admin_scripts($hook) {
        // Solo nelle pagine del tenant
        if (strpos($hook, 'wapower-tenant') === false && strpos($hook, 'wapower-responder') === false && strpos($hook, 'wapower-qr-builder') === false) {
            return;
        }
        
        // Solo se l'utente ha un tenant
        if (!$this->current_tenant) {
            return;
        }
        
        // CSS tenant dashboard
        wp_enqueue_style(
            'wapower-tenant-dashboard',
            WAPowerSaaS::get_plugin_url('assets/css/tenant-dashboard.css'),
            array(),
            WAPOWER_VERSION
        );
        
        // JavaScript tenant dashboard
        wp_enqueue_script(
            'wapower-tenant-dashboard',
            WAPowerSaaS::get_plugin_url('assets/js/tenant-dashboard.js'),
            array('jquery', 'wp-util'),
            WAPOWER_VERSION,
            true
        );
        
        // Chart.js per le statistiche
        wp_enqueue_script(
            'chart-js',
            'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js',
            array(),
            '3.9.1',
            true
        );
        
        // Localizza le variabili JavaScript
        wp_localize_script('wapower-tenant-dashboard', 'wapower_tenant', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wapower_tenant_nonce'),
            'tenant_id' => $this->current_tenant->id,
            'tenant_name' => $this->current_tenant->name,
            'strings' => array(
                'error_occurred' => 'Si è verificato un errore. Riprova.',
                'success_saved' => 'Salvato con successo!',
                'loading' => 'Caricamento...',
                'confirm_action' => 'Sei sicuro di voler procedere?',
                'api_connected' => 'API connessa correttamente',
                'api_error' => 'Errore di connessione API',
                'test_sent' => 'Messaggio di test inviato!',
                'command_added' => 'Comando aggiunto',
                'command_removed' => 'Comando rimosso'
            )
        ));
    }
    
    /**
     * Enqueue script per area pubblica
     */
    public function enqueue_tenant_scripts() {
        // Solo se necessario (es. su pagine con shortcode)
        if (!is_page() && !is_single()) {
            return;
        }
        
        global $post;
        if (!$post || !has_shortcode($post->post_content, 'wapower_tenant_dashboard')) {
            return;
        }
        
        // CSS pubblico
        wp_enqueue_style(
            'wapower-tenant-public',
            WAPowerSaaS::get_plugin_url('assets/css/tenant-public.css'),
            array(),
            WAPOWER_VERSION
        );
        
        // JavaScript pubblico
        wp_enqueue_script(
            'wapower-tenant-public',
            WAPowerSaaS::get_plugin_url('assets/js/tenant-public.js'),
            array('jquery'),
            WAPOWER_VERSION,
            true
        );
    }
    
    /**
     * Renderizza la dashboard tenant principale
     */
    public function render_tenant_dashboard() {
        if (!$this->current_tenant) {
            $this->render_no_tenant_message();
            return;
        }
        
        include WAPowerSaaS::get_plugin_path('templates/tenant/dashboard.php');
    }
    
    /**
     * Renderizza la pagina del risponditore
     */
    public function render_responder_page() {
        if (!$this->current_tenant) {
            $this->render_no_tenant_message();
            return;
        }
        
        include WAPowerSaaS::get_plugin_path('templates/tenant/responder.php');
    }
    
    /**
     * Renderizza la pagina del QR Builder
     */
    public function render_qr_builder_page() {
        if (!$this->current_tenant) {
            $this->render_no_tenant_message();
            return;
        }
        
        include WAPowerSaaS::get_plugin_path('templates/tenant/qr-builder.php');
    }
    
    /**
     * Renderizza la pagina delle statistiche tenant
     */
    public function render_tenant_stats_page() {
        if (!$this->current_tenant) {
            $this->render_no_tenant_message();
            return;
        }
        
        include WAPowerSaaS::get_plugin_path('templates/tenant/stats.php');
    }
    
    /**
     * Renderizza messaggio per utenti senza tenant
     */
    private function render_no_tenant_message() {
        echo '<div class="wrap">';
        echo '<h1>Area WhatsApp</h1>';
        echo '<div class="notice notice-warning">';
        echo '<p><strong>Accesso Negato:</strong> Non hai un tenant WhatsApp associato al tuo account.</p>';
        echo '<p>Contatta l\'amministratore per richiedere l\'accesso ai servizi WhatsApp.</p>';
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * AJAX: Ottiene dati dashboard
     */
    public function ajax_get_dashboard_data() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        // Ottieni statistiche di base
        global $wpdb;
        
        $today_stats = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE tenant_id = %d AND date = CURDATE()",
            $this->current_tenant->id
        ));
        
        $monthly_stats = $wpdb->get_row($wpdb->prepare(
            "SELECT 
                SUM(messages_sent) as total_messages_sent,
                SUM(messages_received) as total_messages_received,
                SUM(qr_codes_generated) as total_qr_codes,
                SUM(auto_responses) as total_auto_responses
             FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE tenant_id = %d AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
            $this->current_tenant->id
        ));
        
        // Ottieni info piano
        $plan_manager = WAPower_Plan_Manager::getInstance();
        $plan = $plan_manager->get_plan($this->current_tenant->plan_id);
        
        // Ottieni conversazioni recenti
        $recent_conversations = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_CONVERSATIONS_TABLE . " 
             WHERE tenant_id = %d 
             ORDER BY updated_at DESC 
             LIMIT 5",
            $this->current_tenant->id
        ));
        
        // Stato API
        $api_handler = WAPower_API_Handler::getInstance();
        $api_status = $api_handler->check_api_status($this->current_tenant);
        
        wp_send_json_success(array(
            'tenant' => array(
                'id' => $this->current_tenant->id,
                'name' => $this->current_tenant->name,
                'status' => $this->current_tenant->status
            ),
            'stats' => array(
                'today' => array(
                    'messages_sent' => $today_stats ? intval($today_stats->messages_sent) : 0,
                    'messages_received' => $today_stats ? intval($today_stats->messages_received) : 0,
                    'qr_codes_generated' => $today_stats ? intval($today_stats->qr_codes_generated) : 0,
                    'auto_responses' => $today_stats ? intval($today_stats->auto_responses) : 0
                ),
                'monthly' => array(
                    'messages_sent' => $monthly_stats ? intval($monthly_stats->total_messages_sent) : 0,
                    'messages_received' => $monthly_stats ? intval($monthly_stats->total_messages_received) : 0,
                    'qr_codes_generated' => $monthly_stats ? intval($monthly_stats->total_qr_codes) : 0,
                    'auto_responses' => $monthly_stats ? intval($monthly_stats->total_auto_responses) : 0
                )
            ),
            'plan' => $plan,
            'recent_conversations' => $recent_conversations,
            'api_status' => $api_status
        ));
    }
    
    /**
     * AJAX: Salva comandi risponditore
     */
    public function ajax_save_responder_commands() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $commands = $_POST['commands'];
        
        if (!is_array($commands)) {
            wp_send_json_error('Formato comandi non valido');
        }
        
        // Valida e sanitizza i comandi
        $sanitized_commands = array();
        foreach ($commands as $command) {
            if (empty($command['keyword']) || empty($command['response'])) {
                continue;
            }
            
            $sanitized_commands[] = array(
                'keyword' => sanitize_text_field($command['keyword']),
                'response' => sanitize_textarea_field($command['response'])
            );
        }
        
        // Aggiorna le impostazioni del tenant
        $current_settings = WAPowerSaaS::robust_json_decode($this->current_tenant->settings, true, array());
        
        if (!isset($current_settings['responder'])) {
            $current_settings['responder'] = array();
        }
        
        $current_settings['responder']['custom_commands'] = $sanitized_commands;
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $result = $tenant_manager->update_tenant($this->current_tenant->id, array(
            'settings' => $current_settings
        ));
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'message' => 'Comandi salvati con successo',
                'commands_count' => count($sanitized_commands)
            ));
        }
    }
    
    /**
     * AJAX: Salva impostazioni risponditore
     */
    public function ajax_save_responder_settings() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $settings = array(
            'enabled' => isset($_POST['enabled']) && $_POST['enabled'] === '1',
            'frequency' => sanitize_text_field($_POST['frequency']),
            'message_count' => intval($_POST['message_count']),
            'default_response' => sanitize_textarea_field($_POST['default_response'])
        );
        
        // Aggiorna le impostazioni del tenant
        $current_settings = WAPowerSaaS::robust_json_decode($this->current_tenant->settings, true, array());
        
        if (!isset($current_settings['responder'])) {
            $current_settings['responder'] = array();
        }
        
        $current_settings['responder'] = array_merge($current_settings['responder'], $settings);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $result = $tenant_manager->update_tenant($this->current_tenant->id, array(
            'settings' => $current_settings
        ));
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'message' => 'Impostazioni salvate con successo'
            ));
        }
    }
    
    /**
     * AJAX: Salva campi form QR
     */
    public function ajax_save_qr_form_fields() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $form_fields = $_POST['form_fields'];
        
        if (!is_array($form_fields)) {
            wp_send_json_error('Formato campi non valido');
        }
        
        // Valida e sanitizza i campi
        $qr_builder = WAPower_QR_Builder::getInstance();
        $available_types = $qr_builder->get_field_types();
        
        $sanitized_fields = array();
        foreach ($form_fields as $field) {
            if (empty($field['name']) || empty($field['type']) || !isset($available_types[$field['type']])) {
                continue;
            }
            
            $sanitized_fields[] = array(
                'name' => sanitize_text_field($field['name']),
                'type' => sanitize_text_field($field['type']),
                'label' => sanitize_text_field($field['label']),
                'required' => !empty($field['required']),
                'placeholder' => sanitize_text_field($field['placeholder']),
                'icon' => sanitize_text_field($field['icon'])
            );
        }
        
        // Aggiorna le impostazioni del tenant
        $current_settings = WAPowerSaaS::robust_json_decode($this->current_tenant->settings, true, array());
        
        if (!isset($current_settings['qr_builder'])) {
            $current_settings['qr_builder'] = array();
        }
        
        $current_settings['qr_builder']['default_form'] = array(
            'fields' => $sanitized_fields
        );
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $result = $tenant_manager->update_tenant($this->current_tenant->id, array(
            'settings' => $current_settings
        ));
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'message' => 'Campi form salvati con successo',
                'fields_count' => count($sanitized_fields)
            ));
        }
    }
    
    /**
     * AJAX: Testa connessione API
     */
    public function ajax_test_api_connection() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $api_handler = WAPower_API_Handler::getInstance();
        $result = $api_handler->check_api_status($this->current_tenant);
        
        wp_send_json($result);
    }
    
    /**
     * AJAX: Invia messaggio di test
     */
    public function ajax_send_test_message() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $test_phone = sanitize_text_field($_POST['test_phone']);
        
        if (empty($test_phone)) {
            wp_send_json_error('Numero di telefono richiesto');
        }
        
        $api_handler = WAPower_API_Handler::getInstance();
        $result = $api_handler->send_test_message($this->current_tenant, $test_phone);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'message' => 'Messaggio di test inviato con successo',
                'api_response' => $result
            ));
        }
    }
    
    /**
     * AJAX: Ottiene statistiche tenant
     */
    public function ajax_get_tenant_stats() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        $days = isset($_POST['days']) ? intval($_POST['days']) : 30;
        
        $api_handler = WAPower_API_Handler::getInstance();
        $stats = $api_handler->get_api_stats($this->current_tenant->id, $days);
        
        wp_send_json_success($stats);
    }
    
    /**
     * AJAX: Ottiene dati di utilizzo
     */
    public function ajax_get_usage_data() {
        check_ajax_referer('wapower_tenant_nonce', 'nonce');
        
        if (!$this->current_tenant) {
            wp_send_json_error('Tenant non valido');
        }
        
        global $wpdb;
        
        $usage_data = $wpdb->get_results($wpdb->prepare(
            "SELECT date, messages_sent, messages_received, qr_codes_generated, auto_responses, api_calls 
             FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE tenant_id = %d AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             ORDER BY date ASC",
            $this->current_tenant->id
        ));
        
        // Ottieni i limiti del piano
        $plan_manager = WAPower_Plan_Manager::getInstance();
        $plan = $plan_manager->get_plan($this->current_tenant->plan_id);
        $limits = array();
        
        if ($plan) {
            $plan_limits = WAPowerSaaS::robust_json_decode($plan->limits, true, array());
            $limits = $plan_limits;
        }
        
        wp_send_json_success(array(
            'usage_data' => $usage_data,
            'plan_limits' => $limits
        ));
    }
    
    /**
     * Shortcode per dashboard pubblica
     *
     * @param array $atts Attributi shortcode
     * @return string HTML della dashboard
     */
    public function render_public_dashboard($atts) {
        $atts = shortcode_atts(array(
            'tenant_id' => '',
            'style' => 'default'
        ), $atts);
        
        if (empty($atts['tenant_id'])) {
            return '<p>Errore: Tenant ID richiesto</p>';
        }
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant($atts['tenant_id']);
        
        if (!$tenant || $tenant->status !== 'active') {
            return '<p>Tenant non trovato o non attivo</p>';
        }
        
        ob_start();
        include WAPowerSaaS::get_plugin_path('templates/tenant/public-dashboard.php');
        return ob_get_clean();
    }
    
    /**
     * Ottiene il tenant corrente
     *
     * @return object|null
     */
    public function get_current_tenant() {
        return $this->current_tenant;
    }
}