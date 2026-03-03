<?php
/**
 * Datenbank-Klasse für Elevate Scale
 *
 * Erstellt und verwaltet alle Datenbanktabellen
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Database {

    const DB_VERSION = '1.0.0';
    const DB_VERSION_OPTION = 'es_db_version';

    /**
     * Tabellennamen
     */
    public static function get_table_name( $table ) {
        global $wpdb;
        return $wpdb->prefix . 'es_' . $table;
    }

    /**
     * Erstellt alle Tabellen
     */
    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Clients (Mandanten)
        $table_clients = self::get_table_name( 'clients' );
        $sql_clients = "CREATE TABLE $table_clients (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            company_name VARCHAR(255) NOT NULL,
            contact_name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(50) DEFAULT '',
            password_hash VARCHAR(255) NOT NULL,
            login_token VARCHAR(64) DEFAULT NULL,
            logo_url VARCHAR(500) DEFAULT '',
            settings LONGTEXT DEFAULT NULL,
            status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY email (email),
            KEY status (status)
        ) $charset_collate;";
        dbDelta( $sql_clients );

        // Funnels
        $table_funnels = self::get_table_name( 'funnels' );
        $sql_funnels = "CREATE TABLE $table_funnels (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            slug VARCHAR(100) NOT NULL,
            name VARCHAR(255) NOT NULL,
            position VARCHAR(255) DEFAULT '',
            location VARCHAR(255) DEFAULT '',
            description LONGTEXT DEFAULT NULL,
            steps LONGTEXT DEFAULT NULL,
            scoring_rules LONGTEXT DEFAULT NULL,
            design LONGTEXT DEFAULT NULL,
            tracking LONGTEXT DEFAULT NULL,
            thank_you_url VARCHAR(500) DEFAULT '',
            status ENUM('active', 'paused', 'archived') DEFAULT 'active',
            view_count BIGINT(20) UNSIGNED DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug),
            KEY client_id (client_id),
            KEY status (status)
        ) $charset_collate;";
        dbDelta( $sql_funnels );

        // Funnel Questions
        $table_questions = self::get_table_name( 'funnel_questions' );
        $sql_questions = "CREATE TABLE $table_questions (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            funnel_id BIGINT(20) UNSIGNED NOT NULL,
            step INT(11) DEFAULT 1,
            question_type ENUM('single_choice', 'multiple_choice', 'text', 'number', 'date', 'file', 'email', 'phone') DEFAULT 'single_choice',
            question_text VARCHAR(500) NOT NULL,
            options LONGTEXT DEFAULT NULL,
            scoring LONGTEXT DEFAULT NULL,
            is_required TINYINT(1) DEFAULT 1,
            is_disqualifier TINYINT(1) DEFAULT 0,
            sort_order INT(11) DEFAULT 0,
            PRIMARY KEY (id),
            KEY funnel_id (funnel_id),
            KEY step (step)
        ) $charset_collate;";
        dbDelta( $sql_questions );

        // Leads
        $table_leads = self::get_table_name( 'leads' );
        $sql_leads = "CREATE TABLE $table_leads (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            funnel_id BIGINT(20) UNSIGNED NOT NULL,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            lead_number VARCHAR(20) NOT NULL,
            first_name VARCHAR(100) DEFAULT '',
            last_name VARCHAR(100) DEFAULT '',
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(50) DEFAULT '',
            answers LONGTEXT DEFAULT NULL,
            score INT(11) DEFAULT 0,
            score_breakdown LONGTEXT DEFAULT NULL,
            qualification ENUM('hot', 'warm', 'cold', 'disqualified') DEFAULT 'cold',
            status ENUM('new', 'contacted', 'interview', 'hired', 'rejected') DEFAULT 'new',
            source VARCHAR(100) DEFAULT '',
            utm_source VARCHAR(100) DEFAULT '',
            utm_medium VARCHAR(100) DEFAULT '',
            utm_campaign VARCHAR(100) DEFAULT '',
            utm_content VARCHAR(100) DEFAULT '',
            utm_term VARCHAR(100) DEFAULT '',
            gclid VARCHAR(255) DEFAULT '',
            fbclid VARCHAR(255) DEFAULT '',
            ip_hash VARCHAR(64) DEFAULT '',
            user_agent VARCHAR(500) DEFAULT '',
            notes LONGTEXT DEFAULT NULL,
            contacted_at DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY lead_number (lead_number),
            KEY funnel_id (funnel_id),
            KEY client_id (client_id),
            KEY email (email),
            KEY qualification (qualification),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";
        dbDelta( $sql_leads );

        // Tracking Events
        $table_events = self::get_table_name( 'tracking_events' );
        $sql_events = "CREATE TABLE $table_events (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            funnel_id BIGINT(20) UNSIGNED NOT NULL,
            lead_id BIGINT(20) UNSIGNED DEFAULT NULL,
            event_type ENUM('page_view', 'step_start', 'step_complete', 'form_submit', 'conversion', 'drop_off') DEFAULT 'page_view',
            step INT(11) DEFAULT 0,
            source VARCHAR(100) DEFAULT '',
            utm_params LONGTEXT DEFAULT NULL,
            ip_hash VARCHAR(64) DEFAULT '',
            user_agent VARCHAR(500) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY funnel_id (funnel_id),
            KEY lead_id (lead_id),
            KEY event_type (event_type),
            KEY created_at (created_at)
        ) $charset_collate;";
        dbDelta( $sql_events );

        // Client Sessions
        $table_sessions = self::get_table_name( 'client_sessions' );
        $sql_sessions = "CREATE TABLE $table_sessions (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            session_token VARCHAR(64) NOT NULL,
            ip_address VARCHAR(45) DEFAULT '',
            user_agent VARCHAR(500) DEFAULT '',
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY session_token (session_token),
            KEY client_id (client_id),
            KEY expires_at (expires_at)
        ) $charset_collate;";
        dbDelta( $sql_sessions );

        // DB-Version speichern
        update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
    }

    /**
     * Prüft und führt Migrations aus
     */
    public function maybe_upgrade() {
        $current_version = get_option( self::DB_VERSION_OPTION, '0' );

        if ( version_compare( $current_version, self::DB_VERSION, '<' ) ) {
            $this->create_tables();
        }
    }

    /**
     * Löscht alle Tabellen (für Deinstallation)
     */
    public static function drop_tables() {
        global $wpdb;

        $tables = array(
            'client_sessions',
            'tracking_events',
            'leads',
            'funnel_questions',
            'funnels',
            'clients',
        );

        foreach ( $tables as $table ) {
            $table_name = self::get_table_name( $table );
            $wpdb->query( "DROP TABLE IF EXISTS $table_name" );
        }

        delete_option( self::DB_VERSION_OPTION );
    }
}
