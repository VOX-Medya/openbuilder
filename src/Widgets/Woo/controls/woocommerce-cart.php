<?php
/**
 * Controls of the woocommerce-cart widget, in registration order.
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
		'cart_layout',
		array(
			'label'        => __( 'Cart layout', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'two-column' => __( 'Two column', 'openbuilder' ),
				'one-column' => __( 'One column', 'openbuilder' ),
			),
			'default'      => 'two-column',
			'prefix_class' => 'e-cart-layout-',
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
			'frontend_available' => true,
			'render_type'        => 'none',
			'condition'          => array( 'cart_layout!' => 'one-column' ),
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
						'name'     => 'cart_layout',
						'operator' => '!==',
						'value'    => 'one-column',
					),
				),
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_order_summary',
		array(
			'label'     => __( 'Order summary', 'openbuilder' ),
			'condition' => array( 'update_cart_automatically' => '' ),
		),
	),
	array(
		'control',
		'update_cart_button_heading',
		array(
			'label' => __( 'Update cart button heading', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'update_cart_button_text',
		array(
			'label'   => __( 'Update cart button text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Update Cart',
		),
	),
	array(
		'responsive',
		'update_cart_button_alignment',
		array(
			'label'                => __( 'Update cart button alignment', 'openbuilder' ),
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
			'selectors'            => array( '{{WRAPPER}} .woocommerce-cart-form' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'   => '--update-cart-button-alignment: start; --update-cart-button-width: auto;',
				'center'  => '--update-cart-button-alignment: center; --update-cart-button-width: auto;',
				'end'     => '--update-cart-button-alignment: end; --update-cart-button-width: auto;',
				'justify' => '--update-cart-button-alignment: justify; --update-cart-button-width: 100%;',
			),
		),
	),
	array( 'end_section' ),
	array(
		'if',
		'coupons',
		array(
			array( 'section', 'section_coupon', array( 'label' => __( 'Coupon', 'openbuilder' ) ) ),
			array(
				'control',
				'section_coupon_display',
				array(
					'label'     => __( 'Section coupon display', 'openbuilder' ),
					'label_on'  => __( 'Yes', 'openbuilder' ),
					'label_off' => __( 'No', 'openbuilder' ),
					'type'      => 'switcher',
					'default'   => 'yes',
				),
			),
			array(
				'control',
				'apply_coupon_heading',
				array(
					'label'     => __( 'Apply coupon heading', 'openbuilder' ),
					'type'      => 'heading',
					'condition' => array( 'section_coupon_display' => 'yes' ),
				),
			),
			array(
				'control',
				'apply_coupon_button_text',
				array(
					'label'     => __( 'Apply coupon button text', 'openbuilder' ),
					'type'      => 'text',
					'dynamic'   => array( 'active' => true ),
					'default'   => 'Apply coupon',
					'condition' => array( 'section_coupon_display' => 'yes' ),
				),
			),
			array(
				'responsive',
				'apply_coupon_button_alignment',
				array(
					'label'                => __( 'Apply coupon button alignment', 'openbuilder' ),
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
					'selectors'            => array( '{{WRAPPER}} .coupon' => '{{VALUE}}' ),
					'selectors_dictionary' => array(
						'start'   => '--apply-coupon-button-alignment: start; --apply-coupon-button-width: auto;',
						'center'  => '--apply-coupon-button-alignment: center;  --apply-coupon-button-width: auto;',
						'end'     => '--apply-coupon-button-alignment: end;  --apply-coupon-button-width: auto;',
						'justify' => '--apply-coupon-button-alignment: center; --apply-coupon-button-width: 100%;',
					),
					'condition'            => array( 'section_coupon_display' => 'yes' ),
				),
			),
			array(
				'control',
				'coupon_button_alignment_note',
				array(
					'raw'             => __( 'Alignment applies when the button sits on its own line.', 'openbuilder' ),
					'type'            => 'raw_html',
					'content_classes' => 'elementor-descriptor',
					'condition'       => array( 'section_coupon_display' => 'yes' ),
				),
			),
			array( 'end_section' ),
		),
		array(),
	),
	array( 'section', 'section_totals', array( 'label' => __( 'Totals', 'openbuilder' ) ) ),
	array(
		'control',
		'totals_section_title',
		array(
			'label'   => __( 'Totals section title', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Cart Totals',
		),
	),
	array(
		'responsive',
		'totals_section_title_alignment',
		array(
			'label'     => __( 'Totals section title alignment', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--totals-title-alignment: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'update_shipping_button_heading',
		array(
			'label'     => __( 'Update shipping button heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'update_shipping_button_text',
		array(
			'label'   => __( 'Update shipping button text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Update',
		),
	),
	array(
		'responsive',
		'update_shipping_button_alignment',
		array(
			'label'                => __( 'Update shipping button alignment', 'openbuilder' ),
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
			'selectors'            => array( '{{WRAPPER}} .shipping-calculator-form' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'   => '--update-shipping-button-alignment: start; --update-shipping-button-width: auto;',
				'center'  => '--update-shipping-button-alignment: center;  --update-shipping-button-width: auto;',
				'end'     => '--update-shipping-button-alignment: end;  --update-shipping-button-width: auto;',
				'justify' => '--update-shipping-button-alignment: center; --update-shipping-button-width: 100%;',
			),
		),
	),
	array(
		'control',
		'checkout_button_heading',
		array(
			'label' => __( 'Checkout button heading', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'checkout_button_text',
		array(
			'label'   => __( 'Checkout button text', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Proceed to Checkout',
		),
	),
	array(
		'responsive',
		'checkout_button_alignment',
		array(
			'label'                => __( 'Checkout button alignment', 'openbuilder' ),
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
			'selectors'            => array( '{{WRAPPER}} .wc-proceed-to-checkout' => '{{VALUE}};' ),
			'selectors_dictionary' => array(
				'start'   => '--place-order-title-alignment: flex-start; --checkout-button-width: fit-content;',
				'center'  => '--place-order-title-alignment: center; --checkout-button-width: fit-content;',
				'end'     => '--place-order-title-alignment: flex-end; --checkout-button-width: fit-content;',
				'justify' => '--place-order-title-alignment: stretch; --checkout-button-width: 100%;',
			),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_additional_options', array( 'label' => __( 'Additional options', 'openbuilder' ) ) ),
	array(
		'control',
		'update_cart_automatically',
		array(
			'label'                => __( 'Update cart automatically', 'openbuilder' ),
			'label_on'             => __( 'Yes', 'openbuilder' ),
			'label_off'            => __( 'No', 'openbuilder' ),
			'type'                 => 'switcher',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}};' ),
			'selectors_dictionary' => array( 'yes' => '--update-cart-automatically-display: none;' ),
			'frontend_available'   => true,
			'render_type'          => 'template',
		),
	),
	array(
		'control',
		'update_cart_automatically_description',
		array(
			'raw'             => __( 'Quantity changes update the cart without a button press.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-descriptor',
		),
	),
	array(
		'control',
		'additional_template_switch',
		array(
			'label'        => __( 'Additional template switch', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'active',
			'default'      => '',
			'render_type'  => 'template',
			'prefix_class' => 'e-cart-empty-template-',
		),
	),
	array(
		'control',
		'additional_template_description',
		array(
			'raw'             => __( 'Choose a saved template to show when the cart is empty.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-descriptor elementor-descriptor-subtle',
			'condition'       => array( 'additional_template_switch' => 'active' ),
		),
	),
	array(
		'control',
		'additional_template_select_heading',
		array(
			'label'     => __( 'Additional template select heading', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'additional_template_switch' => 'active' ),
		),
	),
	array(
		'control',
		'additional_template_select',
		array(
			'label'              => __( 'Additional template select', 'openbuilder' ),
			'type'               => 'query',
			'label_block'        => true,
			'show_label'         => false,
			'autocomplete'       => array(
				'object' => 'library_template',
				'query'  => array(
					'meta_query' => array(
						array(
							'key'     => '_elementor_template_type',
							'value'   => array(
								'page',
								'section',
								'container',
								'e-div-block',
								'e-flexbox',
								'e-grid',
								'e-form',
								'header',
								'footer',
								'single',
								'single-post',
								'single-page',
								'archive',
								'search-results',
								'error-404',
								'product',
								'product-archive',
								'loop-item',
							),
							'compare' => 'IN',
						),
					),
				),
			),
			'frontend_available' => true,
			'condition'          => array( 'additional_template_switch' => 'active' ),
			'render_type'        => 'template',
		),
	),
	array(
		'control',
		'edit_button',
		array(
			'raw'             => __( 'Edit the chosen template in its own editor.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-edit-template-wrapper',
			'condition'       => array( 'additional_template_switch' => 'active' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_style',
		array(
			'label' => __( 'Cart tabs', 'openbuilder' ),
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
			'name'     => 'section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-cart-section',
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
		'responsive',
		'sections_border_width',
		array(
			'label'      => __( 'Sections border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-cart-section' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
		'sections_margin',
		array(
			'label'      => __( 'Sections margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--sections-margin: {{BOTTOM}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_typography',
		array(
			'label' => __( 'Cart tabs typography', 'openbuilder' ),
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
			'selector' => '{{WRAPPER}} .cart_totals h2',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'sections_titles_text_shadow',
			'selector' => '{{WRAPPER}} .cart_totals h2',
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
		'sections_descriptions_title',
		array(
			'label' => __( 'Sections descriptions title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'sections_descriptions_color',
		array(
			'label'     => __( 'Sections descriptions color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} ' => '--sections-descriptions-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_descriptions_typography',
			'selector' => '{{WRAPPER}} .e-cart-content, {{WRAPPER}} .woocommerce-shipping-destination, {{WRAPPER}} .shipping-calculator-button',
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
		'sections_links_title',
		array(
			'label' => __( 'Sections links title', 'openbuilder' ),
			'type'  => 'heading',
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
			'selectors' => array( '{{WRAPPER}}' => '--sections-radio-buttons-color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sections_radio_buttons_typography',
			'selector' => '{{WRAPPER}} #shipping_method li label',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_forms',
		array(
			'label' => __( 'Cart tabs forms', 'openbuilder' ),
			'tab'   => 'style',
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
			'selector' => '{{WRAPPER}} .coupon .input-text, {{WRAPPER}} .cart-collaterals .input-text, {{WRAPPER}} select, {{WRAPPER}} .select2-selection--single',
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
			'selector' => '{{WRAPPER}} .coupon .input-text, {{WRAPPER}} .e-cart-totals .input-text, {{WRAPPER}} select, {{WRAPPER}} .select2-selection--single',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_fields_normal_box_shadow',
			'selector' => '{{WRAPPER}} .coupon .input-text, {{WRAPPER}} .e-cart-totals .input-text, {{WRAPPER}} select, {{WRAPPER}} .select2-selection--single',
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
			'selector' => '{{WRAPPER}} .coupon .input-text:focus, {{WRAPPER}} .e-cart-totals .input-text:focus, {{WRAPPER}} select:focus, {{WRAPPER}} .select2-selection--single:focus',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_fields_focus_box_shadow',
			'selector' => '{{WRAPPER}} .coupon .input-text:focus, {{WRAPPER}} .e-cart-totals .input-text:focus, {{WRAPPER}} select:focus, {{WRAPPER}} .select2-selection--single:focus',
		),
	),
	array(
		'control',
		'forms_fields_focus_border_color',
		array(
			'label'     => __( 'Forms fields focus border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-fields-focus-border-color: {{VALUE}}' ),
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
			'selector'  => '{{WRAPPER}} .coupon .input-text, {{WRAPPER}} .cart-collaterals .input-text, {{WRAPPER}} select, {{WRAPPER}} .select2-selection--single',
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
				'{{WRAPPER}} ' => '--forms-fields-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
			'selector' => '{{WRAPPER}} .shop_table .button',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'forms_button_text_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button',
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
			'selector' => '{{WRAPPER}} .shop_table .button',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_buttons_normal_box_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button',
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
			'selector' => '{{WRAPPER}} .shop_table .button:hover, {{WRAPPER}} .shop_table .button:disabled[disabled]:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_buttons_focus_box_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button:hover',
		),
	),
	array(
		'control',
		'forms_buttons_hover_border_color',
		array(
			'label'     => __( 'Forms buttons hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-hover-border-color: {{VALUE}}' ),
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
			'label'              => __( 'Forms buttons hover animation', 'openbuilder' ),
			'type'               => 'hover_animation',
			'frontend_available' => true,
			'render_type'        => 'template',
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
				'{{WRAPPER}} .shop_table .button' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-border-color: {{VALUE}};' ),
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
				'{{WRAPPER}}' => '--forms-buttons-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; --forms-buttons-width: auto;',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'tabs_order_summary',
		array(
			'label' => __( 'Order summary', 'openbuilder' ),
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
		'order_summary_title_color',
		array(
			'label'     => __( 'Order summary title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .woocommerce-cart-form' => '--order-summary-title-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_title_typography',
			'selector' => '{{WRAPPER}} .e-shop-table .cart th, {{WRAPPER}} .e-shop-table .cart td:before',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'order_summary_title_text_shadow',
			'selector' => '{{WRAPPER}} .e-shop-table .cart th, {{WRAPPER}} .e-shop-table .cart td:before',
		),
	),
	array(
		'responsive',
		'order_summary_title_spacing',
		array(
			'label'      => __( 'Order summary title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--order-summary-title-spacing: {{SIZE}}{{UNIT}};' ),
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
		'order_summary_color',
		array(
			'label'     => __( 'Order summary color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'order_summary_items_typography',
			'selector' => '{{WRAPPER}} .cart td span, {{WRAPPER}} .cart td, {{WRAPPER}} .input-text.qty',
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
			'selector' => '{{WRAPPER}} .product-name .variation',
		),
	),
	array(
		'control',
		'order_summary_product_link_title',
		array(
			'label' => __( 'Order summary product link title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array( 'tabs', 'order_summary' ),
	array( 'tab', 'order_summary_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'product_link_normal_color',
		array(
			'label'     => __( 'Product link normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--product-link-normal-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'order_summary_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'product_link_hover_color',
		array(
			'label'     => __( 'Product link hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--product-link-hover-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'order_summary_divider_title',
		array(
			'label'     => __( 'Order summary divider title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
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
		'order_summary_quantity_border_title',
		array(
			'label'     => __( 'Order summary quantity border title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'order_summary_quantity_border_color',
		array(
			'label'     => __( 'Order summary quantity border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-quantity-border-color: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'order_summary_quantity_border_weight',
		array(
			'label'      => __( 'Order summary quantity border weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--order-summary-quantity-border-weight: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'order_summary_remove_icon_title',
		array(
			'label'     => __( 'Order summary remove icon title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'order_summary_remove_icon' ),
	array( 'tab', 'order_summary_remove_icon_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'order_summary_remove_icon_normal_color',
		array(
			'label'     => __( 'Order summary remove icon normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-remove-icon-normal-color: {{VALUE}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'order_summary_remove_icon_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'order_summary_remove_icon_hover_color',
		array(
			'label'     => __( 'Order summary remove icon hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--order-summary-remove-icon-hover-color: {{VALUE}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_totals',
		array(
			'label' => __( 'Cart totals', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'totals_rows_gap',
		array(
			'label'      => __( 'Totals rows gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--totals-rows-gap-top: calc( {{SIZE}}{{UNIT}}/2 ); --totals-rows-gap-bottom: calc( {{SIZE}}{{UNIT}}/2 );',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'totals_title',
		array(
			'label' => __( 'Totals title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'totals_color',
		array(
			'label'     => __( 'Totals color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--totals-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'totals_typography',
			'selector' => '{{WRAPPER}} .cart_totals .shop_table td:before, {{WRAPPER}} .cart_totals .shop_table td .woocommerce-Price-amount',
		),
	),
	array(
		'control',
		'totals_divider_title',
		array(
			'label' => __( 'Totals divider title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'totals_divider_color',
		array(
			'label'     => __( 'Totals divider color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--totals-divider-color: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'totals_divider_weight',
		array(
			'label'      => __( 'Totals divider weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--totals-divider-weight: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_checkout_button',
		array(
			'label' => __( 'Cart tabs checkout button', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'checkout_button_typography',
			'selector' => '{{WRAPPER}} .checkout-button',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'checkout_button_text_shadow',
			'selector' => '{{WRAPPER}} .checkout-button',
		),
	),
	array( 'tabs', 'checkout_button_styles' ),
	array( 'tab', 'checkout_button_normal_styles', array( 'label' => __( 'Checkout button normal styles', 'openbuilder' ) ) ),
	array(
		'control',
		'checkout_button_normal_text_color',
		array(
			'label'     => __( 'Checkout button normal text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-normal-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'checkout_button_normal_background',
			'selector' => '{{WRAPPER}} .woocommerce .wc-proceed-to-checkout .checkout-button',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'checkout_button_normal_box_shadow',
			'selector' => '{{WRAPPER}} .checkout-button',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'checkout_button_hover_styles', array( 'label' => __( 'Checkout button hover styles', 'openbuilder' ) ) ),
	array(
		'control',
		'checkout_button_hover_text_color',
		array(
			'label'     => __( 'Checkout button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-hover-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'checkout_button_hover_background',
			'selector' => '{{WRAPPER}} .woocommerce .wc-proceed-to-checkout .checkout-button:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'checkout_button_hover_box_shadow',
			'selector' => '{{WRAPPER}} .checkout-button:hover',
		),
	),
	array(
		'control',
		'checkout_button_hover_border_color',
		array(
			'label'     => __( 'Checkout button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-hover-border-color: {{VALUE}}' ),
			'condition' => array( 'checkout_button_border_border!' => '' ),
		),
	),
	array(
		'control',
		'checkout_button_hover_transition_duration',
		array(
			'label'     => __( 'Checkout button hover transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-hover-transition-duration: {{SIZE}}ms' ),
		),
	),
	array(
		'control',
		'checkout_button_hover_animation',
		array(
			'label'              => __( 'Checkout button hover animation', 'openbuilder' ),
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
			'name'      => 'checkout_button_border',
			'selector'  => '{{WRAPPER}} .checkout-button',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'checkout_button_border_radius',
		array(
			'label'      => __( 'Checkout button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--checkout-button-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'checkout_button_padding',
		array(
			'label'      => __( 'Checkout button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--checkout-button-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; --checkout-button-width: fit-content;',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_customize',
		array(
			'label' => __( 'Cart tabs customize', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'if',
		'coupons',
		array(
			array(
				'control',
				'section_cart_show_customize_elements',
				array(
					'label'       => __( 'Section cart show customize elements', 'openbuilder' ),
					'type'        => 'select2',
					'multiple'    => true,
					'options'     => array(
						'customize_order_summary' => __( 'Customize order summary', 'openbuilder' ),
						'customize_coupon'        => __( 'Customize coupon', 'openbuilder' ),
						'customize_totals'        => __( 'Customize totals', 'openbuilder' ),
					),
					'render_type' => 'ui',
					'label_block' => true,
				),
			),
		),
		array(
			array(
				'control',
				'section_cart_show_customize_elements',
				array(
					'label'       => __( 'Section cart show customize elements', 'openbuilder' ),
					'type'        => 'select2',
					'multiple'    => true,
					'options'     => array(
						'customize_order_summary' => __( 'Customize order summary', 'openbuilder' ),
						'customize_totals'        => __( 'Customize totals', 'openbuilder' ),
					),
					'render_type' => 'ui',
					'label_block' => true,
				),
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_customize_order_summary',
		array(
			'label'     => __( 'Cart tabs customize order summary', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_cart_show_customize_elements' => 'customize_order_summary' ),
		),
	),
	array(
		'control',
		'order_summary_section_title',
		array(
			'label' => __( 'Order summary section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'order_summary_section_background_color',
		array(
			'label'     => __( 'Order summary section background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-shop-table' => '--sections-background-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'order_summary_section_normal_box_shadow',
			'selector'  => '{{WRAPPER}} .e-shop-table',
			'separator' => 'after',
		),
	),
	array(
		'control',
		'order_summary_section_border_type',
		array(
			'label'     => __( 'Order summary section border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}} .e-shop-table' => '--sections-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'order_summary_section_border_width',
		array(
			'label'      => __( 'Order summary section border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-shop-table' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'order_summary_section_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'order_summary_section_border_color',
		array(
			'label'     => __( 'Order summary section border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-shop-table' => '--sections-border-color: {{VALUE}};' ),
			'condition' => array( 'order_summary_section_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'order_summary_section_border_radius',
		array(
			'label'      => __( 'Order summary section border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-shop-table' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'order_summary_section_padding',
		array(
			'label'      => __( 'Order summary section padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-shop-table' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'order_summary_section_margin',
		array(
			'label'      => __( 'Order summary section margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-shop-table' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_customize_totals',
		array(
			'label'     => __( 'Cart tabs customize totals', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_cart_show_customize_elements' => 'customize_totals' ),
		),
	),
	array(
		'control',
		'customize_totals_section_title',
		array(
			'label' => __( 'Customize totals section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'sections_totals_background_color',
		array(
			'label'     => __( 'Sections totals background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-cart-totals' => '--sections-background-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'totals_section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-cart-totals',
		),
	),
	array(
		'control',
		'totals_section_border_type',
		array(
			'label'     => __( 'Totals section border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}} .e-cart-totals' => '--sections-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'totals_section_border_width',
		array(
			'label'      => __( 'Totals section border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-cart-totals' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'totals_section_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'totals_section_border_color',
		array(
			'label'     => __( 'Totals section border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-cart-totals' => '--sections-border-color: {{VALUE}};' ),
			'condition' => array( 'totals_section_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'totals_section_border_radius',
		array(
			'label'      => __( 'Totals section border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-cart-totals' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'checkout_sections_padding',
		array(
			'label'      => __( 'Checkout sections padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-cart-totals' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'totals_section_margin',
		array(
			'label'      => __( 'Totals section margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-cart-totals' => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'totals_section_titles_title',
		array(
			'label' => __( 'Totals section titles title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'totals_section_titles_color',
		array(
			'label'     => __( 'Totals section titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .cart_totals' => '--sections-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'totals_section_titles_typography',
			'selector' => '{{WRAPPER}} .cart_totals h2',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'      => 'totals_section_titles_text_shadow',
			'selector'  => '{{WRAPPER}} .cart_totals h2',
			'separator' => 'after',
		),
	),
	array(
		'control',
		'totals_section_content_title',
		array(
			'label' => __( 'Totals section content title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'totals_section_content_color',
		array(
			'label'     => __( 'Totals section content color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-cart-totals' => '--sections-descriptions-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'totals_section_content_typography',
			'selector' => '{{WRAPPER}} .e-cart-totals .e-cart-content, {{WRAPPER}} .e-cart-totals .woocommerce-shipping-destination, {{WRAPPER}} .e-cart-totals .shipping-calculator-button',
		),
	),
	array(
		'control',
		'totals_section_link_title',
		array(
			'label' => __( 'Totals section link title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array( 'tabs', 'totals_section_links_colors' ),
	array( 'tab', 'totals_section_links_normal_colors', array( 'label' => __( 'Totals section links normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'totals_section_links_normal_color',
		array(
			'label'     => __( 'Totals section links normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-cart-totals' => '--links-normal-color: {{VALUE}} !important;' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'totals_section_links_hover_colors', array( 'label' => __( 'Totals section links hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'totals_section_links_hover_color',
		array(
			'label'     => __( 'Totals section links hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-cart-totals' => '--links-hover-color: {{VALUE}} !important;' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_tabs_customize_coupon',
		array(
			'label'     => __( 'Cart tabs customize coupon', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'section_cart_show_customize_elements' => 'customize_coupon' ),
		),
	),
	array(
		'control',
		'coupon_section_title',
		array(
			'label' => __( 'Coupon section title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'customize_coupon_background_color',
		array(
			'label'     => __( 'Customize coupon background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .coupon' => '--sections-background-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'customize_coupon_section_normal_box_shadow',
			'selector' => '{{WRAPPER}} .coupon',
		),
	),
	array(
		'control',
		'customize_coupon_section_border_type',
		array(
			'label'     => __( 'Customize coupon section border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}} .coupon' => '--sections-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'customize_coupon_section_border_width',
		array(
			'label'      => __( 'Customize coupon section border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .coupon' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'customize_coupon_section_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'customize_coupon_section_border_color',
		array(
			'label'     => __( 'Customize coupon section border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .coupon' => '--sections-border-color: {{VALUE}};' ),
			'condition' => array( 'customize_coupon_section_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'customize_coupon_section_border_radius',
		array(
			'label'      => __( 'Customize coupon section border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .coupon' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'customize_coupon_section_padding',
		array(
			'label'      => __( 'Customize coupon section padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .coupon' => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'customize_coupon_section_margin',
		array(
			'label'      => __( 'Customize coupon section margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .coupon'            => '--sections-margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .e-cart__container' => 'grid-row-gap: {{BOTTOM}}{{UNIT}};',
			),
			'separator'  => 'after',
		),
	),
	array( 'end_section' ),
);
