<?php
/**
 * Error 404 template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Error 404 template.
 */
class Error_404 extends Single_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'error-404';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Error 404', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Error 404', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_sub_type() {
		return 'not_found404';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_options() {
		return array( 'page/404' => __( '404', 'openbuilder' ) );
	}
}
