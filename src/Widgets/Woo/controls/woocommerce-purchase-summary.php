<?php
/**
 * Controls of the woocommerce-purchase-summary widget, in registration order.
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
	array( 'section', 'confirmation_message', array( 'label' => __( 'Confirmation message', 'openbuilder' ) ) ),
	array(
		'control',
		'confirmation_message_active',
		array(
			'label'     => __( 'Confirmation message active', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'selectors' => array( '{{WRAPPER}}' => '--confirmation-message-display: block;' ),
		),
	),
	array(
		'control',
		'confirmation_message_text',
		array(
			'label'       => __( 'Confirmation message text', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'default'     => 'Thank You. Your order has been received.',
			'label_block' => true,
			'condition'   => array( 'confirmation_message_active!' => '' ),
		),
	),
	array(
		'responsive',
		'confirmation_message_alignment',
		array(
			'label'     => __( 'Confirmation message alignment', 'openbuilder' ),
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
			'condition' => array( 'confirmation_message_active!' => '' ),
			'selectors' => array( '{{WRAPPER}}' => '--confirmation-message-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'payment_details', array( 'label' => __( 'Payment details', 'openbuilder' ) ) ),
	array(
		'control',
		'payment_details_number',
		array(
			'label'   => __( 'Payment details number', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Order Number:',
		),
	),
	array(
		'control',
		'payment_details_date',
		array(
			'label'   => __( 'Payment details date', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Order Date:',
		),
	),
	array(
		'control',
		'payment_details_email',
		array(
			'label'   => __( 'Payment details email', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Order Email:',
		),
	),
	array(
		'control',
		'payment_details_total',
		array(
			'label'   => __( 'Payment details total', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Order Total:',
		),
	),
	array(
		'control',
		'payment_details_payment',
		array(
			'label'   => __( 'Payment details payment', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Payment Method:',
		),
	),
	array( 'end_section' ),
	array( 'section', 'bank_details', array( 'label' => __( 'Bank details', 'openbuilder' ) ) ),
	array(
		'control',
		'bank_details_text',
		array(
			'label'   => __( 'Bank details text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Our Bank Details',
		),
	),
	array(
		'responsive',
		'bank_details_alignment',
		array(
			'label'     => __( 'Bank details alignment', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--bank-details-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'downloads', array( 'label' => __( 'Downloads', 'openbuilder' ) ) ),
	array(
		'control',
		'downloads_text',
		array(
			'label'   => __( 'Downloads text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Downloads',
		),
	),
	array(
		'responsive',
		'downloads_alignment',
		array(
			'label'     => __( 'Downloads alignment', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--downloads-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'order_summary', array( 'label' => __( 'Order summary', 'openbuilder' ) ) ),
	array(
		'control',
		'order_summary_text',
		array(
			'label'   => __( 'Order summary text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Order Details',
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
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'billing_details', array( 'label' => __( 'Billing details', 'openbuilder' ) ) ),
	array(
		'control',
		'billing_details_text',
		array(
			'label'   => __( 'Billing details text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Billing Details',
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
			'selectors' => array( '{{WRAPPER}}' => '--billing-details-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'shipping_details', array( 'label' => __( 'Shipping details', 'openbuilder' ) ) ),
	array(
		'control',
		'shipping_details_text',
		array(
			'label'   => __( 'Shipping details text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Shipping Details',
		),
	),
	array(
		'responsive',
		'shipping_details_alignment',
		array(
			'label'     => __( 'Shipping details alignment', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--shipping-details-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'preview_order', array( 'label' => __( 'Preview order', 'openbuilder' ) ) ),
	array(
		'control',
		'preview_order_type',
		array(
			'label'   => __( 'Preview order type', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				''             => __( 'Default', 'openbuilder' ),
				'custom-order' => __( 'Custom order', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'preview_order_custom',
		array(
			'label'       => __( 'Preview order custom', 'openbuilder' ),
			'type'        => 'text',
			'condition'   => array( 'preview_order_type' => 'custom-order' ),
			'render_type' => 'template',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'sections_tabs_style',
		array(
			'label' => __( 'Sections tabs', 'openbuilder' ),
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
		'group',
		'box-shadow',
		array(
			'name'     => 'sections_box_shadow',
			'selector' => '{{WRAPPER}} .shop_table, {{WRAPPER}} address',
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
		),
	),
	array(
		'responsive',
		'sections_border_width',
		array(
			'label'      => __( 'Sections border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .shop_table, {{WRAPPER}} address' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'sections_border_type!' => 'none' ),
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
				'{{WRAPPER}}' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'sections_spacing',
		array(
			'label'      => __( 'Sections spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--sections-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'typography_title',
		array(
			'label' => __( 'Typography title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'confirmation_message_title',
		array(
			'label' => __( 'Confirmation message title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'confirmation_message_color',
		array(
			'label'     => __( 'Confirmation message color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--confirmation-message-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'confirmation_message_typography',
			'selector' => '{{WRAPPER}} .woocommerce-thankyou-order-received',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'confirmation_message_text_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-thankyou-order-received',
		),
	),
	array(
		'control',
		'titles_title',
		array(
			'label' => __( 'Titles title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'titles_color',
		array(
			'label'     => __( 'Titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--titles-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'titles_typography',
			'selector' => '{{WRAPPER}} h2',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'titles_text_shadow',
			'selector' => '{{WRAPPER}} h2',
		),
	),
	array(
		'responsive',
		'titles_spacing',
		array(
			'label'      => __( 'Titles spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--titles-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'general_text_title',
		array(
			'label' => __( 'General text title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'general_text_color',
		array(
			'label'     => __( 'General text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--general-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'general_text_typography',
			'selector' => '{{WRAPPER}} address, {{WRAPPER}} .product-purchase-note, {{WRAPPER}} .woocommerce-thankyou-order-details + p',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'payment_details_title',
		array(
			'label' => __( 'Payment details title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'payment_details_space_between',
		array(
			'label'      => __( 'Payment details space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--payment-details-space-between: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'payment_details_titles_title',
		array(
			'label' => __( 'Payment details titles title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'payment_details_titles_color',
		array(
			'label'     => __( 'Payment details titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--payment-details-titles-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'payment_details_titles_typography',
			'selector' => '{{WRAPPER}} .woocommerce-order-overview.order_details li',
			'exclude'  => array( 'text_decoration' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'payment_details_titles_text_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-order-overview.order_details li',
		),
	),
	array(
		'responsive',
		'payment_details_titles_spacing',
		array(
			'label'      => __( 'Payment details titles spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--payment-details-titles-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'payment_details_items_title',
		array(
			'label' => __( 'Payment details items title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'payment_details_items_color',
		array(
			'label'     => __( 'Payment details items color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--payment-details-items-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'payment_details_items_typography',
			'selector' => '{{WRAPPER}} .woocommerce-order-overview.order_details li strong',
			'exclude'  => array( 'text_decoration' ),
		),
	),
	array(
		'control',
		'payment_details_dividers_title',
		array(
			'label'     => __( 'Payment details dividers title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'payment_details_border_type',
		array(
			'label'     => __( 'Payment details border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--payment-details-border-type: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'payment_details_border_width',
		array(
			'label'      => __( 'Payment details border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--payment-details-border-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'payment_details_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'payment_details_border_color',
		array(
			'label'     => __( 'Payment details border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--payment-details-border-color: {{VALUE}};' ),
			'condition' => array( 'payment_details_border_type!' => 'none' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'bank_details_title',
		array(
			'label' => __( 'Bank details title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'bank_details_space_between',
		array(
			'label'      => __( 'Bank details space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--bank-details-space-between: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'bank_details_account_title',
		array(
			'label' => __( 'Bank details account title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'account_title_color',
		array(
			'label'     => __( 'Account title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--account-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'account_title_typography',
			'selector' => '{{WRAPPER}} .wc-bacs-bank-details-account-name',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'account_title_text_shadow',
			'selector' => '{{WRAPPER}} .wc-bacs-bank-details-account-name',
		),
	),
	array(
		'responsive',
		'account_title_spacing',
		array(
			'label'      => __( 'Account title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--account-title-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'bank_details_titles_title',
		array(
			'label' => __( 'Bank details titles title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'bank_details_titles_color',
		array(
			'label'     => __( 'Bank details titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--bank-details-titles-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'bank_details_titles_typography',
			'selector' => '{{WRAPPER}} .woocommerce-bacs-bank-details .wc-bacs-bank-details li',
			'exclude'  => array( 'text_decoration' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'bank_details_titles_text_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-bacs-bank-details .wc-bacs-bank-details li',
		),
	),
	array(
		'responsive',
		'bank_details_titles_spacing',
		array(
			'label'      => __( 'Bank details titles spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--bank-details-titles-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'bank_details_items_title',
		array(
			'label' => __( 'Bank details items title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'bank_details_items_color',
		array(
			'label'     => __( 'Bank details items color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--bank-details-items-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'bank_details_items_typography',
			'selector' => '{{WRAPPER}} .woocommerce-bacs-bank-details .wc-bacs-bank-details li strong',
			'exclude'  => array( 'text_decoration' ),
		),
	),
	array(
		'control',
		'bank_details_dividers_title',
		array(
			'label'     => __( 'Bank details dividers title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'bank_details_border_type',
		array(
			'label'     => __( 'Bank details border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--bank-details-border-type: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'bank_details_border_width',
		array(
			'label'      => __( 'Bank details border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--bank-details-border-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'bank_details_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'bank_details_border_color',
		array(
			'label'     => __( 'Bank details border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--bank-details-border-color: {{VALUE}};' ),
			'condition' => array( 'bank_details_border_type!' => 'none' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'order_details_title',
		array(
			'label' => __( 'Order details title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'order_details_rows_gap',
		array(
			'label'      => __( 'Order details rows gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--order-details-rows-gap: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'order_details_titles_totals',
		array(
			'label' => __( 'Order details titles totals', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_details_titles_totals_color',
		array(
			'label'     => __( 'Order details titles totals color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-details-titles-totals-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_details_titles_totals_typography',
			'selector' => '{{WRAPPER}} .shop_table thead tr th, {{WRAPPER}} .shop_table tfoot th, {{WRAPPER}} .shop_table tfoot tr td, {{WRAPPER}} .shop_table tfoot tr td span, {{WRAPPER}} .woocommerce-table--order-downloads tr td:before',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'order_details_titles_totals_text_shadow',
			'selector' => '{{WRAPPER}} .shop_table thead tr th, {{WRAPPER}} .shop_table tfoot th, {{WRAPPER}} .shop_table tfoot tr td, {{WRAPPER}} .shop_table tfoot tr td span, {{WRAPPER}} .woocommerce-table--order-downloads tr td:before',
		),
	),
	array(
		'control',
		'order_details_items_title',
		array(
			'label' => __( 'Order details items title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_details_items_color',
		array(
			'label'     => __( 'Order details items color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-details-items-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_details_items_typography',
			'selector' => '{{WRAPPER}} .product-quantity, {{WRAPPER}} .woocommerce-table--order-details td a, {{WRAPPER}} td.product-total, {{WRAPPER}} td.download-product, {{WRAPPER}} td.download-remaining, {{WRAPPER}} td.download-expires, {{WRAPPER}} td.download-file',
		),
	),
	array(
		'control',
		'order_details_variations_title',
		array(
			'label' => __( 'Order details variations title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_details_variations_color',
		array(
			'label'     => __( 'Order details variations color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-details-variations-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_details_variations_typography',
			'selector' => '{{WRAPPER}} .product-name .wc-item-meta .wc-item-meta-label, {{WRAPPER}} .wc-item-meta li p',
		),
	),
	array(
		'control',
		'order_details_product_links_title',
		array(
			'label' => __( 'Order details product links title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array( 'tabs', 'order_details_product_links_colors' ),
	array( 'tab', 'order_details_product_links_normal_colors', array( 'label' => __( 'Order details product links normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'order_details_product_links_normal_color',
		array(
			'label'     => __( 'Order details product links normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-details-product-links-normal-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'order_details_product_links_hover_colors', array( 'label' => __( 'Order details product links hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'order_details_product_links_hover_color',
		array(
			'label'     => __( 'Order details product links hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-details-product-links-hover-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'order_details_dividers_title',
		array(
			'label'     => __( 'Order details dividers title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'order_details_border_type',
		array(
			'label'     => __( 'Order details border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--tables-divider-border-type: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'order_details_border_width',
		array(
			'label'      => __( 'Order details border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--tables-divider-border-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'order_details_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'order_details_border_color',
		array(
			'label'     => __( 'Order details border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tables-divider-border-color: {{VALUE}};' ),
			'condition' => array( 'order_details_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'order_details_button_title',
		array(
			'label'     => __( 'Order details button title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_details_button_typography',
			'selector' => '{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'order_details_button_text_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button',
		),
	),
	array( 'tabs', 'order_details_button_styles' ),
	array( 'tab', 'order_details_button_styles_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'order_details_button_normal_text_color',
		array(
			'label'     => __( 'Order details button normal text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--button-normal-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'order_details_button_normal_background',
			'selector' => '{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'order_details_button_normal_box_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'order_details_button_styles_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'order_details_button_hover_text_color',
		array(
			'label'     => __( 'Order details button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--button-hover-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'order_details_button_hover_background',
			'selector' => '{{WRAPPER}} .shop_table .button:hover, {{WRAPPER}} .order-again .button:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'order_details_button_hover_box_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button:hover, {{WRAPPER}} .order-again .button:hover',
		),
	),
	array(
		'control',
		'order_details_button_hover_border_color',
		array(
			'label'     => __( 'Order details button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .shop_table .button:hover, {{WRAPPER}} .order-again .button:hover' => 'border-color: {{VALUE}}',
			),
			'condition' => array( 'order_details_button_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'order_details_button_hover_transition_duration',
		array(
			'label'     => __( 'Order details button hover transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'selectors' => array( '{{WRAPPER}}' => '--button-hover-transition-duration: {{SIZE}}ms' ),
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
		),
	),
	array(
		'control',
		'order_details_button_hover_animation',
		array(
			'label'              => __( 'Order details button hover animation', 'openbuilder' ),
			'type'               => 'hover_animation',
			'frontend_available' => true,
			'render_type'        => 'template',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'order_details_button_border_type',
		array(
			'label'     => __( 'Order details button border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--buttons-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'order_details_button_border_width',
		array(
			'label'      => __( 'Order details button border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button, {{WRAPPER}} .woocommerce-pagination .button' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'order_details_button_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'order_details_button_border_color',
		array(
			'label'     => __( 'Order details button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} ' => '--buttons-border-color: {{VALUE}};' ),
			'condition' => array( 'order_details_button_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'order_details_button_border_radius',
		array(
			'label'      => __( 'Order details button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--button-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'order_details_button_padding',
		array(
			'label'      => __( 'Order details button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--button-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
);
