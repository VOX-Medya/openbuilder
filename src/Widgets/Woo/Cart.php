<?php
/**
 * Cart widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The store's cart shortcode laid out in two columns, with the coupon form
 * moved under the table and texts taken from the widget.
 */
class Cart extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-cart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Cart', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-woo-cart';
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'woocommerce', 'cart' );
	}

	/**
	 * Keeps the inner wrapper (store fragments target it).
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return true;
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'wc-cart', 'selectWoo', 'ob-woo-pages' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-cart', 'select2' );
	}

	/**
	 * Store texts replaced by the widget's texts.
	 *
	 * @return array
	 */
	protected function get_gettext_modifications() {
		$s    = $this->get_settings_for_display();
		$text = function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) ? $s[ $key ] : '';
		};
		return array(
			'Update cart'         => $text( 'update_cart_button_text' ),
			'Cart totals'         => $text( 'totals_section_title' ),
			'Proceed to checkout' => $text( 'checkout_button_text' ),
			'Update'              => $text( 'update_shipping_button_text' ),
			'Apply coupon'        => $text( 'apply_coupon_button_text' ),
		);
	}

	/**
	 * Whether a template replaces the empty cart message.
	 *
	 * @return bool
	 */
	protected function has_empty_cart_template() {
		$id = $this->get_settings_for_display( 'additional_template_select' );
		return ! empty( $id ) && 0 < $id;
	}

	/**
	 * Whether the coupon form shows.
	 *
	 * @return bool
	 */
	private function show_coupon() {
		if ( ! wc_coupons_enabled() ) {
			return false;
		}
		$display = $this->get_settings_for_display( 'section_coupon_display' );
		return ! ( null !== $display && '' === $display );
	}

	/**
	 * Coupon form under the cart table.
	 */
	private function render_coupon_form() {
		$classes   = array( 'button', 'e-apply-coupon' );
		$animation = $this->get_settings_for_display( 'forms_buttons_hover_animation' );
		if ( $animation ) {
			$classes[] = 'elementor-animation-' . $animation;
		}
		$this->add_render_attribute(
			'button_coupon',
			array(
				'class' => $classes,
				'name'  => 'apply_coupon',
				'type'  => 'submit',
			)
		);
		?>
		<div class="coupon e-cart-section shop_table">
			<div class="form-row coupon-col">
				<div class="coupon-col-start">
					<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php echo esc_attr__( 'Coupon code', 'openbuilder' ); ?>" />
				</div>
				<div class="coupon-col-end">
					<button <?php $this->print_render_attribute_string( 'button_coupon' ); ?> value="<?php echo esc_attr__( 'Apply coupon', 'openbuilder' ); ?>"><?php echo esc_html__( 'Apply coupon', 'openbuilder' ); ?></button>
				</div>
				<?php do_action( 'woocommerce_cart_coupon' ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Opens the layout and the first column.
	 */
	public function before_cart() {
		?>
		<div class="e-cart__container">
						<!--open container-->
						<div class="e-cart__column e-cart__column-start">
							<!--open column-1-->
		<?php
	}

	/**
	 * Opens the table box.
	 */
	public function before_cart_table() {
		$classes = array( 'e-shop-table', 'e-cart-section' );
		if ( ! $this->show_coupon() ) {
			$classes[] = 'e-cart-section--no-coupon';
		}
		$this->add_render_attribute( 'before_cart_table', array( 'class' => $classes ) );
		?>
		<div <?php $this->print_render_attribute_string( 'before_cart_table' ); ?>>
						<!--open shop table div -->
		<?php
	}

	/**
	 * Closes the table box and adds the coupon form.
	 */
	public function after_cart_table() {
		?>
						</div>
					<!--close shop table div -->
					<div class="e-clear"></div>
		<?php
		if ( $this->show_coupon() ) {
			$this->render_coupon_form();
		}
	}

	/**
	 * Closes the first column and opens the totals column.
	 */
	public function before_cart_collaterals() {
		?>
						<!--close column-1-->
						</div>
						<div class="e-cart__column e-cart__column-end">
							<!--open column-2-->
								<div class="e-cart__column-inner e-sticky-right-column">
									<!--open column-inner-->
									<div class="e-cart-totals e-cart-section">
										<!--open cart-totals-->
		<?php
	}

	/**
	 * Closes the layout.
	 */
	public function after_cart() {
		?>
									<!--close cart-totals-->
									</div>
									<!--close column-inner-->
								</div>
							<!--close column-2-->
						</div>
						<!--close container-->
					</div>
		<?php
	}

	/**
	 * Cart links (e.g. remove item) point at the page holding the widget.
	 *
	 * @param string $url Cart URL.
	 * @return string
	 */
	public function cart_url( $url ) {
		global $post;
		if ( ! $post ) {
			return $url;
		}
		$elementor = \Elementor\Plugin::$instance;
		if ( $elementor->preview->is_preview_mode() || is_preview() || $elementor->editor->is_edit_mode() ) {
			return $elementor->documents->get_current()->get_wp_preview_url();
		}
		return get_permalink( $post->ID );
	}

	/**
	 * Hides the store's coupon row inside the cart table.
	 */
	public function disable_table_coupon() {
		add_filter( 'woocommerce_coupons_enabled', array( $this, 'no_coupons' ), 90 );
	}

	/**
	 * Restores coupons after the cart table.
	 */
	public function enable_table_coupon() {
		remove_filter( 'woocommerce_coupons_enabled', array( $this, 'no_coupons' ), 90 );
	}

	/**
	 * `woocommerce_coupons_enabled` while the cart table prints.
	 *
	 * @return bool
	 */
	public function no_coupons() {
		return false;
	}

	/**
	 * Hooks used while the widget renders (also before store AJAX refreshes).
	 */
	public function add_render_hooks() {
		add_filter( 'gettext', array( $this, 'filter_gettext' ), 20, 3 );
		add_action( 'woocommerce_before_cart', array( $this, 'before_cart' ) );
		add_action( 'woocommerce_after_cart_table', array( $this, 'after_cart_table' ) );
		add_action( 'woocommerce_before_cart_table', array( $this, 'before_cart_table' ) );
		add_action( 'woocommerce_before_cart_collaterals', array( $this, 'before_cart_collaterals' ) );
		add_action( 'woocommerce_after_cart', array( $this, 'after_cart' ) );
		add_action( 'woocommerce_cart_contents', array( $this, 'disable_table_coupon' ) );
		add_action( 'woocommerce_after_cart_contents', array( $this, 'enable_table_coupon' ) );
		add_filter( 'woocommerce_get_cart_url', array( $this, 'cart_url' ) );

		if ( $this->has_empty_cart_template() ) {
			remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
		}
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
	}

	/**
	 * Undoes add_render_hooks().
	 */
	public function remove_render_hooks() {
		remove_filter( 'gettext', array( $this, 'filter_gettext' ), 20 );
		remove_action( 'woocommerce_before_cart', array( $this, 'before_cart' ) );
		remove_action( 'woocommerce_after_cart_table', array( $this, 'after_cart_table' ) );
		remove_action( 'woocommerce_before_cart_table', array( $this, 'before_cart_table' ) );
		remove_action( 'woocommerce_before_cart_collaterals', array( $this, 'before_cart_collaterals' ) );
		remove_action( 'woocommerce_after_cart', array( $this, 'after_cart' ) );
		remove_action( 'woocommerce_cart_contents', array( $this, 'disable_table_coupon' ) );
		remove_action( 'woocommerce_after_cart_contents', array( $this, 'enable_table_coupon' ) );
		remove_filter( 'woocommerce_get_cart_url', array( $this, 'cart_url' ) );
		add_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );

		if ( $this->has_empty_cart_template() ) {
			add_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
		}
	}

	/**
	 * Prints the cart, or the chosen template when the cart is empty.
	 */
	protected function render() {
		$this->add_render_hooks();

		if ( $this->has_empty_cart_template() && WC()->cart && 0 === WC()->cart->get_cart_contents_count() ) {
			echo do_shortcode( '[elementor-template id="' . intval( $this->get_settings_for_display( 'additional_template_select' ) ) . '"]' );
		} else {
			echo do_shortcode( '[woocommerce_cart]' );
		}

		$this->remove_render_hooks();
	}
}
