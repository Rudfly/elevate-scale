<?php
/**
 * Funnel Edit/Create View
 *
 * @var object $client
 * @var object|null $funnel
 * @var array $questions
 * @var bool $is_new
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

include ES_PLUGIN_DIR . 'dashboard/views/partials/header.php';
?>

<div class="es-funnel-edit">
    <div class="es-page-header">
        <div>
            <a href="<?php echo esc_url( home_url( '/elevate/funnels' ) ); ?>" class="es-back-link">← Zurück zu Funnels</a>
            <h1><?php echo $is_new ? 'Neuer Funnel' : 'Funnel bearbeiten'; ?></h1>
        </div>
        <div class="es-header-actions">
            <?php if ( ! $is_new ) : ?>
                <a href="<?php echo esc_url( home_url( '/jobs/' . $funnel->slug ) ); ?>" target="_blank" class="es-btn es-btn-secondary">
                    Vorschau
                </a>
            <?php endif; ?>
            <button type="button" class="es-btn es-btn-primary" onclick="saveFunnel()">
                Speichern
            </button>
        </div>
    </div>

    <form id="funnel-form" class="es-funnel-form">
        <input type="hidden" name="funnel_id" value="<?php echo esc_attr( $funnel->id ?? 0 ); ?>">

        <div class="es-form-grid">
            <!-- Basic Info -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Grundeinstellungen</h2>
                </div>
                <div class="es-card-body">
                    <div class="es-form-group">
                        <label class="es-form-label">Funnel-Name *</label>
                        <input type="text" name="name" class="es-form-input" required
                               value="<?php echo esc_attr( $funnel->name ?? '' ); ?>"
                               placeholder="z.B. Pflegekraft München">
                    </div>

                    <div class="es-form-row">
                        <div class="es-form-group">
                            <label class="es-form-label">Position/Stelle</label>
                            <input type="text" name="position" class="es-form-input"
                                   value="<?php echo esc_attr( $funnel->position ?? '' ); ?>"
                                   placeholder="z.B. Pflegefachkraft (m/w/d)">
                        </div>
                        <div class="es-form-group">
                            <label class="es-form-label">Standort</label>
                            <input type="text" name="location" class="es-form-input"
                                   value="<?php echo esc_attr( $funnel->location ?? '' ); ?>"
                                   placeholder="z.B. München, Bayern">
                        </div>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Beschreibung</label>
                        <textarea name="description" class="es-form-textarea"
                                  placeholder="Kurze Beschreibung der Stelle..."><?php echo esc_textarea( $funnel->description ?? '' ); ?></textarea>
                    </div>

                    <div class="es-form-row">
                        <div class="es-form-group">
                            <label class="es-form-label">Status</label>
                            <select name="status" class="es-form-select">
                                <option value="active" <?php selected( $funnel->status ?? 'active', 'active' ); ?>>Aktiv</option>
                                <option value="paused" <?php selected( $funnel->status ?? '', 'paused' ); ?>>Pausiert</option>
                                <option value="archived" <?php selected( $funnel->status ?? '', 'archived' ); ?>>Archiviert</option>
                            </select>
                        </div>
                        <div class="es-form-group">
                            <label class="es-form-label">Thank-You URL (optional)</label>
                            <input type="url" name="thank_you_url" class="es-form-input"
                                   value="<?php echo esc_url( $funnel->thank_you_url ?? '' ); ?>"
                                   placeholder="https://...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Design -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Design</h2>
                </div>
                <div class="es-card-body">
                    <div class="es-form-row">
                        <div class="es-form-group">
                            <label class="es-form-label">Hauptfarbe</label>
                            <input type="color" name="design[primary_color]" class="es-form-color"
                                   value="<?php echo esc_attr( $funnel->design['primary_color'] ?? '#3b82f6' ); ?>">
                        </div>
                        <div class="es-form-group">
                            <label class="es-form-label">Sekundärfarbe</label>
                            <input type="color" name="design[secondary_color]" class="es-form-color"
                                   value="<?php echo esc_attr( $funnel->design['secondary_color'] ?? '#1e40af' ); ?>">
                        </div>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Header-Bild URL</label>
                        <input type="url" name="design[header_image]" class="es-form-input"
                               value="<?php echo esc_url( $funnel->design['header_image'] ?? '' ); ?>"
                               placeholder="https://... (empfohlen: 1200x400px)">
                        <p class="es-form-hint">Wird oben im Funnel angezeigt. Empfohlene Größe: 1200x400 Pixel.</p>
                        <?php if ( ! empty( $funnel->design['header_image'] ) ) : ?>
                            <div class="es-image-preview" style="margin-top: 10px;">
                                <img src="<?php echo esc_url( $funnel->design['header_image'] ); ?>"
                                     style="max-width: 100%; max-height: 150px; border-radius: 8px;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Logo URL</label>
                        <input type="url" name="design[logo_url]" class="es-form-input"
                               value="<?php echo esc_url( $funnel->design['logo_url'] ?? '' ); ?>"
                               placeholder="https://...">
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-checkbox-label">
                            <input type="checkbox" name="design[progress_bar]" value="1"
                                   <?php checked( $funnel->design['progress_bar'] ?? true ); ?>>
                            Fortschrittsbalken anzeigen
                        </label>
                    </div>
                </div>
            </div>

            <!-- Tracking -->
            <div class="es-card">
                <div class="es-card-header">
                    <h2>Tracking</h2>
                </div>
                <div class="es-card-body">
                    <div class="es-form-group">
                        <label class="es-form-label">Meta Pixel ID</label>
                        <input type="text" name="tracking[meta_pixel_id]" class="es-form-input"
                               value="<?php echo esc_attr( $funnel->tracking['meta_pixel_id'] ?? '' ); ?>"
                               placeholder="z.B. 123456789012345">
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Meta Access Token (für CAPI)</label>
                        <input type="text" name="tracking[meta_access_token]" class="es-form-input"
                               value="<?php echo esc_attr( $funnel->tracking['meta_access_token'] ?? '' ); ?>"
                               placeholder="EAAG...">
                        <p class="es-form-hint">Für server-seitiges Tracking. Erstellen Sie einen Token im Meta Events Manager.</p>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Google Ads Customer ID</label>
                        <input type="text" name="tracking[google_customer_id]" class="es-form-input"
                               value="<?php echo esc_attr( $funnel->tracking['google_customer_id'] ?? '' ); ?>"
                               placeholder="z.B. 123-456-7890">
                        <p class="es-form-hint">Format: 123-456-7890 (mit Bindestrichen)</p>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Google Ads Conversion Action ID</label>
                        <input type="text" name="tracking[google_conversion_action]" class="es-form-input"
                               value="<?php echo esc_attr( $funnel->tracking['google_conversion_action'] ?? '' ); ?>"
                               placeholder="z.B. 123456789">
                        <p class="es-form-hint">Die ID der Conversion-Aktion aus Google Ads.</p>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Google Ads Conversion Label</label>
                        <input type="text" name="tracking[google_conversion_label]" class="es-form-input"
                               value="<?php echo esc_attr( $funnel->tracking['google_conversion_label'] ?? '' ); ?>"
                               placeholder="z.B. AbCdEfGhIjK">
                        <p class="es-form-hint">Das Label der Conversion-Aktion (für gtag.js).</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Questions Section -->
        <div class="es-card es-questions-card">
            <div class="es-card-header">
                <h2>Fragen</h2>
                <button type="button" class="es-btn es-btn-secondary" onclick="addQuestion()">
                    + Frage hinzufügen
                </button>
            </div>
            <div class="es-card-body">
                <div id="questions-container">
                    <?php if ( ! empty( $questions ) ) : ?>
                        <?php foreach ( $questions as $step => $step_questions ) : ?>
                            <?php foreach ( $step_questions as $q ) : ?>
                                <div class="es-question-item" data-question-id="<?php echo esc_attr( $q->id ); ?>">
                                    <div class="es-question-header">
                                        <span class="es-question-handle">☰</span>
                                        <span class="es-question-step">Schritt <?php echo esc_html( $q->step ); ?></span>
                                        <button type="button" class="es-btn-icon" onclick="removeQuestion(this)">✕</button>
                                    </div>
                                    <div class="es-question-body">
                                        <div class="es-form-row">
                                            <div class="es-form-group" style="flex: 2;">
                                                <input type="text" class="es-form-input q-text"
                                                       value="<?php echo esc_attr( $q->question_text ); ?>"
                                                       placeholder="Fragetext">
                                            </div>
                                            <div class="es-form-group" style="flex: 1;">
                                                <select class="es-form-select q-type">
                                                    <option value="single_choice" <?php selected( $q->question_type, 'single_choice' ); ?>>Einzelauswahl</option>
                                                    <option value="multiple_choice" <?php selected( $q->question_type, 'multiple_choice' ); ?>>Mehrfachauswahl</option>
                                                    <option value="text" <?php selected( $q->question_type, 'text' ); ?>>Textfeld</option>
                                                    <option value="number" <?php selected( $q->question_type, 'number' ); ?>>Zahl</option>
                                                </select>
                                            </div>
                                            <div class="es-form-group" style="flex: 0 0 80px;">
                                                <select class="es-form-select q-step">
                                                    <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                                                        <option value="<?php echo $i; ?>" <?php selected( $q->step, $i ); ?>>Step <?php echo $i; ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="es-question-options q-options-container">
                                            <?php if ( in_array( $q->question_type, array( 'single_choice', 'multiple_choice' ), true ) && ! empty( $q->options ) ) : ?>
                                                <?php foreach ( $q->options as $opt ) : ?>
                                                    <div class="es-option-row">
                                                        <input type="text" class="es-form-input q-option"
                                                               value="<?php echo esc_attr( is_array( $opt ) ? $opt['label'] : $opt ); ?>">
                                                        <button type="button" class="es-btn-icon" onclick="removeOption(this)">✕</button>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ( in_array( $q->question_type, array( 'single_choice', 'multiple_choice' ), true ) ) : ?>
                                            <button type="button" class="es-btn es-btn-sm" onclick="addOption(this)">+ Option</button>
                                        <?php endif; ?>
                                        <div class="es-question-settings">
                                            <label><input type="checkbox" class="q-required" <?php checked( $q->is_required ); ?>> Pflichtfeld</label>
                                            <label><input type="checkbox" class="q-disqualifier" <?php checked( $q->is_disqualifier ); ?>> Disqualifikator</label>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div id="no-questions" class="es-empty-state" style="<?php echo empty( $questions ) ? '' : 'display:none;'; ?>">
                    <p>Noch keine Fragen hinzugefügt.</p>
                    <button type="button" class="es-btn es-btn-primary" onclick="addQuestion()">Erste Frage hinzufügen</button>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
    .es-back-link {
        color: var(--es-primary);
        text-decoration: none;
        font-size: 0.875rem;
        display: inline-block;
        margin-bottom: 10px;
    }

    .es-header-actions {
        display: flex;
        gap: 10px;
    }

    .es-form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    .es-form-grid > .es-card:first-child {
        grid-column: span 2;
    }

    .es-form-row {
        display: flex;
        gap: 15px;
    }

    .es-form-row .es-form-group {
        flex: 1;
    }

    .es-form-color {
        width: 60px;
        height: 40px;
        padding: 2px;
        border: 1px solid var(--es-border);
        border-radius: 6px;
        cursor: pointer;
    }

    .es-form-hint {
        font-size: 0.75rem;
        color: var(--es-text-muted);
        margin-top: 5px;
    }

    .es-form-checkbox-label {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }

    .es-questions-card .es-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .es-question-item {
        border: 1px solid var(--es-border);
        border-radius: 8px;
        margin-bottom: 15px;
        background: #fafafa;
    }

    .es-question-header {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 15px;
        background: #f1f5f9;
        border-radius: 8px 8px 0 0;
    }

    .es-question-handle {
        cursor: grab;
        color: var(--es-text-muted);
    }

    .es-question-step {
        font-size: 0.75rem;
        color: var(--es-text-muted);
        flex: 1;
    }

    .es-btn-icon {
        background: none;
        border: none;
        cursor: pointer;
        color: var(--es-text-muted);
        font-size: 1rem;
        padding: 4px;
    }

    .es-btn-icon:hover {
        color: var(--es-danger);
    }

    .es-question-body {
        padding: 15px;
    }

    .es-question-options {
        margin: 10px 0;
    }

    .es-option-row {
        display: flex;
        gap: 8px;
        margin-bottom: 8px;
    }

    .es-option-row .es-form-input {
        flex: 1;
    }

    .es-question-settings {
        display: flex;
        gap: 20px;
        margin-top: 10px;
        font-size: 0.875rem;
    }

    .es-question-settings label {
        display: flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
    }

    .es-btn-sm {
        padding: 6px 12px;
        font-size: 0.75rem;
    }

    @media (max-width: 1024px) {
        .es-form-grid {
            grid-template-columns: 1fr;
        }

        .es-form-grid > .es-card:first-child {
            grid-column: 1;
        }
    }
</style>

<script>
    let questionCounter = <?php echo count( $questions ?? array() ); ?>;

    function addQuestion() {
        questionCounter++;
        const container = document.getElementById('questions-container');
        const noQuestions = document.getElementById('no-questions');
        noQuestions.style.display = 'none';

        const html = `
            <div class="es-question-item" data-question-id="new_${questionCounter}">
                <div class="es-question-header">
                    <span class="es-question-handle">☰</span>
                    <span class="es-question-step">Neue Frage</span>
                    <button type="button" class="es-btn-icon" onclick="removeQuestion(this)">✕</button>
                </div>
                <div class="es-question-body">
                    <div class="es-form-row">
                        <div class="es-form-group" style="flex: 2;">
                            <input type="text" class="es-form-input q-text" placeholder="Fragetext eingeben...">
                        </div>
                        <div class="es-form-group" style="flex: 1;">
                            <select class="es-form-select q-type" onchange="toggleOptions(this)">
                                <option value="single_choice">Einzelauswahl</option>
                                <option value="multiple_choice">Mehrfachauswahl</option>
                                <option value="text">Textfeld</option>
                                <option value="number">Zahl</option>
                            </select>
                        </div>
                        <div class="es-form-group" style="flex: 0 0 80px;">
                            <select class="es-form-select q-step">
                                <option value="1">Step 1</option>
                                <option value="2">Step 2</option>
                                <option value="3">Step 3</option>
                                <option value="4">Step 4</option>
                                <option value="5">Step 5</option>
                            </select>
                        </div>
                    </div>
                    <div class="es-question-options q-options-container">
                        <div class="es-option-row">
                            <input type="text" class="es-form-input q-option" placeholder="Option 1">
                            <button type="button" class="es-btn-icon" onclick="removeOption(this)">✕</button>
                        </div>
                    </div>
                    <button type="button" class="es-btn es-btn-sm add-option-btn" onclick="addOption(this)">+ Option</button>
                    <div class="es-question-settings">
                        <label><input type="checkbox" class="q-required" checked> Pflichtfeld</label>
                        <label><input type="checkbox" class="q-disqualifier"> Disqualifikator</label>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', html);
    }

    function removeQuestion(btn) {
        const item = btn.closest('.es-question-item');
        item.remove();

        const container = document.getElementById('questions-container');
        if (container.children.length === 0) {
            document.getElementById('no-questions').style.display = '';
        }
    }

    function addOption(btn) {
        const container = btn.previousElementSibling;
        const html = `
            <div class="es-option-row">
                <input type="text" class="es-form-input q-option" placeholder="Option...">
                <button type="button" class="es-btn-icon" onclick="removeOption(this)">✕</button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
    }

    function removeOption(btn) {
        btn.closest('.es-option-row').remove();
    }

    function toggleOptions(select) {
        const body = select.closest('.es-question-body');
        const optionsContainer = body.querySelector('.q-options-container');
        const addBtn = body.querySelector('.add-option-btn');
        const showOptions = ['single_choice', 'multiple_choice'].includes(select.value);

        if (optionsContainer) optionsContainer.style.display = showOptions ? '' : 'none';
        if (addBtn) addBtn.style.display = showOptions ? '' : 'none';
    }

    function saveFunnel() {
        const form = document.getElementById('funnel-form');
        const formData = new FormData(form);

        // Fragen sammeln
        const questions = [];
        document.querySelectorAll('.es-question-item').forEach((item, index) => {
            const options = [];
            item.querySelectorAll('.q-option').forEach(opt => {
                if (opt.value.trim()) {
                    options.push(opt.value.trim());
                }
            });

            questions.push({
                question_text: item.querySelector('.q-text').value,
                question_type: item.querySelector('.q-type').value,
                step: parseInt(item.querySelector('.q-step').value),
                options: options,
                is_required: item.querySelector('.q-required').checked ? 1 : 0,
                is_disqualifier: item.querySelector('.q-disqualifier').checked ? 1 : 0,
                sort_order: index
            });
        });

        formData.append('questions', JSON.stringify(questions));

        ES_DASHBOARD.ajax('es_dashboard_save_funnel', Object.fromEntries(formData), function(result) {
            if (result.success) {
                ES_DASHBOARD.toast(result.data.message);
                if (<?php echo $is_new ? 'true' : 'false'; ?>) {
                    window.location.href = '<?php echo esc_url( home_url( '/elevate/funnels' ) ); ?>/' + result.data.funnel_id;
                }
            } else {
                ES_DASHBOARD.toast(result.data.message, 'error');
            }
        });
    }
</script>

<?php include ES_PLUGIN_DIR . 'dashboard/views/partials/footer.php'; ?>
