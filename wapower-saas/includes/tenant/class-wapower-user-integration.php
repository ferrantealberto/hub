<?php
/**
 * Classe per l'integrazione tra utenti WordPress e tenant
 * Basata su WAsender_User_Integration
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

class WAPower_User_Integration {
    
    /**
     * Istanza singleton
     *
     * @var WAPower_User_Integration
     */
    private static $instance = null;
    
    /**
     * Restituisce l'istanza singleton
     *
     * @return WAPower_User_Integration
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
     * @return WAPower_User_Integration
     */
    public static function get_instance() {
        return self::getInstance();
    }
    
    /**
     * Costruttore privato
     */
    private function __construct() {
        // Hook per il profilo utente
        add_action('show_user_profile', array($this, 'add_tenant_profile_fields'));
        add_action('edit_user_profile', array($this, 'add_tenant_profile_fields'));
        add_action('personal_options_update', array($this, 'save_tenant_profile_fields'));
        add_action('edit_user_profile_update', array($this, 'save_tenant_profile_fields'));
        
        // AJAX per gestione connessioni tenant
        add_action('wp_ajax_wapower_connect_user_tenant', array($this, 'ajax_connect_user_tenant'));
        add_action('wp_ajax_wapower_disconnect_user_tenant', array($this, 'ajax_disconnect_user_tenant'));
        add_action('wp_ajax_wapower_get_user_tenant_info', array($this, 'ajax_get_user_tenant_info'));
        add_action('wp_ajax_wapower_get_available_tenants', array($this, 'ajax_get_available_tenants'));
        
        // Hook per la creazione di nuovi utenti
        add_action('user_register', array($this, 'handle_new_user_registration'));
        
        // Hook per l'eliminazione utenti
        add_action('delete_user', array($this, 'handle_user_deletion'));
        
        // Filtri per personalizzare l'esperienza utente
        add_filter('wp_nav_menu_items', array($this, 'add_tenant_menu_items'), 10, 2);
        add_filter('admin_bar_menu', array($this, 'add_tenant_admin_bar'), 100);
    }
    
    /**
     * Aggiunge campi tenant al profilo utente
     *
     * @param WP_User $user Oggetto utente
     */
    public function add_tenant_profile_fields($user) {
        // Solo admin può modificare le associazioni tenant
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $user_tenant = $tenant_manager->get_tenant_by_user($user->ID);
        $all_tenants = $tenant_manager->get_tenants(array('status' => 'active'));
        
        ?>
        <h3>Configurazione WAPower SaaS</h3>
        <table class="form-table">
            <tr>
                <th>
                    <label for="wapower_tenant_id">Tenant Associato</label>
                </th>
                <td>
                    <select id="wapower_tenant_id" name="wapower_tenant_id">
                        <option value="">Nessun tenant</option>
                        <?php foreach ($all_tenants as $tenant): ?>
                            <option value="<?php echo $tenant->id; ?>" 
                                    <?php selected($user_tenant ? $user_tenant->id : '', $tenant->id); ?>>
                                <?php echo esc_html($tenant->name . ' (' . $tenant->slug . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <?php if ($user_tenant): ?>
                        <p class="description">
                            <strong>Tenant attuale:</strong> <?php echo esc_html($user_tenant->name); ?><br>
                            <strong>Piano:</strong> 
                            <?php 
                            $plan_manager = WAPower_Plan_Manager::getInstance();
                            $plan = $plan_manager->get_plan($user_tenant->plan_id);
                            echo $plan ? esc_html($plan->name) : 'N/D';
                            ?><br>
                            <strong>Stato:</strong> 
                            <span class="tenant-status tenant-status-<?php echo $user_tenant->status; ?>">
                                <?php echo ucfirst($user_tenant->status); ?>
                            </span>
                        </p>
                    <?php else: ?>
                        <p class="description">
                            Questo utente non ha un tenant associato.
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
            
            <?php if ($user_tenant): ?>
            <tr>
                <th>
                    <label>Credenziali Tenant</label>
                </th>
                <td>
                    <div class="tenant-credentials">
                        <p>
                            <strong>Webhook Secret:</strong>
                            <input type="text" readonly value="<?php echo esc_attr($user_tenant->webhook_secret); ?>" 
                                   class="regular-text code" onclick="this.select();">
                        </p>
                        
                        <?php if (!empty($user_tenant->api_url)): ?>
                        <p>
                            <strong>API URL:</strong>
                            <input type="text" readonly value="<?php echo esc_attr($user_tenant->api_url); ?>" 
                                   class="large-text code" onclick="this.select();">
                        </p>
                        <?php endif; ?>
                        
                        <p class="description">
                            Queste credenziali sono necessarie per configurare i webhook e l'integrazione API.
                        </p>
                    </div>
                </td>
            </tr>
            
            <tr>
                <th>
                    <label>Statistiche Utilizzo</label>
                </th>
                <td>
                    <div id="user-tenant-stats-<?php echo $user->ID; ?>" class="user-tenant-stats">
                        <button type="button" class="button button-secondary load-user-stats" 
                                data-user-id="<?php echo $user->ID; ?>" data-tenant-id="<?php echo $user_tenant->id; ?>">
                            Carica Statistiche
                        </button>
                        <div class="stats-container" style="display: none;">
                            <!-- Statistiche caricate via AJAX -->
                        </div>
                    </div>
                </td>
            </tr>
            <?php endif; ?>
        </table>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('.load-user-stats').on('click', function() {
                var button = $(this);
                var userId = button.data('user-id');
                var tenantId = button.data('tenant-id');
                var container = button.siblings('.stats-container');
                
                button.prop('disabled', true).text('Caricamento...');
                
                $.post(ajaxurl, {
                    action: 'wapower_get_user_tenant_stats',
                    user_id: userId,
                    tenant_id: tenantId,
                    nonce: '<?php echo wp_create_nonce('wapower_user_integration'); ?>'
                }, function(response) {
                    if (response.success) {
                        container.html(response.data.html).show();
                        button.hide();
                    } else {
                        alert('Errore nel caricamento delle statistiche');
                        button.prop('disabled', false).text('Carica Statistiche');
                    }
                });
            });
        });
        </script>
        
        <style>
        .tenant-status {
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .tenant-status-active {
            background-color: #00a32a;
            color: white;
        }
        .tenant-status-suspended {
            background-color: #d63638;
            color: white;
        }
        .tenant-status-inactive {
            background-color: #646970;
            color: white;
        }
        .tenant-credentials input {
            margin: 5px 0;
        }
        </style>
        <?php
    }
    
    /**
     * Salva i campi tenant del profilo utente
     *
     * @param int $user_id ID dell'utente
     */
    public function save_tenant_profile_fields($user_id) {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $new_tenant_id = isset($_POST['wapower_tenant_id']) ? intval($_POST['wapower_tenant_id']) : 0;
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $current_tenant = $tenant_manager->get_tenant_by_user($user_id);
        
        // Se c'è un tenant attuale e ne viene selezionato uno diverso
        if ($current_tenant && $current_tenant->id != $new_tenant_id) {
            // Rimuovi l'associazione dal tenant attuale
            $tenant_manager->update_tenant($current_tenant->id, array('user_id' => null));
        }
        
        // Se viene selezionato un nuovo tenant
        if ($new_tenant_id > 0) {
            $new_tenant = $tenant_manager->get_tenant($new_tenant_id);
            if ($new_tenant) {
                // Associa il tenant al nuovo utente
                $tenant_manager->update_tenant($new_tenant_id, array('user_id' => $user_id));
                
                // Log dell'azione
                do_action('wapower_user_tenant_connected', $user_id, $new_tenant_id);
            }
        } else if ($current_tenant) {
            // Log della disconnessione
            do_action('wapower_user_tenant_disconnected', $user_id, $current_tenant->id);
        }
    }
    
    /**
     * AJAX: Connette utente a tenant
     */
    public function ajax_connect_user_tenant() {
        check_ajax_referer('wapower_user_integration', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $user_id = intval($_POST['user_id']);
        $tenant_id = intval($_POST['tenant_id']);
        
        if (!$user_id || !$tenant_id) {
            wp_send_json_error('Parametri mancanti');
        }
        
        // Verifica che l'utente esista
        $user = get_user_by('id', $user_id);
        if (!$user) {
            wp_send_json_error('Utente non trovato');
        }
        
        // Verifica che il tenant esista
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant($tenant_id);
        if (!$tenant) {
            wp_send_json_error('Tenant non trovato');
        }
        
        // Verifica che il tenant non sia già associato
        if ($tenant->user_id && $tenant->user_id != $user_id) {
            wp_send_json_error('Tenant già associato a un altro utente');
        }
        
        // Disassocia eventuali tenant precedenti dell'utente
        $current_tenant = $tenant_manager->get_tenant_by_user($user_id);
        if ($current_tenant) {
            $tenant_manager->update_tenant($current_tenant->id, array('user_id' => null));
        }
        
        // Associa il tenant all'utente
        $result = $tenant_manager->update_tenant($tenant_id, array('user_id' => $user_id));
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            do_action('wapower_user_tenant_connected', $user_id, $tenant_id);
            wp_send_json_success(array(
                'message' => 'Utente connesso al tenant con successo'
            ));
        }
    }
    
    /**
     * AJAX: Disconnette utente da tenant
     */
    public function ajax_disconnect_user_tenant() {
        check_ajax_referer('wapower_user_integration', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $user_id = intval($_POST['user_id']);
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant_by_user($user_id);
        
        if (!$tenant) {
            wp_send_json_error('Nessun tenant associato a questo utente');
        }
        
        $result = $tenant_manager->update_tenant($tenant->id, array('user_id' => null));
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        } else {
            do_action('wapower_user_tenant_disconnected', $user_id, $tenant->id);
            wp_send_json_success(array(
                'message' => 'Utente disconnesso dal tenant'
            ));
        }
    }
    
    /**
     * AJAX: Ottiene info tenant dell'utente
     */
    public function ajax_get_user_tenant_info() {
        check_ajax_referer('wapower_user_integration', 'nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Utente non autenticato');
        }
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant_by_user($user_id);
        
        if (!$tenant) {
            wp_send_json_success(array(
                'has_tenant' => false,
                'message' => 'Nessun tenant associato'
            ));
        }
        
        // Ottieni info piano
        $plan_manager = WAPower_Plan_Manager::getInstance();
        $plan = $plan_manager->get_plan($tenant->plan_id);
        
        wp_send_json_success(array(
            'has_tenant' => true,
            'tenant' => array(
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'status' => $tenant->status
            ),
            'plan' => $plan ? array(
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $plan->price,
                'currency' => $plan->currency
            ) : null
        ));
    }
    
    /**
     * AJAX: Ottiene tenant disponibili
     */
    public function ajax_get_available_tenants() {
        check_ajax_referer('wapower_user_integration', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permessi insufficienti');
        }
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        
        // Ottieni tutti i tenant attivi
        $all_tenants = $tenant_manager->get_tenants(array('status' => 'active'));
        
        // Filtra solo quelli non associati
        $available_tenants = array_filter($all_tenants, function($tenant) {
            return empty($tenant->user_id);
        });
        
        wp_send_json_success(array(
            'tenants' => array_values($available_tenants)
        ));
    }
    
    /**
     * Gestisce la registrazione di nuovi utenti
     *
     * @param int $user_id ID del nuovo utente
     */
    public function handle_new_user_registration($user_id) {
        // Hook per estensioni future
        do_action('wapower_new_user_registered', $user_id);
        
        // Se c'è un tenant di default configurato, associalo
        $default_tenant_id = get_option('wapower_auto_assign_tenant_id');
        if ($default_tenant_id) {
            $tenant_manager = WAPower_Tenant_Manager::getInstance();
            $tenant = $tenant_manager->get_tenant($default_tenant_id);
            
            // Solo se il tenant esiste ed è disponibile
            if ($tenant && !$tenant->user_id) {
                $tenant_manager->update_tenant($default_tenant_id, array('user_id' => $user_id));
                do_action('wapower_user_auto_assigned_tenant', $user_id, $default_tenant_id);
            }
        }
    }
    
    /**
     * Gestisce l'eliminazione degli utenti
     *
     * @param int $user_id ID dell'utente eliminato
     */
    public function handle_user_deletion($user_id) {
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant_by_user($user_id);
        
        if ($tenant) {
            // Comportamento configurabile
            $deletion_behavior = get_option('wapower_user_deletion_behavior', 'disconnect');
            
            switch ($deletion_behavior) {
                case 'delete_tenant':
                    $tenant_manager->delete_tenant($tenant->id);
                    do_action('wapower_tenant_deleted_with_user', $user_id, $tenant->id);
                    break;
                    
                case 'suspend_tenant':
                    $tenant_manager->update_tenant($tenant->id, array(
                        'user_id' => null,
                        'status' => 'suspended'
                    ));
                    do_action('wapower_tenant_suspended_with_user', $user_id, $tenant->id);
                    break;
                    
                case 'disconnect':
                default:
                    $tenant_manager->update_tenant($tenant->id, array('user_id' => null));
                    do_action('wapower_tenant_disconnected_with_user', $user_id, $tenant->id);
                    break;
            }
        }
    }
    
    /**
     * Aggiunge elementi al menu di navigazione
     *
     * @param string $items HTML degli elementi menu
     * @param object $args Argomenti del menu
     * @return string HTML modificato
     */
    public function add_tenant_menu_items($items, $args) {
        // Solo per utenti loggati
        if (!is_user_logged_in()) {
            return $items;
        }
        
        // Solo per menu principali (configurabile)
        $target_menus = get_option('wapower_menu_integration_locations', array('primary', 'main'));
        if (!in_array($args->theme_location, $target_menus)) {
            return $items;
        }
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant_by_user(get_current_user_id());
        
        if ($tenant && $tenant->status === 'active') {
            $menu_item = '<li class="menu-item wapower-menu-item">';
            $menu_item .= '<a href="' . admin_url('admin.php?page=wapower-tenant') . '">';
            $menu_item .= '<span class="dashicons dashicons-whatsapp"></span> Area WhatsApp';
            $menu_item .= '</a></li>';
            
            $items .= $menu_item;
        }
        
        return $items;
    }
    
    /**
     * Aggiunge elementi alla admin bar
     *
     * @param WP_Admin_Bar $wp_admin_bar Oggetto admin bar
     */
    public function add_tenant_admin_bar($wp_admin_bar) {
        // Solo per utenti loggati
        if (!is_user_logged_in()) {
            return;
        }
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $tenant = $tenant_manager->get_tenant_by_user(get_current_user_id());
        
        if (!$tenant || $tenant->status !== 'active') {
            return;
        }
        
        $wp_admin_bar->add_menu(array(
            'id' => 'wapower-tenant',
            'title' => '<span class="ab-icon dashicons dashicons-whatsapp"></span> ' . $tenant->name,
            'href' => admin_url('admin.php?page=wapower-tenant'),
            'meta' => array(
                'title' => 'Area WhatsApp - ' . $tenant->name
            )
        ));
        
        $wp_admin_bar->add_menu(array(
            'parent' => 'wapower-tenant',
            'id' => 'wapower-dashboard',
            'title' => 'Dashboard',
            'href' => admin_url('admin.php?page=wapower-tenant')
        ));
        
        $wp_admin_bar->add_menu(array(
            'parent' => 'wapower-tenant',
            'id' => 'wapower-responder',
            'title' => 'Risponditore',
            'href' => admin_url('admin.php?page=wapower-responder')
        ));
        
        $wp_admin_bar->add_menu(array(
            'parent' => 'wapower-tenant',
            'id' => 'wapower-qr-builder',
            'title' => 'QR Builder',
            'href' => admin_url('admin.php?page=wapower-qr-builder')
        ));
        
        $wp_admin_bar->add_menu(array(
            'parent' => 'wapower-tenant',
            'id' => 'wapower-tenant-stats',
            'title' => 'Statistiche',
            'href' => admin_url('admin.php?page=wapower-tenant-stats')
        ));
    }
    
    /**
     * Ottiene la lista degli utenti con i loro tenant
     *
     * @return array Array di utenti con info tenant
     */
    public function get_users_with_tenants() {
        $users = get_users();
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        
        $users_with_tenants = array();
        
        foreach ($users as $user) {
            $tenant = $tenant_manager->get_tenant_by_user($user->ID);
            
            $users_with_tenants[] = array(
                'user' => $user,
                'tenant' => $tenant
            );
        }
        
        return $users_with_tenants;
    }
    
    /**
     * Verifica se un utente può accedere a un tenant
     *
     * @param int $user_id ID dell'utente
     * @param int $tenant_id ID del tenant
     * @return bool True se può accedere
     */
    public function user_can_access_tenant($user_id, $tenant_id) {
        // Admin può accedere a tutto
        if (user_can($user_id, 'manage_options')) {
            return true;
        }
        
        $tenant_manager = WAPower_Tenant_Manager::getInstance();
        $user_tenant = $tenant_manager->get_tenant_by_user($user_id);
        
        return $user_tenant && $user_tenant->id == $tenant_id && $user_tenant->status === 'active';
    }
}