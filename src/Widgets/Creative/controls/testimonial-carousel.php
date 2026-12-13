<?php
/**
 * Controls of the Testimonial Carousel widget, in registration order.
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
						'content',
						array(
							'label'   => __( 'Content', 'openbuilder' ),
							'type'    => 'textarea',
							'dynamic' => array( 'active' => true ),
							'default' => '',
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
							'default' => 'CEO',
							'dynamic' => array( 'active' => true ),
						),
					),
				),
			),
			'default'   => array(
				array(
					'content' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
					'name'    => 'John Doe',
					'title'   => 'CEO',
					'image'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
				),
				array(
					'content' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
					'name'    => 'John Doe',
					'title'   => 'CEO',
					'image'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
				),
				array(
					'content' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
					'name'    => 'John Doe',
					'title'   => 'CEO',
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
	array( 'injection_start', array( 'of' => 'slides' ) ),
	array(
		'control',
		'skin',
		array(
			'label'        => __( 'Skin', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'default',
			'options'      => array(
				'default' => __( 'Default', 'openbuilder' ),
				'bubble'  => __( 'Bubble', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-testimonial--skin-',
			'render_type'  => 'template',
		),
	),
	array(
		'control',
		'layout',
		array(
			'label'        => __( 'Layout', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'image_inline',
			'options'      => array(
				'image_inline'  => __( 'Image inline', 'openbuilder' ),
				'image_stacked' => __( 'Image stacked', 'openbuilder' ),
				'image_above'   => __( 'Image above', 'openbuilder' ),
				'image_left'    => __( 'Image left', 'openbuilder' ),
				'image_right'   => __( 'Image right', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-testimonial--layout-',
			'render_type'  => 'template',
		),
	),
	array(
		'responsive',
		'alignment',
		array(
			'label'           => __( 'Alignment', 'openbuilder' ),
			'type'            => 'choose',
			'options'         => array(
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
			'prefix_class'    => 'elementor-testimonial-%s-align-',
			'desktop_default' => 'center',
		),
	),
	array( 'injection_end' ),
	array(
		'section',
		'section_skin_style',
		array(
			'label'     => __( 'Skin', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'skin' => 'bubble' ),
		),
	),
	array(
		'control',
		'background_color',
		array(
			'label'     => __( 'Background color', 'openbuilder' ),
			'type'      => 'color',
			'alpha'     => false,
			'selectors' => array(
				'{{WRAPPER}} .elementor-testimonial__content, {{WRAPPER}} .elementor-testimonial__content:after' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'responsive',
		'text_padding',
		array(
			'label'      => __( 'Text padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array(
				'top'    => '20',
				'bottom' => '20',
				'left'   => '20',
				'right'  => '20',
				'unit'   => 'px',
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_left .elementor-testimonial__footer,
					{{WRAPPER}}.elementor-testimonial--layout-image_right .elementor-testimonial__footer' => 'padding-top: {{TOP}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_above .elementor-testimonial__footer,
					{{WRAPPER}}.elementor-testimonial--layout-image_inline .elementor-testimonial__footer,
					{{WRAPPER}}.elementor-testimonial--layout-image_stacked .elementor-testimonial__footer' => 'padding: 0 {{RIGHT}}{{UNIT}} 0 {{LEFT}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'border_radius',
		array(
			'label'      => __( 'Border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'border',
		array(
			'label'     => __( 'Border', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'selectors' => array(
				'{{WRAPPER}} .elementor-testimonial__content, {{WRAPPER}} .elementor-testimonial__content:after' => 'border-style: solid',
			),
		),
	),
	array(
		'control',
		'border_color',
		array(
			'label'     => __( 'Border color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '#000',
			'selectors' => array(
				'{{WRAPPER}} .elementor-testimonial__content' => 'border-color: {{VALUE}}',
				'{{WRAPPER}} .elementor-testimonial__content:after' => 'border-color: transparent {{VALUE}} {{VALUE}} transparent',
			),
			'condition' => array( 'border' => 'yes' ),
		),
	),
	array(
		'responsive',
		'border_width',
		array(
			'label'      => __( 'Border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__content, {{WRAPPER}} .elementor-testimonial__content:after' => 'border-width: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_stacked .elementor-testimonial__content:after,
					{{WRAPPER}}.elementor-testimonial--layout-image_inline .elementor-testimonial__content:after' => 'margin-top: -{{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_above .elementor-testimonial__content:after' => 'margin-bottom: -{{SIZE}}{{UNIT}}',
			),
			'condition'  => array( 'border' => 'yes' ),
		),
	),
	array( 'end_section' ),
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
				'{{WRAPPER}}.elementor-testimonial--layout-image_inline .elementor-testimonial__footer,
					{{WRAPPER}}.elementor-testimonial--layout-image_stacked .elementor-testimonial__footer' => 'margin-top: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_above .elementor-testimonial__footer' => 'margin-bottom: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_left .elementor-testimonial__footer' => 'padding-right: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_right .elementor-testimonial__footer' => 'padding-left: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'content_color',
		array(
			'label'     => __( 'Content color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__text' => 'color: {{VALUE}}' ),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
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
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'text_stroke',
			'selector' => '{{WRAPPER}} .elementor-testimonial__text',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'content_text_shadow',
			'selector' => '{{WRAPPER}} .elementor-testimonial__text',
		),
	),
	array(
		'control',
		'name_title_style',
		array(
			'label'     => __( 'Name title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'name_color',
		array(
			'label'     => __( 'Name color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__name' => 'color: {{VALUE}}' ),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'name_typography',
			'selector' => '{{WRAPPER}} .elementor-testimonial__name',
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
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'title_typography',
			'selector' => '{{WRAPPER}} .elementor-testimonial__title',
			'global'   => array( 'default' => 'globals/typography?id=secondary' ),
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
		'responsive',
		'image_size',
		array(
			'label'      => __( 'Image size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__image img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-testimonial--layout-image_left .elementor-testimonial__content:after,
					 {{WRAPPER}}.elementor-testimonial--layout-image_right .elementor-testimonial__content:after' => 'top: calc( {{text_padding.TOP}}{{text_padding.UNIT}} + ({{SIZE}}{{UNIT}} / 2) - 8px );',
				'body:not(.rtl) {{WRAPPER}}.elementor-testimonial--layout-image_stacked:not(.elementor-testimonial--align-center):not(.elementor-testimonial--align-right) .elementor-testimonial__content:after,
					 body:not(.rtl) {{WRAPPER}}.elementor-testimonial--layout-image_inline:not(.elementor-testimonial--align-center):not(.elementor-testimonial--align-right) .elementor-testimonial__content:after,
					 {{WRAPPER}}.elementor-testimonial--layout-image_stacked.elementor-testimonial--align-left .elementor-testimonial__content:after,
					 {{WRAPPER}}.elementor-testimonial--layout-image_inline.elementor-testimonial--align-left .elementor-testimonial__content:after' => 'left: calc( {{text_padding.LEFT}}{{text_padding.UNIT}} + ({{SIZE}}{{UNIT}} / 2) - 8px ); right:auto;',
				'body.rtl {{WRAPPER}}.elementor-testimonial--layout-image_stacked:not(.elementor-testimonial--align-center):not(.elementor-testimonial--align-left) .elementor-testimonial__content:after,
					 body.rtl {{WRAPPER}}.elementor-testimonial--layout-image_inline:not(.elementor-testimonial--align-center):not(.elementor-testimonial--align-left) .elementor-testimonial__content:after,
					 {{WRAPPER}}.elementor-testimonial--layout-image_stacked.elementor-testimonial--align-right .elementor-testimonial__content:after,
					 {{WRAPPER}}.elementor-testimonial--layout-image_inline.elementor-testimonial--align-right .elementor-testimonial__content:after' => 'right: calc( {{text_padding.RIGHT}}{{text_padding.UNIT}} + ({{SIZE}}{{UNIT}} / 2) - 8px ); left:auto;',
				'body:not(.rtl) {{WRAPPER}}.elementor-testimonial--layout-image_above:not(.elementor-testimonial--align-center):not(.elementor-testimonial--align-right) .elementor-testimonial__content:after,
					 {{WRAPPER}}.elementor-testimonial--layout-image_above.elementor-testimonial--align-left .elementor-testimonial__content:after' => 'left: calc( {{text_padding.LEFT}}{{text_padding.UNIT}} + ({{SIZE}}{{UNIT}} / 2) - 8px ); right:auto;',
				'body.rtl {{WRAPPER}}.elementor-testimonial--layout-image_above:not(.elementor-testimonial--align-center):not(.elementor-testimonial--align-left) .elementor-testimonial__content:after,
					 {{WRAPPER}}.elementor-testimonial--layout-image_above.elementor-testimonial--align-right .elementor-testimonial__content:after' => 'right: calc( {{text_padding.RIGHT}}{{text_padding.UNIT}} + ({{SIZE}}{{UNIT}} / 2) - 8px ); left:auto;',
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
				'body.rtl {{WRAPPER}}.elementor-testimonial--layout-image_inline.elementor-testimonial--align-left .elementor-testimonial__image + cite,
					 body.rtl {{WRAPPER}}.elementor-testimonial--layout-image_above.elementor-testimonial--align-left .elementor-testimonial__image + cite,
					 body:not(.rtl) {{WRAPPER}}.elementor-testimonial--layout-image_inline .elementor-testimonial__image + cite,
					 body:not(.rtl) {{WRAPPER}}.elementor-testimonial--layout-image_above .elementor-testimonial__image + cite' => 'margin-left: {{SIZE}}{{UNIT}}; margin-right: 0;',
				'body:not(.rtl) {{WRAPPER}}.elementor-testimonial--layout-image_inline.elementor-testimonial--align-right .elementor-testimonial__image + cite,
					 body:not(.rtl) {{WRAPPER}}.elementor-testimonial--layout-image_above.elementor-testimonial--align-right .elementor-testimonial__image + cite,
					 body.rtl {{WRAPPER}}.elementor-testimonial--layout-image_inline .elementor-testimonial__image + cite,
					 body.rtl {{WRAPPER}}.elementor-testimonial--layout-image_above .elementor-testimonial__image + cite' => 'margin-right: {{SIZE}}{{UNIT}}; margin-left:0;',
				'{{WRAPPER}}.elementor-testimonial--layout-image_stacked .elementor-testimonial__image + cite,
					 {{WRAPPER}}.elementor-testimonial--layout-image_left .elementor-testimonial__image + cite,
					 {{WRAPPER}}.elementor-testimonial--layout-image_right .elementor-testimonial__image + cite' => 'margin-top: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'image_border',
		array(
			'label'     => __( 'Image border', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__image img' => 'border-style: solid' ),
		),
	),
	array(
		'control',
		'image_border_color',
		array(
			'label'     => __( 'Image border color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '#000',
			'selectors' => array( '{{WRAPPER}} .elementor-testimonial__image img' => 'border-color: {{VALUE}}' ),
			'condition' => array( 'image_border' => 'yes' ),
		),
	),
	array(
		'responsive',
		'image_border_width',
		array(
			'label'      => __( 'Image border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-testimonial__image img' => 'border-width: {{SIZE}}{{UNIT}}',
			),
			'condition'  => array( 'image_border' => 'yes' ),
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
	array( 'update_responsive', 'slides_to_scroll', array( 'condition' => null ) ),
	array( 'remove', 'effect' ),
	array( 'remove_responsive', 'height' ),
	array( 'remove', 'pagination_position' ),
);
