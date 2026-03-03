<?php
/**
 * Funnels List View
 *
 * @var object $client
 * @var array $funnels
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include ES_PLUGIN_DIR . 'dashboard/views/partials/header.php';
?>

<div class="es-funnels">
    <div class="es-page-header">
        <div>
            <h1>Funnels</h1>
            <p class="es-text-muted"><?php echo count( $funnels ); ?> Funnel(s)</p>
        </div>
        <a href="<?php echo esc_url( home_url( '/elevate/funnels/new' ) ); ?>" class="es-btn es-btn-primary">
            + Neuer Funnel
        </a>
    </div>

    <?php if ( empty( $funnels ) ) : ?>
        <div class="es-card">
            <div class="es-card-body">
                <div class="es-empty-state" style="padding: 60px 20px;">
                    <h3>Noch keine Funnels</h3>
                    <p>Erstellen Sie Ihren ersten Recruiting-Funnel.</p>
                    <a href="<?php echo esc_url( home_url( '/elevate/funnels/new' ) ); ?>" class="es-btn es-btn-primary" style="margin-top: 15px;">
                        Ersten Funnel erstellen
                    </a>
                </div>
            </div>
        </div>
    <?php else : ?>
        <div class="es-funnels-grid">
            <?php foreach ( $funnels as $funnel ) : ?>
                <div class="es-card es-funnel-card">
                    <div class="es-card-body">
                        <div class="es-funnel-header">
                            <div>
                                <h3 class="es-funnel-title"><?php echo esc_html( $funnel->name ); ?></h3>
                                <?php if ( $funnel->position ) : ?>
                                    <p class="es-funnel-position"><?php echo esc_html( $funnel->position ); ?></p>
                                <?php endif; ?>
                                <?php if ( $funnel->location ) : ?>
                                    <p class="es-funnel-location">📍 <?php echo esc_html( $funnel->location ); ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="es-funnel-status es-status-<?php echo esc_attr( $funnel->status ); ?>">
                                <?php
                                $statuses = array( 'active' => 'Aktiv', 'paused' => 'Pausiert', 'archived' => 'Archiviert' );
                                echo esc_html( $statuses[ $funnel->status ] ?? $funnel->status );
                                ?>
                            </span>
                        </div>

                        <div class="es-funnel-stats">
                            <div class="es-funnel-stat">
                                <span class="es-funnel-stat-value"><?php echo esc_html( $funnel->stats['views'] ?? 0 ); ?></span>
                                <span class="es-funnel-stat-label">Aufrufe</span>
                            </div>
                            <div class="es-funnel-stat">
                                <span class="es-funnel-stat-value"><?php echo esc_html( $funnel->stats['total_leads'] ?? 0 ); ?></span>
                                <span class="es-funnel-stat-label">Leads</span>
                            </div>
                            <div class="es-funnel-stat">
                                <span class="es-funnel-stat-value"><?php echo esc_html( $funnel->stats['conversion_rate'] ?? 0 ); ?>%</span>
                                <span class="es-funnel-stat-label">Conversion</span>
                            </div>
                        </div>

                        <div class="es-funnel-url">
                            <input type="text" readonly value="<?php echo esc_url( home_url( '/jobs/' . $funnel->slug ) ); ?>" class="es-form-input">
                            <button type="button" class="es-btn es-btn-secondary" onclick="copyUrl(this)" title="URL kopieren">
                                📋
                            </button>
                        </div>

                        <div class="es-funnel-actions">
                            <a href="<?php echo esc_url( home_url( '/elevate/funnels/' . $funnel->id ) ); ?>" class="es-btn es-btn-secondary">
                                Bearbeiten
                            </a>
                            <a href="<?php echo esc_url( home_url( '/jobs/' . $funnel->slug ) ); ?>" target="_blank" class="es-btn es-btn-secondary">
                                Vorschau
                            </a>
                            <button type="button" class="es-btn es-btn-danger es-delete-funnel" data-funnel-id="<?php echo esc_attr( $funnel->id ); ?>">
                                Löschen
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
    .es-funnels-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
        gap: 20px;
    }

    .es-funnel-card {
        transition: box-shadow 0.2s;
    }

    .es-funnel-card:hover {
        box-shadow: var(--es-shadow-lg);
    }

    .es-funnel-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 20px;
    }

    .es-funnel-title {
        font-size: 1.125rem;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .es-funnel-position {
        color: var(--es-primary);
        font-weight: 500;
        font-size: 0.875rem;
    }

    .es-funnel-location {
        color: var(--es-text-muted);
        font-size: 0.875rem;
        margin-top: 4px;
    }

    .es-funnel-stats {
        display: flex;
        gap: 30px;
        padding: 15px 0;
        border-top: 1px solid var(--es-border);
        border-bottom: 1px solid var(--es-border);
        margin-bottom: 15px;
    }

    .es-funnel-stat {
        display: flex;
        flex-direction: column;
    }

    .es-funnel-stat-value {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--es-text);
    }

    .es-funnel-stat-label {
        font-size: 0.75rem;
        color: var(--es-text-muted);
    }

    .es-funnel-url {
        display: flex;
        gap: 8px;
        margin-bottom: 15px;
    }

    .es-funnel-url .es-form-input {
        font-size: 0.75rem;
        color: var(--es-text-muted);
    }

    .es-funnel-actions {
        display: flex;
        gap: 8px;
    }

    @media (max-width: 640px) {
        .es-funnels-grid {
            grid-template-columns: 1fr;
        }

        .es-funnel-actions {
            flex-wrap: wrap;
        }
    }
</style>

<script>
    function copyUrl(btn) {
        const input = btn.previousElementSibling;
        input.select();
        document.execCommand('copy');
        ES_DASHBOARD.toast('URL kopiert!');
    }
</script>

<?php include ES_PLUGIN_DIR . 'dashboard/views/partials/footer.php'; ?>
