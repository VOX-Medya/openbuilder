<?php
/**
 * Controls of the Reviews widget, in registration order.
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
						'image',
						array(
							'label'   => __( 'Image', 'openbuilder' ),
							'type'    => 'media',
							'default' => array(
								'url'  => \Elementor\Utils::get_placeholder_image_src(),
								'id'   => '',
								'size' => '',
							),
							'dynamic' => array( 'active' => true ),
						),
					),
					array(
						'control',
						'name',
						array(
							'label'   => __( 'Name', 'openbuilder' ),
							'type'    => 'text',
							'default' => 'John Doe',
							'dynamic' => array( 'active' => true ),
						),
					),
					array(
						'control',
						'title',
						array(
							'label'   => __( 'Title', 'openbuilder' ),
							'type'    => 'text',
							'default' => '@username',
							'dynamic' => array( 'active' => true ),
						),
					),
					array(
						'control',
						'rating',
						array(
							'label'   => __( 'Rating', 'openbuilder' ),
							'type'    => 'number',
							'min'     => 0,
							'max'     => 5,
							'step'    => 0.1,
							'dynamic' => array( 'active' => true ),
							'default' => '',
						),
					),
					array(
						'control',
						'selected_social_icon',
						array(
							'label'            => __( 'Selected social icon', 'openbuilder' ),
							'type'             => 'icons',
							'fa4compatibility' => 'social_icon',
							'default'          => array(
								'value'   => 'fab fa-twitter',
								'library' => 'fa-brands',
							),
							'recommended'      => array(
								'fa-solid'  => array( 'rss', 'shopping-cart', 'thumbtack' ),
								'fa-brands' => array(
									'android',
									'apple',
									'behance',
									'bitbucket',
									'codepen',
									'delicious',
									'digg',
									'dribbble',
									'envelope',
									'facebook',
									'flickr',
									'foursquare',
									'github',
									'google-plus',
									'houzz',
									'instagram',
									'jsfiddle',
									'linkedin',
									'medium',
									'meetup',
									'mix',
									'mixcloud',
									'odnoklassniki',
									'pinterest',
									'product-hunt',
									'reddit',
									'skype',
									'slideshare',
									'snapchat',
									'soundcloud',
									'spotify',
									'stack-overflow',
									'steam',
									'telegram',
									'threads',
									'tripadvisor',
									'tumblr',
									'twitch',
									'twitter',
									'vimeo',
									'fa-vk',
									'weibo',
									'weixin',
									'whatsapp',
									'wordpress',
									'x-twitter',
									'xing',
									'yelp',
									'youtube',
									'500px',
								),
							),
						),
					),
					array(
						'control',
						'link',
						array(
							'label'   => __( 'Link', 'openbuilder' ),
							'type'    => 'url',
							'dynamic' => array( 'active' => true ),
							'default' => array(
								'url'               => '',
								'is_external'       => '',
								'nofollow'          => '',
								'custom_attributes' => '',
							),
						),
					),
					array(
						'control',
						'content',
						array(
							'label'   => __( 'Content', 'openbuilder' ),
							'type'    => 'textarea',
							'default' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
							'dynamic' => array( 'active' => true ),
						),
					),
				),
			),
			'default'   => array(
				array(
					'content' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
					'name'    => 'John Doe',
					'title'   => '@username',
					'image'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
				),
				array(
					'content' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
					'name'    => 'John Doe',
					'title'   => '@username',
					'image'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
				),
				array(
					'content' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
					'name'    => 'John Doe',
					'title'   => '@username',
					'image'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
				),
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
		'update',
		'slide_padding',
		array(
			'selectors' => array(
				'{{WRAPPER}} .elementor-testimonial__header'  => 'padding-top: {{TOP}}{{UNIT}}; padding-left: {{LEFT}}{{UNIT}}; padding-right: {{RIGHT}}{{UNIT}};',
				'{{WRAPPER}} .elementor-testimonial__content' => 'padding-bottom: {{BOTTOM}}{{UNIT}}; padding-left: {{LEFT}}{{UNIT}}; padding-right: {{RIGHT}}{{UNIT}};',
			),
		),
	),
	array( 'injection_start', array( 'of' => 'slide_padding' ) ),
	array(
		'control',
		'heading_header',
		array(
			'label'     => __( 'Heading header', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'header_background_color',
		array(
			'label'     => __( 'Header background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__header' => 'background-color: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'content_gap',
		array(
			'label'      => __( 'Content gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__header'  => 'padding-block-end: calc( {{SIZE}}{{UNIT}} / 2 )',
				'{{WRAPPER}} .elementor-testimonial__content' => 'padding-block-start: calc( {{SIZE}}{{UNIT}} / 2 )',
			),
		),
	),
	array(
		'control',
		'show_separator',
		array(
			'label'        => __( 'Show separator', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'default'      => 'has-separator',
			'return_value' => 'has-separator',
			'prefix_class' => 'elementor-review--',
			'separator'    => 'before',
		),
	),
	array(
		'control',
		'separator_color',
		array(
			'label'     => __( 'Separator color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-testimonial__header' => 'border-block-end-color: {{VALUE}}',
			),
			'condition' => array( 'show_separator!' => '' ),
		),
	),
	array(
		'control',
		'separator_size',
		array(
			'label'      => __( 'Separator size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'condition'  => array( 'show_separator!' => '' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__header' => 'border-block-end-width: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'injection_end' ),
	array(
		'injection_start',
		array(
			'at' => 'before',
			'of' => 'section_navigation',
		),
	),
	array(
		'section',
		'section_content_style',
		array(
			'label' => __( 'Content', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'name_title_style',
		array(
			'label' => __( 'Name title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'name_color',
		array(
			'label'     => __( 'Name color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__name' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'name_typography',
			'selector' => '{{WRAPPER}} .elementor-testimonial__header, {{WRAPPER}} .elementor-testimonial__name',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
		),
	),
	array(
		'control',
		'heading_title_style',
		array(
			'label'     => __( 'Heading title', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__title' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .elementor-testimonial__title',
		),
	),
	array(
		'control',
		'heading_review_style',
		array(
			'label'     => __( 'Heading review', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'content_color',
		array(
			'label'     => __( 'Content color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__text' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'content_typography',
			'selector' => '{{WRAPPER}} .elementor-testimonial__text',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_image_style',
		array(
			'label' => __( 'Image', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'image_size',
		array(
			'label'      => __( 'Image size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__image img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'image_gap',
		array(
			'label'      => __( 'Image gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__image + cite' => 'margin-inline-start: {{SIZE}}{{UNIT}}; margin-inline-end: 0;',
			),
		),
	),
	array(
		'control',
		'image_border_radius',
		array(
			'label'      => __( 'Image border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__image img' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_icon_style',
		array(
			'label' => __( 'Icon', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'icon_color',
		array(
			'label'   => __( 'Icon color', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'default',
			'options' => array(
				'default' => __( 'Default', 'openbuilder' ),
				'custom'  => __( 'Custom', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'icon_custom_color',
		array(
			'label'     => __( 'Icon custom color', 'openbuilder' ),
			'type'      => 'color',
			'condition' => array( 'icon_color' => 'custom' ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-testimonial__icon:not(.elementor-testimonial__rating)' => 'color: {{VALUE}};',
				'{{WRAPPER}} .elementor-testimonial__icon:not(.elementor-testimonial__rating) svg' => 'fill: {{VALUE}};',
			),
		),
	),
	array(
		'responsive',
		'icon_size',
		array(
			'label'      => __( 'Icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__icon' => 'font-size: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}} .elementor-testimonial__icon svg' => 'width: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_rating_style',
		array(
			'label' => __( 'Rating', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'star_style',
		array(
			'label'        => __( 'Star style', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'star_fontawesome' => __( 'Star fontawesome', 'openbuilder' ),
				'star_unicode'     => __( 'Star unicode', 'openbuilder' ),
			),
			'default'      => 'star_fontawesome',
			'render_type'  => 'template',
			'prefix_class' => 'elementor--star-style-',
			'separator'    => 'before',
		),
	),
	array(
		'control',
		'unmarked_star_style',
		array(
			'label'   => __( 'Unmarked star style', 'openbuilder' ),
			'type'    => 'choose',
			'options' => array(
				'solid'   => array(
					'title' => __( 'Solid', 'openbuilder' ),
					'icon'  => 'eicon-star',
				),
				'outline' => array(
					'title' => __( 'Outline', 'openbuilder' ),
					'icon'  => 'eicon-star-o',
				),
			),
			'default' => 'solid',
		),
	),
	array(
		'control',
		'star_size',
		array(
			'label'      => __( 'Star size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-star-rating' => 'font-size: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'before',
		),
	),
	array(
		'control',
		'star_space',
		array(
			'label'      => __( 'Star space', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-star-rating i:not(:last-of-type)' => 'margin-inline-end: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'stars_color',
		array(
			'label'     => __( 'Stars color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-star-rating i:before' => 'color: {{VALUE}}' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'stars_unmarked_color',
		array(
			'label'     => __( 'Stars unmarked color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-star-rating i' => 'color: {{VALUE}}' ),
		),
	),
	array( 'end_section' ),
	array( 'injection_end' ),
	array(
		'update_responsive',
		'width',
		array(
			'selectors' => array(
				'{{WRAPPER}}.elementor-arrows-yes .elementor-main-swiper' => 'width: calc( {{SIZE}}{{UNIT}} - 40px )',
				'{{WRAPPER}} .elementor-main-swiper' => 'width: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'update_responsive', 'slides_per_view', array( 'condition' => null ) ),
	array( 'update', 'slides_to_scroll', array( 'condition' => null ) ),
	array( 'remove', 'effect' ),
	array( 'remove_responsive', 'height' ),
	array( 'remove', 'pagination_position' ),
);
