<?php
/**
 * Funnel Landing Page
 *
 * @var object $funnel
 * @var array $questions
 * @var int $total_steps
 * @var array $design
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Design-Variablen mit Defaults
$primary_color = $design['primary_color'] ?? '#3b82f6';
$secondary_color = $design['secondary_color'] ?? '#1e40af';
$background_color = $design['background_color'] ?? '#f8fafc';
$text_color = $design['text_color'] ?? '#1e293b';
$logo_url = $design['logo_url'] ?? '';
$header_image = $design['header_image'] ?? '';
$background_image = $design['background_image'] ?? '';

// UTM-Parameter für Session
$utm_params = json_encode( elevate_scale()->tracking_service->extract_utm_params() );
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html( $funnel->name ); ?></title>
    <meta name="description" content="<?php echo esc_attr( wp_strip_all_tags( $funnel->description ) ); ?>">

    <?php // Meta Pixel ?>
    <?php if ( ! empty( $funnel->tracking['meta_pixel_id'] ) ) : ?>
    <script>
        !function(f,b,e,v,n,t,s)
        {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
        n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t,s)}(window, document,'script',
        'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '<?php echo esc_js( $funnel->tracking['meta_pixel_id'] ); ?>');
        fbq('track', 'PageView');
    </script>
    <?php endif; ?>

    <?php // Google Ads gtag.js ?>
    <?php if ( ! empty( $funnel->tracking['google_customer_id'] ) ) : ?>
    <?php
        $google_id = str_replace( '-', '', $funnel->tracking['google_customer_id'] );
        $google_id = 'AW-' . $google_id;
    ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $google_id ); ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?php echo esc_js( $google_id ); ?>');
    </script>
    <?php endif; ?>

    <style>
        :root {
            --es-primary: <?php echo esc_attr( $primary_color ); ?>;
            --es-secondary: <?php echo esc_attr( $secondary_color ); ?>;
            --es-background: <?php echo esc_attr( $background_color ); ?>;
            --es-text: <?php echo esc_attr( $text_color ); ?>;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--es-background);
            color: var(--es-text);
            min-height: 100vh;
            line-height: 1.6;
        }

        .es-container {
            max-width: 680px;
            margin: 0 auto;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .es-header {
            text-align: center;
            padding: 30px 0;
        }

        .es-logo {
            max-height: 60px;
            margin-bottom: 20px;
        }

        .es-header-image {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            border-radius: 16px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }

        .es-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--es-text);
            margin-bottom: 10px;
        }

        .es-position {
            font-size: 1.25rem;
            color: var(--es-primary);
            font-weight: 600;
            margin-bottom: 5px;
        }

        .es-location {
            color: #64748b;
            font-size: 1rem;
        }

        .es-progress {
            background: #e2e8f0;
            height: 6px;
            border-radius: 3px;
            margin: 30px 0;
            overflow: hidden;
        }

        .es-progress-bar {
            background: var(--es-primary);
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 3px;
        }

        .es-step-indicator {
            text-align: center;
            color: #64748b;
            font-size: 0.875rem;
            margin-bottom: 20px;
        }

        .es-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            flex: 1;
        }

        .es-description {
            color: #475569;
            margin-bottom: 30px;
            font-size: 1rem;
        }

        .es-question {
            margin-bottom: 25px;
        }

        .es-question-text {
            font-weight: 600;
            margin-bottom: 12px;
            font-size: 1.1rem;
        }

        .es-required {
            color: #ef4444;
        }

        .es-options {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .es-option {
            position: relative;
        }

        .es-option input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }

        .es-option label {
            display: flex;
            align-items: center;
            padding: 14px 18px;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 1rem;
        }

        .es-option label:hover {
            border-color: var(--es-primary);
            background: #f0f9ff;
        }

        .es-option input:checked + label {
            border-color: var(--es-primary);
            background: #eff6ff;
        }

        .es-option-icon {
            width: 22px;
            height: 22px;
            border: 2px solid #cbd5e1;
            border-radius: 50%;
            margin-right: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .es-option input:checked + label .es-option-icon {
            border-color: var(--es-primary);
            background: var(--es-primary);
        }

        .es-option input:checked + label .es-option-icon::after {
            content: '';
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
        }

        .es-checkbox .es-option-icon {
            border-radius: 4px;
        }

        .es-checkbox input:checked + label .es-option-icon::after {
            content: '✓';
            color: white;
            font-size: 14px;
            font-weight: bold;
            background: none;
        }

        .es-input {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.2s ease;
        }

        .es-input:focus {
            outline: none;
            border-color: var(--es-primary);
        }

        .es-textarea {
            min-height: 120px;
            resize: vertical;
        }

        .es-buttons {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .es-btn {
            flex: 1;
            padding: 16px 24px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
            text-decoration: none;
        }

        .es-btn-primary {
            background: var(--es-primary);
            color: white;
        }

        .es-btn-primary:hover {
            background: var(--es-secondary);
            transform: translateY(-2px);
        }

        .es-btn-secondary {
            background: #f1f5f9;
            color: #475569;
        }

        .es-btn-secondary:hover {
            background: #e2e8f0;
        }

        .es-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .es-footer {
            text-align: center;
            padding: 20px;
            color: #94a3b8;
            font-size: 0.75rem;
        }

        .es-footer a {
            color: #64748b;
        }

        /* Mobile */
        @media (max-width: 640px) {
            .es-container {
                padding: 15px;
            }

            .es-title {
                font-size: 1.5rem;
            }

            .es-card {
                padding: 20px;
                border-radius: 12px;
            }

            .es-buttons {
                flex-direction: column;
            }
        }

        /* Loading Spinner */
        .es-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 8px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .es-btn.loading .es-spinner {
            display: inline-block;
        }

        .es-btn.loading {
            pointer-events: none;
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
            <?php if ( $funnel->position ) : ?>
                <p class="es-position"><?php echo esc_html( $funnel->position ); ?></p>
            <?php endif; ?>
            <?php if ( $funnel->location ) : ?>
                <p class="es-location">📍 <?php echo esc_html( $funnel->location ); ?></p>
            <?php endif; ?>
        </header>

        <?php if ( $design['progress_bar'] ?? true ) : ?>
        <div class="es-progress">
            <div class="es-progress-bar" style="width: <?php echo esc_attr( ( 1 / $total_steps ) * 100 ); ?>%"></div>
        </div>
        <div class="es-step-indicator">Schritt 1 von <?php echo esc_html( $total_steps ); ?></div>
        <?php endif; ?>

        <main class="es-card">
            <?php if ( $funnel->description ) : ?>
                <div class="es-description">
                    <?php echo wp_kses_post( $funnel->description ); ?>
                </div>
            <?php endif; ?>

            <form id="es-funnel-form" method="post">
                <input type="hidden" name="funnel_id" value="<?php echo esc_attr( $funnel->id ); ?>">
                <input type="hidden" name="step" value="1">
                <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'es_funnel_nonce' ) ); ?>">
                <input type="hidden" name="utm_params" value='<?php echo esc_attr( $utm_params ); ?>'>

                <?php foreach ( $questions as $question ) : ?>
                    <?php include ES_PLUGIN_DIR . 'public/views/partials/question.php'; ?>
                <?php endforeach; ?>

                <div class="es-buttons">
                    <button type="submit" class="es-btn es-btn-primary">
                        <span class="es-spinner"></span>
                        Weiter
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

                // Radio/Checkbox Gruppen prüfen
                const radioGroups = {};
                form.querySelectorAll('input[type="radio"][required]').forEach(function(radio) {
                    if (!radioGroups[radio.name]) {
                        radioGroups[radio.name] = form.querySelector('input[name="' + radio.name + '"]:checked');
                    }
                });

                Object.keys(radioGroups).forEach(function(name) {
                    if (!radioGroups[name]) {
                        valid = false;
                        const group = form.querySelectorAll('input[name="' + name + '"]');
                        group.forEach(function(radio) {
                            radio.closest('.es-option').querySelector('label').style.borderColor = '#ef4444';
                        });
                    }
                });

                if (!valid) {
                    return;
                }

                // Loading State
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;

                // FormData sammeln
                const formData = new FormData(form);
                formData.append('action', 'es_save_step');

                // AJAX Request
                fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    // Zum nächsten Step navigieren
                    const step = parseInt(formData.get('step'));
                    window.location.href = '<?php echo esc_url( home_url( '/jobs/' . $funnel->slug ) ); ?>/step/' + (step + 1);
                })
                .catch(error => {
                    console.error('Error:', error);
                    submitBtn.classList.remove('loading');
                    submitBtn.disabled = false;
                });
            });

            // UTM Parameter in Session speichern
            const utmParams = form.querySelector('input[name="utm_params"]').value;
            if (utmParams) {
                sessionStorage.setItem('es_utm_<?php echo esc_js( $funnel->id ); ?>', utmParams);
            }
        });
    </script>
</body>
</html>
