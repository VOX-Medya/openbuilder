<?php
/**
 * Controls of the Loop Carousel widget, in registration order.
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
	array( 'section', 'section_layout', array( 'label' => __( 'Layout', 'openbuilder' ) ) ),
	array(
		'control',
		'template_id',
		array(
			'label'              => __( 'Choose a template', 'openbuilder' ),
			'type'               => 'template_query',
			'label_block'        => true,
			'autocomplete'       => array(
				'object' => 'library_template',
				'query'  => array(
					'post_status' => 'publish',
					'meta_query'  => array(
						array(
							'key'     => '_elementor_template_type',
							'value'   => 'loop-item',
							'compare' => 'IN',
						),
					),
				),
			),
			'actions'            => array(
				'new'  => array(
					'visible'         => true,
					'document_config' => array( 'type' => 'loop-item' ),
				),
				'edit' => array( 'visible' => true ),
			),
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array( 'injection_start', array( 'of' => 'template_id' ) ),
	array(
		'control',
		'posts_per_page',
		array(
			'label'     => __( 'Items Per Page', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 6,
			'min'       => 1,
			'condition' => array( 'template_id!' => '' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'slides_to_show',
		array(
			'label'                => __( 'Slides to show', 'openbuilder' ),
			'widescreen_default'   => '3',
			'laptop_default'       => '3',
			'tablet_extra_default' => '3',
			'tablet_default'       => '2',
			'mobile_extra_default' => '2',
			'mobile_default'       => '1',
			'condition'            => array(
				'posts_per_page!' => 1,
				'template_id!'    => '',
			),
			'selectors'            => array( '{{WRAPPER}}' => '--swiper-slides-to-display: {{VALUE}}' ),
			'type'                 => 'select',
			'options'              => array(
				'' => __( 'Default', 'openbuilder' ),
				1  => 1,
				2  => 2,
				3  => 3,
				4  => 4,
				5  => 5,
				6  => 6,
				7  => 7,
				8  => 8,
			),
			'inherit_placeholders' => false,
			'frontend_available'   => true,
			'render_type'          => 'template',
			'content_classes'      => 'elementor-control-field-select-small',
			'desktop_default'      => '3',
		),
	),
	array(
		'responsive',
		'slides_to_scroll',
		array(
			'label'                => __( 'Slides to scroll', 'openbuilder' ),
			'condition'            => array(
				'posts_per_page!' => 1,
				'template_id!'    => '',
			),
			'type'                 => 'select',
			'options'              => array(
				'' => __( 'Default', 'openbuilder' ),
				1  => 1,
				2  => 2,
				3  => 3,
				4  => 4,
				5  => 5,
				6  => 6,
				7  => 7,
				8  => 8,
			),
			'inherit_placeholders' => false,
			'frontend_available'   => true,
			'content_classes'      => 'elementor-control-field-select-small',
			'desktop_default'      => '1',
		),
	),
	array(
		'control',
		'equal_height',
		array(
			'label'     => __( 'Equal height', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'condition' => array(
				'posts_per_page!' => 1,
				'template_id!'    => '',
			),
			'selectors' => array( '{{WRAPPER}} .swiper-slide > .elementor-element' => 'height: 100%' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'edit_handle_selector',
		array(
			'type'               => 'hidden',
			'default'            => '.elementor-loop-container',
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array( 'injection_end' ),
	array(
		'section',
		'section_query',
		array(
			'label' => __( 'Query', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	// HOOK op skipped: group related-query
	// HOOK op skipped: group taxonomy-query.
	array( 'end_section' ),
	array( 'section', 'section_carousel_settings', array( 'label' => __( 'Carousel settings', 'openbuilder' ) ) ),
	array(
		'control',
		'autoplay',
		array(
			'label'              => __( 'Autoplay', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'options'            => array(
				'yes' => __( 'Yes', 'openbuilder' ),
				'no'  => __( 'No', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'autoplay_speed',
		array(
			'label'              => __( 'Autoplay speed', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 5000,
			'condition'          => array( 'autoplay' => 'yes' ),
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'pause_on_hover',
		array(
			'label'              => __( 'Pause on hover', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'options'            => array(
				'yes' => __( 'Yes', 'openbuilder' ),
				'no'  => __( 'No', 'openbuilder' ),
			),
			'condition'          => array( 'autoplay' => 'yes' ),
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'pause_on_interaction',
		array(
			'label'              => __( 'Pause on interaction', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'options'            => array(
				'yes' => __( 'Yes', 'openbuilder' ),
				'no'  => __( 'No', 'openbuilder' ),
			),
			'condition'          => array( 'autoplay' => 'yes' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'infinite',
		array(
			'label'              => __( 'Infinite', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'options'            => array(
				'yes' => __( 'Yes', 'openbuilder' ),
				'no'  => __( 'No', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'speed',
		array(
			'label'              => __( 'Speed', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 500,
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'direction',
		array(
			'label'   => __( 'Direction', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'ltr',
			'options' => array(
				'ltr' => __( 'Ltr', 'openbuilder' ),
				'rtl' => __( 'Rtl', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'offset_sides',
		array(
			'label'              => __( 'Offset sides', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'none',
			'separator'          => 'before',
			'frontend_available' => true,
			'condition'          => array( 'infinite' => 'yes' ),
			'options'            => array(
				'none'  => __( 'None', 'openbuilder' ),
				'both'  => __( 'Both', 'openbuilder' ),
				'left'  => __( 'Left', 'openbuilder' ),
				'right' => __( 'Right', 'openbuilder' ),
			),
		),
	),
	array(
		'responsive',
		'offset_width',
		array(
			'label'              => __( 'Offset width', 'openbuilder' ),
			'type'               => 'slider',
			'size_units'         => array( 'px' ),
			'frontend_available' => true,
			'condition'          => array(
				'offset_sides!' => 'none',
				'infinite'      => 'yes',
			),
			'selectors'          => array( '{{WRAPPER}}' => '--swiper-offset-size: {{SIZE}}px' ),
			'desktop_default'    => array( 'size' => 80 ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_navigation_settings',
		array(
			'label'     => __( 'Navigation settings', 'openbuilder' ),
			'condition' => array( 'template_id!' => '' ),
		),
	),
	array(
		'control',
		'arrows',
		array(
			'label'              => __( 'Arrows', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'heading_previous_arrow',
		array(
			'label'     => __( 'Heading previous arrow', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'arrows' => 'yes' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'navigation_previous_icon',
		array(
			'label'            => __( 'Navigation previous icon', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'label_block'      => false,
			'skin_settings'    => array( 'inline' => array( 'icon' => array( 'icon' => 'eicon-star' ) ) ),
			'recommended'      => array(
				'fa-regular' => array( 'arrow-alt-circle-left', 'caret-square-left' ),
				'fa-solid'   => array(
					'angle-double-left',
					'angle-left',
					'arrow-alt-circle-left',
					'arrow-circle-left',
					'arrow-left',
					'caret-left',
					'caret-square-left',
					'chevron-circle-left',
					'chevron-left',
					'long-arrow-alt-left',
				),
			),
			'condition'        => array( 'arrows' => 'yes' ),
			'default'          => array(
				'value'   => 'eicon-chevron-left',
				'library' => 'eicons',
			),
		),
	),
	array(
		'control',
		'heading_previous_arrow_horizontal',
		array(
			'label'     => __( 'Heading previous arrow horizontal', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_previous_icon_horizontal_orientation',
		array(
			'label'                => __( 'Navigation previous icon horizontal orientation', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'default'              => 'start',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--arrow-prev-left-align: 0%;--arrow-prev-translate-x: 0px;',
				'center' => '--arrow-prev-left-align: 50%;--arrow-prev-translate-x: -50%;',
				'end'    => '--arrow-prev-left-align: 100%;--arrow-prev-translate-x: -100%;',
			),
			'condition'            => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_previous_icon_horizontal_position',
		array(
			'label'      => __( 'Navigation previous icon horizontal position', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--arrow-prev-left-position: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'control',
		'heading_previous_arrow_vertical',
		array(
			'label'     => __( 'Heading previous arrow vertical', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_previous_icon_vertical_orientation',
		array(
			'label'                => __( 'Navigation previous icon vertical orientation', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'default'              => 'center',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--arrow-prev-top-align: 0%; --arrow-prev-caption-spacing: 0px;--arrow-prev-translate-y: 0px;',
				'center' => '--arrow-prev-top-align: 50%;--arrow-prev-translate-y: -50%;',
				'end'    => '--arrow-prev-top-align: 100%;--arrow-prev-translate-y: -100%;',
			),
			'condition'            => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_previous_icon_vertical_position',
		array(
			'label'      => __( 'Navigation previous icon vertical position', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--arrow-prev-top-position: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array( 'arrows' => 'yes' ),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'heading_next_arrow',
		array(
			'label'     => __( 'Heading next arrow', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'control',
		'navigation_next_icon',
		array(
			'label'            => __( 'Navigation next icon', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'label_block'      => false,
			'skin_settings'    => array( 'inline' => array( 'icon' => array( 'icon' => 'eicon-star' ) ) ),
			'recommended'      => array(
				'fa-regular' => array( 'arrow-alt-circle-right', 'caret-square-right' ),
				'fa-solid'   => array(
					'angle-double-right',
					'angle-right',
					'arrow-alt-circle-right',
					'arrow-circle-right',
					'arrow-right',
					'caret-right',
					'caret-square-right',
					'chevron-circle-right',
					'chevron-right',
					'long-arrow-alt-right',
				),
			),
			'condition'        => array( 'arrows' => 'yes' ),
			'default'          => array(
				'value'   => 'eicon-chevron-right',
				'library' => 'eicons',
			),
		),
	),
	array(
		'control',
		'heading_next_arrow_horizontal',
		array(
			'label'     => __( 'Heading next arrow horizontal', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_next_icon_horizontal_orientation',
		array(
			'label'                => __( 'Navigation next icon horizontal orientation', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'default'              => 'end',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--arrow-next-right-align: 100%;--arrow-next-translate-x: 100%;',
				'center' => '--arrow-next-right-align: 50%;--arrow-next-translate-x: 50%;',
				'end'    => '--arrow-next-right-align: 0%;--arrow-next-translate-x: 0%;',
			),
			'condition'            => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_next_icon_horizontal_position',
		array(
			'label'      => __( 'Navigation next icon horizontal position', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--arrow-next-right-position: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'control',
		'heading_next_arrow_vertical',
		array(
			'label'     => __( 'Heading next arrow vertical', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_next_icon_vertical_orientation',
		array(
			'label'                => __( 'Navigation next icon vertical orientation', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'default'              => 'center',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--arrow-next-top-align: 0%; --arrow-next-caption-spacing: 0px;--arrow-next-translate-y: 0px;',
				'center' => '--arrow-next-top-align: 50%;--arrow-next-translate-y: -50%;',
				'end'    => '--arrow-next-top-align: 100%;--arrow-next-translate-y: -100%;',
			),
			'condition'            => array( 'arrows' => 'yes' ),
		),
	),
	array(
		'responsive',
		'navigation_next_icon_vertical_position',
		array(
			'label'      => __( 'Navigation next icon vertical position', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--arrow-next-top-position: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array( 'arrows' => 'yes' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_carousel_pagination',
		array(
			'label'     => __( 'Carousel pagination', 'openbuilder' ),
			'condition' => array( 'template_id!' => '' ),
		),
	),
	array(
		'control',
		'pagination',
		array(
			'label'              => __( 'Pagination', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'bullets',
			'options'            => array(
				''            => __( 'Default', 'openbuilder' ),
				'bullets'     => __( 'Bullets', 'openbuilder' ),
				'fraction'    => __( 'Fraction', 'openbuilder' ),
				'progressbar' => __( 'Progressbar', 'openbuilder' ),
			),
			'prefix_class'       => 'elementor-pagination-type-',
			'render_type'        => 'template',
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_layout_style',
		array(
			'label' => __( 'Layout', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'image_spacing_custom',
		array(
			'label'              => __( 'Image spacing custom', 'openbuilder' ),
			'type'               => 'slider',
			'size_units'         => array( 'px' ),
			'range'              => array( 'px' => array( 'max' => 400 ) ),
			'frontend_available' => true,
			'render_type'        => 'none',
			'selectors'          => array( '{{WRAPPER}}' => '--swiper-slides-gap: {{SIZE}}{{UNIT}}' ),
			'desktop_default'    => array( 'size' => 10 ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_design_navigation',
		array(
			'label'     => __( 'Design navigation', 'openbuilder' ),
			'condition' => array(
				'arrows'       => 'yes',
				'template_id!' => '',
			),
			'tab'       => 'style',
		),
	),
	array(
		'control',
		'heading_icons',
		array(
			'label' => __( 'Heading icons', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'responsive',
		'arrows_size',
		array(
			'label'      => __( 'Arrows size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 5,
					'max' => 400,
				),
				'em'  => array(
					'min' => 0.1,
					'max' => 10,
				),
				'rem' => array(
					'min' => 0.1,
					'max' => 10,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--arrow-size: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'tabs', 'arrows_colors_border_shadow' ),
	array( 'tab', 'arrows_normal_colors_border_shadow_tab', array( 'label' => __( 'Arrows normal colors border shadow', 'openbuilder' ) ) ),
	array(
		'control',
		'arrow_normal_color',
		array(
			'label'     => __( 'Arrow normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--arrow-normal-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'arrows_normal_background',
			'types'    => array( 'classic', 'gradient' ),
			'exclude'  => array( 'image' ),
			'selector' => '{{WRAPPER}} :is(.elementor-swiper-button-prev, .elementor-swiper-button-next) ',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'arrows_normal_border_type',
			'selector'       => '{{WRAPPER}} :is(.elementor-swiper-button-prev, .elementor-swiper-button-next) ',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'arrows_normal_box_shadow',
			'selector' => '{{WRAPPER}} :is(.elementor-swiper-button-prev, .elementor-swiper-button-next) ',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'arrows_hover_colors_border_shadow_tab', array( 'label' => __( 'Arrows hover colors border shadow', 'openbuilder' ) ) ),
	array(
		'control',
		'arrow_hover_color',
		array(
			'label'     => __( 'Arrow hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--arrow-hover-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'arrows_hover_background',
			'types'    => array( 'classic', 'gradient' ),
			'exclude'  => array( 'image' ),
			'selector' => '{{WRAPPER}} :is(.elementor-swiper-button-prev:hover, .elementor-swiper-button-next:hover) ',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'arrows_hover_border_type',
			'selector'       => '{{WRAPPER}} :is(.elementor-swiper-button-prev:hover, .elementor-swiper-button-next:hover) ',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'arrows_hover_box_shadow',
			'selector' => '{{WRAPPER}} :is(.elementor-swiper-button-prev:hover, .elementor-swiper-button-next:hover) ',
		),
	),
	array( 'end_tab' ),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'arrows_border_radius',
		array(
			'label'      => __( 'Arrows border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} :is(.elementor-swiper-button-prev, .elementor-swiper-button-next) ' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'range'      => array(
				'em'  => array(
					'min' => 0,
					'max' => 5,
				),
				'rem' => array(
					'min' => 0,
					'max' => 5,
				),
				'px'  => array( 'max' => 50 ),
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'arrows_padding',
		array(
			'label'      => __( 'Arrows padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} :is(.elementor-swiper-button-prev, .elementor-swiper-button-next) ' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'arrows_position',
		array(
			'label'        => __( 'Arrows position', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'inside',
			'options'      => array(
				'inside'  => __( 'Inside', 'openbuilder' ),
				'outside' => __( 'Outside', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-arrows-position-',
			'condition'    => array( 'arrows' => 'yes' ),
			'separator'    => 'before',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_pagination_design',
		array(
			'label'     => __( 'Pagination design', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'pagination!' => '' ),
		),
	),
	array(
		'control',
		'heading_pagination_dots',
		array(
			'label'     => __( 'Heading pagination dots', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'pagination' => 'bullets' ),
		),
	),
	array(
		'responsive',
		'dots_gap',
		array(
			'label'      => __( 'Dots gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array( 'px' => array( 'max' => 50 ) ),
			'selectors'  => array(
				'{{WRAPPER}} .swiper-pagination-bullet' => '--swiper-pagination-bullet-horizontal-gap: {{SIZE}}{{UNIT}}; --swiper-pagination-bullet-vertical-gap: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'pagination' => 'bullets' ),
		),
	),
	array(
		'responsive',
		'dots_size',
		array(
			'label'      => __( 'Dots size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 5,
					'max' => 200,
				),
				'em'  => array(
					'min' => 0.5,
					'max' => 20,
				),
				'rem' => array(
					'min' => 0.5,
					'max' => 20,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--swiper-pagination-size: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'pagination' => 'bullets' ),
		),
	),
	array( 'tabs', 'dots_colors' ),
	array(
		'tab',
		'dots_normal_colors',
		array(
			'label'     => __( 'Dots normal colors', 'openbuilder' ),
			'condition' => array( 'pagination' => 'bullets' ),
		),
	),
	array(
		'control',
		'dots_normal_color',
		array(
			'label'     => __( 'Dots normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--dots-normal-color: {{VALUE}};' ),
			'condition' => array( 'pagination' => 'bullets' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'dots_hover_colors',
		array(
			'label'     => __( 'Dots hover colors', 'openbuilder' ),
			'condition' => array( 'pagination' => 'bullets' ),
		),
	),
	array(
		'control',
		'dots_hover_color',
		array(
			'label'     => __( 'Dots hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--dots-hover-color: {{VALUE}};' ),
			'condition' => array( 'pagination' => 'bullets' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'dots_custom_position',
		array(
			'label'     => __( 'Dots custom position', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'condition' => array( 'pagination' => 'bullets' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'heading_dots_pagination_horizontal',
		array(
			'label'     => __( 'Heading dots pagination horizontal', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'dots_custom_position' => 'yes' ),
		),
	),
	array(
		'responsive',
		'dots_horizontal_position',
		array(
			'label'                => __( 'Dots horizontal position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'default'              => 'center',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--dots-horizontal-position:0px;--dots-horizontal-transform:0%;',
				'center' => '--dots-horizontal-position:50%;--dots-horizontal-transform:-50%;',
				'end'    => '--dots-horizontal-position:100%;--dots-horizontal-transform:-100%;',
			),
			'condition'            => array(
				'dots_custom_position' => 'yes',
				'pagination'           => 'bullets',
			),
		),
	),
	array(
		'responsive',
		'dots_horizontal_offset',
		array(
			'label'      => __( 'Dots horizontal offset', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--dots-horizontal-offset: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array(
				'dots_custom_position' => 'yes',
				'pagination'           => 'bullets',
			),
		),
	),
	array(
		'control',
		'heading_dotspagination_vertical',
		array(
			'label'     => __( 'Heading dotspagination vertical', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array(
				'dots_custom_position' => 'yes',
				'pagination'           => 'bullets',
			),
		),
	),
	array(
		'responsive',
		'dots_vertical_position',
		array(
			'label'                => __( 'Dots vertical position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'default'              => 'end',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--dots-vertical-position: 0%;--dots-vertical-transform: 0%;',
				'center' => '--dots-vertical-position: 50%;--dots-vertical-transform: -50%;',
				'end'    => '--dots-vertical-position: 100%;--dots-vertical-transform: -100%;',
			),
			'condition'            => array(
				'dots_custom_position' => 'yes',
				'pagination'           => 'bullets',
			),
		),
	),
	array(
		'responsive',
		'dots_vertical_offset',
		array(
			'label'      => __( 'Dots vertical offset', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--dots-vertical-offset: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array(
				'dots_custom_position' => 'yes',
				'pagination'           => 'bullets',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'dots_position',
		array(
			'label'        => __( 'Dots position', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'outside',
			'options'      => array(
				'inside'  => __( 'Inside', 'openbuilder' ),
				'outside' => __( 'Outside', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-pagination-position-',
			'condition'    => array( 'pagination' => 'bullets' ),
			'separator'    => 'before',
		),
	),
	array(
		'responsive',
		'dots_pagination_spacing',
		array(
			'label'      => __( 'Dots pagination spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'pagination',
						'operator' => '==',
						'value'    => 'bullets',
					),
					array(
						'name'     => 'dots_position',
						'operator' => '==',
						'value'    => 'outside',
					),
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--swiper-pagination-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'heading_pagination_fraction',
		array(
			'label'     => __( 'Heading pagination fraction', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'pagination' => 'fraction' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'           => 'typography_fraction',
			'selector'       => '{{WRAPPER}} .swiper-pagination',
			'condition'      => array( 'pagination' => 'fraction' ),
			'fields_options' => array(
				'font_size'   => array(
					'selectors' => array(
						'{{WRAPPER}}'                    => '--swiper-pagination-size: {{SIZE}}{{UNIT}};',
						'{{WRAPPER}} .swiper-pagination' => 'font-size: {{SIZE}}{{UNIT}};',
					),
				),
				'line_height' => array(
					'selectors' => array(
						'{{WRAPPER}}'                    => '--swiper-pagination-size: {{SIZE}}{{UNIT}};',
						'{{WRAPPER}} .swiper-pagination' => 'line-height: {{SIZE}}{{UNIT}};',
					),
				),
			),
		),
	),
	array(
		'control',
		'fraction_color',
		array(
			'label'     => __( 'Fraction color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--fraction-color: {{VALUE}};' ),
			'condition' => array( 'pagination' => 'fraction' ),
		),
	),
	array(
		'control',
		'fraction_custom_position',
		array(
			'label'     => __( 'Fraction custom position', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'condition' => array( 'pagination' => 'fraction' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'heading_fraction_pagination_horizontal',
		array(
			'label'     => __( 'Heading fraction pagination horizontal', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'fraction_custom_position' => 'yes' ),
		),
	),
	array(
		'responsive',
		'fraction_horizontal_position',
		array(
			'label'                => __( 'Fraction horizontal position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'default'              => 'center',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--fraction-horizontal-position:0px;--fraction-horizontal-transform:0%;',
				'center' => '--fraction-horizontal-position:50%;--fraction-horizontal-transform:-50%;',
				'end'    => '--fraction-horizontal-position:100%;--fraction-horizontal-transform:-100%;',
			),
			'condition'            => array(
				'fraction_custom_position' => 'yes',
				'pagination'               => 'fraction',
			),
		),
	),
	array(
		'responsive',
		'fraction_horizontal_offset',
		array(
			'label'      => __( 'Fraction horizontal offset', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--fraction-horizontal-offset: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array(
				'fraction_custom_position' => 'yes',
				'pagination'               => 'fraction',
			),
		),
	),
	array(
		'control',
		'heading_fractionpagination_vertical',
		array(
			'label'     => __( 'Heading fractionpagination vertical', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array(
				'fraction_custom_position' => 'yes',
				'pagination'               => 'fraction',
			),
		),
	),
	array(
		'responsive',
		'fraction_vertical_position',
		array(
			'label'                => __( 'Fraction vertical position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'default'              => 'end',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--fraction-vertical-position: 0%;--fraction-vertical-transform: 0%;',
				'center' => '--fraction-vertical-position: 50%;--fraction-vertical-transform: -50%;',
				'end'    => '--fraction-vertical-position: 100%;--fraction-vertical-transform: -100%;',
			),
			'condition'            => array(
				'fraction_custom_position' => 'yes',
				'pagination'               => 'fraction',
			),
		),
	),
	array(
		'responsive',
		'fraction_vertical_offset',
		array(
			'label'      => __( 'Fraction vertical offset', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -1000,
					'max' => 1000,
				),
				'%'   => array(
					'min' => -200,
					'max' => 200,
				),
				'em'  => array(
					'min' => -50,
					'max' => 50,
				),
				'rem' => array(
					'min' => -50,
					'max' => 50,
				),
				'vw'  => array(
					'min' => -200,
					'max' => 200,
				),
				'vh'  => array(
					'min' => -200,
					'max' => 200,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--fraction-vertical-offset: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'size' => 0 ),
			'condition'  => array(
				'fraction_custom_position' => 'yes',
				'pagination'               => 'fraction',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'fraction_position',
		array(
			'label'        => __( 'Fraction position', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'outside',
			'options'      => array(
				'inside'  => __( 'Inside', 'openbuilder' ),
				'outside' => __( 'Outside', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-pagination-position-',
			'condition'    => array( 'pagination' => 'fraction' ),
			'separator'    => 'before',
		),
	),
	array(
		'responsive',
		'fraction_pagination_spacing',
		array(
			'label'      => __( 'Fraction pagination spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'pagination',
						'operator' => '==',
						'value'    => 'fraction',
					),
					array(
						'name'     => 'fraction_position',
						'operator' => '==',
						'value'    => 'outside',
					),
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--swiper-pagination-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'heading_pagination_progress',
		array(
			'label'     => __( 'Heading pagination progress', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'pagination' => 'progressbar' ),
		),
	),
	array(
		'responsive',
		'progressbar_height',
		array(
			'label'      => __( 'Progressbar height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--swiper-pagination-size: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'pagination' => 'progressbar' ),
		),
	),
	array( 'tabs', 'progressbar_colors' ),
	array(
		'tab',
		'progressbar_normal_colors',
		array(
			'label'     => __( 'Progressbar normal colors', 'openbuilder' ),
			'condition' => array( 'pagination' => 'progressbar' ),
		),
	),
	array(
		'control',
		'progressbar_normal_color',
		array(
			'label'     => __( 'Progressbar normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--progressbar-normal-color: {{VALUE}};' ),
			'condition' => array( 'pagination' => 'progressbar' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'progressbar_hover_colors',
		array(
			'label'     => __( 'Progressbar hover colors', 'openbuilder' ),
			'condition' => array( 'pagination' => 'progressbar' ),
		),
	),
	array(
		'control',
		'progressbar_hover_color',
		array(
			'label'     => __( 'Progressbar hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--progressbar-hover-color: {{VALUE}};' ),
			'condition' => array( 'pagination' => 'progressbar' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'update',
		'_skin',
		array(
			'label_block'        => true,
			'frontend_available' => true,
		),
	),
);
