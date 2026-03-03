<?php
/**
 * Question Partial
 *
 * @var object $question
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$question_id = $question->id;
$field_name = "answers[{$question_id}]";
$is_required = $question->is_required;
$options = $question->options ?? array();
?>

<div class="es-question" data-question-id="<?php echo esc_attr( $question_id ); ?>">
    <div class="es-question-text">
        <?php echo esc_html( $question->question_text ); ?>
        <?php if ( $is_required ) : ?>
            <span class="es-required">*</span>
        <?php endif; ?>
    </div>

    <?php switch ( $question->question_type ) :
        case 'single_choice': ?>
            <div class="es-options">
                <?php foreach ( $options as $index => $option ) : ?>
                    <div class="es-option">
                        <input
                            type="radio"
                            name="<?php echo esc_attr( $field_name ); ?>"
                            id="q<?php echo esc_attr( $question_id ); ?>_<?php echo esc_attr( $index ); ?>"
                            value="<?php echo esc_attr( $option['value'] ?? $option ); ?>"
                            <?php echo $is_required ? 'required' : ''; ?>
                        >
                        <label for="q<?php echo esc_attr( $question_id ); ?>_<?php echo esc_attr( $index ); ?>">
                            <span class="es-option-icon"></span>
                            <?php echo esc_html( $option['label'] ?? $option ); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php break;

        case 'multiple_choice': ?>
            <div class="es-options">
                <?php foreach ( $options as $index => $option ) : ?>
                    <div class="es-option es-checkbox">
                        <input
                            type="checkbox"
                            name="<?php echo esc_attr( $field_name ); ?>[]"
                            id="q<?php echo esc_attr( $question_id ); ?>_<?php echo esc_attr( $index ); ?>"
                            value="<?php echo esc_attr( $option['value'] ?? $option ); ?>"
                        >
                        <label for="q<?php echo esc_attr( $question_id ); ?>_<?php echo esc_attr( $index ); ?>">
                            <span class="es-option-icon"></span>
                            <?php echo esc_html( $option['label'] ?? $option ); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php break;

        case 'text': ?>
            <input
                type="text"
                name="<?php echo esc_attr( $field_name ); ?>"
                class="es-input"
                placeholder="Ihre Antwort..."
                <?php echo $is_required ? 'required' : ''; ?>
            >
            <?php break;

        case 'number': ?>
            <input
                type="number"
                name="<?php echo esc_attr( $field_name ); ?>"
                class="es-input"
                placeholder="0"
                min="0"
                <?php echo $is_required ? 'required' : ''; ?>
            >
            <?php break;

        case 'email': ?>
            <input
                type="email"
                name="<?php echo esc_attr( $field_name ); ?>"
                class="es-input"
                placeholder="ihre@email.de"
                <?php echo $is_required ? 'required' : ''; ?>
            >
            <?php break;

        case 'phone': ?>
            <input
                type="tel"
                name="<?php echo esc_attr( $field_name ); ?>"
                class="es-input"
                placeholder="+49 123 456789"
                <?php echo $is_required ? 'required' : ''; ?>
            >
            <?php break;

        case 'date': ?>
            <input
                type="date"
                name="<?php echo esc_attr( $field_name ); ?>"
                class="es-input"
                <?php echo $is_required ? 'required' : ''; ?>
            >
            <?php break;

        case 'file': ?>
            <input
                type="file"
                name="<?php echo esc_attr( $field_name ); ?>"
                class="es-input"
                accept=".pdf,.doc,.docx"
                <?php echo $is_required ? 'required' : ''; ?>
            >
            <p class="es-hint" style="font-size: 0.75rem; color: #64748b; margin-top: 5px;">
                Erlaubte Formate: PDF, DOC, DOCX (max. 5MB)
            </p>
            <?php break;

        default: ?>
            <textarea
                name="<?php echo esc_attr( $field_name ); ?>"
                class="es-input es-textarea"
                placeholder="Ihre Antwort..."
                <?php echo $is_required ? 'required' : ''; ?>
            ></textarea>
    <?php endswitch; ?>
</div>
