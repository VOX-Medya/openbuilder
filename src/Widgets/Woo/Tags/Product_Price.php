<?php
/**
 * Product Price dynamic tag.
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
 * Product Price.
 */
class Product_Price extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-price-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Price', 'openbuilder' );
	}

	/**
	 * Format and product.
	 */
	protected function register_controls() {
		$this->add_control(
			'format',
			array(
				'label'   => __( 'Format', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'both'     => __( 'Both', 'openbuilder' ),
					'original' => __( 'Original', 'openbuilder' ),
					'sale'     => __( 'Sale', 'openbuilder' ),
				),
				'default' => 'both',
			)
		);
		$this->add_product_id_control();
	}

	/**
	 * Prints the price.
	 */
	public function render() {
		$settings = $this->get_settings();
		$product  = $this->get_product( $settings['product_id'] );
		if ( ! $product ) {
			return;
		}
		$value = '';
		if ( 'both' === $settings['format'] ) {
			$value = $product->get_price_html();
		} elseif ( 'original' === $settings['format'] ) {
			$value = wc_price( $product->get_regular_price() ) . $product->get_price_suffix();
		} elseif ( $product->is_on_sale() ) {
			// The sale format shows the sale price only while the product is on sale.
			$value = wc_price( $product->get_sale_price() ) . $product->get_price_suffix();
		}
		echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store price markup.
	}
}
