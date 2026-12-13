<?php
/**
 * Controls of the woocommerce-product-add-to-cart widget, in registration order.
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
	array(
		'section',
		'section_layout',
		array(
			'label' => __( 'Layout', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'layout',
		array(
			'label'        => __( 'Layout', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				''        => __( 'Default', 'openbuilder' ),
				'stacked' => __( 'Stacked', 'openbuilder' ),
				'auto'    => __( 'Auto', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-add-to-cart--layout-',
			'render_type'  => 'template',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_atc_button_style',
		array(
			'label' => __( 'Atc button', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'wc_style_warning',
		array(
			'content'    => __( 'Your theme and other plugins can change how this widget looks. If it looks wrong, try a basic theme to compare.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
		),
	),
	array(
		'responsive',
		'alignment',
		array(
			'label'        => __( 'Alignment', 'openbuilder' ),
			'type'         => 'choose',
			'options'      => array(
				'left'    => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'right'   => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'prefix_class' => 'elementor-add-to-cart%s--align-',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'button_border',
			'selector' => '{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button',
			'exclude'  => array( 'color' ),
		),
	),
	array(
		'control',
		'button_border_radius',
		array(
			'label'      => __( 'Button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'button_padding',
		array(
			'label'      => __( 'Button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'tabs', 'button_style_tabs' ),
	array( 'tab', 'button_style_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'button_bg_color',
		array(
			'label'     => __( 'Button background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'button_border_color',
		array(
			'label'     => __( 'Button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button' => 'border-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'button_style_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'button_text_color_hover',
		array(
			'label'     => __( 'Button text color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .cart button:hover, {{WRAPPER}} .cart .button:hover' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'button_bg_color_hover',
		array(
			'label'     => __( 'Button background color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .cart button:hover, {{WRAPPER}} .cart .button:hover' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'button_border_color_hover',
		array(
			'label'     => __( 'Button border color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .cart button:hover, {{WRAPPER}} .cart .button:hover' => 'border-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'button_transition',
		array(
			'label'     => __( 'Button transition', 'openbuilder' ),
			'type'      => 'slider',
			'default'   => array( 'size' => 0.2 ),
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3,
					'step' => 0.1,
				),
			),
			'selectors' => array(
				'{{WRAPPER}} .cart button, {{WRAPPER}} .cart .button' => 'transition: all {{SIZE}}s',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'heading_view_cart_style',
		array(
			'label'     => __( 'Heading view cart', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'view_cart_color',
		array(
			'label'     => __( 'View cart color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .added_to_cart' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'view_cart_typography',
			'global'   => array( 'default' => 'globals/typography?id=accent' ),
			'selector' => '{{WRAPPER}} .added_to_cart',
		),
	),
	array(
		'responsive',
		'view_cart_spacing',
		array(
			'label'      => __( 'View cart spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--view-cart-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_atc_quantity_style',
		array(
			'label' => __( 'Atc quantity', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'show_quantity',
		array(
			'label'        => __( 'Show quantity', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'yes',
			'default'      => 'yes',
			'prefix_class' => 'e-add-to-cart--show-quantity-',
			'render_type'  => 'template',
		),
	),
	array(
		'responsive',
		'spacing',
		array(
			'label'      => __( 'Spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--button-spacing: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'show_quantity!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'quantity_typography',
			'selector'  => '{{WRAPPER}} .quantity .qty',
			'condition' => array( 'show_quantity!' => '' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'      => 'quantity_border',
			'selector'  => '{{WRAPPER}} .quantity .qty',
			'exclude'   => array( 'color' ),
			'condition' => array( 'show_quantity!' => '' ),
		),
	),
	array(
		'control',
		'quantity_border_radius',
		array(
			'label'      => __( 'Quantity border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .quantity .qty' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'show_quantity!' => '' ),
		),
	),
	array(
		'control',
		'quantity_padding',
		array(
			'label'      => __( 'Quantity padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .quantity .qty' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'show_quantity!' => '' ),
		),
	),
	array( 'tabs', 'quantity_style_tabs', array( 'condition' => array( 'show_quantity!' => '' ) ) ),
	array( 'tab', 'quantity_style_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'quantity_text_color',
		array(
			'label'     => __( 'Quantity text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .quantity .qty' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'quantity_bg_color',
		array(
			'label'     => __( 'Quantity background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .quantity .qty' => 'background-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'quantity_border_color',
		array(
			'label'     => __( 'Quantity border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .quantity .qty' => 'border-color: {{VALUE}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'quantity_style_focus', array( 'label' => __( 'Focus', 'openbuilder' ) ) ),
	array(
		'control',
		'quantity_text_color_focus',
		array(
			'label'     => __( 'Quantity text color focus', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .quantity .qty:focus' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'quantity_bg_color_focus',
		array(
			'label'     => __( 'Quantity background color focus', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .quantity .qty:focus' => 'background-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'quantity_border_color_focus',
		array(
			'label'     => __( 'Quantity border color focus', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .quantity .qty:focus' => 'border-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'quantity_transition',
		array(
			'label'     => __( 'Quantity transition', 'openbuilder' ),
			'type'      => 'slider',
			'default'   => array( 'size' => 0.2 ),
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3,
					'step' => 0.1,
				),
			),
			'selectors' => array( '{{WRAPPER}} .quantity .qty' => 'transition: all {{SIZE}}s' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_atc_variations_style',
		array(
			'label' => __( 'Atc variations', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'variations_width',
		array(
			'label'      => __( 'Variations width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array( 'unit' => '%' ),
			'selectors'  => array( '.woocommerce {{WRAPPER}} form.cart .variations' => 'width: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'variations_spacing',
		array(
			'label'      => __( 'Variations spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} form.cart .variations' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'variations_space_between',
		array(
			'label'      => __( 'Variations space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} form.cart table.variations tr th, .woocommerce {{WRAPPER}} form.cart table.variations tr td' => 'padding-top: calc( {{SIZE}}{{UNIT}}/2 ); padding-bottom: calc( {{SIZE}}{{UNIT}}/2 );',
			),
		),
	),
	array(
		'control',
		'heading_variations_label_style',
		array(
			'label'     => __( 'Heading variations label', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'variations_label_color_focus',
		array(
			'label'     => __( 'Variations label color focus', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} form.cart table.variations label' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'variations_label_typography',
			'selector' => '.woocommerce {{WRAPPER}} form.cart table.variations label',
		),
	),
	array(
		'control',
		'heading_variations_select_style',
		array(
			'label'     => __( 'Heading variations select', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'variations_select_color',
		array(
			'label'     => __( 'Variations select color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} form.cart table.variations td.value select' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'variations_select_bg_color',
		array(
			'label'     => __( 'Variations select background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} form.cart table.variations td.value select, .woocommerce {{WRAPPER}} form.cart table.variations td.value:before' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'variations_select_border_color',
		array(
			'label'     => __( 'Variations select border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} form.cart table.variations td.value select, .woocommerce {{WRAPPER}} form.cart table.variations td.value:before' => 'border: 1px solid {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'variations_select_typography',
			'selector' => '.woocommerce {{WRAPPER}} form.cart table.variations td.value select, .woocommerce div.product.elementor{{WRAPPER}} form.cart table.variations td.value:before',
		),
	),
	array(
		'control',
		'variations_select_border_radius',
		array(
			'label'      => __( 'Variations select border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} form.cart table.variations td.value select, .woocommerce {{WRAPPER}} form.cart table.variations td.value:before' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
);
