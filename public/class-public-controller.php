<?php
/**
 * Public Controller für Elevate Scale
 *
 * Handhabt alle öffentlichen Funnel-Seiten
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Public_Controller {

    private $funnel_service;
    private $lead_service;
    private $tracking_service;

    public function __construct(
        ES_Funnel_Service $funnel_service,
        ES_Lead_Service $lead_service,
        ES_Tracking_Service $tracking_service
    ) {
        $this->funnel_service = $funnel_service;
        $this->lead_service = $lead_service;
        $this->tracking_service = $tracking_service;

        // AJAX Handler registrieren
        add_action( 'wp_ajax_es_submit_lead', array( $this, 'ajax_submit_lead' ) );
        add_action( 'wp_ajax_nopriv_es_submit_lead', array( $this, 'ajax_submit_lead' ) );
        add_action( 'wp_ajax_es_track_event', array( $this, 'ajax_track_event' ) );
        add_action( 'wp_ajax_nopriv_es_track_event', array( $this, 'ajax_track_event' ) );
    }

    /**
     * Rendert die Funnel-Landing-Page
     */
    public function render_funnel_landing() {
        $slug = get_query_var( 'es_funnel_slug' );
        $funnel = $this->funnel_service->get_by_slug( $slug );

        if ( ! $funnel || $funnel->status !== 'active' ) {
            $this->render_404();
            return;
        }

        // View-Count erhöhen
        $this->funnel_service->track_view( $funnel->id );

        // Tracking Event
        $utm_params = $this->tracking_service->extract_utm_params();
        $this->tracking_service->track_event( array(
            'funnel_id'  => $funnel->id,
            'event_type' => 'page_view',
            'step'       => 0,
            'source'     => $utm_params['utm_source'] ?? '',
            'utm_params' => $utm_params,
        ) );

        // Fragen für ersten Step holen
        $questions = $this->funnel_service->get_questions( $funnel->id, 1 );
        $total_steps = $this->get_total_steps( $funnel->id );

        // Design-Variablen
        $design = $funnel->design;

        // View laden
        include ES_PLUGIN_DIR . 'public/views/funnel-landing.php';
    }

    /**
     * Rendert einen Funnel-Schritt
     */
    public function render_funnel_step() {
        $slug = get_query_var( 'es_funnel_slug' );
        $step = absint( get_query_var( 'es_step' ) );

        $funnel = $this->funnel_service->get_by_slug( $slug );

        if ( ! $funnel || $funnel->status !== 'active' ) {
            $this->render_404();
            return;
        }

        // Session-Daten prüfen
        if ( ! isset( $_SESSION ) ) {
            session_start();
        }

        $session_key = 'es_funnel_' . $funnel->id;
        $session_data = $_SESSION[ $session_key ] ?? array();

        // Fragen für diesen Step
        $questions = $this->funnel_service->get_questions( $funnel->id, $step );
        $total_steps = $this->get_total_steps( $funnel->id );

        if ( empty( $questions ) && $step > 1 ) {
            // Letzter Step = Kontaktdaten
            $is_contact_step = true;
        } else {
            $is_contact_step = false;
        }

        // Design-Variablen
        $design = $funnel->design;

        // Tracking
        $this->tracking_service->track_event( array(
            'funnel_id'  => $funnel->id,
            'event_type' => 'step_start',
            'step'       => $step,
        ) );

        include ES_PLUGIN_DIR . 'public/views/funnel-step.php';
    }

    /**
     * Rendert die Danke-Seite
     */
    public function render_funnel_thankyou() {
        $slug = get_query_var( 'es_funnel_slug' );
        $funnel = $this->funnel_service->get_by_slug( $slug );

        if ( ! $funnel ) {
            $this->render_404();
            return;
        }

        // Session-Daten holen
        if ( ! isset( $_SESSION ) ) {
            session_start();
        }

        $session_key = 'es_funnel_' . $funnel->id;
        $lead_data = $_SESSION[ $session_key . '_result' ] ?? null;

        // Design-Variablen
        $design = $funnel->design;

        include ES_PLUGIN_DIR . 'public/views/funnel-thankyou.php';

        // Session aufräumen
        unset( $_SESSION[ $session_key ] );
        unset( $_SESSION[ $session_key . '_result' ] );
    }

    /**
     * Ermittelt die Gesamtzahl der Steps
     */
    private function get_total_steps( $funnel_id ) {
        global $wpdb;
        $table = ES_Database::get_table_name( 'funnel_questions' );

        $max_step = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT MAX(step) FROM $table WHERE funnel_id = %d",
                $funnel_id
            )
        );

        // +1 für Kontaktdaten-Step
        return ( (int) $max_step ) + 1;
    }

    /**
     * AJAX: Lead einreichen
     */
    public function ajax_submit_lead() {
        // Nonce prüfen
        if ( ! check_ajax_referer( 'es_funnel_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Sicherheitsprüfung fehlgeschlagen.' ) );
        }

        $funnel_id = absint( $_POST['funnel_id'] ?? 0 );
        $funnel = $this->funnel_service->get( $funnel_id );

        if ( ! $funnel ) {
            wp_send_json_error( array( 'message' => 'Funnel nicht gefunden.' ) );
        }

        // Session starten
        if ( ! isset( $_SESSION ) ) {
            session_start();
        }

        $session_key = 'es_funnel_' . $funnel->id;
        $session_data = $_SESSION[ $session_key ] ?? array();

        // Kontaktdaten
        $first_name = sanitize_text_field( $_POST['first_name'] ?? '' );
        $last_name = sanitize_text_field( $_POST['last_name'] ?? '' );
        $email = sanitize_email( $_POST['email'] ?? '' );
        $phone = sanitize_text_field( $_POST['phone'] ?? '' );

        // Validierung
        if ( empty( $email ) || ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.' ) );
        }

        // Antworten aus Session sammeln
        $answers = $session_data['answers'] ?? array();

        // Aktuelle Step-Antworten hinzufügen
        if ( isset( $_POST['answers'] ) && is_array( $_POST['answers'] ) ) {
            foreach ( $_POST['answers'] as $question_id => $answer ) {
                $answers[ $question_id ] = is_array( $answer )
                    ? array_map( 'sanitize_text_field', $answer )
                    : sanitize_text_field( $answer );
            }
        }

        // UTM-Parameter aus Session
        $utm = $session_data['utm'] ?? $this->tracking_service->extract_utm_params();

        // Lead erstellen
        $result = $this->lead_service->create( $funnel, array(
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'email'        => $email,
            'phone'        => $phone,
            'answers'      => $answers,
            'source'       => $utm['utm_source'] ?? '',
            'utm_source'   => $utm['utm_source'] ?? '',
            'utm_medium'   => $utm['utm_medium'] ?? '',
            'utm_campaign' => $utm['utm_campaign'] ?? '',
            'utm_content'  => $utm['utm_content'] ?? '',
            'utm_term'     => $utm['utm_term'] ?? '',
            'gclid'        => $utm['gclid'] ?? '',
            'fbclid'       => $utm['fbclid'] ?? '',
        ) );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        // Tracking: Conversion
        $this->tracking_service->track_event( array(
            'funnel_id'  => $funnel->id,
            'lead_id'    => $result['lead_id'],
            'event_type' => 'conversion',
        ) );

        // Meta CAPI Event senden
        $this->tracking_service->send_meta_event( $funnel, array(
            'event_name'  => 'Lead',
            'email'       => $email,
            'phone'       => $phone,
            'first_name'  => $first_name,
            'last_name'   => $last_name,
            'custom_data' => array(
                'lead_id'       => $result['lead_id'],
                'funnel_name'   => $funnel->name,
                'score'         => $result['score'],
                'qualification' => $result['qualification'],
            ),
        ) );

        // E-Mail-Benachrichtigung senden
        $this->send_lead_notification( $funnel, $result['lead_id'] );

        // Ergebnis in Session speichern für Danke-Seite
        $_SESSION[ $session_key . '_result' ] = $result;

        // Redirect-URL
        $redirect_url = $funnel->thank_you_url ?: home_url( "/jobs/{$funnel->slug}/danke" );

        wp_send_json_success( array(
            'message'      => 'Bewerbung erfolgreich eingereicht!',
            'redirect_url' => $redirect_url,
            'lead_number'  => $result['lead_number'],
        ) );
    }

    /**
     * Sendet Lead-Benachrichtigung
     */
    private function send_lead_notification( $funnel, $lead_id ) {
        $lead = $this->lead_service->get( $lead_id );
        if ( ! $lead ) {
            return;
        }

        $client_service = elevate_scale()->client_service;
        $client = $client_service->get( $funnel->client_id );

        if ( ! $client ) {
            return;
        }

        $email_service = elevate_scale()->email_service;
        $email_service->send_new_lead_notification( $client, $lead, $funnel );
    }

    /**
     * AJAX: Step-Antworten speichern
     */
    public function ajax_save_step() {
        if ( ! check_ajax_referer( 'es_funnel_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'Sicherheitsprüfung fehlgeschlagen.' ) );
        }

        $funnel_id = absint( $_POST['funnel_id'] ?? 0 );
        $step = absint( $_POST['step'] ?? 0 );
        $answers = $_POST['answers'] ?? array();

        if ( ! isset( $_SESSION ) ) {
            session_start();
        }

        $session_key = 'es_funnel_' . $funnel_id;

        if ( ! isset( $_SESSION[ $session_key ] ) ) {
            $_SESSION[ $session_key ] = array(
                'answers' => array(),
                'utm'     => $this->tracking_service->extract_utm_params(),
            );
        }

        // Antworten sanitizen und speichern
        foreach ( $answers as $question_id => $answer ) {
            $_SESSION[ $session_key ]['answers'][ $question_id ] = is_array( $answer )
                ? array_map( 'sanitize_text_field', $answer )
                : sanitize_text_field( $answer );
        }

        // Tracking
        $this->tracking_service->track_event( array(
            'funnel_id'  => $funnel_id,
            'event_type' => 'step_complete',
            'step'       => $step,
        ) );

        wp_send_json_success( array( 'message' => 'Gespeichert' ) );
    }

    /**
     * AJAX: Tracking Event
     */
    public function ajax_track_event() {
        $funnel_id = absint( $_POST['funnel_id'] ?? 0 );
        $event_type = sanitize_text_field( $_POST['event_type'] ?? 'page_view' );
        $step = absint( $_POST['step'] ?? 0 );

        $this->tracking_service->track_event( array(
            'funnel_id'  => $funnel_id,
            'event_type' => $event_type,
            'step'       => $step,
        ) );

        wp_send_json_success();
    }

    /**
     * Rendert 404-Seite
     */
    private function render_404() {
        status_header( 404 );
        include ES_PLUGIN_DIR . 'public/views/404.php';
    }
}
