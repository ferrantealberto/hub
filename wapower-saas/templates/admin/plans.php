<?php
/**
 * Template per la gestione piani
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
        <span class="dashicons dashicons-money-alt"></span>
        Gestione Piani di Abbonamento
        
        <button type="button" class="page-title-action" id="add-new-plan">
            Aggiungi Nuovo Piano
        </button>
    </h1>
    
    <hr class="wp-header-end">
    
    <!-- Griglia dei piani -->
    <div class="wapower-plans-grid" id="plans-grid">
        <div class="loading-placeholder">
            <span class="spinner is-active"></span>
            Caricamento piani...
        </div>
    </div>
    
</div>

<!-- Modal piano -->
<div id="plan-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3 id="plan-modal-title">Nuovo Piano</h3>
            <button type="button" class="modal-close">
                <span class="dashicons dashicons-no-alt"></span>
            </button>
        </div>
        <div class="modal-body">
            <form id="plan-form">
                <input type="hidden" id="plan_id" name="plan_id">
                
                <div class="form-sections">
                    
                    <!-- Informazioni generali -->
                    <div class="form-section">
                        <h4>Informazioni Generali</h4>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="plan_name">Nome Piano *</label>
                                </th>
                                <td>
                                    <input type="text" id="plan_name" name="name" class="regular-text" required>
                                    <p class="description">Nome del piano di abbonamento</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="plan_slug">Slug</label>
                                </th>
                                <td>
                                    <input type="text" id="plan_slug" name="slug" class="regular-text">
                                    <p class="description">Se vuoto, sarà generato automaticamente</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="plan_price">Prezzo</label>
                                </th>
                                <td>
                                    <input type="number" id="plan_price" name="price" step="0.01" min="0" class="small-text">
                                    <select id="plan_currency" name="currency">
                                        <option value="EUR">EUR (€)</option>
                                        <option value="USD">USD ($)</option>
                                        <option value="GBP">GBP (£)</option>
                                    </select>
                                    <p class="description">Prezzo del piano</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="plan_billing_cycle">Ciclo di Fatturazione</label>
                                </th>
                                <td>
                                    <select id="plan_billing_cycle" name="billing_cycle">
                                        <option value="monthly">Mensile</option>
                                        <option value="yearly">Annuale</option>
                                        <option value="one-time">Una tantum</option>
                                    </select>
                                    <p class="description">Frequenza di fatturazione</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="plan_sort_order">Ordine</label>
                                </th>
                                <td>
                                    <input type="number" id="plan_sort_order" name="sort_order" min="0" class="small-text" value="0">
                                    <p class="description">Ordine di visualizzazione (0 = primo)</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="plan_is_active">Stato</label>
                                </th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="plan_is_active" name="is_active" value="1" checked>
                                        Piano attivo
                                    </label>
                                    <p class="description">I piani inattivi non sono disponibili per i nuovi tenant</p>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Limiti del piano -->
                    <div class="form-section">
                        <h4>Limiti del Piano</h4>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="limit_messages_per_month">Messaggi al Mese</label>
                                </th>
                                <td>
                                    <input type="number" id="limit_messages_per_month" name="limits[messages_per_month]" min="-1" class="regular-text">
                                    <p class="description">Numero massimo di messaggi al mese (-1 = illimitato)</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="limit_qr_codes_per_month">QR Code al Mese</label>
                                </th>
                                <td>
                                    <input type="number" id="limit_qr_codes_per_month" name="limits[qr_codes_per_month]" min="-1" class="regular-text">
                                    <p class="description">Numero massimo di QR code generabili al mese (-1 = illimitato)</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="limit_api_calls_per_minute">Chiamate API al Minuto</label>
                                </th>
                                <td>
                                    <input type="number" id="limit_api_calls_per_minute" name="limits[api_calls_per_minute]" min="-1" class="regular-text">
                                    <p class="description">Rate limit per le chiamate API (-1 = illimitato)</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="limit_max_forms">Numero Massimo Form</label>
                                </th>
                                <td>
                                    <input type="number" id="limit_max_forms" name="limits[max_forms]" min="-1" class="regular-text">
                                    <p class="description">Numero massimo di form QR creabili (-1 = illimitato)</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="limit_max_sessions">Sessioni Contemporanee</label>
                                </th>
                                <td>
                                    <input type="number" id="limit_max_sessions" name="limits[max_sessions]" min="-1" class="regular-text">
                                    <p class="description">Numero massimo di sessioni attive (-1 = illimitato)</p>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Funzionalità del piano -->
                    <div class="form-section">
                        <h4>Funzionalità Incluse</h4>
                        <div class="features-grid">
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[responder_enabled]" value="1">
                                <span class="checkmark"></span>
                                Risponditore Automatico
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[qr_builder_enabled]" value="1">
                                <span class="checkmark"></span>
                                QR Code Builder
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[basic_stats]" value="1">
                                <span class="checkmark"></span>
                                Statistiche Base
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[advanced_stats]" value="1">
                                <span class="checkmark"></span>
                                Statistiche Avanzate
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[detailed_analytics]" value="1">
                                <span class="checkmark"></span>
                                Analytics Dettagliate
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[real_time_analytics]" value="1">
                                <span class="checkmark"></span>
                                Analytics in Tempo Reale
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[email_support]" value="1">
                                <span class="checkmark"></span>
                                Supporto Email
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[priority_support]" value="1">
                                <span class="checkmark"></span>
                                Supporto Prioritario
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[phone_support]" value="1">
                                <span class="checkmark"></span>
                                Supporto Telefonico
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[custom_branding]" value="1">
                                <span class="checkmark"></span>
                                Branding Personalizzato
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[white_label]" value="1">
                                <span class="checkmark"></span>
                                White Label
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[webhook_notifications]" value="1">
                                <span class="checkmark"></span>
                                Notifiche Webhook
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[api_access]" value="1">
                                <span class="checkmark"></span>
                                Accesso API Completo
                            </label>
                            
                            <label class="feature-checkbox">
                                <input type="checkbox" name="features[custom_integrations]" value="1">
                                <span class="checkmark"></span>
                                Integrazioni Personalizzate
                            </label>
                        </div>
                    </div>
                    
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="button button-secondary modal-close">Annulla</button>
            <button type="button" class="button button-primary save-plan">Salva Piano</button>
        </div>
    </div>
</div>

<!-- Modal conferma eliminazione piano -->
<div id="delete-plan-modal" class="wapower-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Conferma Eliminazione Piano</h3>
            <button type="button" class="modal-close">
                <span class="dashicons dashicons-no-alt"></span>
            </button>
        </div>
        <div class="modal-body">
            <p>Sei sicuro di voler eliminare questo piano?</p>
            <p id="delete-plan-warning" class="warning-text"></p>
        </div>
        <div class="modal-footer">
            <button type="button" class="button button-secondary modal-close">Annulla</button>
            <button type="button" class="button button-delete confirm-delete-plan">
                <span class="dashicons dashicons-trash"></span>
                Elimina Piano
            </button>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Inizializza gestione piani
    WAPowerAdmin.initPlansManagement();
});
</script>

<style>
.wapower-plans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.plan-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    position: relative;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.plan-card.inactive {
    opacity: 0.6;
    border-color: #ccc;
}

.plan-header {
    border-bottom: 1px solid #eee;
    padding-bottom: 15px;
    margin-bottom: 15px;
}

.plan-name {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 5px 0;
}

.plan-price {
    font-size: 24px;
    font-weight: 700;
    color: #2271b1;
    margin: 0;
}

.plan-price .currency {
    font-size: 16px;
    font-weight: 400;
}

.plan-price .cycle {
    font-size: 14px;
    font-weight: 400;
    color: #666;
}

.plan-limits {
    margin-bottom: 15px;
}

.plan-limits h4 {
    font-size: 14px;
    margin: 0 0 10px 0;
    color: #666;
    text-transform: uppercase;
}

.plan-limits ul {
    margin: 0;
    padding: 0;
    list-style: none;
}

.plan-limits li {
    padding: 3px 0;
    font-size: 13px;
    color: #666;
}

.plan-features {
    margin-bottom: 15px;
}

.plan-features h4 {
    font-size: 14px;
    margin: 0 0 10px 0;
    color: #666;
    text-transform: uppercase;
}

.plan-features ul {
    margin: 0;
    padding: 0;
    list-style: none;
}

.plan-features li {
    padding: 3px 0;
    font-size: 13px;
    color: #666;
}

.plan-features li:before {
    content: "✓";
    color: #00a32a;
    margin-right: 8px;
}

.plan-actions {
    display: flex;
    gap: 10px;
    border-top: 1px solid #eee;
    padding-top: 15px;
}

.plan-actions button {
    flex: 1;
}

.plan-tenant-count {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #2271b1;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 10px;
    margin-top: 10px;
}

.feature-checkbox {
    display: flex;
    align-items: center;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.2s;
}

.feature-checkbox:hover {
    background-color: #f5f5f5;
}

.feature-checkbox input[type="checkbox"] {
    margin-right: 8px;
}

.loading-placeholder {
    grid-column: 1 / -1;
    text-align: center;
    padding: 40px;
    color: #666;
}
</style>