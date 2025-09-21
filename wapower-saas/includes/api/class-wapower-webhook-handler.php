<?php
/**
 * Classe per la gestione dei webhook in entrata da WhatsApp
 * Basata su WAsender_Webhook e WA_Webhook
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_Webhook_Handler {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_Webhook_Handler
     */
    private static $instance = null;
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_Webhook_Handler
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
     * @return WAPower_Webhook_Handler
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        add_action('rest_api_init', array($this, 'register_webhook_routes'));
        add_action('init', array($this, 'handle_internal_redirects'));
    }
    
    /**
     * Registra le routes REST API per i webhook
     */
    public function register_webhook_routes() {
        // Webhook principale per messaggi WhatsApp
        register_rest_route('wapower/v1', '/webhook', array(
            'methods' => array('GET', 'POST'),
            'callback' => array($this, 'handle_webhook_request'),
            'permission_callback' => array($this, 'verify_webhook_permission'),
            'args' => array()
        ));
        
        // Webhook di test per verificare la configurazione
        register_rest_route('wapower/v1', '/webhook/test', array(
            'methods' => 'GET',
            'callback' => array($this, 'handle_test_webhook'),
            'permission_callback' => '__return_true'
        ));
        
        // Endpoint per statistiche webhook (solo admin)
        register_rest_route('wapower/v1', '/webhook/stats', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_webhook_stats'),
            'permission_callback' => array($this, 'check_admin_permission')
        ));
    }
    
    /**
     * Gestisce le richieste webhook principali
     *
     * @param WP_REST_Request $request Oggetto richiesta
     * @return WP_REST_Response Risposta
     */
    public function handle_webhook_request($request) {
        $method = $request->get_method();
        
        // Log della richiesta in entrata
        $this->log_webhook_request($request);
        
        if ($method === 'GET') {
            // Webhook verification (per alcuni provider)
            return $this->handle_webhook_verification($request);
        } elseif ($method === 'POST') {
            // Processamento messaggio
            return $this->handle_message_webhook($request);
        }
        
        return new WP_REST_Response(array(
            'status' => 'error',
            'message' => 'Metodo non supportato'
        ), 405);
    }
    
    /**
     * Gestisce la verifica del webhook (GET)
     *
     * @param WP_REST_Request $request Oggetto richiesta
     * @return WP_REST_Response Risposta di verifica
     */
    private function handle_webhook_verification($request) {
        $params = $request->get_params();
        
        // Verifica challenge per Meta/Facebook
        if (isset($params['hub_mode']) && isset($params['hub_challenge']) && isset($params['hub_verify_token'])) {
            $mode = $params['hub_mode'];
            $token = $params['hub_verify_token'];
            $challenge = $params['hub_challenge'];
            
            $verify_token = get_option('wapower_webhook_verify_token', '');
            
            if ($mode === 'subscribe' && $token === $verify_token) {
                $this->debug_log("Webhook verification successful");
                return new WP_REST_Response($challenge, 200);
            } else {
                $this->debug_log("Webhook verification failed - token mismatch");
                return new WP_REST_Response('Forbidden', 403);
            }
        }
        
        // Risposta generica per ping/test
        return new WP_REST_Response(array(
            'status' => 'ok',
            'message' => 'WAPower Webhook endpoint is active',
            'timestamp' => time(),
            'version' => WAPOWER_VERSION
        ), 200);
    }
    
    /**
     * Gestisce i webhook dei messaggi (POST)
     *
     * @param WP_REST_Request $request Oggetto richiesta
     * @return WP_REST_Response Risposta
     */
    private function handle_message_webhook($request) {
        try {
            // Ottieni il body della richiesta
            $body = $request->get_body();
            $headers = $request->get_headers();
            
            if (empty($body)) {
                throw new Exception('Webhook body vuoto');
            }
            
            // Decodifica i dati JSON
            $webhook_data = json_decode($body, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Dati JSON non validi: ' . json_last_error_msg());
            }
            
            // Identifica il tenant dalla richiesta
            $tenant = $this->identify_tenant($request, $webhook_data);
            if (is_wp_error($tenant)) {
                throw new Exception($tenant->get_error_message());
            }
            
            // Verifica la sicurezza del webhook
            $security_check = $this->verify_webhook_security($request, $body, $tenant);
            if (is_wp_error($security_check)) {
                throw new Exception($security_check->get_error_message());
            }
            
            // Estrai i dati del messaggio
            $message_data = $this->extract_message_data($webhook_data);
            if (empty($message_data)) {
                // Nessun messaggio da processare (potrebbe essere un evento di stato)
                return new WP_REST_Response(array('status' => 'ok'), 200);
            }
            
            // Verifica che sia un messaggio in entrata
            if (!$this->is_incoming_message($message_data)) {
                $this->debug_log("Skipping outgoing message or status update");
                return new WP_REST_Response(array('status' => 'ok'), 200);
            }
            
            // Verifica limiti del piano
            $plan_manager = WAPower_Plan_Manager::getInstance();
            if ($plan_manager->check_plan_limit($tenant->id, 'messages_per_month')) {
                $this->debug_log("Message limit exceeded for tenant: " . $tenant->id);
                return new WP_REST_Response(array(
                    'status' => 'error', 
                    'message' => 'Limite messaggi raggiunto'
                ), 429);
            }
            
            // Processa il messaggio tramite l'hook globale
            do_action('wapower_global_webhook_message', $message_data, $tenant);
            
            // Registra la ricezione del messaggio
            $this->log_webhook_message($tenant->id, $message_data);
            
            return new WP_REST_Response(array(
                'status' => 'success',
                'message' => 'Messaggio processato correttamente'
            ), 200);
            
        } catch (Exception $e) {
            $this->debug_log("Webhook error: " . $e->getMessage());
            
            return new WP_REST_Response(array(
                'status' => 'error',
                'message' => $e->getMessage()
            ), 400);
        }
    }
    
    /**
     * Identifica il tenant dalla richiesta webhook
     *
     * @param WP_REST_Request $request Richiesta
     * @param array $webhook_data Dati webhook
     * @return object|WP_Error Oggetto tenant o errore
     */
    private function identify_tenant($request, $webhook_data) {
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        
        // Metodo 1: Parametro tenant_id nell'URL
        $tenant_id = $request->get_param('tenant_id');
        if ($tenant_id) {
            $tenant = $tenant_manager->get_tenant($tenant_id);
            if ($tenant) {
                return $tenant;
            }
        }
        
        // Metodo 2: Header personalizzato
        $headers = $request->get_headers();
        if (isset($headers['x_tenant_id'])) {
            $tenant_id = $headers['x_tenant_id'][0];
            $tenant = $tenant_manager->get_tenant($tenant_id);
            if ($tenant) {
                return $tenant;
            }
        }
        
        // Metodo 3: Identificazione da webhook_secret nel payload
        if (isset($webhook_data['tenant_secret'])) {
            $tenants = $tenant_manager->get_tenants();
            foreach ($tenants as $tenant) {
                if ($tenant->webhook_secret === $webhook_data['tenant_secret']) {
                    return $tenant;
                }
            }
        }
        
        // Metodo 4: Usa tenant di default se configurato
        $default_tenant_id = get_option('wapower_default_tenant_id');
        if ($default_tenant_id) {
            $tenant = $tenant_manager->get_tenant($default_tenant_id);
            if ($tenant) {
                return $tenant;
            }
        }
        
        return new WP_Error('tenant_not_found', 'Impossibile identificare il tenant per questo webhook');
    }
    
    /**
     * Verifica la sicurezza del webhook
     *
     * @param WP_REST_Request $request Richiesta
     * @param string $body Body della richiesta
     * @param object $tenant Oggetto tenant
     * @return bool|WP_Error True se valido, errore altrimenti
     */
    private function verify_webhook_security($request, $body, $tenant) {
        $headers = $request->get_headers();
        
        // Verifica signature HMAC se presente
        if (isset($headers['x_hub_signature_256'])) {
            $signature = $headers['x_hub_signature_256'][0];
            $expected_signature = hash_hmac('sha256', $body, $tenant->webhook_secret);
            
            if (!hash_equals('sha256=' . $expected_signature, $signature)) {
                return new WP_Error('invalid_signature', 'Signature webhook non valida');
            }
        }
        
        // Verifica IP whitelisting se configurato
        $allowed_ips = get_option('wapower_webhook_allowed_ips', array());
        if (!empty($allowed_ips)) {
            $client_ip = $this->get_client_ip();
            if (!in_array($client_ip, $allowed_ips)) {
                return new WP_Error('ip_not_allowed', 'IP non autorizzato: ' . $client_ip);
            }
        }
        
        // Verifica rate limiting
        $rate_limit = $this->check_webhook_rate_limit($tenant->id);
        if (is_wp_error($rate_limit)) {
            return $rate_limit;
        }
        
        return true;
    }
    
    /**
     * Estrae i dati del messaggio dal payload del webhook
     *
     * @param array $webhook_data Dati del webhook
     * @return array|null Dati del messaggio o null se non trovato
     */
    private function extract_message_data($webhook_data) {
        // Formato Meta/WhatsApp Business API
        if (isset($webhook_data['entry']) && is_array($webhook_data['entry'])) {
            foreach ($webhook_data['entry'] as $entry) {
                if (isset($entry['changes'])) {
                    foreach ($entry['changes'] as $change) {
                        if (isset($change['value']['messages'])) {
                            foreach ($change['value']['messages'] as $message) {
                                return $this->normalize_message_data($message, 'meta');
                            }
                        }
                    }
                }
            }
        }
        
        // Formato generico per altri provider
        if (isset($webhook_data['message'])) {
            return $this->normalize_message_data($webhook_data, 'generic');
        }
        
        // Formato diretto
        if (isset($webhook_data['phone']) && isset($webhook_data['text'])) {
            return $this->normalize_message_data($webhook_data, 'direct');
        }
        
        return null;
    }
    
    /**
     * Normalizza i dati del messaggio in un formato standard
     *
     * @param array $raw_data Dati grezzi del messaggio
     * @param string $format Formato del provider
     * @return array Dati normalizzati
     */
    private function normalize_message_data($raw_data, $format) {
        $normalized = array(
            'message_id' => '',
            'phone' => '',
            'message' => '',
            'type' => 'text',
            'timestamp' => time(),
            'raw_data' => $raw_data
        );
        
        switch ($format) {
            case 'meta':
                $normalized['message_id'] = isset($raw_data['id']) ? $raw_data['id'] : '';
                $normalized['phone'] = isset($raw_data['from']) ? $raw_data['from'] : '';
                $normalized['timestamp'] = isset($raw_data['timestamp']) ? intval($raw_data['timestamp']) : time();
                
                if (isset($raw_data['text']['body'])) {
                    $normalized['message'] = $raw_data['text']['body'];
                    $normalized['type'] = 'text';
                } elseif (isset($raw_data['image'])) {
                    $normalized['message'] = isset($raw_data['image']['caption']) ? $raw_data['image']['caption'] : '[Immagine]';
                    $normalized['type'] = 'image';
                } elseif (isset($raw_data['voice'])) {
                    $normalized['message'] = '[Messaggio vocale]';
                    $normalized['type'] = 'voice';
                }
                break;
                
            case 'generic':
                $normalized['phone'] = isset($raw_data['message']['from']) ? $raw_data['message']['from'] : $raw_data['from'];
                $normalized['message'] = isset($raw_data['message']['text']) ? $raw_data['message']['text'] : $raw_data['message'];
                $normalized['message_id'] = isset($raw_data['message']['id']) ? $raw_data['message']['id'] : uniqid();
                break;
                
            case 'direct':
                $normalized['phone'] = $raw_data['phone'];
                $normalized['message'] = isset($raw_data['text']) ? $raw_data['text'] : $raw_data['message'];
                $normalized['message_id'] = isset($raw_data['message_id']) ? $raw_data['message_id'] : uniqid();
                break;
        }
        
        return $normalized;
    }
    
    /**
     * Verifica se il messaggio è in entrata
     *
     * @param array $message_data Dati del messaggio
     * @return bool True se è un messaggio in entrata
     */
    private function is_incoming_message($message_data) {
        // Se c'è un flag esplicito
        if (isset($message_data['direction'])) {
            return $message_data['direction'] === 'incoming';
        }
        
        // Se è presente il testo del messaggio, presumiamo sia in entrata
        if (!empty($message_data['message'])) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Verifica i permessi per il webhook
     *
     * @param WP_REST_Request $request Richiesta
     * @return bool True se autorizzato
     */
    public function verify_webhook_permission($request) {
        // I webhook sono sempre accessibili dall'esterno
        // La sicurezza è gestita dalla verifica delle signature
        return true;
    }
    
    /**
     * Verifica i permessi admin
     *
     * @param WP_REST_Request $request Richiesta
     * @return bool True se admin
     */
    public function check_admin_permission($request) {
        return current_user_can('manage_options');
    }
    
    /**
     * Gestisce webhook di test
     *
     * @param WP_REST_Request $request Richiesta
     * @return WP_REST_Response Risposta di test
     */
    public function handle_test_webhook($request) {
        return new WP_REST_Response(array(
            'status' => 'ok',
            'message' => 'Test webhook funzionante',
            'plugin_version' => WAPOWER_VERSION,
            'timestamp' => current_time('mysql'),
            'request_ip' => $this->get_client_ip()
        ), 200);
    }
    
    /**
     * Ottiene statistiche sui webhook
     *
     * @param WP_REST_Request $request Richiesta
     * @return WP_REST_Response Statistiche
     */
    public function get_webhook_stats($request) {
        global $wpdb;
        
        // Statistiche degli ultimi 7 giorni
        $stats = $wpdb->get_results(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM " . WAPOWER_CONVERSATIONS_TABLE . " 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
             GROUP BY DATE(created_at) 
             ORDER BY date DESC"
        );
        
        $total_messages_today = $wpdb->get_var(
            "SELECT COUNT(*) FROM " . WAPOWER_CONVERSATIONS_TABLE . " 
             WHERE DATE(created_at) = CURDATE()"
        );
        
        return new WP_REST_Response(array(
            'daily_stats' => $stats,
            'total_messages_today' => intval($total_messages_today),
            'webhook_url' => WAPOWER_GLOBAL_WEBHOOK_URL
        ), 200);
    }
    
    /**
     * Gestisce i redirect interni per short URL
     */
    public function handle_internal_redirects() {
        $request_uri = $_SERVER['REQUEST_URI'];
        
        // Verifica se è una richiesta per un redirect WAPower
        if (strpos($request_uri, '/wapower-redirect/') !== false) {
            $path_parts = explode('/wapower-redirect/', $request_uri);
            if (isset($path_parts[1])) {
                $redirect_code = sanitize_text_field($path_parts[1]);
                $redirect_code = strtok($redirect_code, '?'); // Rimuovi query string
                
                $this->handle_redirect($redirect_code);
            }
        }
    }
    
    /**
     * Gestisce un singolo redirect
     *
     * @param string $redirect_code Codice del redirect
     */
    private function handle_redirect($redirect_code) {
        $internal_redirects = get_option('wapower_internal_redirects', array());
        
        if (isset($internal_redirects[$redirect_code])) {
            $redirect_data = $internal_redirects[$redirect_code];
            $target_url = $redirect_data['url'];
            
            // Log del click se abilitato
            if (get_option('wapower_log_redirect_clicks', true)) {
                $this->log_redirect_click($redirect_code, $redirect_data);
            }
            
            // Effettua il redirect
            wp_redirect($target_url, 302);
            exit;
        } else {
            // Redirect non trovato
            wp_redirect(home_url(), 404);
            exit;
        }
    }
    
    /**
     * Logga un click su un redirect
     *
     * @param string $redirect_code Codice del redirect
     * @param array $redirect_data Dati del redirect
     */
    private function log_redirect_click($redirect_code, $redirect_data) {
        global $wpdb;
        
        if (isset($redirect_data['tenant_id'])) {
            $wpdb->insert(
                WAPOWER_QR_LOGS_TABLE,
                array(
                    'tenant_id' => $redirect_data['tenant_id'],
                    'phone_number' => '',
                    'message_text' => 'QR Click',
                    'short_url' => home_url('/wapower-redirect/' . $redirect_code),
                    'qr_generated' => 0,
                    'message_sent' => 0,
                    'send_method' => 'click',
                    'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '',
                    'ip_address' => $this->get_client_ip()
                )
            );
        }
    }
    
    /**
     * Verifica rate limiting per webhook
     *
     * @param int $tenant_id ID del tenant
     * @return bool|WP_Error True se ok, errore se rate limit superato
     */
    private function check_webhook_rate_limit($tenant_id) {
        $rate_limit_key = "wapower_webhook_rate_{$tenant_id}";
        $requests_count = intval(get_transient($rate_limit_key));
        $max_requests = get_option('wapower_webhook_rate_limit', 100); // richieste per minuto
        
        if ($requests_count >= $max_requests) {
            return new WP_Error('webhook_rate_limit', 'Rate limit webhook superato');
        }
        
        // Incrementa il contatore
        set_transient($rate_limit_key, $requests_count + 1, 60); // 1 minuto
        
        return true;
    }
    
    /**
     * Logga una richiesta webhook
     *
     * @param WP_REST_Request $request Richiesta
     */
    private function log_webhook_request($request) {
        if (get_option('wapower_log_webhook_requests', false)) {
            $log_data = array(
                'method' => $request->get_method(),
                'uri' => $request->get_route(),
                'params' => $request->get_params(),
                'ip' => $this->get_client_ip(),
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''
            );
            
            $this->debug_log("Webhook request: " . wp_json_encode($log_data));
        }
    }
    
    /**
     * Logga un messaggio ricevuto via webhook
     *
     * @param int $tenant_id ID del tenant
     * @param array $message_data Dati del messaggio
     */
    private function log_webhook_message($tenant_id, $message_data) {
        if (get_option('wapower_log_webhook_messages', true)) {
            $this->debug_log("Webhook message processed - Tenant: $tenant_id, From: " . $message_data['phone'] . ", Message: " . substr($message_data['message'], 0, 50));
        }
    }
    
    /**
     * Ottiene l'IP del client
     *
     * @return string IP del client
     */
    private function get_client_ip() {
        $ip_keys = array(
            'HTTP_CF_CONNECTING_IP',     // Cloudflare
            'HTTP_CLIENT_IP',            // Proxy
            'HTTP_X_FORWARDED_FOR',      // Load Balancer/Proxy
            'HTTP_X_FORWARDED',          // Proxy
            'HTTP_X_CLUSTER_CLIENT_IP',  // Cluster
            'HTTP_FORWARDED_FOR',        // Proxy
            'HTTP_FORWARDED',            // Proxy
            'REMOTE_ADDR'                // Standard
        );
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }
    
    /**
     * Debug logging
     *
     * @param string $message Messaggio da loggare
     */
    private function debug_log($message) {
        if (get_option('wapower_webhook_logging_enabled', true)) {
            $log_file = WP_CONTENT_DIR . '/wapower-webhook-debug.log';
            $timestamp = date('[Y-m-d H:i:s]');
            error_log("$timestamp WAPower Webhook: $message\n", 3, $log_file);
        }
    }
}