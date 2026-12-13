<?php
/**
 * Product content widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The product's own content.
 */
class Product_Content extends \OpenBuilder\ThemeBuilder\Widgets\Post_Content {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-content';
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
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'woocommerce-elements' );
	}

	/**
	 * Widget group.
	 *
	 * @return string
	 */
	public function get_group_name() {
		return 'woocommerce';
	}

	/**
	 * Shown in the panel.
	 *
	 * @return bool
	 */
	public function show_in_panel() {
		return true;
	}

	/**
	 * Controls from the spec file.
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( $this->get_name() ) );
	}
}
