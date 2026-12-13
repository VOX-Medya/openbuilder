<?php
/**
 * Base of the WooCommerce text tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Tags;

use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text tag with a product picker.
 */
abstract class Base_Tag extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	use Tag_Product_Control;

	/**
	 * Tag categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * Product picker only.
	 */
	protected function register_controls() {
		$this->add_product_id_control();
	}
}
