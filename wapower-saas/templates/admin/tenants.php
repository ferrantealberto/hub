<?php
/**
 * Template per la gestione tenant
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

$action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
$tenant_id = isset($_GET['tenant_id']) ? intval($_GET['tenant_id']) : 0;
?>

<div class="wrap wapower-admin-wrap">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-groups"></span>
        Gestione Tenant
        
        <?php if ($action === 'list'): ?>
        <a href="<?php echo admin_url('admin.php?page=wapower-tenants&action=new'); ?>" class="page-title-action">
            Aggiungi Nuovo Tenant
        </a>
        <?php endif; ?>
    </h1>
    
    <hr class="wp-header-end">
    
    <?php if ($action === 'list'): ?>
    
    <!-- Lista tenant -->
    <div class="wapower-tenants-list">
        
        <!-- Filtri e ricerca -->
        <div class="wapower-list-controls">
            <div class="controls-left">
                <input type="text" id="tenant-search" placeholder="Cerca tenant..." class="search-input">
                <select id="tenant-status-filter">
                    <option value="">Tutti gli stati</option>
                    <option value="active">Attivi</option>
                    <option value="suspended">Sospesi</option>
                    <option value="inactive">Inattivi</option>
                </select>
                <button type="button" class="button" id="apply-filters">Applica Filtri</button>
            </div>
            <div class="controls-right">
                <select id="tenants-per-page">
                    <option value="20">20 per pagina</option>
                    <option value="50">50 per pagina</option>
                    <option value="100">100 per pagina</option>
                </select>
                <button type="button" class="button refresh-tenants">
                    <span class="dashicons dashicons-update"></span>
                    Aggiorna
                </button>
            </div>
        </div>
        
        <!-- Tabella tenant -->
        <div class="wapower-table-container">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th class="manage-column">Nome</th>
                        <th class="manage-column">Slug</th>
                        <th class="manage-column">Utente</th>
                        <th class="manage-column">Piano</th>
                        <th class="manage-column">Stato</th>
                        <th class="manage-column">Messaggi (30gg)</th>
                        <th class="manage-column">Data Creazione</th>
                        <th class="manage-column">Azioni</th>
                    </tr>
                </thead>
                <tbody id="tenants-table-body">
                    <tr>
                        <td colspan="8" class="loading-row">
                            <span class="spinner is-active"></span>
                            Caricamento tenant...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Paginazione -->
        <div class="wapower-pagination">
            <div class="pagination-info">
                Mostra <span id="pagination-showing">0</span> di <span id="pagination-total">0</span> tenant
            </div>
            <div class="pagination-controls">
                <button type="button" class="button" id="prev-page" disabled>
                    <span class="dashicons dashicons-arrow-left-alt2"></span>
                    Precedente
                </button>
                <span class="pagination-pages">
                    Pagina <span id="current-page">1</span> di <span id="total-pages">1</span>
                </span>
                <button type="button" class="button" id="next-page" disabled>
                    Successiva
                    <span class="dashicons dashicons-arrow-right-alt2"></span>
                </button>
            </div>
        </div>
        
    </div>
    
    <?php elseif ($action === 'new' || $action === 'edit'): ?>
    
    <!-- Form nuovo/modifica tenant -->
    <div class="wapower-tenant-form">
        <form id="tenant-form" method="post">
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="tenant_id" value="<?php echo $tenant_id; ?>">
            <?php endif; ?>
            
            <div class="form-sections">
                
                <!-- Informazioni generali -->
                <div class="form-section">
                    <h3>Informazioni Generali</h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="tenant_name">Nome Tenant *</label>
                            </th>
                            <td>
                                <input type="text" id="tenant_name" name="name" class="regular-text" required>
                                <p class="description">Nome identificativo del tenant</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="tenant_slug">Slug</label>
                            </th>
                            <td>
                                <input type="text" id="tenant_slug" name="slug" class="regular-text">
                                <p class="description">Se vuoto, sarà generato automaticamente dal nome</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="tenant_user">Utente WordPress</label>
                            </th>
                            <td>
                                <select id="tenant_user" name="user_id">
                                    <option value="">Nessun utente associato</option>
                                    <?php
                                    $users = get_users();
                                    foreach ($users as $user) {
                                        echo '<option value="' . $user->ID . '">' . esc_html($user->display_name . ' (' . $user->user_login . ')') . '</option>';
                                    }
                                    ?>
                                </select>
                                <p class="description">Associa il tenant a un utente WordPress esistente</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="tenant_plan">Piano di Abbonamento *</label>
                            </th>
                            <td>
                                <select id="tenant_plan" name="plan_id" required>
                                    <option value="">Seleziona un piano</option>
                                    <!-- Opzioni caricate via JavaScript -->
                                </select>
                                <p class="description">Piano di abbonamento per questo tenant</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="tenant_status">Stato</label>
                            </th>
                            <td>
                                <select id="tenant_status" name="status">
                                    <option value="active">Attivo</option>
                                    <option value="suspended">Sospeso</option>
                                    <option value="inactive">Inattivo</option>
                                </select>
                                <p class="description">Stato del tenant</p>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Configurazione API -->
                <div class="form-section">
                    <h3>Configurazione API WhatsApp</h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="api_url">URL API</label>
                            </th>
                            <td>
                                <input type="url" id="api_url" name="api_url" class="large-text code" placeholder="https://api.wasender.com">
                                <p class="description">URL dell'API WhatsApp per questo tenant</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="api_token">Token API</label>
                            </th>
                            <td>
                                <input type="password" id="api_token" name="api_token" class="large-text code">
                                <button type="button" class="button toggle-password" data-target="api_token">
                                    <span class="dashicons dashicons-visibility"></span>
                                </button>
                                <p class="description">Token di autenticazione per l'API</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Test API</th>
                            <td>
                                <div class="api-test-section">
                                    <input type="tel" id="test_phone" placeholder="+39 123 456 7890" class="regular-text">
                                    <button type="button" class="button button-secondary test-api-connection">
                                        <span class="dashicons dashicons-admin-tools"></span>
                                        Testa Connessione
                                    </button>
                                    <button type="button" class="button button-secondary test-api-message">
                                        <span class="dashicons dashicons-email"></span>
                                        Invia Messaggio di Test
                                    </button>
                                    <div id="api-test-result"></div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <?php if ($action === 'edit'): ?>
                <!-- Statistiche (solo in modifica) -->
                <div class="form-section">
                    <h3>Statistiche e Utilizzo</h3>
                    <div id="tenant-stats-section">
                        <div class="loading-placeholder">
                            <span class="spinner is-active"></span>
                            Caricamento statistiche...
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
            
            <!-- Azioni form -->
            <div class="form-actions">
                <button type="submit" class="button button-primary">
                    <?php echo $action === 'new' ? 'Crea Tenant' : 'Aggiorna Tenant'; ?>
                </button>
                <a href="<?php echo admin_url('admin.php?page=wapower-tenants'); ?>" class="button button-secondary">
                    Annulla
                </a>
                
                <?php if ($action === 'edit'): ?>
                <button type="button" class="button button-delete delete-tenant" data-tenant-id="<?php echo $tenant_id; ?>">
                    <span class="dashicons dashicons-trash"></span>
                    Elimina Tenant
                </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <?php endif; ?>
    
</div>

<!-- Modal dettagli tenant -->
<div id="tenant-details-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Dettagli Tenant</h3>
            <button type="button" class="modal-close">
                <span class="dashicons dashicons-no-alt"></span>
            </button>
        </div>
        <div class="modal-body">
            <div id="tenant-details-content">
                <!-- Contenuto caricato via AJAX -->
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="button button-secondary modal-close">Chiudi</button>
            <button type="button" class="button button-primary edit-tenant">Modifica Tenant</button>
        </div>
    </div>
</div>

<!-- Modal conferma eliminazione -->
<div id="delete-confirm-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Conferma Eliminazione</h3>
            <button type="button" class="modal-close">
                <span class="dashicons dashicons-no-alt"></span>
            </button>
        </div>
        <div class="modal-body">
            <p>Sei sicuro di voler eliminare questo tenant?</p>
            <p><strong>Questa azione eliminerà definitivamente:</strong></p>
            <ul>
                <li>Tutti i dati del tenant</li>
                <li>Le conversazioni associate</li>
                <li>I log dei QR code</li>
                <li>Le statistiche di utilizzo</li>
                <li>Tutti i form creati</li>
            </ul>
            <p class="warning-text">⚠️ Questa azione non può essere annullata!</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="button button-secondary modal-close">Annulla</button>
            <button type="button" class="button button-delete confirm-delete">
                <span class="dashicons dashicons-trash"></span>
                Elimina Definitivamente
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    <?php if ($action === 'list'): ?>
    // Inizializza lista tenant
    WAPowerAdmin.initTenantsList();
    <?php elseif ($action === 'new'): ?>
    // Inizializza form nuovo tenant
    WAPowerAdmin.initTenantForm('new');
    <?php elseif ($action === 'edit'): ?>
    // Inizializza form modifica tenant
    WAPowerAdmin.initTenantForm('edit', <?php echo $tenant_id; ?>);
    <?php endif; ?>
});
</script>