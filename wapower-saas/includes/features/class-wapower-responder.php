<?php
/**
 * Classe per il risponditore automatico di WhatsApp
 * Basata su WA_Message_Processor da whatsapp-triggers
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_Responder {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_Responder
     */
    private static $instance = null;
    
    /**
     * Triggers caricati per il tenant corrente
     *
     * @var array
     */
    private $triggers = array();
    
    /**
     * Risposte del bot (per evitare loop)
     *
     * @var array
     */
    private $bot_responses = array();
    
    /**
     * Impostazioni del tenant corrente
     *
     * @var array
     */
    private $tenant_settings = array();
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_Responder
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
     * @return WAPower_Responder
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        // Registra l'hook per processare i messaggi dal webhook
        add_action('wapower_global_webhook_message', array($this, 'process_message'), 10, 2);
    }
    
    /**
     * Processa un messaggio in entrata
     *
     * @param array $message_data Dati del messaggio
     * @param object $tenant Oggetto tenant
     * @return bool|WP_Error True se processato correttamente
     */
    public function process_message($message_data, $tenant) {
        // Debug logging
        $this->debug_log("Starting message processing for tenant: " . $tenant->id);
        
        // Carica le impostazioni del tenant
        $this->load_tenant_settings($tenant);
        
        // Verifica se il risponditore è abilitato
        if (!$this->is_responder_enabled()) {
            $this->debug_log("Responder disabled for tenant: " . $tenant->id);
            return false;
        }
        
        // Carica i triggers per il tenant
        $this->load_triggers($tenant);
        
        // Validazione input base
        if (empty($message_data['message']) || empty($message_data['phone'])) {
            $this->debug_log("Invalid message data - missing message or phone");
            return new WP_Error('invalid_data', 'Dati messaggio non validi');
        }
        
        $message = trim($message_data['message']);
        $phone = sanitize_text_field($message_data['phone']);
        
        // Anti-loop: evita di rispondere ai propri messaggi
        if ($this->is_bot_message($message)) {
            $this->debug_log("Skipping bot message to avoid loop");
            return false;
        }
        
        // Verifica regole di frequenza
        if (!$this->should_process_response($tenant->id, $phone)) {
            $this->debug_log("Frequency rules prevent response");
            return false;
        }
        
        // Logga la conversazione in entrata
        $this->log_conversation($tenant->id, $phone, $message, 'incoming');
        
        // Registra utilizzo per statistiche
        WAPower_Tenant_Manager::getInstance()->log_usage($tenant->id, 'messages_received', 1);
        
        // Gestisci sessioni attive o processa triggers
        $session_data = $this->get_user_session($tenant->id, $phone);
        
        if ($session_data) {
            $response = $this->handle_session_state($session_data, $message, $phone, $tenant);
        } else {
            $response = $this->handle_triggers($message, $phone, $tenant);
        }
        
        // Se non c'è risposta, usa quella di default
        if (empty($response)) {
            $response = $this->get_default_response();
        }
        
        if (!empty($response)) {
            return $this->send_response($tenant, $phone, $response);
        }
        
        return false;
    }
    
    /**
     * Carica le impostazioni del tenant
     *
     * @param object $tenant Oggetto tenant
     */
    private function load_tenant_settings($tenant) {
        $settings = WAPowerSaaS::robust_json_decode($tenant->settings, true, array());
        
        // Debug patch: forza modalità 'always' se configurato globalmente
        $global_force_always = get_option('wapower_debug_force_always', false);
        if ($global_force_always && isset($settings['responder']['frequency'])) {
            $settings['responder']['frequency'] = 'always';
            $this->debug_log("Debug patch: forcing frequency to 'always'");
        }
        
        $this->tenant_settings = isset($settings['responder']) ? $settings['responder'] : array();
        
        // Default settings se non presenti
        if (empty($this->tenant_settings)) {
            $this->tenant_settings = array(
                'enabled' => true,
                'frequency' => 'always',
                'message_count' => 1,
                'default_response' => get_option('wapower_default_response', ''),
                'custom_commands' => array()
            );
        }
    }
    
    /**
     * Carica i triggers per il tenant
     *
     * @param object $tenant Oggetto tenant
     */
    private function load_triggers($tenant) {
        $this->triggers = array();
        $this->bot_responses = array();
        
        // Triggers di default
        $default_triggers = array(
            'help' => array(
                'type' => 'text',
                'response' => "📋 *Comandi disponibili:*\n\n🔹 help - Mostra questo menu\n🔹 start - Messaggio di benvenuto\n🔹 ciao - Saluto\n\nPer altre domande scrivi il tuo messaggio e ti risponderemo al più presto!"
            ),
            'start' => array(
                'type' => 'action',
                'action' => 'send_welcome',
                'response' => "👋 Benvenuto! Sono il tuo assistente virtuale WhatsApp.\n\nScrivi *help* per vedere i comandi disponibili o invia il tuo messaggio per ricevere assistenza."
            ),
            'ciao' => array(
                'type' => 'text',
                'response' => "👋 Ciao! Come posso aiutarti oggi?"
            )
        );
        
        // Aggiungi triggers personalizzati dal tenant
        $custom_commands = isset($this->tenant_settings['custom_commands']) ? $this->tenant_settings['custom_commands'] : array();
        
        if (is_array($custom_commands)) {
            foreach ($custom_commands as $command) {
                if (isset($command['keyword']) && isset($command['response'])) {
                    $keyword = strtolower(trim($command['keyword']));
                    $default_triggers[$keyword] = array(
                        'type' => 'text',
                        'response' => $command['response']
                    );
                }
            }
        }
        
        // Normalizza tutti i triggers
        foreach ($default_triggers as $keyword => $trigger) {
            $this->triggers[strtolower($keyword)] = $trigger;
            if (isset($trigger['response'])) {
                $this->bot_responses[] = $trigger['response'];
            }
        }
        
        $this->debug_log("Loaded " . count($this->triggers) . " triggers for tenant");
    }
    
    /**
     * Verifica se il risponditore è abilitato
     *
     * @return bool
     */
    private function is_responder_enabled() {
        return isset($this->tenant_settings['enabled']) && $this->tenant_settings['enabled'];
    }
    
    /**
     * Verifica se il messaggio è stato inviato dal bot (anti-loop)
     *
     * @param string $message Messaggio da verificare
     * @return bool
     */
    private function is_bot_message($message) {
        foreach ($this->bot_responses as $bot_response) {
            if (trim($message) === trim($bot_response)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Verifica se deve processare la risposta secondo le regole di frequenza
     *
     * @param int $tenant_id ID del tenant
     * @param string $phone Numero di telefono
     * @return bool
     */
    private function should_process_response($tenant_id, $phone) {
        $frequency = isset($this->tenant_settings['frequency']) ? $this->tenant_settings['frequency'] : 'always';
        
        switch ($frequency) {
            case 'disabled':
                return false;
                
            case 'always':
                return true;
                
            case 'new_conversation':
                // Permetti solo il primo messaggio o dopo 24 ore
                $transient_key = "wapower_convo_{$tenant_id}_{$phone}";
                $last_conversation = get_transient($transient_key);
                
                if ($last_conversation) {
                    return false;
                }
                
                // Imposta transient per 24 ore
                set_transient($transient_key, time(), 24 * HOUR_IN_SECONDS);
                return true;
                
            case 'time_based':
                // Una risposta per periodo della giornata (mattina, pomeriggio, sera, notte)
                $hour = intval(date('H'));
                $period = 'night';
                
                if ($hour >= 6 && $hour < 12) {
                    $period = 'morning';
                } elseif ($hour >= 12 && $hour < 18) {
                    $period = 'afternoon';
                } elseif ($hour >= 18 && $hour < 24) {
                    $period = 'evening';
                }
                
                $transient_key = "wapower_timebase_{$tenant_id}_{$phone}_" . date('Y-m-d') . "_$period";
                $responded = get_transient($transient_key);
                
                if ($responded) {
                    return false;
                }
                
                // Imposta transient fino alla fine del periodo
                $end_of_period = strtotime('tomorrow') - time();
                set_transient($transient_key, time(), $end_of_period);
                return true;
                
            case 'message_count':
                // Risponde solo quando raggiunge la soglia di messaggi
                $message_count = isset($this->tenant_settings['message_count']) ? intval($this->tenant_settings['message_count']) : 1;
                $transient_key = "wapower_count_{$tenant_id}_{$phone}_" . date('Y-m-d');
                $count = intval(get_transient($transient_key)) + 1;
                
                set_transient($transient_key, $count, DAY_IN_SECONDS);
                
                return $count >= $message_count;
                
            default:
                return true;
        }
    }
    
    /**
     * Gestisce le sessioni attive dell'utente
     *
     * @param array $session_data Dati della sessione
     * @param string $message Messaggio
     * @param string $phone Numero di telefono
     * @param object $tenant Oggetto tenant
     * @return string Risposta da inviare
     */
    private function handle_session_state($session_data, $message, $phone, $tenant) {
        // Per ora ritorniamo una risposta standard per le sessioni
        // Qui si può implementare logica più complessa per conversazioni multi-step
        $this->debug_log("Handling session state for phone: $phone");
        
        // Aggiorna la sessione con il nuovo messaggio
        $this->update_user_session($session_data['session_token'], array(
            'last_message' => $message,
            'message_count' => intval($session_data['message_count']) + 1
        ));
        
        return "Sto elaborando la tua richiesta in una sessione attiva. Ti rispondo a breve!";
    }
    
    /**
     * Gestisce i triggers per il messaggio
     *
     * @param string $message Messaggio
     * @param string $phone Numero di telefono
     * @param object $tenant Oggetto tenant
     * @return string Risposta da inviare
     */
    private function handle_triggers($message, $phone, $tenant) {
        $message_lower = strtolower(trim($message));
        
        // Exact match
        if (isset($this->triggers[$message_lower])) {
            $trigger = $this->triggers[$message_lower];
            return $this->execute_trigger($trigger, $message, $phone, $tenant);
        }
        
        // Prefix match
        foreach ($this->triggers as $keyword => $trigger) {
            if (strpos($message_lower, $keyword) === 0) {
                return $this->execute_trigger($trigger, $message, $phone, $tenant);
            }
        }
        
        return ''; // Nessun trigger trovato
    }
    
    /**
     * Esegue un trigger
     *
     * @param array $trigger Dati del trigger
     * @param string $message Messaggio originale
     * @param string $phone Numero di telefono
     * @param object $tenant Oggetto tenant
     * @return string Risposta da inviare
     */
    private function execute_trigger($trigger, $message, $phone, $tenant) {
        if (isset($trigger['action'])) {
            // Esegui azione speciale
            switch ($trigger['action']) {
                case 'send_welcome':
                    return $this->send_welcome_message($phone, $tenant);
                default:
                    return isset($trigger['response']) ? $trigger['response'] : '';
            }
        }
        
        return isset($trigger['response']) ? $trigger['response'] : '';
    }
    
    /**
     * Invia il messaggio di benvenuto
     *
     * @param string $phone Numero di telefono
     * @param object $tenant Oggetto tenant
     * @return string Messaggio di benvenuto
     */
    private function send_welcome_message($phone, $tenant) {
        $welcome_message = "🎉 *Benvenuto in " . $tenant->name . "!*\n\n";
        $welcome_message .= "Sono qui per aiutarti. Ecco cosa posso fare per te:\n\n";
        $welcome_message .= "📱 Rispondere alle tue domande\n";
        $welcome_message .= "📋 Fornirti informazioni\n";
        $welcome_message .= "🔄 Gestire le tue richieste\n\n";
        $welcome_message .= "Scrivi *help* per vedere tutti i comandi disponibili!";
        
        return $welcome_message;
    }
    
    /**
     * Ottiene la risposta di default
     *
     * @return string
     */
    private function get_default_response() {
        $default = isset($this->tenant_settings['default_response']) ? $this->tenant_settings['default_response'] : '';
        
        if (empty($default)) {
            $default = get_option('wapower_default_response', 'Grazie per il tuo messaggio. Ti risponderemo al più presto!');
        }
        
        return $default;
    }
    
    /**
     * Invia la risposta tramite API
     *
     * @param object $tenant Oggetto tenant
     * @param string $phone Numero di telefono
     * @param string $response Messaggio di risposta
     * @return bool|WP_Error True se inviato correttamente
     */
    private function send_response($tenant, $phone, $response) {
        $api_handler = WAPower_API_Handler::getInstance();
        
        // Verifica rate limiting
        $rate_limit_key = "wapower_rate_limit_{$tenant->id}";
        $last_message_time = get_transient($rate_limit_key);
        $rate_limit_delay = get_option('wapower_rate_limit_delay', 2); // secondi
        
        if ($last_message_time && (time() - $last_message_time) < $rate_limit_delay) {
            $this->debug_log("Rate limit exceeded, waiting...");
            sleep($rate_limit_delay);
        }
        
        // Invia il messaggio
        $result = $api_handler->send_message($tenant, $phone, $response);
        
        if (is_wp_error($result)) {
            $this->debug_log("Failed to send message: " . $result->get_error_message());
            return $result;
        }
        
        // Aggiorna rate limiting
        set_transient($rate_limit_key, time(), 300); // 5 minuti
        
        // Logga la risposta inviata
        $this->log_conversation($tenant->id, $phone, $response, 'outgoing');
        
        // Registra utilizzo per statistiche
        WAPower_Tenant_Manager::getInstance()->log_usage($tenant->id, 'messages_sent', 1);
        WAPower_Tenant_Manager::getInstance()->log_usage($tenant->id, 'auto_responses', 1);
        
        $this->debug_log("Response sent successfully");
        return true;
    }
    
    /**
     * Logga una conversazione
     *
     * @param int $tenant_id ID del tenant
     * @param string $phone Numero di telefono
     * @param string $message Messaggio
     * @param string $type Tipo ('incoming' o 'outgoing')
     */
    private function log_conversation($tenant_id, $phone, $message, $type) {
        global $wpdb;
        
        $conversation_id = md5($tenant_id . '_' . $phone);
        
        // Verifica se la conversazione esiste
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_CONVERSATIONS_TABLE . " WHERE tenant_id = %d AND conversation_id = %s",
            $tenant_id, $conversation_id
        ));
        
        if ($existing) {
            // Aggiorna la conversazione esistente
            $wpdb->update(
                WAPOWER_CONVERSATIONS_TABLE,
                array(
                    'last_message_text' => $message,
                    'last_message_type' => $type,
                    'message_count' => $existing->message_count + 1
                ),
                array('id' => $existing->id),
                array('%s', '%s', '%d'),
                array('%d')
            );
        } else {
            // Crea una nuova conversazione
            $wpdb->insert(
                WAPOWER_CONVERSATIONS_TABLE,
                array(
                    'tenant_id' => $tenant_id,
                    'conversation_id' => $conversation_id,
                    'contact_phone' => $phone,
                    'last_message_text' => $message,
                    'last_message_type' => $type,
                    'message_count' => 1
                ),
                array('%d', '%s', '%s', '%s', '%s', '%d')
            );
        }
    }
    
    /**
     * Ottiene i dati di sessione per un utente
     *
     * @param int $tenant_id ID del tenant
     * @param string $phone Numero di telefono
     * @return array|null Dati della sessione o null se non esiste
     */
    private function get_user_session($tenant_id, $phone) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . WAPOWER_SESSIONS_TABLE . " 
             WHERE tenant_id = %d AND contact_phone = %s AND expires_at > NOW() 
             ORDER BY created_at DESC LIMIT 1",
            $tenant_id, $phone
        ), ARRAY_A);
    }
    
    /**
     * Aggiorna i dati di sessione
     *
     * @param string $session_token Token della sessione
     * @param array $data Nuovi dati da aggiornare
     */
    private function update_user_session($session_token, $data) {
        global $wpdb;
        
        $session_data = get_transient("wapower_session_$session_token");
        if ($session_data) {
            $session_data = array_merge($session_data, $data);
            set_transient("wapower_session_$session_token", $session_data, 3600); // 1 ora
        }
    }
    
    /**
     * Debug logging
     *
     * @param string $message Messaggio da loggare
     */
    private function debug_log($message) {
        if (get_option('wapower_logging_enabled', true)) {
            $log_file = WP_CONTENT_DIR . '/wapower-debug.log';
            $timestamp = date('[Y-m-d H:i:s]');
            error_log("$timestamp WAPower Responder: $message\n", 3, $log_file);
        }
    }
}