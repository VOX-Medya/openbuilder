<?php
/**
 * Controls of the woocommerce-checkout-page widget, in registration order.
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
	array( 'section', 'section_content', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
	array(
		'control',
		'checkout_layout',
		array(
			'label'        => __( 'Checkout layout', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'two-column' => __( 'Two column', 'openbuilder' ),
				'one-column' => __( 'One column', 'openbuilder' ),
			),
			'default'      => 'two-column',
			'prefix_class' => 'e-checkout-layout-',
		),
	),
	array(
		'control',
		'sticky_right_column',
		array(
			'label'              => __( 'Sticky right column', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'return_value'       => 'yes',
			'frontend_available' => true,
			'render_type'        => 'none',
			'condition'          => array( 'checkout_layout' => 'two-column' ),
		),
	),
	array(
		'control',
		'sticky_right_column_offset',
		array(
			'label'              => __( 'Sticky right column offset', 'openbuilder' ),
			'type'               => 'number',
			'frontend_available' => true,
			'conditions'         => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'sticky_right_column',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'checkout_layout',
						'operator' => '=',
						'value'    => 'two-column',
					),
				),
			),
		),
	),
	array( 'end_section' ),
	array(
		'if',
		'checkout_login_reminder',
		array(
			array( 'section', 'returning_customer_heading', array( 'label' => __( 'Returning customer heading', 'openbuilder' ) ) ),
			array(
				'control',
				'returning_customer_section_title',
				array(
					'label'   => __( 'Returning customer section title', 'openbuilder' ),
					'type'    => 'text',
					'default' => __( 'Returning customer?', 'openbuilder' ),
					'dynamic' => array( 'active' => true ),
				),
			),
			array(
				'control',
				'returning_customer_link_text',
				array(
					'label'   => __( 'Returning customer link text', 'openbuilder' ),
					'type'    => 'text',
					'default' => __( 'Click here to login', 'openbuilder' ),
					'dynamic' => array( 'active' => true ),
				),
			),
			array(
				'responsive',
				'returning_customer_title_alignment',
				array(
					'label'     => __( 'Returning customer title alignment', 'openbuilder' ),
					'type'      => 'choose',
					'options'   => array(
						'start'  => array(
							'title' => __( 'Start', 'openbuilder' ),
							'icon'  => 'eicon-text-align-left',
						),
						'center' => array(
							'title' => __( 'Center', 'openbuilder' ),
							'icon'  => 'eicon-text-align-center',
						),
						'end'    => array(
							'title' => __( 'End', 'openbuilder' ),
							'icon'  => 'eicon-text-align-right',
						),
					),
					'selectors' => array( '{{WRAPPER}}' => '--login-title-alignment: {{VALUE}};' ),
				),
			),
			array(
				'responsive',
				'login_button_title',
				array(
					'label'     => __( 'Login button title', 'openbuilder' ),
					'type'      => 'heading',
					'separator' => 'before',
				),
			),
			array(
				'responsive',
				'login_button_alignment',
				array(
					'label'                => __( 'Login button alignment', 'openbuilder' ),
					'type'                 => 'choose',
					'options'              => array(
						'start'   => array(
							'title' => __( 'Start', 'openbuilder' ),
							'icon'  => 'eicon-text-align-left',
						),
						'center'  => array(
							'title' => __( 'Center', 'openbuilder' ),
							'icon'  => 'eicon-text-align-center',
						),
						'end'     => array(
							'title' => __( 'End', 'openbuilder' ),
							'icon'  => 'eicon-text-align-right',
						),
						'justify' => array(
							'title' => __( 'Justify', 'openbuilder' ),
							'icon'  => 'eicon-text-align-justify',
						),
					),
					'selectors'            => array( '{{WRAPPER}} .e-login-wrap' => '{{VALUE}}' ),
					'selectors_dictionary' => array(
						'start'   => '--login-button-alignment: start; --login-button-width: 35%;',
						'center'  => '--login-button-alignment: center;  --login-button-width: 35%;',
						'end'     => '--login-button-alignment: end;  --login-button-width: 35%;',
						'justify' => '--login-button-alignment: center; --login-button-width: 100%;',
					),
				),
			),
			array(
				'control',
				'login_button_alignment_note',
				array(
					'raw'             => __( 'Alignment applies when the button sits on its own line.', 'openbuilder' ),
					'type'            => 'raw_html',
					'content_classes' => 'elementor-descriptor',
				),
			),
			array( 'end_section' ),
		),
		array(),
	),
	array( 'section', 'billing_details_section', array( 'label' => __( 'Billing details', 'openbuilder' ) ) ),
	array(
		'if',
		'!ship_to_billing_address_only',
		array(
			array(
				'control',
				'billing_details_section_title',
				array(
					'label'   => __( 'Billing details section title', 'openbuilder' ),
					'type'    => 'text',
					'default' => __( 'Billing Details', 'openbuilder' ),
					'dynamic' => array( 'active' => true ),
				),
			),
		),
		array(
			array(
				'control',
				'billing_details_section_title',
				array(
					'label'   => __( 'Billing details section title', 'openbuilder' ),
					'type'    => 'text',
					'default' => __( 'Billing and Shipping Details', 'openbuilder' ),
					'dynamic' => array( 'active' => true ),
				),
			),
		),
	),
	array(
		'responsive',
		'billing_details_alignment',
		array(
			'label'     => __( 'Billing details alignment', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--billing-details-title-alignment: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'billing_details_form_fields',
		array(
			'label'        => __( 'Billing details form fields', 'openbuilder' ),
			'type'         => 'repeater',
			'fields'       => array(
				'__ops' => array(
					array( 'tabs', 'tabs', array( 'condition' => array( 'repeater_state' => '' ) ) ),
					array( 'tab', 'content_tab', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
					array(
						'control',
						'label',
						array(
							'label'     => __( 'Label', 'openbuilder' ),
							'type'      => 'text',
							'condition' => array( 'repeater_state' => '' ),
							'default'   => '',
						),
					),
					array(
						'control',
						'placeholder',
						array(
							'label'     => __( 'Placeholder', 'openbuilder' ),
							'type'      => 'text',
							'condition' => array( 'repeater_state' => '' ),
							'default'   => '',
						),
					),
					array( 'end_tab' ),
					array( 'tab', 'advanced_tab', array( 'label' => __( 'Advanced', 'openbuilder' ) ) ),
					array(
						'control',
						'default',
						array(
							'label'     => __( 'Default', 'openbuilder' ),
							'type'      => 'text',
							'dynamic'   => array( 'active' => true ),
							'condition' => array( 'repeater_state' => '' ),
							'default'   => '',
						),
					),
					array( 'end_tab' ),
					array( 'end_tabs' ),
					array(
						'control',
						'repeater_state',
						array(
							'type'    => 'hidden',
							'default' => '',
						),
					),
					array(
						'control',
						'locale_notice',
						array(
							'raw'             => __( 'Some field labels depend on the customer country and may be replaced by the store.', 'openbuilder' ),
							'type'            => 'raw_html',
							'content_classes' => 'elementor-descriptor',
							'condition'       => array( 'repeater_state' => 'locale' ),
						),
					),
					array(
						'control',
						'from_billing_notice',
						array(
							'raw'             => __( 'Shipping fields reuse the billing settings where they match.', 'openbuilder' ),
							'type'            => 'raw_html',
							'content_classes' => 'elementor-descriptor',
							'condition'       => array( 'repeater_state' => 'from_billing' ),
						),
					),
				),
			),
			'item_actions' => array(
				'add'       => false,
				'duplicate' => false,
				'remove'    => false,
				'sort'      => false,
			),
			'default'      => array(
				array(
					'field_key'      => 'billing_first_name',
					'field_label'    => __( 'First Name', 'openbuilder' ),
					'label'          => __( 'First Name', 'openbuilder' ),
					'placeholder'    => __( 'First Name', 'openbuilder' ),
					'repeater_state' => '',
				),
				array(
					'field_key'      => 'billing_last_name',
					'field_label'    => __( 'Last Name', 'openbuilder' ),
					'label'          => __( 'Last Name', 'openbuilder' ),
					'placeholder'    => __( 'Last Name', 'openbuilder' ),
					'repeater_state' => '',
				),
				array(
					'field_key'      => 'billing_company',
					'field_label'    => __( 'Company Name', 'openbuilder' ),
					'label'          => __( 'Company Name', 'openbuilder' ),
					'placeholder'    => __( 'Company Name', 'openbuilder' ),
					'repeater_state' => '',
				),
				array(
					'field_key'      => 'billing_country',
					'field_label'    => __( 'Country / Region', 'openbuilder' ),
					'label'          => __( 'Country / Region', 'openbuilder' ),
					'placeholder'    => __( 'Country / Region', 'openbuilder' ),
					'repeater_state' => 'locale',
				),
				array(
					'field_key'      => 'billing_address_1',
					'field_label'    => __( 'Street Address', 'openbuilder' ),
					'label'          => __( 'Street Address', 'openbuilder' ),
					'placeholder'    => __( 'Street Address', 'openbuilder' ),
					'repeater_state' => 'locale',
				),
				array(
					'field_key'      => 'billing_postcode',
					'field_label'    => __( 'Post Code', 'openbuilder' ),
					'label'          => __( 'Post Code', 'openbuilder' ),
					'placeholder'    => __( 'Post Code', 'openbuilder' ),
					'repeater_state' => 'locale',
				),
				array(
					'field_key'      => 'billing_city',
					'field_label'    => __( 'Town / City', 'openbuilder' ),
					'label'          => __( 'Town / City', 'openbuilder' ),
					'placeholder'    => __( 'Town / City', 'openbuilder' ),
					'repeater_state' => 'locale',
				),
				array(
					'field_key'      => 'billing_state',
					'field_label'    => __( 'State', 'openbuilder' ),
					'label'          => __( 'State', 'openbuilder' ),
					'placeholder'    => __( 'State', 'openbuilder' ),
					'repeater_state' => 'locale',
				),
				array(
					'field_key'      => 'billing_phone',
					'field_label'    => __( 'Phone', 'openbuilder' ),
					'label'          => __( 'Phone', 'openbuilder' ),
					'placeholder'    => __( 'Phone', 'openbuilder' ),
					'repeater_state' => '',
				),
				array(
					'field_key'      => 'billing_email',
					'field_label'    => __( 'Email Address', 'openbuilder' ),
					'label'          => __( 'Email Address', 'openbuilder' ),
					'placeholder'    => __( 'Email Address', 'openbuilder' ),
					'repeater_state' => '',
				),
			),
			'title_field'  => '{{{ label }}}',
		),
	),
	array( 'end_section' ),
	array(
		'if',
		array( 'shipping', '!ship_to_billing_address_only' ),
		array(
			array( 'section', 'shipping_details_section', array( 'label' => __( 'Shipping details', 'openbuilder' ) ) ),
			array(
				'control',
				'shipping_details_section_title',
				array(
					'label'   => __( 'Shipping details section title', 'openbuilder' ),
					'type'    => 'text',
					'default' => __( 'Ship to a different address?', 'openbuilder' ),
					'dynamic' => array( 'active' => true ),
				),
			),
			array(
				'control',
				'shipping_details_form_fields',
				array(
					'label'        => __( 'Shipping details form fields', 'openbuilder' ),
					'type'         => 'repeater',
					'fields'       => array(
						'__ops' => array(
							array(
								'control',
								'repeater_state',
								array(
									'type'    => 'hidden',
									'default' => '',
								),
							),
							array(
								'control',
								'label_placeholder_notification',
								array(
									'raw'             => __( 'Label placeholder notification', 'openbuilder' ),
									'type'            => 'raw_html',
									'content_classes' => 'elementor-descriptor',
									'condition'       => array( 'repeater_state' => 'from_billing' ),
								),
							),
							array( 'tabs', 'tabs', array( 'condition' => array( 'repeater_state' => '' ) ) ),
							array( 'tab', 'content_tab', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
							array(
								'control',
								'label',
								array(
									'label'     => __( 'Label', 'openbuilder' ),
									'type'      => 'text',
									'condition' => array( 'repeater_state' => '' ),
									'default'   => '',
								),
							),
							array(
								'control',
								'placeholder',
								array(
									'label'     => __( 'Placeholder', 'openbuilder' ),
									'type'      => 'text',
									'condition' => array( 'repeater_state' => '' ),
									'default'   => '',
								),
							),
							array( 'end_tab' ),
							array( 'tab', 'advanced_tab', array( 'label' => __( 'Advanced', 'openbuilder' ) ) ),
							array(
								'control',
								'default',
								array(
									'label'     => __( 'Default', 'openbuilder' ),
									'type'      => 'text',
									'dynamic'   => array( 'active' => true ),
									'condition' => array( 'repeater_state' => '' ),
									'default'   => '',
								),
							),
							array( 'end_tab' ),
							array( 'end_tabs' ),
							array(
								'control',
								'locale_notice',
								array(
									'raw'             => __( 'Some field labels depend on the customer country and may be replaced by the store.', 'openbuilder' ),
									'type'            => 'raw_html',
									'content_classes' => 'elementor-descriptor',
									'condition'       => array( 'repeater_state' => 'locale' ),
								),
							),
							array(
								'control',
								'from_billing_notice',
								array(
									'raw'             => __( 'Shipping fields reuse the billing settings where they match.', 'openbuilder' ),
									'type'            => 'raw_html',
									'content_classes' => 'elementor-descriptor',
									'condition'       => array( 'repeater_state' => 'from_billing' ),
								),
							),
						),
					),
					'item_actions' => array(
						'add'       => false,
						'duplicate' => false,
						'remove'    => false,
						'sort'      => false,
					),
					'default'      => array(
						array(
							'field_key'      => 'shipping_first_name',
							'field_label'    => __( 'First Name', 'openbuilder' ),
							'label'          => __( 'First Name', 'openbuilder' ),
							'placeholder'    => __( 'First Name', 'openbuilder' ),
							'repeater_state' => '',
						),
						array(
							'field_key'      => 'shipping_last_name',
							'field_label'    => __( 'Last Name', 'openbuilder' ),
							'label'          => __( 'Last Name', 'openbuilder' ),
							'placeholder'    => __( 'Last Name', 'openbuilder' ),
							'repeater_state' => '',
						),
						array(
							'field_key'      => 'shipping_company',
							'field_label'    => __( 'Company Name', 'openbuilder' ),
							'label'          => __( 'Company Name', 'openbuilder' ),
							'placeholder'    => __( 'Company Name', 'openbuilder' ),
							'repeater_state' => '',
						),
						array(
							'field_key'      => 'shipping_country',
							'field_label'    => __( 'Country / Region', 'openbuilder' ),
							'label'          => __( 'Country / Region', 'openbuilder' ),
							'placeholder'    => __( 'Country / Region', 'openbuilder' ),
							'repeater_state' => 'locale',
						),
						array(
							'field_key'      => 'shipping_address_1',
							'field_label'    => __( 'Street Address', 'openbuilder' ),
							'label'          => __( 'Street Address', 'openbuilder' ),
							'placeholder'    => __( 'Street Address', 'openbuilder' ),
							'repeater_state' => 'locale',
						),
						array(
							'field_key'      => 'shipping_postcode',
							'field_label'    => __( 'Post Code', 'openbuilder' ),
							'label'          => __( 'Post Code', 'openbuilder' ),
							'placeholder'    => __( 'Post Code', 'openbuilder' ),
							'repeater_state' => 'locale',
						),
						array(
							'field_key'      => 'shipping_city',
							'field_label'    => __( 'Town / City', 'openbuilder' ),
							'label'          => __( 'Town / City', 'openbuilder' ),
							'placeholder'    => __( 'Town / City', 'openbuilder' ),
							'repeater_state' => 'locale',
						),
						array(
							'field_key'      => 'shipping_state',
							'field_label'    => __( 'State', 'openbuilder' ),
							'label'          => __( 'State', 'openbuilder' ),
							'placeholder'    => __( 'State', 'openbuilder' ),
							'repeater_state' => 'locale',
						),
					),
					'title_field'  => '{{{ label }}}',
				),
			),
			array( 'end_section' ),
		),
		array(),
	),
	array( 'section', 'additional_information_section', array( 'label' => __( 'Additional information', 'openbuilder' ) ) ),
	array(
		'control',
		'additional_information_active',
		array(
			'label'     => __( 'Additional information active', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'selectors' => array( '{{WRAPPER}}' => '--additional-information-display: block;' ),
		),
	),
	array(
		'if',
		'!ship_to_billing_address_only',
		array(),
		array(
			array(
				'control',
				'additional_information_section_title',
				array(
					'label'     => __( 'Additional information section title', 'openbuilder' ),
					'type'      => 'text',
					'default'   => __( 'Additional Information', 'openbuilder' ),
					'dynamic'   => array( 'active' => true ),
					'condition' => array( 'additional_information_active!' => '' ),
				),
			),
			array(
				'responsive',
				'additional_information_alignment',
				array(
					'label'     => __( 'Additional information alignment', 'openbuilder' ),
					'type'      => 'choose',
					'options'   => array(
						'start'  => array(
							'title' => __( 'Start', 'openbuilder' ),
							'icon'  => 'eicon-text-align-left',
						),
						'center' => array(
							'title' => __( 'Center', 'openbuilder' ),
							'icon'  => 'eicon-text-align-center',
						),
						'end'    => array(
							'title' => __( 'End', 'openbuilder' ),
							'icon'  => 'eicon-text-align-right',
						),
					),
					'selectors' => array( '{{WRAPPER}}' => '--additional-fields-title-alignment: {{VALUE}};' ),
					'condition' => array( 'additional_information_active!' => '' ),
				),
			),
		),
	),
	array(
		'control',
		'additional_information_form_fields',
		array(
			'label'        => __( 'Additional information form fields', 'openbuilder' ),
			'type'         => 'repeater',
			'fields'       => array(
				'__ops' => array(
					array( 'tabs', 'additional_information_form_fields_tabs' ),
					array(
						'tab',
						'additional_information_form_fields_content_tab',
						array( 'label' => __( 'Additional information form fields content', 'openbuilder' ) ),
					),
					array(
						'control',
						'label',
						array(
							'label'   => __( 'Label', 'openbuilder' ),
							'type'    => 'text',
							'dynamic' => array( 'active' => true ),
							'default' => '',
						),
					),
					array(
						'control',
						'placeholder',
						array(
							'label'   => __( 'Placeholder', 'openbuilder' ),
							'type'    => 'text',
							'dynamic' => array( 'active' => true ),
							'default' => '',
						),
					),
					array( 'end_tab' ),
					array(
						'tab',
						'additional_information_form_fields_advanced_tab',
						array( 'label' => __( 'Additional information form fields advanced', 'openbuilder' ) ),
					),
					array(
						'control',
						'default',
						array(
							'label'   => __( 'Default', 'openbuilder' ),
							'type'    => 'text',
							'dynamic' => array( 'active' => true ),
							'default' => '',
						),
					),
					array( 'end_tab' ),
					array( 'end_tabs' ),
				),
			),
			'item_actions' => array(
				'add'       => false,
				'duplicate' => false,
				'remove'    => false,
				'sort'      => false,
			),
			'default'      => array(
				array(
					'field_key'   => 'order_comments',
					'field_label' => __( 'Order Notes', 'openbuilder' ),
					'label'       => __( 'Order Notes', 'openbuilder' ),
					'placeholder' => __( 'Notes about your order, e.g. special notes for delivery.', 'openbuilder' ),
				),
			),
			'title_field'  => '{{{ label }}}',
			'condition'    => array( 'additional_information_active!' => '' ),
		),
	),
	array( 'end_section' ),
	array(
		'if',
		'signup_and_login_from_checkout',
		array(
			array( 'section', 'create_account_section', array( 'label' => __( 'Create account', 'openbuilder' ) ) ),
			array(
				'control',
				'create_account_text',
				array(
					'label'   => __( 'Create account text', 'openbuilder' ),
					'type'    => 'text',
					'default' => __( 'Create an account?', 'openbuilder' ),
					'dynamic' => array( 'active' => true ),
				),
			),
			array( 'end_section' ),
		),
		array(),
	),
	array( 'section', 'order_summary_section', array( 'label' => __( 'Order summary', 'openbuilder' ) ) ),
	array(
		'control',
		'order_summary_section_title',
		array(
			'label'   => __( 'Order summary section title', 'openbuilder' ),
			'type'    => 'text',
			'default' => __( 'Your Order', 'openbuilder' ),
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'responsive',
		'order_summary_alignment',
		array(
			'label'     => __( 'Order summary alignment', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--order-review-title-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'if',
		'coupons',
		array(
			array( 'section', 'coupon_section', array( 'label' => __( 'Coupon', 'openbuilder' ) ) ),
			array(
				'control',
				'coupon_section_display',
				array(
					'label'     => __( 'Coupon section display', 'openbuilder' ),
					'label_on'  => __( 'Yes', 'openbuilder' ),
					'label_off' => __( 'No', 'openbuilder' ),
					'type'      => 'switcher',
					'default'   => 'yes',
				),
			),
			array(
				'control',
				'coupon_section_title_text',
				array(
					'label'     => __( 'Coupon section title text', 'openbuilder' ),
					'type'      => 'text',
					'default'   => __( 'Have a coupon?', 'openbuilder' ),
					'dynamic'   => array( 'active' => true ),
					'condition' => array( 'coupon_section_display' => 'yes' ),
				),
			),
			array(
				'control',
				'coupon_section_title_link_text',
				array(
					'label'     => __( 'Coupon section title link text', 'openbuilder' ),
					'type'      => 'text',
					'default'   => __( 'Click here to enter your coupon code', 'openbuilder' ),
					'dynamic'   => array( 'active' => true ),
					'condition' => array( 'coupon_section_display' => 'yes' ),
				),
			),
			array(
				'responsive',
				'coupon_alignment',
				array(
					'label'     => __( 'Coupon alignment', 'openbuilder' ),
					'type'      => 'choose',
					'options'   => array(
						'start'  => array(
							'title' => __( 'Start', 'openbuilder' ),
							'icon'  => 'eicon-text-align-left',
						),
						'center' => array(
							'title' => __( 'Center', 'openbuilder' ),
							'icon'  => 'eicon-text-align-center',
						),
						'end'    => array(
							'title' => __( 'End', 'openbuilder' ),
							'icon'  => 'eicon-text-align-right',
						),
					),
					'selectors' => array( '{{WRAPPER}}' => '--coupon-title-alignment: {{VALUE}};' ),
					'condition' => array( 'coupon_section_display' => 'yes' ),
				),
			),
			array(
				'responsive',
				'coupon_button_title',
				array(
					'label'     => __( 'Coupon button title', 'openbuilder' ),
					'type'      => 'heading',
					'separator' => 'before',
					'condition' => array( 'coupon_section_display' => 'yes' ),
				),
			),
			array(
				'responsive',
				'coupon_button_alignment',
				array(
					'label'                => __( 'Coupon button alignment', 'openbuilder' ),
					'type'                 => 'choose',
					'options'              => array(
						'start'   => array(
							'title' => __( 'Start', 'openbuilder' ),
							'icon'  => 'eicon-text-align-left',
						),
						'center'  => array(
							'title' => __( 'Center', 'openbuilder' ),
							'icon'  => 'eicon-text-align-center',
						),
						'end'     => array(
							'title' => __( 'End', 'openbuilder' ),
							'icon'  => 'eicon-text-align-right',
						),
						'justify' => array(
							'title' => __( 'Justify', 'openbuilder' ),
							'icon'  => 'eicon-text-align-justify',
						),
					),
					'selectors'            => array( '{{WRAPPER}} .coupon-container-grid' => '{{VALUE}}' ),
					'selectors_dictionary' => array(
						'start'   => '--coupon-button-alignment: start;',
						'center'  => '--coupon-button-alignment: center;',
						'end'     => '--coupon-button-alignment: end;',
						'justify' => '--coupon-button-alignment: justify; --coupon-button-width: 100%;',
					),
					'condition'            => array( 'coupon_section_display' => 'yes' ),
				),
			),
			array(
				'control',
				'coupon_button_alignment_note',
				array(
					'raw'             => __( 'Alignment applies when the button sits on its own line.', 'openbuilder' ),
					'type'            => 'raw_html',
					'content_classes' => 'elementor-descriptor',
					'condition'       => array( 'coupon_section_display' => 'yes' ),
				),
			),
			array( 'end_section' ),
		),
		array(),
	),
	array( 'section', 'payment_section', array( 'label' => __( 'Payment', 'openbuilder' ) ) ),
	array(
		'control',
		'terms_conditions_heading',
		array(
			'label' => __( 'Terms conditions heading', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'terms_conditions_message_text',
		array(
			'label'       => __( 'Terms conditions message text', 'openbuilder' ),
			'type'        => 'text',
			'label_block' => true,
			'default'     => __( 'I have read and agree to the website', 'openbuilder' ),
			'dynamic'     => array( 'active' => true ),
		),
	),
	array(
		'control',
		'terms_conditions_link_text',
		array(
			'label'       => __( 'Terms conditions link text', 'openbuilder' ),
			'type'        => 'text',
			'label_block' => true,
			'default'     => __( 'terms and conditions', 'openbuilder' ),
			'dynamic'     => array( 'active' => true ),
		),
	),
	array(
		'control',
		'purchase_buttom_heading',
		array(
			'label' => __( 'Purchase buttom heading', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'responsive',
		'purchase_button_alignment',
		array(
			'label'                => __( 'Purchase button alignment', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'   => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'     => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'selectors'            => array( '{{WRAPPER}} .woocommerce-checkout' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'   => '--place-order-title-alignment: flex-start; --purchase-button-width: fit-content;',
				'center'  => '--place-order-title-alignment: center; --purchase-button-width: fit-content;',
				'end'     => '--place-order-title-alignment: flex-end; --purchase-button-width: fit-content;',
				'justify' => '--place-order-title-alignment: stretch; --purchase-button-width: 100%;',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_style',
		array(
			'label' => __( 'Checkout tabs', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'sections_background_color',
		array(
			'label'     => __( 'Sections background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-background-color: {{VALUE}};' ),
		),
	),
	array(
		'if',
		'shipping',
		array(
			array(
				'group',
				'box-shadow',
				array(
					'name'     => 'section_normal_box_shadow',
					'selector' => '{{WRAPPER}} .e-woocommerce-login-section, {{WRAPPER}} .woocommerce-checkout #customer_details .col-1, {{WRAPPER}} .woocommerce-additional-fields, {{WRAPPER}} .e-checkout__order_review, {{WRAPPER}} .e-coupon-box, {{WRAPPER}} .woocommerce-checkout #payment, {{WRAPPER}} .woocommerce-shipping-fields .shipping_address',
				),
			),
		),
		array(
			array(
				'group',
				'box-shadow',
				array(
					'name'     => 'section_normal_box_shadow',
					'selector' => '{{WRAPPER}} .e-woocommerce-login-section, {{WRAPPER}} .woocommerce-checkout #customer_details .col-1, {{WRAPPER}} .woocommerce-additional-fields, {{WRAPPER}} .e-checkout__order_review, {{WRAPPER}} .e-coupon-box, {{WRAPPER}} .woocommerce-checkout #payment',
				),
			),
		),
	),
	array(
		'control',
		'sections_border_type',
		array(
			'label'     => __( 'Sections border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--sections-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'if',
		'shipping',
		array(
			array(
				'responsive',
				'sections_border_width',
				array(
					'label'      => __( 'Sections border width', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .e-woocommerce-login-section, {{WRAPPER}} .woocommerce-checkout #customer_details .col-1, {{WRAPPER}} .woocommerce-additional-fields, {{WRAPPER}} .e-checkout__order_review, {{WRAPPER}} .e-coupon-box, {{WRAPPER}} .woocommerce-checkout #payment, {{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
					'condition'  => array( 'sections_border_type!' => 'none' ),
				),
			),
		),
		array(
			array(
				'responsive',
				'sections_border_width',
				array(
					'label'      => __( 'Sections border width', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .e-woocommerce-login-section, {{WRAPPER}} .woocommerce-checkout #customer_details .col-1, {{WRAPPER}} .woocommerce-additional-fields, {{WRAPPER}} .e-checkout__order_review, {{WRAPPER}} .e-coupon-box, {{WRAPPER}} .woocommerce-checkout #payment' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
					'condition'  => array( 'sections_border_type!' => 'none' ),
				),
			),
		),
	),
	array(
		'control',
		'sections_border_color',
		array(
			'label'     => __( 'Sections border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-border-color: {{VALUE}};' ),
			'condition' => array( 'sections_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'sections_border_radius',
		array(
			'label'      => __( 'Sections border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'sections_padding',
		array(
			'label'      => __( 'Sections padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}'                              => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .woocommerce-shipping-fields' => '--shipping-heading-padding-start: {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'sections_margin',
		array(
			'label'      => __( 'Sections margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_typography',
		array(
			'label' => __( 'Checkout tabs typography', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'sections_typography',
		array(
			'label' => __( 'Sections typography', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'sections_title_color',
		array(
			'label'     => __( 'Sections title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_titles_typography',
			'selector' => '{{WRAPPER}} h3#order_review_heading, {{WRAPPER}} .woocommerce-billing-fields h3, {{WRAPPER}} .woocommerce-additional-fields h3',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'sections_titles_text_shadow',
			'selector' => '{{WRAPPER}} h3#order_review_heading, {{WRAPPER}} .woocommerce-billing-fields h3, {{WRAPPER}} .woocommerce-additional-fields h3',
		),
	),
	array(
		'responsive',
		'sections_title_spacing',
		array(
			'label'      => __( 'Sections title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--sections-title-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'sections_secondary_typography',
		array(
			'label'     => __( 'Sections secondary typography', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'sections_secondary_title_color',
		array(
			'label'     => __( 'Sections secondary title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-secondary-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_secondary_titles_typography',
			'selector' => '{{WRAPPER}} .e-checkout-secondary-title',
		),
	),
	array(
		'responsive',
		'sections_secondary_title_spacing',
		array(
			'label'      => __( 'Sections secondary title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--sections-secondary-title-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'sections_descriptions_title',
		array(
			'label'     => __( 'Sections descriptions title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'sections_descriptions_color',
		array(
			'label'     => __( 'Sections descriptions color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-descriptions-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_descriptions_typography',
			'selector' => '{{WRAPPER}} .e-description',
		),
	),
	array(
		'responsive',
		'sections_descriptions_spacing',
		array(
			'label'      => __( 'Sections descriptions spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--sections-descriptions-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'sections_messages_title',
		array(
			'label'     => __( 'Sections messages title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'sections_messages_color',
		array(
			'label'     => __( 'Sections messages color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-messages-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_messages_typography',
			'selector' => '{{WRAPPER}} .woocommerce-checkout #payment .payment_box, {{WRAPPER}} .woocommerce-privacy-policy-text p, {{WRAPPER}} .e-checkout-message',
		),
	),
	array(
		'control',
		'sections_checkboxes_title',
		array(
			'label'     => __( 'Sections checkboxes title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'sections_checkboxes_color',
		array(
			'label'     => __( 'Sections checkboxes color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-checkboxes-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_checkboxes_typography',
			'selector' => '{{WRAPPER}} .woocommerce-form__label-for-checkbox span',
		),
	),
	array(
		'control',
		'sections_radio_buttons_title',
		array(
			'label'     => __( 'Sections radio buttons title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'sections_radio_buttons_color',
		array(
			'label'     => __( 'Sections radio buttons color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-radio-buttons-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_radio_buttons_typography',
			'selector' => '{{WRAPPER}} .wc_payment_method label, {{WRAPPER}} #shipping_method li label',
		),
	),
	array(
		'control',
		'sections_links_title',
		array(
			'label'     => __( 'Sections links title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'links_colors' ),
	array( 'tab', 'links_normal_colors', array( 'label' => __( 'Links normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'links_normal_color',
		array(
			'label'     => __( 'Links normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--links-normal-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'links_hover_colors', array( 'label' => __( 'Links hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'links_hover_color',
		array(
			'label'     => __( 'Links hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--links-hover-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_forms',
		array(
			'label' => __( 'Checkout tabs forms', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'forms_columns_gap',
		array(
			'label'      => __( 'Forms columns gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-columns-gap-padding: calc( {{SIZE}}{{UNIT}}/2 ); --forms-columns-gap-margin: calc( -{{SIZE}}{{UNIT}}/2 );',
			),
		),
	),
	array(
		'responsive',
		'forms_rows_gap',
		array(
			'label'      => __( 'Forms rows gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--forms-rows-gap: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'forms_label_title',
		array(
			'label' => __( 'Forms label title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'forms_label_color',
		array(
			'label'     => __( 'Forms label color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-labels-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'forms_label_typography',
			'selector' => '{{WRAPPER}} .woocommerce-billing-fields .form-row label, {{WRAPPER}} .woocommerce-shipping-fields .form-row label, {{WRAPPER}} .woocommerce-additional-fields .form-row label, {{WRAPPER}} .e-woocommerce-login-anchor .form-row label, {{WRAPPER}} .e-coupon-anchor-description',
		),
	),
	array(
		'responsive',
		'forms_label_spacing',
		array(
			'label'      => __( 'Forms label spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--forms-label-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'forms_field_title',
		array(
			'label' => __( 'Forms field title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'forms_field_typography',
			'selector' => '{{WRAPPER}} #customer_details .input-text, {{WRAPPER}} #customer_details .form-row textarea, {{WRAPPER}} #customer_details .form-row select, {{WRAPPER}} .e-woocommerce-login-anchor .input-text, {{WRAPPER}} #coupon_code, {{WRAPPER}} ::placeholder, {{WRAPPER}} .select2-container--default .select2-selection--single, .select2-results__option',
		),
	),
	array( 'tabs', 'forms_fields_styles' ),
	array( 'tab', 'forms_fields_normal_styles', array( 'label' => __( 'Forms fields normal styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_fields_normal_color',
		array(
			'label'     => __( 'Forms fields normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}' => '--forms-fields-normal-color: {{VALUE}};',
				'.e-woo-select2-wrapper .select2-results__option' => 'color: {{VALUE}};',
				'{{WRAPPER}} .select2-container--default .select2-selection--single .select2-selection__arrow b' => 'border-color: {{VALUE}} transparent transparent transparent;',
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_fields_normal_background',
			'selector' => '{{WRAPPER}} .woocommerce #customer_details .form-row .input-text, {{WRAPPER}}  .woocommerce #customer_details .form-row textarea, {{WRAPPER}} .woocommerce form #customer_details select, {{WRAPPER}} .woocommerce .e-woocommerce-login-anchor .form-row .input-text, {{WRAPPER}} #coupon_code, {{WRAPPER}} .select2-container--default .select2-selection--single, {{WRAPPER}} .woocommerce-checkout #payment .payment_methods .payment_box',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_fields_normal_box_shadow',
			'selector' => '{{WRAPPER}} #customer_details .input-text, {{WRAPPER}}  #customer_details .form-row textarea, {{WRAPPER}} .woocommerce form #customer_details select, {{WRAPPER}} .e-woocommerce-login-anchor .input-text, {{WRAPPER}} #coupon_code, {{WRAPPER}} .select2-container--default .select2-selection--single',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'forms_fields_focus_styles', array( 'label' => __( 'Forms fields focus styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_fields_focus_color',
		array(
			'label'     => __( 'Forms fields focus color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}' => '--forms-fields-focus-color: {{VALUE}}',
				'.e-woo-select2-wrapper .select2-results__option:focus' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_fields_focus_background',
			'selector' => '{{WRAPPER}} .woocommerce #customer_details .form-row .input-text:focus, {{WRAPPER}}  .woocommerce #customer_details .form-row textarea:focus, {{WRAPPER}} #customer_details select:focus, {{WRAPPER}} .woocommerce .e-woocommerce-login-anchor .form-row .input-text:focus, {{WRAPPER}} #coupon_code:focus, {{WRAPPER}} .select2-container--default .select2-selection--single:focus',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_fields_focus_box_shadow',
			'selector' => '{{WRAPPER}} #customer_details .input-text:focus, {{WRAPPER}} #customer_details textarea:focus, {{WRAPPER}} #customer_details select:focus, {{WRAPPER}} .e-woocommerce-login-anchor .input-text:focus, {{WRAPPER}} #coupon_code:focus, {{WRAPPER}} .select2-container--default .select2-selection--single:focus',
		),
	),
	array(
		'control',
		'forms_fields_focus_border_color',
		array(
			'label'     => __( 'Forms fields focus border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce #customer_details .form-row .input-text:focus, {{WRAPPER}}  .woocommerce #customer_details .form-row textarea:focus, {{WRAPPER}} #customer_details select:focus, {{WRAPPER}} .woocommerce .e-woocommerce-login-anchor .form-row .input-text:focus, {{WRAPPER}} #coupon_code:focus, {{WRAPPER}} .select2-container--default .select2-selection--single:focus' => 'border-color: {{VALUE}}',
			),
			'condition' => array( 'forms_fields_border_border!' => '' ),
		),
	),
	array(
		'control',
		'forms_fields_focus_transition_duration',
		array(
			'label'     => __( 'Forms fields focus transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--forms-fields-focus-transition-duration: {{SIZE}}ms' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'forms_fields_border',
			'selector'  => '{{WRAPPER}} .woocommerce #customer_details .form-row .input-text, {{WRAPPER}}  .woocommerce #customer_details .form-row textarea, {{WRAPPER}} .woocommerce form #customer_details select, {{WRAPPER}} .woocommerce .e-woocommerce-login-anchor .form-row .input-text, {{WRAPPER}} #coupon_code, {{WRAPPER}} .select2-container--default .select2-selection--single',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'forms_fields_border_radius',
		array(
			'label'      => __( 'Forms fields border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-fields-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'forms_fields_padding',
		array(
			'label'      => __( 'Forms fields padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-fields-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .select2-container--default .select2-selection--single .select2-selection__rendered' => 'line-height: calc( ({{TOP}}{{UNIT}}*2) + 16px ); padding-left: {{LEFT}}{{UNIT}}; padding-right: {{RIGHT}}{{UNIT}};',
				'{{WRAPPER}} .select2-container--default .select2-selection--single .select2-selection__arrow' => 'height: calc( ({{TOP}}{{UNIT}}*2) + 16px ); right: {{RIGHT}}{{UNIT}};',
				'{{WRAPPER}} .select2-container--default .select2-selection--single' => 'height: auto;',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'forms_button_title',
		array(
			'label' => __( 'Forms button title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'forms_button_typography',
			'selector' => '{{WRAPPER}} .woocommerce-button',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'forms_button_text_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-button',
		),
	),
	array( 'tabs', 'forms_buttons_styles' ),
	array( 'tab', 'forms_buttons_normal_styles', array( 'label' => __( 'Forms buttons normal styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_buttons_normal_text_color',
		array(
			'label'     => __( 'Forms buttons normal text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-normal-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_buttons_normal_background',
			'selector' => '{{WRAPPER}} .woocommerce-button',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_buttons_normal_box_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-button',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'forms_buttons_hover_styles', array( 'label' => __( 'Forms buttons hover styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_buttons_hover_text_color',
		array(
			'label'     => __( 'Forms buttons hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-hover-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_buttons_hover_background',
			'selector' => '{{WRAPPER}} .woocommerce-button:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_buttons_focus_box_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-button:hover',
		),
	),
	array(
		'control',
		'forms_buttons_hover_border_color',
		array(
			'label'     => __( 'Forms buttons hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-apply-coupon:hover, {{WRAPPER}} .woocommerce-form-login__submit:hover' => 'border-color: {{VALUE}}',
			),
			'condition' => array( 'forms_buttons_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'forms_buttons_hover_transition_duration',
		array(
			'label'     => __( 'Forms buttons hover transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-hover-transition-duration: {{SIZE}}ms' ),
		),
	),
	array(
		'control',
		'forms_buttons_hover_animation',
		array(
			'label' => __( 'Forms buttons hover animation', 'openbuilder' ),
			'type'  => 'hover_animation',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'forms_buttons_border_type',
		array(
			'label'     => __( 'Forms buttons border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'forms_buttons_border_width',
		array(
			'label'      => __( 'Forms buttons border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-apply-coupon, {{WRAPPER}} .woocommerce-form-login__submit' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'forms_buttons_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'forms_buttons_border_color',
		array(
			'label'     => __( 'Forms buttons border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} ' => '--forms-buttons-border-color: {{VALUE}};' ),
			'condition' => array( 'forms_buttons_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'forms_buttons_border_radius',
		array(
			'label'      => __( 'Forms buttons border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-buttons-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'forms_buttons_padding',
		array(
			'label'      => __( 'Forms buttons padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; width: auto;',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_order_summary',
		array(
			'label' => __( 'Checkout tabs order summary', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'order_summary_rows_gap',
		array(
			'label'      => __( 'Order summary rows gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--order-summary-rows-gap-top: calc( {{SIZE}}{{UNIT}}/2 ); --order-summary-rows-gap-bottom: calc( {{SIZE}}{{UNIT}}/2 );',
			),
		),
	),
	array(
		'control',
		'order_summary_items_title',
		array(
			'label' => __( 'Order summary items title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_items_color',
		array(
			'label'     => __( 'Order summary items color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-items-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_items_typography',
			'selector' => '{{WRAPPER}} .woocommerce-checkout-review-order-table .cart_item td',
		),
	),
	array(
		'control',
		'order_summary_variations_title',
		array(
			'label' => __( 'Order summary variations title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_variations_color',
		array(
			'label'     => __( 'Order summary variations color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-variations-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_variations_typography',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
			'selector' => '{{WRAPPER}} .product-name .variation',
		),
	),
	array(
		'control',
		'order_summary_items_divider_title',
		array(
			'label' => __( 'Order summary items divider title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_items_divider_color',
		array(
			'label'     => __( 'Order summary items divider color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-items-divider-color: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'order_summary_items_divider_weight',
		array(
			'label'      => __( 'Order summary items divider weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--order-summary-items-divider-weight: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'order_summary_totals_title',
		array(
			'label' => __( 'Order summary totals title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_totals_color',
		array(
			'label'     => __( 'Order summary totals color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-totals-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_totals_typography',
			'selector' => '{{WRAPPER}} .woocommerce-checkout-review-order-table thead tr th, {{WRAPPER}} .woocommerce-checkout-review-order-table tfoot tr th, {{WRAPPER}} .woocommerce-checkout-review-order-table tfoot tr td',
		),
	),
	array(
		'control',
		'order_summary_dividers_total_title',
		array(
			'label' => __( 'Order summary dividers total title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_totals_divider_color',
		array(
			'label'     => __( 'Order summary totals divider color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-totals-divider-color: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'order_summary_totals_divider_weight',
		array(
			'label'      => __( 'Order summary totals divider weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--order-summary-totals-divider-weight: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_purchase_button',
		array(
			'label' => __( 'Checkout tabs purchase button', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'purchase_button_typography',
			'selector' => '{{WRAPPER}} .woocommerce #payment #place_order',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'purchase_button_text_shadow',
			'selector' => '{{WRAPPER}} .woocommerce #payment #place_order',
		),
	),
	array( 'tabs', 'purchase_button_styles' ),
	array( 'tab', 'purchase_button_normal_styles', array( 'label' => __( 'Purchase button normal styles', 'openbuilder' ) ) ),
	array(
		'control',
		'purchase_button_normal_text_color',
		array(
			'label'     => __( 'Purchase button normal text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--purchase-button-normal-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'purchase_button_normal_background',
			'selector' => '{{WRAPPER}} #payment #place_order',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'purchase_button_normal_box_shadow',
			'selector' => '{{WRAPPER}} #place_order',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'purchase_button_hover_styles', array( 'label' => __( 'Purchase button hover styles', 'openbuilder' ) ) ),
	array(
		'control',
		'purchase_button_hover_text_color',
		array(
			'label'     => __( 'Purchase button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--purchase-button-hover-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'purchase_button_hover_background',
			'selector' => '{{WRAPPER}} #payment #place_order:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'purchase_button_hover_box_shadow',
			'selector' => '{{WRAPPER}} #place_order:hover',
		),
	),
	array(
		'control',
		'purchase_button_hover_border_color',
		array(
			'label'     => __( 'Purchase button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--purchase-button-hover-border-color: {{VALUE}}' ),
			'condition' => array( 'purchase_button_border_border!' => '' ),
		),
	),
	array(
		'control',
		'purchase_button_hover_transition_duration',
		array(
			'label'     => __( 'Purchase button hover transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--purchase-button-hover-transition-duration: {{SIZE}}ms' ),
		),
	),
	array(
		'control',
		'purchase_button_hover_animation',
		array(
			'label'              => __( 'Purchase button hover animation', 'openbuilder' ),
			'type'               => 'hover_animation',
			'frontend_available' => true,
			'render_type'        => 'template',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'purchase_button_border',
			'selector'  => '{{WRAPPER}} #place_order',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'purchase_button_border_radius',
		array(
			'label'      => __( 'Purchase button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--purchase-button-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'purchase_button_padding',
		array(
			'label'      => __( 'Purchase button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--purchase-button-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; --purchase-button-width: fit-content;',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_customize',
		array(
			'label' => __( 'Checkout tabs customize', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'section_checkout_show_customize_elements',
		array(
			'label'       => __( 'Section checkout show customize elements', 'openbuilder' ),
			'type'        => 'select2',
			'multiple'    => true,
			'options'     => array(
				'customize_returning_customer' => __( 'Customize returning customer', 'openbuilder' ),
				'customize_billing_details'    => __( 'Customize billing details', 'openbuilder' ),
				'customize_additional_info'    => __( 'Customize additional info', 'openbuilder' ),
				'customize_shipping_address'   => __( 'Customize shipping address', 'openbuilder' ),
				'customize_order_summary'      => __( 'Customize order summary', 'openbuilder' ),
				'customize_coupon'             => __( 'Customize coupon', 'openbuilder' ),
				'customize_payment'            => __( 'Customize payment', 'openbuilder' ),
			),
			'render_type' => 'ui',
			'label_block' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_customize_returning_customer',
		array(
			'label'     => __( 'Checkout tabs customize returning customer', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_checkout_show_customize_elements' => 'customize_returning_customer' ),
		),
	),
	array(
		'control',
		'returning_customers_section_title',
		array(
			'label' => __( 'Returning customers section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'customize_returning_customer_background_color',
		array(
			'label'     => __( 'Customize returning customer background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => '--sections-background-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'returning_customers_section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-woocommerce-login-section',
		),
	),
	array(
		'control',
		'returning_customers_border_type',
		array(
			'label'     => __( 'Returning customers border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => '--sections-border-type: {{VALUE}};',
			),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'returning_customers_border_width',
		array(
			'label'      => __( 'Returning customers border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'returning_customers_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'returning_customers_border_color',
		array(
			'label'     => __( 'Returning customers border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => '--sections-border-color: {{VALUE}};',
			),
			'condition' => array( 'returning_customers_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'returning_customers_border_radius',
		array(
			'label'      => __( 'Returning customers border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'returning_customers_padding',
		array(
			'label'      => __( 'Returning customers padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'returning_customers_margin',
		array(
			'label'      => __( 'Returning customers margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'returning_customers_secondary_title',
		array(
			'label' => __( 'Returning customers secondary title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'returning_customers_secondary_title_color',
		array(
			'label'     => __( 'Returning customers secondary title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-form-login-toggle' => '--sections-secondary-title-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'returning_customers_content_typography',
			'selector' => '{{WRAPPER}} .woocommerce-form-login-toggle',
		),
	),
	array(
		'control',
		'returning_customers_description_title',
		array(
			'label' => __( 'Returning customers description title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'returning_customers_description_color',
		array(
			'label'     => __( 'Returning customers description color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-woocommerce-login-nudge' => '--sections-descriptions-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'returning_customers_description_typography',
			'selector' => '{{WRAPPER}} .e-woocommerce-login-nudge.e-description',
		),
	),
	array(
		'control',
		'returning_customers_checkboxes_title',
		array(
			'label' => __( 'Returning customers checkboxes title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'returning_customers_checkboxes_color',
		array(
			'label'     => __( 'Returning customers checkboxes color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-woocommerce-login-section' => '--sections-checkboxes-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'returning_customers_checkboxes_typography',
			'selector' => '{{WRAPPER}} .e-woocommerce-login-section .woocommerce-form__label-for-checkbox span',
		),
	),
	array(
		'control',
		'returning_customers_link_title',
		array(
			'label' => __( 'Returning customers link title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array( 'tabs', 'returning_customers_links' ),
	array( 'tab', 'returning_customers_normal_links', array( 'label' => __( 'Returning customers normal links', 'openbuilder' ) ) ),
	array(
		'control',
		'returning_customers_normal_links_color',
		array(
			'label'     => __( 'Returning customers normal links color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-woocommerce-login-section' => '--links-normal-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'returning_customers_hover_links', array( 'label' => __( 'Returning customers hover links', 'openbuilder' ) ) ),
	array(
		'control',
		'returning_customers_hover_links_color',
		array(
			'label'     => __( 'Returning customers hover links color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-woocommerce-login-section' => '--links-hover-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_customize_billing_details',
		array(
			'label'     => __( 'Checkout tabs customize billing details', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_checkout_show_customize_elements' => 'customize_billing_details' ),
		),
	),
	array(
		'control',
		'customize_billing_details_section_title',
		array(
			'label' => __( 'Customize billing details section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'customize_billing_details_background_color',
		array(
			'label'     => __( 'Customize billing details background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .col2-set .col-1' => '--sections-background-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'billing_details_section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-checkout__column-start .col2-set .col-1',
		),
	),
	array(
		'control',
		'billing_details_border_type',
		array(
			'label'     => __( 'Billing details border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}} .col2-set .col-1' => '--sections-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'billing_details_border_width',
		array(
			'label'      => __( 'Billing details border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-checkout__column-start #customer_details .col-1' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'billing_details_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'billing_details_border_color',
		array(
			'label'     => __( 'Billing details border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .col2-set .col-1' => '--sections-border-color: {{VALUE}}' ),
			'condition' => array( 'billing_details_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'billing_details_border_radius',
		array(
			'label'      => __( 'Billing details border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .col2-set .col-1' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'billing_details_padding',
		array(
			'label'      => __( 'Billing details padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .col2-set .col-1' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'billing_details_margin',
		array(
			'label'      => __( 'Billing details margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .col2-set .col-1' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'billing_details_titles_title',
		array(
			'label' => __( 'Billing details titles title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'billing_details_titles_color',
		array(
			'label'     => __( 'Billing details titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .col2-set .col-1' => '--sections-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'billing_details_titles_typography',
			'selector' => '{{WRAPPER}} .woocommerce-billing-fields h3',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'billing_details_titles_text_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-billing-fields h3',
		),
	),
	array(
		'control',
		'billing_details_checkboxes_title',
		array(
			'label' => __( 'Billing details checkboxes title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'billing_details_checkboxes_color',
		array(
			'label'     => __( 'Billing details checkboxes color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .col2-set .col-1' => '--sections-checkboxes-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'billing_details_checkboxes_typography',
			'selector' => '{{WRAPPER}} .col2-set .col-1 .woocommerce-form__label-for-checkbox span',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_customize_additional_info',
		array(
			'label'     => __( 'Checkout tabs customize additional info', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_checkout_show_customize_elements' => 'customize_additional_info' ),
		),
	),
	array(
		'control',
		'customize_additional_information_section_title',
		array(
			'label' => __( 'Customize additional information section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'customize_additional_information_background_color',
		array(
			'label'     => __( 'Customize additional information background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => '--sections-background-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'additional_information_section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-additional-fields',
		),
	),
	array(
		'control',
		'additional_information_border_type',
		array(
			'label'     => __( 'Additional information border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => '--sections-border-type: {{VALUE}};',
			),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'additional_information_border_width',
		array(
			'label'      => __( 'Additional information border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'additional_information_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'additional_information_border_color',
		array(
			'label'     => __( 'Additional information border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => '--sections-border-color: {{VALUE}};',
			),
			'condition' => array( 'additional_information_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'additional_information_border_radius',
		array(
			'label'      => __( 'Additional information border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'additional_information_padding',
		array(
			'label'      => __( 'Additional information padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'additional_information_margin',
		array(
			'label'      => __( 'Additional information margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				'{{WRAPPER}}.e-checkout-layout-one-column .e-checkout__container' => 'grid-row-gap: {{BOTTOM}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'additional_information_titles_title',
		array(
			'label' => __( 'Additional information titles title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'additional_information_titles_color',
		array(
			'label'     => __( 'Additional information titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-additional-fields' => '--sections-title-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'additional_information_titles_typography',
			'selector' => '{{WRAPPER}} .woocommerce-additional-fields h3',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'additional_information_titles_text_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-additional-fields h3',
		),
	),
	array( 'end_section' ),
	array(
		'if',
		'shipping',
		array(
			array(
				'section',
				'section_checkout_tabs_customize_shipping_address',
				array(
					'label'     => __( 'Checkout tabs customize shipping address', 'openbuilder' ),
					'tab'       => 'style',
					'condition' => array( 'section_checkout_show_customize_elements' => 'customize_shipping_address' ),
				),
			),
			array(
				'control',
				'shipping_address_section_title',
				array(
					'label' => __( 'Shipping address section title', 'openbuilder' ),
					'type'  => 'heading',
				),
			),
			array(
				'control',
				'customize_shipping_address_background_color',
				array(
					'label'     => __( 'Customize shipping address background color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array(
						'{{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => '--sections-background-color: {{VALUE}};',
					),
				),
			),
			array(
				'group',
				'box-shadow',
				array(
					'name'     => 'shipping_address_section_normal_box_shadow',
					'selector' => '{{WRAPPER}} .woocommerce-shipping-fields .shipping_address',
				),
			),
			array(
				'control',
				'shipping_address_border_type',
				array(
					'label'     => __( 'Shipping address border type', 'openbuilder' ),
					'type'      => 'select',
					'options'   => array(
						'none'   => __( 'None', 'openbuilder' ),
						'solid'  => __( 'Solid', 'openbuilder' ),
						'double' => __( 'Double', 'openbuilder' ),
						'dotted' => __( 'Dotted', 'openbuilder' ),
						'dashed' => __( 'Dashed', 'openbuilder' ),
						'groove' => __( 'Groove', 'openbuilder' ),
					),
					'selectors' => array(
						'{{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => '--sections-border-type: {{VALUE}};',
					),
					'separator' => 'before',
				),
			),
			array(
				'responsive',
				'shipping_address_border_width',
				array(
					'label'      => __( 'Shipping address border width', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
					'condition'  => array( 'shipping_address_border_type!' => 'none' ),
				),
			),
			array(
				'control',
				'shipping_address_border_color',
				array(
					'label'     => __( 'Shipping address border color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array(
						'{{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => '--sections-border-color: {{VALUE}}',
					),
					'condition' => array( 'shipping_address_border_type!' => 'none' ),
				),
			),
			array(
				'responsive',
				'shipping_address_border_radius',
				array(
					'label'      => __( 'Shipping address border radius', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
				),
			),
			array(
				'responsive',
				'shipping_address_padding',
				array(
					'label'      => __( 'Shipping address padding', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
				),
			),
			array(
				'responsive',
				'shipping_address_margin',
				array(
					'label'      => __( 'Shipping address margin', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .woocommerce-shipping-fields .shipping_address' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
					'separator'  => 'after',
				),
			),
			array(
				'control',
				'shipping_address_checkboxes_title',
				array(
					'label'     => __( 'Shipping address checkboxes title', 'openbuilder' ),
					'type'      => 'heading',
					'separator' => 'before',
				),
			),
			array(
				'control',
				'shipping_address_checkboxes_color',
				array(
					'label'     => __( 'Shipping address checkboxes color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array(
						'{{WRAPPER}} .woocommerce-shipping-fields' => '--sections-checkboxes-color: {{VALUE}};',
					),
				),
			),
			array(
				'group',
				'typography',
				array(
					'name'     => 'shipping_address_checkboxes_typography',
					'selector' => '{{WRAPPER}} .woocommerce-shipping-fields .woocommerce-form__label-for-checkbox span',
				),
			),
			array( 'end_section' ),
		),
		array(),
	),
	array(
		'if',
		'coupons',
		array(
			array(
				'section',
				'section_checkout_tabs_customize_coupon',
				array(
					'label'     => __( 'Checkout tabs customize coupon', 'openbuilder' ),
					'tab'       => 'style',
					'condition' => array( 'section_checkout_show_customize_elements' => 'customize_coupon' ),
				),
			),
			array(
				'control',
				'customize_coupon_section_title',
				array(
					'label' => __( 'Customize coupon section title', 'openbuilder' ),
					'type'  => 'heading',
				),
			),
			array(
				'control',
				'customize_coupon_background_color',
				array(
					'label'     => __( 'Customize coupon background color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array( '{{WRAPPER}} .e-coupon-box' => '--sections-background-color: {{VALUE}};' ),
				),
			),
			array(
				'group',
				'box-shadow',
				array(
					'name'     => 'coupon_section_normal_box_shadow',
					'selector' => '{{WRAPPER}} .e-coupon-box',
				),
			),
			array(
				'control',
				'coupon_border_type',
				array(
					'label'     => __( 'Coupon border type', 'openbuilder' ),
					'type'      => 'select',
					'options'   => array(
						'none'   => __( 'None', 'openbuilder' ),
						'solid'  => __( 'Solid', 'openbuilder' ),
						'double' => __( 'Double', 'openbuilder' ),
						'dotted' => __( 'Dotted', 'openbuilder' ),
						'dashed' => __( 'Dashed', 'openbuilder' ),
						'groove' => __( 'Groove', 'openbuilder' ),
					),
					'selectors' => array( '{{WRAPPER}} .e-coupon-box' => '--sections-border-type: {{VALUE}};' ),
					'separator' => 'before',
				),
			),
			array(
				'responsive',
				'coupon_border_width',
				array(
					'label'      => __( 'Coupon border width', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .e-coupon-box' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
					'condition'  => array( 'coupon_border_type!' => 'none' ),
				),
			),
			array(
				'control',
				'coupon_border_color',
				array(
					'label'     => __( 'Coupon border color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array( '{{WRAPPER}} .e-coupon-box' => '--sections-border-color: {{VALUE}};' ),
					'condition' => array( 'coupon_border_type!' => 'none' ),
				),
			),
			array(
				'responsive',
				'coupon_border_radius',
				array(
					'label'      => __( 'Coupon border radius', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .e-coupon-box' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
				),
			),
			array(
				'responsive',
				'coupon_padding',
				array(
					'label'      => __( 'Coupon padding', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .e-coupon-box' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
				),
			),
			array(
				'responsive',
				'coupon_margin',
				array(
					'label'      => __( 'Coupon margin', 'openbuilder' ),
					'type'       => 'dimensions',
					'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
					'selectors'  => array(
						'{{WRAPPER}} .e-coupon-box' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					),
					'separator'  => 'after',
				),
			),
			array(
				'control',
				'coupon_secondary_title',
				array(
					'label' => __( 'Coupon secondary title', 'openbuilder' ),
					'type'  => 'heading',
				),
			),
			array(
				'control',
				'coupon_secondary_title_color',
				array(
					'label'     => __( 'Coupon secondary title color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array(
						'{{WRAPPER}} .e-woocommerce-coupon-nudge' => '--sections-secondary-title-color: {{VALUE}};',
					),
				),
			),
			array(
				'group',
				'typography',
				array(
					'name'     => 'coupon_content_typography',
					'selector' => '{{WRAPPER}} .e-woocommerce-coupon-nudge.e-checkout-secondary-title',
				),
			),
			array(
				'control',
				'coupon_link_title',
				array(
					'label' => __( 'Coupon link title', 'openbuilder' ),
					'type'  => 'heading',
				),
			),
			array( 'tabs', 'coupon_links' ),
			array( 'tab', 'coupon_normal_links', array( 'label' => __( 'Coupon normal links', 'openbuilder' ) ) ),
			array(
				'control',
				'coupon_normal_links_color',
				array(
					'label'     => __( 'Coupon normal links color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array( '{{WRAPPER}} .e-coupon-box' => '--links-normal-color: {{VALUE}};' ),
				),
			),
			array( 'end_tab' ),
			array( 'tab', 'coupon_hover_links', array( 'label' => __( 'Coupon hover links', 'openbuilder' ) ) ),
			array(
				'control',
				'coupon_hover_links_color',
				array(
					'label'     => __( 'Coupon hover links color', 'openbuilder' ),
					'type'      => 'color',
					'selectors' => array( '{{WRAPPER}} .e-coupon-box' => '--links-hover-color: {{VALUE}};' ),
				),
			),
			array( 'end_tab' ),
			array( 'end_tabs' ),
			array( 'end_section' ),
		),
		array(),
	),
	array(
		'section',
		'section_checkout_tabs_customize_order_summary',
		array(
			'label'     => __( 'Checkout tabs customize order summary', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_checkout_show_customize_elements' => 'customize_order_summary' ),
		),
	),
	array(
		'control',
		'customize_order_summary_section_title',
		array(
			'label' => __( 'Customize order summary section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'customize_order_summary_background_color',
		array(
			'label'     => __( 'Customize order summary background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-checkout__order_review' => '--sections-background-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'order_summary_section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-checkout__order_review',
		),
	),
	array(
		'control',
		'order_summary_border_type',
		array(
			'label'     => __( 'Order summary border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}} .e-checkout__order_review' => '--sections-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'order_summary_border_width',
		array(
			'label'      => __( 'Order summary border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-checkout__order_review' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'order_summary_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'order_summary_border_color',
		array(
			'label'     => __( 'Order summary border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-checkout__order_review' => '--sections-border-color: {{VALUE}}' ),
			'condition' => array( 'order_summary_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'order_summary_border_radius',
		array(
			'label'      => __( 'Order summary border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-checkout__order_review' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'order_summary_padding',
		array(
			'label'      => __( 'Order summary padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-checkout__order_review' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'order_summary_margin',
		array(
			'label'      => __( 'Order summary margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-checkout__order_review' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'order_summary_titles_title',
		array(
			'label' => __( 'Order summary titles title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_titles_color',
		array(
			'label'     => __( 'Order summary titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-checkout__order_review' => '--sections-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_titles_typography',
			'selector' => '{{WRAPPER}} h3#order_review_heading',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'order_summary_titles_text_shadow',
			'selector' => '{{WRAPPER}} h3#order_review_heading',
		),
	),
	array(
		'control',
		'order_summary_descriptions_title',
		array(
			'label' => __( 'Order summary descriptions title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_descriptions_color',
		array(
			'label'     => __( 'Order summary descriptions color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-checkout__order_review' => '--sections-descriptions-color: {{VALUE}}; --sections-messages-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_descriptions_typography',
			'selector' => '{{WRAPPER}} .woocommerce-no-shipping-available-html.e-description, {{WRAPPER}} .woocommerce-no-shipping-available-html.e-checkout-message',
		),
	),
	array(
		'control',
		'order_summary_radios_title',
		array(
			'label' => __( 'Order summary radios title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_radios_color',
		array(
			'label'     => __( 'Order summary radios color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-checkout__order_review' => '--sections-radio-buttons-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_radio_typography',
			'selector' => '{{WRAPPER}} .woocommerce .e-checkout__order_review ul#shipping_method li label',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_checkout_tabs_customize_payment',
		array(
			'label'     => __( 'Checkout tabs customize payment', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_checkout_show_customize_elements' => 'customize_payment' ),
		),
	),
	array(
		'control',
		'customize_payment_section_title',
		array(
			'label' => __( 'Customize payment section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'customize_payment_background_color',
		array(
			'label'     => __( 'Customize payment background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-checkout #payment' => '--sections-background-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'payment_section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-checkout #payment',
		),
	),
	array(
		'control',
		'payment_border_type',
		array(
			'label'     => __( 'Payment border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-checkout #payment' => '--sections-border-type: {{VALUE}};',
			),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'payment_border_width',
		array(
			'label'      => __( 'Payment border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-checkout #payment' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'payment_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'payment_border_color',
		array(
			'label'     => __( 'Payment border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-checkout #payment' => '--sections-border-color: {{VALUE}};',
			),
			'condition' => array( 'payment_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'payment_border_radius',
		array(
			'label'      => __( 'Payment border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-checkout #payment' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'payment_padding',
		array(
			'label'      => __( 'Payment padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-checkout #payment' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'payment_margin',
		array(
			'label'      => __( 'Payment margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .woocommerce-checkout #payment' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'payment_info_box_title',
		array(
			'label' => __( 'Payment info box title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'payment_info_box_title_background',
			'selector' => '{{WRAPPER}} .woocommerce-checkout #payment .payment_methods .payment_box',
		),
	),
	array(
		'control',
		'payment_description_title',
		array(
			'label' => __( 'Payment description title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'payment_description_color',
		array(
			'label'     => __( 'Payment description color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-checkout-payment' => '--sections-descriptions-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'payment_description_typography',
			'selector' => '{{WRAPPER}} .woocommerce-checkout-payment .e-description',
		),
	),
	array(
		'control',
		'payment_messages_title',
		array(
			'label' => __( 'Payment messages title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'payment_messages_color',
		array(
			'label'     => __( 'Payment messages color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-checkout-payment' => '--sections-messages-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'payment_messages_typography',
			'selector' => '{{WRAPPER}} .woocommerce-checkout #payment .payment_box, {{WRAPPER}} .woocommerce-privacy-policy-text p',
		),
	),
	array(
		'control',
		'payment_checkboxes_title',
		array(
			'label' => __( 'Payment checkboxes title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'payment_checkboxes_color',
		array(
			'label'     => __( 'Payment checkboxes color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-terms-and-conditions-wrapper' => '--sections-checkboxes-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'payment_checkboxes_typography',
			'selector' => '{{WRAPPER}} .woocommerce-terms-and-conditions-wrapper .woocommerce-form__label-for-checkbox span',
		),
	),
	array(
		'control',
		'payment_radio_title',
		array(
			'label' => __( 'Payment radio title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'payment_radio_color',
		array(
			'label'     => __( 'Payment radio color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-checkout-payment' => '--sections-radio-buttons-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'payment_radio_typography',
			'selector' => '{{WRAPPER}} .woocommerce-checkout-payment .wc_payment_method label',
		),
	),
	array(
		'control',
		'payment_links_title',
		array(
			'label' => __( 'Payment links title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array( 'tabs', 'payment_colors' ),
	array( 'tab', 'payment_normal_colors', array( 'label' => __( 'Payment normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'payment_normal_color',
		array(
			'label'     => __( 'Payment normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-checkout-payment' => '--links-normal-color: {{VALUE}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'payment_hover_colors', array( 'label' => __( 'Payment hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'payment_hover_color',
		array(
			'label'     => __( 'Payment hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .woocommerce-checkout-payment' => '--links-hover-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
);
