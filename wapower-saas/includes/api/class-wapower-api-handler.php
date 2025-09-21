<?php
/**
 * Classe per la gestione delle API esterne di WhatsApp
 * Basata su WA_API e WAsender_API_Manager
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_API_Handler {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_API_Handler
     */
    private static $instance = null;
    
    /**
     * Rate limiting cache
     *
     * @var array
     */
    private $rate_limit_cache = array();
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_API_Handler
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
     * @return WAPower_API_Handler
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        // Hook per registrare utilizzo API
        add_action('wapower_api_call_made', array($this, 'log_api_usage'), 10, 2);
    }
    
    /**
     * Invia un messaggio tramite API WhatsApp
     *
     * @param object $tenant Oggetto tenant
     * @param string $phone Numero di telefono
     * @param string $message Messaggio da inviare
     * @param array $options Opzioni aggiuntive
     * @return array|WP_Error Risposta API o errore
     */
    public function send_message($tenant, $phone, $message, $options = array()) {
        // Verifica configurazione tenant
        $api_config = $this->get_tenant_api_config($tenant);
        if (is_wp_error($api_config)) {
            return $api_config;
        }
        
        // Applica rate limiting
        $rate_limit_check = $this->check_rate_limit($tenant->id);
        if (is_wp_error($rate_limit_check)) {
            return $rate_limit_check;
        }
        
        // Prepara i dati del messaggio
        $message_data = array_merge(array(
            'to' => $this->clean_phone_number($phone),
            'text' => $message,
            'type' => 'text'
        ), $options);
        
        // Invia la richiesta API
        $response = $this->make_api_request($api_config, '/api/send-message', $message_data, 'POST');
        
        // Registra l'utilizzo
        do_action('wapower_api_call_made', $tenant->id, 'send_message');
        
        if (is_wp_error($response)) {
            $this->log_api_error($tenant->id, 'send_message', $response->get_error_message());
            return $response;
        }
        
        // Gestisci rate limiting da parte del provider
        if (isset($response['status']) && $response['status'] == 429) {
            $this->handle_rate_limit_response($tenant->id, $response);
            
            // Retry dopo un breve delay
            sleep(2);
            return $this->send_message($tenant, $phone, $message, $options);
        }
        
        $this->log_api_success($tenant->id, 'send_message', $response);
        return $response;
    }
    
    /**
     * Invia un messaggio media (immagine, video, audio)
     *
     * @param object $tenant Oggetto tenant
     * @param string $phone Numero di telefono
     * @param string $media_url URL del file media
     * @param string $caption Didascalia opzionale
     * @param string $media_type Tipo media (image, video, audio, document)
     * @return array|WP_Error Risposta API o errore
     */
    public function send_media($tenant, $phone, $media_url, $caption = '', $media_type = 'image') {
        // Verifica configurazione tenant
        $api_config = $this->get_tenant_api_config($tenant);
        if (is_wp_error($api_config)) {
            return $api_config;
        }
        
        // Applica rate limiting
        $rate_limit_check = $this->check_rate_limit($tenant->id);
        if (is_wp_error($rate_limit_check)) {
            return $rate_limit_check;
        }
        
        // Prepara i dati del messaggio media
        $message_data = array(
            'to' => $this->clean_phone_number($phone),
            'type' => $media_type,
            'media_url' => $media_url,
            'caption' => $caption
        );
        
        // Invia la richiesta API
        $response = $this->make_api_request($api_config, '/api/send-media', $message_data, 'POST');
        
        // Registra l'utilizzo
        do_action('wapower_api_call_made', $tenant->id, 'send_media');
        
        if (is_wp_error($response)) {
            $this->log_api_error($tenant->id, 'send_media', $response->get_error_message());
            return $response;
        }
        
        $this->log_api_success($tenant->id, 'send_media', $response);
        return $response;
    }
    
    /**
     * Verifica lo stato della sessione API
     *
     * @param object $tenant Oggetto tenant
     * @return array|WP_Error Risposta API o errore
     */
    public function check_session_status($tenant) {
        // Verifica configurazione tenant
        $api_config = $this->get_tenant_api_config($tenant);
        if (is_wp_error($api_config)) {
            return $api_config;
        }
        
        // Invia la richiesta API
        $response = $this->make_api_request($api_config, '/api/session-status', array(), 'GET');
        
        // Registra l'utilizzo
        do_action('wapower_api_call_made', $tenant->id, 'session_status');
        
        if (is_wp_error($response)) {
            $this->log_api_error($tenant->id, 'session_status', $response->get_error_message());
            return $response;
        }
        
        $this->log_api_success($tenant->id, 'session_status', $response);
        return $response;
    }
    
    /**
     * Verifica lo stato generale dell'API
     *
     * @param object $tenant Oggetto tenant
     * @return array|WP_Error Risposta API o errore
     */
    public function check_api_status($tenant) {
        // Verifica configurazione tenant
        $api_config = $this->get_tenant_api_config($tenant);
        if (is_wp_error($api_config)) {
            return array(
                'status' => 'error',
                'message' => $api_config->get_error_message(),
                'connected' => false
            );
        }
        
        // Test semplice di connettività
        $response = $this->make_api_request($api_config, '/api/ping', array(), 'GET');
        
        if (is_wp_error($response)) {
            return array(
                'status' => 'error',
                'message' => $response->get_error_message(),
                'connected' => false
            );
        }
        
        return array(
            'status' => 'success',
            'message' => 'API connessa correttamente',
            'connected' => true,
            'api_data' => $response
        );
    }
    
    /**
     * Ottiene la configurazione API per un tenant
     *
     * @param object $tenant Oggetto tenant
     * @return array|WP_Error Configurazione API o errore
     */
    private function get_tenant_api_config($tenant) {
        if (empty($tenant->api_url) || empty($tenant->api_token)) {
            return new WP_Error('missing_config', 'Configurazione API mancante per il tenant');
        }
        
        $settings = WAPowerSaaS::robust_json_decode($tenant->settings, true, array());
        
        return array(
            'api_url' => rtrim($tenant->api_url, '/'),
            'api_token' => $tenant->api_token,
            'session_name' => isset($settings['session_name']) ? $settings['session_name'] : 'default',
            'timeout' => isset($settings['api_timeout']) ? intval($settings['api_timeout']) : 30,
            'verify_ssl' => isset($settings['verify_ssl']) ? $settings['verify_ssl'] : true
        );
    }
    
    /**
     * Effettua una richiesta API
     *
     * @param array $config Configurazione API
     * @param string $endpoint Endpoint dell'API
     * @param array $data Dati da inviare
     * @param string $method Metodo HTTP
     * @return array|WP_Error Risposta decodificata o errore
     */
    private function make_api_request($config, $endpoint, $data = array(), $method = 'GET') {
        $url = $config['api_url'] . $endpoint;
        
        // Prepara gli headers
        $headers = array(
            'Authorization' => 'Bearer ' . $config['api_token'],
            'Content-Type' => 'application/json',
            'User-Agent' => 'WAPower-SaaS/' . WAPOWER_VERSION
        );
        
        // Prepara gli argomenti della richiesta
        $args = array(
            'method' => $method,
            'headers' => $headers,
            'timeout' => $config['timeout'],
            'sslverify' => $config['verify_ssl'],
            'user-agent' => 'WAPower-SaaS/' . WAPOWER_VERSION
        );
        
        // Aggiungi dati per POST/PUT
        if (in_array($method, array('POST', 'PUT', 'PATCH')) && !empty($data)) {
            $args['body'] = wp_json_encode($data);
        } elseif ($method === 'GET' && !empty($data)) {
            $url = add_query_arg($data, $url);
        }
        
        // Debug logging
        $this->debug_log("API Request to: $url with method: $method");
        if (!empty($data)) {
            $this->debug_log("Request data: " . wp_json_encode($data));
        }
        
        // Effettua la richiesta
        $response = wp_remote_request($url, $args);
        
        // Gestisci errori di connessione
        if (is_wp_error($response)) {
            $this->debug_log("API Error: " . $response->get_error_message());
            return $response;
        }
        
        $http_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        $this->debug_log("API Response Code: $http_code");
        $this->debug_log("API Response Body: " . substr($body, 0, 500));
        
        // Gestisci errori HTTP
        if ($http_code >= 400) {
            $error_message = "HTTP Error $http_code";
            
            // Prova a decodificare il messaggio di errore
            $decoded_body = json_decode($body, true);
            if ($decoded_body && isset($decoded_body['message'])) {
                $error_message .= ': ' . $decoded_body['message'];
            } elseif ($decoded_body && isset($decoded_body['error'])) {
                $error_message .= ': ' . $decoded_body['error'];
            }
            
            return new WP_Error('api_error', $error_message, array(
                'http_code' => $http_code,
                'response_body' => $body
            ));
        }
        
        // Decodifica la risposta JSON
        $decoded_response = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('json_decode_error', 'Errore nella decodifica della risposta JSON: ' . json_last_error_msg());
        }
        
        return $decoded_response;
    }
    
    /**
     * Verifica il rate limiting
     *
     * @param int $tenant_id ID del tenant
     * @return bool|WP_Error True se ok, errore se rate limit superato
     */
    private function check_rate_limit($tenant_id) {
        $rate_limit_key = "wapower_rate_limit_{$tenant_id}";
        $last_request = get_transient($rate_limit_key);
        
        if ($last_request) {
            $time_diff = time() - $last_request;
            $min_delay = get_option('wapower_api_rate_limit_delay', 1); // secondi tra le richieste
            
            if ($time_diff < $min_delay) {
                return new WP_Error('rate_limit', "Rate limit: aspetta " . ($min_delay - $time_diff) . " secondi");
            }
        }
        
        // Aggiorna il timestamp dell'ultima richiesta
        set_transient($rate_limit_key, time(), 300); // 5 minuti di cache
        
        return true;
    }
    
    /**
     * Gestisce la risposta di rate limit dal provider
     *
     * @param int $tenant_id ID del tenant
     * @param array $response Risposta dell'API
     */
    private function handle_rate_limit_response($tenant_id, $response) {
        // Se il provider indica un retry-after, rispettalo
        if (isset($response['retry_after'])) {
            $retry_after = intval($response['retry_after']);
            set_transient("wapower_rate_limit_{$tenant_id}", time() + $retry_after, $retry_after + 60);
        }
        
        $this->debug_log("Rate limit hit for tenant $tenant_id, will retry after delay");
    }
    
    /**
     * Pulisce e formatta un numero di telefono
     *
     * @param string $phone Numero di telefono
     * @return string Numero pulito
     */
    private function clean_phone_number($phone) {
        // Rimuovi tutti i caratteri non numerici eccetto il +
        $clean = preg_replace('/[^0-9+]/', '', $phone);
        
        // Se non inizia con + e il primo carattere è 0, rimuovilo (formato italiano)
        if (substr($clean, 0, 1) !== '+' && substr($clean, 0, 1) === '0') {
            $clean = substr($clean, 1);
        }
        
        // Se non ha prefisso internazionale, aggiungi quello italiano di default
        if (substr($clean, 0, 1) !== '+') {
            $clean = '+39' . $clean;
        }
        
        return $clean;
    }
    
    /**
     * Registra l'utilizzo API per un tenant
     *
     * @param int $tenant_id ID del tenant
     * @param string $action Tipo di azione API
     */
    public function log_api_usage($tenant_id, $action) {
        // Registra nelle statistiche di utilizzo
        WAPower_Tenant_Manager::getInstance()->log_usage($tenant_id, 'api_calls', 1);
        
        // Log dettagliato se abilitato
        if (get_option('wapower_detailed_api_logging', false)) {
            $this->debug_log("API Usage - Tenant: $tenant_id, Action: $action");
        }
    }
    
    /**
     * Logga un errore API
     *
     * @param int $tenant_id ID del tenant
     * @param string $action Azione che ha causato l'errore
     * @param string $error_message Messaggio di errore
     */
    private function log_api_error($tenant_id, $action, $error_message) {
        $log_message = "API Error - Tenant: $tenant_id, Action: $action, Error: $error_message";
        $this->debug_log($log_message);
        
        // Incrementa il contatore degli errori per il tenant
        $error_count_key = "wapower_api_errors_{$tenant_id}_" . date('Y-m-d');
        $current_errors = intval(get_transient($error_count_key));
        set_transient($error_count_key, $current_errors + 1, DAY_IN_SECONDS);
        
        // Se troppi errori in un giorno, notifica
        $max_errors_per_day = get_option('wapower_max_api_errors_per_day', 50);
        if ($current_errors >= $max_errors_per_day) {
            do_action('wapower_api_error_threshold_reached', $tenant_id, $current_errors);
        }
    }
    
    /**
     * Logga un successo API
     *
     * @param int $tenant_id ID del tenant
     * @param string $action Azione completata con successo
     * @param array $response Risposta dell'API
     */
    private function log_api_success($tenant_id, $action, $response) {
        if (get_option('wapower_log_api_success', false)) {
            $log_message = "API Success - Tenant: $tenant_id, Action: $action";
            if (isset($response['message_id'])) {
                $log_message .= ", Message ID: " . $response['message_id'];
            }
            $this->debug_log($log_message);
        }
    }
    
    /**
     * Invia un messaggio di test per verificare la configurazione
     *
     * @param object $tenant Oggetto tenant
     * @param string $test_phone Numero di telefono di test
     * @param string $test_message Messaggio di test
     * @return array|WP_Error Risultato del test
     */
    public function send_test_message($tenant, $test_phone, $test_message = null) {
        if (!$test_message) {
            $test_message = "🧪 Messaggio di test da WAPower SaaS\n\nLa configurazione API funziona correttamente!\n\nTenant: " . $tenant->name . "\nOrario: " . date('Y-m-d H:i:s');
        }
        
        $result = $this->send_message($tenant, $test_phone, $test_message);
        
        // Non registrare come utilizzo normale per i messaggi di test
        if (!is_wp_error($result)) {
            $this->debug_log("Test message sent successfully for tenant: " . $tenant->id);
        }
        
        return $result;
    }
    
    /**
     * Ottiene le statistiche API per un tenant
     *
     * @param int $tenant_id ID del tenant
     * @param int $days Numero di giorni di statistiche (default 30)
     * @return array Statistiche API
     */
    public function get_api_stats($tenant_id, $days = 30) {
        global $wpdb;
        
        $start_date = date('Y-m-d', strtotime("-{$days} days"));
        
        $stats = $wpdb->get_results($wpdb->prepare(
            "SELECT date, api_calls, messages_sent 
             FROM " . WAPOWER_USAGE_STATS_TABLE . " 
             WHERE tenant_id = %d AND date >= %s 
             ORDER BY date DESC",
            $tenant_id, $start_date
        ));
        
        $total_calls = 0;
        $total_messages = 0;
        $daily_stats = array();
        
        foreach ($stats as $stat) {
            $total_calls += intval($stat->api_calls);
            $total_messages += intval($stat->messages_sent);
            
            $daily_stats[] = array(
                'date' => $stat->date,
                'api_calls' => intval($stat->api_calls),
                'messages_sent' => intval($stat->messages_sent)
            );
        }
        
        // Ottieni errori di oggi
        $today_errors = intval(get_transient("wapower_api_errors_{$tenant_id}_" . date('Y-m-d')));
        
        return array(
            'total_api_calls' => $total_calls,
            'total_messages_sent' => $total_messages,
            'today_errors' => $today_errors,
            'daily_stats' => $daily_stats,
            'period_days' => $days
        );
    }
    
    /**
     * Debug logging
     *
     * @param string $message Messaggio da loggare
     */
    private function debug_log($message) {
        if (get_option('wapower_api_logging_enabled', true)) {
            $log_file = WP_CONTENT_DIR . '/wapower-api-debug.log';
            $timestamp = date('[Y-m-d H:i:s]');
            error_log("$timestamp WAPower API: $message\n", 3, $log_file);
        }
    }
}