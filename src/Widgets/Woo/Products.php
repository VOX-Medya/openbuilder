<?php
/**
 * Products widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use OpenBuilder\Widgets\Woo\Classes\Current_Query_Renderer;
use OpenBuilder\Widgets\Woo\Classes\Linked_Products;
use OpenBuilder\Widgets\Woo\Classes\Products_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product grid from a query.
 */
class Products extends Products_Base {

	/**
	 * Keeps `.elementor-widget-container`.
	 *
	 * @var bool
	 */
	protected $keeps_inner_wrapper = true;

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-products';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Products', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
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
	 * Query object for the settings.
	 *
	 * @param array $settings Widget settings.
	 * @return \WC_Shortcode_Products
	 */
	public static function get_shortcode_object( $settings ) {
		if ( 'current_query' === $settings['query_post_type'] ) {
			return new Current_Query_Renderer( $settings, 'current_query' );
		}
		return new Products_Renderer( $settings, 'products' );
	}

	/**
	 * Products markup for the settings, or an empty string.
	 *
	 * @param array $settings Widget settings.
	 * @return string
	 */
	protected function get_products_html( $settings ) {
		switch ( $settings['query_post_type'] ) {
			case 'related_products':
				return (string) Linked_Products::related( $settings );
			case 'upsells':
				return (string) Linked_Products::upsells( $settings );
			case 'cross_sells':
				return (string) Linked_Products::cross_sells( $settings );
		}

		if ( ! isset( $GLOBALS['post'] ) ) {
			$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		return static::get_shortcode_object( $settings )->get_content();
	}

	/**
	 * Prints the products or the nothing found message.
	 */
	protected function render() {
		if ( WC()->session ) {
			wc_print_notices();
		}

		$settings = $this->get_settings_for_display();

		$this->start_button_alignment( $settings );

		$content = $this->get_products_html( $settings );
		if ( $content ) {
			echo self::grid( $content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup.
		} elseif ( $this->get_settings_for_display( 'nothing_found_message' ) ) {
			echo '<div class="elementor-nothing-found elementor-products-nothing-found">' . esc_html( $this->get_settings_for_display( 'nothing_found_message' ) ) . '</div>';
		}

		$this->end_button_alignment();
	}
}
