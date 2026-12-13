<?php
/**
 * Product search theme condition.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Conditions;

use OpenBuilder\ThemeBuilder\Conditions\Condition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product search.
 */
class Product_Search extends Condition {

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'archive';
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
		return 'product_search';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Search Results', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		return Woocommerce::is_product_search();
	}
}
