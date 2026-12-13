<?php
/**
 * Product Short Description dynamic tag.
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
 * Product Short Description.
 */
class Product_Short_Description extends Base_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-short-description-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Short Description', 'openbuilder' );
	}

	/**
	 * Prints the short description.
	 */
	public function render() {
		$product = $this->get_product( $this->get_settings( 'product_id' ) );
		if ( $product ) {
			echo wp_kses_post( $product->get_short_description() );
		}
	}
}
