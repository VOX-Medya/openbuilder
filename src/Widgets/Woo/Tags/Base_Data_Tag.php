<?php
/**
 * Base of the WooCommerce data tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Tags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data tag with a product picker.
 */
abstract class Base_Data_Tag extends \Elementor\Core\DynamicTags\Data_Tag {

	use Tag_Product_Control;

	/**
	 * Product picker only.
	 */
	protected function register_controls() {
		$this->add_product_id_control();
	}
}
