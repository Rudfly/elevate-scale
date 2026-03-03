<?php
/**
 * Funnel Thank You Page
 *
 * @var object $funnel
 * @var array|null $lead_data
 * @var array $design
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$primary_color = $design['primary_color'] ?? '#3b82f6';
$logo_url = $design['logo_url'] ?? '';
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vielen Dank! - <?php echo esc_html( $funnel->name ); ?></title>

    <?php // Meta Pixel Conversion ?>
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
        fbq('track', 'Lead');
    </script>
    <?php endif; ?>

    <?php // Google Ads Conversion Tracking ?>
    <?php if ( ! empty( $funnel->tracking['google_customer_id'] ) && ! empty( $funnel->tracking['google_conversion_label'] ) ) : ?>
    <?php
        $google_id = str_replace( '-', '', $funnel->tracking['google_customer_id'] );
        $google_id = 'AW-' . $google_id;
        $conversion_label = $funnel->tracking['google_conversion_label'];
    ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $google_id ); ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '<?php echo esc_js( $google_id ); ?>');
        // Conversion Event
        gtag('event', 'conversion', {
            'send_to': '<?php echo esc_js( $google_id ); ?>/<?php echo esc_js( $conversion_label ); ?>'
        });
    </script>
    <?php endif; ?>

    <style>
        :root {
            --es-primary: <?php echo esc_attr( $primary_color ); ?>;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .es-thankyou {
            text-align: center;
            max-width: 500px;
        }

        .es-logo {
            max-height: 60px;
            margin-bottom: 30px;
        }

        .es-checkmark {
            width: 100px;
            height: 100px;
            background: var(--es-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .es-checkmark svg {
            width: 50px;
            height: 50px;
            stroke: white;
            stroke-width: 3;
            fill: none;
            animation: drawCheck 0.5s ease 0.3s forwards;
            stroke-dasharray: 50;
            stroke-dashoffset: 50;
        }

        @keyframes drawCheck {
            to { stroke-dashoffset: 0; }
        }

        .es-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 15px;
        }

        .es-message {
            color: #64748b;
            font-size: 1.125rem;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        .es-lead-number {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            display: inline-block;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .es-lead-number span {
            color: #64748b;
            font-size: 0.875rem;
            display: block;
        }

        .es-lead-number strong {
            color: var(--es-primary);
            font-size: 1.25rem;
        }

        .es-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .es-card h3 {
            font-size: 1rem;
            color: #1e293b;
            margin-bottom: 15px;
        }

        .es-steps {
            text-align: left;
        }

        .es-steps li {
            display: flex;
            align-items: center;
            padding: 10px 0;
            color: #475569;
            border-bottom: 1px solid #f1f5f9;
        }

        .es-steps li:last-child {
            border-bottom: none;
        }

        .es-step-number {
            width: 28px;
            height: 28px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
            margin-right: 12px;
            color: var(--es-primary);
        }

        .es-social {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }

        .es-social a {
            width: 45px;
            height: 45px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .es-social a:hover {
            background: var(--es-primary);
            color: white;
            transform: translateY(-2px);
        }

        .es-footer {
            margin-top: 40px;
            color: #94a3b8;
            font-size: 0.75rem;
        }

        .es-footer a {
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="es-thankyou">
        <?php if ( $logo_url ) : ?>
            <img src="<?php echo esc_url( $logo_url ); ?>" alt="Logo" class="es-logo">
        <?php endif; ?>

        <div class="es-checkmark">
            <svg viewBox="0 0 24 24">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>

        <h1 class="es-title">Vielen Dank!</h1>

        <p class="es-message">
            Ihre Bewerbung wurde erfolgreich übermittelt.<br>
            Wir werden uns in Kürze bei Ihnen melden.
        </p>

        <?php if ( $lead_data && ! empty( $lead_data['lead_number'] ) ) : ?>
            <div class="es-lead-number">
                <span>Ihre Referenznummer</span>
                <strong><?php echo esc_html( $lead_data['lead_number'] ); ?></strong>
            </div>
        <?php endif; ?>

        <div class="es-card">
            <h3>Was passiert als Nächstes?</h3>
            <ol class="es-steps">
                <li>
                    <span class="es-step-number">1</span>
                    Wir prüfen Ihre Bewerbung
                </li>
                <li>
                    <span class="es-step-number">2</span>
                    Sie erhalten eine Bestätigung per E-Mail
                </li>
                <li>
                    <span class="es-step-number">3</span>
                    Bei Interesse kontaktieren wir Sie telefonisch
                </li>
            </ol>
        </div>

        <p class="es-footer">
            Powered by <a href="https://qr-sicherheit.de" target="_blank">Elevate Scale</a>
        </p>
    </div>
</body>
</html>
