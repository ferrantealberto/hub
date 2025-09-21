<?php
/**
 * Classe per la dashboard amministratore SaaS
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_Admin_Dashboard {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_Admin_Dashboard
     */
    private static $instance = null;
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_Admin_Dashboard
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
     * @return WAPower_Admin_Dashboard
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // AJAX endpoints per la dashboard admin
        add_action('wp_ajax_wapower_get_dashboard_stats', array($this, 'ajax_get_dashboard_stats'));
        add_action('wp_ajax_wapower_get_recent_activities', array($this, 'ajax_get_recent_activities'));
        add_action('wp_ajax_wapower_get_tenants', array($this, 'ajax_get_tenants'));
        add_action('wp_ajax_wapower_create_tenant', array($this, 'ajax_create_tenant'));
        add_action('wp_ajax_wapower_update_tenant', array($this, 'ajax_update_tenant'));
        add_action('wp_ajax_wapower_delete_tenant', array($this, 'ajax_delete_tenant'));
        add_action('wp_ajax_wapower_get_tenant_details', array($this, 'ajax_get_tenant_details'));
        add_action('wp_ajax_wapower_get_plans', array($this, 'ajax_get_plans'));
        add_action('wp_ajax_wapower_save_plan', array($this, 'ajax_save_plan'));
        add_action('wp_ajax_wapower_delete_plan', array($this, 'ajax_delete_plan'));
        add_action('wp_ajax_wapower_test_tenant_api', array($this, 'ajax_test_tenant_api'));
    }
    
    /**
     * Aggiunge il menu amministratore
     */
    public function add_admin_menu() {
        $capability = 'manage_options';
        
        // Menu principale
        add_menu_page(
            'WAPower SaaS',
            'WAPower SaaS',
            $capability,
            'wapower-saas',
            array($this, 'render_dashboard_page'),
            'dashicons-whatsapp',
            30
        );
        
        // Sottomenu Dashboard
        add_submenu_page(
            'wapower-saas',
            'Dashboard',
            'Dashboard',
            $capability,
            'wapower-saas',
            array($this, 'render_dashboard_page')
        );
        
        // Sottomenu Tenant
        add_submenu_page(
            'wapower-saas',
            'Gestione Tenant',
            'Tenant',
            $capability,
            'wapower-tenants',
            array($this, 'render_tenants_page')
        );
        
        // Sottomenu Piani
        add_submenu_page(
            'wapower-saas',
            'Gestione Piani',
            'Piani',
            $capability,
            'wapower-plans',
            array($this, 'render_plans_page')
        );
        
        // Sottomenu Statistiche
        add_submenu_page(
            'wapower-saas',
            'Statistiche',
            'Statistiche',
            $capability,
            'wapower-stats',
            array($this, 'render_stats_page')
        );
        
        // Sottomenu Impostazioni
        add_submenu_page(
            'wapower-saas',
            'Impostazioni',
            'Impostazioni',
            $capability,
            'wapower-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * Enqueue degli script amministratore
     */
    public function enqueue_admin_scripts($hook) {
        // Lista delle pagine WAPower dove caricare gli assets (NOMI CORRETTI!)
        $wapower_pages = array(
            'toplevel_page_wapower-saas',        // Menu principale
            'wapower-saas_page_wapower-tenants', // Sottomenu Tenant  
            'wapower-saas_page_wapower-plans',   // Sottomenu Piani
            'wapower-saas_page_wapower-stats',   // Sottomenu Statistiche
            'wapower-saas_page_wapower-settings' // Sottomenu Impostazioni
        );
        
        // DEBUG: Log quale hook viene chiamato
        error_log('WAPower CSS Hook: ' . $hook);
        
        // Carica solo nelle pagine WAPower o se contiene wapower nel nome
        if (!in_array($hook, $wapower_pages) && strpos($hook, 'wapower') === false) {
            error_log('WAPower CSS: Hook non trovato, non carico CSS');
            return;
        }
        
        error_log('WAPower CSS: Carico CSS per hook ' . $hook);
        
        // CSS amministratore
        wp_enqueue_style(
            'wapower-admin',
            WAPowerSaaS::get_plugin_url('assets/css/admin-style.css'),
            array(),
            WAPOWER_VERSION
        );
        
        // JavaScript amministratore
        wp_enqueue_script(
            'wapower-admin',
            WAPowerSaaS::get_plugin_url('assets/js/admin-script.js'),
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
        wp_localize_script('wapower-admin', 'wapower_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wapower_admin_nonce'),
            'strings' => array(
                'confirm_delete' => 'Sei sicuro di voler eliminare questo elemento?',
                'error_occurred' => 'Si è verificato un errore. Riprova.',
                'success_saved' => 'Salvato con successo!',
                'loading' => 'Caricamento...'
            ),
            'webhook_url' => WAPOWER_GLOBAL_WEBHOOK_URL
        ));
    }
    
    /**
     * Registra le impostazioni del plugin
     */
    public function register_settings() {
        register_setting('wapower_settings', 'wapower_webhook_secret');
        register_setting('wapower_settings', 'wapower_default_response');
        register_setting('wapower_settings', 'wapower_logging_enabled');
        register_setting('wapower_settings', 'wapower_rate_limit_per_minute');
        register_setting('wapower_settings', 'wapower_max_sessions_per_tenant');
        register_setting('wapower_settings', 'wapower_default_tenant_id');
        register_setting('wapower_settings', 'wapower_webhook_rate_limit');
        register_setting('wapower_settings', 'wapower_api_rate_limit_delay');
    }
    
    /**
     * Renderizza la pagina dashboard principale
     */
    public function render_dashboard_page() {
        include WAPowerSaaS::get_plugin_path('templates/admin/dashboard.php');
    }
    
    /**
     * Renderizza la pagina gestione tenant
     */
    public function render_tenants_page() {
        include WAPowerSaaS::get_plugin_path('templates/admin/tenants.php');
    }
    
    /**
     * Renderizza la pagina gestione piani
     */
    public function render_plans_page() {
        include WAPowerSaaS::get_plugin_path('templates/admin/plans.php');
    }
    
    /**
     * Renderizza la pagina statistiche
     */
    public function render_stats_page() {
        include WAPowerSaaS::get_plugin_path('templates/admin/stats.php');
    }
    
    /**
     * Renderizza la pagina impostazioni
     */
    public function render_settings_page() {
        include WAPowerSaaS::get_plugin_path('templates/admin/settings.php');
    }
    
    /**
     * AJAX: Ottiene statistiche dashboard
     */
    public function ajax_get_dashboard_stats() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        global $wpdb;
        
        // Statistiche generali
        $total_tenants = $wpdb->get_var("SELECT COUNT(*) FROM " . WAPOWER_TENANTS_TABLE);
        $active_tenants = $wpdb->get_var("SELECT COUNT(*) FROM " . WAPOWER_TENANTS_TABLE . " WHERE status = 'active'");
        $total_plans = $wpdb->get_var("SELECT COUNT(*) FROM " . WAPOWER_PLANS_TABLE . " WHERE is_active = 1");
        
        // Messaggi di oggi
        $today_messages = $wpdb->get_var(
            "SELECT SUM(messages_sent + messages_received) FROM " . WAPOWER_USAGE_STATS_TABLE . " WHERE date = CURDATE()"
        );
        
        // QR Code generati oggi
        $today_qr_codes = $wpdb->get_var(
            "SELECT SUM(qr_codes_generated) FROM " . WAPOWER_USAGE_STATS_TABLE . " WHERE date = CURDATE()"
        );
        
        // Risposte automatiche di oggi
        $today_auto_responses = $wpdb->get_var(
            "SELECT SUM(auto_responses) FROM " . WAPOWER_USAGE_STATS_TABLE . " WHERE date = CURDATE()"
        );
        
        // Statistiche ultimi 7 giorni
        $weekly_stats = $wpdb->get_results(
            "SELECT date, SUM(messages_sent) as messages_sent, SUM(messages_received) as messages_received, 
                    SUM(qr_codes_generated) as qr_codes, SUM(auto_responses) as auto_responses
             FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
             GROUP BY date 
             ORDER BY date DESC"
        );
        
        // Top tenant per utilizzo
        $top_tenants = $wpdb->get_results(
            "SELECT t.name, t.slug, SUM(u.messages_sent + u.messages_received) as total_messages
             FROM " . WAPOWER_TENANTS_TABLE . " t
             LEFT JOIN " . WAPOWER_USAGE_STATS_TABLE . " u ON t.id = u.tenant_id
             WHERE u.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY t.id
             ORDER BY total_messages DESC
             LIMIT 5"
        );
        
        wp_send_json_success(array(
            'totals' => array(
                'tenants' => intval($total_tenants),
                'active_tenants' => intval($active_tenants),
                'plans' => intval($total_plans),
                'today_messages' => intval($today_messages),
                'today_qr_codes' => intval($today_qr_codes),
                'today_auto_responses' => intval($today_auto_responses)
            ),
            'weekly_stats' => $weekly_stats,
            'top_tenants' => $top_tenants
        ));
    }
    
    /**
     * AJAX: Ottiene attività recenti
     */
    public function ajax_get_recent_activities() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        global $wpdb;
        
        // Conversazioni recenti
        $recent_conversations = $wpdb->get_results(
            "SELECT c.*, t.name as tenant_name 
             FROM " . WAPOWER_CONVERSATIONS_TABLE . " c
             LEFT JOIN " . WAPOWER_TENANTS_TABLE . " t ON c.tenant_id = t.id
             ORDER BY c.updated_at DESC
             LIMIT 10"
        );
        
        // QR generati di recente
        $recent_qr = $wpdb->get_results(
            "SELECT q.*, t.name as tenant_name
             FROM " . WAPOWER_QR_LOGS_TABLE . " q
             LEFT JOIN " . WAPOWER_TENANTS_TABLE . " t ON q.tenant_id = t.id
             WHERE q.qr_generated = 1
             ORDER BY q.created_at DESC
             LIMIT 10"
        );
        
        // Tenant creati di recente
        $recent_tenants = $wpdb->get_results(
            "SELECT id, name, slug, status, created_at
             FROM " . WAPOWER_TENANTS_TABLE . "
             ORDER BY created_at DESC
             LIMIT 5"
        );
        
        wp_send_json_success(array(
            'conversations' => $recent_conversations,
            'qr_codes' => $recent_qr,
            'tenants' => $recent_tenants
        ));
    }
    
    /**
     * AJAX: Ottiene lista tenant
     */
    public function ajax_get_tenants() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 20;
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        
        $args = array(
            'limit' => $per_page,
            'offset' => ($page - 1) * $per_page
        );
        
        if ($status) {
            $args['status'] = $status;
        }
        
        // Se c'è una ricerca, usa query personalizzata
        if ($search) {
            global $wpdb;
            $search_term = '%' . $wpdb->esc_like($search) . '%';
            
            $tenants = $wpdb->get_results($wpdb->prepare(
                "SELECT t.*, p.name as plan_name, u.user_login as username
                 FROM " . WAPOWER_TENANTS_TABLE . " t
                 LEFT JOIN " . WAPOWER_PLANS_TABLE . " p ON t.plan_id = p.id
                 LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID
                 WHERE (t.name LIKE %s OR t.slug LIKE %s OR u.user_login LIKE %s)
                 " . ($status ? $wpdb->prepare("AND t.status = %s", $status) : "") . "
                 ORDER BY t.created_at DESC
                 LIMIT %d OFFSET %d",
                $search_term, $search_term, $search_term, $per_page, ($page - 1) * $per_page
            ));
            
            $total = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*)
                 FROM " . WAPOWER_TENANTS_TABLE . " t
                 LEFT JOIN {$wpdb->users} u ON t.user_id = u.ID
                 WHERE (t.name LIKE %s OR t.slug LIKE %s OR u.user_login LIKE %s)
                 " . ($status ? $wpdb->prepare("AND t.status = %s", $status) : ""),
                $search_term, $search_term, $search_term
            ));
        } else {
            $tenants = $tenant_manager->get_tenants($args);
            $total = $tenant_manager->count_tenants($args);
            
            // Aggiungi informazioni piano e utente
            global $wpdb;
            foreach ($tenants as &$tenant) {
                $plan = $wpdb->get_row($wpdb->prepare(
                    "SELECT name FROM " . WAPOWER_PLANS_TABLE . " WHERE id = %d", $tenant->plan_id
                ));
                $tenant->plan_name = $plan ? $plan->name : 'N/A';
                
                if ($tenant->user_id) {
                    $user = get_user_by('id', $tenant->user_id);
                    $tenant->username = $user ? $user->user_login : 'N/A';
                } else {
                    $tenant->username = 'N/A';
                }
            }
        }
        
        wp_send_json_success(array(
            'tenants' => $tenants,
            'total' => intval($total),
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => ceil($total / $per_page)
        ));
    }
    
    /**
     * AJAX: Crea nuovo tenant
     */
    public function ajax_create_tenant() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'slug' => sanitize_title($_POST['slug']),
            'user_id' => intval($_POST['user_id']) ?: null,
            'plan_id' => intval($_POST['plan_id']),
            'api_url' => esc_url_raw($_POST['api_url']),
            'api_token' => sanitize_text_field($_POST['api_token']),
            'status' => sanitize_text_field($_POST['status'])
        );
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $result = $tenant_manager->create_tenant($data);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'tenant_id' => $result,
                'message' => 'Tenant creato con successo'
            ));
        }
    }
    
    /**
     * AJAX: Aggiorna tenant esistente
     */
    public function ajax_update_tenant() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $tenant_id = intval($_POST['tenant_id']);
        
        $data = array();
        if (isset($_POST['name'])) $data['name'] = sanitize_text_field($_POST['name']);
        if (isset($_POST['slug'])) $data['slug'] = sanitize_title($_POST['slug']);
        if (isset($_POST['user_id'])) $data['user_id'] = intval($_POST['user_id']) ?: null;
        if (isset($_POST['plan_id'])) $data['plan_id'] = intval($_POST['plan_id']);
        if (isset($_POST['api_url'])) $data['api_url'] = esc_url_raw($_POST['api_url']);
        if (isset($_POST['api_token'])) $data['api_token'] = sanitize_text_field($_POST['api_token']);
        if (isset($_POST['status'])) $data['status'] = sanitize_text_field($_POST['status']);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $result = $tenant_manager->update_tenant($tenant_id, $data);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'message' => 'Tenant aggiornato con successo'
            ));
        }
    }
    
    /**
     * AJAX: Elimina tenant
     */
    public function ajax_delete_tenant() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $tenant_id = intval($_POST['tenant_id']);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $result = $tenant_manager->delete_tenant($tenant_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'message' => 'Tenant eliminato con successo'
            ));
        }
    }
    
    /**
     * AJAX: Ottiene dettagli tenant
     */
    public function ajax_get_tenant_details() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $tenant_id = intval($_POST['tenant_id']);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant($tenant_id);
        
        if (!$tenant) {
            wp_send_json_error('Tenant non trovato');
        }
        
        // Aggiungi statistiche di utilizzo
        global $wpdb;
        $usage_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE tenant_id = %d 
             ORDER BY date DESC 
             LIMIT 30",
            $tenant_id
        ));
        
        // Aggiungi info piano
        $plan = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_PLANS_TABLE . " WHERE id = %d", $tenant->plan_id
        ));
        
        // Aggiungi info utente
        $user = null;
        if ($tenant->user_id) {
            $user = get_user_by('id', $tenant->user_id);
        }
        
        wp_send_json_success(array(
            'tenant' => $tenant,
            'plan' => $plan,
            'user' => $user,
            'usage_stats' => $usage_stats
        ));
    }
    
    /**
     * AJAX: Ottiene lista piani
     */
    public function ajax_get_plans() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $plan_manager = WAPower_Plan_Manager::getInstance();
        $plans = $plan_manager->get_plans();
        
        // Aggiungi conteggio tenant per ogni piano
        global $wpdb;
        foreach ($plans as &$plan) {
            $plan->tenant_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM " . WAPOWER_TENANTS_TABLE . " WHERE plan_id = %d", $plan->id
            ));
        }
        
        wp_send_json_success(array('plans' => $plans));
    }
    
    /**
     * AJAX: Salva piano
     */
    public function ajax_save_plan() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'slug' => sanitize_title($_POST['slug']),
            'price' => floatval($_POST['price']),
            'currency' => sanitize_text_field($_POST['currency']),
            'billing_cycle' => sanitize_text_field($_POST['billing_cycle']),
            'is_active' => intval($_POST['is_active']),
            'sort_order' => intval($_POST['sort_order'])
        );
        
        // Gestisci limiti e features
        if (isset($_POST['limits'])) {
            $data['limits'] = $_POST['limits']; // Sarà validato nel plan manager
        }
        
        if (isset($_POST['features'])) {
            $data['features'] = $_POST['features']; // Sarà validato nel plan manager
        }
        
        $plan_manager = WAPower_Plan_Manager::getInstance();
        
        if (isset($_POST['plan_id']) && $_POST['plan_id']) {
            $result = $plan_manager->update_plan($_POST['plan_id'], $data);
        } else {
            $result = $plan_manager->create_plan($data);
        }
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'plan_id' => is_int($result) ? $result : $_POST['plan_id'],
                'message' => 'Piano salvato con successo'
            ));
        }
    }
    
    /**
     * AJAX: Elimina piano
     */
    public function ajax_delete_plan() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $plan_id = intval($_POST['plan_id']);
        
        $plan_manager = WAPower_Plan_Manager::getInstance();
        $result = $plan_manager->delete_plan($plan_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            wp_send_json_success(array(
                'message' => 'Piano eliminato con successo'
            ));
        }
    }
    
    /**
     * AJAX: Testa API di un tenant
     */
    public function ajax_test_tenant_api() {
        check_ajax_referer('wapower_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $tenant_id = intval($_POST['tenant_id']);
        $test_phone = sanitize_text_field($_POST['test_phone']);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant($tenant_id);
        
        if (!$tenant) {
            wp_send_json_error('Tenant non trovato');
        }
        
        $api_handler = WAPower_API_Handler::getInstance();
        
        if ($test_phone) {
            // Test con invio messaggio
            $result = $api_handler->send_test_message($tenant, $test_phone);
        } else {
            // Test solo connessione
            $result = $api_handler->check_api_status($tenant);
        }
        
        wp_send_json($result);
    }
}