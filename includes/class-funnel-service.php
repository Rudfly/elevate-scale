<?php
/**
 * Funnel Service für Elevate Scale
 *
 * Geschäftslogik für Funnels
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Funnel_Service {

    /**
     * Repository-Instanz
     */
    private $repository;

    /**
     * Konstruktor
     */
    public function __construct( ES_Funnel_Repository $repository ) {
        $this->repository = $repository;
    }

    /**
     * Erstellt einen neuen Funnel
     */
    public function create( $data ) {
        // Validierung
        if ( empty( $data['client_id'] ) ) {
            return new WP_Error( 'missing_client', __( 'Client-ID ist erforderlich.', 'elevate-scale' ) );
        }

        if ( empty( $data['name'] ) ) {
            return new WP_Error( 'missing_name', __( 'Funnel-Name ist erforderlich.', 'elevate-scale' ) );
        }

        // Slug prüfen falls angegeben
        if ( ! empty( $data['slug'] ) && $this->repository->slug_exists( $data['slug'] ) ) {
            return new WP_Error( 'slug_exists', __( 'Dieser Slug ist bereits vergeben.', 'elevate-scale' ) );
        }

        // Standard Design
        if ( empty( $data['design'] ) ) {
            $data['design'] = $this->get_default_design();
        }

        // Erstellen
        $funnel_id = $this->repository->create( $data );

        if ( ! $funnel_id ) {
            return new WP_Error( 'create_failed', __( 'Funnel konnte nicht erstellt werden.', 'elevate-scale' ) );
        }

        return $funnel_id;
    }

    /**
     * Standard-Design für neue Funnels
     */
    private function get_default_design() {
        return array(
            'primary_color'    => '#3b82f6',
            'secondary_color'  => '#1e40af',
            'background_color' => '#f8fafc',
            'text_color'       => '#1e293b',
            'font_family'      => 'Inter, system-ui, sans-serif',
            'logo_url'         => '',
            'header_image'     => '',
            'background_image' => '',
            'button_style'     => 'rounded',
            'progress_bar'     => true,
        );
    }

    /**
     * Aktualisiert einen Funnel
     */
    public function update( $id, $data ) {
        $funnel = $this->repository->get( $id );

        if ( ! $funnel ) {
            return new WP_Error( 'not_found', __( 'Funnel nicht gefunden.', 'elevate-scale' ) );
        }

        // Slug-Änderung prüfen
        if ( isset( $data['slug'] ) && $data['slug'] !== $funnel->slug ) {
            if ( $this->repository->slug_exists( $data['slug'], $id ) ) {
                return new WP_Error( 'slug_exists', __( 'Dieser Slug ist bereits vergeben.', 'elevate-scale' ) );
            }
        }

        return $this->repository->update( $id, $data );
    }

    /**
     * Holt einen Funnel
     */
    public function get( $id ) {
        return $this->repository->get( $id );
    }

    /**
     * Holt einen Funnel per Slug
     */
    public function get_by_slug( $slug ) {
        return $this->repository->get_by_slug( $slug );
    }

    /**
     * Holt Funnels eines Mandanten
     */
    public function get_by_client( $client_id, $args = array() ) {
        return $this->repository->get_by_client( $client_id, $args );
    }

    /**
     * Holt alle Funnels
     */
    public function get_all( $args = array() ) {
        return $this->repository->get_all( $args );
    }

    /**
     * Zählt Funnels
     */
    public function count( $args = array() ) {
        return $this->repository->count( $args );
    }

    /**
     * Löscht einen Funnel
     */
    public function delete( $id ) {
        return $this->repository->delete( $id );
    }

    /**
     * Inkrementiert Views
     */
    public function track_view( $id ) {
        return $this->repository->increment_views( $id );
    }

    /**
     * Dupliziert einen Funnel
     */
    public function duplicate( $id, $new_client_id = null ) {
        $funnel = $this->repository->get( $id );

        if ( ! $funnel ) {
            return new WP_Error( 'not_found', __( 'Funnel nicht gefunden.', 'elevate-scale' ) );
        }

        // Neuen Funnel erstellen
        $new_data = array(
            'client_id'     => $new_client_id ?: $funnel->client_id,
            'name'          => $funnel->name . ' (Kopie)',
            'position'      => $funnel->position,
            'location'      => $funnel->location,
            'description'   => $funnel->description,
            'steps'         => $funnel->steps,
            'scoring_rules' => $funnel->scoring_rules,
            'design'        => $funnel->design,
            'tracking'      => $funnel->tracking,
            'thank_you_url' => $funnel->thank_you_url,
            'status'        => 'paused',
        );

        $new_id = $this->repository->create( $new_data );

        if ( ! $new_id ) {
            return new WP_Error( 'duplicate_failed', __( 'Funnel konnte nicht dupliziert werden.', 'elevate-scale' ) );
        }

        // Fragen kopieren
        $questions = $this->repository->get_questions( $id );
        foreach ( $questions as $question ) {
            $this->repository->create_question( array(
                'funnel_id'       => $new_id,
                'step'            => $question->step,
                'question_type'   => $question->question_type,
                'question_text'   => $question->question_text,
                'options'         => $question->options,
                'scoring'         => $question->scoring,
                'is_required'     => $question->is_required,
                'is_disqualifier' => $question->is_disqualifier,
                'sort_order'      => $question->sort_order,
            ) );
        }

        return $new_id;
    }

    // =====================
    // Fragen-Methoden
    // =====================

    /**
     * Fügt eine Frage hinzu
     */
    public function add_question( $funnel_id, $data ) {
        $funnel = $this->repository->get( $funnel_id );

        if ( ! $funnel ) {
            return new WP_Error( 'not_found', __( 'Funnel nicht gefunden.', 'elevate-scale' ) );
        }

        if ( empty( $data['question_text'] ) ) {
            return new WP_Error( 'missing_text', __( 'Fragetext ist erforderlich.', 'elevate-scale' ) );
        }

        $data['funnel_id'] = $funnel_id;

        // Sort order ermitteln
        if ( ! isset( $data['sort_order'] ) ) {
            $questions = $this->repository->get_questions( $funnel_id, $data['step'] ?? 1 );
            $data['sort_order'] = count( $questions );
        }

        return $this->repository->create_question( $data );
    }

    /**
     * Aktualisiert eine Frage
     */
    public function update_question( $question_id, $data ) {
        return $this->repository->update_question( $question_id, $data );
    }

    /**
     * Holt Fragen eines Funnels
     */
    public function get_questions( $funnel_id, $step = null ) {
        return $this->repository->get_questions( $funnel_id, $step );
    }

    /**
     * Holt Fragen gruppiert nach Steps
     */
    public function get_questions_by_step( $funnel_id ) {
        $questions = $this->repository->get_questions( $funnel_id );
        $grouped = array();

        foreach ( $questions as $question ) {
            $step = $question->step;
            if ( ! isset( $grouped[ $step ] ) ) {
                $grouped[ $step ] = array();
            }
            $grouped[ $step ][] = $question;
        }

        ksort( $grouped );
        return $grouped;
    }

    /**
     * Löscht eine Frage
     */
    public function delete_question( $question_id ) {
        return $this->repository->delete_question( $question_id );
    }

    /**
     * Speichert alle Fragen eines Funnels (Bulk)
     */
    public function save_questions( $funnel_id, $questions ) {
        // Alte Fragen löschen
        $this->repository->delete_funnel_questions( $funnel_id );

        // Neue Fragen erstellen
        foreach ( $questions as $question ) {
            $question['funnel_id'] = $funnel_id;
            $this->repository->create_question( $question );
        }

        return true;
    }

    /**
     * Holt Funnel-Statistiken
     */
    public function get_stats( $funnel_id ) {
        global $wpdb;

        $leads_table = ES_Database::get_table_name( 'leads' );
        $events_table = ES_Database::get_table_name( 'tracking_events' );

        // Leads zählen
        $total_leads = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $leads_table WHERE funnel_id = %d",
                $funnel_id
            )
        );

        // Leads nach Qualifikation
        $leads_by_qualification = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT qualification, COUNT(*) as count
                FROM $leads_table
                WHERE funnel_id = %d
                GROUP BY qualification",
                $funnel_id
            ),
            OBJECT_K
        );

        // Views
        $funnel = $this->repository->get( $funnel_id );
        $views = $funnel ? $funnel->view_count : 0;

        // Conversion Rate
        $conversion_rate = $views > 0 ? ( $total_leads / $views ) * 100 : 0;

        // Leads heute
        $leads_today = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $leads_table
                WHERE funnel_id = %d AND DATE(created_at) = CURDATE()",
                $funnel_id
            )
        );

        // Durchschnittlicher Score
        $avg_score = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT AVG(score) FROM $leads_table
                WHERE funnel_id = %d AND qualification != 'disqualified'",
                $funnel_id
            )
        );

        return array(
            'total_leads'            => (int) $total_leads,
            'leads_by_qualification' => $leads_by_qualification,
            'views'                  => (int) $views,
            'conversion_rate'        => round( $conversion_rate, 2 ),
            'leads_today'            => (int) $leads_today,
            'avg_score'              => round( (float) $avg_score, 1 ),
        );
    }
}
