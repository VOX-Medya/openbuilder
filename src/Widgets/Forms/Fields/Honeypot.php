<?php
/**
 * Honeypot field.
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
 * Hidden text input that people never fill; a value marks the sender as a bot.
 */
class Honeypot extends Field_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'honeypot';
	}

	/**
	 * {@inheritdoc}
	 */
	public function filter_item( $item, $index, $form ) {
		if ( 'honeypot' === $item['field_type'] ) {
			$form->set_render_attribute( 'field-group' . $index, 'class', 'elementor-field-type-text' );
			$item['field_label'] = false;
		}
		return $item;
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$key = 'input' . $index;
		$form->set_render_attribute( $key, 'type', 'text' );
		$form->add_render_attribute( $key, 'style', 'display:none !important;' );
		echo '<input size="1" ' . $form->get_render_attribute_string( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * {@inheritdoc}
	 */
	public function validate_record( Form_Record $record, Ajax_Handler $handler ) {
		foreach ( $record->get_field( array( 'type' => 'honeypot' ) ) as $field ) {
			if ( ! empty( $field['value'] ) ) {
				$handler->add_error( 'invalid_form', esc_html__( 'Invalid form.', 'openbuilder' ) );
			} else {
				// Not sent on to emails or the submissions store.
				$record->remove_field( $field['id'] );
			}
		}
	}
}
