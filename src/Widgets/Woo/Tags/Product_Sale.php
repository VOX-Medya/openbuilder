<?php
/**
 * Product Sale dynamic tag.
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
 * Product Sale.
 */
class Product_Sale extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-sale-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Sale', 'openbuilder' );
	}

	/**
	 * Text and product.
	 */
	protected function register_controls() {
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'openbuilder' ),
				'type'    => Controls_Manager::TEXT,
				'default' => \OpenBuilder\Widgets\Creative\Controls::default_text( 'Sale!' ),
			)
		);
		$this->add_product_id_control();
	}

	/**
	 * Prints the text when the product is on sale.
	 */
	public function render() {
		$settings = $this->get_settings_for_display();
		$product  = $this->get_product( $settings['product_id'] );
		if ( $product && $product->is_on_sale() ) {
			echo wp_kses_post( $settings['text'] );
		}
	}
}
