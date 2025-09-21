<?php
/**
 * Template per la dashboard amministratore principale
 * 
 * @package WAPowerSaaS
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap wapower-admin-wrap">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-whatsapp"></span>
        Dashboard WAPower SaaS
    </h1>
    
    <hr class="wp-header-end">
    
    <!-- Statistiche principali -->
    <div class="wapower-stats-grid">
        <div class="wapower-stat-card" id="stat-tenants">
            <div class="stat-icon">
                <span class="dashicons dashicons-groups"></span>
            </div>
            <div class="stat-content">
                <div class="stat-number">-</div>
                <div class="stat-label">Tenant Totali</div>
                <div class="stat-sublabel">
                    <span class="active-count">-</span> attivi
                </div>
            </div>
        </div>
        
        <div class="wapower-stat-card" id="stat-messages">
            <div class="stat-icon">
                <span class="dashicons dashicons-email"></span>
            </div>
            <div class="stat-content">
                <div class="stat-number">-</div>
                <div class="stat-label">Messaggi Oggi</div>
                <div class="stat-sublabel">
                    <span class="auto-responses">-</span> automatiche
                </div>
            </div>
        </div>
        
        <div class="wapower-stat-card" id="stat-qr-codes">
            <div class="stat-icon">
                <span class="dashicons dashicons-admin-links"></span>
            </div>
            <div class="stat-content">
                <div class="stat-number">-</div>
                <div class="stat-label">QR Code Oggi</div>
                <div class="stat-sublabel">
                    Generazioni
                </div>
            </div>
        </div>
        
        <div class="wapower-stat-card" id="stat-plans">
            <div class="stat-icon">
                <span class="dashicons dashicons-money-alt"></span>
            </div>
            <div class="stat-content">
                <div class="stat-number">-</div>
                <div class="stat-label">Piani Attivi</div>
                <div class="stat-sublabel">
                    Disponibili
                </div>
            </div>
        </div>
    </div>
    
    <!-- Contenuto principale -->
    <div class="wapower-dashboard-content">
        
        <!-- Colonna sinistra -->
        <div class="wapower-column wapower-column-left">
            
            <!-- Grafico attività settimanale -->
            <div class="wapower-widget">
                <div class="widget-header">
                    <h3>Attività degli Ultimi 7 Giorni</h3>
                    <div class="widget-controls">
                        <button type="button" class="button button-small refresh-chart">
                            <span class="dashicons dashicons-update"></span>
                            Aggiorna
                        </button>
                    </div>
                </div>
                <div class="widget-content">
                    <canvas id="weeklyActivityChart" width="400" height="200"></canvas>
                    <div id="chart-loading" class="chart-loading">
                        <span class="spinner is-active"></span>
                        Caricamento dati...
                    </div>
                </div>
            </div>
            
            <!-- Top tenant per utilizzo -->
            <div class="wapower-widget">
                <div class="widget-header">
                    <h3>Top Tenant (30 giorni)</h3>
                </div>
                <div class="widget-content">
                    <div id="top-tenants-list" class="top-tenants-list">
                        <div class="loading-placeholder">
                            <span class="spinner is-active"></span>
                            Caricamento...
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        
        <!-- Colonna destra -->
        <div class="wapower-column wapower-column-right">
            
            <!-- Attività recenti -->
            <div class="wapower-widget">
                <div class="widget-header">
                    <h3>Attività Recenti</h3>
                    <div class="widget-controls">
                        <button type="button" class="button button-small refresh-activities">
                            <span class="dashicons dashicons-update"></span>
                            Aggiorna
                        </button>
                    </div>
                </div>
                <div class="widget-content">
                    <div class="activity-tabs">
                        <button class="tab-button active" data-tab="conversations">
                            <span class="dashicons dashicons-format-chat"></span>
                            Conversazioni
                        </button>
                        <button class="tab-button" data-tab="qr-codes">
                            <span class="dashicons dashicons-admin-links"></span>
                            QR Code
                        </button>
                        <button class="tab-button" data-tab="tenants">
                            <span class="dashicons dashicons-groups"></span>
                            Tenant
                        </button>
                    </div>
                    
                    <div class="tab-content active" id="tab-conversations">
                        <div id="recent-conversations" class="activity-list">
                            <div class="loading-placeholder">
                                <span class="spinner is-active"></span>
                                Caricamento conversazioni...
                            </div>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="tab-qr-codes">
                        <div id="recent-qr-codes" class="activity-list">
                            <div class="loading-placeholder">
                                <span class="spinner is-active"></span>
                                Caricamento QR Code...
                            </div>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="tab-tenants">
                        <div id="recent-tenants" class="activity-list">
                            <div class="loading-placeholder">
                                <span class="spinner is-active"></span>
                                Caricamento tenant...
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Configurazione webhook -->
            <div class="wapower-widget">
                <div class="widget-header">
                    <h3>Configurazione Webhook</h3>
                </div>
                <div class="widget-content">
                    <div class="webhook-info">
                        <div class="webhook-url">
                            <label>URL Webhook Globale:</label>
                            <div class="url-display">
                                <input type="text" readonly value="<?php echo esc_attr(WAPOWER_GLOBAL_WEBHOOK_URL); ?>" id="webhook-url-input">
                                <button type="button" class="button copy-webhook-url" title="Copia URL">
                                    <span class="dashicons dashicons-clipboard"></span>
                                </button>
                            </div>
                        </div>
                        
                        <div class="webhook-secret">
                            <label>Secret Webhook:</label>
                            <div class="secret-display">
                                <input type="password" readonly value="<?php echo esc_attr(get_option('wapower_webhook_secret')); ?>" id="webhook-secret-input">
                                <button type="button" class="button toggle-secret-visibility" title="Mostra/Nascondi">
                                    <span class="dashicons dashicons-visibility"></span>
                                </button>
                                <button type="button" class="button regenerate-secret" title="Rigenera Secret">
                                    <span class="dashicons dashicons-update"></span>
                                </button>
                            </div>
                        </div>
                        
                        <div class="webhook-test">
                            <button type="button" class="button button-secondary test-webhook">
                                <span class="dashicons dashicons-admin-tools"></span>
                                Testa Webhook
                            </button>
                            <div id="webhook-test-result"></div>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        
    </div>
    
    <!-- Link rapidi -->
    <div class="wapower-quick-links">
        <h3>Azioni Rapide</h3>
        <div class="quick-links-grid">
            <a href="<?php echo admin_url('admin.php?page=wapower-tenants&action=new'); ?>" class="quick-link">
                <span class="dashicons dashicons-plus"></span>
                Nuovo Tenant
            </a>
            <a href="<?php echo admin_url('admin.php?page=wapower-plans'); ?>" class="quick-link">
                <span class="dashicons dashicons-money-alt"></span>
                Gestisci Piani
            </a>
            <a href="<?php echo admin_url('admin.php?page=wapower-stats'); ?>" class="quick-link">
                <span class="dashicons dashicons-chart-area"></span>
                Statistiche Dettagliate
            </a>
            <a href="<?php echo admin_url('admin.php?page=wapower-settings'); ?>" class="quick-link">
                <span class="dashicons dashicons-admin-settings"></span>
                Impostazioni
            </a>
        </div>
    </div>
    
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Inizializza la dashboard
    WAPowerAdmin.initDashboard();
    
    // Carica i dati iniziali
    WAPowerAdmin.loadDashboardStats();
    WAPowerAdmin.loadRecentActivities();
    
    // Auto-refresh ogni 5 minuti
    setInterval(function() {
        WAPowerAdmin.loadDashboardStats();
        WAPowerAdmin.loadRecentActivities();
    }, 300000);
});
</script>