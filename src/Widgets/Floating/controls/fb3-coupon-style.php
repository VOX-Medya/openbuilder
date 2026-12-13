<?php
/**
 * Controls of the Coupon style widget, in registration order.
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
		'style_coupon',
		array(
			'label' => __( 'Coupon', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'style_coupon_type',
		array(
			'label'   => __( 'Coupon type', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'cutout',
			'options' => array(
				'text'          => __( 'Text', 'openbuilder' ),
				'cutout'        => __( 'Cutout', 'openbuilder' ),
				'price-tag'     => __( 'Price tag', 'openbuilder' ),
				'gift-tag'      => __( 'Gift tag', 'openbuilder' ),
				'round-ticket'  => __( 'Round ticket', 'openbuilder' ),
				'square-ticket' => __( 'Square ticket', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'style_coupon_icon_position',
		array(
			'label'                => __( 'Coupon icon position', 'openbuilder' ),
			'type'                 => 'choose',
			'default'              => is_rtl() ? 'row-reverse' : 'row',
			'toggle'               => false,
			'options'              => array(
				'row'         => array(
					'title' => __( 'Row', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'row-reverse' => array(
					'title' => __( 'Row reverse', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'selectors_dictionary' => array(
				'row'         => is_rtl() ? 'row-reverse' : 'row',
				'row-reverse' => is_rtl() ? 'row' : 'row-reverse',
			),
			'selectors'            => array(
				'{{WRAPPER}} .e-floating-bars__coupon-text-group' => 'flex-direction: {{VALUE}};',
			),
			'condition'            => array( 'coupon_copy_icon[value]!' => '' ),
		),
	),
	array(
		'control',
		'style_coupon_icon_spacing',
		array(
			'label'      => __( 'Coupon icon spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-icon-gap: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'coupon_copy_icon[value]!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'style_coupon_typography',
			'selector' => '{{WRAPPER}} .e-floating-bars__coupon-button',
		),
	),
	array(
		'control',
		'style_coupon_text_color',
		array(
			'label'     => __( 'Coupon text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-button-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'style_coupon_bg_color',
		array(
			'label'     => __( 'Coupon background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-bg-color: {{VALUE}}' ),
			'condition' => array( 'style_coupon_type!' => 'text' ),
		),
	),
	array(
		'control',
		'style_coupon_show_border',
		array(
			'label'        => __( 'Coupon show border', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => array( 'style_coupon_type!' => 'text' ),
		),
	),
	array(
		'responsive',
		'style_coupon_border_width',
		array(
			'label'      => __( 'Coupon border width', 'openbuilder' ),
			'type'       => 'slider',
			'range'      => array(
				'%'  => array(
					'min' => 10,
					'max' => 100,
				),
				'px' => array(
					'min' => 0,
					'max' => 10,
				),
			),
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-border-width: {{SIZE}}{{UNIT}}',
			),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'style_coupon_show_border',
						'operator' => '===',
						'value'    => 'yes',
					),
					array(
						'name'     => 'style_coupon_type',
						'operator' => '!==',
						'value'    => 'text',
					),
				),
			),
		),
	),
	array(
		'control',
		'style_coupon_border_color',
		array(
			'label'      => __( 'Coupon border color', 'openbuilder' ),
			'type'       => 'color',
			'selectors'  => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-border-color: {{VALUE}}',
			),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'style_coupon_show_border',
						'operator' => '===',
						'value'    => 'yes',
					),
					array(
						'name'     => 'style_coupon_type',
						'operator' => '!==',
						'value'    => 'text',
					),
				),
			),
		),
	),
	array(
		'control',
		'style_coupon_success_message_duration',
		array(
			'label'              => __( 'Coupon success message duration', 'openbuilder' ),
			'type'               => 'slider',
			'size_units'         => array( 's', 'ms' ),
			'default'            => array( 'unit' => 's' ),
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'style_coupon_padding',
		array(
			'label'      => __( 'Coupon padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-padding-block-end: {{BOTTOM}}{{UNIT}} !important; --e-floating-bars-coupon-padding-block-start: {{TOP}}{{UNIT}} !important; --e-floating-bars-coupon-padding-inline-end: {{RIGHT}}{{UNIT}} !important; --e-floating-bars-coupon-padding-inline-start: {{LEFT}}{{UNIT}} !important;',
			),
			'condition'  => array(
				'style_coupon_type!' => array( 'text', 'price-tag', 'gift-tag', 'round-ticket', 'square-ticket' ),
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'style_coupon_animation',
		array(
			'label'              => __( 'Coupon animation', 'openbuilder' ),
			'type'               => 'animation',
			'frontend_available' => true,
			'separator'          => 'before',
		),
	),
	array(
		'control',
		'style_coupon_animation_duration',
		array(
			'label'        => __( 'Coupon animation duration', 'openbuilder' ),
			'type'         => 'select',
			'default'      => '1000',
			'options'      => array(
				2000 => __( '2000', 'openbuilder' ),
				1000 => __( '1000', 'openbuilder' ),
				800  => __( '800', 'openbuilder' ),
			),
			'selectors'    => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-animation-duration: {{VALUE}}ms',
			),
			'prefix_class' => 'animated-',
			'conditions'   => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'style_coupon_animation',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'style_coupon_animation',
						'operator' => '!==',
						'value'    => 'none',
					),
				),
			),
		),
	),
	array(
		'control',
		'style_coupon_animation_delay',
		array(
			'label'              => __( 'Coupon animation delay', 'openbuilder' ),
			'type'               => 'number',
			'min'                => 0,
			'step'               => 100,
			'selectors'          => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-coupon-animation-delay: {{SIZE}}ms;',
			),
			'render_type'        => 'none',
			'frontend_available' => true,
			'conditions'         => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'style_coupon_animation',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'style_coupon_animation',
						'operator' => '!==',
						'value'    => 'none',
					),
				),
			),
		),
	),
	array( 'end_section' ),
);
