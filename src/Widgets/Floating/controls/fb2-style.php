<?php
/**
 * Controls of the Ticker floating bar style widget, in registration order.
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
		'style_floating_bar',
		array(
			'label' => __( 'Floating bar', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'style_floating_bar_horizontal_position',
		array(
			'label'                => __( 'Floating bar horizontal position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start' => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'end'   => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'default'              => 'end',
			'toggle'               => true,
			'selectors'            => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-ticker-controls-order: {{VALUE}}',
			),
			'selectors_dictionary' => array(
				'start' => '-1',
				'end'   => '2',
			),
			'conditions'           => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'floating_bar_close_switch',
						'operator' => '===',
						'value'    => 'yes',
					),
					array(
						'name'     => 'floating_bar_pause_switch',
						'operator' => '===',
						'value'    => 'yes',
					),
				),
			),
		),
	),
	array(
		'responsive',
		'style_floating_bar_controls_size',
		array(
			'label'      => __( 'Floating bar controls size', 'openbuilder' ),
			'type'       => 'slider',
			'range'      => array(
				'px' => array(
					'min' => 0,
					'max' => 150,
				),
			),
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-controls-icon-size: {{SIZE}}{{UNIT}}',
			),
			'separator'  => 'after',
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'floating_bar_close_switch',
						'operator' => '===',
						'value'    => 'yes',
					),
					array(
						'name'     => 'floating_bar_pause_switch',
						'operator' => '===',
						'value'    => 'yes',
					),
				),
			),
		),
	),
	array( 'call', 'add_floating_bar_pause_style_controls', array() ),
	array( 'call', 'add_floating_bar_close_button_style_controls', array() ),
	array(
		'responsive',
		'style_floating_bar_element_spacing',
		array(
			'label'      => __( 'Floating bar element spacing', 'openbuilder' ),
			'type'       => 'slider',
			'range'      => array(
				'px' => array(
					'min' => 0,
					'max' => 50,
				),
			),
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-headlines-gap: {{SIZE}}{{UNIT}}',
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'style_floating_bar_padding',
		array(
			'label'      => __( 'Floating bar padding', 'openbuilder' ),
			'type'       => 'slider',
			'range'      => array(
				'px' => array(
					'min' => 0,
					'max' => 50,
				),
			),
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-vertical-padding: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'call', 'add_floating_bar_background_style_controls', array() ),
	array( 'end_section' ),
);
