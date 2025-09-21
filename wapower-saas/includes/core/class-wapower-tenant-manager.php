<?php
/**
 * Classe per la gestione dei tenant
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_Tenant_Manager {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_Tenant_Manager
     */
    private static $instance = null;
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_Tenant_Manager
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
     * @return WAPower_Tenant_Manager
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        add_action('init', array($this, 'init'));
    }
    
    /**
     * Inizializzazione
     */
    public function init() {
        // Hook per la pulizia automatica delle sessioni scadute
        add_action('wapower_cleanup_expired_sessions', array($this, 'cleanup_expired_sessions'));
        
        // Programma la pulizia automatica se non esiste già
        if (!wp_next_scheduled('wapower_cleanup_expired_sessions')) {
            wp_schedule_event(time(), 'hourly', 'wapower_cleanup_expired_sessions');
        }
    }
    
    /**
     * Crea un nuovo tenant
     *
     * @param array $data Dati del tenant
     * @return int|WP_Error ID del tenant creato o errore
     */
    public function create_tenant($data) {
        global $wpdb;
        
        // Validazione dati obbligatori
        if (empty($data['name'])) {
            return new WP_Error('missing_name', 'Il nome del tenant è obbligatorio');
        }
        
        // Genera slug se non fornito
        if (empty($data['slug'])) {
            $data['slug'] = sanitize_title($data['name']);
        }
        
        // Verifica che lo slug sia unico
        $existing = $this->get_tenant_by_slug($data['slug']);
        if ($existing) {
            return new WP_Error('duplicate_slug', 'Questo slug è già in uso');
        }
        
        // Prepara i dati per l'inserimento
        $insert_data = array(
            'name' => sanitize_text_field($data['name']),
            'slug' => sanitize_title($data['slug']),
            'user_id' => isset($data['user_id']) ? intval($data['user_id']) : null,
            'plan_id' => isset($data['plan_id']) ? intval($data['plan_id']) : 1,
            'api_url' => isset($data['api_url']) ? esc_url_raw($data['api_url']) : '',
            'api_token' => isset($data['api_token']) ? sanitize_text_field($data['api_token']) : '',
            'webhook_secret' => wp_generate_password(32, false),
            'status' => isset($data['status']) ? sanitize_text_field($data['status']) : 'active',
            'settings' => wp_json_encode(isset($data['settings']) ? $data['settings'] : array()),
            'usage_limits' => wp_json_encode(isset($data['usage_limits']) ? $data['usage_limits'] : array())
        );
        
        $formats = array(
            '%s', // name
            '%s', // slug
            '%d', // user_id
            '%d', // plan_id
            '%s', // api_url
            '%s', // api_token
            '%s', // webhook_secret
            '%s', // status
            '%s', // settings
            '%s'  // usage_limits
        );
        
        $result = $wpdb->insert(WAPOWER_TENANTS_TABLE, $insert_data, $formats);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante la creazione del tenant');
        }
        
        $tenant_id = $wpdb->insert_id;
        
        // Crea le impostazioni di default per il tenant
        $this->create_default_settings($tenant_id);
        
        // Trigger per dopo la creazione del tenant
        do_action('wapower_tenant_created', $tenant_id, $data);
        
        return $tenant_id;
    }
    
    /**
     * Aggiorna un tenant esistente
     *
     * @param int $tenant_id ID del tenant
     * @param array $data Dati da aggiornare
     * @return bool|WP_Error True se successo, errore altrimenti
     */
    public function update_tenant($tenant_id, $data) {
        global $wpdb;
        
        $tenant_id = intval($tenant_id);
        
        // Verifica che il tenant esista
        $tenant = $this->get_tenant($tenant_id);
        if (!$tenant) {
            return new WP_Error('tenant_not_found', 'Tenant non trovato');
        }
        
        $update_data = array();
        $formats = array();
        
        // Campi aggiornabili
        $updatable_fields = array(
            'name' => '%s',
            'slug' => '%s',
            'user_id' => '%d',
            'plan_id' => '%d',
            'api_url' => '%s',
            'api_token' => '%s',
            'status' => '%s'
        );
        
        foreach ($updatable_fields as $field => $format) {
            if (isset($data[$field])) {
                switch ($field) {
                    case 'name':
                        $update_data[$field] = sanitize_text_field($data[$field]);
                        break;
                    case 'slug':
                        $slug = sanitize_title($data[$field]);
                        // Verifica unicità dello slug (escludendo il tenant corrente)
                        $existing = $wpdb->get_var($wpdb->prepare(
                            "SELECT id FROM " . WAPOWER_TENANTS_TABLE . " WHERE slug = %s AND id != %d",
                            $slug, $tenant_id
                        ));
                        if ($existing) {
                            return new WP_Error('duplicate_slug', 'Questo slug è già in uso');
                        }
                        $update_data[$field] = $slug;
                        break;
                    case 'user_id':
                        $update_data[$field] = $data[$field] ? intval($data[$field]) : null;
                        break;
                    case 'plan_id':
                        $update_data[$field] = intval($data[$field]);
                        break;
                    case 'api_url':
                        $update_data[$field] = esc_url_raw($data[$field]);
                        break;
                    case 'api_token':
                        $update_data[$field] = sanitize_text_field($data[$field]);
                        break;
                    case 'status':
                        $update_data[$field] = sanitize_text_field($data[$field]);
                        break;
                }
                $formats[] = $format;
            }
        }
        
        // Gestione settings separata
        if (isset($data['settings'])) {
            $current_settings = WAPowerSaaS::robust_json_decode($tenant->settings, true, array());
            $new_settings = is_array($data['settings']) ? $data['settings'] : array();
            $merged_settings = array_merge($current_settings, $new_settings);
            
            $update_data['settings'] = wp_json_encode($merged_settings);
            $formats[] = '%s';
        }
        
        // Gestione usage_limits separata
        if (isset($data['usage_limits'])) {
            $update_data['usage_limits'] = wp_json_encode($data['usage_limits']);
            $formats[] = '%s';
        }
        
        if (empty($update_data)) {
            return new WP_Error('no_data', 'Nessun dato da aggiornare');
        }
        
        $result = $wpdb->update(
            WAPOWER_TENANTS_TABLE,
            $update_data,
            array('id' => $tenant_id),
            $formats,
            array('%d')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante l\'aggiornamento del tenant');
        }
        
        // Trigger per dopo l'aggiornamento del tenant
        do_action('wapower_tenant_updated', $tenant_id, $data);
        
        return true;
    }
    
    /**
     * Elimina un tenant
     *
     * @param int $tenant_id ID del tenant
     * @return bool|WP_Error True se successo, errore altrimenti
     */
    public function delete_tenant($tenant_id) {
        global $wpdb;
        
        $tenant_id = intval($tenant_id);
        
        // Verifica che il tenant esista
        $tenant = $this->get_tenant($tenant_id);
        if (!$tenant) {
            return new WP_Error('tenant_not_found', 'Tenant non trovato');
        }
        
        // Inizia una transazione
        $wpdb->query('START TRANSACTION');
        
        try {
            // Elimina i dati correlati in ordine di dipendenza
            $wpdb->delete(WAPOWER_QR_LOGS_TABLE, array('tenant_id' => $tenant_id), array('%d'));
            $wpdb->delete(WAPOWER_FORMS_TABLE, array('tenant_id' => $tenant_id), array('%d'));
            $wpdb->delete(WAPOWER_SESSIONS_TABLE, array('tenant_id' => $tenant_id), array('%d'));
            $wpdb->delete(WAPOWER_CONVERSATIONS_TABLE, array('tenant_id' => $tenant_id), array('%d'));
            $wpdb->delete(WAPOWER_USAGE_STATS_TABLE, array('tenant_id' => $tenant_id), array('%d'));
            
            // Elimina il tenant stesso
            $result = $wpdb->delete(WAPOWER_TENANTS_TABLE, array('id' => $tenant_id), array('%d'));
            
            if ($result === false) {
                throw new Exception('Errore durante l\'eliminazione del tenant');
            }
            
            // Conferma la transazione
            $wpdb->query('COMMIT');
            
            // Trigger per dopo l'eliminazione del tenant
            do_action('wapower_tenant_deleted', $tenant_id);
            
            return true;
            
        } catch (Exception $e) {
            // Rollback in caso di errore
            $wpdb->query('ROLLBACK');
            return new WP_Error('delete_error', $e->getMessage());
        }
    }
    
    /**
     * Ottiene un tenant per ID
     *
     * @param int $tenant_id ID del tenant
     * @return object|null Oggetto tenant o null se non trovato
     */
    public function get_tenant($tenant_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_TENANTS_TABLE . " WHERE id = %d",
            intval($tenant_id)
        ));
    }
    
    /**
     * Ottiene un tenant per slug
     *
     * @param string $slug Slug del tenant
     * @return object|null Oggetto tenant o null se non trovato
     */
    public function get_tenant_by_slug($slug) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_TENANTS_TABLE . " WHERE slug = %s",
            sanitize_title($slug)
        ));
    }
    
    /**
     * Ottiene un tenant per user_id
     *
     * @param int $user_id ID dell'utente
     * @return object|null Oggetto tenant o null se non trovato
     */
    public function get_tenant_by_user($user_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_TENANTS_TABLE . " WHERE user_id = %d",
            intval($user_id)
        ));
    }
    
    /**
     * Ottiene tutti i tenant con filtri opzionali
     *
     * @param array $args Argomenti di filtro
     * @return array Array di tenant
     */
    public function get_tenants($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'status' => null,
            'plan_id' => null,
            'limit' => null,
            'offset' => 0,
            'orderby' => 'created_at',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $sql = "SELECT * FROM " . WAPOWER_TENANTS_TABLE . " WHERE 1=1";
        $params = array();
        
        if ($args['status']) {
            $sql .= " AND status = %s";
            $params[] = $args['status'];
        }
        
        if ($args['plan_id']) {
            $sql .= " AND plan_id = %d";
            $params[] = intval($args['plan_id']);
        }
        
        $sql .= " ORDER BY " . sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        
        if ($args['limit']) {
            $sql .= " LIMIT %d OFFSET %d";
            $params[] = intval($args['limit']);
            $params[] = intval($args['offset']);
        }
        
        if (!empty($params)) {
            return $wpdb->get_results($wpdb->prepare($sql, $params));
        } else {
            return $wpdb->get_results($sql);
        }
    }
    
    /**
     * Conta i tenant con filtri opzionali
     *
     * @param array $args Argomenti di filtro
     * @return int Numero di tenant
     */
    public function count_tenants($args = array()) {
        global $wpdb;
        
        $sql = "SELECT COUNT(*) FROM " . WAPOWER_TENANTS_TABLE . " WHERE 1=1";
        $params = array();
        
        if (isset($args['status']) && $args['status']) {
            $sql .= " AND status = %s";
            $params[] = $args['status'];
        }
        
        if (isset($args['plan_id']) && $args['plan_id']) {
            $sql .= " AND plan_id = %d";
            $params[] = intval($args['plan_id']);
        }
        
        if (!empty($params)) {
            return intval($wpdb->get_var($wpdb->prepare($sql, $params)));
        } else {
            return intval($wpdb->get_var($sql));
        }
    }
    
    /**
     * Crea le impostazioni di default per un nuovo tenant
     *
     * @param int $tenant_id ID del tenant
     */
    private function create_default_settings($tenant_id) {
        $default_settings = array(
            'responder' => array(
                'enabled' => true,
                'frequency' => 'always',
                'message_count' => 1,
                'default_response' => get_option('wapower_default_response', ''),
                'custom_commands' => array()
            ),
            'qr_builder' => array(
                'enabled' => true,
                'default_form' => array(
                    'fields' => array(
                        array('name' => 'phone', 'type' => 'tel', 'required' => true, 'label' => 'Numero di telefono'),
                        array('name' => 'message', 'type' => 'textarea', 'required' => true, 'label' => 'Messaggio')
                    )
                )
            ),
            'notifications' => array(
                'email_on_message' => false,
                'email_address' => ''
            )
        );
        
        $this->update_tenant($tenant_id, array('settings' => $default_settings));
    }
    
    /**
     * Pulisce le sessioni scadute
     */
    public function cleanup_expired_sessions() {
        global $wpdb;
        
        $wpdb->query("DELETE FROM " . WAPOWER_SESSIONS_TABLE . " WHERE expires_at < NOW()");
    }
    
    /**
     * Registra l'utilizzo per un tenant
     *
     * @param int $tenant_id ID del tenant
     * @param string $type Tipo di utilizzo
     * @param int $count Conteggio (default 1)
     */
    public function log_usage($tenant_id, $type, $count = 1) {
        global $wpdb;
        
        $date = date('Y-m-d');
        
        // Verifica se esiste già un record per oggi
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_USAGE_STATS_TABLE . " WHERE tenant_id = %d AND date = %s",
            $tenant_id, $date
        ));
        
        if ($existing) {
            // Aggiorna il record esistente
            $update_data = array();
            switch ($type) {
                case 'messages_sent':
                    $update_data['messages_sent'] = $existing->messages_sent + $count;
                    break;
                case 'messages_received':
                    $update_data['messages_received'] = $existing->messages_received + $count;
                    break;
                case 'qr_codes_generated':
                    $update_data['qr_codes_generated'] = $existing->qr_codes_generated + $count;
                    break;
                case 'api_calls':
                    $update_data['api_calls'] = $existing->api_calls + $count;
                    break;
                case 'auto_responses':
                    $update_data['auto_responses'] = $existing->auto_responses + $count;
                    break;
            }
            
            if (!empty($update_data)) {
                $wpdb->update(
                    WAPOWER_USAGE_STATS_TABLE,
                    $update_data,
                    array('id' => $existing->id),
                    array('%d'),
                    array('%d')
                );
            }
        } else {
            // Crea un nuovo record
            $insert_data = array(
                'tenant_id' => $tenant_id,
                'date' => $date,
                'messages_sent' => 0,
                'messages_received' => 0,
                'qr_codes_generated' => 0,
                'api_calls' => 0,
                'auto_responses' => 0
            );
            
            switch ($type) {
                case 'messages_sent':
                    $insert_data['messages_sent'] = $count;
                    break;
                case 'messages_received':
                    $insert_data['messages_received'] = $count;
                    break;
                case 'qr_codes_generated':
                    $insert_data['qr_codes_generated'] = $count;
                    break;
                case 'api_calls':
                    $insert_data['api_calls'] = $count;
                    break;
                case 'auto_responses':
                    $insert_data['auto_responses'] = $count;
                    break;
            }
            
            $wpdb->insert(WAPOWER_USAGE_STATS_TABLE, $insert_data);
        }
    }
    
    /**
     * Ottiene le statistiche di sistema
     *
     * @param string $start_date Data inizio (opzionale)
     * @param string $end_date Data fine (opzionale)
     * @return array Statistiche del sistema
     */
    public function get_system_stats($start_date = null, $end_date = null) {
        global $wpdb;
        
        $stats = array();
        
        // Se non specificate, usa il mese corrente
        if (!$start_date) {
            $start_date = date('Y-m-01');
        }
        if (!$end_date) {
            $end_date = date('Y-m-t');
        }
        
        // Conteggio totale tenant
        $stats['total_tenants'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM " . WAPOWER_TENANTS_TABLE
        ));
        
        // Tenant attivi
        $stats['active_tenants'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM " . WAPOWER_TENANTS_TABLE . " WHERE status = 'active'"
        ));
        
        // Messaggi totali nel periodo
        $stats['messages_this_period'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(messages_sent + messages_received) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // QR code generati nel periodo
        $stats['qr_codes_this_period'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(qr_codes_generated) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // API calls nel periodo
        $stats['api_calls_this_period'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(api_calls) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // Auto-risposte nel periodo
        $stats['auto_responses_this_period'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(auto_responses) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // Conversazioni attive
        $stats['active_conversations'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM " . WAPOWER_CONVERSATIONS_TABLE . " WHERE status = 'active'"
        ));
        
        // Form attivi
        $stats['active_forms'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM " . WAPOWER_FORMS_TABLE . " WHERE is_active = 1"
        ));
        
        // Costo totale nel periodo
        $stats['total_cost_this_period'] = floatval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(cost) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // Statistiche per piano
        $stats['tenants_by_plan'] = $wpdb->get_results(
            "SELECT p.name as plan_name, COUNT(t.id) as count 
             FROM " . WAPOWER_PLANS_TABLE . " p 
             LEFT JOIN " . WAPOWER_TENANTS_TABLE . " t ON p.id = t.plan_id 
             GROUP BY p.id, p.name 
             ORDER BY p.sort_order",
            ARRAY_A
        );
        
        // Attività recenti (ultimi 7 giorni)
        $seven_days_ago = date('Y-m-d', strtotime('-7 days'));
        
        $stats['recent_activity'] = $wpdb->get_results($wpdb->prepare(
            "SELECT date, 
                    SUM(messages_sent) as messages_sent,
                    SUM(messages_received) as messages_received,
                    SUM(qr_codes_generated) as qr_codes,
                    SUM(api_calls) as api_calls
             FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date >= %s 
             GROUP BY date 
             ORDER BY date DESC",
            $seven_days_ago
        ), ARRAY_A);
        
        return $stats;
    }
    
    /**
     * Ottiene le performance dei tenant per un periodo
     *
     * @param string $start_date Data inizio
     * @param string $end_date Data fine  
     * @param int $limit Numero massimo risultati
     * @return array Performance tenant
     */
    public function get_tenant_performance($start_date, $end_date, $limit = 10) {
        global $wpdb;
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT t.id, t.name, t.slug,
                    SUM(us.messages_sent) as total_messages_sent,
                    SUM(us.messages_received) as total_messages_received,
                    SUM(us.qr_codes_generated) as total_qr_codes,
                    SUM(us.api_calls) as total_api_calls,
                    SUM(us.auto_responses) as total_auto_responses,
                    SUM(us.cost) as total_cost,
                    COUNT(DISTINCT us.date) as active_days
             FROM " . WAPOWER_TENANTS_TABLE . " t
             LEFT JOIN " . WAPOWER_USAGE_STATS_TABLE . " us ON t.id = us.tenant_id
             WHERE us.date BETWEEN %s AND %s
             GROUP BY t.id
             ORDER BY total_messages_sent DESC
             LIMIT %d",
            $start_date, $end_date, $limit
        ), ARRAY_A);
        
        return $results ? $results : array();
    }
    
    /**
     * Ottiene statistiche giornaliere del sistema
     *
     * @param string $start_date Data inizio
     * @param string $end_date Data fine
     * @return array Statistiche giornaliere
     */
    public function get_daily_system_stats($start_date, $end_date) {
        global $wpdb;
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT date,
                    SUM(messages_sent) as messages_sent,
                    SUM(messages_received) as messages_received,
                    SUM(qr_codes_generated) as qr_codes_generated,
                    SUM(api_calls) as api_calls,
                    SUM(auto_responses) as auto_responses,
                    SUM(cost) as daily_cost,
                    COUNT(DISTINCT tenant_id) as active_tenants
             FROM " . WAPOWER_USAGE_STATS_TABLE . "
             WHERE date BETWEEN %s AND %s
             GROUP BY date
             ORDER BY date ASC",
            $start_date, $end_date
        ), ARRAY_A);
        
        return $results ? $results : array();
    }
    
    /**
     * Ottiene statistiche utilizzo features
     *
     * @param string $start_date Data inizio
     * @param string $end_date Data fine
     * @return array Statistiche features
     */
    public function get_feature_usage_stats($start_date, $end_date) {
        global $wpdb;
        
        // Statistiche uso features
        $stats = array();
        
        // Auto-responder usage
        $stats['auto_responder'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(auto_responses) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // QR Builder usage
        $stats['qr_builder'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(qr_codes_generated) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // Form submissions
        $stats['form_submissions'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM " . WAPOWER_QR_LOGS_TABLE . " 
             WHERE DATE(created_at) BETWEEN %s AND %s AND message_sent = 1",
            $start_date, $end_date
        )));
        
        // Active forms
        $stats['active_forms'] = intval($wpdb->get_var(
            "SELECT COUNT(*) FROM " . WAPOWER_FORMS_TABLE . " WHERE is_active = 1"
        ));
        
        // Conversations started
        $stats['conversations_started'] = intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM " . WAPOWER_CONVERSATIONS_TABLE . " 
             WHERE DATE(created_at) BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        return $stats;
    }
}