<?php
/**
 * Date field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date input; the front end adds a flatpickr calendar unless native is on.
 */
class Date extends Field_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'date';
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
		$form->add_render_attribute( $key, 'class', 'elementor-field-textual elementor-date-field' );
		$form->add_render_attribute( $key, 'pattern', '[0-9]{4}-[0-9]{2}-[0-9]{2}' );
		if ( isset( $item['use_native_date'] ) && 'yes' === $item['use_native_date'] ) {
			$form->add_render_attribute( $key, 'class', 'elementor-use-native' );
		}
		foreach ( array(
			'min' => 'min_date',
			'max' => 'max_date',
		) as $attribute => $setting ) {
			if ( ! empty( $item[ $setting ] ) ) {
				$form->add_render_attribute( $key, $attribute, esc_attr( $item[ $setting ] ) );
			}
		}
		echo "\n\t\t<input " . $form->get_render_attribute_string( $key ) . ">\n\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
