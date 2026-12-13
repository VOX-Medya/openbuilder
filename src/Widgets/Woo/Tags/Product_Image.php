<?php
/**
 * Product Image dynamic tag.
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
 * Product Image.
 */
class Product_Image extends Base_Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-image-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Image', 'openbuilder' );
	}

	/**
	 * Tag categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * Featured image of the product.
	 *
	 * @param array $options Options.
	 * @return array
	 */
	public function get_value( array $options = array() ) {
		$product = $this->get_product( $this->get_settings( 'product_id' ) );
		$image   = $product ? $product->get_image_id() : 0;
		if ( ! $image ) {
			return array();
		}
		$src = wp_get_attachment_image_src( $image, 'full' );
		return array(
			'id'  => $image,
			'url' => $src[0],
		);
	}
}
