<?php
/**
 * Controls of the Media Carousel widget, in registration order.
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
		'section_slides',
		array(
			'label' => __( 'Slides', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'control',
		'slides_name',
		array(
			'label'   => __( 'Slides name', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Slides',
		),
	),
	array(
		'control',
		'slides',
		array(
			'label'     => __( 'Slides', 'openbuilder' ),
			'type'      => 'repeater',
			'fields'    => array(
				'__ops' => array(
					array(
						'control',
						'type',
						array(
							'label'   => __( 'Type', 'openbuilder' ),
							'type'    => 'choose',
							'default' => 'image',
							'options' => array(
								'image' => array(
									'title' => __( 'Image', 'openbuilder' ),
									'icon'  => 'eicon-image-bold',
								),
								'video' => array(
									'title' => __( 'Video', 'openbuilder' ),
									'icon'  => 'eicon-video-camera',
								),
							),
							'toggle'  => false,
						),
					),
					array(
						'control',
						'image',
						array(
							'label'   => __( 'Image', 'openbuilder' ),
							'type'    => 'media',
							'dynamic' => array( 'active' => true ),
							'default' => array(
								'url'  => '',
								'id'   => '',
								'size' => '',
							),
						),
					),
					array(
						'control',
						'image_link_to_type',
						array(
							'label'     => __( 'Image link to type', 'openbuilder' ),
							'type'      => 'select',
							'options'   => array(
								''       => __( 'Default', 'openbuilder' ),
								'file'   => __( 'File', 'openbuilder' ),
								'custom' => __( 'Custom', 'openbuilder' ),
							),
							'condition' => array( 'type' => 'image' ),
							'default'   => '',
						),
					),
					array(
						'control',
						'image_link_to',
						array(
							'label'         => __( 'Image link to', 'openbuilder' ),
							'type'          => 'url',
							'dynamic'       => array( 'active' => true ),
							'show_external' => 'true',
							'condition'     => array(
								'type'               => 'image',
								'image_link_to_type' => 'custom',
							),
							'show_label'    => false,
							'default'       => array(
								'url'               => '',
								'is_external'       => '',
								'nofollow'          => '',
								'custom_attributes' => '',
							),
						),
					),
					array(
						'control',
						'video',
						array(
							'label'     => __( 'Video', 'openbuilder' ),
							'type'      => 'url',
							'dynamic'   => array( 'active' => true ),
							'options'   => false,
							'condition' => array( 'type' => 'video' ),
							'default'   => array(
								'url'               => '',
								'is_external'       => '',
								'nofollow'          => '',
								'custom_attributes' => '',
							),
						),
					),
				),
			),
			'default'   => array(
				array( 'image' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ),
				array( 'image' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ),
				array( 'image' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ),
				array( 'image' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ),
				array( 'image' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ) ),
			),
			'separator' => 'after',
		),
	),
	array(
		'control',
		'effect',
		array(
			'label'              => __( 'Effect', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'slide',
			'options'            => array(
				'slide' => __( 'Slide', 'openbuilder' ),
				'fade'  => __( 'Fade', 'openbuilder' ),
				'cube'  => __( 'Cube', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'slides_per_view',
		array(
			'label'                => __( 'Slides per view', 'openbuilder' ),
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
				9  => 9,
				10 => 10,
			),
			'inherit_placeholders' => false,
			'condition'            => array( 'effect' => 'slide' ),
			'frontend_available'   => true,
		),
	),
	array(
		'responsive',
		'slides_to_scroll',
		array(
			'label'                => __( 'Slides to scroll', 'openbuilder' ),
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
				9  => 9,
				10 => 10,
			),
			'inherit_placeholders' => false,
			'condition'            => array( 'effect' => 'slide' ),
			'frontend_available'   => true,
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
				'vh'  => array( 'min' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-main-swiper' => 'height: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'width',
		array(
			'label'      => __( 'Width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px' => array(
					'min' => 100,
					'max' => 1140,
				),
				'%'  => array( 'min' => 50 ),
			),
			'default'    => array( 'unit' => '%' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-main-swiper' => 'width: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_additional_options', array( 'label' => __( 'Additional options', 'openbuilder' ) ) ),
	array(
		'control',
		'show_arrows',
		array(
			'label'              => __( 'Show arrows', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'prefix_class'       => 'elementor-arrows-',
			'render_type'        => 'template',
			'frontend_available' => true,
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
		'autoplay',
		array(
			'label'              => __( 'Autoplay', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'separator'          => 'before',
			'render_type'        => 'none',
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
		'loop',
		array(
			'label'              => __( 'Loop', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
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
			'condition'          => array( 'autoplay' => 'yes' ),
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array(
		'group',
		'image-size',
		array(
			'name'      => 'image_size',
			'default'   => 'full',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'lazyload',
		array(
			'label'              => __( 'Lazyload', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_slides_style',
		array(
			'label' => __( 'Slides', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'space_between',
		array_merge(
			array(
				'label'              => __( 'Space between', 'openbuilder' ),
				'type'               => 'slider',
				'range'              => array( 'px' => array( 'max' => 50 ) ),
				'render_type'        => 'none',
				'frontend_available' => true,
			),
			\OpenBuilder\Widgets\Creative\Carousel_Base::space_between_defaults()
		),
	),
	array(
		'control',
		'slide_background_color',
		array(
			'label'     => __( 'Slide background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-main-swiper .swiper-slide' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'slide_border_size',
		array(
			'label'      => __( 'Slide border size', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-main-swiper .swiper-slide' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'slide_border_radius',
		array(
			'label'      => __( 'Slide border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array( '%' => array( 'max' => 50 ) ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-main-swiper .swiper-slide' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'slide_border_color',
		array(
			'label'     => __( 'Slide border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-main-swiper .swiper-slide' => 'border-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'slide_padding',
		array(
			'label'      => __( 'Slide padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-main-swiper .swiper-slide' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
			'separator'  => 'before',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_navigation',
		array(
			'label' => __( 'Navigation', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_arrows',
		array(
			'label' => __( 'Heading arrows', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'responsive',
		'arrows_size',
		array(
			'label'      => __( 'Arrows size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 20 ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-swiper-button' => 'font-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'arrows_color',
		array(
			'label'     => __( 'Arrows color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-swiper-button'     => 'color: {{VALUE}}',
				'{{WRAPPER}} .elementor-swiper-button svg' => 'fill: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'heading_pagination',
		array(
			'label'     => __( 'Heading pagination', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'pagination!' => '' ),
		),
	),
	array(
		'control',
		'pagination_position',
		array(
			'label'        => __( 'Pagination position', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'outside',
			'options'      => array(
				'outside' => __( 'Outside', 'openbuilder' ),
				'inside'  => __( 'Inside', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-pagination-position-',
			'condition'    => array( 'pagination!' => '' ),
		),
	),
	array(
		'responsive',
		'pagination_gap',
		array(
			'label'      => __( 'Pagination gap', 'openbuilder' ),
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
		'pagination_size',
		array(
			'label'      => __( 'Pagination size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .swiper-pagination-bullet' => 'height: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}} .swiper-horizontal .swiper-pagination-progressbar' => 'height: {{SIZE}}{{UNIT}}',
			),
			'condition'  => array( 'pagination!' => '' ),
		),
	),
	array(
		'control',
		'pagination_color_inactive',
		array(
			'label'     => __( 'Pagination color inactive', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .swiper-pagination-bullet:not(.swiper-pagination-bullet-active)' => 'background-color: {{VALUE}}; opacity: 1;',
			),
			'condition' => array( 'pagination!' => '' ),
		),
	),
	array(
		'control',
		'pagination_color',
		array(
			'label'        => __( 'Pagination color', 'openbuilder' ),
			'type'         => 'color',
			'selectors'    => array(
				'{{WRAPPER}} .swiper-pagination-bullet-active, {{WRAPPER}} .swiper-pagination-progressbar-fill' => 'background-color: {{VALUE}}',
				'{{WRAPPER}} .swiper-pagination-fraction' => 'color: {{VALUE}}',
			),
			'condition'    => array( 'pagination!' => '' ),
			'control_type' => 'content',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_lightbox_style',
		array(
			'label' => __( 'Lightbox', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'lightbox_color',
		array(
			'label'     => __( 'Lightbox color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '#elementor-lightbox-slideshow-{{ID}}' => 'background-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'lightbox_ui_color',
		array(
			'label'     => __( 'Lightbox ui color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'#elementor-lightbox-slideshow-{{ID}} .dialog-lightbox-close-button, #elementor-lightbox-slideshow-{{ID}} .elementor-swiper-button' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'lightbox_ui_hover_color',
		array(
			'label'     => __( 'Lightbox ui hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'#elementor-lightbox-slideshow-{{ID}} .dialog-lightbox-close-button:hover, #elementor-lightbox-slideshow-{{ID}} .elementor-swiper-button:hover' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'lightbox_video_width',
		array(
			'label'      => __( 'Lightbox video width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array( 'unit' => '%' ),
			'range'      => array( '%' => array( 'min' => 50 ) ),
			'selectors'  => array(
				'#elementor-lightbox-slideshow-{{ID}} .elementor-video-container' => 'width: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
	array(
		'injection_start',
		array(
			'type' => 'section',
			'at'   => 'start',
			'of'   => 'section_slides',
		),
	),
	array(
		'control',
		'skin',
		array(
			'label'              => __( 'Skin', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'carousel',
			'options'            => array(
				'carousel'  => __( 'Carousel', 'openbuilder' ),
				'slideshow' => __( 'Slideshow', 'openbuilder' ),
				'coverflow' => __( 'Coverflow', 'openbuilder' ),
			),
			'prefix_class'       => 'elementor-skin-',
			'render_type'        => 'template',
			'frontend_available' => true,
		),
	),
	array( 'injection_end' ),
	array( 'injection_start', array( 'of' => 'image_size_custom_dimension' ) ),
	array(
		'control',
		'image_fit',
		array(
			'label'     => __( 'Image fit', 'openbuilder' ),
			'type'      => 'select',
			'default'   => '',
			'options'   => array(
				''        => __( 'Default', 'openbuilder' ),
				'contain' => __( 'Contain', 'openbuilder' ),
				'auto'    => __( 'Auto', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .elementor-main-swiper:not(.elementor-thumbnails-swiper) .elementor-carousel-image' => 'background-size: {{VALUE}}',
			),
		),
	),
	array( 'injection_end' ),
	array( 'injection_start', array( 'of' => 'pagination_color' ) ),
	array(
		'control',
		'play_icon_title',
		array(
			'label' => __( 'Play icon title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'play_icon_color',
		array(
			'label'     => __( 'Play icon color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-custom-embed-play i'   => 'color: {{VALUE}}',
				'{{WRAPPER}} .elementor-custom-embed-play svg' => 'fill: {{VALUE}}',
			),
		),
	),
	array(
		'responsive',
		'play_icon_size',
		array(
			'label'      => __( 'Play icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 20,
					'max' => 150,
				),
				'em'  => array(
					'min' => 2,
					'max' => 15,
				),
				'rem' => array(
					'min' => 2,
					'max' => 15,
				),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-custom-embed-play i' => 'font-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'           => 'play_icon_text_shadow',
			'selector'       => '{{WRAPPER}} .elementor-custom-embed-play i',
			'fields_options' => array(
				'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
			),
		),
	),
	array( 'injection_end' ),
	array( 'injection_start', array( 'of' => 'pause_on_interaction' ) ),
	array(
		'control',
		'overlay',
		array(
			'label'     => __( 'Overlay', 'openbuilder' ),
			'type'      => 'select',
			'default'   => '',
			'options'   => array(
				''     => __( 'Default', 'openbuilder' ),
				'text' => __( 'Text', 'openbuilder' ),
				'icon' => __( 'Icon', 'openbuilder' ),
			),
			'condition' => array( 'skin!' => 'slideshow' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'caption',
		array(
			'label'     => __( 'Caption', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'title',
			'options'   => array(
				'title'       => __( 'Title', 'openbuilder' ),
				'caption'     => __( 'Caption', 'openbuilder' ),
				'description' => __( 'Description', 'openbuilder' ),
			),
			'condition' => array(
				'skin!'   => 'slideshow',
				'overlay' => 'text',
			),
		),
	),
	array(
		'control',
		'icon',
		array(
			'label'     => __( 'Icon', 'openbuilder' ),
			'type'      => 'choose',
			'default'   => 'search-plus',
			'options'   => array(
				'search-plus' => array( 'icon' => 'eicon-search-bold' ),
				'plus-circle' => array( 'icon' => 'eicon-plus-circle' ),
				'eye'         => array( 'icon' => 'eicon-preview-medium' ),
				'link'        => array( 'icon' => 'eicon-link' ),
			),
			'condition' => array(
				'skin!'   => 'slideshow',
				'overlay' => 'icon',
			),
		),
	),
	array(
		'control',
		'overlay_animation',
		array(
			'label'     => __( 'Overlay animation', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'fade',
			'options'   => array(
				'fade'        => __( 'Fade', 'openbuilder' ),
				'slide-up'    => __( 'Slide up', 'openbuilder' ),
				'slide-down'  => __( 'Slide down', 'openbuilder' ),
				'slide-right' => __( 'Slide right', 'openbuilder' ),
				'slide-left'  => __( 'Slide left', 'openbuilder' ),
				'zoom-in'     => __( 'Zoom in', 'openbuilder' ),
			),
			'condition' => array(
				'skin!'    => 'slideshow',
				'overlay!' => '',
			),
		),
	),
	array( 'injection_end' ),
	array(
		'injection_start',
		array(
			'type' => 'section',
			'of'   => 'section_navigation',
		),
	),
	array(
		'section',
		'section_overlay',
		array(
			'label'     => __( 'Overlay', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array(
				'skin!'    => 'slideshow',
				'overlay!' => '',
			),
		),
	),
	array(
		'control',
		'overlay_background_color',
		array(
			'label'     => __( 'Overlay background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-carousel-image-overlay' => 'background-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'overlay_color',
		array(
			'label'     => __( 'Overlay color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-carousel-image-overlay' => '--e-carousel-image-overlay-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'caption_typography',
			'global'    => array( 'default' => 'globals/typography?id=accent' ),
			'selector'  => '{{WRAPPER}} .elementor-carousel-image-overlay',
			'condition' => array( 'overlay' => 'text' ),
		),
	),
	array(
		'control',
		'icon_size',
		array(
			'label'      => __( 'Icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-carousel-image-overlay' => '--e-carousel-image-overlay-icon-size: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'overlay' => 'icon' ),
		),
	),
	array( 'end_section' ),
	array( 'injection_end' ),
	array( 'injection_start', array( 'of' => 'effect' ) ),
	array(
		'responsive',
		'slideshow_height',
		array(
			'label'      => __( 'Slideshow height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px' => array(
					'min' => 20,
					'max' => 1000,
				),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-main-swiper:not(.elementor-thumbnails-swiper)' => 'height: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'skin' => 'slideshow' ),
		),
	),
	array(
		'control',
		'thumbs_title',
		array(
			'label'     => __( 'Thumbs title', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'skin' => 'slideshow' ),
		),
	),
	array( 'injection_end' ),
	array( 'injection_start', array( 'of' => 'slides_per_view' ) ),
	array(
		'control',
		'thumbs_ratio',
		array(
			'label'                => __( 'Thumbs ratio', 'openbuilder' ),
			'type'                 => 'select',
			'options'              => array(
				169 => __( '169', 'openbuilder' ),
				219 => __( '219', 'openbuilder' ),
				43  => __( '43', 'openbuilder' ),
				11  => __( '11', 'openbuilder' ),
			),
			'selectors_dictionary' => array(
				169 => '16 / 9',
				219 => '21 / 9',
				43  => '4 / 3',
				11  => '1 / 1',
			),
			'default'              => '219',
			'condition'            => array( 'skin' => 'slideshow' ),
			'selectors'            => array(
				'{{WRAPPER}} .elementor-thumbnails-swiper .elementor-carousel-image' => 'aspect-ratio: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'centered_slides',
		array(
			'label'              => __( 'Centered slides', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'condition'          => array( 'skin' => 'slideshow' ),
			'frontend_available' => true,
		),
	),
	array( 'injection_end' ),
	array( 'injection_start', array( 'of' => 'slides_per_view' ) ),
	array(
		'responsive',
		'slideshow_slides_per_view',
		array(
			'label'              => __( 'Slideshow slides per view', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'' => __( 'Default', 'openbuilder' ),
				1  => 1,
				2  => 2,
				3  => 3,
				4  => 4,
				5  => 5,
				6  => 6,
				7  => 7,
				8  => 8,
				9  => 9,
				10 => 10,
			),
			'condition'          => array( 'skin' => 'slideshow' ),
			'frontend_available' => true,
		),
	),
	array( 'injection_end' ),
	array( 'update', 'slides_to_scroll', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update', 'pagination', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update', 'heading_pagination', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update', 'pagination_gap', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update', 'pagination_size', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update', 'pagination_position', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update', 'pagination_color', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update_responsive', 'width', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update_responsive', 'height', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array( 'update_responsive', 'slides_per_view', array( 'condition' => array( 'skin!' => 'slideshow' ) ), array( 'recursive' => true ) ),
	array(
		'update_responsive',
		'space_between',
		array(
			'selectors'   => array(
				'{{WRAPPER}}.elementor-skin-slideshow .elementor-main-swiper:not(.elementor-thumbnails-swiper)' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
			'render_type' => 'ui',
		),
	),
	array( 'update', 'effect', array( 'condition' => array( 'skin!' => 'coverflow' ) ) ),
);
