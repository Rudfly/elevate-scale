<?php
/**
 * Scoring Engine für Elevate Scale
 *
 * Berechnet Lead-Scores basierend auf Funnel-Regeln
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ES_Scoring_Engine {

    /**
     * Standard-Qualifikations-Schwellwerte
     */
    private $default_thresholds = array(
        'hot'  => 80,
        'warm' => 50,
        'cold' => 20,
    );

    /**
     * Berechnet den Score für einen Lead
     *
     * @param array $scoring_rules Scoring-Regeln aus dem Funnel
     * @param array $answers Antworten des Leads
     * @return array Score, Breakdown und Qualifikation
     */
    public function calculate( $scoring_rules, $answers ) {
        $score = 0;
        $breakdown = array();
        $disqualified = false;
        $max_score = $scoring_rules['max_score'] ?? 100;
        $thresholds = $scoring_rules['qualification_thresholds'] ?? $this->default_thresholds;
        $rules = $scoring_rules['rules'] ?? array();

        foreach ( $rules as $rule ) {
            $question_id = $rule['question_id'] ?? null;
            $answer = $answers[ $question_id ] ?? null;

            if ( $question_id === null ) {
                continue;
            }

            $result = $this->apply_rule( $rule, $answer );

            if ( $result['disqualified'] ) {
                $disqualified = true;
                $breakdown[] = array(
                    'question_id' => $question_id,
                    'rule_type'   => $rule['type'] ?? 'unknown',
                    'answer'      => $answer,
                    'points'      => 0,
                    'note'        => 'Disqualifiziert',
                );
                break;
            }

            $score += $result['points'];
            $breakdown[] = array(
                'question_id' => $question_id,
                'rule_type'   => $rule['type'] ?? 'unknown',
                'answer'      => $answer,
                'points'      => $result['points'],
                'note'        => $result['note'] ?? '',
            );
        }

        // Score auf Maximum begrenzen
        $score = min( $score, $max_score );
        $score = max( $score, 0 );

        // Qualifikation bestimmen
        $qualification = $this->determine_qualification( $score, $thresholds, $disqualified );

        return array(
            'score'         => $score,
            'max_score'     => $max_score,
            'breakdown'     => $breakdown,
            'qualification' => $qualification,
            'disqualified'  => $disqualified,
        );
    }

    /**
     * Wendet eine einzelne Regel an
     */
    private function apply_rule( $rule, $answer ) {
        $type = $rule['type'] ?? 'exact_match';

        switch ( $type ) {
            case 'exact_match':
                return $this->rule_exact_match( $rule, $answer );

            case 'contains':
                return $this->rule_contains( $rule, $answer );

            case 'range':
                return $this->rule_range( $rule, $answer );

            case 'minimum':
                return $this->rule_minimum( $rule, $answer );

            case 'maximum':
                return $this->rule_maximum( $rule, $answer );

            case 'disqualifier':
                return $this->rule_disqualifier( $rule, $answer );

            case 'bonus':
                return $this->rule_bonus( $rule, $answer );

            case 'multiple_choice':
                return $this->rule_multiple_choice( $rule, $answer );

            default:
                return array( 'points' => 0, 'disqualified' => false );
        }
    }

    /**
     * Exakte Übereinstimmung
     */
    private function rule_exact_match( $rule, $answer ) {
        $scores = $rule['scores'] ?? array();
        $points = 0;

        if ( is_array( $answer ) ) {
            // Multiple choice - summiere alle
            foreach ( $answer as $a ) {
                $points += $scores[ $a ] ?? 0;
            }
        } else {
            $points = $scores[ $answer ] ?? 0;
        }

        return array(
            'points'       => $points,
            'disqualified' => false,
            'note'         => "Antwort: {$answer} = {$points} Punkte",
        );
    }

    /**
     * Enthält-Regel
     */
    private function rule_contains( $rule, $answer ) {
        $search = $rule['search'] ?? '';
        $points = $rule['points'] ?? 0;

        if ( empty( $answer ) || empty( $search ) ) {
            return array( 'points' => 0, 'disqualified' => false );
        }

        if ( stripos( $answer, $search ) !== false ) {
            return array(
                'points'       => $points,
                'disqualified' => false,
                'note'         => "Enthält '{$search}' = {$points} Punkte",
            );
        }

        return array( 'points' => 0, 'disqualified' => false );
    }

    /**
     * Bereichs-Regel
     */
    private function rule_range( $rule, $answer ) {
        $ranges = $rule['ranges'] ?? array();
        $value = floatval( $answer );

        foreach ( $ranges as $range ) {
            $min = $range['min'] ?? PHP_INT_MIN;
            $max = $range['max'] ?? PHP_INT_MAX;

            if ( $value >= $min && $value <= $max ) {
                $points = $range['score'] ?? 0;
                return array(
                    'points'       => $points,
                    'disqualified' => false,
                    'note'         => "Wert {$value} in Bereich [{$min}-{$max}] = {$points} Punkte",
                );
            }
        }

        return array( 'points' => 0, 'disqualified' => false );
    }

    /**
     * Minimum-Regel
     */
    private function rule_minimum( $rule, $answer ) {
        $min = $rule['min'] ?? 0;
        $points = $rule['points'] ?? 0;
        $value = floatval( $answer );

        if ( $value >= $min ) {
            return array(
                'points'       => $points,
                'disqualified' => false,
                'note'         => "Wert {$value} >= {$min} = {$points} Punkte",
            );
        }

        return array( 'points' => 0, 'disqualified' => false );
    }

    /**
     * Maximum-Regel
     */
    private function rule_maximum( $rule, $answer ) {
        $max = $rule['max'] ?? PHP_INT_MAX;
        $points = $rule['points'] ?? 0;
        $value = floatval( $answer );

        if ( $value <= $max ) {
            return array(
                'points'       => $points,
                'disqualified' => false,
                'note'         => "Wert {$value} <= {$max} = {$points} Punkte",
            );
        }

        return array( 'points' => 0, 'disqualified' => false );
    }

    /**
     * Disqualifikations-Regel
     */
    private function rule_disqualifier( $rule, $answer ) {
        $condition = $rule['condition'] ?? 'equals';
        $value = $rule['value'] ?? '';

        $match = false;

        switch ( $condition ) {
            case 'equals':
                $match = ( $answer === $value || $answer == $value );
                break;

            case 'not_equals':
                $match = ( $answer !== $value && $answer != $value );
                break;

            case 'contains':
                $match = ( stripos( $answer, $value ) !== false );
                break;

            case 'empty':
                $match = empty( $answer );
                break;

            case 'in':
                $values = is_array( $value ) ? $value : explode( ',', $value );
                $match = in_array( $answer, $values, true );
                break;
        }

        if ( $match ) {
            return array(
                'points'       => 0,
                'disqualified' => true,
                'note'         => 'Disqualifiziert durch Antwort',
            );
        }

        return array( 'points' => 0, 'disqualified' => false );
    }

    /**
     * Bonus-Regel (zusätzliche Punkte)
     */
    private function rule_bonus( $rule, $answer ) {
        $condition = $rule['condition'] ?? 'equals';
        $value = $rule['value'] ?? '';
        $points = $rule['points'] ?? 0;

        $match = false;

        switch ( $condition ) {
            case 'equals':
                $match = ( $answer === $value || $answer == $value );
                break;

            case 'not_empty':
                $match = ! empty( $answer );
                break;

            case 'contains':
                $match = ( stripos( $answer, $value ) !== false );
                break;
        }

        if ( $match ) {
            return array(
                'points'       => $points,
                'disqualified' => false,
                'note'         => "Bonus: {$points} Punkte",
            );
        }

        return array( 'points' => 0, 'disqualified' => false );
    }

    /**
     * Multiple Choice Regel
     */
    private function rule_multiple_choice( $rule, $answer ) {
        $scores = $rule['scores'] ?? array();
        $points = 0;

        if ( ! is_array( $answer ) ) {
            $answer = array( $answer );
        }

        foreach ( $answer as $a ) {
            $points += $scores[ $a ] ?? 0;
        }

        return array(
            'points'       => $points,
            'disqualified' => false,
            'note'         => count( $answer ) . ' Auswahl(en) = ' . $points . ' Punkte',
        );
    }

    /**
     * Bestimmt die Qualifikation basierend auf Score
     */
    private function determine_qualification( $score, $thresholds, $disqualified ) {
        if ( $disqualified ) {
            return 'disqualified';
        }

        if ( $score >= $thresholds['hot'] ) {
            return 'hot';
        }

        if ( $score >= $thresholds['warm'] ) {
            return 'warm';
        }

        if ( $score >= $thresholds['cold'] ) {
            return 'cold';
        }

        return 'cold';
    }

    /**
     * Erstellt Standard-Scoring-Regeln für einen Funnel
     */
    public function create_default_rules() {
        return array(
            'max_score' => 100,
            'qualification_thresholds' => array(
                'hot'  => 80,
                'warm' => 50,
                'cold' => 20,
            ),
            'rules' => array(),
        );
    }

    /**
     * Validiert Scoring-Regeln
     */
    public function validate_rules( $rules ) {
        $errors = array();

        if ( ! isset( $rules['max_score'] ) || $rules['max_score'] <= 0 ) {
            $errors[] = 'Max Score muss größer als 0 sein.';
        }

        if ( ! isset( $rules['qualification_thresholds'] ) ) {
            $errors[] = 'Qualifikations-Schwellwerte fehlen.';
        } else {
            $t = $rules['qualification_thresholds'];
            if ( ! isset( $t['hot'] ) || ! isset( $t['warm'] ) || ! isset( $t['cold'] ) ) {
                $errors[] = 'Alle Schwellwerte (hot, warm, cold) müssen definiert sein.';
            }
            if ( isset( $t['hot'] ) && isset( $t['warm'] ) && $t['hot'] <= $t['warm'] ) {
                $errors[] = 'Hot-Schwellwert muss größer als Warm sein.';
            }
            if ( isset( $t['warm'] ) && isset( $t['cold'] ) && $t['warm'] <= $t['cold'] ) {
                $errors[] = 'Warm-Schwellwert muss größer als Cold sein.';
            }
        }

        return empty( $errors ) ? true : $errors;
    }
}
