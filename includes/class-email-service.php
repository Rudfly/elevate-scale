<?php
/**
 * Email Service für Elevate Scale
 *
 * E-Mail-Benachrichtigungen für Leads und Mandanten
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Email_Service {

    /**
     * Sendet E-Mail bei neuem Lead
     */
    public function send_new_lead_notification( $client, $lead, $funnel ) {
        $to = $client->email;
        $subject = sprintf(
            '[Elevate Scale] Neuer Lead: %s %s (%s)',
            $lead->first_name,
            $lead->last_name,
            $lead->qualification
        );

        $qualification_labels = array(
            'hot'          => 'HOT - Sehr qualifiziert',
            'warm'         => 'WARM - Qualifiziert',
            'cold'         => 'COLD - Weniger qualifiziert',
            'disqualified' => 'Disqualifiziert',
        );

        $status_emoji = array(
            'hot'          => '🔥',
            'warm'         => '🟡',
            'cold'         => '🔵',
            'disqualified' => '❌',
        );

        $qualification_label = $qualification_labels[ $lead->qualification ] ?? $lead->qualification;
        $emoji = $status_emoji[ $lead->qualification ] ?? '';

        $message = $this->get_template( 'new-lead', array(
            'client_name'         => $client->contact_name,
            'lead_number'         => $lead->lead_number,
            'lead_name'           => trim( $lead->first_name . ' ' . $lead->last_name ),
            'lead_email'          => $lead->email,
            'lead_phone'          => $lead->phone,
            'funnel_name'         => $funnel->name,
            'funnel_position'     => $funnel->position,
            'score'               => $lead->score,
            'qualification'       => $qualification_label,
            'qualification_emoji' => $emoji,
            'dashboard_url'       => home_url( '/elevate/leads/' . $lead->id ),
            'created_at'          => $lead->created_at,
        ) );

        return $this->send( $to, $subject, $message );
    }

    /**
     * Sendet tägliche Lead-Zusammenfassung
     */
    public function send_daily_summary( $client, $stats ) {
        if ( $stats['total'] === 0 ) {
            return false; // Keine E-Mail wenn keine neuen Leads
        }

        $to = $client->email;
        $subject = sprintf(
            '[Elevate Scale] Tagesbericht: %d neue Leads',
            $stats['total']
        );

        $message = $this->get_template( 'daily-summary', array(
            'client_name'   => $client->contact_name,
            'total_leads'   => $stats['total'],
            'hot_leads'     => $stats['hot'] ?? 0,
            'warm_leads'    => $stats['warm'] ?? 0,
            'cold_leads'    => $stats['cold'] ?? 0,
            'dashboard_url' => home_url( '/elevate/dashboard' ),
            'date'          => current_time( 'd.m.Y' ),
        ) );

        return $this->send( $to, $subject, $message );
    }

    /**
     * Sendet Willkommens-E-Mail an neuen Mandanten
     */
    public function send_welcome_email( $client, $password ) {
        $to = $client->email;
        $subject = 'Willkommen bei Elevate Scale';

        $message = $this->get_template( 'welcome-client', array(
            'client_name'   => $client->contact_name,
            'company_name'  => $client->company_name,
            'email'         => $client->email,
            'password'      => $password,
            'login_url'     => home_url( '/elevate/login' ),
            'dashboard_url' => home_url( '/elevate/dashboard' ),
        ) );

        return $this->send( $to, $subject, $message );
    }

    /**
     * Sendet Passwort-Reset-E-Mail
     */
    public function send_password_reset( $client, $reset_token ) {
        $to = $client->email;
        $subject = 'Passwort zurücksetzen - Elevate Scale';

        $reset_url = add_query_arg( array(
            'action' => 'reset',
            'token'  => $reset_token,
        ), home_url( '/elevate/login' ) );

        $message = $this->get_template( 'password-reset', array(
            'client_name' => $client->contact_name,
            'reset_url'   => $reset_url,
            'expires'     => '24 Stunden',
        ) );

        return $this->send( $to, $subject, $message );
    }

    /**
     * Lädt ein E-Mail-Template
     */
    private function get_template( $template_name, $vars = array() ) {
        $template_file = ES_PLUGIN_DIR . "templates/emails/{$template_name}.html";

        // Fallback auf Standard-Template wenn Datei nicht existiert
        if ( ! file_exists( $template_file ) ) {
            return $this->get_default_template( $template_name, $vars );
        }

        $content = file_get_contents( $template_file );

        // Variablen ersetzen
        foreach ( $vars as $key => $value ) {
            $content = str_replace( '{{' . $key . '}}', esc_html( $value ), $content );
        }

        return $content;
    }

    /**
     * Standard-Templates falls Dateien nicht existieren
     */
    private function get_default_template( $template_name, $vars ) {
        switch ( $template_name ) {
            case 'new-lead':
                return $this->default_new_lead_template( $vars );

            case 'daily-summary':
                return $this->default_daily_summary_template( $vars );

            case 'welcome-client':
                return $this->default_welcome_template( $vars );

            case 'password-reset':
                return $this->default_password_reset_template( $vars );

            default:
                return '';
        }
    }

    /**
     * Standard-Template für neuen Lead
     */
    private function default_new_lead_template( $vars ) {
        $html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #3b82f6; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9fafb; }
        .lead-card { background: white; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .qualification { font-size: 24px; font-weight: bold; text-align: center; padding: 10px; border-radius: 4px; }
        .hot { background: #fef2f2; color: #dc2626; }
        .warm { background: #fefce8; color: #ca8a04; }
        .cold { background: #eff6ff; color: #2563eb; }
        .disqualified { background: #f3f4f6; color: #6b7280; }
        .button { display: inline-block; background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; }
        .footer { text-align: center; padding: 20px; color: #6b7280; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>' . esc_html( $vars['qualification_emoji'] ) . ' Neuer Lead eingegangen</h1>
        </div>
        <div class="content">
            <p>Hallo ' . esc_html( $vars['client_name'] ) . ',</p>
            <p>Sie haben einen neuen Lead über Ihren Funnel "<strong>' . esc_html( $vars['funnel_name'] ) . '</strong>" erhalten.</p>

            <div class="lead-card">
                <div class="qualification ' . esc_attr( strtolower( explode( ' ', $vars['qualification'] )[0] ) ) . '">
                    ' . esc_html( $vars['qualification'] ) . ' - Score: ' . esc_html( $vars['score'] ) . '/100
                </div>

                <p><strong>Lead-Nr.:</strong> ' . esc_html( $vars['lead_number'] ) . '</p>
                <p><strong>Name:</strong> ' . esc_html( $vars['lead_name'] ) . '</p>
                <p><strong>E-Mail:</strong> ' . esc_html( $vars['lead_email'] ) . '</p>
                <p><strong>Telefon:</strong> ' . esc_html( $vars['lead_phone'] ) . '</p>
                <p><strong>Position:</strong> ' . esc_html( $vars['funnel_position'] ) . '</p>
                <p><strong>Eingegangen:</strong> ' . esc_html( $vars['created_at'] ) . '</p>
            </div>

            <p style="text-align: center;">
                <a href="' . esc_url( $vars['dashboard_url'] ) . '" class="button">Lead im Dashboard ansehen</a>
            </p>
        </div>
        <div class="footer">
            <p>Diese E-Mail wurde automatisch von Elevate Scale gesendet.</p>
        </div>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Standard-Template für tägliche Zusammenfassung
     */
    private function default_daily_summary_template( $vars ) {
        $html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #3b82f6; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9fafb; }
        .stats { display: flex; justify-content: space-around; margin: 20px 0; }
        .stat { text-align: center; padding: 15px; }
        .stat-number { font-size: 32px; font-weight: bold; }
        .button { display: inline-block; background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; }
        .footer { text-align: center; padding: 20px; color: #6b7280; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Tagesbericht ' . esc_html( $vars['date'] ) . '</h1>
        </div>
        <div class="content">
            <p>Hallo ' . esc_html( $vars['client_name'] ) . ',</p>
            <p>Hier ist Ihre tägliche Lead-Zusammenfassung:</p>

            <div class="stats">
                <div class="stat">
                    <div class="stat-number">' . esc_html( $vars['total_leads'] ) . '</div>
                    <div>Gesamt</div>
                </div>
                <div class="stat">
                    <div class="stat-number" style="color: #dc2626;">🔥 ' . esc_html( $vars['hot_leads'] ) . '</div>
                    <div>Hot</div>
                </div>
                <div class="stat">
                    <div class="stat-number" style="color: #ca8a04;">🟡 ' . esc_html( $vars['warm_leads'] ) . '</div>
                    <div>Warm</div>
                </div>
                <div class="stat">
                    <div class="stat-number" style="color: #2563eb;">🔵 ' . esc_html( $vars['cold_leads'] ) . '</div>
                    <div>Cold</div>
                </div>
            </div>

            <p style="text-align: center;">
                <a href="' . esc_url( $vars['dashboard_url'] ) . '" class="button">Zum Dashboard</a>
            </p>
        </div>
        <div class="footer">
            <p>Diese E-Mail wurde automatisch von Elevate Scale gesendet.</p>
        </div>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Standard-Template für Willkommens-E-Mail
     */
    private function default_welcome_template( $vars ) {
        $html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #3b82f6; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9fafb; }
        .credentials { background: white; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .button { display: inline-block; background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; }
        .footer { text-align: center; padding: 20px; color: #6b7280; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Willkommen bei Elevate Scale!</h1>
        </div>
        <div class="content">
            <p>Hallo ' . esc_html( $vars['client_name'] ) . ',</p>
            <p>Ihr Konto für <strong>' . esc_html( $vars['company_name'] ) . '</strong> wurde erfolgreich erstellt.</p>

            <div class="credentials">
                <h3>Ihre Zugangsdaten:</h3>
                <p><strong>E-Mail:</strong> ' . esc_html( $vars['email'] ) . '</p>
                <p><strong>Passwort:</strong> ' . esc_html( $vars['password'] ) . '</p>
                <p style="color: #dc2626; font-size: 12px;">Bitte ändern Sie Ihr Passwort nach dem ersten Login!</p>
            </div>

            <p style="text-align: center;">
                <a href="' . esc_url( $vars['login_url'] ) . '" class="button">Jetzt einloggen</a>
            </p>
        </div>
        <div class="footer">
            <p>Bei Fragen stehen wir Ihnen gerne zur Verfügung.</p>
        </div>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Standard-Template für Passwort-Reset
     */
    private function default_password_reset_template( $vars ) {
        $html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #3b82f6; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9fafb; }
        .button { display: inline-block; background: #3b82f6; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; }
        .footer { text-align: center; padding: 20px; color: #6b7280; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Passwort zurücksetzen</h1>
        </div>
        <div class="content">
            <p>Hallo ' . esc_html( $vars['client_name'] ) . ',</p>
            <p>Sie haben eine Anfrage zum Zurücksetzen Ihres Passworts gestellt.</p>
            <p>Klicken Sie auf den Button unten, um ein neues Passwort zu setzen:</p>

            <p style="text-align: center;">
                <a href="' . esc_url( $vars['reset_url'] ) . '" class="button">Passwort zurücksetzen</a>
            </p>

            <p style="font-size: 12px; color: #6b7280;">
                Dieser Link ist ' . esc_html( $vars['expires'] ) . ' gültig.<br>
                Falls Sie diese Anfrage nicht gestellt haben, ignorieren Sie diese E-Mail.
            </p>
        </div>
        <div class="footer">
            <p>Diese E-Mail wurde automatisch von Elevate Scale gesendet.</p>
        </div>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Sendet eine E-Mail
     */
    private function send( $to, $subject, $message ) {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Elevate Scale <noreply@' . wp_parse_url( home_url(), PHP_URL_HOST ) . '>',
        );

        return wp_mail( $to, $subject, $message, $headers );
    }
}
