<?php
/**
 * Single template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single template.
 */
class Single extends Single_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'single';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Single', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Singles', 'openbuilder' );
	}
}
