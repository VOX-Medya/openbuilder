<?php
/**
 * Product Stock dynamic tag.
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
 * Product Stock.
 */
class Product_Stock extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-stock-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Stock', 'openbuilder' );
	}

	/**
	 * Text switch and product.
	 */
	protected function register_controls() {
		$this->add_control(
			'show_text',
			array(
				'label'     => __( 'Show Text', 'openbuilder' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_on'  => __( 'Show', 'openbuilder' ),
				'label_off' => __( 'Hide', 'openbuilder' ),
			)
		);
		$this->add_product_id_control();
	}

	/**
	 * Prints the stock text or the quantity.
	 */
	public function render() {
		$settings = $this->get_settings_for_display();
		$product  = $this->get_product( $settings['product_id'] );
		if ( ! $product ) {
			return;
		}
		if ( 'yes' === $settings['show_text'] ) {
			echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup.
		} else {
			echo (int) $product->get_stock_quantity();
		}
	}
}
