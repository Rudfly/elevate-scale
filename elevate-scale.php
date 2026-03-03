<?php
/**
 * Plugin Name: Elevate Scale
 * Plugin URI: https://qr-sicherheit.de
 * Description: Multi-Client Recruiting Funnel System mit Scoring, Lead-Management und Kunden-Dashboards
 * Version: 1.0.0
 * Author: QR-Sicherheit
 * Text Domain: elevate-scale
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin-Konstanten
define( 'ES_VERSION', '1.0.2' );
define( 'ES_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ES_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ES_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Hauptklasse für Elevate Scale
 */
final class Elevate_Scale {

    /**
     * Singleton-Instanz
     */
    private static $instance = null;

    /**
     * Plugin-Komponenten
     */
    public $database;
    public $client_service;
    public $funnel_service;
    public $lead_service;
    public $scoring_engine;
    public $tracking_service;
    public $email_service;
    public $public_controller;
    public $dashboard_controller;
    public $admin_controller;

    /**
     * Gibt die Singleton-Instanz zurück
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Konstruktor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Lädt alle erforderlichen Dateien
     */
    private function load_dependencies() {
        // Includes
        require_once ES_PLUGIN_DIR . 'includes/class-database.php';
        require_once ES_PLUGIN_DIR . 'includes/class-client-repository.php';
        require_once ES_PLUGIN_DIR . 'includes/class-client-service.php';
        require_once ES_PLUGIN_DIR . 'includes/class-funnel-repository.php';
        require_once ES_PLUGIN_DIR . 'includes/class-funnel-service.php';
        require_once ES_PLUGIN_DIR . 'includes/class-lead-repository.php';
        require_once ES_PLUGIN_DIR . 'includes/class-lead-service.php';
        require_once ES_PLUGIN_DIR . 'includes/class-scoring-engine.php';
        require_once ES_PLUGIN_DIR . 'includes/class-tracking-service.php';
        require_once ES_PLUGIN_DIR . 'includes/class-email-service.php';

        // Public
        require_once ES_PLUGIN_DIR . 'public/class-public-controller.php';

        // Dashboard
        require_once ES_PLUGIN_DIR . 'dashboard/class-auth-handler.php';
        require_once ES_PLUGIN_DIR . 'dashboard/class-dashboard-controller.php';

        // Admin
        require_once ES_PLUGIN_DIR . 'admin/class-admin-controller.php';
    }

    /**
     * Initialisiert WordPress Hooks
     */
    private function init_hooks() {
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        add_action( 'init', array( $this, 'init' ), 0 );
        add_action( 'init', array( $this, 'register_rewrite_rules' ) );
        add_action( 'init', array( $this, 'maybe_create_demo_data' ), 20 );
        add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'handle_routes' ) );

        // Admin-Hinweis für Permalink-Flush
        add_action( 'admin_notices', array( $this, 'admin_permalink_notice' ) );
        add_action( 'admin_init', array( $this, 'handle_permalink_flush' ) );
    }

    /**
     * Admin-Hinweis wenn Permalinks geflusht werden müssen
     */
    public function admin_permalink_notice() {
        if ( ! get_option( 'es_needs_permalink_flush' ) ) {
            return;
        }

        $flush_url = wp_nonce_url(
            admin_url( 'admin.php?es_flush_permalinks=1' ),
            'es_flush_permalinks'
        );
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong>Elevate Scale:</strong>
                Die Rewrite Rules müssen aktualisiert werden.
                <a href="<?php echo esc_url( $flush_url ); ?>">Jetzt aktualisieren</a>
                oder speichern Sie die <a href="<?php echo admin_url( 'options-permalink.php' ); ?>">Permalinks</a> neu.
            </p>
        </div>
        <?php
    }

    /**
     * Handhabt das manuelle Flushen der Permalinks
     */
    public function handle_permalink_flush() {
        if ( ! isset( $_GET['es_flush_permalinks'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'es_flush_permalinks' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        flush_rewrite_rules();
        delete_option( 'es_needs_permalink_flush' );
        delete_option( 'es_flush_rewrite_rules' );

        wp_redirect( admin_url( 'admin.php?page=elevate-scale&flushed=1' ) );
        exit;
    }

    /**
     * Erstellt Demo-Daten wenn keine vorhanden sind
     */
    public function maybe_create_demo_data() {
        // Nur im Admin und nur einmal
        if ( ! is_admin() || get_transient( 'es_demo_check' ) ) {
            return;
        }

        set_transient( 'es_demo_check', true, HOUR_IN_SECONDS );

        global $wpdb;
        $funnels_table = ES_Database::get_table_name( 'funnels' );

        // Prüfen ob Tabelle existiert und leer ist
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$funnels_table'" );
        if ( ! $table_exists ) {
            // Tabellen erstellen
            $this->database->create_tables();
        }

        $count = $wpdb->get_var( "SELECT COUNT(*) FROM $funnels_table" );

        if ( $count == 0 ) {
            $this->create_demo_data();
            update_option( 'es_needs_permalink_flush', true );
        }
    }

    /**
     * Plugin-Aktivierung
     */
    public function activate() {
        require_once ES_PLUGIN_DIR . 'includes/class-database.php';
        $this->database = new ES_Database();
        $this->database->create_tables();

        // Demo-Daten erstellen
        $this->create_demo_data();

        // Rewrite Rules flushen
        $this->register_rewrite_rules();
        flush_rewrite_rules();

        // Flag setzen dass Permalinks neu gespeichert werden müssen
        update_option( 'es_flush_rewrite_rules', true );
    }

    /**
     * Erstellt Demo-Daten für Testing
     */
    private function create_demo_data() {
        global $wpdb;

        // Prüfen ob bereits Daten existieren
        $clients_table = ES_Database::get_table_name( 'clients' );

        // Prüfen ob Tabelle existiert
        $table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$clients_table'" );
        if ( ! $table_exists ) {
            return;
        }

        $existing = $wpdb->get_var( "SELECT COUNT(*) FROM $clients_table" );

        if ( $existing > 0 ) {
            return;
        }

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

        if ( ! $client_id ) {
            return;
        }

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
                'description'   => 'Werde Teil unseres Teams! Wir suchen motivierte Mitarbeiter für unseren Vertrieb.',
                'steps'         => '["Qualifikation", "Erfahrung", "Kontakt"]',
                'scoring_rules' => wp_json_encode( array(
                    'hot_threshold'  => 80,
                    'warm_threshold' => 50,
                ) ),
                'design'        => wp_json_encode( array(
                    'primary_color'    => '#3b82f6',
                    'secondary_color'  => '#1e40af',
                    'background_color' => '#f8fafc',
                    'text_color'       => '#1e293b',
                    'font_family'      => 'Inter, system-ui, sans-serif',
                    'button_style'     => 'rounded',
                    'progress_bar'     => true,
                ) ),
                'tracking'      => '{}',
                'thank_you_url' => '',
                'status'        => 'active',
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        $funnel_id = $wpdb->insert_id;

        if ( ! $funnel_id ) {
            return;
        }

        // Demo-Fragen erstellen
        $questions_table = ES_Database::get_table_name( 'funnel_questions' );

        // Step 1: Qualifikation
        $wpdb->insert(
            $questions_table,
            array(
                'funnel_id'       => $funnel_id,
                'step'            => 1,
                'question_type'   => 'single_choice',
                'question_text'   => 'Wie viel Erfahrung haben Sie im Vertrieb?',
                'options'         => wp_json_encode( array(
                    array( 'label' => 'Keine Erfahrung', 'value' => 'none', 'score' => 0 ),
                    array( 'label' => '1-2 Jahre', 'value' => '1-2', 'score' => 30 ),
                    array( 'label' => '3-5 Jahre', 'value' => '3-5', 'score' => 60 ),
                    array( 'label' => 'Mehr als 5 Jahre', 'value' => '5+', 'score' => 100 ),
                ) ),
                'scoring'         => '{}',
                'is_required'     => 1,
                'is_disqualifier' => 0,
                'sort_order'      => 0,
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d' )
        );

        $wpdb->insert(
            $questions_table,
            array(
                'funnel_id'       => $funnel_id,
                'step'            => 1,
                'question_type'   => 'single_choice',
                'question_text'   => 'Haben Sie einen Führerschein?',
                'options'         => wp_json_encode( array(
                    array( 'label' => 'Ja', 'value' => 'yes', 'score' => 50 ),
                    array( 'label' => 'Nein', 'value' => 'no', 'score' => 0 ),
                ) ),
                'scoring'         => '{}',
                'is_required'     => 1,
                'is_disqualifier' => 0,
                'sort_order'      => 1,
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d' )
        );

        // Step 2: Verfügbarkeit
        $wpdb->insert(
            $questions_table,
            array(
                'funnel_id'       => $funnel_id,
                'step'            => 2,
                'question_type'   => 'single_choice',
                'question_text'   => 'Ab wann können Sie starten?',
                'options'         => wp_json_encode( array(
                    array( 'label' => 'Sofort', 'value' => 'immediately', 'score' => 100 ),
                    array( 'label' => 'In 2-4 Wochen', 'value' => '2-4weeks', 'score' => 70 ),
                    array( 'label' => 'In 1-3 Monaten', 'value' => '1-3months', 'score' => 40 ),
                    array( 'label' => 'Später', 'value' => 'later', 'score' => 10 ),
                ) ),
                'scoring'         => '{}',
                'is_required'     => 1,
                'is_disqualifier' => 0,
                'sort_order'      => 0,
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d' )
        );

        $wpdb->insert(
            $questions_table,
            array(
                'funnel_id'       => $funnel_id,
                'step'            => 2,
                'question_type'   => 'single_choice',
                'question_text'   => 'Welche Arbeitszeit bevorzugen Sie?',
                'options'         => wp_json_encode( array(
                    array( 'label' => 'Vollzeit', 'value' => 'fulltime', 'score' => 100 ),
                    array( 'label' => 'Teilzeit', 'value' => 'parttime', 'score' => 50 ),
                    array( 'label' => 'Flexibel', 'value' => 'flexible', 'score' => 75 ),
                ) ),
                'scoring'         => '{}',
                'is_required'     => 1,
                'is_disqualifier' => 0,
                'sort_order'      => 1,
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d' )
        );
    }

    /**
     * Plugin-Deaktivierung
     */
    public function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Initialisiert Komponenten
     */
    public function init() {
        // Rewrite Rules flushen wenn nötig
        if ( get_option( 'es_flush_rewrite_rules' ) ) {
            flush_rewrite_rules();
            delete_option( 'es_flush_rewrite_rules' );
        }
        // Datenbank
        $this->database = new ES_Database();

        // Repositories & Services
        $client_repo = new ES_Client_Repository();
        $funnel_repo = new ES_Funnel_Repository();
        $lead_repo = new ES_Lead_Repository();

        $this->scoring_engine = new ES_Scoring_Engine();
        $this->tracking_service = new ES_Tracking_Service();
        $this->email_service = new ES_Email_Service();

        $this->client_service = new ES_Client_Service( $client_repo );
        $this->funnel_service = new ES_Funnel_Service( $funnel_repo );
        $this->lead_service = new ES_Lead_Service( $lead_repo, $this->scoring_engine );

        // Controllers
        $this->public_controller = new ES_Public_Controller(
            $this->funnel_service,
            $this->lead_service,
            $this->tracking_service
        );

        $auth_handler = new ES_Auth_Handler( $this->client_service );
        $this->dashboard_controller = new ES_Dashboard_Controller(
            $auth_handler,
            $this->client_service,
            $this->funnel_service,
            $this->lead_service
        );

        if ( is_admin() ) {
            $this->admin_controller = new ES_Admin_Controller(
                $this->client_service,
                $this->funnel_service,
                $this->lead_service
            );
        }
    }

    /**
     * Registriert Rewrite Rules
     */
    public function register_rewrite_rules() {
        // Public Funnels
        add_rewrite_rule(
            '^jobs/([^/]+)/?$',
            'index.php?es_route=funnel&es_funnel_slug=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^jobs/([^/]+)/step/([0-9]+)/?$',
            'index.php?es_route=funnel_step&es_funnel_slug=$matches[1]&es_step=$matches[2]',
            'top'
        );
        add_rewrite_rule(
            '^jobs/([^/]+)/danke/?$',
            'index.php?es_route=funnel_thankyou&es_funnel_slug=$matches[1]',
            'top'
        );

        // Client Dashboard
        add_rewrite_rule(
            '^elevate/login/?$',
            'index.php?es_route=dashboard_login',
            'top'
        );
        add_rewrite_rule(
            '^elevate/logout/?$',
            'index.php?es_route=dashboard_logout',
            'top'
        );
        add_rewrite_rule(
            '^elevate/dashboard/?$',
            'index.php?es_route=dashboard',
            'top'
        );
        add_rewrite_rule(
            '^elevate/leads/?$',
            'index.php?es_route=dashboard_leads',
            'top'
        );
        add_rewrite_rule(
            '^elevate/leads/([0-9]+)/?$',
            'index.php?es_route=dashboard_lead_detail&es_lead_id=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^elevate/funnels/?$',
            'index.php?es_route=dashboard_funnels',
            'top'
        );
        add_rewrite_rule(
            '^elevate/funnels/new/?$',
            'index.php?es_route=dashboard_funnel_new',
            'top'
        );
        add_rewrite_rule(
            '^elevate/funnels/([0-9]+)/?$',
            'index.php?es_route=dashboard_funnel_edit&es_funnel_id=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^elevate/analytics/?$',
            'index.php?es_route=dashboard_analytics',
            'top'
        );
        add_rewrite_rule(
            '^elevate/settings/?$',
            'index.php?es_route=dashboard_settings',
            'top'
        );
    }

    /**
     * Registriert Query-Variablen
     */
    public function register_query_vars( $vars ) {
        $vars[] = 'es_route';
        $vars[] = 'es_funnel_slug';
        $vars[] = 'es_step';
        $vars[] = 'es_lead_id';
        $vars[] = 'es_funnel_id';
        return $vars;
    }

    /**
     * Handhabt die Routen
     */
    public function handle_routes() {
        $route = get_query_var( 'es_route' );

        if ( empty( $route ) ) {
            return;
        }

        // Public Routes
        switch ( $route ) {
            case 'funnel':
                $this->public_controller->render_funnel_landing();
                exit;

            case 'funnel_step':
                $this->public_controller->render_funnel_step();
                exit;

            case 'funnel_thankyou':
                $this->public_controller->render_funnel_thankyou();
                exit;

            // Dashboard Routes
            case 'dashboard_login':
                $this->dashboard_controller->render_login();
                exit;

            case 'dashboard_logout':
                $this->dashboard_controller->handle_logout();
                exit;

            case 'dashboard':
                $this->dashboard_controller->render_dashboard();
                exit;

            case 'dashboard_leads':
                $this->dashboard_controller->render_leads();
                exit;

            case 'dashboard_lead_detail':
                $this->dashboard_controller->render_lead_detail();
                exit;

            case 'dashboard_funnels':
                $this->dashboard_controller->render_funnels();
                exit;

            case 'dashboard_funnel_new':
                $this->dashboard_controller->render_funnel_new();
                exit;

            case 'dashboard_funnel_edit':
                $this->dashboard_controller->render_funnel_edit();
                exit;

            case 'dashboard_analytics':
                $this->dashboard_controller->render_analytics();
                exit;

            case 'dashboard_settings':
                $this->dashboard_controller->render_settings();
                exit;
        }
    }
}

/**
 * Gibt die Plugin-Instanz zurück
 */
function elevate_scale() {
    return Elevate_Scale::instance();
}

// Plugin initialisieren
elevate_scale();
