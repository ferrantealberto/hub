<?php
/**
 * Classe per la gestione dei piani di abbonamento
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_Plan_Manager {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_Plan_Manager
     */
    private static $instance = null;
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_Plan_Manager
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
     * @return WAPower_Plan_Manager
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        // Inizializzazione se necessaria
    }
    
    /**
     * Crea un nuovo piano
     *
     * @param array $data Dati del piano
     * @return int|WP_Error ID del piano creato o errore
     */
    public function create_plan($data) {
        global $wpdb;
        
        // Validazione dati obbligatori
        if (empty($data['name'])) {
            return new WP_Error('missing_name', 'Il nome del piano è obbligatorio');
        }
        
        // Genera slug se non fornito
        if (empty($data['slug'])) {
            $data['slug'] = sanitize_title($data['name']);
        }
        
        // Verifica che lo slug sia unico
        $existing = $this->get_plan_by_slug($data['slug']);
        if ($existing) {
            return new WP_Error('duplicate_slug', 'Questo slug è già in uso');
        }
        
        // Prepara i dati per l'inserimento
        $insert_data = array(
            'name' => sanitize_text_field($data['name']),
            'slug' => sanitize_title($data['slug']),
            'price' => isset($data['price']) ? floatval($data['price']) : 0.00,
            'currency' => isset($data['currency']) ? sanitize_text_field($data['currency']) : 'EUR',
            'billing_cycle' => isset($data['billing_cycle']) ? sanitize_text_field($data['billing_cycle']) : 'monthly',
            'limits' => wp_json_encode(isset($data['limits']) ? $data['limits'] : array()),
            'features' => wp_json_encode(isset($data['features']) ? $data['features'] : array()),
            'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
            'sort_order' => isset($data['sort_order']) ? intval($data['sort_order']) : 0
        );
        
        $formats = array('%s', '%s', '%f', '%s', '%s', '%s', '%s', '%d', '%d');
        
        $result = $wpdb->insert(WAPOWER_PLANS_TABLE, $insert_data, $formats);
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante la creazione del piano');
        }
        
        $plan_id = $wpdb->insert_id;
        
        // Trigger per dopo la creazione del piano
        do_action('wapower_plan_created', $plan_id, $data);
        
        return $plan_id;
    }
    
    /**
     * Aggiorna un piano esistente
     *
     * @param int $plan_id ID del piano
     * @param array $data Dati da aggiornare
     * @return bool|WP_Error True se successo, errore altrimenti
     */
    public function update_plan($plan_id, $data) {
        global $wpdb;
        
        $plan_id = intval($plan_id);
        
        // Verifica che il piano esista
        $plan = $this->get_plan($plan_id);
        if (!$plan) {
            return new WP_Error('plan_not_found', 'Piano non trovato');
        }
        
        $update_data = array();
        $formats = array();
        
        // Campi aggiornabili
        $updatable_fields = array(
            'name' => '%s',
            'slug' => '%s',
            'price' => '%f',
            'currency' => '%s',
            'billing_cycle' => '%s',
            'is_active' => '%d',
            'sort_order' => '%d'
        );
        
        foreach ($updatable_fields as $field => $format) {
            if (isset($data[$field])) {
                switch ($field) {
                    case 'name':
                        $update_data[$field] = sanitize_text_field($data[$field]);
                        break;
                    case 'slug':
                        $slug = sanitize_title($data[$field]);
                        // Verifica unicità dello slug (escludendo il piano corrente)
                        $existing = $wpdb->get_var($wpdb->prepare(
                            "SELECT id FROM " . WAPOWER_PLANS_TABLE . " WHERE slug = %s AND id != %d",
                            $slug, $plan_id
                        ));
                        if ($existing) {
                            return new WP_Error('duplicate_slug', 'Questo slug è già in uso');
                        }
                        $update_data[$field] = $slug;
                        break;
                    case 'price':
                        $update_data[$field] = floatval($data[$field]);
                        break;
                    case 'currency':
                        $update_data[$field] = sanitize_text_field($data[$field]);
                        break;
                    case 'billing_cycle':
                        $allowed_cycles = array('monthly', 'yearly', 'one-time');
                        if (in_array($data[$field], $allowed_cycles)) {
                            $update_data[$field] = sanitize_text_field($data[$field]);
                        }
                        break;
                    case 'is_active':
                        $update_data[$field] = intval($data[$field]);
                        break;
                    case 'sort_order':
                        $update_data[$field] = intval($data[$field]);
                        break;
                }
                $formats[] = $format;
            }
        }
        
        // Gestione limits separata
        if (isset($data['limits'])) {
            $update_data['limits'] = wp_json_encode($data['limits']);
            $formats[] = '%s';
        }
        
        // Gestione features separata
        if (isset($data['features'])) {
            $update_data['features'] = wp_json_encode($data['features']);
            $formats[] = '%s';
        }
        
        if (empty($update_data)) {
            return new WP_Error('no_data', 'Nessun dato da aggiornare');
        }
        
        $result = $wpdb->update(
            WAPOWER_PLANS_TABLE,
            $update_data,
            array('id' => $plan_id),
            $formats,
            array('%d')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante l\'aggiornamento del piano');
        }
        
        // Trigger per dopo l'aggiornamento del piano
        do_action('wapower_plan_updated', $plan_id, $data);
        
        return true;
    }
    
    /**
     * Elimina un piano
     *
     * @param int $plan_id ID del piano
     * @return bool|WP_Error True se successo, errore altrimenti
     */
    public function delete_plan($plan_id) {
        global $wpdb;
        
        $plan_id = intval($plan_id);
        
        // Verifica che il piano esista
        $plan = $this->get_plan($plan_id);
        if (!$plan) {
            return new WP_Error('plan_not_found', 'Piano non trovato');
        }
        
        // Verifica che non ci siano tenant che usano questo piano
        $tenant_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM " . WAPOWER_TENANTS_TABLE . " WHERE plan_id = %d",
            $plan_id
        ));
        
        if ($tenant_count > 0) {
            return new WP_Error('plan_in_use', 'Impossibile eliminare il piano: è ancora in uso da ' . $tenant_count . ' tenant');
        }
        
        $result = $wpdb->delete(WAPOWER_PLANS_TABLE, array('id' => $plan_id), array('%d'));
        
        if ($result === false) {
            return new WP_Error('db_error', 'Errore durante l\'eliminazione del piano');
        }
        
        // Trigger per dopo l'eliminazione del piano
        do_action('wapower_plan_deleted', $plan_id);
        
        return true;
    }
    
    /**
     * Ottiene un piano per ID
     *
     * @param int $plan_id ID del piano
     * @return object|null Oggetto piano o null se non trovato
     */
    public function get_plan($plan_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_PLANS_TABLE . " WHERE id = %d",
            intval($plan_id)
        ));
    }
    
    /**
     * Ottiene un piano per slug
     *
     * @param string $slug Slug del piano
     * @return object|null Oggetto piano o null se non trovato
     */
    public function get_plan_by_slug($slug) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_PLANS_TABLE . " WHERE slug = %s",
            sanitize_title($slug)
        ));
    }
    
    /**
     * Ottiene tutti i piani con filtri opzionali
     *
     * @param array $args Argomenti di filtro
     * @return array Array di piani
     */
    public function get_plans($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'is_active' => null,
            'limit' => null,
            'offset' => 0,
            'orderby' => 'sort_order',
            'order' => 'ASC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $sql = "SELECT * FROM " . WAPOWER_PLANS_TABLE . " WHERE 1=1";
        $params = array();
        
        if ($args['is_active'] !== null) {
            $sql .= " AND is_active = %d";
            $params[] = intval($args['is_active']);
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
     * Conta i piani con filtri opzionali
     *
     * @param array $args Argomenti di filtro
     * @return int Numero di piani
     */
    public function count_plans($args = array()) {
        global $wpdb;
        
        $sql = "SELECT COUNT(*) FROM " . WAPOWER_PLANS_TABLE . " WHERE 1=1";
        $params = array();
        
        if (isset($args['is_active']) && $args['is_active'] !== null) {
            $sql .= " AND is_active = %d";
            $params[] = intval($args['is_active']);
        }
        
        if (!empty($params)) {
            return intval($wpdb->get_var($wpdb->prepare($sql, $params)));
        } else {
            return intval($wpdb->get_var($sql));
        }
    }
    
    /**
     * Verifica se un tenant ha superato i limiti del piano
     *
     * @param int $tenant_id ID del tenant
     * @param string $limit_type Tipo di limite da verificare
     * @param int $usage_count Conteggio dell'utilizzo corrente
     * @return bool True se ha superato il limite
     */
    public function check_plan_limit($tenant_id, $limit_type, $usage_count = 0) {
        global $wpdb;
        
        // Ottieni il tenant con il piano
        $tenant = $wpdb->get_row($wpdb->prepare(
            "SELECT t.*, p.limits FROM " . WAPOWER_TENANTS_TABLE . " t 
             LEFT JOIN " . WAPOWER_PLANS_TABLE . " p ON t.plan_id = p.id 
             WHERE t.id = %d",
            $tenant_id
        ));
        
        if (!$tenant || !$tenant->limits) {
            return false; // Se non c'è piano o limiti, non bloccare
        }
        
        $limits = WAPowerSaaS::robust_json_decode($tenant->limits, true, array());
        
        if (!isset($limits[$limit_type]) || $limits[$limit_type] === -1) {
            return false; // Limite illimitato
        }
        
        $limit = intval($limits[$limit_type]);
        
        // Se non è fornito usage_count, calcolalo basandosi sul tipo
        if ($usage_count === 0) {
            switch ($limit_type) {
                case 'messages_per_month':
                    $usage_count = $this->get_monthly_usage($tenant_id, 'messages_sent');
                    break;
                case 'qr_codes_per_month':
                    $usage_count = $this->get_monthly_usage($tenant_id, 'qr_codes_generated');
                    break;
                case 'max_forms':
                    $usage_count = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM " . WAPOWER_FORMS_TABLE . " WHERE tenant_id = %d AND is_active = 1",
                        $tenant_id
                    ));
                    break;
                case 'max_sessions':
                    $usage_count = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM " . WAPOWER_SESSIONS_TABLE . " WHERE tenant_id = %d AND expires_at > NOW()",
                        $tenant_id
                    ));
                    break;
                default:
                    return false;
            }
        }
        
        return $usage_count >= $limit;
    }
    
    /**
     * Ottiene l'utilizzo mensile per un tenant
     *
     * @param int $tenant_id ID del tenant
     * @param string $usage_type Tipo di utilizzo
     * @return int Conteggio utilizzo
     */
    private function get_monthly_usage($tenant_id, $usage_type) {
        global $wpdb;
        
        $start_of_month = date('Y-m-01');
        $end_of_month = date('Y-m-t');
        
        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM($usage_type) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE tenant_id = %d AND date BETWEEN %s AND %s",
            $tenant_id, $start_of_month, $end_of_month
        )));
    }
    
    /**
     * Crea i piani predefiniti durante l'attivazione del plugin
     */
    public static function create_default_plans() {
        global $wpdb;
        
        // Controlla se i piani esistono già
        $existing_plans = $wpdb->get_var("SELECT COUNT(*) FROM " . WAPOWER_PLANS_TABLE);
        
        if ($existing_plans > 0) {
            return; // I piani esistono già
        }
        
        $default_plans = array(
            array(
                'name' => 'Free',
                'slug' => 'free',
                'price' => 0.00,
                'currency' => 'EUR',
                'billing_cycle' => 'monthly',
                'limits' => json_encode(array(
                    'messages_per_month' => 100,
                    'qr_codes_per_month' => 5,
                    'max_forms' => 2,
                    'max_sessions' => 10,
                    'api_rate_limit' => 60
                )),
                'features' => json_encode(array(
                    'auto_responder' => true,
                    'qr_builder' => false,
                    'analytics' => false,
                    'priority_support' => false,
                    'custom_branding' => false
                )),
                'is_active' => 1,
                'sort_order' => 1
            ),
            array(
                'name' => 'Starter',
                'slug' => 'starter',
                'price' => 19.00,
                'currency' => 'EUR',
                'billing_cycle' => 'monthly',
                'limits' => json_encode(array(
                    'messages_per_month' => 1000,
                    'qr_codes_per_month' => 50,
                    'max_forms' => 10,
                    'max_sessions' => 100,
                    'api_rate_limit' => 120
                )),
                'features' => json_encode(array(
                    'auto_responder' => true,
                    'qr_builder' => true,
                    'analytics' => true,
                    'priority_support' => false,
                    'custom_branding' => false
                )),
                'is_active' => 1,
                'sort_order' => 2
            ),
            array(
                'name' => 'Pro',
                'slug' => 'pro',
                'price' => 49.00,
                'currency' => 'EUR',
                'billing_cycle' => 'monthly',
                'limits' => json_encode(array(
                    'messages_per_month' => 5000,
                    'qr_codes_per_month' => 200,
                    'max_forms' => 50,
                    'max_sessions' => 500,
                    'api_rate_limit' => 300
                )),
                'features' => json_encode(array(
                    'auto_responder' => true,
                    'qr_builder' => true,
                    'analytics' => true,
                    'priority_support' => true,
                    'custom_branding' => false
                )),
                'is_active' => 1,
                'sort_order' => 3
            ),
            array(
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'price' => 99.00,
                'currency' => 'EUR',
                'billing_cycle' => 'monthly',
                'limits' => json_encode(array(
                    'messages_per_month' => -1, // Illimitato
                    'qr_codes_per_month' => -1,
                    'max_forms' => -1,
                    'max_sessions' => -1,
                    'api_rate_limit' => 600
                )),
                'features' => json_encode(array(
                    'auto_responder' => true,
                    'qr_builder' => true,
                    'analytics' => true,
                    'priority_support' => true,
                    'custom_branding' => true
                )),
                'is_active' => 1,
                'sort_order' => 4
            )
        );
        
        // Inserisci i piani predefiniti
        foreach ($default_plans as $plan) {
            $wpdb->insert(
                WAPOWER_PLANS_TABLE,
                $plan,
                array('%s', '%s', '%f', '%s', '%s', '%s', '%s', '%d', '%d')
            );
        }
    }
    
    /**
     * Ottiene tutti i piani disponibili
     *
     * @param bool $active_only Se restituire solo piani attivi
     * @return array Lista dei piani
     */
    public function get_all_plans($active_only = true) {
        global $wpdb;
        
        $sql = "SELECT * FROM " . WAPOWER_PLANS_TABLE;
        
        if ($active_only) {
            $sql .= " WHERE is_active = 1";
        }
        
        $sql .= " ORDER BY sort_order ASC, price ASC";
        
        $plans = $wpdb->get_results($sql);
        
        // Decodifica i JSON per ogni piano
        if ($plans) {
            foreach ($plans as &$plan) {
                $plan->limits = WAPowerSaaS::robust_json_decode($plan->limits, true, array());
                $plan->features = WAPowerSaaS::robust_json_decode($plan->features, true, array());
            }
        }
        
        return $plans ? $plans : array();
    }
    
    /**
     * Ottiene statistiche utilizzo piani
     *
     * @param string $start_date Data inizio
     * @param string $end_date Data fine
     * @return array Statistiche piani
     */
    public function get_plan_usage_stats($start_date, $end_date) {
        global $wpdb;
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT p.id, p.name, p.slug, p.price,
                    COUNT(DISTINCT t.id) as total_tenants,
                    SUM(us.messages_sent) as total_messages,
                    SUM(us.qr_codes_generated) as total_qr_codes,
                    SUM(us.cost) as total_cost
             FROM " . WAPOWER_PLANS_TABLE . " p
             LEFT JOIN " . WAPOWER_TENANTS_TABLE . " t ON p.id = t.plan_id
             LEFT JOIN " . WAPOWER_USAGE_STATS_TABLE . " us ON t.id = us.tenant_id
             WHERE us.date BETWEEN %s AND %s OR us.date IS NULL
             GROUP BY p.id
             ORDER BY p.sort_order ASC",
            $start_date, $end_date
        ), ARRAY_A);
        
        return $results ? $results : array();
    }
    
    /**
     * Ottiene statistiche revenue
     *
     * @param string $start_date Data inizio
     * @param string $end_date Data fine
     * @return array Statistiche revenue
     */
    public function get_revenue_stats($start_date, $end_date) {
        global $wpdb;
        
        $stats = array();
        
        // Revenue totale per piano
        $stats['by_plan'] = $wpdb->get_results($wpdb->prepare(
            "SELECT p.name, p.price, COUNT(t.id) as subscribers,
                    (p.price * COUNT(t.id)) as monthly_revenue
             FROM " . WAPOWER_PLANS_TABLE . " p
             LEFT JOIN " . WAPOWER_TENANTS_TABLE . " t ON p.id = t.plan_id AND t.status = 'active'
             WHERE p.is_active = 1
             GROUP BY p.id
             ORDER BY monthly_revenue DESC",
        ), ARRAY_A);
        
        // Revenue totale mensile
        $stats['total_monthly'] = floatval($wpdb->get_var(
            "SELECT SUM(p.price) 
             FROM " . WAPOWER_PLANS_TABLE . " p
             INNER JOIN " . WAPOWER_TENANTS_TABLE . " t ON p.id = t.plan_id
             WHERE t.status = 'active' AND p.is_active = 1"
        ));
        
        // Costi operativi (da usage)
        $stats['operational_costs'] = floatval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(cost) FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE date BETWEEN %s AND %s",
            $start_date, $end_date
        )));
        
        // Profit
        $stats['profit'] = $stats['total_monthly'] - $stats['operational_costs'];
        
        // Revenue giornaliera nel periodo
        $stats['daily_revenue'] = $wpdb->get_results($wpdb->prepare(
            "SELECT us.date, SUM(p.price) as daily_revenue
             FROM " . WAPOWER_USAGE_STATS_TABLE . " us
             INNER JOIN " . WAPOWER_TENANTS_TABLE . " t ON us.tenant_id = t.id
             INNER JOIN " . WAPOWER_PLANS_TABLE . " p ON t.plan_id = p.id
             WHERE us.date BETWEEN %s AND %s AND t.status = 'active'
             GROUP BY us.date
             ORDER BY us.date ASC",
            $start_date, $end_date
        ), ARRAY_A);
        
        return $stats;
    }
}