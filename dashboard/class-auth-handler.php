<?php
/**
 * Auth Handler für Client Dashboard
 *
 * Eigenständiges Login-System (nicht WordPress-User)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Auth_Handler {

    const COOKIE_NAME = 'es_client_session';
    const COOKIE_EXPIRY = DAY_IN_SECONDS;
    const REMEMBER_EXPIRY = 30 * DAY_IN_SECONDS;

    private $client_service;

    public function __construct( ES_Client_Service $client_service ) {
        $this->client_service = $client_service;
    }

    /**
     * Prüft ob ein Client eingeloggt ist
     */
    public function is_logged_in() {
        return $this->get_current_client() !== false;
    }

    /**
     * Holt den aktuellen Client
     */
    public function get_current_client() {
        $token = $this->get_session_token();

        if ( empty( $token ) ) {
            return false;
        }

        return $this->client_service->validate_session( $token );
    }

    /**
     * Holt das Session-Token aus Cookie
     */
    private function get_session_token() {
        return isset( $_COOKIE[ self::COOKIE_NAME ] ) ? sanitize_text_field( $_COOKIE[ self::COOKIE_NAME ] ) : '';
    }

    /**
     * Login durchführen
     */
    public function login( $email, $password, $remember = false ) {
        // Rate Limiting prüfen
        $rate_limit_key = 'es_login_attempts_' . md5( $this->get_client_ip() );
        $attempts = get_transient( $rate_limit_key ) ?: 0;

        if ( $attempts >= 5 ) {
            return new WP_Error(
                'too_many_attempts',
                __( 'Zu viele fehlgeschlagene Versuche. Bitte warten Sie 15 Minuten.', 'elevate-scale' )
            );
        }

        // Authentifizierung
        $client = $this->client_service->authenticate( $email, $password );

        if ( is_wp_error( $client ) ) {
            // Fehlversuch zählen
            set_transient( $rate_limit_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
            return $client;
        }

        // Rate Limit zurücksetzen
        delete_transient( $rate_limit_key );

        // Session erstellen
        $session = $this->client_service->create_session( $client->id, $remember );

        // Cookie setzen
        $this->set_session_cookie( $session['token'], $session['expiry'] );

        return $client;
    }

    /**
     * Logout durchführen
     */
    public function logout() {
        $token = $this->get_session_token();

        if ( $token ) {
            $this->client_service->end_session( $token );
        }

        $this->clear_session_cookie();
    }

    /**
     * Setzt das Session-Cookie
     */
    private function set_session_cookie( $token, $expiry ) {
        $secure = is_ssl();
        $expire = time() + $expiry;

        setcookie(
            self::COOKIE_NAME,
            $token,
            array(
                'expires'  => $expire,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            )
        );

        // Auch in $_COOKIE setzen für sofortige Verwendung
        $_COOKIE[ self::COOKIE_NAME ] = $token;
    }

    /**
     * Löscht das Session-Cookie
     */
    private function clear_session_cookie() {
        setcookie(
            self::COOKIE_NAME,
            '',
            array(
                'expires'  => time() - 3600,
                'path'     => '/',
                'domain'   => '',
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            )
        );

        unset( $_COOKIE[ self::COOKIE_NAME ] );
    }

    /**
     * Ermittelt die Client-IP
     */
    private function get_client_ip() {
        $ip = '';

        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
            $ip = explode( ',', $ip )[0];
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }

        return trim( $ip );
    }

    /**
     * Erfordert Login, sonst Redirect
     */
    public function require_login() {
        if ( ! $this->is_logged_in() ) {
            wp_redirect( home_url( '/elevate/login' ) );
            exit;
        }

        return $this->get_current_client();
    }
}
