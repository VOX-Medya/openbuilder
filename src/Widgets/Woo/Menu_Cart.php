<?php
/**
 * Menu cart widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

use Elementor\Icons_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A cart button with a side or drop-down cart. The cart contents are filled
 * by the store's cart fragments script on the site.
 */
class Menu_Cart extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-menu-cart';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Menu Cart', 'openbuilder' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cart';
	}

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'theme-elements', 'woocommerce-elements' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'widget-woocommerce-menu-cart' );
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'ob-woo-menu-cart' );
	}

	/**
	 * Prints the toggle button and the (empty) cart container.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		if ( ! wp_script_is( 'wc-cart-fragments' ) ) {
			wp_enqueue_script( 'wc-cart-fragments' );
		}

		// The first menu cart switches the mini cart template on, unless it was switched off on purpose.
		$option = get_option( Mini_Cart::OPTION, '' );
		if ( '' === $option || 'initial' === $option ) {
			update_option( Mini_Cart::OPTION, 'yes' );
		}

		self::render_cart( $settings );
	}

	/**
	 * Icon of the toggle button.
	 *
	 * @param array  $settings Widget settings.
	 * @param string $icon     Icon name.
	 */
	public static function render_icon( $settings, $icon ) {
		if ( empty( $settings['icon'] ) || 'custom' !== $settings['icon'] ) {
			Icons_Manager::render_icon(
				array(
					'library' => 'eicons',
					'value'   => 'eicon-' . $icon,
				)
			);
			return;
		}
		if ( empty( $settings['menu_icon_svg'] ) ) {
			echo '<i class="fas fa-shopping-cart"></i>';
			return;
		}
		Icons_Manager::render_icon(
			$settings['menu_icon_svg'],
			array(
				'class'       => 'e-toggle-cart-custom-icon',
				'aria-hidden' => 'true',
			)
		);
	}

	/**
	 * The button that opens the cart: subtotal, item count and icon.
	 *
	 * @param array $settings Widget settings.
	 */
	public static function render_toggle_button( $settings ) {
		if ( null === WC()->cart ) {
			return;
		}
		$count = WC()->cart->get_cart_contents_count();
		$icon  = ! empty( $settings['icon'] ) ? $settings['icon'] : 'cart-medium';
		?>
		<div class="elementor-menu-cart__toggle elementor-button-wrapper">
			<a id="elementor-menu-cart__toggle_button" href="#" class="elementor-menu-cart__toggle_button elementor-button elementor-size-sm" aria-expanded="false">
				<span class="elementor-button-text"><?php echo WC()->cart->get_cart_subtotal(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- price markup from the store. ?></span>
				<span class="elementor-button-icon">
					<span class="elementor-button-icon-qty" data-counter="<?php echo esc_attr( $count ); ?>"><?php echo esc_html( $count ); ?></span>
					<?php self::render_icon( $settings, $icon ); ?>
					<span class="elementor-screen-only"><?php echo esc_html__( 'Cart', 'openbuilder' ); ?></span>
				</span>
			</a>
		</div>
		<?php
	}

	/**
	 * The close button of the cart panel.
	 *
	 * @param array $settings Widget settings.
	 */
	public static function render_close_button( $settings ) {
		$custom = ! empty( $settings['close_cart_icon_svg']['value'] ) && isset( $settings['close_cart_button_show'] ) && 'yes' === $settings['close_cart_button_show'];
		$class  = 'elementor-menu-cart__close-button' . ( $custom ? '-custom' : '' );
		?>
		<div class="<?php echo sanitize_html_class( $class ); ?>">
			<?php
			if ( $custom ) {
				Icons_Manager::render_icon(
					$settings['close_cart_icon_svg'],
					array(
						'class'       => 'e-close-cart-custom-icon',
						'aria-hidden' => 'true',
					)
				);
			}
			?>
		</div>
		<?php
	}

	/**
	 * Whole widget markup. The cart contents (`widget_shopping_cart_content`)
	 * come from the store's fragments on the site; the editor prints them.
	 *
	 * @param array $settings Widget settings.
	 */
	public static function render_cart( $settings ) {
		if ( null === WC()->cart ) {
			return;
		}
		$hidden    = apply_filters( 'woocommerce_widget_cart_is_hidden', false );
		$edit_mode = \Elementor\Plugin::$instance->editor->is_edit_mode();
		?>
		<div class="elementor-menu-cart__wrapper">
			<?php if ( ! $hidden ) : ?>
				<div class="elementor-menu-cart__toggle_wrapper">
					<div class="elementor-menu-cart__container elementor-lightbox" aria-hidden="true">
						<div class="elementor-menu-cart__main" aria-hidden="true">
							<?php self::render_close_button( $settings ); ?>
							<div class="widget_shopping_cart_content">
								<?php
								if ( $edit_mode ) {
									woocommerce_mini_cart();
								}
								?>
							</div>
						</div>
					</div>
					<?php self::render_toggle_button( $settings ); ?>
				</div>
			<?php endif; ?>
		</div> <!-- close elementor-menu-cart__wrapper -->
		<?php
	}
}
