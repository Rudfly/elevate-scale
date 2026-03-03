/**
 * Elevate Scale Dashboard JavaScript
 */

(function() {
    'use strict';

    const ES = window.ES_DASHBOARD || {};

    /**
     * AJAX Request Helper
     */
    ES.ajax = function(action, data, callback) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('nonce', ES.nonce);

        for (const key in data) {
            if (data.hasOwnProperty(key)) {
                formData.append(key, data[key]);
            }
        }

        fetch(ES.ajax_url, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (callback) callback(result);
        })
        .catch(error => {
            console.error('AJAX Error:', error);
            if (callback) callback({ success: false, data: { message: 'Netzwerkfehler' } });
        });
    };

    /**
     * Update Lead Status
     */
    ES.updateLeadStatus = function(leadId, status, callback) {
        ES.ajax('es_dashboard_update_lead', {
            lead_id: leadId,
            field: 'status',
            value: status
        }, callback);
    };

    /**
     * Update Lead Notes
     */
    ES.updateLeadNotes = function(leadId, notes, callback) {
        ES.ajax('es_dashboard_update_lead', {
            lead_id: leadId,
            field: 'notes',
            value: notes
        }, callback);
    };

    /**
     * Export Leads
     */
    ES.exportLeads = function(filters) {
        ES.ajax('es_dashboard_export_leads', filters, function(result) {
            if (result.success && result.data.csv) {
                // CSV Download
                const blob = new Blob([result.data.csv], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = result.data.filename;
                link.click();
            } else {
                alert(result.data.message || 'Export fehlgeschlagen');
            }
        });
    };

    /**
     * Save Funnel
     */
    ES.saveFunnel = function(formData, callback) {
        const data = {};
        formData.forEach((value, key) => {
            data[key] = value;
        });

        ES.ajax('es_dashboard_save_funnel', data, callback);
    };

    /**
     * Delete Funnel
     */
    ES.deleteFunnel = function(funnelId, callback) {
        if (!confirm('Möchten Sie diesen Funnel wirklich löschen? Diese Aktion kann nicht rückgängig gemacht werden.')) {
            return;
        }

        ES.ajax('es_dashboard_delete_funnel', {
            funnel_id: funnelId
        }, callback);
    };

    /**
     * Toast Notification
     */
    ES.toast = function(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = 'es-toast es-toast-' + type;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            font-size: 14px;
            z-index: 9999;
            animation: slideIn 0.3s ease;
            background: ${type === 'success' ? '#10b981' : '#ef4444'};
        `;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    };

    /**
     * Confirm Dialog
     */
    ES.confirm = function(message, callback) {
        if (confirm(message)) {
            callback();
        }
    };

    /**
     * Initialize
     */
    document.addEventListener('DOMContentLoaded', function() {
        // Status Dropdowns
        document.querySelectorAll('.es-status-select').forEach(select => {
            select.addEventListener('change', function() {
                const leadId = this.dataset.leadId;
                const status = this.value;

                ES.updateLeadStatus(leadId, status, function(result) {
                    if (result.success) {
                        ES.toast('Status aktualisiert');
                    } else {
                        ES.toast(result.data.message, 'error');
                    }
                });
            });
        });

        // Export Button
        const exportBtn = document.querySelector('.es-export-btn');
        if (exportBtn) {
            exportBtn.addEventListener('click', function() {
                const filters = {
                    funnel_id: document.querySelector('[name="funnel"]')?.value || '',
                    qualification: document.querySelector('[name="qualification"]')?.value || '',
                    date_from: document.querySelector('[name="date_from"]')?.value || '',
                    date_to: document.querySelector('[name="date_to"]')?.value || ''
                };
                ES.exportLeads(filters);
            });
        }

        // Mobile Sidebar Toggle
        const mobileToggle = document.getElementById('es-mobile-toggle');
        const sidebar = document.getElementById('es-sidebar');
        const overlay = document.getElementById('es-sidebar-overlay');

        if (mobileToggle && sidebar) {
            mobileToggle.addEventListener('click', function() {
                sidebar.classList.toggle('open');
                if (overlay) overlay.classList.toggle('active');
            });

            if (overlay) {
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('active');
                });
            }

            // Close sidebar on navigation link click (mobile)
            sidebar.querySelectorAll('.es-nav-item').forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        sidebar.classList.remove('open');
                        if (overlay) overlay.classList.remove('active');
                    }
                });
            });
        }

        // Delete Funnel Buttons
        document.querySelectorAll('.es-delete-funnel').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const funnelId = this.dataset.funnelId;

                ES.deleteFunnel(funnelId, function(result) {
                    if (result.success) {
                        window.location.reload();
                    } else {
                        ES.toast(result.data.message, 'error');
                    }
                });
            });
        });
    });

    // Add animation keyframes
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);

    window.ES_DASHBOARD = ES;
})();
