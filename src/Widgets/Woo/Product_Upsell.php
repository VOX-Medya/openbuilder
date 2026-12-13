<?php
/**
 * Upsells widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upsell products of the current product.
 */
class Product_Upsell extends Products_Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-product-upsell';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Upsells', 'openbuilder' );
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
	 * Prints the upsells section.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$this->start_button_alignment( $settings );

		ob_start();
		woocommerce_upsell_display(
			'-1',
			sanitize_text_field( ! empty( $settings['columns'] ) ? $settings['columns'] : 4 ),
			sanitize_text_field( ! empty( $settings['orderby'] ) ? $settings['orderby'] : 'rand' ),
			sanitize_text_field( ! empty( $settings['order'] ) ? $settings['order'] : 'desc' )
		);
		$html = ob_get_clean();

		if ( $html ) {
			echo self::grid( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup.
		}

		$this->end_button_alignment();
	}
}
