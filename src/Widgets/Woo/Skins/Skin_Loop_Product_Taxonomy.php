<?php
/**
 * Product taxonomy skin of the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Skins;

use OpenBuilder\Widgets\Loop\Skins\Skin_Loop_Taxonomy_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists product categories or tags with a loop item template.
 */
class Skin_Loop_Product_Taxonomy extends Skin_Loop_Taxonomy_Base {

	/**
	 * Post type of the listed terms.
	 *
	 * @var string
	 */
	protected $post_type = 'product';

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'product_taxonomy';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Product taxonomy', 'openbuilder' );
	}

	/**
	 * Store markup expects the `woocommerce` class.
	 */
	public function render() {
		$this->parent->add_render_attribute( '_wrapper', 'class', 'woocommerce' );
		parent::render();
	}

	/**
	 * Product categories by default.
	 *
	 * @return string
	 */
	protected function get_default_source_option() {
		return 'product_cat';
	}
}
