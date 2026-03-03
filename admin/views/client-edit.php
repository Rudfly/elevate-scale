<?php
/**
 * Admin Client Edit View
 *
 * @var object $client
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! $client ) {
    echo '<div class="wrap"><p>Mandant nicht gefunden.</p></div>';
    return;
}

$stats = elevate_scale()->client_service->get_stats( $client->id );
?>
<div class="wrap es-admin">
    <h1>
        Mandant bearbeiten
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-clients' ) ); ?>" class="page-title-action">← Zurück zur Liste</a>
    </h1>

    <div class="es-admin-columns">
        <div class="es-admin-column-main">
            <div class="es-admin-card">
                <h2>Profil</h2>
                <form id="edit-client-form">
                    <input type="hidden" name="client_id" value="<?php echo esc_attr( $client->id ); ?>">

                    <table class="form-table">
                        <tr>
                            <th><label for="company_name">Firmenname</label></th>
                            <td><input type="text" id="company_name" name="company_name" class="regular-text" value="<?php echo esc_attr( $client->company_name ); ?>" required></td>
                        </tr>
                        <tr>
                            <th><label for="contact_name">Ansprechpartner</label></th>
                            <td><input type="text" id="contact_name" name="contact_name" class="regular-text" value="<?php echo esc_attr( $client->contact_name ); ?>" required></td>
                        </tr>
                        <tr>
                            <th><label for="email">E-Mail</label></th>
                            <td>
                                <input type="email" id="email" class="regular-text" value="<?php echo esc_attr( $client->email ); ?>" disabled>
                                <p class="description">E-Mail kann nicht geändert werden.</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="phone">Telefon</label></th>
                            <td><input type="tel" id="phone" name="phone" class="regular-text" value="<?php echo esc_attr( $client->phone ); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="status">Status</label></th>
                            <td>
                                <select id="status" name="status">
                                    <option value="active" <?php selected( $client->status, 'active' ); ?>>Aktiv</option>
                                    <option value="inactive" <?php selected( $client->status, 'inactive' ); ?>>Inaktiv</option>
                                    <option value="suspended" <?php selected( $client->status, 'suspended' ); ?>>Gesperrt</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="password">Neues Passwort</label></th>
                            <td>
                                <input type="text" id="password" name="password" class="regular-text">
                                <p class="description">Leer lassen, um das Passwort nicht zu ändern.</p>
                            </td>
                        </tr>
                    </table>

                    <p class="submit">
                        <button type="submit" class="button button-primary">Speichern</button>
                    </p>
                </form>
            </div>
        </div>

        <div class="es-admin-column-side">
            <div class="es-admin-card">
                <h2>Statistiken</h2>
                <ul class="es-admin-stats-list">
                    <li>
                        <strong><?php echo esc_html( $stats['funnels_count'] ); ?></strong>
                        <span>Funnels</span>
                    </li>
                    <li>
                        <strong><?php echo esc_html( $stats['leads_count'] ); ?></strong>
                        <span>Leads gesamt</span>
                    </li>
                    <li>
                        <strong><?php echo esc_html( $stats['new_leads_today'] ); ?></strong>
                        <span>Leads heute</span>
                    </li>
                </ul>

                <h3>Leads nach Qualifikation</h3>
                <ul>
                    <li>🔥 Hot: <?php echo esc_html( $stats['leads_by_qualification']['hot']->count ?? 0 ); ?></li>
                    <li>🟡 Warm: <?php echo esc_html( $stats['leads_by_qualification']['warm']->count ?? 0 ); ?></li>
                    <li>🔵 Cold: <?php echo esc_html( $stats['leads_by_qualification']['cold']->count ?? 0 ); ?></li>
                </ul>
            </div>

            <div class="es-admin-card">
                <h2>Konto-Infos</h2>
                <p><strong>Erstellt:</strong> <?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $client->created_at ) ) ); ?></p>
                <p><strong>Aktualisiert:</strong> <?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $client->updated_at ) ) ); ?></p>
            </div>

            <div class="es-admin-card">
                <h2>Quick Links</h2>
                <p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-leads&client=' . $client->id ) ); ?>">
                        → Leads dieses Mandanten
                    </a>
                </p>
                <p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-funnels&client=' . $client->id ) ); ?>">
                        → Funnels dieses Mandanten
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('#edit-client-form').on('submit', function(e) {
        e.preventDefault();

        var formData = {
            action: 'es_admin_update_client',
            nonce: ES_ADMIN.nonce,
            client_id: $('input[name="client_id"]').val(),
            company_name: $('#company_name').val(),
            contact_name: $('#contact_name').val(),
            phone: $('#phone').val(),
            status: $('#status').val(),
            password: $('#password').val()
        };

        $.post(ES_ADMIN.ajax_url, formData, function(response) {
            if (response.success) {
                alert(response.data.message);
            } else {
                alert(response.data.message);
            }
        });
    });
});
</script>
