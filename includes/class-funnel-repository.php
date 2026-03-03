<?php
/**
 * Funnel Repository für Elevate Scale
 *
 * Direkter Datenbankzugriff für Funnels
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Funnel_Repository {

    /**
     * Tabellenname
     */
    private function table() {
        return ES_Database::get_table_name( 'funnels' );
    }

    /**
     * Questions-Tabelle
     */
    private function questions_table() {
        return ES_Database::get_table_name( 'funnel_questions' );
    }

    /**
     * Erstellt einen neuen Funnel
     */
    public function create( $data ) {
        global $wpdb;

        $defaults = array(
            'client_id'     => 0,
            'slug'          => '',
            'name'          => '',
            'position'      => '',
            'location'      => '',
            'description'   => '',
            'steps'         => '[]',
            'scoring_rules' => '{}',
            'design'        => '{}',
            'tracking'      => '{}',
            'thank_you_url' => '',
            'status'        => 'active',
        );

        $data = wp_parse_args( $data, $defaults );

        // Slug generieren falls nicht vorhanden
        if ( empty( $data['slug'] ) ) {
            $data['slug'] = $this->generate_unique_slug( $data['name'] );
        }

        $result = $wpdb->insert(
            $this->table(),
            array(
                'client_id'     => absint( $data['client_id'] ),
                'slug'          => sanitize_title( $data['slug'] ),
                'name'          => sanitize_text_field( $data['name'] ),
                'position'      => sanitize_text_field( $data['position'] ),
                'location'      => sanitize_text_field( $data['location'] ),
                'description'   => wp_kses_post( $data['description'] ),
                'steps'         => is_string( $data['steps'] ) ? $data['steps'] : wp_json_encode( $data['steps'] ),
                'scoring_rules' => is_string( $data['scoring_rules'] ) ? $data['scoring_rules'] : wp_json_encode( $data['scoring_rules'] ),
                'design'        => is_string( $data['design'] ) ? $data['design'] : wp_json_encode( $data['design'] ),
                'tracking'      => is_string( $data['tracking'] ) ? $data['tracking'] : wp_json_encode( $data['tracking'] ),
                'thank_you_url' => esc_url_raw( $data['thank_you_url'] ),
                'status'        => $data['status'],
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $result === false ) {
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Generiert einen eindeutigen Slug
     */
    private function generate_unique_slug( $name ) {
        global $wpdb;

        $base_slug = sanitize_title( $name );
        if ( empty( $base_slug ) ) {
            $base_slug = 'funnel';
        }

        $slug = $base_slug;
        $counter = 1;

        while ( $this->slug_exists( $slug ) ) {
            $slug = $base_slug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Prüft ob ein Slug existiert
     */
    public function slug_exists( $slug, $exclude_id = 0 ) {
        global $wpdb;

        $sql = "SELECT COUNT(*) FROM {$this->table()} WHERE slug = %s";
        $params = array( $slug );

        if ( $exclude_id > 0 ) {
            $sql .= " AND id != %d";
            $params[] = $exclude_id;
        }

        return (bool) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
    }

    /**
     * Aktualisiert einen Funnel
     */
    public function update( $id, $data ) {
        global $wpdb;

        $allowed_fields = array(
            'slug', 'name', 'position', 'location', 'description',
            'steps', 'scoring_rules', 'design', 'tracking',
            'thank_you_url', 'status', 'view_count'
        );

        $update_data = array();
        $format = array();

        foreach ( $data as $key => $value ) {
            if ( ! in_array( $key, $allowed_fields, true ) ) {
                continue;
            }

            switch ( $key ) {
                case 'view_count':
                    $update_data[ $key ] = absint( $value );
                    $format[] = '%d';
                    break;
                case 'slug':
                    $update_data[ $key ] = sanitize_title( $value );
                    $format[] = '%s';
                    break;
                case 'description':
                    $update_data[ $key ] = wp_kses_post( $value );
                    $format[] = '%s';
                    break;
                case 'thank_you_url':
                    $update_data[ $key ] = esc_url_raw( $value );
                    $format[] = '%s';
                    break;
                case 'steps':
                case 'scoring_rules':
                case 'design':
                case 'tracking':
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
     * Holt einen Funnel per ID
     */
    public function get( $id ) {
        global $wpdb;

        $funnel = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table()} WHERE id = %d",
                $id
            )
        );

        if ( $funnel ) {
            $funnel = $this->decode_json_fields( $funnel );
        }

        return $funnel;
    }

    /**
     * Holt einen Funnel per Slug
     */
    public function get_by_slug( $slug ) {
        global $wpdb;

        $funnel = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table()} WHERE slug = %s",
                sanitize_title( $slug )
            )
        );

        if ( $funnel ) {
            $funnel = $this->decode_json_fields( $funnel );
        }

        return $funnel;
    }

    /**
     * Dekodiert JSON-Felder
     */
    private function decode_json_fields( $funnel ) {
        $funnel->steps = json_decode( $funnel->steps, true ) ?: array();
        $funnel->scoring_rules = json_decode( $funnel->scoring_rules, true ) ?: array();
        $funnel->design = json_decode( $funnel->design, true ) ?: array();
        $funnel->tracking = json_decode( $funnel->tracking, true ) ?: array();
        return $funnel;
    }

    /**
     * Holt Funnels eines Mandanten
     */
    public function get_by_client( $client_id, $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'   => '',
            'orderby'  => 'created_at',
            'order'    => 'DESC',
            'limit'    => 50,
            'offset'   => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( 'client_id = %d' );
        $values = array( $client_id );

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        $where_sql = implode( ' AND ', $where );
        $orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] ) ?: 'created_at DESC';

        $sql = "SELECT * FROM {$this->table()} WHERE $where_sql ORDER BY $orderby LIMIT %d OFFSET %d";
        $values[] = $args['limit'];
        $values[] = $args['offset'];

        $results = $wpdb->get_results( $wpdb->prepare( $sql, $values ) );

        foreach ( $results as &$funnel ) {
            $funnel = $this->decode_json_fields( $funnel );
        }

        return $results;
    }

    /**
     * Holt alle Funnels
     */
    public function get_all( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'client_id' => 0,
            'status'    => '',
            'search'    => '',
            'orderby'   => 'created_at',
            'order'     => 'DESC',
            'limit'     => 50,
            'offset'    => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['client_id'] ) ) {
            $where[] = 'client_id = %d';
            $values[] = $args['client_id'];
        }

        if ( ! empty( $args['status'] ) ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[] = '(name LIKE %s OR position LIKE %s OR location LIKE %s)';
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

        $results = $wpdb->get_results( $sql );

        foreach ( $results as &$funnel ) {
            $funnel = $this->decode_json_fields( $funnel );
        }

        return $results;
    }

    /**
     * Zählt Funnels
     */
    public function count( $args = array() ) {
        global $wpdb;

        $where = array( '1=1' );
        $values = array();

        if ( ! empty( $args['client_id'] ) ) {
            $where[] = 'client_id = %d';
            $values[] = $args['client_id'];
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
     * Löscht einen Funnel
     */
    public function delete( $id ) {
        global $wpdb;

        // Erst alle Fragen löschen
        $wpdb->delete(
            $this->questions_table(),
            array( 'funnel_id' => $id ),
            array( '%d' )
        );

        return $wpdb->delete(
            $this->table(),
            array( 'id' => $id ),
            array( '%d' )
        );
    }

    /**
     * Inkrementiert View-Count
     */
    public function increment_views( $id ) {
        global $wpdb;

        return $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$this->table()} SET view_count = view_count + 1 WHERE id = %d",
                $id
            )
        );
    }

    // =====================
    // Fragen-Methoden
    // =====================

    /**
     * Erstellt eine Frage
     */
    public function create_question( $data ) {
        global $wpdb;

        $defaults = array(
            'funnel_id'       => 0,
            'step'            => 1,
            'question_type'   => 'single_choice',
            'question_text'   => '',
            'options'         => '[]',
            'scoring'         => '{}',
            'is_required'     => 1,
            'is_disqualifier' => 0,
            'sort_order'      => 0,
        );

        $data = wp_parse_args( $data, $defaults );

        $result = $wpdb->insert(
            $this->questions_table(),
            array(
                'funnel_id'       => absint( $data['funnel_id'] ),
                'step'            => absint( $data['step'] ),
                'question_type'   => $data['question_type'],
                'question_text'   => sanitize_text_field( $data['question_text'] ),
                'options'         => is_string( $data['options'] ) ? $data['options'] : wp_json_encode( $data['options'] ),
                'scoring'         => is_string( $data['scoring'] ) ? $data['scoring'] : wp_json_encode( $data['scoring'] ),
                'is_required'     => absint( $data['is_required'] ),
                'is_disqualifier' => absint( $data['is_disqualifier'] ),
                'sort_order'      => absint( $data['sort_order'] ),
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d' )
        );

        if ( $result === false ) {
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Aktualisiert eine Frage
     */
    public function update_question( $id, $data ) {
        global $wpdb;

        $allowed_fields = array(
            'step', 'question_type', 'question_text', 'options',
            'scoring', 'is_required', 'is_disqualifier', 'sort_order'
        );

        $update_data = array();
        $format = array();

        foreach ( $data as $key => $value ) {
            if ( ! in_array( $key, $allowed_fields, true ) ) {
                continue;
            }

            switch ( $key ) {
                case 'step':
                case 'is_required':
                case 'is_disqualifier':
                case 'sort_order':
                    $update_data[ $key ] = absint( $value );
                    $format[] = '%d';
                    break;
                case 'options':
                case 'scoring':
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
            $this->questions_table(),
            $update_data,
            array( 'id' => $id ),
            $format,
            array( '%d' )
        );
    }

    /**
     * Holt Fragen eines Funnels
     */
    public function get_questions( $funnel_id, $step = null ) {
        global $wpdb;

        $where = 'funnel_id = %d';
        $values = array( $funnel_id );

        if ( $step !== null ) {
            $where .= ' AND step = %d';
            $values[] = $step;
        }

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$this->questions_table()}
                WHERE $where
                ORDER BY step ASC, sort_order ASC",
                $values
            )
        );

        foreach ( $results as &$question ) {
            $question->options = json_decode( $question->options, true ) ?: array();
            $question->scoring = json_decode( $question->scoring, true ) ?: array();
        }

        return $results;
    }

    /**
     * Löscht eine Frage
     */
    public function delete_question( $id ) {
        global $wpdb;

        return $wpdb->delete(
            $this->questions_table(),
            array( 'id' => $id ),
            array( '%d' )
        );
    }

    /**
     * Löscht alle Fragen eines Funnels
     */
    public function delete_funnel_questions( $funnel_id ) {
        global $wpdb;

        return $wpdb->delete(
            $this->questions_table(),
            array( 'funnel_id' => $funnel_id ),
            array( '%d' )
        );
    }
}
