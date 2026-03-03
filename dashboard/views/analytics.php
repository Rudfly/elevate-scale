<?php
/**
 * Analytics View
 *
 * @var object $client
 * @var array $lead_stats
 * @var array $funnels
 * @var int $days
 * @var int $funnel_id
 * @var array|null $funnel_analytics
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include ES_PLUGIN_DIR . 'dashboard/views/partials/header.php';

// Daten für Chart vorbereiten
$chart_labels = array();
$chart_data = array();

foreach ( $lead_stats as $stat ) {
    $chart_labels[] = gmdate( 'd.m.', strtotime( $stat->date ) );
    $chart_data[] = (int) $stat->total;
}
?>

<div class="es-analytics">
    <div class="es-page-header">
        <div>
            <h1>Analytics</h1>
            <p class="es-text-muted">Übersicht Ihrer Lead-Performance</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="es-card" style="margin-bottom: 20px;">
        <div class="es-card-body">
            <form method="get" class="es-filters">
                <select name="days" class="es-form-select">
                    <option value="7" <?php selected( $days, 7 ); ?>>Letzte 7 Tage</option>
                    <option value="30" <?php selected( $days, 30 ); ?>>Letzte 30 Tage</option>
                    <option value="90" <?php selected( $days, 90 ); ?>>Letzte 90 Tage</option>
                </select>

                <select name="funnel" class="es-form-select">
                    <option value="">Alle Funnels</option>
                    <?php foreach ( $funnels as $funnel ) : ?>
                        <option value="<?php echo esc_attr( $funnel->id ); ?>" <?php selected( $funnel_id, $funnel->id ); ?>>
                            <?php echo esc_html( $funnel->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="es-btn es-btn-primary">Aktualisieren</button>
            </form>
        </div>
    </div>

    <!-- Chart -->
    <div class="es-card" style="margin-bottom: 20px;">
        <div class="es-card-header">
            <h2>Leads über Zeit</h2>
        </div>
        <div class="es-card-body">
            <div class="es-chart-container">
                <canvas id="leadsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="es-analytics-grid">
        <div class="es-card">
            <div class="es-card-body">
                <h3 class="es-analytics-title">Leads nach Qualifikation</h3>
                <?php
                $qual_totals = array( 'hot' => 0, 'warm' => 0, 'cold' => 0, 'disqualified' => 0 );
                foreach ( $lead_stats as $stat ) {
                    $qual_totals['hot'] += (int) $stat->hot;
                    $qual_totals['warm'] += (int) $stat->warm;
                    $qual_totals['cold'] += (int) $stat->cold;
                    $qual_totals['disqualified'] += (int) $stat->disqualified;
                }
                $total = array_sum( $qual_totals );
                ?>
                <div class="es-qual-bars">
                    <?php foreach ( $qual_totals as $qual => $count ) : ?>
                        <?php $percent = $total > 0 ? ( $count / $total ) * 100 : 0; ?>
                        <div class="es-qual-bar-item">
                            <div class="es-qual-bar-label">
                                <span class="es-qual-badge es-badge-<?php echo esc_attr( $qual ); ?>">
                                    <?php
                                    $labels = array( 'hot' => '🔥 Hot', 'warm' => '🟡 Warm', 'cold' => '🔵 Cold', 'disqualified' => '❌ Disq.' );
                                    echo esc_html( $labels[ $qual ] ?? $qual );
                                    ?>
                                </span>
                                <span><?php echo esc_html( $count ); ?></span>
                            </div>
                            <div class="es-qual-bar">
                                <div class="es-qual-bar-fill es-bar-<?php echo esc_attr( $qual ); ?>" style="width: <?php echo esc_attr( $percent ); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if ( $funnel_analytics ) : ?>
            <div class="es-card">
                <div class="es-card-body">
                    <h3 class="es-analytics-title">Funnel Performance</h3>
                    <div class="es-performance-stats">
                        <div class="es-perf-stat">
                            <div class="es-perf-value"><?php echo esc_html( $funnel_analytics['totals']['views'] ); ?></div>
                            <div class="es-perf-label">Aufrufe</div>
                        </div>
                        <div class="es-perf-stat">
                            <div class="es-perf-value"><?php echo esc_html( $funnel_analytics['totals']['conversions'] ); ?></div>
                            <div class="es-perf-label">Conversions</div>
                        </div>
                        <div class="es-perf-stat">
                            <div class="es-perf-value"><?php echo esc_html( $funnel_analytics['totals']['conversion_rate'] ); ?>%</div>
                            <div class="es-perf-label">CVR</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="es-card">
                <div class="es-card-body">
                    <h3 class="es-analytics-title">Traffic-Quellen</h3>
                    <?php if ( empty( $funnel_analytics['sources'] ) ) : ?>
                        <p class="es-text-muted">Keine Daten vorhanden.</p>
                    <?php else : ?>
                        <div class="es-sources-list">
                            <?php foreach ( $funnel_analytics['sources'] as $source ) : ?>
                                <div class="es-source-item">
                                    <span><?php echo esc_html( $source->source ?: 'Direkt' ); ?></span>
                                    <span class="es-source-count"><?php echo esc_html( $source->count ); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .es-chart-container {
        height: 300px;
    }

    .es-analytics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
    }

    .es-analytics-title {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 20px;
    }

    .es-qual-bars {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .es-qual-bar-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 5px;
        font-size: 0.875rem;
    }

    .es-qual-bar {
        height: 8px;
        background: #e2e8f0;
        border-radius: 4px;
        overflow: hidden;
    }

    .es-qual-bar-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.3s ease;
    }

    .es-bar-hot { background: #dc2626; }
    .es-bar-warm { background: #f59e0b; }
    .es-bar-cold { background: #3b82f6; }
    .es-bar-disqualified { background: #6b7280; }

    .es-performance-stats {
        display: flex;
        justify-content: space-around;
        text-align: center;
    }

    .es-perf-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--es-primary);
    }

    .es-perf-label {
        font-size: 0.875rem;
        color: var(--es-text-muted);
    }

    .es-sources-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .es-source-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid var(--es-border);
    }

    .es-source-item:last-child {
        border-bottom: none;
    }

    .es-source-count {
        font-weight: 600;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('leadsChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo wp_json_encode( $chart_labels ); ?>,
                datasets: [{
                    label: 'Leads',
                    data: <?php echo wp_json_encode( $chart_data ); ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    });
</script>

<?php include ES_PLUGIN_DIR . 'dashboard/views/partials/footer.php'; ?>
