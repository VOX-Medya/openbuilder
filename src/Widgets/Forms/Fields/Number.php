<?php
/**
 * Number field.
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
 * `number` input with optional bounds.
 */
class Number extends Field_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'number';
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$key = 'input' . $index;
		$form->add_render_attribute( $key, 'class', 'elementor-field-textual' );
		foreach ( array( 'min' => 'field_min', 'max' => 'field_max' ) as $attribute => $setting ) {
			if ( isset( $item[ $setting ] ) ) {
				$form->add_render_attribute( $key, $attribute, esc_attr( $item[ $setting ] ) );
			}
		}
		echo "\t\t\t<input " . $form->get_render_attribute_string( $key ) . " >\n\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * {@inheritdoc}
	 */
	public function validation( $field, Form_Record $record, Ajax_Handler $handler ) {
		$value = (int) $field['value'];
		if ( ! empty( $field['field_max'] ) && $field['field_max'] < $value ) {
			/* translators: %s: maximum value. */
			$handler->add_error( $field['id'], sprintf( esc_html__( 'The value must be %s or less.', 'openbuilder' ), $field['field_max'] ) );
		}
		if ( ! empty( $field['field_min'] ) && $field['field_min'] > $value ) {
			/* translators: %s: minimum value. */
			$handler->add_error( $field['id'], sprintf( esc_html__( 'The value must be %s or more.', 'openbuilder' ), $field['field_min'] ) );
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function sanitize_field( $value, $field ) {
		return intval( $value );
	}
}
