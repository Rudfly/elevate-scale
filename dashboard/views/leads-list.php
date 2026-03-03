<?php
/**
 * Leads List View
 *
 * @var object $client
 * @var array $leads
 * @var int $total_leads
 * @var array $funnels
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include ES_PLUGIN_DIR . 'dashboard/views/partials/header.php';

$current_page = max( 1, floor( ( absint( $_GET['offset'] ?? 0 ) ) / 20 ) + 1 );
$total_pages = ceil( $total_leads / 20 );
?>

<div class="es-leads">
    <div class="es-page-header">
        <div>
            <h1>Leads</h1>
            <p class="es-text-muted"><?php echo esc_html( $total_leads ); ?> Leads gesamt</p>
        </div>
        <button class="es-btn es-btn-secondary es-export-btn">
            📥 CSV Export
        </button>
    </div>

    <!-- Filters -->
    <div class="es-card" style="margin-bottom: 20px;">
        <div class="es-card-body">
            <form method="get" class="es-filters">
                <select name="funnel" class="es-form-select">
                    <option value="">Alle Funnels</option>
                    <?php foreach ( $funnels as $funnel ) : ?>
                        <option value="<?php echo esc_attr( $funnel->id ); ?>" <?php selected( $_GET['funnel'] ?? '', $funnel->id ); ?>>
                            <?php echo esc_html( $funnel->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="qualification" class="es-form-select">
                    <option value="">Alle Qualifikationen</option>
                    <option value="hot" <?php selected( $_GET['qualification'] ?? '', 'hot' ); ?>>🔥 Hot</option>
                    <option value="warm" <?php selected( $_GET['qualification'] ?? '', 'warm' ); ?>>🟡 Warm</option>
                    <option value="cold" <?php selected( $_GET['qualification'] ?? '', 'cold' ); ?>>🔵 Cold</option>
                    <option value="disqualified" <?php selected( $_GET['qualification'] ?? '', 'disqualified' ); ?>>❌ Disqualifiziert</option>
                </select>

                <select name="status" class="es-form-select">
                    <option value="">Alle Status</option>
                    <option value="new" <?php selected( $_GET['status'] ?? '', 'new' ); ?>>Neu</option>
                    <option value="contacted" <?php selected( $_GET['status'] ?? '', 'contacted' ); ?>>Kontaktiert</option>
                    <option value="interview" <?php selected( $_GET['status'] ?? '', 'interview' ); ?>>Interview</option>
                    <option value="hired" <?php selected( $_GET['status'] ?? '', 'hired' ); ?>>Eingestellt</option>
                    <option value="rejected" <?php selected( $_GET['status'] ?? '', 'rejected' ); ?>>Abgelehnt</option>
                </select>

                <input type="text" name="search" class="es-form-input" placeholder="Suchen..." value="<?php echo esc_attr( $_GET['search'] ?? '' ); ?>" style="width: 200px;">

                <button type="submit" class="es-btn es-btn-primary">Filtern</button>
                <a href="<?php echo esc_url( home_url( '/elevate/leads' ) ); ?>" class="es-btn es-btn-secondary">Zurücksetzen</a>
            </form>
        </div>
    </div>

    <!-- Leads Table -->
    <div class="es-card">
        <div class="es-card-body" style="padding: 0;">
            <?php if ( empty( $leads ) ) : ?>
                <p class="es-empty-state">Keine Leads gefunden.</p>
            <?php else : ?>
                <table class="es-table">
                    <thead>
                        <tr>
                            <th>Lead</th>
                            <th>Kontakt</th>
                            <th>Funnel</th>
                            <th>Score</th>
                            <th>Qualifikation</th>
                            <th>Status</th>
                            <th>Datum</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $leads as $lead ) : ?>
                            <tr>
                                <td>
                                    <div class="es-lead-name"><?php echo esc_html( $lead->first_name . ' ' . $lead->last_name ); ?></div>
                                    <div class="es-lead-meta"><?php echo esc_html( $lead->lead_number ); ?></div>
                                </td>
                                <td>
                                    <div><?php echo esc_html( $lead->email ); ?></div>
                                    <div class="es-lead-meta"><?php echo esc_html( $lead->phone ); ?></div>
                                </td>
                                <td>
                                    <?php
                                    $funnel_name = '-';
                                    foreach ( $funnels as $f ) {
                                        if ( $f->id == $lead->funnel_id ) {
                                            $funnel_name = $f->name;
                                            break;
                                        }
                                    }
                                    echo esc_html( $funnel_name );
                                    ?>
                                </td>
                                <td>
                                    <strong><?php echo esc_html( $lead->score ); ?></strong>/100
                                </td>
                                <td>
                                    <span class="es-lead-badge es-badge-<?php echo esc_attr( $lead->qualification ); ?>">
                                        <?php
                                        $labels = array( 'hot' => '🔥 Hot', 'warm' => '🟡 Warm', 'cold' => '🔵 Cold', 'disqualified' => '❌' );
                                        echo esc_html( $labels[ $lead->qualification ] ?? $lead->qualification );
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <select class="es-form-select es-status-select" data-lead-id="<?php echo esc_attr( $lead->id ); ?>" style="width: 130px; padding: 6px 10px;">
                                        <option value="new" <?php selected( $lead->status, 'new' ); ?>>Neu</option>
                                        <option value="contacted" <?php selected( $lead->status, 'contacted' ); ?>>Kontaktiert</option>
                                        <option value="interview" <?php selected( $lead->status, 'interview' ); ?>>Interview</option>
                                        <option value="hired" <?php selected( $lead->status, 'hired' ); ?>>Eingestellt</option>
                                        <option value="rejected" <?php selected( $lead->status, 'rejected' ); ?>>Abgelehnt</option>
                                    </select>
                                </td>
                                <td>
                                    <?php echo esc_html( gmdate( 'd.m.Y', strtotime( $lead->created_at ) ) ); ?>
                                </td>
                                <td>
                                    <a href="<?php echo esc_url( home_url( '/elevate/leads/' . $lead->id ) ); ?>" class="es-btn es-btn-secondary" style="padding: 6px 12px;">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ( $total_pages > 1 ) : ?>
                    <div class="es-pagination" style="padding: 20px;">
                        <?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
                            <?php
                            $offset = ( $i - 1 ) * 20;
                            $url = add_query_arg( 'offset', $offset );
                            ?>
                            <?php if ( $i === $current_page ) : ?>
                                <span class="current"><?php echo esc_html( $i ); ?></span>
                            <?php else : ?>
                                <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $i ); ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include ES_PLUGIN_DIR . 'dashboard/views/partials/footer.php'; ?>
