<?php
/**
 * Product data tabs widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Description, additional information and reviews tabs.
 */
class Product_Data_Tabs extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-data-tabs';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Data Tabs', 'openbuilder' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-product-data-tabs' );
	}

	/**
	 * Prints the tabs template.
	 */
	protected function render() {
		global $product;
		$product = $this->get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		if ( ! $product ) {
			return;
		}

		setup_postdata( $product->get_id() );
		wc_get_template( 'single-product/tabs/tabs.php' );

		if ( wp_doing_ajax() ) {
			// Widget re-rendered in the editor: start the store's tab script again.
			echo "<script>jQuery( '.wc-tabs-wrapper, .woocommerce-tabs, #rating' ).trigger( 'init' );</script>";
		}
	}
}
