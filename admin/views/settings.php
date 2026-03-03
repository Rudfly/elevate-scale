<?php
/**
 * Admin Settings View
 *
 * @var bool $saved
 * @var string $email_from
 * @var string $notification_email
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap es-admin">
    <h1>Elevate Scale - Einstellungen</h1>

    <?php if ( $saved ) : ?>
        <div class="notice notice-success is-dismissible">
            <p>Einstellungen gespeichert.</p>
        </div>
    <?php endif; ?>

    <form method="post">
        <?php wp_nonce_field( 'es_admin_settings', 'es_settings_nonce' ); ?>

        <div class="es-admin-card">
            <h2>E-Mail-Einstellungen</h2>
            <table class="form-table">
                <tr>
                    <th><label for="email_from">Absender E-Mail</label></th>
                    <td>
                        <input type="email" id="email_from" name="email_from" class="regular-text"
                               value="<?php echo esc_attr( $email_from ); ?>"
                               placeholder="noreply@<?php echo esc_attr( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?>">
                        <p class="description">E-Mail-Adresse für ausgehende E-Mails. Leer = WordPress-Standard.</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="notification_email">Admin-Benachrichtigung</label></th>
                    <td>
                        <input type="email" id="notification_email" name="notification_email" class="regular-text"
                               value="<?php echo esc_attr( $notification_email ); ?>"
                               placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
                        <p class="description">E-Mail für Admin-Benachrichtigungen bei neuen Leads. Leer = keine Admin-Mails.</p>
                    </td>
                </tr>
            </table>
        </div>

        <div class="es-admin-card">
            <h2>System-Informationen</h2>
            <table class="form-table">
                <tr>
                    <th>Plugin-Version</th>
                    <td><code><?php echo esc_html( ES_VERSION ); ?></code></td>
                </tr>
                <tr>
                    <th>Datenbank-Version</th>
                    <td><code><?php echo esc_html( get_option( ES_Database::DB_VERSION_OPTION, 'N/A' ) ); ?></code></td>
                </tr>
                <tr>
                    <th>PHP-Version</th>
                    <td><code><?php echo esc_html( phpversion() ); ?></code></td>
                </tr>
                <tr>
                    <th>WordPress-Version</th>
                    <td><code><?php echo esc_html( get_bloginfo( 'version' ) ); ?></code></td>
                </tr>
            </table>
        </div>

        <div class="es-admin-card">
            <h2>URLs</h2>
            <table class="form-table">
                <tr>
                    <th>Funnel-URL-Schema</th>
                    <td><code><?php echo esc_html( home_url( '/jobs/{slug}' ) ); ?></code></td>
                </tr>
                <tr>
                    <th>Client-Dashboard</th>
                    <td><code><?php echo esc_html( home_url( '/elevate/dashboard' ) ); ?></code></td>
                </tr>
                <tr>
                    <th>Client-Login</th>
                    <td><code><?php echo esc_html( home_url( '/elevate/login' ) ); ?></code></td>
                </tr>
            </table>

            <p class="description" style="margin-top: 15px;">
                <strong>Hinweis:</strong> Wenn die URLs nicht funktionieren, gehen Sie zu
                <a href="<?php echo esc_url( admin_url( 'options-permalink.php' ) ); ?>">Einstellungen → Permalinks</a>
                und klicken Sie auf "Änderungen speichern", um die Rewrite Rules zu aktualisieren.
            </p>
        </div>

        <p class="submit">
            <button type="submit" class="button button-primary">Einstellungen speichern</button>
        </p>
    </form>
</div>
