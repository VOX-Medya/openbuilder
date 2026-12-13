<?php
/**
 * Older archive products widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kept so older pages render; hidden from the panel.
 */
class Archive_Products_Deprecated extends Products {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-archive-products';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Archive Products (old)', 'openbuilder' );
	}

	/**
	 * Hidden from the panel.
	 *
	 * @return bool
	 */
	public function show_in_panel() {
		return false;
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-products', 'widget-woocommerce-products-archive' );
	}

	/**
	 * Nothing found message inside the store's loop.
	 */
	public function render_no_results() {
		echo '<div class="elementor-nothing-found elementor-products-nothing-found">' . esc_html( $this->get_settings( 'nothing_found_message' ) ) . '</div>';
	}

	/**
	 * Prints the products.
	 */
	protected function render() {
		add_action( 'woocommerce_shortcode_products_loop_no_results', array( $this, 'render_no_results' ) );
		parent::render();
	}
}
