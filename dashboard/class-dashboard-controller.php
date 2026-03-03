<?php
/**
 * Dashboard Controller für Elevate Scale
 *
 * Handhabt alle Client-Dashboard-Seiten
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Dashboard_Controller {

    private $auth_handler;
    private $client_service;
    private $funnel_service;
    private $lead_service;

    public function __construct(
        ES_Auth_Handler $auth_handler,
        ES_Client_Service $client_service,
        ES_Funnel_Service $funnel_service,
        ES_Lead_Service $lead_service
    ) {
        $this->auth_handler = $auth_handler;
        $this->client_service = $client_service;
        $this->funnel_service = $funnel_service;
        $this->lead_service = $lead_service;

        // AJAX Handler
        add_action( 'wp_ajax_es_dashboard_update_lead', array( $this, 'ajax_update_lead' ) );
        add_action( 'wp_ajax_es_dashboard_export_leads', array( $this, 'ajax_export_leads' ) );
        add_action( 'wp_ajax_es_dashboard_save_funnel', array( $this, 'ajax_save_funnel' ) );
        add_action( 'wp_ajax_es_dashboard_delete_funnel', array( $this, 'ajax_delete_funnel' ) );
    }

    /**
     * Rendert die Login-Seite
     */
    public function render_login() {
        // Schon eingeloggt?
        if ( $this->auth_handler->is_logged_in() ) {
            wp_redirect( home_url( '/elevate/dashboard' ) );
            exit;
        }

        $error = '';
        $success = '';

        // Login verarbeiten
        if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['es_login_nonce'] ) ) {
            if ( wp_verify_nonce( $_POST['es_login_nonce'], 'es_login' ) ) {
                $email = sanitize_email( $_POST['email'] ?? '' );
                $password = $_POST['password'] ?? '';
                $remember = isset( $_POST['remember'] );

                $result = $this->auth_handler->login( $email, $password, $remember );

                if ( is_wp_error( $result ) ) {
                    $error = $result->get_error_message();
                } else {
                    wp_redirect( home_url( '/elevate/dashboard' ) );
                    exit;
                }
            }
        }

        include ES_PLUGIN_DIR . 'dashboard/views/login.php';
    }

    /**
     * Logout
     */
    public function handle_logout() {
        $this->auth_handler->logout();
        wp_redirect( home_url( '/elevate/login?logged_out=1' ) );
        exit;
    }

    /**
     * Rendert das Dashboard
     */
    public function render_dashboard() {
        $client = $this->auth_handler->require_login();
        $stats = $this->client_service->get_stats( $client->id );
        $recent_leads = $this->lead_service->get_by_client( $client->id, array( 'limit' => 5 ) );
        $funnels = $this->funnel_service->get_by_client( $client->id );

        include ES_PLUGIN_DIR . 'dashboard/views/dashboard.php';
    }

    /**
     * Rendert die Lead-Liste
     */
    public function render_leads() {
        $client = $this->auth_handler->require_login();

        // Filter
        $args = array(
            'funnel_id'     => absint( $_GET['funnel'] ?? 0 ),
            'qualification' => sanitize_text_field( $_GET['qualification'] ?? '' ),
            'status'        => sanitize_text_field( $_GET['status'] ?? '' ),
            'search'        => sanitize_text_field( $_GET['search'] ?? '' ),
            'limit'         => 20,
            'offset'        => absint( $_GET['offset'] ?? 0 ),
        );

        $leads = $this->lead_service->get_by_client( $client->id, $args );
        $total_leads = $this->lead_service->count( array_merge( array( 'client_id' => $client->id ), $args ) );
        $funnels = $this->funnel_service->get_by_client( $client->id );

        include ES_PLUGIN_DIR . 'dashboard/views/leads-list.php';
    }

    /**
     * Rendert Lead-Details
     */
    public function render_lead_detail() {
        $client = $this->auth_handler->require_login();
        $lead_id = absint( get_query_var( 'es_lead_id' ) );

        $lead = $this->lead_service->get_with_funnel( $lead_id );

        // Zugriffsprüfung
        if ( ! $lead || $lead->client_id != $client->id ) {
            wp_redirect( home_url( '/elevate/leads' ) );
            exit;
        }

        // Fragen für Antwort-Anzeige
        $questions = $this->funnel_service->get_questions( $lead->funnel_id );

        include ES_PLUGIN_DIR . 'dashboard/views/lead-detail.php';
    }

    /**
     * Rendert die Funnel-Liste
     */
    public function render_funnels() {
        $client = $this->auth_handler->require_login();
        $funnels = $this->funnel_service->get_by_client( $client->id );

        // Stats für jeden Funnel
        foreach ( $funnels as &$funnel ) {
            $funnel->stats = $this->funnel_service->get_stats( $funnel->id );
        }

        include ES_PLUGIN_DIR . 'dashboard/views/funnels-list.php';
    }

    /**
     * Rendert Funnel-Erstellen
     */
    public function render_funnel_new() {
        $client = $this->auth_handler->require_login();
        $funnel = null;
        $questions = array();
        $is_new = true;

        include ES_PLUGIN_DIR . 'dashboard/views/funnel-edit.php';
    }

    /**
     * Rendert Funnel-Bearbeiten
     */
    public function render_funnel_edit() {
        $client = $this->auth_handler->require_login();
        $funnel_id = absint( get_query_var( 'es_funnel_id' ) );

        $funnel = $this->funnel_service->get( $funnel_id );

        // Zugriffsprüfung
        if ( ! $funnel || $funnel->client_id != $client->id ) {
            wp_redirect( home_url( '/elevate/funnels' ) );
            exit;
        }

        $questions = $this->funnel_service->get_questions_by_step( $funnel_id );
        $is_new = false;

        include ES_PLUGIN_DIR . 'dashboard/views/funnel-edit.php';
    }

    /**
     * Rendert Analytics
     */
    public function render_analytics() {
        $client = $this->auth_handler->require_login();

        $days = absint( $_GET['days'] ?? 30 );
        $funnel_id = absint( $_GET['funnel'] ?? 0 );

        $lead_stats = $this->lead_service->get_stats( $client->id, $days );
        $funnels = $this->funnel_service->get_by_client( $client->id );

        // Funnel-spezifische Analytics
        $funnel_analytics = null;
        if ( $funnel_id ) {
            $funnel = $this->funnel_service->get( $funnel_id );
            if ( $funnel && $funnel->client_id == $client->id ) {
                $funnel_analytics = elevate_scale()->tracking_service->get_funnel_analytics( $funnel_id, $days );
            }
        }

        include ES_PLUGIN_DIR . 'dashboard/views/analytics.php';
    }

    /**
     * Rendert Einstellungen
     */
    public function render_settings() {
        $client = $this->auth_handler->require_login();

        $success = '';
        $error = '';

        // Einstellungen speichern
        if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['es_settings_nonce'] ) ) {
            if ( wp_verify_nonce( $_POST['es_settings_nonce'], 'es_settings' ) ) {
                $action = sanitize_text_field( $_POST['action_type'] ?? '' );

                if ( $action === 'update_profile' ) {
                    $result = $this->client_service->update( $client->id, array(
                        'contact_name' => sanitize_text_field( $_POST['contact_name'] ?? '' ),
                        'company_name' => sanitize_text_field( $_POST['company_name'] ?? '' ),
                        'phone'        => sanitize_text_field( $_POST['phone'] ?? '' ),
                    ) );

                    if ( $result !== false ) {
                        $success = 'Profil erfolgreich aktualisiert.';
                        $client = $this->client_service->get( $client->id );
                    } else {
                        $error = 'Fehler beim Speichern.';
                    }
                }

                if ( $action === 'change_password' ) {
                    $current = $_POST['current_password'] ?? '';
                    $new = $_POST['new_password'] ?? '';
                    $confirm = $_POST['confirm_password'] ?? '';

                    if ( $new !== $confirm ) {
                        $error = 'Die neuen Passwörter stimmen nicht überein.';
                    } else {
                        $result = $this->client_service->change_password( $client->id, $current, $new );
                        if ( is_wp_error( $result ) ) {
                            $error = $result->get_error_message();
                        } else {
                            $success = 'Passwort erfolgreich geändert.';
                        }
                    }
                }
            }
        }

        include ES_PLUGIN_DIR . 'dashboard/views/settings.php';
    }

    /**
     * AJAX: Lead aktualisieren
     */
    public function ajax_update_lead() {
        check_ajax_referer( 'es_dashboard_nonce', 'nonce' );

        $client = $this->auth_handler->get_current_client();
        if ( ! $client ) {
            wp_send_json_error( array( 'message' => 'Nicht autorisiert.' ) );
        }

        $lead_id = absint( $_POST['lead_id'] ?? 0 );
        $lead = $this->lead_service->get( $lead_id );

        if ( ! $lead || $lead->client_id != $client->id ) {
            wp_send_json_error( array( 'message' => 'Lead nicht gefunden.' ) );
        }

        $field = sanitize_text_field( $_POST['field'] ?? '' );
        $value = sanitize_text_field( $_POST['value'] ?? '' );

        $allowed_fields = array( 'status', 'notes' );
        if ( ! in_array( $field, $allowed_fields, true ) ) {
            wp_send_json_error( array( 'message' => 'Ungültiges Feld.' ) );
        }

        if ( $field === 'status' ) {
            $result = $this->lead_service->change_status( $lead_id, $value );
        } else {
            $result = $this->lead_service->update( $lead_id, array( $field => $value ) );
        }

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => 'Gespeichert.' ) );
    }

    /**
     * AJAX: Leads exportieren
     */
    public function ajax_export_leads() {
        check_ajax_referer( 'es_dashboard_nonce', 'nonce' );

        $client = $this->auth_handler->get_current_client();
        if ( ! $client ) {
            wp_send_json_error( array( 'message' => 'Nicht autorisiert.' ) );
        }

        $args = array(
            'funnel_id'     => absint( $_POST['funnel_id'] ?? 0 ),
            'qualification' => sanitize_text_field( $_POST['qualification'] ?? '' ),
            'date_from'     => sanitize_text_field( $_POST['date_from'] ?? '' ),
            'date_to'       => sanitize_text_field( $_POST['date_to'] ?? '' ),
        );

        $csv = $this->lead_service->export_csv( $client->id, $args );

        wp_send_json_success( array(
            'csv'      => $csv,
            'filename' => 'leads-export-' . gmdate( 'Y-m-d' ) . '.csv',
        ) );
    }

    /**
     * AJAX: Funnel speichern
     */
    public function ajax_save_funnel() {
        check_ajax_referer( 'es_dashboard_nonce', 'nonce' );

        $client = $this->auth_handler->get_current_client();
        if ( ! $client ) {
            wp_send_json_error( array( 'message' => 'Nicht autorisiert.' ) );
        }

        $funnel_id = absint( $_POST['funnel_id'] ?? 0 );
        $is_new = $funnel_id === 0;

        $data = array(
            'name'          => sanitize_text_field( $_POST['name'] ?? '' ),
            'position'      => sanitize_text_field( $_POST['position'] ?? '' ),
            'location'      => sanitize_text_field( $_POST['location'] ?? '' ),
            'description'   => wp_kses_post( $_POST['description'] ?? '' ),
            'status'        => sanitize_text_field( $_POST['status'] ?? 'active' ),
            'thank_you_url' => esc_url_raw( $_POST['thank_you_url'] ?? '' ),
        );

        // Design
        if ( isset( $_POST['design'] ) && is_array( $_POST['design'] ) ) {
            $data['design'] = array_map( 'sanitize_text_field', $_POST['design'] );
        }

        // Tracking
        if ( isset( $_POST['tracking'] ) && is_array( $_POST['tracking'] ) ) {
            $data['tracking'] = array_map( 'sanitize_text_field', $_POST['tracking'] );
        }

        // Scoring Rules
        if ( isset( $_POST['scoring_rules'] ) ) {
            $data['scoring_rules'] = json_decode( stripslashes( $_POST['scoring_rules'] ), true );
        }

        if ( $is_new ) {
            $data['client_id'] = $client->id;
            $result = $this->funnel_service->create( $data );
        } else {
            // Zugriffsprüfung
            $funnel = $this->funnel_service->get( $funnel_id );
            if ( ! $funnel || $funnel->client_id != $client->id ) {
                wp_send_json_error( array( 'message' => 'Nicht autorisiert.' ) );
            }
            $result = $this->funnel_service->update( $funnel_id, $data );
        }

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $new_funnel_id = $is_new ? $result : $funnel_id;

        // Fragen speichern
        if ( isset( $_POST['questions'] ) ) {
            $questions = json_decode( stripslashes( $_POST['questions'] ), true );
            if ( is_array( $questions ) ) {
                $this->funnel_service->save_questions( $new_funnel_id, $questions );
            }
        }

        wp_send_json_success( array(
            'message'   => $is_new ? 'Funnel erstellt.' : 'Funnel gespeichert.',
            'funnel_id' => $new_funnel_id,
        ) );
    }

    /**
     * AJAX: Funnel löschen
     */
    public function ajax_delete_funnel() {
        check_ajax_referer( 'es_dashboard_nonce', 'nonce' );

        $client = $this->auth_handler->get_current_client();
        if ( ! $client ) {
            wp_send_json_error( array( 'message' => 'Nicht autorisiert.' ) );
        }

        $funnel_id = absint( $_POST['funnel_id'] ?? 0 );
        $funnel = $this->funnel_service->get( $funnel_id );

        if ( ! $funnel || $funnel->client_id != $client->id ) {
            wp_send_json_error( array( 'message' => 'Nicht autorisiert.' ) );
        }

        $this->funnel_service->delete( $funnel_id );

        wp_send_json_success( array( 'message' => 'Funnel gelöscht.' ) );
    }
}
