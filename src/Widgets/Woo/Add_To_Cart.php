<?php
/**
 * Custom add to cart button widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use OpenBuilder\Widgets\Creative\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A button that adds a chosen product to the cart.
 */
class Add_To_Cart extends \Elementor\Widget_Button {

	use Product_Id_Trait;
	use Widget_Common;

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wc-add-to-cart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Custom Add To Cart', 'openbuilder' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-product-add-to-cart' );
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
	 * Controls from the spec file.
	 */
	protected function register_controls() {
		Controls::apply( $this, Spec::load( $this->get_name() ) );
	}

	/**
	 * Prints the button or the quantity form.
	 */
	protected function render() {
		$settings   = $this->get_settings_for_display();
		$product_id = ! empty( $settings['product_id'] ) ? $settings['product_id'] : get_queried_object_id();

		global $product;
		$product = $this->get_product( $product_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce template global, set on purpose.

		$wrap = in_array( $settings['layout'], array( 'auto', 'stacked' ), true );
		if ( $wrap ) {
			add_action( 'woocommerce_before_add_to_cart_quantity', array( $this, 'open_holder' ), 95 );
			add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'close_holder' ), 5 );
		}

		if ( 'yes' === $settings['show_quantity'] ) {
			$this->render_form_button( $product );
		} else {
			$this->render_ajax_button( $product );
		}

		if ( $wrap ) {
			remove_action( 'woocommerce_before_add_to_cart_quantity', array( $this, 'open_holder' ), 95 );
			remove_action( 'woocommerce_after_add_to_cart_button', array( $this, 'close_holder' ), 5 );
		}
	}

	/**
	 * Opens the box around quantity and button.
	 */
	public function open_holder() {
		?>
		<div class="e-atc-qty-button-holder">
		<?php
	}

	/**
	 * Closes the box around quantity and button.
	 */
	public function close_holder() {
		?>
		</div>
		<?php
	}

	/**
	 * Link button handled by the store's AJAX add to cart.
	 *
	 * @param \WC_Product|false $product Product.
	 */
	private function render_ajax_button( $product ) {
		$settings = $this->get_settings_for_display();

		if ( $product ) {
			$type    = $product->get_type();
			$classes = array_filter(
				array(
					'product_type_' . $type,
					$product->is_purchasable() && $product->is_in_stock() ? 'add_to_cart_button' : '',
					$product->supports( 'ajax_add_to_cart' ) ? 'ajax_add_to_cart' : '',
				)
			);
			$this->add_render_attribute(
				'button',
				array(
					'rel'             => 'nofollow',
					'href'            => $product->add_to_cart_url(),
					'data-quantity'   => isset( $settings['quantity'] ) ? $settings['quantity'] : 1,
					'data-product_id' => $product->get_id(),
					'class'           => implode( ' ', $classes ),
				)
			);
		} elseif ( current_user_can( 'manage_options' ) ) {
			$settings['text'] = esc_html__( 'Please set a valid product', 'openbuilder' );
			$this->set_settings( $settings );
		}

		parent::render();
	}

	/**
	 * The store's add to cart form, with the widget's button text.
	 *
	 * @param \WC_Product|false $product Product.
	 */
	private function render_form_button( $product ) {
		if ( ! $product ) {
			if ( current_user_can( 'manage_options' ) ) {
				echo esc_html__( 'Please set a valid product', 'openbuilder' );
			}
			return;
		}

		// The store escapes the button text, icon markup included. A placeholder goes through
		// the store's template instead, and only this button's text is put in its place.
		ob_start();
		$this->render_text();
		$markup      = ob_get_clean();
		$placeholder = 'obtext' . wp_generate_password( 20, false );
		$text        = static function () use ( $placeholder ) {
			return $placeholder;
		};

		add_filter( 'woocommerce_get_stock_html', '__return_empty_string' );
		add_filter( 'woocommerce_product_single_add_to_cart_text', $text );

		ob_start();
		woocommerce_template_single_add_to_cart();
		$form = ob_get_clean();

		remove_filter( 'woocommerce_product_single_add_to_cart_text', $text );
		remove_filter( 'woocommerce_get_stock_html', '__return_empty_string' );

		// A theme's template may also print the text in an attribute, where markup does not belong.
		$form = preg_replace_callback(
			'/<[^<>]*' . $placeholder . '[^<>]*>/',
			static function ( $tag ) use ( $placeholder, $markup ) {
				return str_replace( $placeholder, esc_attr( trim( wp_strip_all_tags( $markup ) ) ), $tag[0] );
			},
			$form
		);
		$form = str_replace( $placeholder, $markup, $form );

		echo str_replace( 'single_add_to_cart_button', 'single_add_to_cart_button elementor-button', $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Store markup, with the button text as Elementor's button widget prints it.
	}
}
