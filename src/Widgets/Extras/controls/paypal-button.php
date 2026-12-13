<?php
/**
 * Controls of the Paypal Button widget, in registration order.
 *
 * Control IDs, defaults, selectors and conditions follow the saved data
 * format, so existing pages keep their look.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	array( 'section', 'section_account', array( 'label' => __( 'Account', 'openbuilder' ) ) ),
	array(
		'control',
		'merchant_account',
		array(
			'type'               => 'hidden',
			'default'            => 'simple',
			'options'            => array(
				'simple'   => __( 'Simple', 'openbuilder' ),
				'advanced' => __( 'Advanced', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'email',
		array(
			'label'       => __( 'Email', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'merchant_account' => 'simple' ),
		),
	),
	array(
		'control',
		'sdk_token',
		array(
			'label'       => __( 'SDK token', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'merchant_account' => 'advanced' ),
		),
	),
	array(
		'control',
		'type',
		array(
			'label'     => __( 'Type', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'checkout',
			'options'   => array(
				'checkout'     => __( 'Checkout', 'openbuilder' ),
				'donation'     => __( 'Donation', 'openbuilder' ),
				'subscription' => __( 'Subscription', 'openbuilder' ),
			),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'product_name',
		array(
			'label'       => __( 'Product name', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
		),
	),
	array(
		'control',
		'product_sku',
		array(
			'label'   => __( 'Product SKU', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'product_price',
		array(
			'label'     => __( 'Product price', 'openbuilder' ),
			'type'      => 'number',
			'default'   => '0.00',
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'type!' => 'donation' ),
		),
	),
	array(
		'control',
		'donation_type',
		array(
			'label'     => __( 'Donation type', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'fixed',
			'options'   => array(
				'any'   => __( 'Any', 'openbuilder' ),
				'fixed' => __( 'Fixed', 'openbuilder' ),
			),
			'condition' => array( 'type' => 'donation' ),
		),
	),
	array(
		'control',
		'donation_amount',
		array(
			'label'     => __( 'Donation amount', 'openbuilder' ),
			'type'      => 'number',
			'default'   => '1',
			'dynamic'   => array( 'active' => true ),
			'condition' => array(
				'type'          => 'donation',
				'donation_type' => 'fixed',
			),
		),
	),
	array(
		'control',
		'currency',
		array(
			'label'   => __( 'Currency', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'USD',
			'options' => array(
				'AUD' => __( 'Aud', 'openbuilder' ),
				'CAD' => __( 'Cad', 'openbuilder' ),
				'CZK' => __( 'Czk', 'openbuilder' ),
				'DKK' => __( 'Dkk', 'openbuilder' ),
				'EUR' => __( 'Eur', 'openbuilder' ),
				'HKD' => __( 'Hkd', 'openbuilder' ),
				'HUF' => __( 'Huf', 'openbuilder' ),
				'ILS' => __( 'Ils', 'openbuilder' ),
				'JPY' => __( 'Jpy', 'openbuilder' ),
				'MXN' => __( 'Mxn', 'openbuilder' ),
				'NOK' => __( 'Nok', 'openbuilder' ),
				'NZD' => __( 'Nzd', 'openbuilder' ),
				'PHP' => __( 'Php', 'openbuilder' ),
				'PLN' => __( 'Pln', 'openbuilder' ),
				'GBP' => __( 'Gbp', 'openbuilder' ),
				'RUB' => __( 'Rub', 'openbuilder' ),
				'SGD' => __( 'Sgd', 'openbuilder' ),
				'SEK' => __( 'Sek', 'openbuilder' ),
				'CHF' => __( 'Chf', 'openbuilder' ),
				'TWD' => __( 'Twd', 'openbuilder' ),
				'THB' => __( 'Thb', 'openbuilder' ),
				'TRY' => __( 'Try', 'openbuilder' ),
				'USD' => __( 'Usd', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'billing_cycle',
		array(
			'label'     => __( 'Billing cycle', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'months',
			'options'   => array(
				'days'   => __( 'Days', 'openbuilder' ),
				'weeks'  => __( 'Weeks', 'openbuilder' ),
				'months' => __( 'Months', 'openbuilder' ),
				'years'  => __( 'Years', 'openbuilder' ),
			),
			'condition' => array( 'type' => 'subscription' ),
		),
	),
	array(
		'control',
		'auto_renewal',
		array(
			'label'     => __( 'Auto renewal', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'condition' => array( 'type' => 'subscription' ),
		),
	),
	array(
		'control',
		'quantity',
		array(
			'label'     => __( 'Quantity', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 1,
			'condition' => array( 'type' => 'checkout' ),
		),
	),
	array(
		'control',
		'shipping_price',
		array(
			'label'     => __( 'Shipping price', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 0,
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'type' => 'checkout' ),
		),
	),
	array(
		'control',
		'tax_type',
		array(
			'label'     => __( 'Tax type', 'openbuilder' ),
			'type'      => 'select',
			'default'   => '',
			'options'   => array(
				''           => __( 'Default', 'openbuilder' ),
				'percentage' => __( 'Percentage', 'openbuilder' ),
			),
			'condition' => array( 'type' => 'checkout' ),
		),
	),
	array(
		'control',
		'tax_rate',
		array(
			'label'     => __( 'Tax rate', 'openbuilder' ),
			'type'      => 'number',
			'default'   => '0',
			'dynamic'   => array( 'active' => true ),
			'condition' => array(
				'type'     => 'checkout',
				'tax_type' => 'percentage',
			),
		),
	),
	array( 'end_section' ),
	array( 'parent' ),
	array( 'remove', 'button_type' ),
	array( 'remove', 'link' ),
	array( 'remove', 'size' ),
	array( 'update', 'text', array( 'default' => 'Buy Now' ) ),
	array( 'update', 'button_text_color', array( 'default' => '#FFF' ) ),
	array( 'update', 'border_border', array( 'default' => 'none' ) ),
	array( 'section', 'section_settings', array( 'label' => __( 'Settings', 'openbuilder' ) ) ),
	array(
		'control',
		'redirect_after_success',
		array(
			'label'       => __( 'Redirect after success', 'openbuilder' ),
			'type'        => 'url',
			'options'     => false,
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'render_type' => 'none',
		),
	),
	array(
		'control',
		'sandbox_mode',
		array(
			'label'     => __( 'Sandbox mode', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'no',
		),
	),
	array(
		'control',
		'sandbox_email',
		array(
			'label'       => __( 'Sandbox email', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'sandbox_mode' => 'yes' ),
		),
	),
	array(
		'control',
		'open_in_new_window',
		array(
			'label'     => __( 'Open in new window', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'custom_messages',
		array(
			'label'     => __( 'Custom messages', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
		),
	),
	array(
		'control',
		'error_message_global',
		array(
			'label'       => __( 'Error message global', 'openbuilder' ),
			'type'        => 'text',
			'default'     => 'An error occurred.',
			'label_block' => true,
			'condition'   => array( 'custom_messages!' => '' ),
			'dynamic'     => array( 'active' => true ),
		),
	),
	array(
		'control',
		'error_message_payment',
		array(
			'label'       => __( 'Error message payment', 'openbuilder' ),
			'type'        => 'text',
			'default'     => 'No payment method connected. Contact seller.',
			'label_block' => true,
			'condition'   => array( 'custom_messages!' => '' ),
			'dynamic'     => array( 'active' => true ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_messages_style',
		array(
			'label' => __( 'Messages', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'message_typography',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
			'selector' => '{{WRAPPER}} .elementor-message',
		),
	),
	array(
		'control',
		'message_color_global',
		array(
			'label'     => __( 'Error message color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-message.elementor-error-message-global' => 'color: {{COLOR}};',
			),
		),
	),
	array(
		'control',
		'message_color_payment',
		array(
			'label'     => __( 'Not connected message color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-message.elementor-error-message-payment' => 'color: {{COLOR}};',
			),
		),
	),
	array( 'end_section' ),
	array(
		'update',
		'selected_icon',
		array(
			'default' => array(
				'value'   => 'fab fa-paypal',
				'library' => 'fa-brands',
			),
		),
	),
	array( 'update', 'background_color', array( 'default' => '#032E82' ) ),
);
