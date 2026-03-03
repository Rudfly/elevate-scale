<?php
/**
 * Lead Service für Elevate Scale
 *
 * Geschäftslogik für Leads
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Lead_Service {

    /**
     * Repository-Instanz
     */
    private $repository;

    /**
     * Scoring Engine
     */
    private $scoring_engine;

    /**
     * Konstruktor
     */
    public function __construct( ES_Lead_Repository $repository, ES_Scoring_Engine $scoring_engine ) {
        $this->repository = $repository;
        $this->scoring_engine = $scoring_engine;
    }

    /**
     * Erstellt einen neuen Lead
     */
    public function create( $funnel, $data ) {
        // Validierung
        if ( empty( $data['email'] ) || ! is_email( $data['email'] ) ) {
            return new WP_Error( 'invalid_email', __( 'Gültige E-Mail-Adresse ist erforderlich.', 'elevate-scale' ) );
        }

        // Duplicate Check
        if ( $this->repository->email_exists_for_funnel( $data['email'], $funnel->id ) ) {
            return new WP_Error( 'duplicate_lead', __( 'Sie haben sich bereits beworben.', 'elevate-scale' ) );
        }

        // Score berechnen
        $scoring_result = $this->scoring_engine->calculate(
            $funnel->scoring_rules,
            $data['answers'] ?? array()
        );

        // Lead-Daten zusammenstellen
        $lead_data = array(
            'funnel_id'       => $funnel->id,
            'client_id'       => $funnel->client_id,
            'first_name'      => $data['first_name'] ?? '',
            'last_name'       => $data['last_name'] ?? '',
            'email'           => $data['email'],
            'phone'           => $data['phone'] ?? '',
            'answers'         => $data['answers'] ?? array(),
            'score'           => $scoring_result['score'],
            'score_breakdown' => $scoring_result['breakdown'],
            'qualification'   => $scoring_result['qualification'],
            'source'          => $data['source'] ?? '',
            'utm_source'      => $data['utm_source'] ?? '',
            'utm_medium'      => $data['utm_medium'] ?? '',
            'utm_campaign'    => $data['utm_campaign'] ?? '',
            'utm_content'     => $data['utm_content'] ?? '',
            'utm_term'        => $data['utm_term'] ?? '',
            'gclid'           => $data['gclid'] ?? '',
            'fbclid'          => $data['fbclid'] ?? '',
            'ip_hash'         => $this->hash_ip(),
            'user_agent'      => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
        );

        // Lead erstellen
        $lead_id = $this->repository->create( $lead_data );

        if ( ! $lead_id ) {
            return new WP_Error( 'create_failed', __( 'Lead konnte nicht erstellt werden.', 'elevate-scale' ) );
        }

        return array(
            'lead_id'       => $lead_id,
            'lead_number'   => $this->repository->get( $lead_id )->lead_number,
            'score'         => $scoring_result['score'],
            'qualification' => $scoring_result['qualification'],
        );
    }

    /**
     * Hasht die IP-Adresse für Datenschutz
     */
    private function hash_ip() {
        $ip = '';

        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
            $ip = explode( ',', $ip )[0];
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }

        if ( empty( $ip ) ) {
            return '';
        }

        return hash( 'sha256', trim( $ip ) . wp_salt() );
    }

    /**
     * Aktualisiert einen Lead
     */
    public function update( $id, $data ) {
        $lead = $this->repository->get( $id );

        if ( ! $lead ) {
            return new WP_Error( 'not_found', __( 'Lead nicht gefunden.', 'elevate-scale' ) );
        }

        return $this->repository->update( $id, $data );
    }

    /**
     * Ändert den Lead-Status
     */
    public function change_status( $id, $status ) {
        $valid_statuses = array( 'new', 'contacted', 'interview', 'hired', 'rejected' );

        if ( ! in_array( $status, $valid_statuses, true ) ) {
            return new WP_Error( 'invalid_status', __( 'Ungültiger Status.', 'elevate-scale' ) );
        }

        $data = array( 'status' => $status );

        // Kontaktiert-Datum setzen
        if ( $status === 'contacted' ) {
            $data['contacted_at'] = current_time( 'mysql' );
        }

        return $this->repository->update( $id, $data );
    }

    /**
     * Holt einen Lead
     */
    public function get( $id ) {
        return $this->repository->get( $id );
    }

    /**
     * Holt einen Lead per Nummer
     */
    public function get_by_lead_number( $lead_number ) {
        return $this->repository->get_by_lead_number( $lead_number );
    }

    /**
     * Holt Leads eines Mandanten
     */
    public function get_by_client( $client_id, $args = array() ) {
        return $this->repository->get_by_client( $client_id, $args );
    }

    /**
     * Holt alle Leads
     */
    public function get_all( $args = array() ) {
        return $this->repository->get_all( $args );
    }

    /**
     * Zählt Leads
     */
    public function count( $args = array() ) {
        return $this->repository->count( $args );
    }

    /**
     * Löscht einen Lead
     */
    public function delete( $id ) {
        return $this->repository->delete( $id );
    }

    /**
     * Fügt eine Notiz hinzu
     */
    public function add_note( $id, $note ) {
        $lead = $this->repository->get( $id );

        if ( ! $lead ) {
            return new WP_Error( 'not_found', __( 'Lead nicht gefunden.', 'elevate-scale' ) );
        }

        $existing_notes = $lead->notes ?? '';
        $timestamp = current_time( 'Y-m-d H:i' );
        $new_note = "[{$timestamp}] {$note}";

        if ( ! empty( $existing_notes ) ) {
            $new_note = $existing_notes . "\n\n" . $new_note;
        }

        return $this->repository->update( $id, array( 'notes' => $new_note ) );
    }

    /**
     * Holt Lead mit Funnel-Informationen
     */
    public function get_with_funnel( $id ) {
        global $wpdb;

        $leads_table = ES_Database::get_table_name( 'leads' );
        $funnels_table = ES_Database::get_table_name( 'funnels' );

        $result = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT l.*, f.name as funnel_name, f.position as funnel_position
                FROM $leads_table l
                LEFT JOIN $funnels_table f ON l.funnel_id = f.id
                WHERE l.id = %d",
                $id
            )
        );

        if ( $result ) {
            $result->answers = json_decode( $result->answers, true ) ?: array();
            $result->score_breakdown = json_decode( $result->score_breakdown, true ) ?: array();
        }

        return $result;
    }

    /**
     * Holt Statistiken für einen Mandanten
     */
    public function get_stats( $client_id, $days = 30 ) {
        return $this->repository->get_stats_by_period( $client_id, $days );
    }

    /**
     * Exportiert Leads als CSV
     */
    public function export_csv( $client_id, $args = array() ) {
        $leads = $this->repository->get_by_client( $client_id, array_merge( $args, array(
            'limit' => 10000,
        ) ) );

        if ( empty( $leads ) ) {
            return '';
        }

        $output = fopen( 'php://temp', 'r+' );

        // Header
        fputcsv( $output, array(
            'Lead-Nr.',
            'Vorname',
            'Nachname',
            'E-Mail',
            'Telefon',
            'Score',
            'Qualifikation',
            'Status',
            'Quelle',
            'UTM Source',
            'UTM Campaign',
            'Erstellt',
        ) );

        // Daten
        foreach ( $leads as $lead ) {
            fputcsv( $output, array(
                $lead->lead_number,
                $lead->first_name,
                $lead->last_name,
                $lead->email,
                $lead->phone,
                $lead->score,
                $lead->qualification,
                $lead->status,
                $lead->source,
                $lead->utm_source,
                $lead->utm_campaign,
                $lead->created_at,
            ) );
        }

        rewind( $output );
        $csv = stream_get_contents( $output );
        fclose( $output );

        return $csv;
    }
}
