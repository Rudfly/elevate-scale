<?php
/**
 * Tracking Service für Elevate Scale
 *
 * Server-Side Tracking für Meta CAPI und Google Ads
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Tracking_Service {

    /**
     * Events-Tabelle
     */
    private function events_table() {
        return ES_Database::get_table_name( 'tracking_events' );
    }

    /**
     * Speichert ein Tracking-Event in der Datenbank
     */
    public function track_event( $data ) {
        global $wpdb;

        $defaults = array(
            'funnel_id'  => 0,
            'lead_id'    => null,
            'event_type' => 'page_view',
            'step'       => 0,
            'source'     => '',
            'utm_params' => array(),
            'ip_hash'    => '',
            'user_agent' => '',
        );

        $data = wp_parse_args( $data, $defaults );

        // IP hashen
        if ( empty( $data['ip_hash'] ) ) {
            $data['ip_hash'] = $this->hash_ip();
        }

        // User Agent
        if ( empty( $data['user_agent'] ) && isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
            $data['user_agent'] = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
        }

        return $wpdb->insert(
            $this->events_table(),
            array(
                'funnel_id'  => absint( $data['funnel_id'] ),
                'lead_id'    => $data['lead_id'] ? absint( $data['lead_id'] ) : null,
                'event_type' => sanitize_text_field( $data['event_type'] ),
                'step'       => absint( $data['step'] ),
                'source'     => sanitize_text_field( $data['source'] ),
                'utm_params' => wp_json_encode( $data['utm_params'] ),
                'ip_hash'    => sanitize_text_field( $data['ip_hash'] ),
                'user_agent' => sanitize_text_field( substr( $data['user_agent'], 0, 500 ) ),
            ),
            array( '%d', '%d', '%s', '%d', '%s', '%s', '%s', '%s' )
        );
    }

    /**
     * Sendet ein Event an Meta Conversions API
     */
    public function send_meta_event( $funnel, $event_data ) {
        $tracking = $funnel->tracking ?? array();
        $pixel_id = $tracking['meta_pixel_id'] ?? '';
        $access_token = $tracking['meta_access_token'] ?? '';

        if ( empty( $pixel_id ) || empty( $access_token ) ) {
            return false;
        }

        $event_name = $event_data['event_name'] ?? 'Lead';
        $event_time = $event_data['event_time'] ?? time();

        // User Data hashen (für Matching)
        $user_data = array();

        if ( ! empty( $event_data['email'] ) ) {
            $user_data['em'] = array( hash( 'sha256', strtolower( trim( $event_data['email'] ) ) ) );
        }

        if ( ! empty( $event_data['phone'] ) ) {
            // Telefonnummer normalisieren und hashen
            $phone = preg_replace( '/[^0-9]/', '', $event_data['phone'] );
            $user_data['ph'] = array( hash( 'sha256', $phone ) );
        }

        if ( ! empty( $event_data['first_name'] ) ) {
            $user_data['fn'] = array( hash( 'sha256', strtolower( trim( $event_data['first_name'] ) ) ) );
        }

        if ( ! empty( $event_data['last_name'] ) ) {
            $user_data['ln'] = array( hash( 'sha256', strtolower( trim( $event_data['last_name'] ) ) ) );
        }

        // Client IP und User Agent
        $user_data['client_ip_address'] = $this->get_client_ip();
        $user_data['client_user_agent'] = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

        // FBC und FBP Cookies
        if ( isset( $_COOKIE['_fbc'] ) ) {
            $user_data['fbc'] = sanitize_text_field( $_COOKIE['_fbc'] );
        }
        if ( isset( $_COOKIE['_fbp'] ) ) {
            $user_data['fbp'] = sanitize_text_field( $_COOKIE['_fbp'] );
        }

        // Event-Payload
        $payload = array(
            'data' => array(
                array(
                    'event_name'       => $event_name,
                    'event_time'       => $event_time,
                    'event_source_url' => $event_data['source_url'] ?? home_url( $_SERVER['REQUEST_URI'] ?? '' ),
                    'action_source'    => 'website',
                    'user_data'        => $user_data,
                ),
            ),
        );

        // Custom Data (Lead-Infos)
        if ( ! empty( $event_data['custom_data'] ) ) {
            $payload['data'][0]['custom_data'] = $event_data['custom_data'];
        }

        // API-Request
        $url = "https://graph.facebook.com/v18.0/{$pixel_id}/events?access_token={$access_token}";

        $response = wp_remote_post( $url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body'    => wp_json_encode( $payload ),
            'timeout' => 15,
        ) );

        if ( is_wp_error( $response ) ) {
            error_log( 'Elevate Scale Meta CAPI Error: ' . $response->get_error_message() );
            return false;
        }

        $body = wp_remote_retrieve_body( $response );
        $result = json_decode( $body, true );

        if ( isset( $result['error'] ) ) {
            error_log( 'Elevate Scale Meta CAPI Error: ' . wp_json_encode( $result['error'] ) );
            return false;
        }

        return true;
    }

    /**
     * Sendet ein Conversion-Event an Google Ads
     */
    public function send_google_conversion( $funnel, $event_data ) {
        $tracking = $funnel->tracking ?? array();
        $customer_id = $tracking['google_customer_id'] ?? '';
        $conversion_action = $tracking['google_conversion_action'] ?? '';

        // Google Ads Offline Conversion erfordert OAuth - hier nur Basis-Struktur
        // Für vollständige Implementation wäre Google Ads API mit OAuth nötig

        if ( empty( $customer_id ) || empty( $conversion_action ) ) {
            return false;
        }

        // GCLID speichern für späteres Offline Conversion Upload
        $gclid = $event_data['gclid'] ?? '';

        if ( ! empty( $gclid ) ) {
            // GCLID mit Lead verknüpfen für späteren Upload
            return array(
                'gclid'             => $gclid,
                'conversion_action' => $conversion_action,
                'conversion_time'   => current_time( 'c' ),
                'conversion_value'  => $event_data['value'] ?? 0,
            );
        }

        return false;
    }

    /**
     * Holt Analytics-Daten für einen Funnel
     */
    public function get_funnel_analytics( $funnel_id, $days = 30 ) {
        global $wpdb;

        // Page Views pro Tag
        $views_by_day = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(created_at) as date, COUNT(*) as views
                FROM {$this->events_table()}
                WHERE funnel_id = %d
                AND event_type = 'page_view'
                AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC",
                $funnel_id,
                $days
            )
        );

        // Conversions pro Tag
        $conversions_by_day = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(created_at) as date, COUNT(*) as conversions
                FROM {$this->events_table()}
                WHERE funnel_id = %d
                AND event_type = 'conversion'
                AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC",
                $funnel_id,
                $days
            )
        );

        // Drop-off pro Step
        $drop_offs = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT step, COUNT(*) as count
                FROM {$this->events_table()}
                WHERE funnel_id = %d
                AND event_type = 'drop_off'
                AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                GROUP BY step
                ORDER BY step ASC",
                $funnel_id,
                $days
            )
        );

        // Traffic Sources
        $sources = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT source, COUNT(*) as count
                FROM {$this->events_table()}
                WHERE funnel_id = %d
                AND event_type = 'page_view'
                AND source != ''
                AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                GROUP BY source
                ORDER BY count DESC
                LIMIT 10",
                $funnel_id,
                $days
            )
        );

        // Gesamt-Statistiken
        $totals = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT
                    SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) as total_views,
                    SUM(CASE WHEN event_type = 'conversion' THEN 1 ELSE 0 END) as total_conversions,
                    SUM(CASE WHEN event_type = 'drop_off' THEN 1 ELSE 0 END) as total_dropoffs
                FROM {$this->events_table()}
                WHERE funnel_id = %d
                AND created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
                $funnel_id,
                $days
            )
        );

        $conversion_rate = 0;
        if ( $totals && $totals->total_views > 0 ) {
            $conversion_rate = ( $totals->total_conversions / $totals->total_views ) * 100;
        }

        return array(
            'views_by_day'       => $views_by_day,
            'conversions_by_day' => $conversions_by_day,
            'drop_offs'          => $drop_offs,
            'sources'            => $sources,
            'totals'             => array(
                'views'           => (int) ( $totals->total_views ?? 0 ),
                'conversions'     => (int) ( $totals->total_conversions ?? 0 ),
                'drop_offs'       => (int) ( $totals->total_dropoffs ?? 0 ),
                'conversion_rate' => round( $conversion_rate, 2 ),
            ),
        );
    }

    /**
     * Holt die Client-IP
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
     * Hasht die IP-Adresse
     */
    private function hash_ip() {
        $ip = $this->get_client_ip();
        if ( empty( $ip ) ) {
            return '';
        }
        return hash( 'sha256', $ip . wp_salt() );
    }

    /**
     * Extrahiert UTM-Parameter aus Request
     */
    public function extract_utm_params() {
        return array(
            'utm_source'   => isset( $_GET['utm_source'] ) ? sanitize_text_field( $_GET['utm_source'] ) : '',
            'utm_medium'   => isset( $_GET['utm_medium'] ) ? sanitize_text_field( $_GET['utm_medium'] ) : '',
            'utm_campaign' => isset( $_GET['utm_campaign'] ) ? sanitize_text_field( $_GET['utm_campaign'] ) : '',
            'utm_content'  => isset( $_GET['utm_content'] ) ? sanitize_text_field( $_GET['utm_content'] ) : '',
            'utm_term'     => isset( $_GET['utm_term'] ) ? sanitize_text_field( $_GET['utm_term'] ) : '',
            'gclid'        => isset( $_GET['gclid'] ) ? sanitize_text_field( $_GET['gclid'] ) : '',
            'fbclid'       => isset( $_GET['fbclid'] ) ? sanitize_text_field( $_GET['fbclid'] ) : '',
        );
    }
}
