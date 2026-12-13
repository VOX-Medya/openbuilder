<?php
/**
 * Store pages widget (older).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints a store page shortcode: product page, cart, checkout or order tracking.
 */
class Elements extends Base {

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
		return 'wc-elements';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'WooCommerce Pages', 'openbuilder' );
	}

	/**
	 * The chosen product is site specific.
	 *
	 * @param array $element Element data.
	 * @return array
	 */
	public function on_export( $element ) {
		unset( $element['settings']['product_id'] );
		return $element;
	}

	/**
	 * Shortcode for the settings.
	 *
	 * @return string
	 */
	private function get_shortcode() {
		$settings = $this->get_settings();

		if ( '' === $settings['element'] ) {
			return '';
		}

		if ( 'product_page' === $settings['element'] ) {
			$product = false;
			if ( ! empty( $settings['product_id'] ) ) {
				$post    = get_post( $settings['product_id'] );
				$product = ! empty( $post ) && in_array( $post->post_type, array( 'product', 'product_variation' ), true ) ? wc_setup_product_data( $post ) : false;
			}
			if ( empty( $product ) && current_user_can( 'manage_options' ) ) {
				return esc_html__( 'Please set a valid product', 'openbuilder' );
			}
			$this->add_render_attribute( 'shortcode', 'id', $settings['product_id'] );
		}

		return sprintf( '[%s %s]', esc_html( $settings['element'] ), $this->get_render_attribute_string( 'shortcode' ) );
	}

	/**
	 * Adds the `product` class to post classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public function add_product_class( $classes ) {
		$classes[] = 'product';
		return $classes;
	}

	/**
	 * Prints the store page.
	 */
	protected function render() {
		$shortcode = $this->get_shortcode();
		if ( empty( $shortcode ) ) {
			return;
		}

		add_filter( 'post_class', array( $this, 'add_product_class' ) );

		$html = do_shortcode( $shortcode );
		if ( 'woocommerce_checkout' === $this->get_settings( 'element' ) && '<div class="woocommerce"></div>' === $html ) {
			$html = '<div class="woocommerce">' . esc_html__( 'Your cart is currently empty.', 'openbuilder' ) . '</div>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup.

		remove_filter( 'post_class', array( $this, 'add_product_class' ) );
	}

	/**
	 * Plain content: the shortcode.
	 */
	public function render_plain_content() {
		echo $this->get_shortcode(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
	}
}
