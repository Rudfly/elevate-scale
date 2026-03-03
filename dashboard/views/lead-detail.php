<?php
/**
 * Lead Detail View
 *
 * @var object $client
 * @var object $lead
 * @var array $questions
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include ES_PLUGIN_DIR . 'dashboard/views/partials/header.php';

$qualification_labels = array(
    'hot'          => '🔥 Hot - Sehr qualifiziert',
    'warm'         => '🟡 Warm - Qualifiziert',
    'cold'         => '🔵 Cold - Weniger qualifiziert',
    'disqualified' => '❌ Disqualifiziert',
);

$status_labels = array(
    'new'       => 'Neu',
    'contacted' => 'Kontaktiert',
    'interview' => 'Interview',
    'hired'     => 'Eingestellt',
    'rejected'  => 'Abgelehnt',
);
?>

<div class="es-lead-detail">
    <div class="es-page-header">
        <div>
            <a href="<?php echo esc_url( home_url( '/elevate/leads' ) ); ?>" class="es-back-link">← Zurück zu Leads</a>
            <h1><?php echo esc_html( $lead->first_name . ' ' . $lead->last_name ); ?></h1>
            <p class="es-text-muted"><?php echo esc_html( $lead->lead_number ); ?> • <?php echo esc_html( $lead->funnel_name ?? 'Unbekannter Funnel' ); ?></p>
        </div>
    </div>

    <div class="es-detail-grid">
        <!-- Main Info -->
        <div class="es-detail-main">
            <!-- Score Card -->
            <div class="es-card es-score-card">
                <div class="es-card-body">
                    <div class="es-score-display">
                        <div class="es-score-circle es-score-<?php echo esc_attr( $lead->qualification ); ?>">
                            <span class="es-score-value"><?php echo esc_html( $lead->score ); ?></span>
                            <span class="es-score-max">/100</span>
                        </div>
                        <div class="es-score-info">
                            <div class="es-qualification-badge es-badge-<?php echo esc_attr( $lead->qualification ); ?>">
                                <?php echo esc_html( $qualification_labels[ $lead->qualification ] ?? $lead->qualification ); ?>
                            </div>
                            <p class="es-text-muted">Lead Score basierend auf den Antworten</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Answers -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Antworten</h2>
                </div>
                <div class="es-card-body">
                    <?php if ( empty( $lead->answers ) ) : ?>
                        <p class="es-empty-state">Keine Antworten vorhanden.</p>
                    <?php else : ?>
                        <div class="es-answers-list">
                            <?php foreach ( $questions as $question ) : ?>
                                <?php
                                $answer = $lead->answers[ $question->id ] ?? null;
                                if ( $answer === null ) {
                                    continue;
                                }
                                ?>
                                <div class="es-answer-item">
                                    <div class="es-answer-question">
                                        <?php echo esc_html( $question->question_text ); ?>
                                    </div>
                                    <div class="es-answer-value">
                                        <?php
                                        if ( is_array( $answer ) ) {
                                            echo esc_html( implode( ', ', $answer ) );
                                        } else {
                                            echo esc_html( $answer );
                                        }
                                        ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Notes -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Notizen</h2>
                </div>
                <div class="es-card-body">
                    <textarea id="lead-notes" class="es-form-textarea" placeholder="Notizen zum Lead hinzufügen..."><?php echo esc_textarea( $lead->notes ?? '' ); ?></textarea>
                    <button type="button" class="es-btn es-btn-primary" style="margin-top: 10px;" onclick="saveNotes()">
                        Notizen speichern
                    </button>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="es-detail-sidebar">
            <!-- Contact Info -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Kontaktdaten</h2>
                </div>
                <div class="es-card-body">
                    <div class="es-info-item">
                        <div class="es-info-label">E-Mail</div>
                        <div class="es-info-value">
                            <a href="mailto:<?php echo esc_attr( $lead->email ); ?>"><?php echo esc_html( $lead->email ); ?></a>
                        </div>
                    </div>
                    <div class="es-info-item">
                        <div class="es-info-label">Telefon</div>
                        <div class="es-info-value">
                            <a href="tel:<?php echo esc_attr( $lead->phone ); ?>"><?php echo esc_html( $lead->phone ); ?></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Status</h2>
                </div>
                <div class="es-card-body">
                    <select class="es-form-select es-status-select" data-lead-id="<?php echo esc_attr( $lead->id ); ?>" style="width: 100%;">
                        <?php foreach ( $status_labels as $value => $label ) : ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $lead->status, $value ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if ( $lead->contacted_at ) : ?>
                        <p class="es-text-muted" style="margin-top: 10px; font-size: 0.75rem;">
                            Kontaktiert am: <?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $lead->contacted_at ) ) ); ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Source -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Quelle</h2>
                </div>
                <div class="es-card-body">
                    <?php if ( $lead->utm_source || $lead->utm_campaign ) : ?>
                        <div class="es-info-item">
                            <div class="es-info-label">UTM Source</div>
                            <div class="es-info-value"><?php echo esc_html( $lead->utm_source ?: '-' ); ?></div>
                        </div>
                        <div class="es-info-item">
                            <div class="es-info-label">UTM Medium</div>
                            <div class="es-info-value"><?php echo esc_html( $lead->utm_medium ?: '-' ); ?></div>
                        </div>
                        <div class="es-info-item">
                            <div class="es-info-label">UTM Campaign</div>
                            <div class="es-info-value"><?php echo esc_html( $lead->utm_campaign ?: '-' ); ?></div>
                        </div>
                    <?php else : ?>
                        <p class="es-text-muted">Keine Tracking-Daten vorhanden.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Meta -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Details</h2>
                </div>
                <div class="es-card-body">
                    <div class="es-info-item">
                        <div class="es-info-label">Erstellt</div>
                        <div class="es-info-value"><?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $lead->created_at ) ) ); ?></div>
                    </div>
                    <div class="es-info-item">
                        <div class="es-info-label">Funnel</div>
                        <div class="es-info-value"><?php echo esc_html( $lead->funnel_name ?? '-' ); ?></div>
                    </div>
                    <?php if ( $lead->funnel_position ) : ?>
                        <div class="es-info-item">
                            <div class="es-info-label">Position</div>
                            <div class="es-info-value"><?php echo esc_html( $lead->funnel_position ); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .es-back-link {
        color: var(--es-primary);
        text-decoration: none;
        font-size: 0.875rem;
        display: inline-block;
        margin-bottom: 10px;
    }

    .es-back-link:hover {
        text-decoration: underline;
    }

    .es-detail-grid {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 20px;
    }

    .es-score-card .es-card-body {
        padding: 30px;
    }

    .es-score-display {
        display: flex;
        align-items: center;
        gap: 30px;
    }

    .es-score-circle {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: #f8fafc;
        border: 4px solid;
    }

    .es-score-hot { border-color: #dc2626; background: #fef2f2; }
    .es-score-warm { border-color: #ca8a04; background: #fefce8; }
    .es-score-cold { border-color: #2563eb; background: #eff6ff; }
    .es-score-disqualified { border-color: #6b7280; background: #f3f4f6; }

    .es-score-value {
        font-size: 2.5rem;
        font-weight: 700;
        line-height: 1;
    }

    .es-score-max {
        color: var(--es-text-muted);
        font-size: 0.875rem;
    }

    .es-qualification-badge {
        font-size: 1rem;
        font-weight: 600;
        padding: 8px 16px;
        border-radius: 8px;
        margin-bottom: 10px;
        display: inline-block;
    }

    .es-answers-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .es-answer-item {
        padding: 15px;
        background: #f8fafc;
        border-radius: 8px;
    }

    .es-answer-question {
        font-weight: 500;
        margin-bottom: 5px;
        color: var(--es-text);
    }

    .es-answer-value {
        color: var(--es-text-muted);
    }

    .es-info-item {
        padding: 10px 0;
        border-bottom: 1px solid var(--es-border);
    }

    .es-info-item:last-child {
        border-bottom: none;
    }

    .es-info-label {
        font-size: 0.75rem;
        color: var(--es-text-muted);
        margin-bottom: 2px;
    }

    .es-info-value {
        font-weight: 500;
    }

    .es-info-value a {
        color: var(--es-primary);
        text-decoration: none;
    }

    .es-info-value a:hover {
        text-decoration: underline;
    }

    @media (max-width: 1024px) {
        .es-detail-grid {
            grid-template-columns: 1fr;
        }

        .es-score-display {
            flex-direction: column;
            text-align: center;
        }
    }
</style>

<script>
    function saveNotes() {
        const notes = document.getElementById('lead-notes').value;
        ES_DASHBOARD.updateLeadNotes(<?php echo esc_js( $lead->id ); ?>, notes, function(result) {
            if (result.success) {
                ES_DASHBOARD.toast('Notizen gespeichert');
            } else {
                ES_DASHBOARD.toast(result.data.message, 'error');
            }
        });
    }
</script>

<?php include ES_PLUGIN_DIR . 'dashboard/views/partials/footer.php'; ?>
