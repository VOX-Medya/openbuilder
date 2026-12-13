<?php
/**
 * Single Page template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single Page template.
 */
class Single_Page extends Single_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'single-page';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Single Page', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Single Pages', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_sub_type() {
		return 'page';
	}
}
