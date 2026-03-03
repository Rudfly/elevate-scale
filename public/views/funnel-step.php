<?php
/**
 * Funnel Step Page
 *
 * @var object $funnel
 * @var array $questions
 * @var int $step
 * @var int $total_steps
 * @var array $design
 * @var bool $is_contact_step
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Design-Variablen
$primary_color = $design['primary_color'] ?? '#3b82f6';
$secondary_color = $design['secondary_color'] ?? '#1e40af';
$background_color = $design['background_color'] ?? '#f8fafc';
$text_color = $design['text_color'] ?? '#1e293b';
$logo_url = $design['logo_url'] ?? '';
$header_image = $design['header_image'] ?? '';

$progress_percent = ( $step / $total_steps ) * 100;
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html( $funnel->name ); ?> - Schritt <?php echo esc_html( $step ); ?></title>

    <style>
        :root {
            --es-primary: <?php echo esc_attr( $primary_color ); ?>;
            --es-secondary: <?php echo esc_attr( $secondary_color ); ?>;
            --es-background: <?php echo esc_attr( $background_color ); ?>;
            --es-text: <?php echo esc_attr( $text_color ); ?>;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--es-background);
            color: var(--es-text);
            min-height: 100vh;
            line-height: 1.6;
        }

        .es-container { max-width: 680px; margin: 0 auto; padding: 20px; min-height: 100vh; display: flex; flex-direction: column; }
        .es-header { text-align: center; padding: 30px 0; }
        .es-header-image { width: 100%; max-height: 200px; object-fit: cover; border-radius: 16px; margin-bottom: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .es-logo { max-height: 60px; margin-bottom: 20px; }
        .es-title { font-size: 1.5rem; font-weight: 700; color: var(--es-text); }

        .es-progress { background: #e2e8f0; height: 6px; border-radius: 3px; margin: 30px 0; overflow: hidden; }
        .es-progress-bar { background: var(--es-primary); height: 100%; transition: width 0.3s ease; border-radius: 3px; }
        .es-step-indicator { text-align: center; color: #64748b; font-size: 0.875rem; margin-bottom: 20px; }

        .es-card { background: white; border-radius: 16px; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); flex: 1; }

        .es-question { margin-bottom: 25px; }
        .es-question-text { font-weight: 600; margin-bottom: 12px; font-size: 1.1rem; }
        .es-required { color: #ef4444; }

        .es-options { display: flex; flex-direction: column; gap: 10px; }
        .es-option { position: relative; }
        .es-option input { position: absolute; opacity: 0; cursor: pointer; }
        .es-option label { display: flex; align-items: center; padding: 14px 18px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 10px; cursor: pointer; transition: all 0.2s ease; }
        .es-option label:hover { border-color: var(--es-primary); background: #f0f9ff; }
        .es-option input:checked + label { border-color: var(--es-primary); background: #eff6ff; }
        .es-option-icon { width: 22px; height: 22px; border: 2px solid #cbd5e1; border-radius: 50%; margin-right: 12px; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease; }
        .es-option input:checked + label .es-option-icon { border-color: var(--es-primary); background: var(--es-primary); }
        .es-option input:checked + label .es-option-icon::after { content: ''; width: 8px; height: 8px; background: white; border-radius: 50%; }
        .es-checkbox .es-option-icon { border-radius: 4px; }
        .es-checkbox input:checked + label .es-option-icon::after { content: '✓'; color: white; font-size: 14px; font-weight: bold; background: none; }

        .es-input { width: 100%; padding: 14px 18px; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 1rem; transition: border-color 0.2s ease; }
        .es-input:focus { outline: none; border-color: var(--es-primary); }
        .es-textarea { min-height: 120px; resize: vertical; }

        .es-contact-intro { text-align: center; margin-bottom: 30px; }
        .es-contact-intro h2 { font-size: 1.5rem; margin-bottom: 10px; }
        .es-contact-intro p { color: #64748b; }

        .es-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .es-form-group { margin-bottom: 20px; }
        .es-form-label { display: block; font-weight: 600; margin-bottom: 8px; }

        .es-buttons { display: flex; gap: 12px; margin-top: 30px; }
        .es-btn { flex: 1; padding: 16px 24px; border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease; text-align: center; text-decoration: none; }
        .es-btn-primary { background: var(--es-primary); color: white; }
        .es-btn-primary:hover { background: var(--es-secondary); transform: translateY(-2px); }
        .es-btn-secondary { background: #f1f5f9; color: #475569; }
        .es-btn-secondary:hover { background: #e2e8f0; }
        .es-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

        .es-footer { text-align: center; padding: 20px; color: #94a3b8; font-size: 0.75rem; }
        .es-footer a { color: #64748b; }

        .es-spinner { display: none; width: 20px; height: 20px; border: 2px solid rgba(255,255,255,0.3); border-top-color: white; border-radius: 50%; animation: spin 0.8s linear infinite; margin-right: 8px; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .es-btn.loading .es-spinner { display: inline-block; }
        .es-btn.loading { pointer-events: none; }

        .es-error { color: #dc2626; font-size: 0.875rem; margin-top: 5px; display: none; }
        .es-privacy { font-size: 0.75rem; color: #64748b; margin-top: 20px; text-align: center; }
        .es-privacy a { color: var(--es-primary); }

        @media (max-width: 640px) {
            .es-container { padding: 15px; }
            .es-card { padding: 20px; }
            .es-form-row { grid-template-columns: 1fr; }
            .es-buttons { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="es-container">
        <header class="es-header">
            <?php if ( $header_image ) : ?>
                <img src="<?php echo esc_url( $header_image ); ?>" alt="<?php echo esc_attr( $funnel->name ); ?>" class="es-header-image">
            <?php endif; ?>
            <?php if ( $logo_url ) : ?>
                <img src="<?php echo esc_url( $logo_url ); ?>" alt="Logo" class="es-logo">
            <?php endif; ?>
            <h1 class="es-title"><?php echo esc_html( $funnel->name ); ?></h1>
        </header>

        <?php if ( $design['progress_bar'] ?? true ) : ?>
        <div class="es-progress">
            <div class="es-progress-bar" style="width: <?php echo esc_attr( $progress_percent ); ?>%"></div>
        </div>
        <div class="es-step-indicator">Schritt <?php echo esc_html( $step ); ?> von <?php echo esc_html( $total_steps ); ?></div>
        <?php endif; ?>

        <main class="es-card">
            <form id="es-funnel-form" method="post">
                <input type="hidden" name="funnel_id" value="<?php echo esc_attr( $funnel->id ); ?>">
                <input type="hidden" name="step" value="<?php echo esc_attr( $step ); ?>">
                <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'es_funnel_nonce' ) ); ?>">

                <?php if ( $is_contact_step ) : ?>
                    <!-- Kontaktdaten-Formular -->
                    <div class="es-contact-intro">
                        <h2>Fast geschafft!</h2>
                        <p>Tragen Sie Ihre Kontaktdaten ein, damit wir Sie erreichen können.</p>
                    </div>

                    <div class="es-form-row">
                        <div class="es-form-group">
                            <label class="es-form-label">Vorname <span class="es-required">*</span></label>
                            <input type="text" name="first_name" class="es-input" required placeholder="Max">
                        </div>
                        <div class="es-form-group">
                            <label class="es-form-label">Nachname <span class="es-required">*</span></label>
                            <input type="text" name="last_name" class="es-input" required placeholder="Mustermann">
                        </div>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">E-Mail <span class="es-required">*</span></label>
                        <input type="email" name="email" class="es-input" required placeholder="max@beispiel.de">
                        <div class="es-error" id="email-error">Bitte geben Sie eine gültige E-Mail-Adresse ein.</div>
                    </div>

                    <div class="es-form-group">
                        <label class="es-form-label">Telefon <span class="es-required">*</span></label>
                        <input type="tel" name="phone" class="es-input" required placeholder="+49 123 456789">
                    </div>

                    <div class="es-privacy">
                        Mit dem Absenden stimmen Sie unserer
                        <a href="/datenschutz" target="_blank">Datenschutzerklärung</a> zu.
                    </div>

                <?php else : ?>
                    <!-- Normale Fragen -->
                    <?php foreach ( $questions as $question ) : ?>
                        <?php include ES_PLUGIN_DIR . 'public/views/partials/question.php'; ?>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="es-buttons">
                    <?php if ( $step > 1 ) : ?>
                        <a href="<?php echo esc_url( $step === 2 ? home_url( '/jobs/' . $funnel->slug ) : home_url( '/jobs/' . $funnel->slug . '/step/' . ( $step - 1 ) ) ); ?>" class="es-btn es-btn-secondary">
                            Zurück
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="es-btn es-btn-primary">
                        <span class="es-spinner"></span>
                        <?php echo $is_contact_step ? 'Jetzt bewerben' : 'Weiter'; ?>
                    </button>
                </div>
            </form>
        </main>

        <footer class="es-footer">
            <p>Powered by <a href="https://qr-sicherheit.de" target="_blank">Elevate Scale</a></p>
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('es-funnel-form');
            const submitBtn = form.querySelector('button[type="submit"]');
            const isContactStep = <?php echo $is_contact_step ? 'true' : 'false'; ?>;
            const totalSteps = <?php echo $total_steps; ?>;
            const currentStep = <?php echo $step; ?>;

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                // Validierung
                const required = form.querySelectorAll('[required]');
                let valid = true;

                required.forEach(function(input) {
                    if (!input.value.trim()) {
                        valid = false;
                        input.style.borderColor = '#ef4444';
                    } else {
                        input.style.borderColor = '';
                    }
                });

                // E-Mail Validierung
                const emailInput = form.querySelector('input[type="email"]');
                if (emailInput && emailInput.value) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(emailInput.value)) {
                        valid = false;
                        emailInput.style.borderColor = '#ef4444';
                        document.getElementById('email-error').style.display = 'block';
                    } else {
                        document.getElementById('email-error').style.display = 'none';
                    }
                }

                // Radio-Gruppen prüfen
                const radioGroups = {};
                form.querySelectorAll('input[type="radio"][required]').forEach(function(radio) {
                    if (!radioGroups[radio.name]) {
                        radioGroups[radio.name] = form.querySelector('input[name="' + radio.name + '"]:checked');
                    }
                });

                Object.keys(radioGroups).forEach(function(name) {
                    if (!radioGroups[name]) {
                        valid = false;
                    }
                });

                if (!valid) {
                    return;
                }

                // Loading State
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;

                const formData = new FormData(form);

                if (isContactStep) {
                    // Lead einreichen
                    formData.append('action', 'es_submit_lead');

                    fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.href = data.data.redirect_url;
                        } else {
                            alert(data.data.message || 'Ein Fehler ist aufgetreten.');
                            submitBtn.classList.remove('loading');
                            submitBtn.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ein Fehler ist aufgetreten. Bitte versuchen Sie es erneut.');
                        submitBtn.classList.remove('loading');
                        submitBtn.disabled = false;
                    });
                } else {
                    // Antworten speichern und weiter
                    formData.append('action', 'es_save_step');

                    fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        const nextStep = currentStep + 1;
                        if (nextStep <= totalSteps) {
                            window.location.href = '<?php echo esc_url( home_url( '/jobs/' . $funnel->slug ) ); ?>/step/' + nextStep;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        submitBtn.classList.remove('loading');
                        submitBtn.disabled = false;
                    });
                }
            });
        });
    </script>
</body>
</html>
