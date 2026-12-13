<?php
/**
 * Related products widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Products related to the current product.
 */
class Product_Related extends Products_Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-related';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Related', 'openbuilder' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-products' );
	}

	/**
	 * Prints the related products section.
	 */
	protected function render() {
		global $product;
		$product = $this->get_product(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.
		if ( ! $product ) {
			return;
		}

		$settings = $this->get_settings_for_display();
		$this->start_button_alignment( $settings );

		$args = array(
			'posts_per_page' => ! empty( $settings['posts_per_page'] ) ? $settings['posts_per_page'] : 4,
			'columns'        => ! empty( $settings['columns'] ) ? $settings['columns'] : 4,
			'orderby'        => $settings['orderby'],
			'order'          => $settings['order'],
		);
		$args = array_map( 'sanitize_text_field', $args );

		$related = array_filter( array_map( 'wc_get_product', wc_get_related_products( $product->get_id(), $args['posts_per_page'], $product->get_upsell_ids() ) ), 'wc_products_array_filter_visible' );

		$args['related_products'] = wc_products_array_orderby( $related, $args['orderby'], $args['order'] );

		ob_start();
		wc_get_template( 'single-product/related.php', $args );
		$html = ob_get_clean();

		if ( $html ) {
			echo self::grid( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup.
		}

		$this->end_button_alignment();
	}
}
