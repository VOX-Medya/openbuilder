<?php
/**
 * Shop page theme condition.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Conditions;

use OpenBuilder\ThemeBuilder\Conditions\Condition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shop page.
 */
class Shop_Page extends Condition {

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
		return 40;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'shop_page';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Shop Page', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		return is_shop();
	}
}
