<?php
/**
 * Single Post template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single Post template.
 */
class Single_Post extends Single_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'single-post';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Single Post', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Single Posts', 'openbuilder' );
	}
}
