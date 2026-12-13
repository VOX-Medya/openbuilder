<?php
/**
 * Controls of the Progress Tracker widget, in registration order.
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
		'section_content_scrolling_tracker',
		array(
			'label' => __( 'Content scrolling tracker', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'control',
		'type',
		array(
			'label'              => __( 'Type', 'openbuilder' ),
			'type'               => 'select',
			'frontend_available' => true,
			'options'            => array(
				'horizontal' => __( 'Horizontal', 'openbuilder' ),
				'circular'   => __( 'Circular', 'openbuilder' ),
			),
			'default'            => 'horizontal',
		),
	),
	array(
		'control',
		'relative_to',
		array(
			'label'              => __( 'Relative to', 'openbuilder' ),
			'type'               => 'select',
			'frontend_available' => true,
			'options'            => array(
				'entire_page'  => __( 'Entire page', 'openbuilder' ),
				'post_content' => __( 'Post content', 'openbuilder' ),
				'selector'     => __( 'Selector', 'openbuilder' ),
			),
			'default'            => 'entire_page',
		),
	),
	array(
		'control',
		'selector',
		array(
			'label'              => __( 'Selector', 'openbuilder' ),
			'type'               => 'text',
			'frontend_available' => true,
			'condition'          => array( 'relative_to' => 'selector' ),
		),
	),
	// note control relative_to_description (raw_html) left out.
	array(
		'control',
		'direction',
		array(
			'label'              => __( 'Direction', 'openbuilder' ),
			'type'               => 'choose',
			'options'            => array(
				'ltr' => array(
					'title' => __( 'Ltr', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'rtl' => array(
					'title' => __( 'Rtl', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'render_type'        => 'template',
			'frontend_available' => true,
			'selectors'          => array( '{{WRAPPER}}' => '--direction: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'percentage',
		array(
			'label'              => __( 'Percentage', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'no',
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'percentage_position',
		array(
			'label'     => __( 'Percentage position', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'rtl' => array(
					'title' => __( 'Rtl', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'ltr' => array(
					'title' => __( 'Ltr', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'condition' => array(
				'type'       => 'horizontal',
				'percentage' => 'yes',
			),
			'selectors' => array( '{{WRAPPER}}' => '--text-direction: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_scrolling_tracker',
		array(
			'label' => __( 'Scrolling tracker', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'circular_size',
		array(
			'label'      => __( 'Circular size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--circular-width: {{SIZE}}{{UNIT}}; --circular-height: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'type' => 'circular' ),
		),
	),
	array(
		'control',
		'heading_progress_style',
		array(
			'label' => __( 'Heading progress', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'circular_color',
		array(
			'label'     => __( 'Circular color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--circular-color: {{VALUE}}' ),
			'condition' => array( 'type' => 'circular' ),
		),
	),
	array(
		'responsive',
		'circular_width',
		array(
			'label'      => __( 'Circular width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 400 ),
				'em'  => array( 'max' => 40 ),
				'rem' => array( 'max' => 40 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--circular-progress-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'type' => 'circular' ),
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'     => __( 'Align', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'left'   => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'right'  => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
			),
			'condition' => array( 'type' => 'circular' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'horizontal_color',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .current-progress',
			'condition'      => array( 'type' => 'horizontal' ),
			'fields_options' => array( 'background' => array( 'label' => __( 'Background', 'openbuilder' ) ) ),
		),
	),
	array(
		'control',
		'horizontal_border_style',
		array(
			'label'     => __( 'Horizontal border style', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'none',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--horizontal-progress-border: {{VALUE}};' ),
			'condition' => array( 'type' => 'horizontal' ),
		),
	),
	array(
		'responsive',
		'horizontal_border_width',
		array(
			'label'      => __( 'Horizontal border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--horizontal-progress-border-top-width: {{TOP}}{{UNIT}}; --horizontal-progress-border-right-width: {{RIGHT}}{{UNIT}}; --horizontal-progress-border-bottom-width: {{BOTTOM}}{{UNIT}}; --horizontal-progress-border-left-width: {{LEFT}}{{UNIT}};',
			),
			'condition'  => array(
				'horizontal_border_style!' => 'none',
				'type'                     => 'horizontal',
			),
		),
	),
	array(
		'control',
		'horizontal_border_color',
		array(
			'label'     => __( 'Horizontal border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--horizontal-progress-border-color: {{VALUE}}' ),
			'condition' => array(
				'horizontal_border_style!' => 'none',
				'type'                     => 'horizontal',
			),
		),
	),
	array(
		'responsive',
		'horizontal_border_radius',
		array(
			'label'      => __( 'Horizontal border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--progress-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'type' => 'horizontal' ),
		),
	),
	array(
		'control',
		'heading_tracker_background_style',
		array(
			'label'     => __( 'Heading tracker background', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'circular_background_color',
		array(
			'label'     => __( 'Circular background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--circular-background-color: {{VALUE}}' ),
			'condition' => array( 'type' => 'circular' ),
		),
	),
	array(
		'responsive',
		'circular_background_width',
		array(
			'label'      => __( 'Circular background width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 400 ),
				'em'  => array( 'max' => 40 ),
				'rem' => array( 'max' => 40 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--circular-background-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'type' => 'circular' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'horizontal_background_color',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-scrolling-tracker-horizontal',
			'fields_options' => array( 'background' => array( 'label' => __( 'Background', 'openbuilder' ) ) ),
			'condition'      => array( 'type' => 'horizontal' ),
		),
	),
	array(
		'responsive',
		'horizontal_height',
		array(
			'label'      => __( 'Horizontal height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--horizontal-height: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'type' => 'horizontal' ),
		),
	),
	array(
		'control',
		'horizontal_tracker_border_style',
		array(
			'label'     => __( 'Horizontal tracker border style', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'none',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--horizontal-border-style: {{VALUE}};' ),
			'condition' => array( 'type' => 'horizontal' ),
		),
	),
	array(
		'responsive',
		'horizontal_tracker_border_width',
		array(
			'label'      => __( 'Horizontal tracker border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--horizontal-border-top-width: {{TOP}}{{UNIT}}; --horizontal-border-right-width: {{RIGHT}}{{UNIT}}; --horizontal-border-bottom-width: {{BOTTOM}}{{UNIT}}; --horizontal-border-left-width: {{LEFT}}{{UNIT}};',
			),
			'condition'  => array(
				'horizontal_tracker_border_style!' => 'none',
				'type'                             => 'horizontal',
			),
		),
	),
	array(
		'control',
		'horizontal_tracker_border_color',
		array(
			'label'     => __( 'Horizontal tracker border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--horizontal-border-color: {{VALUE}}' ),
			'condition' => array(
				'horizontal_tracker_border_style!' => 'none',
				'type'                             => 'horizontal',
			),
		),
	),
	array(
		'responsive',
		'horizontal_tracker_border_radius',
		array(
			'label'      => __( 'Horizontal tracker border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'type' => 'horizontal' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-scrolling-tracker',
			'condition' => array( 'type' => 'horizontal' ),
		),
	),
	array(
		'responsive',
		'horizontal_padding',
		array(
			'label'      => __( 'Horizontal padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--tracker-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'type' => 'horizontal' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section__content_style_scrolling_tracker',
		array(
			'label'     => __( 'Content style scrolling tracker', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'percentage' => 'yes' ),
		),
	),
	array(
		'control',
		'heading_percentage_style',
		array(
			'label'     => __( 'Heading percentage', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'percentage_color',
		array(
			'label'              => __( 'Percentage color', 'openbuilder' ),
			'type'               => 'color',
			'selectors'          => array( '{{WRAPPER}}' => '--percentage-color: {{VALUE}}' ),
			'frontend_available' => true,
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'percentage_typography',
			'selector' => '{{WRAPPER}} .current-progress-percentage',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'percentage_text_shadow',
			'selector' => '{{WRAPPER}} .current-progress-percentage',
		),
	),
	array( 'end_section' ),
);
