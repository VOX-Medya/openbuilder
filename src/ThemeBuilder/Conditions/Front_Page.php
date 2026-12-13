<?php
/**
 * Display condition.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Conditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The front page.
 */
class Front_Page extends Condition {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'singular';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_priority() {
		return 30;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'front_page';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Front Page', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		unset( $args );
		return is_front_page();
	}
}
