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
		foreach ( array(
			'min' => 'field_min',
			'max' => 'field_max',
		) as $attribute => $setting ) {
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
		// A blank optional number has nothing to range-check (a blank required one fails the required check).
		if ( '' === (string) $field['value'] || ! is_numeric( $field['value'] ) ) {
			return;
		}
		$value = $field['value'] + 0;
		if ( isset( $field['field_max'] ) && is_numeric( $field['field_max'] ) && $field['field_max'] < $value ) {
			/* translators: %s: maximum value. */
			$handler->add_error( $field['id'], sprintf( esc_html__( 'The value must be %s or less.', 'openbuilder' ), $field['field_max'] ) );
		}
		if ( isset( $field['field_min'] ) && is_numeric( $field['field_min'] ) && $field['field_min'] > $value ) {
			/* translators: %s: minimum value. */
			$handler->add_error( $field['id'], sprintf( esc_html__( 'The value must be %s or more.', 'openbuilder' ), $field['field_min'] ) );
		}
	}

	/**
	 * Keeps what was typed when it is a number (blank stays blank, decimals are not cut); anything else is dropped.
	 *
	 * {@inheritdoc}
	 *
	 * @param mixed $value Value.
	 * @param mixed $field Field.
	 * @return mixed
	 */
	public function sanitize_field( $value, $field ) {
		$value = is_string( $value ) ? trim( $value ) : $value;
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			return '';
		}
		return (string) ( $value + 0 );
	}
}
