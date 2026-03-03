/**
 * Elevate Scale Admin JavaScript
 */

(function($) {
    'use strict';

    // Global object
    window.ES_Admin = {
        ajax: function(action, data, callback) {
            data.action = action;
            data.nonce = ES_ADMIN.nonce;

            $.post(ES_ADMIN.ajax_url, data, function(response) {
                if (callback) callback(response);
            });
        }
    };

    $(document).ready(function() {
        // Dismiss notices
        $('.notice.is-dismissible').on('click', '.notice-dismiss', function() {
            $(this).parent().fadeOut();
        });

        // Setup ausführen
        $('#es-run-setup, #es-flush-permalinks').on('click', function() {
            var $btn = $(this);
            var $result = $('#es-setup-result');
            var originalText = $btn.text();

            $btn.prop('disabled', true).text('Bitte warten...');
            $result.html('<p>Setup wird ausgeführt...</p>');

            ES_Admin.ajax('es_admin_setup', {}, function(response) {
                $btn.prop('disabled', false).text(originalText);

                if (response.success) {
                    $result.html(
                        '<div class="notice notice-success inline"><p>' +
                        response.data.message +
                        '</p></div>'
                    );

                    if (response.data.funnel_url) {
                        $result.append(
                            '<p><a href="' + response.data.funnel_url + '" target="_blank" class="button button-primary">' +
                            'Demo-Funnel öffnen' +
                            '</a></p>'
                        );
                    }

                    // Nach 2 Sekunden Seite neu laden
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    $result.html(
                        '<div class="notice notice-error inline"><p>' +
                        (response.data ? response.data.message : 'Fehler beim Setup') +
                        '</p></div>'
                    );
                }
            });
        });
    });

})(jQuery);
