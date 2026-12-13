<?php
/**
 * Header template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints in the header location.
 */
class Header extends Header_Footer_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                     = parent::get_properties();
		$properties['location']         = 'header';
		$properties['support_lazyload'] = false;
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'header';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Header', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Headers', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_wrapping_html_tag() {
		return 'header';
	}
}
