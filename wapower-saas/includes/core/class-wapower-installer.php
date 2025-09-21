<?php
/**
 * Classe per l'installazione e gestione del database
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_Installer {
    
    /**
     * Esegue l'installazione del plugin
     */
    public static function install() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Crea le tabelle
        self::create_tenants_table($charset_collate);
        self::create_plans_table($charset_collate);
        self::create_usage_stats_table($charset_collate);
        self::create_conversations_table($charset_collate);
        self::create_sessions_table($charset_collate);
        self::create_forms_table($charset_collate);
        self::create_qr_logs_table($charset_collate);
        
        // Salva la versione del database
        update_option('wapower_db_version', WAPOWER_VERSION);
        
        // Crea le opzioni di default
        self::create_default_options();
    }
    
    /**
     * Crea la tabella dei tenant
     */
    private static function create_tenants_table($charset_collate) {
        global $wpdb;
        
        $sql = "CREATE TABLE " . WAPOWER_TENANTS_TABLE . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            slug varchar(100) NOT NULL UNIQUE,
            user_id int(11) NULL,
            plan_id int(11) NOT NULL DEFAULT 1,
            api_url varchar(500) DEFAULT '',
            api_token varchar(500) DEFAULT '',
            webhook_secret varchar(100) DEFAULT '',
            status enum('active','suspended','inactive') DEFAULT 'active',
            settings longtext DEFAULT '{}',
            usage_limits longtext DEFAULT '{}',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_slug (slug),
            INDEX idx_user_id (user_id),
            INDEX idx_plan_id (plan_id),
            INDEX idx_status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Crea la tabella dei piani
     */
    private static function create_plans_table($charset_collate) {
        global $wpdb;
        
        $sql = "CREATE TABLE " . WAPOWER_PLANS_TABLE . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            slug varchar(100) NOT NULL UNIQUE,
            price decimal(10,2) DEFAULT 0.00,
            currency varchar(3) DEFAULT 'EUR',
            billing_cycle enum('monthly','yearly','one-time') DEFAULT 'monthly',
            limits longtext DEFAULT '{}',
            features longtext DEFAULT '{}',
            is_active tinyint(1) DEFAULT 1,
            sort_order int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_slug (slug),
            INDEX idx_active (is_active)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Crea la tabella delle statistiche di utilizzo
     */
    private static function create_usage_stats_table($charset_collate) {
        global $wpdb;
        
        $sql = "CREATE TABLE " . WAPOWER_USAGE_STATS_TABLE . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            tenant_id int(11) NOT NULL,
            date date NOT NULL,
            messages_sent int(11) DEFAULT 0,
            messages_received int(11) DEFAULT 0,
            qr_codes_generated int(11) DEFAULT 0,
            api_calls int(11) DEFAULT 0,
            auto_responses int(11) DEFAULT 0,
            cost decimal(10,2) DEFAULT 0.00,
            details longtext DEFAULT '{}',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_tenant_date (tenant_id, date),
            INDEX idx_tenant_id (tenant_id),
            INDEX idx_date (date)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Crea la tabella delle conversazioni
     */
    private static function create_conversations_table($charset_collate) {
        global $wpdb;
        
        $sql = "CREATE TABLE " . WAPOWER_CONVERSATIONS_TABLE . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            tenant_id int(11) NOT NULL,
            conversation_id varchar(255) NOT NULL,
            contact_phone varchar(20) NOT NULL,
            contact_name varchar(255) DEFAULT '',
            last_message_text text DEFAULT '',
            last_message_type enum('incoming','outgoing') DEFAULT 'incoming',
            message_count int(11) DEFAULT 0,
            status enum('active','archived','blocked') DEFAULT 'active',
            metadata longtext DEFAULT '{}',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_tenant_conversation (tenant_id, conversation_id),
            INDEX idx_tenant_id (tenant_id),
            INDEX idx_contact_phone (contact_phone),
            INDEX idx_status (status)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Crea la tabella delle sessioni utente
     */
    private static function create_sessions_table($charset_collate) {
        global $wpdb;
        
        $sql = "CREATE TABLE " . WAPOWER_SESSIONS_TABLE . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            user_id int(11) NOT NULL,
            tenant_id int(11) NOT NULL,
            session_token varchar(255) NOT NULL UNIQUE,
            contact_phone varchar(20) NOT NULL,
            session_data longtext DEFAULT '{}',
            expires_at datetime NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_user_id (user_id),
            INDEX idx_tenant_id (tenant_id),
            INDEX idx_session_token (session_token),
            INDEX idx_contact_phone (contact_phone),
            INDEX idx_expires (expires_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Crea la tabella dei form QR
     */
    private static function create_forms_table($charset_collate) {
        global $wpdb;
        
        $sql = "CREATE TABLE " . WAPOWER_FORMS_TABLE . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            tenant_id int(11) NOT NULL,
            name varchar(255) NOT NULL,
            slug varchar(100) NOT NULL,
            form_config longtext DEFAULT '{}',
            form_settings longtext DEFAULT '{}',
            form_style longtext DEFAULT '',
            is_active tinyint(1) DEFAULT 1,
            created_by int(11) NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_tenant_slug (tenant_id, slug),
            INDEX idx_tenant_id (tenant_id),
            INDEX idx_active (is_active),
            INDEX idx_created_by (created_by)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Crea la tabella dei log QR
     */
    private static function create_qr_logs_table($charset_collate) {
        global $wpdb;
        
        $sql = "CREATE TABLE " . WAPOWER_QR_LOGS_TABLE . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            tenant_id int(11) NOT NULL,
            form_id int(11) NULL,
            phone_number varchar(20) NOT NULL,
            message_text text DEFAULT '',
            qr_code_url varchar(500) DEFAULT '',
            short_url varchar(500) DEFAULT '',
            qr_generated tinyint(1) DEFAULT 0,
            message_sent tinyint(1) DEFAULT 0,
            api_response text DEFAULT '',
            user_agent text DEFAULT '',
            ip_address varchar(45) DEFAULT '',
            send_method enum('qr','direct','api') DEFAULT 'qr',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_tenant_id (tenant_id),
            INDEX idx_form_id (form_id),
            INDEX idx_phone_number (phone_number),
            INDEX idx_created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Crea le opzioni di default
     */
    private static function create_default_options() {
        $default_options = array(
            'wapower_webhook_secret' => wp_generate_password(32, false),
            'wapower_default_response' => 'Ciao! Grazie per il tuo messaggio. Ti risponderemo al più presto.',
            'wapower_logging_enabled' => true,
            'wapower_rate_limit_per_minute' => 30,
            'wapower_max_sessions_per_tenant' => 1000,
            'wapower_remove_data_on_uninstall' => false
        );
        
        foreach ($default_options as $option => $value) {
            if (!get_option($option)) {
                add_option($option, $value);
            }
        }
    }
    
    /**
     * Disinstalla il plugin rimuovendo tutte le tabelle
     */
    public static function uninstall() {
        global $wpdb;
        
        $tables = array(
            WAPOWER_QR_LOGS_TABLE,
            WAPOWER_FORMS_TABLE,
            WAPOWER_SESSIONS_TABLE,
            WAPOWER_CONVERSATIONS_TABLE,
            WAPOWER_USAGE_STATS_TABLE,
            WAPOWER_PLANS_TABLE,
            WAPOWER_TENANTS_TABLE
        );
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
        
        // Rimuovi le opzioni
        $options = array(
            'wapower_db_version',
            'wapower_webhook_secret',
            'wapower_default_response',
            'wapower_logging_enabled',
            'wapower_rate_limit_per_minute',
            'wapower_max_sessions_per_tenant',
            'wapower_remove_data_on_uninstall'
        );
        
        foreach ($options as $option) {
            delete_option($option);
        }
    }
    
    /**
     * Aggiorna il database se necessario
     */
    public static function maybe_upgrade() {
        $installed_version = get_option('wapower_db_version', '0.0.0');
        
        if (version_compare($installed_version, WAPOWER_VERSION, '<')) {
            self::install();
        }
    }
}