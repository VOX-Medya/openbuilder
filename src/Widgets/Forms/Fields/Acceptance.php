<?php
/**
 * Acceptance field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single checkbox with an agreement text.
 */
class Acceptance extends Field_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'acceptance';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$key   = 'input' . $index;
		$label = '';
		$form->add_render_attribute( $key, 'class', 'elementor-acceptance-field' );
		$form->add_render_attribute( $key, 'type', 'checkbox', true );

		if ( ! empty( $item['acceptance_text'] ) ) {
			$label = '<label for="' . esc_attr( $form->get_attribute_id( $item ) ) . '">' . wp_kses_post( $item['acceptance_text'] ) . '</label>';
		}
		if ( ! empty( $item['checked_by_default'] ) ) {
			$form->add_render_attribute( $key, 'checked', 'checked' );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Input attributes and the label's for attribute are escaped, and the label text is filtered.
		echo "\t\t<div class=\"elementor-field-subgroup\">\n\t\t\t<span class=\"elementor-field-option\">\n\t\t\t\t<input " . $form->get_render_attribute_string( $key ) . ">\n\t\t\t\t" . $label . "\t\t\t</span>\n\t\t</div>\n\t\t";
	}
}
