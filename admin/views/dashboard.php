<?php
/**
 * Admin Dashboard View
 *
 * @var int $total_clients
 * @var int $total_funnels
 * @var int $total_leads
 * @var int $leads_today
 * @var array $recent_leads
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap es-admin">
    <h1>Elevate Scale - Dashboard</h1>

    <?php if ( isset( $_GET['flushed'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p>Permalinks wurden erfolgreich aktualisiert!</p>
        </div>
    <?php endif; ?>

    <?php if ( $total_funnels === 0 ) : ?>
        <div class="es-admin-setup-box">
            <h2>Erste Schritte</h2>
            <p>Es sind noch keine Funnels vorhanden. Klicken Sie auf "Setup ausführen", um:</p>
            <ul>
                <li>Datenbank-Tabellen zu erstellen</li>
                <li>Einen Demo-Funnel anzulegen (/jobs/test/)</li>
                <li>Die Permalinks zu aktualisieren</li>
            </ul>
            <button type="button" id="es-run-setup" class="button button-primary button-hero">
                Setup ausführen
            </button>
            <div id="es-setup-result" style="margin-top: 15px;"></div>
        </div>
    <?php endif; ?>

    <?php if ( $total_funnels > 0 ) : ?>
        <div class="es-admin-quick-links">
            <h3>Schnellzugriff</h3>
            <p>
                <strong>Demo-Funnel testen:</strong>
                <a href="<?php echo esc_url( home_url( '/jobs/test/' ) ); ?>" target="_blank">
                    <?php echo esc_html( home_url( '/jobs/test/' ) ); ?>
                </a>
            </p>
            <p>
                <strong>Client-Dashboard:</strong>
                <a href="<?php echo esc_url( home_url( '/elevate/login' ) ); ?>" target="_blank">
                    <?php echo esc_html( home_url( '/elevate/login' ) ); ?>
                </a>
                (Login: demo@example.com / demo123)
            </p>
            <p>
                <button type="button" id="es-flush-permalinks" class="button">
                    Permalinks aktualisieren
                </button>
            </p>
        </div>
    <?php endif; ?>

    <div class="es-admin-stats">
        <div class="es-admin-stat">
            <span class="es-admin-stat-value"><?php echo esc_html( $total_clients ); ?></span>
            <span class="es-admin-stat-label">Mandanten</span>
        </div>
        <div class="es-admin-stat">
            <span class="es-admin-stat-value"><?php echo esc_html( $total_funnels ); ?></span>
            <span class="es-admin-stat-label">Funnels</span>
        </div>
        <div class="es-admin-stat">
            <span class="es-admin-stat-value"><?php echo esc_html( $total_leads ); ?></span>
            <span class="es-admin-stat-label">Gesamt Leads</span>
        </div>
        <div class="es-admin-stat es-admin-stat-highlight">
            <span class="es-admin-stat-value"><?php echo esc_html( $leads_today ); ?></span>
            <span class="es-admin-stat-label">Leads heute</span>
        </div>
    </div>

    <div class="es-admin-card">
        <h2>Neueste Leads</h2>

        <?php if ( empty( $recent_leads ) ) : ?>
            <p>Noch keine Leads vorhanden.</p>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Lead-Nr.</th>
                        <th>Name</th>
                        <th>E-Mail</th>
                        <th>Score</th>
                        <th>Qualifikation</th>
                        <th>Datum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $recent_leads as $lead ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $lead->lead_number ); ?></strong></td>
                            <td><?php echo esc_html( $lead->first_name . ' ' . $lead->last_name ); ?></td>
                            <td><?php echo esc_html( $lead->email ); ?></td>
                            <td><?php echo esc_html( $lead->score ); ?>/100</td>
                            <td>
                                <span class="es-badge es-badge-<?php echo esc_attr( $lead->qualification ); ?>">
                                    <?php
                                    $labels = array( 'hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold', 'disqualified' => 'Disq.' );
                                    echo esc_html( $labels[ $lead->qualification ] ?? $lead->qualification );
                                    ?>
                                </span>
                            </td>
                            <td><?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $lead->created_at ) ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin-top: 15px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-leads' ) ); ?>" class="button">
                    Alle Leads anzeigen
                </a>
            </p>
        <?php endif; ?>
    </div>
</div>
