<?php
/**
 * Product categories widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Grid of product categories.
 */
class Categories extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wc-categories';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Product Categories', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-categories';
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-products', 'widget-woocommerce-categories' );
	}

	/**
	 * The store's category shortcode for the settings.
	 *
	 * @return string
	 */
	private function get_shortcode() {
		$settings = $this->get_settings();

		$atts = array(
			'number'     => $settings['number'],
			'columns'    => $settings['columns'],
			'hide_empty' => 'yes' === $settings['hide_empty'] ? 1 : 0,
			'orderby'    => $settings['orderby'],
			'order'      => $settings['order'],
		);

		if ( 'by_id' === $settings['source'] ) {
			$atts['ids'] = implode( ',', (array) $settings['categories'] );
		} elseif ( 'by_parent' === $settings['source'] ) {
			$atts['parent'] = $settings['parent'];
		} elseif ( 'current_subcategories' === $settings['source'] ) {
			$atts['parent'] = get_queried_object_id();
		}

		$this->add_render_attribute( 'shortcode', $atts );

		return sprintf( '[product_categories %s]', $this->get_render_attribute_string( 'shortcode' ) );
	}

	/**
	 * Prints the categories.
	 */
	public function render() {
		$html = do_shortcode( $this->get_shortcode() );
		if ( $html ) {
			echo str_replace( '<ul class="products', '<ul class="products elementor-grid', $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup.
		}
	}

	/**
	 * Plain content: the shortcode.
	 */
	public function render_plain_content() {
		echo wp_kses_post( $this->get_shortcode() );
	}
}
