<?php
/**
 * Time field.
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
 * Time input (HH:MM).
 */
class Time extends Field_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'time';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'flatpickr' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_style_depends() {
		return array( 'flatpickr' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$key = 'input' . $index;
		$form->add_render_attribute( $key, 'class', 'elementor-field-textual elementor-time-field' );
		if ( isset( $item['use_native_time'] ) && 'yes' === $item['use_native_time'] ) {
			$form->add_render_attribute( $key, 'class', 'elementor-use-native' );
		}
		echo "\t\t<input " . $form->get_render_attribute_string( $key ) . ">\n\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * {@inheritdoc}
	 */
	public function validation( $field, Form_Record $record, Ajax_Handler $handler ) {
		if ( empty( $field['value'] ) ) {
			return;
		}
		if ( 1 !== preg_match( '/^(([0-1][0-9])|(2[0-3])):[0-5][0-9]$/', $field['value'] ) ) {
			$handler->add_error( $field['id'], esc_html__( 'Use the HH:MM format.', 'openbuilder' ) );
		}
	}
}
