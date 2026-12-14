<?php
/**
 * Legacy checked values of atomic checkbox and radio fields.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fields saved before the "Default value" switch existed keep only `checked: true`.
 * On load that becomes `has-default-value: true`, so the checked state stays visible
 * and editable in the panel. Mirrors Elementor Pro's Legacy_Default_Value_Normalizer.
 */
class Legacy_Defaults {

	const WIDGET_TYPES = array( 'e-form-checkbox', 'e-form-radio-button' );

	/**
	 * Normalizes the elements of a document.
	 *
	 * @param mixed $data Document elements (filter `elementor/document/load/data`).
	 * @return mixed
	 */
	public static function normalize( $data ) {
		if ( ! is_array( $data ) || ! class_exists( '\Elementor\Plugin' ) || empty( Plugin::$instance->db ) ) {
			return $data;
		}
		return Plugin::$instance->db->iterate_data( $data, array( self::class, 'normalize_element' ) );
	}

	/**
	 * Normalizes one element.
	 *
	 * @param mixed $element Element data.
	 * @return mixed
	 */
	public static function normalize_element( $element ) {
		if ( ! is_array( $element ) || ! isset( $element['widgetType'] ) || ! in_array( $element['widgetType'], self::WIDGET_TYPES, true ) ) {
			return $element;
		}
		$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
		if ( isset( $settings[ Field_Element::DEFAULT_TOGGLE ] ) ) {
			return $element;
		}
		if ( true !== self::extract_checked( $settings ) ) {
			return $element;
		}
		$element['settings'][ Field_Element::DEFAULT_TOGGLE ] = Boolean_Prop_Type::generate( true );
		return $element;
	}

	/**
	 * The saved `checked` value, also when the prop is an overridable component prop.
	 *
	 * @param array $settings Element settings.
	 * @return mixed
	 */
	private static function extract_checked( array $settings ) {
		$checked = isset( $settings['checked'] ) ? $settings['checked'] : null;
		if ( is_array( $checked ) && isset( $checked['$$type'] ) && 'overridable' === $checked['$$type'] ) {
			$checked = isset( $checked['value']['origin_value'] ) ? $checked['value']['origin_value'] : null;
		}
		return is_array( $checked ) && array_key_exists( 'value', $checked ) ? $checked['value'] : null;
	}
}
