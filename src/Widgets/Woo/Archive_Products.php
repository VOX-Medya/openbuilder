<?php
/**
 * Archive products widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Products of the current shop or product taxonomy page.
 */
class Archive_Products extends Products {

	/**
	 * Drops the inner wrapper with optimized markup.
	 *
	 * @var bool
	 */
	protected $keeps_inner_wrapper = false;

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wc-archive-products';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Archive Products', 'openbuilder' );
	}

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'woocommerce-elements', 'theme-elements-archive' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-products', 'widget-woocommerce-products-archive' );
	}
}
