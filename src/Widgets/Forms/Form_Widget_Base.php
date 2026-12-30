<?php
/**
 * Shared field markup for the form widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Icons_Manager;
use Elementor\Utils;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the HTML of the built-in field types. Field markup and class names
 * are the ones saved pages and the front end scripts expect.
 */
abstract class Form_Widget_Base extends Widget_Base {

	/**
	 * Button sizes offered in the editor.
	 *
	 * @return array
	 */
	public static function get_button_sizes() {
		return array(
			'xs' => esc_html__( 'Extra small', 'openbuilder' ),
			'sm' => esc_html__( 'Small', 'openbuilder' ),
			'md' => esc_html__( 'Medium', 'openbuilder' ),
			'lg' => esc_html__( 'Large', 'openbuilder' ),
			'xl' => esc_html__( 'Extra large', 'openbuilder' ),
		);
	}

	/**
	 * `name` attribute of a field.
	 *
	 * @param array $item Field.
	 * @return string
	 */
	public function get_attribute_name( $item ) {
		return 'form_fields[' . $item['custom_id'] . ']';
	}

	/**
	 * `id` attribute of a field.
	 *
	 * @param array $item Field.
	 * @return string
	 */
	public function get_attribute_id( $item ) {
		return 'form-field-' . esc_attr( $item['custom_id'] );
	}

	/**
	 * Splits a field's option list into lines.
	 *
	 * @param string $options Raw options.
	 * @return array
	 */
	protected static function split_options( $options ) {
		return preg_split( "/\\r\\n|\\r|\\n/", (string) $options );
	}

	/**
	 * Label and value of one option line ("Label|value" or "Label").
	 *
	 * @param string $option Option line.
	 * @return array Label, value.
	 */
	protected static function parse_option( $option ) {
		if ( false !== strpos( $option, '|' ) ) {
			$parts = explode( '|', $option );
			return array( $parts[0], $parts[1] );
		}
		return array( $option, $option );
	}

	/**
	 * Textarea field.
	 *
	 * @param array $item  Field.
	 * @param int   $index Field index.
	 * @return string
	 */
	protected function make_textarea_field( $item, $index ) {
		$key = 'textarea' . $index;
		$this->add_render_attribute(
			$key,
			array(
				'class' => array( 'elementor-field-textual', 'elementor-field', esc_attr( $item['css_classes'] ), 'elementor-size-' . $item['input_size'] ),
				'name'  => $this->get_attribute_name( $item ),
				'id'    => $this->get_attribute_id( $item ),
				'rows'  => $item['rows'],
			)
		);

		if ( $item['placeholder'] ) {
			$this->add_render_attribute( $key, 'placeholder', $item['placeholder'] );
		}

		if ( $item['required'] ) {
			$this->add_render_attribute( $key, 'required', 'required' );
		}

		$value = empty( $item['field_value'] ) ? '' : $item['field_value'];

		return '<textarea ' . $this->get_render_attribute_string( $key ) . '>' . esc_textarea( $value ) . '</textarea>';
	}

	/**
	 * Select field.
	 *
	 * @param array $item  Field.
	 * @param int   $index Field index.
	 * @return string
	 */
	protected function make_select_field( $item, $index ) {
		$wrapper = 'select-wrapper' . $index;
		$select  = 'select' . $index;
		$this->add_render_attribute(
			array(
				$wrapper => array(
					'class' => array( 'elementor-field', 'elementor-select-wrapper', 'remove-before', esc_attr( $item['css_classes'] ) ),
				),
				$select  => array(
					'name'  => $this->get_attribute_name( $item ) . ( ! empty( $item['allow_multiple'] ) ? '[]' : '' ),
					'id'    => $this->get_attribute_id( $item ),
					'class' => array( 'elementor-field-textual', 'elementor-size-' . $item['input_size'] ),
				),
			)
		);

		if ( $item['required'] ) {
			$this->add_render_attribute( $select, 'required', 'required' );
		}

		if ( $item['allow_multiple'] ) {
			$this->add_render_attribute( $select, 'multiple' );
			if ( ! empty( $item['select_size'] ) ) {
				$this->add_render_attribute( $select, 'size', $item['select_size'] );
			}
		}

		$options  = self::split_options( $item['field_options'] );
		$selected = empty( $item['field_value'] ) ? array() : explode( ',', $item['field_value'] );

		ob_start();
		echo "\n\t\t<div " . $this->get_render_attribute_string( $wrapper ) . ">\n\t\t\t<div class=\"select-caret-down-wrapper\">\n\t\t\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( ! $item['allow_multiple'] ) {
			Icons_Manager::render_icon(
				array(
					'library'  => 'eicons',
					'value'    => 'eicon-caret-down',
					'position' => 'right',
				),
				array( 'aria-hidden' => 'true' )
			);
		}
		echo "\t\t\t</div>\n\t\t\t<select " . $this->get_render_attribute_string( $select ) . ">\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( $options as $key => $option ) {
			$option_key            = esc_attr( $item['custom_id'] . $key );
			list( $label, $value ) = self::parse_option( $option );
			$value                 = esc_attr( $value );

			$this->add_render_attribute( $option_key, 'value', $value );
			if ( $selected && in_array( $value, $selected ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- loose match like the saved behaviour.
				$this->add_render_attribute( $option_key, 'selected', 'selected' );
			}
			echo "\t\t\t\t\t<option " . $this->get_render_attribute_string( $option_key ) . '>' . esc_html( $label ) . "</option>\n\t\t\t\t"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo "\t\t\t</select>\n\t\t</div>\n\t\t";

		return ob_get_clean();
	}

	/**
	 * Radio or checkbox group.
	 *
	 * @param array  $item  Field.
	 * @param int    $index Field index.
	 * @param string $type  `radio` or `checkbox`.
	 * @return string
	 */
	protected function make_radio_checkbox_field( $item, $index, $type ) {
		$options = self::split_options( $item['field_options'] );
		$html    = '<div class="elementor-field-subgroup ' . esc_attr( $item['css_classes'] ) . ' ' . esc_attr( $item['inline_list'] ) . '">';
		$count   = count( $options );

		foreach ( $options as $key => $option ) {
			$element_key           = esc_attr( $item['custom_id'] ) . $key;
			$html_id               = $this->get_attribute_id( $item ) . '-' . $key;
			list( $label, $value ) = self::parse_option( $option );

			$this->add_render_attribute(
				$element_key,
				array(
					'type'  => $type,
					'value' => $value,
					'id'    => $html_id,
					'name'  => $this->get_attribute_name( $item ) . ( ( 'checkbox' === $type && $count > 1 ) ? '[]' : '' ),
				)
			);

			if ( ! empty( $item['field_value'] ) && $value === $item['field_value'] ) {
				$this->add_render_attribute( $element_key, 'checked', 'checked' );
			}

			if ( $item['required'] && 'radio' === $type ) {
				$this->add_render_attribute( $element_key, 'required', 'required' );
			}

			$html .= '<span class="elementor-field-option"><input ' . $this->get_render_attribute_string( $element_key ) . '> <label for="' . esc_attr( $html_id ) . '">' . wp_kses_post( $label ) . '</label></span>';
		}

		return $html . '</div>';
	}

	/**
	 * Wrapper, input and label attributes of one field.
	 *
	 * @param int   $index    Field index.
	 * @param array $settings Widget settings.
	 * @param array $item     Field.
	 */
	protected function form_fields_render_attributes( $index, $settings, $item ) {
		$id = $this->get_attribute_id( $item );
		$this->add_render_attribute(
			array(
				'field-group' . $index => array(
					'class' => array( 'elementor-field-type-' . $item['field_type'], 'elementor-field-group', 'elementor-column', 'elementor-field-group-' . $item['custom_id'] ),
				),
				'input' . $index       => array(
					'type'  => $item['field_type'],
					'name'  => $this->get_attribute_name( $item ),
					'id'    => $id,
					'class' => array( 'elementor-field', 'elementor-size-' . $item['input_size'], empty( $item['css_classes'] ) ? '' : esc_attr( $item['css_classes'] ) ),
				),
				'label' . $index       => array(
					'for'   => $id,
					'class' => 'elementor-field-label',
				),
			)
		);

		$width = empty( $item['width'] ) ? '100' : $item['width'];
		$this->add_render_attribute( 'field-group' . $index, 'class', 'elementor-col-' . $width );

		if ( ! empty( $item['width_tablet'] ) ) {
			$this->add_render_attribute( 'field-group' . $index, 'class', 'elementor-md-' . $item['width_tablet'] );
		}

		if ( $item['allow_multiple'] ) {
			$this->add_render_attribute( 'field-group' . $index, 'class', 'elementor-field-type-' . $item['field_type'] . '-multiple' );
		}

		if ( ! empty( $item['width_mobile'] ) ) {
			$this->add_render_attribute( 'field-group' . $index, 'class', 'elementor-sm-' . $item['width_mobile'] );
		}

		// Zero is a valid placeholder.
		if ( ! Utils::is_empty( $item['placeholder'] ) ) {
			$this->add_render_attribute( 'input' . $index, 'placeholder', $item['placeholder'] );
		}

		if ( ! empty( $item['field_value'] ) ) {
			$this->add_render_attribute( 'input' . $index, 'value', $item['field_value'] );
		}

		if ( ! $settings['show_labels'] ) {
			$this->add_render_attribute( 'label' . $index, 'class', 'elementor-screen-only' );
		}

		if ( ! empty( $item['required'] ) ) {
			$class = 'elementor-field-required';
			if ( ! empty( $settings['mark_required'] ) ) {
				$class .= ' elementor-mark-required';
			}
			$this->add_render_attribute( 'field-group' . $index, 'class', $class );
			$this->add_render_attribute( 'input' . $index, 'required', 'required' );
		}
	}

	/**
	 * No plain text export.
	 */
	public function render_plain_content() {}
}
