<?php
/**
 * Controls of the Ticker widget, in registration order.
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
		'style_ticker',
		array(
			'label' => __( 'Ticker', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'responsive',
		'style_ticker_animation_type',
		array(
			'label'              => __( 'Ticker animation type', 'openbuilder' ),
			'type'               => 'select',
			'mobile_default'     => 'autoplay',
			'options'            => array(
				'autoplay' => __( 'Autoplay', 'openbuilder' ),
				'scroll'   => __( 'Scroll', 'openbuilder' ),
			),
			'frontend_available' => true,
			'desktop_default'    => 'autoplay',
		),
	),
	array(
		'responsive',
		'style_ticker_scroll_direction',
		array(
			'label'                => __( 'Ticker scroll direction', 'openbuilder' ),
			'type'                 => 'choose',
			'mobile_default'       => 'forwards',
			'toggle'               => false,
			'options'              => array(
				'forwards' => array(
					'title' => __( 'Forwards', 'openbuilder' ),
					'icon'  => 'eicon-arrow-left',
				),
				'reverse'  => array(
					'title' => __( 'Reverse', 'openbuilder' ),
					'icon'  => 'eicon-arrow-right',
				),
			),
			'selectors_dictionary' => array(
				'forwards' => is_rtl() ? 'reverse' : 'forwards',
				'reverse'  => is_rtl() ? 'forwards' : 'reverse',
			),
			'selectors'            => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-scroll-direction: {{VALUE}};',
			),
			'frontend_available'   => true,
			'condition'            => array( 'style_ticker_animation_type' => 'autoplay' ),
			'desktop_default'      => 'forwards',
		),
	),
	array(
		'control',
		'style_ticker_scroll_speed',
		array(
			'label'     => __( 'Ticker scroll speed', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0.5,
					'max'  => 100,
					'step' => 0.5,
				),
			),
			'selectors' => array(
				'{{WRAPPER}} .e-floating-bars' => '--e-floating-bars-scroll-duration: {{SIZE}}s;',
			),
			'condition' => array( 'style_ticker_animation_type' => 'autoplay' ),
		),
	),
	array(
		'control',
		'style_ticker_pause_hover',
		array(
			'label'        => __( 'Ticker pause hover', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => array( 'style_ticker_animation_type' => 'autoplay' ),
		),
	),
	array( 'end_section' ),
);
