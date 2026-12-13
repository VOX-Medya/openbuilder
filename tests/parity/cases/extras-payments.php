<?php
// PayPal and Stripe button cases (markup only, no payment calls).
return array(
	'payments-default' => array( 'elements' => array( ob_c( array( ob_w( 'paypal-button' ), ob_w( 'stripe-button' ) ) ) ) ),
	'payments-paypal'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'paypal-button', array( 'email' => 'shop@example.com', 'product_name' => 'Hat', 'product_sku' => 'H-1', 'product_price' => '19.99', 'currency' => 'EUR', 'shipping_price' => 5, 'tax_type' => 'percentage', 'tax_rate' => 8, 'quantity' => 2, 'redirect_after_success' => array( 'url' => 'https://example.com/thanks' ), 'open_in_new_window' => 'yes', 'text' => 'Pay now', 'size' => 'lg', 'hover_animation' => 'grow', 'button_css_id' => 'pay1', 'align' => 'center' ) ),
					ob_w( 'paypal-button', array( 'email' => 'shop@example.com', 'type' => 'donation', 'donation_type' => 'fixed', 'donation_amount' => 10, 'sandbox_mode' => 'yes', 'sandbox_email' => 'sb@example.com' ) ),
					ob_w( 'paypal-button', array( 'email' => 'shop@example.com', 'type' => 'subscription', 'product_price' => '9', 'billing_cycle' => 'years', 'auto_renewal' => 'yes', 'custom_messages' => 'yes', 'error_message_global' => 'Oops', 'error_message_payment' => 'No account' ) ),
					ob_w( 'paypal-button', array( 'type' => 'donation', 'donation_type' => 'any', 'sandbox_mode' => 'yes' ) ),
					ob_w( 'paypal-button', array( 'merchant_account' => 'advanced', 'sdk_token' => 'x', 'product_price' => '1' ) ),
				)
			),
		),
	),
	'payments-stripe'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'stripe-button', array( 'product_name' => 'Mug', 'stripe_product_price' => '12.5', 'stripe_currency' => 'JPY', 'stripe_quantity' => 3, 'shipping_amount' => 4, 'sandbox_mode' => 'yes', 'open_in_new_window' => 'yes', 'custom_messages' => 'yes', 'error_message_global' => 'Bad', 'text' => 'Checkout', 'background_color' => '#000000', 'message_color_global' => '#ff0000', 'message_typography_typography' => 'custom', 'message_typography_font_size' => array( 'unit' => 'px', 'size' => 13 ) ) ),
					ob_w( 'stripe-button', array( 'product_name' => '', 'selected_icon' => array( 'value' => '', 'library' => '' ) ) ),
				)
			),
		),
	),
);
