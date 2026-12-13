<?php
/**
 * Controls of the Animated Headline widget, in registration order.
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
	array( 'section', 'text_elements', array( 'label' => __( 'Text elements', 'openbuilder' ) ) ),
	array(
		'control',
		'headline_style',
		array(
			'label'              => __( 'Headline style', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'highlight',
			'options'            => array(
				'highlight' => __( 'Highlight', 'openbuilder' ),
				'rotate'    => __( 'Rotate', 'openbuilder' ),
			),
			'prefix_class'       => 'elementor-headline--style-',
			'render_type'        => 'template',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'animation_type',
		array(
			'label'              => __( 'Animation type', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'typing'     => __( 'Typing', 'openbuilder' ),
				'clip'       => __( 'Clip', 'openbuilder' ),
				'flip'       => __( 'Flip', 'openbuilder' ),
				'swirl'      => __( 'Swirl', 'openbuilder' ),
				'blinds'     => __( 'Blinds', 'openbuilder' ),
				'drop-in'    => __( 'Drop in', 'openbuilder' ),
				'wave'       => __( 'Wave', 'openbuilder' ),
				'slide'      => __( 'Slide', 'openbuilder' ),
				'slide-down' => __( 'Slide down', 'openbuilder' ),
			),
			'default'            => 'typing',
			'condition'          => array( 'headline_style' => 'rotate' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'marker',
		array(
			'label'              => __( 'Marker', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'circle',
			'options'            => array(
				'circle'           => __( 'Circle', 'openbuilder' ),
				'curly'            => __( 'Curly', 'openbuilder' ),
				'underline'        => __( 'Underline', 'openbuilder' ),
				'double'           => __( 'Double', 'openbuilder' ),
				'double_underline' => __( 'Double underline', 'openbuilder' ),
				'underline_zigzag' => __( 'Underline zigzag', 'openbuilder' ),
				'diagonal'         => __( 'Diagonal', 'openbuilder' ),
				'strikethrough'    => __( 'Strikethrough', 'openbuilder' ),
				'x'                => __( 'X', 'openbuilder' ),
			),
			'render_type'        => 'template',
			'condition'          => array( 'headline_style' => 'highlight' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'before_text',
		array(
			'label'       => __( 'Before text', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array(
				'active'     => true,
				'categories' => array( 'text' ),
			),
			'default'     => 'This page is',
			'label_block' => true,
			'separator'   => 'before',
		),
	),
	array(
		'control',
		'highlighted_text',
		array(
			'label'              => __( 'Highlighted text', 'openbuilder' ),
			'type'               => 'text',
			'dynamic'            => array(
				'active'     => true,
				'categories' => array( 'text' ),
			),
			'default'            => 'Amazing',
			'label_block'        => true,
			'condition'          => array( 'headline_style' => 'highlight' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'rotating_text',
		array(
			'label'              => __( 'Rotating text', 'openbuilder' ),
			'type'               => 'textarea',
			'default'            => 'Better
Bigger
Faster',
			'dynamic'            => array(
				'active'     => true,
				'categories' => array( 'text' ),
			),
			'condition'          => array( 'headline_style' => 'rotate' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'after_text',
		array(
			'label'       => __( 'After text', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array(
				'active'     => true,
				'categories' => array( 'text' ),
			),
			'label_block' => true,
		),
	),
	array(
		'control',
		'loop',
		array(
			'label'              => __( 'Loop', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'render_type'        => 'template',
			'frontend_available' => true,
			'selectors'          => array( '{{WRAPPER}}' => '--iteration-count: infinite' ),
			'separator'          => 'before',
		),
	),
	array(
		'control',
		'highlight_animation_duration',
		array(
			'label'              => __( 'Highlight animation duration', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 1200,
			'render_type'        => 'template',
			'frontend_available' => true,
			'selectors'          => array( '{{WRAPPER}}' => '--animation-duration: {{VALUE}}ms' ),
			'condition'          => array( 'headline_style' => 'highlight' ),
		),
	),
	array(
		'control',
		'highlight_iteration_delay',
		array(
			'label'              => __( 'Highlight iteration delay', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 8000,
			'render_type'        => 'template',
			'frontend_available' => true,
			'condition'          => array(
				'headline_style' => 'highlight',
				'loop'           => 'yes',
			),
		),
	),
	array(
		'control',
		'rotate_iteration_delay',
		array(
			'label'              => __( 'Rotate iteration delay', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 2500,
			'render_type'        => 'template',
			'frontend_available' => true,
			'condition'          => array( 'headline_style' => 'rotate' ),
		),
	),
	array(
		'control',
		'link',
		array(
			'label'     => __( 'Link', 'openbuilder' ),
			'type'      => 'url',
			'dynamic'   => array( 'active' => true ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'tag',
		array(
			'label'   => __( 'Tag', 'openbuilder' ),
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
	array( 'end_section' ),
	array(
		'section',
		'section_style_text',
		array(
			'label' => __( 'Style text', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'alignment',
		array(
			'label'                => __( 'Alignment', 'openbuilder' ),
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
			'selectors'            => array( '{{WRAPPER}} .elementor-headline' => 'text-align: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'heading_style',
		array(
			'label'     => __( 'Heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'title_color',
		array(
			'label'     => __( 'Title color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-headline-plain-text' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'title_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-headline',
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'text_stroke',
			'selector' => '{{WRAPPER}} .elementor-headline .elementor-headline-plain-text',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'title_text_shadow',
			'selector' => '{{WRAPPER}} .elementor-headline .elementor-headline-plain-text',
		),
	),
	array(
		'control',
		'heading_words_style',
		array(
			'label'     => __( 'Heading words', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'words_color',
		array(
			'label'     => __( 'Words color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}}' => '--dynamic-text-color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'words_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-headline-dynamic-text',
			'exclude'  => array( 'font_size' ),
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'animated_text_stroke',
			'selector' => '{{WRAPPER}} .elementor-headline .elementor-headline-dynamic-wrapper',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'animated_text_shadow',
			'selector' => '{{WRAPPER}} .elementor-headline .elementor-headline-dynamic-wrapper',
		),
	),
	array(
		'control',
		'typing_animation_highlight_colors',
		array(
			'label'     => __( 'Typing animation highlight colors', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array(
				'headline_style' => 'rotate',
				'animation_type' => 'typing',
			),
		),
	),
	array(
		'control',
		'highlighted_text_background_color',
		array(
			'label'     => __( 'Highlighted text background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--typing-selected-bg-color: {{VALUE}}' ),
			'condition' => array(
				'headline_style' => 'rotate',
				'animation_type' => 'typing',
			),
		),
	),
	array(
		'control',
		'highlighted_text_color',
		array(
			'label'     => __( 'Highlighted text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--typing-selected-color: {{VALUE}}' ),
			'condition' => array(
				'headline_style' => 'rotate',
				'animation_type' => 'typing',
			),
		),
	),
	array(
		'control',
		'highlight_animation_shape_colors',
		array(
			'label'     => __( 'Highlight animation shape colors', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'headline_style' => 'highlight' ),
		),
	),
	array(
		'control',
		'marker_color',
		array(
			'label'     => __( 'Marker color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=accent' ),
			'selectors' => array( '{{WRAPPER}} .elementor-headline-dynamic-wrapper path' => 'stroke: {{VALUE}}' ),
			'condition' => array( 'headline_style' => 'highlight' ),
		),
	),
	array(
		'control',
		'stroke_width',
		array(
			'label'      => __( 'Stroke width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 1,
					'max' => 20,
				),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-headline-dynamic-wrapper path' => 'stroke-width: {{SIZE}}{{UNIT}}',
			),
			'condition'  => array( 'headline_style' => 'highlight' ),
		),
	),
	array(
		'control',
		'above_content',
		array(
			'label'     => __( 'Above content', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'selectors' => array(
				'{{WRAPPER}} .elementor-headline-dynamic-wrapper svg' => 'z-index: 2',
				'{{WRAPPER}} .elementor-headline-dynamic-text' => 'z-index: auto',
			),
			'condition' => array( 'headline_style' => 'highlight' ),
		),
	),
	array(
		'control',
		'rounded_edges',
		array(
			'label'     => __( 'Rounded edges', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'selectors' => array(
				'{{WRAPPER}} .elementor-headline-dynamic-wrapper path' => 'stroke-linecap: round; stroke-linejoin: round',
			),
			'condition' => array( 'headline_style' => 'highlight' ),
		),
	),
	array( 'end_section' ),
);
