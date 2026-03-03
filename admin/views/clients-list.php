<?php
/**
 * Admin Clients List View
 *
 * @var array $clients
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap es-admin">
    <h1>
        Mandanten
        <button type="button" class="page-title-action" id="add-client-btn">Neuen Mandanten anlegen</button>
    </h1>

    <?php if ( empty( $clients ) ) : ?>
        <div class="es-admin-card">
            <p>Noch keine Mandanten angelegt.</p>
        </div>
    <?php else : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Firma</th>
                    <th>Ansprechpartner</th>
                    <th>E-Mail</th>
                    <th>Status</th>
                    <th>Funnels</th>
                    <th>Leads</th>
                    <th>Erstellt</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $clients as $client ) : ?>
                    <?php
                    // Stats holen
                    $stats = elevate_scale()->client_service->get_stats( $client->id );
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html( $client->company_name ); ?></strong></td>
                        <td><?php echo esc_html( $client->contact_name ); ?></td>
                        <td><a href="mailto:<?php echo esc_attr( $client->email ); ?>"><?php echo esc_html( $client->email ); ?></a></td>
                        <td>
                            <span class="es-status es-status-<?php echo esc_attr( $client->status ); ?>">
                                <?php
                                $statuses = array( 'active' => 'Aktiv', 'inactive' => 'Inaktiv', 'suspended' => 'Gesperrt' );
                                echo esc_html( $statuses[ $client->status ] ?? $client->status );
                                ?>
                            </span>
                        </td>
                        <td><?php echo esc_html( $stats['funnels_count'] ); ?></td>
                        <td><?php echo esc_html( $stats['leads_count'] ); ?></td>
                        <td><?php echo esc_html( gmdate( 'd.m.Y', strtotime( $client->created_at ) ) ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-clients&action=edit&id=' . $client->id ) ); ?>" class="button button-small">
                                Bearbeiten
                            </a>
                            <button type="button" class="button button-small button-link-delete delete-client" data-id="<?php echo esc_attr( $client->id ); ?>">
                                Löschen
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Modal: Neuer Mandant -->
<div id="add-client-modal" class="es-modal" style="display: none;">
    <div class="es-modal-content">
        <span class="es-modal-close">&times;</span>
        <h2>Neuen Mandanten anlegen</h2>
        <form id="add-client-form">
            <table class="form-table">
                <tr>
                    <th><label for="company_name">Firmenname *</label></th>
                    <td><input type="text" id="company_name" name="company_name" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="contact_name">Ansprechpartner *</label></th>
                    <td><input type="text" id="contact_name" name="contact_name" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="email">E-Mail *</label></th>
                    <td><input type="email" id="email" name="email" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="phone">Telefon</label></th>
                    <td><input type="tel" id="phone" name="phone" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label for="password">Passwort *</label></th>
                    <td>
                        <input type="text" id="password" name="password" class="regular-text" required>
                        <p class="description">Mindestens 8 Zeichen. Der Mandant erhält eine E-Mail mit den Zugangsdaten.</p>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" class="button button-primary">Mandant anlegen</button>
                <button type="button" class="button es-modal-close-btn">Abbrechen</button>
            </p>
        </form>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Modal öffnen
    $('#add-client-btn').on('click', function() {
        $('#add-client-modal').show();
    });

    // Modal schließen
    $('.es-modal-close, .es-modal-close-btn').on('click', function() {
        $('#add-client-modal').hide();
    });

    // Formular absenden
    $('#add-client-form').on('submit', function(e) {
        e.preventDefault();

        var formData = {
            action: 'es_admin_create_client',
            nonce: ES_ADMIN.nonce,
            company_name: $('#company_name').val(),
            contact_name: $('#contact_name').val(),
            email: $('#email').val(),
            phone: $('#phone').val(),
            password: $('#password').val()
        };

        $.post(ES_ADMIN.ajax_url, formData, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message);
            }
        });
    });

    // Mandant löschen
    $('.delete-client').on('click', function() {
        if (!confirm('Möchten Sie diesen Mandanten wirklich löschen? Alle zugehörigen Funnels und Leads werden ebenfalls gelöscht!')) {
            return;
        }

        var clientId = $(this).data('id');

        $.post(ES_ADMIN.ajax_url, {
            action: 'es_admin_delete_client',
            nonce: ES_ADMIN.nonce,
            client_id: clientId
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message);
            }
        });
    });
});
</script>
