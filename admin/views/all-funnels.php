<?php
/**
 * Admin All Funnels View
 *
 * @var array $funnels
 * @var array $clients
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_client = absint( $_GET['client'] ?? 0 );
?>
<div class="wrap es-admin">
    <h1>Alle Funnels</h1>

    <div class="es-admin-filters">
        <form method="get">
            <input type="hidden" name="page" value="elevate-scale-funnels">

            <select name="client">
                <option value="">Alle Mandanten</option>
                <?php foreach ( $clients as $client ) : ?>
                    <option value="<?php echo esc_attr( $client->id ); ?>" <?php selected( $current_client, $client->id ); ?>>
                        <?php echo esc_html( $client->company_name ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="button">Filtern</button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-funnels' ) ); ?>" class="button">Zurücksetzen</a>
        </form>
    </div>

    <?php if ( empty( $funnels ) ) : ?>
        <div class="es-admin-card">
            <p>Keine Funnels gefunden.</p>
        </div>
    <?php else : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Position</th>
                    <th>Standort</th>
                    <th>Mandant</th>
                    <th>Status</th>
                    <th>Views</th>
                    <th>URL</th>
                    <th>Erstellt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $funnels as $funnel ) : ?>
                    <?php
                    $client_name = '-';
                    foreach ( $clients as $c ) {
                        if ( $c->id == $funnel->client_id ) {
                            $client_name = $c->company_name;
                            break;
                        }
                    }

                    $stats = elevate_scale()->funnel_service->get_stats( $funnel->id );
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html( $funnel->name ); ?></strong></td>
                        <td><?php echo esc_html( $funnel->position ?: '-' ); ?></td>
                        <td><?php echo esc_html( $funnel->location ?: '-' ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-funnels&client=' . $funnel->client_id ) ); ?>">
                                <?php echo esc_html( $client_name ); ?>
                            </a>
                        </td>
                        <td>
                            <span class="es-status es-status-<?php echo esc_attr( $funnel->status ); ?>">
                                <?php
                                $statuses = array( 'active' => 'Aktiv', 'paused' => 'Pausiert', 'archived' => 'Archiviert' );
                                echo esc_html( $statuses[ $funnel->status ] ?? $funnel->status );
                                ?>
                            </span>
                        </td>
                        <td><?php echo esc_html( $funnel->view_count ); ?></td>
                        <td>
                            <code style="font-size: 11px;">/jobs/<?php echo esc_html( $funnel->slug ); ?></code>
                            <a href="<?php echo esc_url( home_url( '/jobs/' . $funnel->slug ) ); ?>" target="_blank" style="margin-left: 5px;">↗</a>
                        </td>
                        <td><?php echo esc_html( gmdate( 'd.m.Y', strtotime( $funnel->created_at ) ) ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
