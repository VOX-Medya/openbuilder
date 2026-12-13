<?php
/**
 * Add to cart URL dynamic tag.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Link that adds a product to the cart.
 */
class Add_To_Cart_URL extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-add-to-cart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Add To Cart', 'openbuilder' );
	}

	/**
	 * Dynamic tag group.
	 *
	 * @return string
	 */
	public function get_group() {
		return 'woocommerce';
	}

	/**
	 * Tag categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * Product and quantity.
	 */
	protected function register_controls() {
		$this->add_control(
			'product_id',
			array(
				'label'        => __( 'Product', 'openbuilder' ),
				'type'         => 'query',
				'options'      => array(),
				'label_block'  => true,
				'autocomplete' => array(
					'object' => 'post',
					'query'  => array(
						'post_type' => array( 'product' ),
						'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
							array(
								'taxonomy' => 'product_type',
								'field'    => 'slug',
								'terms'    => 'simple',
							),
						),
					),
				),
			)
		);
		$this->add_control(
			'quantity',
			array(
				'label'   => __( 'Quantity', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'ai'      => array( 'active' => false ),
				'default' => 1,
			)
		);
	}

	/**
	 * The add to cart URL.
	 *
	 * @param array $options Options.
	 * @return string|null
	 */
	public function get_value( array $options = array() ) {
		$settings = $this->get_settings_for_display();

		if ( ! $settings['product_id'] ) {
			global $product;
			$product = wc_get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
			if ( empty( $product ) ) {
				return null;
			}
			$product_id = $product->get_id();
		} else {
			$product_id = absint( $settings['product_id'] );
		}

		$redirect = 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ? wc_get_cart_url() : get_permalink( $product_id );

		return home_url() . '?add-to-cart=' . $product_id . '&quantity=' . absint( $settings['quantity'] ) . '&e-redirect=' . $redirect;
	}
}
