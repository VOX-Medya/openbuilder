<?php
/**
 * PayPal button widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Buy, donate or subscribe button that posts to PayPal's standard checkout.
 */
class Paypal_Button extends Payment_Button {

	const CHECKOUT_URL = 'https://www.paypal.com/cgi-bin/webscr';
	const SANDBOX_URL  = 'https://sandbox.paypal.com/cgi-bin/webscr';

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'paypal-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'PayPal Button', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-paypal-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'paypal', 'payment', 'sell', 'donate' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-payments' );
	}

	/**
	 * Number setting, at least `$min`.
	 *
	 * @param string    $key Setting key.
	 * @param int|float $min Minimum.
	 * @return float
	 */
	private function number( $key, $min = 0 ) {
		$value = doubleval( $this->get_settings_for_display( $key ) );
		return $value < $min ? $min : $value;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function errors() {
		$s      = $this->get_settings_for_display();
		$errors = array();

		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return $errors;
		}

		if ( 'advanced' !== $s['merchant_account'] && ( empty( $s['email'] ) || ( $this->is_sandbox() && empty( $s['sandbox_email'] ) ) ) ) {
			$errors[ self::ERROR_PAYMENT ] = $this->message( self::ERROR_PAYMENT );
		}

		if ( ( self::TYPE_DONATION !== $s['type'] && empty( $s['product_price'] ) )
			|| ( self::DONATION_FIXED === $s['donation_type'] && empty( $s['donation_amount'] ) )
			|| ( ! empty( $s['tax_type'] ) && empty( $s['tax_rate'] ) ) ) {
			$errors[ self::ERROR_GLOBAL ] = $this->message( self::ERROR_GLOBAL );
		}

		if ( count( $errors ) > 1 ) {
			return array( self::ERROR_GLOBAL => $this->message( self::ERROR_GLOBAL ) );
		}
		return $errors;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function print_checkout() {
		$s = $this->get_settings_for_display();

		if ( 'advanced' === $s['merchant_account'] ) {
			return;
		}

		if ( $this->is_sandbox() ) {
			$action = self::SANDBOX_URL;
			$email  = $s['sandbox_email'];
			$this->add_render_attribute( 'button', 'class', 'elementor-payment-sandbox-mode' );
		} else {
			$action = self::CHECKOUT_URL;
			$email  = $s['email'];
		}

		$cycles = array(
			'days'   => 'D',
			'weeks'  => 'W',
			'months' => 'M',
			'years'  => 'Y',
		);
		$cmd    = '';
		$price  = array( 'amount', '' );

		if ( self::TYPE_CHECKOUT === $s['type'] ) {
			$cmd   = '_xclick';
			$price = array( 'amount', $s['product_price'] );
		} elseif ( self::TYPE_DONATION === $s['type'] ) {
			$cmd   = '_donations';
			$price = array( 'amount', self::DONATION_FIXED === $s['donation_type'] ? $s['donation_amount'] : '' );
		} elseif ( self::TYPE_SUBSCRIPTION === $s['type'] ) {
			$cmd   = '_xclick-subscriptions';
			$price = array( 'a3', $s['product_price'] );
		}
		?>
		<form action="<?php echo esc_attr( $action ); ?>" method="post" target="<?php echo esc_attr( 'yes' === $s['open_in_new_window'] ? '_blank' : '_top' ); ?>">
			<input type="hidden" name="cmd" value="<?php echo esc_attr( $cmd ); ?>" />
			<input type="hidden" name="business" value="<?php echo esc_attr( $email ); ?>" />
			<input type="hidden" name="lc" value="US" />
			<input type="hidden" name="item_name" value="<?php echo esc_attr( $s['product_name'] ); ?>" />
			<input type="hidden" name="item_number" value="<?php echo esc_attr( $s['product_sku'] ); ?>" />
			<input type="hidden" name="currency_code" value="<?php echo esc_attr( $s['currency'] ); ?>" />
			<input type="hidden" name="<?php echo esc_attr( $price[0] ); ?>" value="<?php echo esc_attr( $price[1] ); ?>" />
			<input type="hidden" name="no_note" value="1">

			<?php if ( self::TYPE_CHECKOUT === $s['type'] ) : ?>
				<input type="hidden" name="shipping" value="<?php echo esc_attr( $this->number( 'shipping_price' ) ); ?>" />
				<input type="hidden" name="tax_rate" value="<?php echo esc_attr( $this->number( 'tax_rate' ) ); ?>" />
				<input type="hidden" name="quantity" value="<?php echo esc_attr( $this->number( 'quantity', 1 ) ); ?>" />
			<?php elseif ( self::TYPE_SUBSCRIPTION === $s['type'] ) : ?>
				<input type="hidden" name="src" value="<?php echo 'yes' === $s['auto_renewal'] ? 1 : 0; ?>" />
				<input type="hidden" name="p3" value="1" />
				<input type="hidden" name="t3" value="<?php echo esc_attr( isset( $cycles[ $s['billing_cycle'] ] ) ? $cycles[ $s['billing_cycle'] ] : '' ); ?>" />
				<input type="hidden" name="no-shipping" value="1" />
			<?php endif; ?>
			<?php if ( ! empty( $s['redirect_after_success']['url'] ) ) : ?>
				<input type="hidden" name="return" value="<?php echo esc_url( $s['redirect_after_success']['url'] ); ?>">
			<?php endif; ?>
			<?php
			$this->add_render_attribute( 'button', 'type', 'submit' );
			$this->add_render_attribute( 'button', 'class', 'elementor-paypal-legacy' );
			$this->print_button_tag( 'button' );
			$this->print_errors();
			?>
		</form>
		<?php
	}
}
