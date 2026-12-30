<?php
/**
 * Stripe button widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Buy button that opens a Stripe Checkout session created on the server.
 */
class Stripe_Button extends Payment_Button {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'stripe-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Stripe Button', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-stripe-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'stripe', 'payment', 'sell', 'donate' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		return array( 'ob-payments' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function errors() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['product_name'] ) || empty( $s['stripe_product_price'] ) ) {
			return array( self::ERROR_GLOBAL => $this->message( self::ERROR_GLOBAL ) );
		}
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function print_checkout() {
		$s    = $this->get_settings_for_display();
		$self = isset( $_SERVER['PHP_SELF'] ) ? sanitize_text_field( wp_unslash( $_SERVER['PHP_SELF'] ) ) : '';
		?>

		<form class="elementor-stripe-form">
			<input type="hidden" name="url" value="<?php echo esc_attr( admin_url( 'admin-ajax.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( Stripe_Checkout::ACTION ); ?>"/>
			<input type="hidden" name="widget_id" value="<?php echo esc_attr( $this->get_id() ); ?>"/>
			<input type="hidden" name="current_url" value="<?php echo esc_attr( $self ); ?>"/>
			<input type="hidden" name="custom_error_msg" value="<?php echo esc_attr( $s['custom_messages'] ); ?>" />
			<input type="hidden" name="custom_error_msg_global" value="<?php echo esc_attr( $s['error_message_global'] ); ?>" />
			<input type="hidden" name="custom_error_msg_payment" value="<?php echo esc_attr( $s['error_message_payment'] ); ?>" />
			<?php wp_nonce_field( Stripe_Checkout::ACTION, 'stripe_form_submit_nonce' ); ?>
			<input type="hidden" name="open_in_new_window" value="<?php echo esc_attr( $s['open_in_new_window'] ); ?>"/>
			<?php
			$this->print_button_tag( 'button' );
			$this->print_errors();
			?>
		</form>
		<?php
	}
}
