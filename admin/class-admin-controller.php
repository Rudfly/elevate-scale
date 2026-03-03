<?php
/**
 * Admin Controller für Elevate Scale
 *
 * WordPress Admin Interface für Mandanten- und Lead-Verwaltung
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Admin_Controller {

    private $client_service;
    private $funnel_service;
    private $lead_service;

    public function __construct(
        ES_Client_Service $client_service,
        ES_Funnel_Service $funnel_service,
        ES_Lead_Service $lead_service
    ) {
        $this->client_service = $client_service;
        $this->funnel_service = $funnel_service;
        $this->lead_service = $lead_service;

        add_action( 'admin_menu', array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // AJAX Handler
        add_action( 'wp_ajax_es_admin_create_client', array( $this, 'ajax_create_client' ) );
        add_action( 'wp_ajax_es_admin_update_client', array( $this, 'ajax_update_client' ) );
        add_action( 'wp_ajax_es_admin_delete_client', array( $this, 'ajax_delete_client' ) );
        add_action( 'wp_ajax_es_admin_setup', array( $this, 'ajax_setup' ) );
    }

    /**
     * AJAX: Setup ausführen (Tabellen erstellen, Demo-Daten, Permalinks flushen)
     */
    public function ajax_setup() {
        check_ajax_referer( 'es_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Keine Berechtigung.' ) );
        }

        global $wpdb;

        // Tabellen erstellen
        $database = new ES_Database();
        $database->create_tables();

        // Demo-Daten erstellen wenn keine vorhanden
        $clients_table = ES_Database::get_table_name( 'clients' );
        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $clients_table" );

        $demo_created = false;
        if ( $count == 0 ) {
            // Demo-Client erstellen
            $wpdb->insert(
                $clients_table,
                array(
                    'company_name'  => 'Demo Firma GmbH',
                    'contact_name'  => 'Max Mustermann',
                    'email'         => 'demo@example.com',
                    'phone'         => '+49 123 456789',
                    'password_hash' => password_hash( 'demo123', PASSWORD_DEFAULT ),
                    'status'        => 'active',
                    'settings'      => '{}',
                ),
                array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
            );

            $client_id = $wpdb->insert_id;

            if ( $client_id ) {
                // Demo-Funnel erstellen
                $funnels_table = ES_Database::get_table_name( 'funnels' );
                $wpdb->insert(
                    $funnels_table,
                    array(
                        'client_id'     => $client_id,
                        'slug'          => 'test',
                        'name'          => 'Test Recruiting Funnel',
                        'position'      => 'Vertriebsmitarbeiter (m/w/d)',
                        'location'      => 'Berlin',
                        'description'   => 'Werde Teil unseres Teams! Wir suchen motivierte Mitarbeiter.',
                        'steps'         => '["Qualifikation", "Erfahrung", "Kontakt"]',
                        'scoring_rules' => wp_json_encode( array( 'hot_threshold' => 80, 'warm_threshold' => 50 ) ),
                        'design'        => wp_json_encode( array(
                            'primary_color'    => '#3b82f6',
                            'secondary_color'  => '#1e40af',
                            'background_color' => '#f8fafc',
                            'text_color'       => '#1e293b',
                        ) ),
                        'tracking'      => '{}',
                        'thank_you_url' => '',
                        'status'        => 'active',
                    ),
                    array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
                );

                $funnel_id = $wpdb->insert_id;

                if ( $funnel_id ) {
                    // Demo-Fragen
                    $questions_table = ES_Database::get_table_name( 'funnel_questions' );
                    $wpdb->insert( $questions_table, array(
                        'funnel_id'     => $funnel_id,
                        'step'          => 1,
                        'question_type' => 'single_choice',
                        'question_text' => 'Wie viel Erfahrung haben Sie?',
                        'options'       => wp_json_encode( array(
                            array( 'label' => 'Keine', 'value' => 'none', 'score' => 0 ),
                            array( 'label' => '1-2 Jahre', 'value' => '1-2', 'score' => 30 ),
                            array( 'label' => '3+ Jahre', 'value' => '3+', 'score' => 100 ),
                        ) ),
                        'scoring'       => '{}',
                        'is_required'   => 1,
                        'sort_order'    => 0,
                    ), array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d' ) );

                    $demo_created = true;
                }
            }
        }

        // Permalinks flushen
        flush_rewrite_rules();
        delete_option( 'es_needs_permalink_flush' );
        delete_option( 'es_flush_rewrite_rules' );

        $message = 'Setup abgeschlossen. Permalinks wurden aktualisiert.';
        if ( $demo_created ) {
            $message .= ' Demo-Funnel erstellt: /jobs/test/';
        }

        wp_send_json_success( array(
            'message'      => $message,
            'demo_created' => $demo_created,
            'funnel_url'   => home_url( '/jobs/test/' ),
        ) );
    }

    /**
     * Registriert das Admin-Menü
     */
    public function register_menu() {
        add_menu_page(
            'Elevate Scale',
            'Elevate Scale',
            'manage_options',
            'elevate-scale',
            array( $this, 'render_dashboard' ),
            'dashicons-chart-area',
            30
        );

        add_submenu_page(
            'elevate-scale',
            'Dashboard',
            'Dashboard',
            'manage_options',
            'elevate-scale',
            array( $this, 'render_dashboard' )
        );

        add_submenu_page(
            'elevate-scale',
            'Mandanten',
            'Mandanten',
            'manage_options',
            'elevate-scale-clients',
            array( $this, 'render_clients' )
        );

        add_submenu_page(
            'elevate-scale',
            'Alle Leads',
            'Alle Leads',
            'manage_options',
            'elevate-scale-leads',
            array( $this, 'render_leads' )
        );

        add_submenu_page(
            'elevate-scale',
            'Alle Funnels',
            'Alle Funnels',
            'manage_options',
            'elevate-scale-funnels',
            array( $this, 'render_funnels' )
        );

        add_submenu_page(
            'elevate-scale',
            'Einstellungen',
            'Einstellungen',
            'manage_options',
            'elevate-scale-settings',
            array( $this, 'render_settings' )
        );
    }

    /**
     * Lädt Admin-Assets
     */
    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'elevate-scale' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'es-admin',
            ES_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            ES_VERSION
        );

        wp_enqueue_script(
            'es-admin',
            ES_PLUGIN_URL . 'admin/js/admin.js',
            array( 'jquery' ),
            ES_VERSION,
            true
        );

        wp_localize_script( 'es-admin', 'ES_ADMIN', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'es_admin_nonce' ),
        ) );
    }

    /**
     * Rendert das Admin-Dashboard
     */
    public function render_dashboard() {
        $total_clients = $this->client_service->count();
        $total_funnels = $this->funnel_service->count();
        $total_leads = $this->lead_service->count();

        // Leads heute
        global $wpdb;
        $leads_table = ES_Database::get_table_name( 'leads' );
        $leads_today = $wpdb->get_var(
            "SELECT COUNT(*) FROM $leads_table WHERE DATE(created_at) = CURDATE()"
        );

        // Neueste Leads
        $recent_leads = $this->lead_service->get_all( array( 'limit' => 10 ) );

        include ES_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    /**
     * Rendert die Mandanten-Liste
     */
    public function render_clients() {
        $action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : 'list';

        if ( $action === 'edit' && isset( $_GET['id'] ) ) {
            $client = $this->client_service->get( absint( $_GET['id'] ) );
            include ES_PLUGIN_DIR . 'admin/views/client-edit.php';
        } else {
            $clients = $this->client_service->get_all();
            include ES_PLUGIN_DIR . 'admin/views/clients-list.php';
        }
    }

    /**
     * Rendert die Lead-Liste
     */
    public function render_leads() {
        $args = array(
            'search'   => sanitize_text_field( $_GET['search'] ?? '' ),
            'client_id' => absint( $_GET['client'] ?? 0 ),
            'limit'    => 50,
        );

        $leads = $this->lead_service->get_all( $args );
        $clients = $this->client_service->get_all();

        include ES_PLUGIN_DIR . 'admin/views/all-leads.php';
    }

    /**
     * Rendert die Funnel-Liste
     */
    public function render_funnels() {
        $args = array(
            'client_id' => absint( $_GET['client'] ?? 0 ),
            'limit'     => 50,
        );

        $funnels = $this->funnel_service->get_all( $args );
        $clients = $this->client_service->get_all();

        include ES_PLUGIN_DIR . 'admin/views/all-funnels.php';
    }

    /**
     * Rendert die Einstellungen
     */
    public function render_settings() {
        $saved = false;

        if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['es_settings_nonce'] ) ) {
            if ( wp_verify_nonce( $_POST['es_settings_nonce'], 'es_admin_settings' ) ) {
                // Einstellungen speichern
                update_option( 'es_default_email_from', sanitize_email( $_POST['email_from'] ?? '' ) );
                update_option( 'es_notification_email', sanitize_email( $_POST['notification_email'] ?? '' ) );
                $saved = true;
            }
        }

        $email_from = get_option( 'es_default_email_from', '' );
        $notification_email = get_option( 'es_notification_email', '' );

        include ES_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /**
     * AJAX: Mandant erstellen
     */
    public function ajax_create_client() {
        check_ajax_referer( 'es_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Keine Berechtigung.' ) );
        }

        $data = array(
            'company_name' => sanitize_text_field( $_POST['company_name'] ?? '' ),
            'contact_name' => sanitize_text_field( $_POST['contact_name'] ?? '' ),
            'email'        => sanitize_email( $_POST['email'] ?? '' ),
            'phone'        => sanitize_text_field( $_POST['phone'] ?? '' ),
            'password'     => $_POST['password'] ?? '',
        );

        $result = $this->client_service->create( $data );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        // Willkommens-E-Mail senden
        $client = $this->client_service->get( $result );
        elevate_scale()->email_service->send_welcome_email( $client, $data['password'] );

        wp_send_json_success( array(
            'message'   => 'Mandant erfolgreich erstellt.',
            'client_id' => $result,
        ) );
    }

    /**
     * AJAX: Mandant aktualisieren
     */
    public function ajax_update_client() {
        check_ajax_referer( 'es_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Keine Berechtigung.' ) );
        }

        $client_id = absint( $_POST['client_id'] ?? 0 );

        $data = array(
            'company_name' => sanitize_text_field( $_POST['company_name'] ?? '' ),
            'contact_name' => sanitize_text_field( $_POST['contact_name'] ?? '' ),
            'phone'        => sanitize_text_field( $_POST['phone'] ?? '' ),
            'status'       => sanitize_text_field( $_POST['status'] ?? 'active' ),
        );

        // Passwort nur wenn angegeben
        if ( ! empty( $_POST['password'] ) ) {
            $data['password'] = $_POST['password'];
        }

        $result = $this->client_service->update( $client_id, $data );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => 'Mandant aktualisiert.' ) );
    }

    /**
     * AJAX: Mandant löschen
     */
    public function ajax_delete_client() {
        check_ajax_referer( 'es_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Keine Berechtigung.' ) );
        }

        $client_id = absint( $_POST['client_id'] ?? 0 );

        $this->client_service->delete( $client_id );

        wp_send_json_success( array( 'message' => 'Mandant gelöscht.' ) );
    }
}
