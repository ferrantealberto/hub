<?php
/**
 * Plugin Name: WAPower SaaS
 * Description: Sistema SaaS unificato per la gestione di WhatsApp Business API con risponditore automatico e QR Code Builder. Unisce le funzionalità di Wasenderapi Manager Pro, WhatsApp Triggers, WaSender Multi e WA Dashboard.
 * Version: 1.0.6
 * Author: Alby - WebLab Factory
 * Text Domain: wapower-saas
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// Definisci costanti del plugin
define('WAPOWER_VERSION', '1.0.6'); // Versione DEFINITIVA - Tutti errori e CSS risolti
define('WAPOWER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WAPOWER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WAPOWER_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Definisci nomi tabelle (con prefisso WordPress)
global $wpdb;
define('WAPOWER_TENANTS_TABLE', $wpdb->prefix . 'wapower_tenants');
define('WAPOWER_PLANS_TABLE', $wpdb->prefix . 'wapower_plans');
define('WAPOWER_USAGE_STATS_TABLE', $wpdb->prefix . 'wapower_usage_stats');
define('WAPOWER_CONVERSATIONS_TABLE', $wpdb->prefix . 'wapower_conversations');
define('WAPOWER_SESSIONS_TABLE', $wpdb->prefix . 'wapower_user_sessions');
define('WAPOWER_FORMS_TABLE', $wpdb->prefix . 'wapower_forms');
define('WAPOWER_QR_LOGS_TABLE', $wpdb->prefix . 'wapower_qr_logs');

// Definisci URL webhook globale
define('WAPOWER_GLOBAL_WEBHOOK_URL', home_url('/wp-json/wapower/v1/webhook'));

/**
 * Classe principale del plugin WAPower SaaS
 */
class WAPowerSaaS {
    
    /**
     * Istanza singleton del plugin
     *
     * @var WAPowerSaaS
     */
    private static $instance = null;
    
    /**
     * Restituisce l'istanza singleton del plugin
     *
     * @return WAPowerSaaS
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Costruttore privato per il pattern singleton
     */
    private function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        register_uninstall_hook(__FILE__, array(__CLASS__, 'uninstall'));
    }
    
    /**
     * Inizializza il plugin
     */
    public function init() {
        // Carica il file di traduzione
        load_plugin_textdomain('wapower-saas', false, dirname(WAPOWER_PLUGIN_BASENAME) . '/languages');
        
        // Include le classi necessarie
        $this->include_files();
        
        // Inizializza i componenti del plugin
        $this->init_components();
        
        // Registra i hook
        $this->register_hooks();
    }
    
    /**
     * Include tutti i file necessari del plugin
     */
    private function include_files() {
        // Core classes
        require_once WAPOWER_PLUGIN_DIR . 'includes/core/class-wapower-installer.php';
        require_once WAPOWER_PLUGIN_DIR . 'includes/core/class-wapower-tenant-manager.php';
        require_once WAPOWER_PLUGIN_DIR . 'includes/core/class-wapower-plan-manager.php';
        
        // Feature classes
        require_once WAPOWER_PLUGIN_DIR . 'includes/features/class-wapower-responder.php';
        require_once WAPOWER_PLUGIN_DIR . 'includes/features/class-wapower-qr-builder.php';
        
        // API classes
        require_once WAPOWER_PLUGIN_DIR . 'includes/api/class-wapower-api-handler.php';
        require_once WAPOWER_PLUGIN_DIR . 'includes/api/class-wapower-webhook-handler.php';
        
        // Admin classes
        require_once WAPOWER_PLUGIN_DIR . 'includes/admin/class-wapower-admin-dashboard.php';
        
        // Tenant classes
        require_once WAPOWER_PLUGIN_DIR . 'includes/tenant/class-wapower-tenant-dashboard.php';
        require_once WAPOWER_PLUGIN_DIR . 'includes/tenant/class-wapower-user-integration.php';
    }
    
    /**
     * Inizializza i componenti del plugin
     */
    private function init_components() {
        // Inizializza il gestore tenant
        WAPower_Tenant_Manager::getInstance();
        
        // Inizializza il gestore piani
        WAPower_Plan_Manager::getInstance();
        
        // Inizializza il risponditore
        WAPower_Responder::getInstance();
        
        // Inizializza il QR Builder
        WAPower_QR_Builder::getInstance();
        
        // Inizializza l'handler API
        WAPower_API_Handler::getInstance();
        
        // Inizializza l'handler webhook
        WAPower_Webhook_Handler::getInstance();
        
        // Inizializza le dashboard solo in admin
        if (is_admin()) {
            WAPower_Admin_Dashboard::getInstance();
        }
        
        // Inizializza la dashboard tenant per utenti autenticati
        if (is_user_logged_in()) {
            WAPower_Tenant_Dashboard::getInstance();
            WAPower_User_Integration::getInstance();
        }
    }
    
    /**
     * Registra i hook del plugin
     */
    private function register_hooks() {
        // Hook per il messaggio webhook globale
        add_action('wapower_global_webhook_message', array($this, 'process_webhook_message'), 10, 2);
        
        // Hook per i widget della dashboard tenant
        add_action('wapower_tenant_dashboard_widgets', array($this, 'load_default_widgets'), 10, 1);
    }
    
    /**
     * Processa i messaggi ricevuti dal webhook globale
     *
     * @param array $message_data Dati del messaggio
     * @param object $tenant Oggetto tenant
     */
    public function process_webhook_message($message_data, $tenant) {
        // Delega al risponditore automatico
        $responder = WAPower_Responder::getInstance();
        $responder->process_message($message_data, $tenant);
    }
    
    /**
     * Carica i widget di default nella dashboard tenant
     *
     * @param string $tenant_id ID del tenant
     */
    public function load_default_widgets($tenant_id) {
        // Widget statistiche
        do_action('wapower_tenant_widget_stats', $tenant_id);
        
        // Widget editor comandi
        do_action('wapower_tenant_widget_responder', $tenant_id);
        
        // Widget form builder QR
        do_action('wapower_tenant_widget_qr_builder', $tenant_id);
    }
    
    /**
     * Attivazione del plugin
     */
    public function activate() {
        // FIX: Inizia l'output buffering per catturare output inatteso
        ob_start();

        // Includi manualmente le classi necessarie per l'attivazione,
        // perché questo hook viene eseguito prima di 'plugins_loaded'.
        require_once WAPOWER_PLUGIN_DIR . 'includes/core/class-wapower-installer.php';
        require_once WAPOWER_PLUGIN_DIR . 'includes/core/class-wapower-plan-manager.php';

        // Esegui l'installazione delle tabelle
        WAPower_Installer::install();
        
        // Crea i piani di default
        WAPower_Plan_Manager::create_default_plans();
        
        // Flush delle regole di rewrite per gli endpoint
        flush_rewrite_rules();

        // FIX: Pulisci e ignora qualsiasi output generato
        ob_get_clean();
    }
    
    /**
     * Disattivazione del plugin
     */
    public function deactivate() {
        // Flush delle regole di rewrite
        flush_rewrite_rules();
    }
    
    /**
     * Disinstallazione del plugin
     */
    public static function uninstall() {
        // Rimuovi le tabelle del database se configurato
        if (get_option('wapower_remove_data_on_uninstall', false)) {
            // Assicurati che il file sia incluso prima di chiamare il metodo statico
            require_once WAPOWER_PLUGIN_DIR . 'includes/core/class-wapower-installer.php';
            WAPower_Installer::uninstall();
        }
    }
    
    /**
     * Funzione helper per il robust JSON decode
     * Gestisce problemi di encoding e doppio encoding JSON
     *
     * @param string $json_string Stringa JSON da decodificare
     * @param bool $associative Se restituire array associativo
     * @param mixed $default_value Valore di default in caso di errore
     * @return mixed
     */
    public static function robust_json_decode($json_string, $associative = true, $default_value = array()) {
        // Se non è una stringa, ritorna il default
        if (!is_string($json_string)) {
            return $default_value;
        }
        
        // Rimuovi eventuali BOM e spazi
        $json_string = trim($json_string);
        $json_string = preg_replace('/^\xEF\xBB\xBF/', '', $json_string);
        
        // Primo tentativo di decode
        $decoded = json_decode($json_string, $associative);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }
        
        // Secondo tentativo: rimuovi slash di escape
        $json_string = stripslashes($json_string);
        $decoded = json_decode($json_string, $associative);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }
        
        // Terzo tentativo: gestisci doppio encoding
        if (strpos($json_string, '\\"') !== false) {
            $json_string = str_replace('\\"', '"', $json_string);
            $decoded = json_decode($json_string, $associative);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }
        
        // Quarto tentativo: decodifica URL se necessario
        if (strpos($json_string, '%') !== false) {
            $json_string = urldecode($json_string);
            $decoded = json_decode($json_string, $associative);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }
        
        // Se tutti i tentativi falliscono, logga l'errore e ritorna il default
        error_log('WAPower SaaS: JSON decode failed for string: ' . substr($json_string, 0, 200));
        return $default_value;
    }
    
    /**
     * Restituisce il path completo di un file del plugin
     *
     * @param string $file Path relativo del file
     * @return string Path completo del file
     */
    public static function get_plugin_path($file = '') {
        return WAPOWER_PLUGIN_DIR . ltrim($file, '/');
    }
    
    /**
     * Restituisce l'URL completo di un file del plugin
     *
     * @param string $file Path relativo del file
     * @return string URL completo del file
     */
    public static function get_plugin_url($file = '') {
        return WAPOWER_PLUGIN_URL . ltrim($file, '/');
    }
}

// Inizializza il plugin
WAPowerSaaS::getInstance();