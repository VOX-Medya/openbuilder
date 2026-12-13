<?php
/**
 * Product Content dynamic tag.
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
 * Product Content.
 */
class Product_Content extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-content-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Content', 'openbuilder' );
	}

	/**
	 * Prints the description.
	 */
	public function render() {
		$product = $this->get_product( $this->get_settings( 'product_id' ) );
		if ( $product ) {
			echo wp_kses_post( $product->get_description() );
		}
	}
}
