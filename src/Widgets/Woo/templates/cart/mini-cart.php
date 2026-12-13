<?php
/**
 * Mini cart used inside the menu cart widget (replaces the store's
 * `cart/mini-cart.php` while the mini cart template option is on).
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_cart_items = WC()->cart->get_cart();

if ( empty( $ob_cart_items ) ) {
	?>
	<div class="woocommerce-mini-cart__empty-message"><?php echo esc_attr__( 'No products in the cart.', 'openbuilder' ); ?></div>
	<?php
	return;
}
?>
<div class="elementor-menu-cart__products woocommerce-mini-cart cart woocommerce-cart-form__contents">
	<?php
	do_action( 'woocommerce_before_mini_cart_contents' );

	foreach ( $ob_cart_items as $ob_key => $ob_item ) {
		\OpenBuilder\Widgets\Woo\Mini_Cart::render_item( $ob_key, $ob_item );
	}

	do_action( 'woocommerce_mini_cart_contents' );
	?>
</div>

<div class="elementor-menu-cart__subtotal">
	<strong><?php echo esc_html__( 'Subtotal', 'woocommerce' ); // phpcs:ignore WordPress.WP.I18n -- the store's own string. ?>:</strong>
	<?php echo WC()->cart->get_cart_subtotal(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- price markup from the store. ?>
</div>
<div class="elementor-menu-cart__footer-buttons">
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="elementor-button elementor-button--view-cart elementor-size-md">
		<span class="elementor-button-text"><?php echo esc_html__( 'View cart', 'woocommerce' ); // phpcs:ignore WordPress.WP.I18n ?></span>
	</a>
	<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="elementor-button elementor-button--checkout elementor-size-md">
		<span class="elementor-button-text"><?php echo esc_html__( 'Checkout', 'woocommerce' ); // phpcs:ignore WordPress.WP.I18n ?></span>
	</a>
</div>
<?php
