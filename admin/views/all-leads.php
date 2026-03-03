<?php
/**
 * Admin All Leads View
 *
 * @var array $leads
 * @var array $clients
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_client = absint( $_GET['client'] ?? 0 );
$search = sanitize_text_field( $_GET['search'] ?? '' );
?>
<div class="wrap es-admin">
    <h1>Alle Leads</h1>

    <div class="es-admin-filters">
        <form method="get">
            <input type="hidden" name="page" value="elevate-scale-leads">

            <select name="client">
                <option value="">Alle Mandanten</option>
                <?php foreach ( $clients as $client ) : ?>
                    <option value="<?php echo esc_attr( $client->id ); ?>" <?php selected( $current_client, $client->id ); ?>>
                        <?php echo esc_html( $client->company_name ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="search" placeholder="Suchen..." value="<?php echo esc_attr( $search ); ?>">

            <button type="submit" class="button">Filtern</button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-leads' ) ); ?>" class="button">Zurücksetzen</a>
        </form>
    </div>

    <?php if ( empty( $leads ) ) : ?>
        <div class="es-admin-card">
            <p>Keine Leads gefunden.</p>
        </div>
    <?php else : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Lead-Nr.</th>
                    <th>Name</th>
                    <th>E-Mail</th>
                    <th>Telefon</th>
                    <th>Mandant</th>
                    <th>Score</th>
                    <th>Qualifikation</th>
                    <th>Status</th>
                    <th>Datum</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $leads as $lead ) : ?>
                    <?php
                    $client_name = '-';
                    foreach ( $clients as $c ) {
                        if ( $c->id == $lead->client_id ) {
                            $client_name = $c->company_name;
                            break;
                        }
                    }
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html( $lead->lead_number ); ?></strong></td>
                        <td><?php echo esc_html( $lead->first_name . ' ' . $lead->last_name ); ?></td>
                        <td><a href="mailto:<?php echo esc_attr( $lead->email ); ?>"><?php echo esc_html( $lead->email ); ?></a></td>
                        <td><?php echo esc_html( $lead->phone ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=elevate-scale-leads&client=' . $lead->client_id ) ); ?>">
                                <?php echo esc_html( $client_name ); ?>
                            </a>
                        </td>
                        <td><?php echo esc_html( $lead->score ); ?>/100</td>
                        <td>
                            <span class="es-badge es-badge-<?php echo esc_attr( $lead->qualification ); ?>">
                                <?php
                                $labels = array( 'hot' => '🔥 Hot', 'warm' => '🟡 Warm', 'cold' => '🔵 Cold', 'disqualified' => '❌' );
                                echo esc_html( $labels[ $lead->qualification ] ?? $lead->qualification );
                                ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $status_labels = array(
                                'new' => 'Neu',
                                'contacted' => 'Kontaktiert',
                                'interview' => 'Interview',
                                'hired' => 'Eingestellt',
                                'rejected' => 'Abgelehnt'
                            );
                            echo esc_html( $status_labels[ $lead->status ] ?? $lead->status );
                            ?>
                        </td>
                        <td><?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $lead->created_at ) ) ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
