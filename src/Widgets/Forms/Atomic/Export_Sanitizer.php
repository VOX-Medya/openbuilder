<?php
/**
 * Keeps Mailchimp credentials out of exported atomic forms.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Template file export runs the exported elements through a filter; this strips the
 * non-exportable Mailchimp settings from every atomic form in them (nested ones too).
 * Kits and cloud templates are covered by the sensitivity meta of Mailchimp_Properties.
 *
 * The strip works from the key list, so it also protects forms that were saved while
 * atomic forms were available and are exported while they are switched off. The
 * source document is never touched: the filter only receives a copy of its data.
 */
class Export_Sanitizer {

	const FORM_ELEMENT_TYPE = 'e-form';
	const EXPORT_FILTER     = 'elementor/template_library/sources/local/export/elements';

	/**
	 * Hooks the export filter. Not tied to the atomic form switch on purpose.
	 */
	public function register() {
		add_filter( self::EXPORT_FILTER, array( __CLASS__, 'sanitize_elements' ) );
	}

	/**
	 * Strips the non-exportable settings of every atomic form in an element tree.
	 *
	 * @param mixed $elements Element data.
	 * @return mixed
	 */
	public static function sanitize_elements( $elements ) {
		if ( empty( $elements ) || ! is_array( $elements ) || ! class_exists( '\\Elementor\\Plugin' ) || ! \Elementor\Plugin::$instance ) {
			return $elements;
		}
		return \Elementor\Plugin::$instance->db->iterate_data( $elements, array( __CLASS__, 'sanitize_form_element' ) );
	}

	/**
	 * Strips the settings of one element when it is an atomic form.
	 *
	 * @param array $element Element data.
	 * @return array
	 */
	public static function sanitize_form_element( $element ) {
		if ( ! is_array( $element ) || ! self::is_form( $element ) ) {
			return $element;
		}
		if ( ! isset( $element['settings'] ) || ! is_array( $element['settings'] ) ) {
			return $element;
		}
		foreach ( Mailchimp_Properties::non_exportable_keys() as $key ) {
			unset( $element['settings'][ $key ] );
		}
		$form = '\\Elementor\\Modules\\AtomicWidgets\\Elements\\Atomic_Form\\Atomic_Form';
		$meta = '\\Elementor\\Modules\\AtomicWidgets\\PropTypes\\Prop_Sensitivity';
		if ( class_exists( $form ) && class_exists( $meta ) ) {
			$element['settings'] = $meta::strip_non_exportable_settings( $element['settings'], $form::get_props_schema() );
		}
		return $element;
	}

	/**
	 * Whether the element is an atomic form (stored as an element, or as a widget by older data).
	 *
	 * @param array $element Element data.
	 * @return bool
	 */
	private static function is_form( array $element ) {
		return ( isset( $element['elType'] ) && self::FORM_ELEMENT_TYPE === $element['elType'] )
			|| ( isset( $element['widgetType'] ) && self::FORM_ELEMENT_TYPE === $element['widgetType'] );
	}
}
