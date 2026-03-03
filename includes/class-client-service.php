<?php
/**
 * Client Service für Elevate Scale
 *
 * Geschäftslogik für Mandanten
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Client_Service {

    /**
     * Repository-Instanz
     */
    private $repository;

    /**
     * Konstruktor
     */
    public function __construct( ES_Client_Repository $repository ) {
        $this->repository = $repository;
    }

    /**
     * Erstellt einen neuen Mandanten
     */
    public function create( $data ) {
        // Validierung
        if ( empty( $data['company_name'] ) ) {
            return new WP_Error( 'missing_company', __( 'Firmenname ist erforderlich.', 'elevate-scale' ) );
        }

        if ( empty( $data['email'] ) || ! is_email( $data['email'] ) ) {
            return new WP_Error( 'invalid_email', __( 'Gültige E-Mail-Adresse ist erforderlich.', 'elevate-scale' ) );
        }

        if ( empty( $data['password'] ) || strlen( $data['password'] ) < 8 ) {
            return new WP_Error( 'weak_password', __( 'Passwort muss mindestens 8 Zeichen haben.', 'elevate-scale' ) );
        }

        // Prüfen ob E-Mail bereits existiert
        $existing = $this->repository->get_by_email( $data['email'] );
        if ( $existing ) {
            return new WP_Error( 'email_exists', __( 'Diese E-Mail-Adresse ist bereits registriert.', 'elevate-scale' ) );
        }

        // Passwort hashen
        $data['password_hash'] = password_hash( $data['password'], PASSWORD_DEFAULT );
        unset( $data['password'] );

        // Erstellen
        $client_id = $this->repository->create( $data );

        if ( ! $client_id ) {
            return new WP_Error( 'create_failed', __( 'Mandant konnte nicht erstellt werden.', 'elevate-scale' ) );
        }

        return $client_id;
    }

    /**
     * Aktualisiert einen Mandanten
     */
    public function update( $id, $data ) {
        $client = $this->repository->get( $id );

        if ( ! $client ) {
            return new WP_Error( 'not_found', __( 'Mandant nicht gefunden.', 'elevate-scale' ) );
        }

        // E-Mail-Änderung prüfen
        if ( isset( $data['email'] ) && $data['email'] !== $client->email ) {
            $existing = $this->repository->get_by_email( $data['email'] );
            if ( $existing ) {
                return new WP_Error( 'email_exists', __( 'Diese E-Mail-Adresse ist bereits registriert.', 'elevate-scale' ) );
            }
        }

        // Passwort-Änderung
        if ( ! empty( $data['password'] ) ) {
            if ( strlen( $data['password'] ) < 8 ) {
                return new WP_Error( 'weak_password', __( 'Passwort muss mindestens 8 Zeichen haben.', 'elevate-scale' ) );
            }
            $data['password_hash'] = password_hash( $data['password'], PASSWORD_DEFAULT );
            unset( $data['password'] );
        }

        return $this->repository->update( $id, $data );
    }

    /**
     * Holt einen Mandanten
     */
    public function get( $id ) {
        return $this->repository->get( $id );
    }

    /**
     * Holt alle Mandanten
     */
    public function get_all( $args = array() ) {
        return $this->repository->get_all( $args );
    }

    /**
     * Zählt Mandanten
     */
    public function count( $args = array() ) {
        return $this->repository->count( $args );
    }

    /**
     * Löscht einen Mandanten
     */
    public function delete( $id ) {
        return $this->repository->delete( $id );
    }

    /**
     * Authentifiziert einen Mandanten
     */
    public function authenticate( $email, $password ) {
        $client = $this->repository->get_by_email( $email );

        if ( ! $client ) {
            return new WP_Error( 'invalid_credentials', __( 'E-Mail oder Passwort ist falsch.', 'elevate-scale' ) );
        }

        if ( $client->status !== 'active' ) {
            return new WP_Error( 'account_inactive', __( 'Ihr Konto ist nicht aktiv. Bitte kontaktieren Sie den Support.', 'elevate-scale' ) );
        }

        if ( ! password_verify( $password, $client->password_hash ) ) {
            return new WP_Error( 'invalid_credentials', __( 'E-Mail oder Passwort ist falsch.', 'elevate-scale' ) );
        }

        return $client;
    }

    /**
     * Erstellt eine Login-Session
     */
    public function create_session( $client_id, $remember = false ) {
        // Token generieren
        $token = bin2hex( random_bytes( 32 ) );

        // Ablaufzeit: 24h oder 30 Tage bei "Remember me"
        $expiry = $remember ? 30 * DAY_IN_SECONDS : DAY_IN_SECONDS;
        $expires_at = gmdate( 'Y-m-d H:i:s', time() + $expiry );

        // Session speichern
        $this->repository->create_session( $client_id, $token, $expires_at );

        return array(
            'token'      => $token,
            'expires_at' => $expires_at,
            'expiry'     => $expiry,
        );
    }

    /**
     * Validiert eine Session
     */
    public function validate_session( $token ) {
        if ( empty( $token ) ) {
            return false;
        }

        $session = $this->repository->get_session_by_token( $token );

        if ( ! $session ) {
            return false;
        }

        $client = $this->repository->get( $session->client_id );

        if ( ! $client || $client->status !== 'active' ) {
            return false;
        }

        return $client;
    }

    /**
     * Beendet eine Session
     */
    public function end_session( $token ) {
        return $this->repository->delete_session( $token );
    }

    /**
     * Beendet alle Sessions eines Mandanten
     */
    public function end_all_sessions( $client_id ) {
        return $this->repository->delete_all_sessions( $client_id );
    }

    /**
     * Ändert das Passwort
     */
    public function change_password( $client_id, $current_password, $new_password ) {
        $client = $this->repository->get( $client_id );

        if ( ! $client ) {
            return new WP_Error( 'not_found', __( 'Mandant nicht gefunden.', 'elevate-scale' ) );
        }

        if ( ! password_verify( $current_password, $client->password_hash ) ) {
            return new WP_Error( 'wrong_password', __( 'Das aktuelle Passwort ist falsch.', 'elevate-scale' ) );
        }

        if ( strlen( $new_password ) < 8 ) {
            return new WP_Error( 'weak_password', __( 'Das neue Passwort muss mindestens 8 Zeichen haben.', 'elevate-scale' ) );
        }

        return $this->repository->update( $client_id, array(
            'password_hash' => password_hash( $new_password, PASSWORD_DEFAULT ),
        ) );
    }

    /**
     * Holt Client-Statistiken
     */
    public function get_stats( $client_id ) {
        global $wpdb;

        $funnels_table = ES_Database::get_table_name( 'funnels' );
        $leads_table = ES_Database::get_table_name( 'leads' );

        // Funnels zählen
        $funnels_count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $funnels_table WHERE client_id = %d",
                $client_id
            )
        );

        // Leads zählen
        $leads_count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $leads_table WHERE client_id = %d",
                $client_id
            )
        );

        // Leads nach Qualifikation
        $leads_by_qualification = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT qualification, COUNT(*) as count
                FROM $leads_table
                WHERE client_id = %d
                GROUP BY qualification",
                $client_id
            ),
            OBJECT_K
        );

        // Neue Leads heute
        $new_today = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $leads_table
                WHERE client_id = %d AND DATE(created_at) = CURDATE()",
                $client_id
            )
        );

        return array(
            'funnels_count'           => (int) $funnels_count,
            'leads_count'             => (int) $leads_count,
            'leads_by_qualification'  => $leads_by_qualification,
            'new_leads_today'         => (int) $new_today,
        );
    }
}
