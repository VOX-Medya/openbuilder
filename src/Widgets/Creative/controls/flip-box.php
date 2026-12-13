<?php
/**
 * Controls of the Flip Box widget, in registration order.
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
	array( 'section', 'section_side_a_content', array( 'label' => __( 'Side a content', 'openbuilder' ) ) ),
	array(
		'control',
		'graphic_element',
		array(
			'label'   => __( 'Graphic element', 'openbuilder' ),
			'type'    => 'choose',
			'options' => array(
				'none'  => array(
					'title' => __( 'None', 'openbuilder' ),
					'icon'  => 'eicon-ban',
				),
				'image' => array(
					'title' => __( 'Image', 'openbuilder' ),
					'icon'  => 'eicon-image-bold',
				),
				'icon'  => array(
					'title' => __( 'Icon', 'openbuilder' ),
					'icon'  => 'eicon-star',
				),
			),
			'default' => 'icon',
		),
	),
	array(
		'control',
		'image',
		array(
			'label'     => __( 'Image', 'openbuilder' ),
			'type'      => 'media',
			'default'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'group',
		'image-size',
		array(
			'name'      => 'image',
			'default'   => 'thumbnail',
			'condition' => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'control',
		'selected_icon',
		array(
			'label'            => __( 'Selected icon', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'default'          => array(
				'value'   => 'fas fa-star',
				'library' => 'fa-solid',
			),
			'condition'        => array( 'graphic_element' => 'icon' ),
		),
	),
	array(
		'control',
		'title_text_a',
		array(
			'label'       => __( 'Title text a', 'openbuilder' ),
			'type'        => 'text',
			'default'     => 'This is the heading',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'separator'   => 'before',
		),
	),
	array(
		'control',
		'description_text_a',
		array(
			'label'   => __( 'Description text a', 'openbuilder' ),
			'type'    => 'textarea',
			'default' => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
			'dynamic' => array( 'active' => true ),
			'rows'    => 10,
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_side_b_content', array( 'label' => __( 'Side b content', 'openbuilder' ) ) ),
	array(
		'control',
		'title_text_b',
		array(
			'label'       => __( 'Title text b', 'openbuilder' ),
			'type'        => 'text',
			'default'     => 'This is the heading',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
		),
	),
	array(
		'control',
		'description_text_b',
		array(
			'label'   => __( 'Description text b', 'openbuilder' ),
			'type'    => 'textarea',
			'default' => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
			'dynamic' => array( 'active' => true ),
			'rows'    => 10,
		),
	),
	array(
		'control',
		'button_text',
		array(
			'label'   => __( 'Button text', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Click Here',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'link',
		array(
			'label'   => __( 'Link', 'openbuilder' ),
			'type'    => 'url',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'link_click',
		array(
			'label'     => __( 'Link click', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'box'    => __( 'Box', 'openbuilder' ),
				'button' => __( 'Button', 'openbuilder' ),
			),
			'default'   => 'button',
			'condition' => array( 'link[url]!' => '' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_box_settings', array( 'label' => __( 'Box settings', 'openbuilder' ) ) ),
	array(
		'control',
		'title_tag',
		array(
			'label'   => __( 'Title tag', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				'h1'   => __( 'H1', 'openbuilder' ),
				'h2'   => __( 'H2', 'openbuilder' ),
				'h3'   => __( 'H3', 'openbuilder' ),
				'h4'   => __( 'H4', 'openbuilder' ),
				'h5'   => __( 'H5', 'openbuilder' ),
				'h6'   => __( 'H6', 'openbuilder' ),
				'div'  => __( 'Div', 'openbuilder' ),
				'span' => __( 'Span', 'openbuilder' ),
				'p'    => __( 'P', 'openbuilder' ),
			),
			'default' => 'h3',
		),
	),
	array(
		'control',
		'description_tag',
		array(
			'label'   => __( 'Description tag', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				'h1'   => __( 'H1', 'openbuilder' ),
				'h2'   => __( 'H2', 'openbuilder' ),
				'h3'   => __( 'H3', 'openbuilder' ),
				'h4'   => __( 'H4', 'openbuilder' ),
				'h5'   => __( 'H5', 'openbuilder' ),
				'h6'   => __( 'H6', 'openbuilder' ),
				'div'  => __( 'Div', 'openbuilder' ),
				'span' => __( 'Span', 'openbuilder' ),
				'p'    => __( 'P', 'openbuilder' ),
			),
			'default' => 'div',
		),
	),
	array(
		'responsive',
		'height',
		array(
			'label'      => __( 'Height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 100,
					'max' => 1000,
				),
				'em'  => array(
					'min' => 10,
					'max' => 100,
				),
				'rem' => array(
					'min' => 10,
					'max' => 100,
				),
				'vh'  => array(
					'min' => 10,
					'max' => 100,
				),
			),
			'separator'  => 'before',
			'selectors'  => array( '{{WRAPPER}} .elementor-flip-box' => 'height: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'border_radius',
		array(
			'label'      => __( 'Border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'separator'  => 'after',
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__layer, {{WRAPPER}} .elementor-flip-box__layer__overlay' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'flip_effect',
		array(
			'label'        => __( 'Flip effect', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'flip',
			'options'      => array(
				'flip'     => __( 'Flip', 'openbuilder' ),
				'slide'    => __( 'Slide', 'openbuilder' ),
				'push'     => __( 'Push', 'openbuilder' ),
				'zoom-in'  => __( 'Zoom in', 'openbuilder' ),
				'zoom-out' => __( 'Zoom out', 'openbuilder' ),
				'fade'     => __( 'Fade', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-flip-box--effect-',
		),
	),
	array(
		'control',
		'flip_direction',
		array(
			'label'        => __( 'Flip direction', 'openbuilder' ),
			'type'         => 'choose',
			'default'      => 'up',
			'options'      => array(
				'left'  => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'right' => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
				'up'    => array(
					'title' => __( 'Up', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'down'  => array(
					'title' => __( 'Down', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'toggle'       => false,
			'condition'    => array( 'flip_effect!' => array( 'fade', 'zoom-in', 'zoom-out' ) ),
			'prefix_class' => 'elementor-flip-box--direction-',
		),
	),
	array(
		'control',
		'flip_3d',
		array(
			'label'        => __( 'Flip 3d', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'elementor-flip-box--3d',
			'default'      => '',
			'prefix_class' => '',
			'condition'    => array( 'flip_effect' => 'flip' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_a',
		array(
			'label' => __( 'Style a', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'background_a',
			'types'    => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .elementor-flip-box__front',
		),
	),
	array(
		'control',
		'background_overlay_a',
		array(
			'label'     => __( 'Background overlay a', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__overlay' => 'background-color: {{VALUE}};',
			),
			'separator' => 'before',
			'condition' => array( 'background_a_image[id]!' => '' ),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'      => 'background_overlay_a_filters',
			'selector'  => '{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__overlay',
			'condition' => array( 'background_overlay_a!' => '' ),
		),
	),
	array(
		'control',
		'background_overlay_a_blend_mode',
		array(
			'label'     => __( 'Background overlay a blend mode', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				''            => __( 'Default', 'openbuilder' ),
				'multiply'    => __( 'Multiply', 'openbuilder' ),
				'screen'      => __( 'Screen', 'openbuilder' ),
				'overlay'     => __( 'Overlay', 'openbuilder' ),
				'darken'      => __( 'Darken', 'openbuilder' ),
				'lighten'     => __( 'Lighten', 'openbuilder' ),
				'color-dodge' => __( 'Color dodge', 'openbuilder' ),
				'color-burn'  => __( 'Color burn', 'openbuilder' ),
				'hue'         => __( 'Hue', 'openbuilder' ),
				'saturation'  => __( 'Saturation', 'openbuilder' ),
				'color'       => __( 'Color', 'openbuilder' ),
				'exclusion'   => __( 'Exclusion', 'openbuilder' ),
				'luminosity'  => __( 'Luminosity', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__overlay' => 'mix-blend-mode: {{VALUE}}',
			),
			'condition' => array( 'background_overlay_a!' => '' ),
		),
	),
	array(
		'responsive',
		'padding_a',
		array(
			'label'      => __( 'Padding a', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'separator'  => 'before',
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__overlay' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'alignment_a',
		array(
			'label'                => __( 'Alignment a', 'openbuilder' ),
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
			'default'              => 'center',
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => is_rtl() ? 'end' : 'start',
				'right' => is_rtl() ? 'start' : 'end',
			),
			'selectors'            => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__overlay' => 'text-align: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'vertical_position_a',
		array(
			'label'                => __( 'Vertical position a', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'top'    => array(
					'title' => __( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'middle' => array(
					'title' => __( 'Middle', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'bottom' => array(
					'title' => __( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'selectors_dictionary' => array(
				'top'    => 'flex-start',
				'middle' => 'center',
				'bottom' => 'flex-end',
			),
			'selectors'            => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__overlay' => 'justify-content: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'      => 'border_a',
			'selector'  => '{{WRAPPER}} .elementor-flip-box__front',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'shadow_a',
			'selector' => '{{WRAPPER}} .elementor-flip-box__front',
		),
	),
	array(
		'control',
		'heading_image_style',
		array(
			'label'     => __( 'Heading image', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'graphic_element' => 'image' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'image_spacing',
		array(
			'label'      => __( 'Image spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-flip-box__image' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'control',
		'image_width',
		array(
			'label'      => __( 'Image width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array( 'unit' => '%' ),
			'range'      => array(
				'%' => array(
					'min' => 5,
					'max' => 100,
				),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-flip-box__image img' => 'width: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'control',
		'image_opacity',
		array(
			'label'     => __( 'Image opacity', 'openbuilder' ),
			'type'      => 'slider',
			'default'   => array( 'size' => 1 ),
			'range'     => array(
				'px' => array(
					'max'  => 1,
					'min'  => 0.1,
					'step' => 0.01,
				),
			),
			'selectors' => array( '{{WRAPPER}} .elementor-flip-box__image' => 'opacity: {{SIZE}};' ),
			'condition' => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'      => 'image_border',
			'selector'  => '{{WRAPPER}} .elementor-flip-box__image img',
			'condition' => array( 'graphic_element' => 'image' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'image_border_radius',
		array(
			'label'      => __( 'Image border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__image img' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
			'condition'  => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'control',
		'heading_icon_style',
		array(
			'label'     => __( 'Heading icon', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'graphic_element' => 'icon' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'icon_view',
		array(
			'label'     => __( 'Icon view', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'default' => __( 'Default', 'openbuilder' ),
				'stacked' => __( 'Stacked', 'openbuilder' ),
				'framed'  => __( 'Framed', 'openbuilder' ),
			),
			'default'   => 'default',
			'condition' => array( 'graphic_element' => 'icon' ),
		),
	),
	array(
		'control',
		'icon_shape',
		array(
			'label'     => __( 'Icon shape', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'circle' => __( 'Circle', 'openbuilder' ),
				'square' => __( 'Square', 'openbuilder' ),
			),
			'default'   => 'circle',
			'condition' => array(
				'icon_view!'      => 'default',
				'graphic_element' => 'icon',
			),
		),
	),
	array(
		'control',
		'icon_spacing',
		array(
			'label'      => __( 'Icon spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-icon-wrapper' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'graphic_element' => 'icon' ),
		),
	),
	array(
		'control',
		'icon_primary_color',
		array(
			'label'     => __( 'Icon primary color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .elementor-view-stacked .elementor-icon' => 'background-color: {{VALUE}}',
				'{{WRAPPER}} .elementor-view-stacked .elementor-icon svg' => 'stroke: {{VALUE}}',
				'{{WRAPPER}} .elementor-view-framed .elementor-icon, {{WRAPPER}} .elementor-view-default .elementor-icon' => 'color: {{VALUE}}; border-color: {{VALUE}}',
				'{{WRAPPER}} .elementor-view-framed .elementor-icon svg, {{WRAPPER}} .elementor-view-default .elementor-icon svg' => 'fill: {{VALUE}}; border-color: {{VALUE}}',
			),
			'condition' => array( 'graphic_element' => 'icon' ),
		),
	),
	array(
		'control',
		'icon_secondary_color',
		array(
			'label'     => __( 'Icon secondary color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'condition' => array(
				'graphic_element' => 'icon',
				'icon_view!'      => 'default',
			),
			'selectors' => array(
				'{{WRAPPER}} .elementor-view-framed .elementor-icon' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .elementor-view-framed .elementor-icon svg' => 'stroke: {{VALUE}};',
				'{{WRAPPER}} .elementor-view-stacked .elementor-icon' => 'color: {{VALUE}};',
				'{{WRAPPER}} .elementor-view-stacked .elementor-icon svg' => 'fill: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'icon_size',
		array(
			'label'      => __( 'Icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 6,
					'max' => 300,
				),
				'em'  => array(
					'min' => 0.6,
					'max' => 30,
				),
				'rem' => array(
					'min' => 0.6,
					'max' => 30,
				),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-icon'     => 'font-size: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .elementor-icon svg' => 'width: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'graphic_element' => 'icon' ),
		),
	),
	array(
		'control',
		'icon_padding',
		array(
			'label'     => __( 'Icon padding', 'openbuilder' ),
			'type'      => 'slider',
			'selectors' => array( '{{WRAPPER}} .elementor-icon' => 'padding: {{SIZE}}{{UNIT}};' ),
			'range'     => array(
				'em' => array(
					'min' => 0,
					'max' => 5,
				),
			),
			'condition' => array(
				'graphic_element' => 'icon',
				'icon_view!'      => 'default',
			),
		),
	),
	array(
		'control',
		'icon_rotate',
		array(
			'label'      => __( 'Icon rotate', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'deg', 'grad', 'rad', 'turn' ),
			'default'    => array(
				'size' => 0,
				'unit' => 'deg',
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-icon i'   => 'transform: rotate({{SIZE}}{{UNIT}});',
				'{{WRAPPER}} .elementor-icon svg' => 'transform: rotate({{SIZE}}{{UNIT}});',
			),
			'condition'  => array( 'graphic_element' => 'icon' ),
		),
	),
	array(
		'control',
		'icon_border_width',
		array(
			'label'      => __( 'Icon border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-icon' => 'border-width: {{SIZE}}{{UNIT}}' ),
			'condition'  => array(
				'graphic_element' => 'icon',
				'icon_view'       => 'framed',
			),
		),
	),
	array(
		'control',
		'icon_border_radius',
		array(
			'label'      => __( 'Icon border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-icon' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array(
				'graphic_element' => 'icon',
				'icon_view!'      => 'default',
			),
		),
	),
	array(
		'control',
		'heading_title_style_a',
		array(
			'label'     => __( 'Heading title style a', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'title_text_a!' => '' ),
		),
	),
	array(
		'control',
		'title_spacing_a',
		array(
			'label'      => __( 'Title spacing a', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array(
				'description_text_a!' => '',
				'title_text_a!'       => '',
			),
		),
	),
	array(
		'control',
		'title_color_a',
		array(
			'label'     => __( 'Title color a', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__title' => 'color: {{VALUE}}',
			),
			'condition' => array( 'title_text_a!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'title_typography_a',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'selector'  => '{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__title',
			'condition' => array( 'title_text_a!' => '' ),
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'text_stroke',
			'selector' => '{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__title',
		),
	),
	array(
		'control',
		'heading_description_style_a',
		array(
			'label'     => __( 'Heading description style a', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'description_text_a!' => '' ),
		),
	),
	array(
		'control',
		'description_color_a',
		array(
			'label'     => __( 'Description color a', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__description' => 'color: {{VALUE}}',
			),
			'condition' => array( 'description_text_a!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'description_typography_a',
			'global'    => array( 'default' => 'globals/typography?id=text' ),
			'selector'  => '{{WRAPPER}} .elementor-flip-box__front .elementor-flip-box__layer__description',
			'condition' => array( 'description_text_a!' => '' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_b',
		array(
			'label' => __( 'Style b', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'background_b',
			'types'    => array( 'classic', 'gradient' ),
			'selector' => '{{WRAPPER}} .elementor-flip-box__back',
		),
	),
	array(
		'control',
		'background_overlay_b',
		array(
			'label'     => __( 'Background overlay b', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__overlay' => 'background-color: {{VALUE}};',
			),
			'separator' => 'before',
			'condition' => array( 'background_b_image[id]!' => '' ),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'      => 'background_overlay_b_filters',
			'selector'  => '{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__overlay',
			'condition' => array( 'background_overlay_b!' => '' ),
		),
	),
	array(
		'control',
		'background_overlay_b_blend_mode',
		array(
			'label'     => __( 'Background overlay b blend mode', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				''            => __( 'Default', 'openbuilder' ),
				'multiply'    => __( 'Multiply', 'openbuilder' ),
				'screen'      => __( 'Screen', 'openbuilder' ),
				'overlay'     => __( 'Overlay', 'openbuilder' ),
				'darken'      => __( 'Darken', 'openbuilder' ),
				'lighten'     => __( 'Lighten', 'openbuilder' ),
				'color-dodge' => __( 'Color dodge', 'openbuilder' ),
				'color-burn'  => __( 'Color burn', 'openbuilder' ),
				'hue'         => __( 'Hue', 'openbuilder' ),
				'saturation'  => __( 'Saturation', 'openbuilder' ),
				'color'       => __( 'Color', 'openbuilder' ),
				'exclusion'   => __( 'Exclusion', 'openbuilder' ),
				'luminosity'  => __( 'Luminosity', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__overlay' => 'mix-blend-mode: {{VALUE}}',
			),
			'condition' => array( 'background_overlay_b!' => '' ),
		),
	),
	array(
		'responsive',
		'padding_b',
		array(
			'label'      => __( 'Padding b', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'separator'  => 'before',
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__overlay' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'alignment_b',
		array(
			'label'                => __( 'Alignment b', 'openbuilder' ),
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
			'default'              => 'center',
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => is_rtl() ? 'end' : 'start',
				'right' => is_rtl() ? 'start' : 'end',
			),
			'selectors'            => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__overlay' => 'text-align: {{VALUE}}',
				'{{WRAPPER}} .elementor-flip-box__button' => 'margin-inline-{{VALUE}}: 0',
			),
		),
	),
	array(
		'control',
		'vertical_position_b',
		array(
			'label'                => __( 'Vertical position b', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'top'    => array(
					'title' => __( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'middle' => array(
					'title' => __( 'Middle', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'bottom' => array(
					'title' => __( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'selectors_dictionary' => array(
				'top'    => 'flex-start',
				'middle' => 'center',
				'bottom' => 'flex-end',
			),
			'selectors'            => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__overlay' => 'justify-content: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'      => 'border_b',
			'selector'  => '{{WRAPPER}} .elementor-flip-box__back',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'shadow_b',
			'selector' => '{{WRAPPER}} .elementor-flip-box__back',
		),
	),
	array(
		'control',
		'heading_title_style_b',
		array(
			'label'     => __( 'Heading title style b', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'title_text_b!' => '' ),
		),
	),
	array(
		'control',
		'title_spacing_b',
		array(
			'label'      => __( 'Title spacing b', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'title_text_b!' => '' ),
		),
	),
	array(
		'control',
		'title_color_b',
		array(
			'label'     => __( 'Title color b', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__title' => 'color: {{VALUE}}',
			),
			'condition' => array( 'title_text_b!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'title_typography_b',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'selector'  => '{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__title',
			'condition' => array( 'title_text_b!' => '' ),
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'text_stroke_b',
			'selector' => '{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__title',
		),
	),
	array(
		'control',
		'heading_description_style_b',
		array(
			'label'     => __( 'Heading description style b', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'description_text_b!' => '' ),
		),
	),
	array(
		'control',
		'description_spacing_b',
		array(
			'label'      => __( 'Description spacing b', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__description' => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array(
				'description_text_b!' => '',
				'button_text!'        => '',
			),
		),
	),
	array(
		'control',
		'description_color_b',
		array(
			'label'     => __( 'Description color b', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__description' => 'color: {{VALUE}}',
			),
			'condition' => array( 'description_text_b!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'description_typography_b',
			'global'    => array( 'default' => 'globals/typography?id=text' ),
			'selector'  => '{{WRAPPER}} .elementor-flip-box__back .elementor-flip-box__layer__description',
			'condition' => array( 'description_text_b!' => '' ),
		),
	),
	array(
		'control',
		'heading_button',
		array(
			'label'     => __( 'Heading button', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_size',
		array(
			'label'     => __( 'Button size', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'sm',
			'options'   => array(
				'xs' => __( 'Xs', 'openbuilder' ),
				'sm' => __( 'Sm', 'openbuilder' ),
				'md' => __( 'Md', 'openbuilder' ),
				'lg' => __( 'Lg', 'openbuilder' ),
				'xl' => __( 'Xl', 'openbuilder' ),
			),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'button_typography',
			'selector'  => '{{WRAPPER}} .elementor-flip-box__button',
			'global'    => array( 'default' => 'globals/typography?id=accent' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array( 'tabs', 'button_tabs' ),
	array(
		'tab',
		'normal',
		array(
			'label'     => __( 'Normal', 'openbuilder' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-flip-box__button' => 'color: {{VALUE}};' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-flip-box__button',
			'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
			'condition'      => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_border_color',
		array(
			'label'     => __( 'Button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-flip-box__button' => 'border-color: {{VALUE}};' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'hover',
		array(
			'label'     => __( 'Hover', 'openbuilder' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_hover_text_color',
		array(
			'label'     => __( 'Button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-flip-box__button:hover' => 'color: {{VALUE}};' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_hover_background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-flip-box__button:hover',
			'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
			'condition'      => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_hover_border_color',
		array(
			'label'     => __( 'Button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-flip-box__button:hover' => 'border-color: {{VALUE}};' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_hover_transition_duration',
		array(
			'label'      => __( 'Button hover transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 'ms' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-flip-box__button' => 'transition-duration: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'button_border_width',
		array(
			'label'      => __( 'Button border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-flip-box__button' => 'border-width: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'before',
			'condition'  => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_border_radius',
		array(
			'label'      => __( 'Button border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-flip-box__button' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'after',
			'condition'  => array( 'button_text!' => '' ),
		),
	),
	array( 'end_section' ),
);
