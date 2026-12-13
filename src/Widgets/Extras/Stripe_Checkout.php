<?php
/**
 * Server side of the Stripe button: creates a Stripe Checkout session.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

use OpenBuilder\Widgets\Forms\Module as Forms_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers the `submit_stripe_form` AJAX request. The product, price and
 * redirect come from the saved widget, never from the request. The response
 * keeps the shape the button script reads: `{ response: { code }, body }`
 * where body is Stripe's JSON (with `url`) or `{ error: { message } }`.
 */
class Stripe_Checkout {

	const API_URL = 'https://api.stripe.com/v1/checkout/sessions';

	/**
	 * Currencies Stripe charges in whole units.
	 *
	 * @var string[]
	 */
	const ZERO_DECIMAL = array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );

	/**
	 * Amount in cents. Binary floats make 19.99 * 100 equal 1998.9999999999998,
	 * so the product is rounded before it is cut to a whole number; cutting it
	 * directly charges one cent too little.
	 *
	 * @param float|string $amount Amount in the currency's main unit.
	 * @return int
	 */
	private static function to_cents( $amount ) {
		return (int) floor( round( (float) $amount * 100, 6 ) );
	}

	/**
	 * Sends an error in the response shape.
	 *
	 * @param int    $code    Status code.
	 * @param string $message Message.
	 */
	private function fail( $code, $message ) {
		wp_send_json(
			array(
				'response' => array( 'code' => $code ),
				'body'     => wp_json_encode( array( 'error' => array( 'message' => $message ) ) ),
			)
		);
	}

	/**
	 * Handles the request.
	 */
	public function handle() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified below, sanitized per field.
		$data = isset( $_POST['data'] ) && is_array( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : array();

		if ( empty( $data['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $data['nonce'] ), 'stripe_form_submit' ) ) {
			$this->fail( 403, __( 'Something went wrong, please refresh the page.', 'openbuilder' ) );
		}

		$post_id   = isset( $data['postId'] ) ? absint( $data['postId'] ) : 0;
		$widget_id = isset( $data['widgetId'] ) ? sanitize_text_field( $data['widgetId'] ) : '';
		$page_url  = isset( $data['pageUrl'] ) ? esc_url_raw( $data['pageUrl'] ) : '';
		$page_url  = wp_validate_redirect( $page_url, home_url() );

		$settings = $this->widget_settings( $post_id, $widget_id );
		if ( null === $settings ) {
			$this->fail( 404, __( 'Something went wrong, please refresh the page.', 'openbuilder' ) );
		}

		$test_mode = ! empty( $settings['sandbox_mode'] ) && 'yes' === $settings['sandbox_mode'];
		$key       = get_option( $test_mode ? 'elementor_pro_stripe_test_secret_key' : 'elementor_pro_stripe_live_secret_key', '' );
		if ( empty( $key ) ) {
			$this->fail( 401, __( 'You have not entered a valid secret key for this environment, Please add a valid secret key', 'openbuilder' ) );
		}

		$currency = ! empty( $settings['stripe_currency'] ) ? strtoupper( $settings['stripe_currency'] ) : 'USD';
		$price    = ! empty( $settings['stripe_product_price'] ) ? (float) $settings['stripe_product_price'] : 0;
		$success  = ! empty( $settings['redirect_after_success']['url'] ) ? $settings['redirect_after_success']['url'] : $page_url;

		$body = array(
			'cancel_url'                                    => $page_url,
			'payment_method_types'                          => array( 'card' ),
			'success_url'                                   => $success,
			'mode'                                          => 'payment',
			'line_items[0][quantity]'                       => ! empty( $settings['stripe_quantity'] ) ? (int) $settings['stripe_quantity'] : 1,
			'line_items[0][price_data][currency]'           => $currency,
			'line_items[0][price_data][product_data][name]' => ! empty( $settings['product_name'] ) ? $settings['product_name'] : 'Product',
			'line_items[0][price_data][unit_amount]'        => in_array( $currency, self::ZERO_DECIMAL, true ) ? floor( $price ) : self::to_cents( $price ),
		);

		if ( ! empty( $settings['shipping_amount'] ) ) {
			$body['shipping_options'][0]['shipping_rate_data'] = array(
				'type'         => 'fixed_amount',
				'fixed_amount' => array(
					'amount'   => self::to_cents( $settings['shipping_amount'] ),
					'currency' => $currency,
				),
				'display_name' => __( 'shipping fee', 'openbuilder' ),
			);
		}

		$tax = $test_mode ? 'stripe_test_env_tax_rates_list' : 'stripe_live_env_tax_rates_list';
		if ( ! empty( $settings[ $tax ] ) ) {
			$rate = json_decode( $settings[ $tax ], true );
			if ( is_array( $rate ) && ! empty( $rate[0] ) && ! empty( $rate[1] ) ) {
				$body['line_items'][0]['price_data']['tax_behavior'] = $rate[1];
				$body['line_items'][0]['tax_rates']                  = array( $rate[0] );
			}
		}

		$response = wp_remote_post(
			self::API_URL,
			array(
				'headers' => array( 'Authorization' => 'Bearer ' . $key ),
				'body'    => $body,
				'timeout' => 20,
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->fail( 500, $response->get_error_message() );
		}

		wp_send_json(
			array(
				'response' => array( 'code' => (int) wp_remote_retrieve_response_code( $response ) ),
				'body'     => wp_remote_retrieve_body( $response ),
			)
		);
	}

	/**
	 * Display settings of a saved Stripe button.
	 *
	 * @param int    $post_id   Document ID.
	 * @param string $widget_id Element ID.
	 * @return array|null
	 */
	private function widget_settings( $post_id, $widget_id ) {
		if ( ! $post_id || '' === $widget_id || 'publish' !== get_post_status( $post_id ) && ! current_user_can( 'edit_post', $post_id ) ) {
			return null;
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document ) {
			return null;
		}

		$element = Forms_Module::find_element( $document->get_elements_data(), $widget_id );
		if ( ! $element || empty( $element['widgetType'] ) || 'stripe-button' !== $element['widgetType'] ) {
			return null;
		}

		\Elementor\Plugin::$instance->db->switch_to_post( $post_id );
		$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $element );
		$result = $widget ? $widget->get_settings_for_display() : null;
		\Elementor\Plugin::$instance->db->restore_current_post();

		return $result;
	}
}
