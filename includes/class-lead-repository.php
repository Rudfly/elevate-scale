<?php
/**
 * Lead Repository für Elevate Scale
 *
 * Direkter Datenbankzugriff für Leads
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Lead_Repository {

    /**
     * Tabellenname
     */
    private function table() {
        return ES_Database::get_table_name( 'leads' );
    }

    /**
     * Erstellt einen neuen Lead
     */
    public function create( $data ) {
        global $wpdb;

        $defaults = array(
            'funnel_id'       => 0,
            'client_id'       => 0,
            'lead_number'     => '',
            'first_name'      => '',
            'last_name'       => '',
            'email'           => '',
            'phone'           => '',
            'answers'         => '{}',
            'score'           => 0,
            'score_breakdown' => '{}',
            'qualification'   => 'cold',
            'status'          => 'new',
            'source'          => '',
            'utm_source'      => '',
            'utm_medium'      => '',
            'utm_campaign'    => '',
            'utm_content'     => '',
            'utm_term'        => '',
            'gclid'           => '',
            'fbclid'          => '',
            'ip_hash'         => '',
            'user_agent'      => '',
            'notes'           => '',
        );

        $data = wp_parse_args( $data, $defaults );

        // Lead-Nummer generieren falls nicht vorhanden
        if ( empty( $data['lead_number'] ) ) {
            $data['lead_number'] = $this->generate_lead_number();
        }

        $result = $wpdb->insert(
            $this->table(),
            array(
                'funnel_id'       => absint( $data['funnel_id'] ),
                'client_id'       => absint( $data['client_id'] ),
                'lead_number'     => sanitize_text_field( $data['lead_number'] ),
                'first_name'      => sanitize_text_field( $data['first_name'] ),
                'last_name'       => sanitize_text_field( $data['last_name'] ),
                'email'           => sanitize_email( $data['email'] ),
                'phone'           => sanitize_text_field( $data['phone'] ),
                'answers'         => is_string( $data['answers'] ) ? $data['answers'] : wp_json_encode( $data['answers'] ),
                'score'           => absint( $data['score'] ),
                'score_breakdown' => is_string( $data['score_breakdown'] ) ? $data['score_breakdown'] : wp_json_encode( $data['score_breakdown'] ),
                'qualification'   => $data['qualification'],
                'status'          => $data['status'],
                'source'          => sanitize_text_field( $data['source'] ),
                'utm_source'      => sanitize_text_field( $data['utm_source'] ),
                'utm_medium'      => sanitize_text_field( $data['utm_medium'] ),
                'utm_campaign'    => sanitize_text_field( $data['utm_campaign'] ),
                'utm_content'     => sanitize_text_field( $data['utm_content'] ),
                'utm_term'        => sanitize_text_field( $data['utm_term'] ),
                'gclid'           => sanitize_text_field( $data['gclid'] ),
                'fbclid'          => sanitize_text_field( $data['fbclid'] ),
                'ip_hash'         => sanitize_text_field( $data['ip_hash'] ),
                'user_agent'      => sanitize_text_field( substr( $data['user_agent'], 0, 500 ) ),
                'notes'           => sanitize_textarea_field( $data['notes'] ),
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $result === false ) {
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Generiert eine eindeutige Lead-Nummer
     */
    private function generate_lead_number() {
        $prefix = 'ES-';
        $random = strtoupper( substr( bin2hex( random_bytes( 4 ) ), 0, 6 ) );
        return $prefix . $random;
    }

    /**
     * Aktualisiert einen Lead
     */
    public function update( $id, $data ) {
        global $wpdb;

        $allowed_fields = array(
            'first_name', 'last_name', 'email', 'phone',
            'answers', 'score', 'score_breakdown', 'qualification',
            'status', 'notes', 'contacted_at'
        );

        $update_data = array();
        $format = array();

        foreach ( $data as $key => $value ) {
            if ( ! in_array( $key, $allowed_fields, true ) ) {
                continue;
            }

            switch ( $key ) {
                case 'score':
                    $update_data[ $key ] = absint( $value );
                    $format[] = '%d';
                    break;
                case 'email':
                    $update_data[ $key ] = sanitize_email( $value );
                    $format[] = '%s';
                    break;
                case 'answers':
                case 'score_breakdown':
                    $update_data[ $key ] = is_string( $value ) ? $value : wp_json_encode( $value );
                    $format[] = '%s';
                    break;
                case 'notes':
                    $update_data[ $key ] = sanitize_textarea_field( $value );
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
     * Holt einen Lead per ID
     */
    public function get( $id ) {
        global $wpdb;

        $lead = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table()} WHERE id = %d",
                $id
            )
        );

        if ( $lead ) {
            $lead = $this->decode_json_fields( $lead );
        }

        return $lead;
    }

    /**
     * Holt einen Lead per Lead-Nummer
     */
    public function get_by_lead_number( $lead_number ) {
        global $wpdb;

        $lead = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table()} WHERE lead_number = %s",
                sanitize_text_field( $lead_number )
            )
        );

        if ( $lead ) {
            $lead = $this->decode_json_fields( $lead );
        }

        return $lead;
    }

    /**
     * Dekodiert JSON-Felder
     */
    private function decode_json_fields( $lead ) {
        $lead->answers = json_decode( $lead->answers, true ) ?: array();
        $lead->score_breakdown = json_decode( $lead->score_breakdown, true ) ?: array();
        return $lead;
    }

    /**
     * Holt Leads eines Mandanten
     */
    public function get_by_client( $client_id, $args = array() ) {
        global $wpdb;

        $defaults = array(
            'funnel_id'     => 0,
            'qualification' => '',
            'status'        => '',
            'search'        => '',
            'date_from'     => '',
            'date_to'       => '',
            'orderby'       => 'created_at',
            'order'         => 'DESC',
            'limit'         => 50,
            'offset'        => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( 'client_id = %d' );
        $values = array( $client_id );

        if ( ! empty( $args['funnel_id'] ) ) {
            $where[] = 'funnel_id = %d';
            $values[] = $args['funnel_id'];
        }

        if ( ! empty( $args['qualification'] ) ) {
            $where[] = 'qualification = %s';
            $values[] = $args['qualification'];
        }

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[] = '(first_name LIKE %s OR last_name LIKE %s OR email LIKE %s OR phone LIKE %s OR lead_number LIKE %s)';
            $search = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where[] = 'DATE(created_at) >= %s';
            $values[] = $args['date_from'];
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where[] = 'DATE(created_at) <= %s';
            $values[] = $args['date_to'];
        }

        $where_sql = implode( ' AND ', $where );
        $orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] ) ?: 'created_at DESC';

        $sql = "SELECT * FROM {$this->table()} WHERE $where_sql ORDER BY $orderby LIMIT %d OFFSET %d";
        $values[] = $args['limit'];
        $values[] = $args['offset'];

        $results = $wpdb->get_results( $wpdb->prepare( $sql, $values ) );

        foreach ( $results as &$lead ) {
            $lead = $this->decode_json_fields( $lead );
        }

        return $results;
    }

    /**
     * Holt alle Leads
     */
    public function get_all( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'client_id'     => 0,
            'funnel_id'     => 0,
            'qualification' => '',
            'status'        => '',
            'search'        => '',
            'date_from'     => '',
            'date_to'       => '',
            'orderby'       => 'created_at',
            'order'         => 'DESC',
            'limit'         => 50,
            'offset'        => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['client_id'] ) ) {
            $where[] = 'client_id = %d';
            $values[] = $args['client_id'];
        }

        if ( ! empty( $args['funnel_id'] ) ) {
            $where[] = 'funnel_id = %d';
            $values[] = $args['funnel_id'];
        }

        if ( ! empty( $args['qualification'] ) ) {
            $where[] = 'qualification = %s';
            $values[] = $args['qualification'];
        }

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[] = '(first_name LIKE %s OR last_name LIKE %s OR email LIKE %s OR lead_number LIKE %s)';
            $search = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where[] = 'DATE(created_at) >= %s';
            $values[] = $args['date_from'];
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where[] = 'DATE(created_at) <= %s';
            $values[] = $args['date_to'];
        }

        $where_sql = implode( ' AND ', $where );
        $orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] ) ?: 'created_at DESC';

        $sql = "SELECT * FROM {$this->table()} WHERE $where_sql ORDER BY $orderby LIMIT %d OFFSET %d";
        $values[] = $args['limit'];
        $values[] = $args['offset'];

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, $values );
        }

        $results = $wpdb->get_results( $sql );

        foreach ( $results as &$lead ) {
            $lead = $this->decode_json_fields( $lead );
        }

        return $results;
    }

    /**
     * Zählt Leads
     */
    public function count( $args = array() ) {
        global $wpdb;

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['client_id'] ) ) {
            $where[] = 'client_id = %d';
            $values[] = $args['client_id'];
        }

        if ( ! empty( $args['funnel_id'] ) ) {
            $where[] = 'funnel_id = %d';
            $values[] = $args['funnel_id'];
        }

        if ( ! empty( $args['qualification'] ) ) {
            $where[] = 'qualification = %s';
            $values[] = $args['qualification'];
        }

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
     * Löscht einen Lead
     */
    public function delete( $id ) {
        global $wpdb;

        return $wpdb->delete(
            $this->table(),
            array( 'id' => $id ),
            array( '%d' )
        );
    }

    /**
     * Prüft ob E-Mail bereits für diesen Funnel existiert
     */
    public function email_exists_for_funnel( $email, $funnel_id ) {
        global $wpdb;

        return (bool) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table()}
                WHERE email = %s AND funnel_id = %d",
                sanitize_email( $email ),
                $funnel_id
            )
        );
    }

    /**
     * Holt Lead-Statistiken für Zeitraum
     */
    public function get_stats_by_period( $client_id, $days = 30 ) {
        global $wpdb;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    DATE(created_at) as date,
                    COUNT(*) as total,
                    SUM(CASE WHEN qualification = 'hot' THEN 1 ELSE 0 END) as hot,
                    SUM(CASE WHEN qualification = 'warm' THEN 1 ELSE 0 END) as warm,
                    SUM(CASE WHEN qualification = 'cold' THEN 1 ELSE 0 END) as cold,
                    SUM(CASE WHEN qualification = 'disqualified' THEN 1 ELSE 0 END) as disqualified
                FROM {$this->table()}
                WHERE client_id = %d
                AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC",
                $client_id,
                $days
            )
        );

        return $results;
    }
}
