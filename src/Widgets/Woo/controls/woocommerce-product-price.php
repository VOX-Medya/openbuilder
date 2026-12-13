<?php
/**
 * Controls of the woocommerce-product-price widget, in registration order.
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
		'section_price_style',
		array(
			'label' => __( 'Price', 'openbuilder' ),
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
		'text_align',
		array(
			'label'                => __( 'Text align', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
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
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => 'start',
				'right' => 'end',
			),
			'selectors'            => array( '{{WRAPPER}}' => 'text-align: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'price_color',
		array(
			'label'     => __( 'Price color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array( '.woocommerce {{WRAPPER}} .price' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '.woocommerce {{WRAPPER}} .price',
		),
	),
	array(
		'control',
		'sale_heading',
		array(
			'label'     => __( 'Sale heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'sale_price_color',
		array(
			'label'     => __( 'Sale price color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .price ins' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'sale_price_typography',
			'selector' => '.woocommerce {{WRAPPER}} .price ins',
		),
	),
	array(
		'control',
		'price_block',
		array(
			'label'        => __( 'Price block', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'yes',
			'prefix_class' => 'elementor-product-price-block-',
		),
	),
	array(
		'responsive',
		'sale_price_spacing',
		array(
			'label'      => __( 'Sale price spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}}:not(.elementor-product-price-block-yes) del' => 'margin-right: {{SIZE}}{{UNIT}}',
				'body.rtl {{WRAPPER}}:not(.elementor-product-price-block-yes) del' => 'margin-left: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-product-price-block-yes del' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
);
