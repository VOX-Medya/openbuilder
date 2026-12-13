<?php
/**
 * Footer template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints in the footer location.
 */
class Footer extends Header_Footer_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties             = parent::get_properties();
		$properties['location'] = 'footer';
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'footer';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Footer', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Footers', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_wrapping_html_tag() {
		return 'footer';
	}
}
