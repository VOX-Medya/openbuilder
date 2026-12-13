<?php
/**
 * Controls of the Business card identity style widget, in registration order.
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
		'identity_section_style',
		array(
			'label' => __( 'Identity section', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'identity_section_style_cover_heading',
		array(
			'label'     => __( 'Cover', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'none',
		),
	),
	array( 'call', 'add_identity_image_cover_control', array( array() ) ),
	array(
		'control',
		'identity_section_style_profile_heading',
		array(
			'label'     => __( 'Profile', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'call', 'add_identity_image_profile_controls', array( array() ) ),
	array(
		'control',
		'identity_section_style_divider_heading',
		array(
			'label'     => __( 'Divider', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'identity_section_style_cover_divider_bottom',
		array(
			'label'   => __( 'Cover divider bottom', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				''                      => __( 'Default', 'openbuilder' ),
				'mountains'             => __( 'Mountains', 'openbuilder' ),
				'drops'                 => __( 'Drops', 'openbuilder' ),
				'clouds'                => __( 'Clouds', 'openbuilder' ),
				'zigzag'                => __( 'Zigzag', 'openbuilder' ),
				'pyramids'              => __( 'Pyramids', 'openbuilder' ),
				'triangle'              => __( 'Triangle', 'openbuilder' ),
				'triangle-asymmetrical' => __( 'Triangle asymmetrical', 'openbuilder' ),
				'tilt'                  => __( 'Tilt', 'openbuilder' ),
				'opacity-tilt'          => __( 'Opacity tilt', 'openbuilder' ),
				'opacity-fan'           => __( 'Opacity fan', 'openbuilder' ),
				'curve'                 => __( 'Curve', 'openbuilder' ),
				'curve-asymmetrical'    => __( 'Curve asymmetrical', 'openbuilder' ),
				'waves'                 => __( 'Waves', 'openbuilder' ),
				'wave-brush'            => __( 'Wave brush', 'openbuilder' ),
				'waves-pattern'         => __( 'Waves pattern', 'openbuilder' ),
				'book'                  => __( 'Book', 'openbuilder' ),
				'split'                 => __( 'Split', 'openbuilder' ),
				'arrow'                 => __( 'Arrow', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'identity_section_style_cover_divider_bottom_color',
		array(
			'label'     => __( 'Cover divider bottom color', 'openbuilder' ),
			'type'      => 'color',
			'condition' => array( 'identity_section_style_cover_divider_bottom!' => '' ),
			'selectors' => array(
				'{{WRAPPER}} .e-link-in-bio__identity-image .elementor-shape-bottom .elementor-shape-fill' => 'fill: {{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'identity_section_style_cover_divider_bottom_width',
		array(
			'label'          => __( 'Cover divider bottom width', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( '%', 'vw', 'custom' ),
			'default'        => array( 'unit' => '%' ),
			'tablet_default' => array( 'unit' => '%' ),
			'mobile_default' => array( 'unit' => '%' ),
			'range'          => array(
				'%'  => array(
					'min'  => 100,
					'max'  => 300,
					'step' => 1,
				),
				'vw' => array(
					'min'  => 100,
					'max'  => 300,
					'step' => 1,
				),
			),
			'condition'      => array(
				'identity_section_style_cover_divider_bottom' => array(
					'mountains',
					'zigzag',
					'pyramids',
					'triangle',
					'triangle-asymmetrical',
					'opacity-tilt',
					'opacity-fan',
					'curve',
					'curve-asymmetrical',
					'waves',
					'wave-brush',
					'waves-pattern',
					'book',
					'split',
					'arrow',
				),
			),
			'selectors'      => array(
				'{{WRAPPER}} .e-link-in-bio__identity-image .elementor-shape-bottom svg' => 'width: calc({{SIZE}}{{UNIT}} + 1.3px)',
			),
		),
	),
	array(
		'responsive',
		'identity_section_style_cover_divider_bottom_height',
		array(
			'label'      => __( 'Cover divider bottom height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 500 ),
				'em'  => array( 'max' => 50 ),
				'rem' => array( 'max' => 50 ),
			),
			'condition'  => array( 'identity_section_style_cover_divider_bottom!' => '' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-link-in-bio__identity-image .elementor-shape-bottom svg' => 'height: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'identity_section_style_cover_divider_bottom_negative',
		array(
			'label'     => __( 'Cover divider bottom negative', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'condition' => array(
				'identity_section_style_cover_divider_bottom' => array(
					'drops',
					'clouds',
					'pyramids',
					'triangle',
					'triangle-asymmetrical',
					'curve',
					'curve-asymmetrical',
					'waves',
					'book',
					'split',
					'arrow',
				),
			),
		),
	),
	array( 'end_section' ),
);
