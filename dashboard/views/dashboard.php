<?php
/**
 * Dashboard Overview
 *
 * @var object $client
 * @var array $stats
 * @var array $recent_leads
 * @var array $funnels
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include ES_PLUGIN_DIR . 'dashboard/views/partials/header.php';
?>

<div class="es-dashboard">
    <div class="es-dashboard-header">
        <div>
            <h1>Willkommen, <?php echo esc_html( $client->contact_name ); ?>!</h1>
            <p class="es-text-muted"><?php echo esc_html( $client->company_name ); ?></p>
        </div>
        <a href="<?php echo esc_url( home_url( '/elevate/funnels/new' ) ); ?>" class="es-btn es-btn-primary">
            + Neuer Funnel
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="es-stats-grid">
        <div class="es-stat-card">
            <div class="es-stat-icon es-stat-blue">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <div class="es-stat-content">
                <div class="es-stat-value"><?php echo esc_html( $stats['leads_count'] ); ?></div>
                <div class="es-stat-label">Gesamt Leads</div>
            </div>
        </div>

        <div class="es-stat-card">
            <div class="es-stat-icon es-stat-red">
                🔥
            </div>
            <div class="es-stat-content">
                <div class="es-stat-value"><?php echo esc_html( $stats['leads_by_qualification']['hot']->count ?? 0 ); ?></div>
                <div class="es-stat-label">Hot Leads</div>
            </div>
        </div>

        <div class="es-stat-card">
            <div class="es-stat-icon es-stat-yellow">
                🟡
            </div>
            <div class="es-stat-content">
                <div class="es-stat-value"><?php echo esc_html( $stats['leads_by_qualification']['warm']->count ?? 0 ); ?></div>
                <div class="es-stat-label">Warm Leads</div>
            </div>
        </div>

        <div class="es-stat-card">
            <div class="es-stat-icon es-stat-green">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
            </div>
            <div class="es-stat-content">
                <div class="es-stat-value"><?php echo esc_html( $stats['new_leads_today'] ); ?></div>
                <div class="es-stat-label">Heute neu</div>
            </div>
        </div>
    </div>

    <div class="es-dashboard-grid">
        <!-- Recent Leads -->
        <div class="es-card">
            <div class="es-card-header">
                <h2>Neueste Leads</h2>
                <a href="<?php echo esc_url( home_url( '/elevate/leads' ) ); ?>" class="es-link">Alle anzeigen →</a>
            </div>
            <div class="es-card-body">
                <?php if ( empty( $recent_leads ) ) : ?>
                    <p class="es-empty-state">Noch keine Leads vorhanden.</p>
                <?php else : ?>
                    <div class="es-lead-list">
                        <?php foreach ( $recent_leads as $lead ) : ?>
                            <a href="<?php echo esc_url( home_url( '/elevate/leads/' . $lead->id ) ); ?>" class="es-lead-item">
                                <div class="es-lead-info">
                                    <div class="es-lead-name">
                                        <?php echo esc_html( $lead->first_name . ' ' . $lead->last_name ); ?>
                                    </div>
                                    <div class="es-lead-meta">
                                        <?php echo esc_html( $lead->email ); ?>
                                    </div>
                                </div>
                                <div class="es-lead-badge es-badge-<?php echo esc_attr( $lead->qualification ); ?>">
                                    <?php
                                    $labels = array( 'hot' => '🔥 Hot', 'warm' => '🟡 Warm', 'cold' => '🔵 Cold', 'disqualified' => '❌' );
                                    echo esc_html( $labels[ $lead->qualification ] ?? $lead->qualification );
                                    ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Funnels Overview -->
        <div class="es-card">
            <div class="es-card-header">
                <h2>Ihre Funnels</h2>
                <a href="<?php echo esc_url( home_url( '/elevate/funnels' ) ); ?>" class="es-link">Verwalten →</a>
            </div>
            <div class="es-card-body">
                <?php if ( empty( $funnels ) ) : ?>
                    <p class="es-empty-state">
                        Noch keine Funnels erstellt.
                        <a href="<?php echo esc_url( home_url( '/elevate/funnels/new' ) ); ?>">Jetzt erstellen</a>
                    </p>
                <?php else : ?>
                    <div class="es-funnel-list">
                        <?php foreach ( $funnels as $funnel ) : ?>
                            <div class="es-funnel-item">
                                <div class="es-funnel-info">
                                    <div class="es-funnel-name"><?php echo esc_html( $funnel->name ); ?></div>
                                    <div class="es-funnel-meta">
                                        <?php if ( $funnel->position ) : ?>
                                            <?php echo esc_html( $funnel->position ); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="es-funnel-status es-status-<?php echo esc_attr( $funnel->status ); ?>">
                                    <?php
                                    $statuses = array( 'active' => 'Aktiv', 'paused' => 'Pausiert', 'archived' => 'Archiviert' );
                                    echo esc_html( $statuses[ $funnel->status ] ?? $funnel->status );
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include ES_PLUGIN_DIR . 'dashboard/views/partials/footer.php'; ?>
