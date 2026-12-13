<?php
/**
 * Product Gallery dynamic tag.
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
 * Product Gallery.
 */
class Product_Gallery extends Base_Data_Tag {

	/**
	 * Tag name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-gallery-tag';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Gallery', 'openbuilder' );
	}

	/**
	 * Tag categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( TagsModule::GALLERY_CATEGORY );
	}

	/**
	 * No product picker on this tag.
	 */
	protected function register_controls() {}

	/**
	 * Gallery images of the product.
	 *
	 * @param array $options Options.
	 * @return array
	 */
	public function get_value( array $options = array() ) {
		$product = $this->get_product( $this->get_settings( 'product_id' ) );
		if ( ! $product ) {
			return array();
		}
		$value = array();
		foreach ( $product->get_gallery_image_ids() as $id ) {
			$value[] = array( 'id' => $id );
		}
		return $value;
	}
}
