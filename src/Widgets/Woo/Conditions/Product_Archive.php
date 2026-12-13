<?php
/**
 * Product archive theme condition.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Conditions;

use OpenBuilder\ThemeBuilder\Conditions\Condition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product archive.
 */
class Product_Archive extends Condition {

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
		return 'product_archive';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return __( 'Product Archive', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_all_label() {
		return __( 'All Product Archives', 'openbuilder' );
	}

	/**
	 * Shop page, product search and product taxonomies.
	 */
	protected function register_sub_conditions() {
		$this->add_sub_condition( new Shop_Page() );
		$this->add_sub_condition( new Product_Search() );

		$taxonomies = wp_filter_object_list(
			get_object_taxonomies( 'product', 'objects' ),
			array(
				'public'            => true,
				'show_in_nav_menus' => true,
			)
		);
		foreach ( $taxonomies as $taxonomy ) {
			$this->add_sub_condition( new \OpenBuilder\ThemeBuilder\Conditions\Taxonomy( $taxonomy ) );
		}
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $args Unused.
	 */
	public function check( $args ) {
		return is_shop() || is_product_taxonomy() || Woocommerce::is_product_search();
	}
}
