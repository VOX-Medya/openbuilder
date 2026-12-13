<?php
/**
 * Phone field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `tel` input limited to phone characters.
 */
class Tel extends Field_Base {

	const PATTERN = '[0-9()#&+*-=.]+';

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'tel';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$key = 'input' . $index;
		$form->add_render_attribute( $key, 'class', 'elementor-field-textual' );
		$form->add_render_attribute( $key, 'pattern', self::PATTERN );
		$form->add_render_attribute( $key, 'title', esc_html__( 'Only numbers and phone characters (#, -, *, etc) are accepted.', 'openbuilder' ) );
		echo "\t\t<input size=\"1\" " . $form->get_render_attribute_string( $key ) . ">\n\n\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * {@inheritdoc}
	 */
	public function validation( $field, Form_Record $record, Ajax_Handler $handler ) {
		if ( empty( $field['value'] ) ) {
			return;
		}
		if ( 1 !== preg_match( '/^' . self::PATTERN . '$/', $field['value'] ) ) {
			$handler->add_error( $field['id'], esc_html__( 'Only numbers and phone characters (#, -, *, etc) are accepted.', 'openbuilder' ) );
		}
	}
}
