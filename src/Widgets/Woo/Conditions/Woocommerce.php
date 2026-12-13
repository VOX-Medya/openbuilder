<?php
/**
 * Entire shop theme condition.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Conditions;

use OpenBuilder\ThemeBuilder\Conditions\Condition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entire shop.
 */
class Woocommerce extends Condition {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'woocommerce';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'woocommerce';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'WooCommerce', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_all_label() {
		return __( 'Entire Shop', 'openbuilder' );
	}

	/**
	 * Product archives and single products.
	 */
	protected function register_sub_conditions() {
		$this->add_sub_condition( new Product_Archive() );
		$this->add_sub_condition( new \OpenBuilder\ThemeBuilder\Conditions\Post( 'product' ) );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		return is_woocommerce() || self::is_product_search();
	}

	/**
	 * A search limited to products.
	 *
	 * @return bool
	 */
	public static function is_product_search() {
		return is_search() && 'product' === get_query_var( 'post_type' );
	}
}
