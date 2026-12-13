<?php
/**
 * Product Title dynamic tag.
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
 * Product Title.
 */
class Product_Title extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-title-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Title', 'openbuilder' );
	}

	/**
	 * Prints the title.
	 */
	public function render() {
		$product = $this->get_product( $this->get_settings( 'product_id' ) );
		if ( ! $product ) {
			return;
		}
		echo wp_kses_post( 'variation' === $product->get_type() ? $product->get_name() : get_the_title( $product->get_id() ) );
	}
}
