<?php
/**
 * Client Repository für Elevate Scale
 *
 * Direkter Datenbankzugriff für Mandanten
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Client_Repository {

    /**
     * Tabellenname
     */
    private function table() {
        return ES_Database::get_table_name( 'clients' );
    }

    /**
     * Sessions-Tabelle
     */
    private function sessions_table() {
        return ES_Database::get_table_name( 'client_sessions' );
    }

    /**
     * Erstellt einen neuen Mandanten
     */
    public function create( $data ) {
        global $wpdb;

        $defaults = array(
            'company_name' => '',
            'contact_name' => '',
            'email'        => '',
            'phone'        => '',
            'password_hash' => '',
            'logo_url'     => '',
            'settings'     => '{}',
            'status'       => 'active',
        );

        $data = wp_parse_args( $data, $defaults );

        $result = $wpdb->insert(
            $this->table(),
            array(
                'company_name'  => sanitize_text_field( $data['company_name'] ),
                'contact_name'  => sanitize_text_field( $data['contact_name'] ),
                'email'         => sanitize_email( $data['email'] ),
                'phone'         => sanitize_text_field( $data['phone'] ),
                'password_hash' => $data['password_hash'],
                'logo_url'      => esc_url_raw( $data['logo_url'] ),
                'settings'      => is_string( $data['settings'] ) ? $data['settings'] : wp_json_encode( $data['settings'] ),
                'status'        => $data['status'],
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $result === false ) {
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Aktualisiert einen Mandanten
     */
    public function update( $id, $data ) {
        global $wpdb;

        $allowed_fields = array(
            'company_name', 'contact_name', 'email', 'phone',
            'password_hash', 'login_token', 'logo_url', 'settings', 'status'
        );

        $update_data = array();
        $format = array();

        foreach ( $data as $key => $value ) {
            if ( ! in_array( $key, $allowed_fields, true ) ) {
                continue;
            }

            switch ( $key ) {
                case 'email':
                    $update_data[ $key ] = sanitize_email( $value );
                    $format[] = '%s';
                    break;
                case 'logo_url':
                    $update_data[ $key ] = esc_url_raw( $value );
                    $format[] = '%s';
                    break;
                case 'settings':
                    $update_data[ $key ] = is_string( $value ) ? $value : wp_json_encode( $value );
                    $format[] = '%s';
                    break;
                default:
                    $update_data[ $key ] = sanitize_text_field( $value );
                    $format[] = '%s';
            }
        }

        if ( empty( $update_data ) ) {
            return false;
        }

        return $wpdb->update(
            $this->table(),
            $update_data,
            array( 'id' => $id ),
            $format,
            array( '%d' )
        );
    }

    /**
     * Holt einen Mandanten per ID
     */
    public function get( $id ) {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table()} WHERE id = %d",
                $id
            )
        );
    }

    /**
     * Holt einen Mandanten per E-Mail
     */
    public function get_by_email( $email ) {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table()} WHERE email = %s",
                sanitize_email( $email )
            )
        );
    }

    /**
     * Holt alle Mandanten
     */
    public function get_all( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'   => '',
            'search'   => '',
            'orderby'  => 'created_at',
            'order'    => 'DESC',
            'limit'    => 50,
            'offset'   => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[] = '(company_name LIKE %s OR contact_name LIKE %s OR email LIKE %s)';
            $search = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
        }

        $where_sql = implode( ' AND ', $where );
        $orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] ) ?: 'created_at DESC';

        $sql = "SELECT * FROM {$this->table()} WHERE $where_sql ORDER BY $orderby LIMIT %d OFFSET %d";
        $values[] = $args['limit'];
        $values[] = $args['offset'];

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, $values );
        }

        return $wpdb->get_results( $sql );
    }

    /**
     * Zählt Mandanten
     */
    public function count( $args = array() ) {
        global $wpdb;

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        $where_sql = implode( ' AND ', $where );
        $sql = "SELECT COUNT(*) FROM {$this->table()} WHERE $where_sql";

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, $values );
        }

        return (int) $wpdb->get_var( $sql );
    }

    /**
     * Löscht einen Mandanten
     */
    public function delete( $id ) {
        global $wpdb;

        // Erst alle Sessions löschen
        $wpdb->delete(
            $this->sessions_table(),
            array( 'client_id' => $id ),
            array( '%d' )
        );

        return $wpdb->delete(
            $this->table(),
            array( 'id' => $id ),
            array( '%d' )
        );
    }

    /**
     * Erstellt eine Session
     */
    public function create_session( $client_id, $token, $expires_at ) {
        global $wpdb;

        return $wpdb->insert(
            $this->sessions_table(),
            array(
                'client_id'     => $client_id,
                'session_token' => $token,
                'ip_address'    => $this->get_client_ip(),
                'user_agent'    => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 500 ) : '',
                'expires_at'    => $expires_at,
            ),
            array( '%d', '%s', '%s', '%s', '%s' )
        );
    }

    /**
     * Holt eine Session per Token
     */
    public function get_session_by_token( $token ) {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->sessions_table()}
                WHERE session_token = %s AND expires_at > NOW()",
                $token
            )
        );
    }

    /**
     * Löscht eine Session
     */
    public function delete_session( $token ) {
        global $wpdb;

        return $wpdb->delete(
            $this->sessions_table(),
            array( 'session_token' => $token ),
            array( '%s' )
        );
    }

    /**
     * Löscht alle Sessions eines Mandanten
     */
    public function delete_all_sessions( $client_id ) {
        global $wpdb;

        return $wpdb->delete(
            $this->sessions_table(),
            array( 'client_id' => $client_id ),
            array( '%d' )
        );
    }

    /**
     * Bereinigt abgelaufene Sessions
     */
    public function cleanup_expired_sessions() {
        global $wpdb;

        return $wpdb->query(
            "DELETE FROM {$this->sessions_table()} WHERE expires_at < NOW()"
        );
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
}
