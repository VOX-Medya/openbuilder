<?php
/**
 * Controls of the Slides widget, in registration order.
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
	array( 'section', 'section_slides', array( 'label' => __( 'Slides', 'openbuilder' ) ) ),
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
			'label'       => __( 'Slides', 'openbuilder' ),
			'type'        => 'repeater',
			'show_label'  => true,
			'fields'      => array(
				'__ops' => array(
					array( 'tabs', 'slides_repeater' ),
					array( 'tab', 'background', array( 'label' => __( 'Background', 'openbuilder' ) ) ),
					array(
						'control',
						'background_color',
						array(
							'label'     => __( 'Background color', 'openbuilder' ),
							'type'      => 'color',
							'default'   => '#bbbbbb',
							'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-bg' => 'background-color: {{VALUE}}' ),
						),
					),
					array(
						'control',
						'background_image',
						array(
							'label'     => __( 'Background image', 'openbuilder' ),
							'type'      => 'media',
							'selectors' => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-bg' => 'background-image: url({{URL}})',
							),
							'default'   => array(
								'url'  => '',
								'id'   => '',
								'size' => '',
							),
						),
					),
					array(
						'control',
						'background_size',
						array(
							'label'      => __( 'Background size', 'openbuilder' ),
							'type'       => 'select',
							'default'    => 'cover',
							'options'    => array(
								'cover'   => __( 'Cover', 'openbuilder' ),
								'contain' => __( 'Contain', 'openbuilder' ),
								'auto'    => __( 'Auto', 'openbuilder' ),
							),
							'selectors'  => array( '{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-bg' => 'background-size: {{VALUE}}' ),
							'conditions' => array(
								'terms' => array(
									array(
										'name'     => 'background_image[url]',
										'operator' => '!=',
										'value'    => '',
									),
								),
							),
						),
					),
					array(
						'control',
						'background_ken_burns',
						array(
							'label'      => __( 'Background ken burns', 'openbuilder' ),
							'label_on'   => __( 'Yes', 'openbuilder' ),
							'label_off'  => __( 'No', 'openbuilder' ),
							'type'       => 'switcher',
							'default'    => '',
							'conditions' => array(
								'terms' => array(
									array(
										'name'     => 'background_image[url]',
										'operator' => '!=',
										'value'    => '',
									),
								),
							),
						),
					),
					array(
						'control',
						'zoom_direction',
						array(
							'label'      => __( 'Zoom direction', 'openbuilder' ),
							'type'       => 'select',
							'default'    => 'in',
							'options'    => array(
								'in'  => __( 'In', 'openbuilder' ),
								'out' => __( 'Out', 'openbuilder' ),
							),
							'conditions' => array(
								'terms' => array(
									array(
										'name'     => 'background_ken_burns',
										'operator' => '!=',
										'value'    => '',
									),
								),
							),
						),
					),
					array(
						'control',
						'background_overlay',
						array(
							'label'      => __( 'Background overlay', 'openbuilder' ),
							'label_on'   => __( 'Yes', 'openbuilder' ),
							'label_off'  => __( 'No', 'openbuilder' ),
							'type'       => 'switcher',
							'default'    => '',
							'conditions' => array(
								'terms' => array(
									array(
										'name'     => 'background_image[url]',
										'operator' => '!=',
										'value'    => '',
									),
								),
							),
						),
					),
					array(
						'control',
						'background_overlay_color',
						array(
							'label'      => __( 'Background overlay color', 'openbuilder' ),
							'type'       => 'color',
							'default'    => 'rgba(0,0,0,0.5)',
							'conditions' => array(
								'terms' => array(
									array(
										'name'  => 'background_overlay',
										'value' => 'yes',
									),
								),
							),
							'selectors'  => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} .elementor-background-overlay' => 'background-color: {{VALUE}}',
							),
						),
					),
					array(
						'control',
						'background_overlay_blend_mode',
						array(
							'label'      => __( 'Background overlay blend mode', 'openbuilder' ),
							'type'       => 'select',
							'options'    => array(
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
							'conditions' => array(
								'terms' => array(
									array(
										'name'  => 'background_overlay',
										'value' => 'yes',
									),
								),
							),
							'selectors'  => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} .elementor-background-overlay' => 'mix-blend-mode: {{VALUE}}',
							),
							'default'    => '',
						),
					),
					array( 'end_tab' ),
					array( 'tab', 'content', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
					array(
						'control',
						'heading',
						array(
							'label'       => __( 'Heading', 'openbuilder' ),
							'type'        => 'text',
							'default'     => 'Slide Heading',
							'label_block' => true,
							'dynamic'     => array( 'active' => true ),
						),
					),
					array(
						'control',
						'description',
						array(
							'label'   => __( 'Description', 'openbuilder' ),
							'type'    => 'textarea',
							'default' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.',
							'dynamic' => array( 'active' => true ),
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
						'link_click',
						array(
							'label'      => __( 'Link click', 'openbuilder' ),
							'type'       => 'select',
							'options'    => array(
								'slide'  => __( 'Slide', 'openbuilder' ),
								'button' => __( 'Button', 'openbuilder' ),
							),
							'default'    => 'slide',
							'conditions' => array(
								'terms' => array(
									array(
										'name'     => 'link[url]',
										'operator' => '!=',
										'value'    => '',
									),
								),
							),
						),
					),
					array( 'end_tab' ),
					array( 'tab', 'style', array( 'label' => __( 'Style', 'openbuilder' ) ) ),
					array(
						'control',
						'custom_style',
						array(
							'label'     => __( 'Custom style', 'openbuilder' ),
							'label_on'  => __( 'Yes', 'openbuilder' ),
							'label_off' => __( 'No', 'openbuilder' ),
							'type'      => 'switcher',
							'default'   => '',
						),
					),
					array(
						'control',
						'horizontal_position',
						array(
							'label'                => __( 'Horizontal position', 'openbuilder' ),
							'type'                 => 'choose',
							'options'              => array(
								'left'   => array(
									'title' => __( 'Left', 'openbuilder' ),
									'icon'  => 'eicon-h-align-left',
								),
								'center' => array(
									'title' => __( 'Center', 'openbuilder' ),
									'icon'  => 'eicon-h-align-center',
								),
								'right'  => array(
									'title' => __( 'Right', 'openbuilder' ),
									'icon'  => 'eicon-h-align-right',
								),
							),
							'selectors'            => array( '{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-contents' => '{{VALUE}}' ),
							'selectors_dictionary' => array(
								'left'   => 'margin-right: auto',
								'center' => 'margin: 0 auto',
								'right'  => 'margin-left: auto',
							),
							'conditions'           => array(
								'terms' => array(
									array(
										'name'  => 'custom_style',
										'value' => 'yes',
									),
								),
							),
							'default'              => '',
						),
					),
					array(
						'control',
						'vertical_position',
						array(
							'label'                => __( 'Vertical position', 'openbuilder' ),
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
							'selectors'            => array( '{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-inner' => 'align-items: {{VALUE}}' ),
							'selectors_dictionary' => array(
								'top'    => 'flex-start',
								'middle' => 'center',
								'bottom' => 'flex-end',
							),
							'conditions'           => array(
								'terms' => array(
									array(
										'name'  => 'custom_style',
										'value' => 'yes',
									),
								),
							),
							'default'              => '',
						),
					),
					array(
						'control',
						'text_align',
						array(
							'label'                => __( 'Text align', 'openbuilder' ),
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
							'classes'              => 'elementor-control-start-end',
							'selectors_dictionary' => array(
								'left'  => is_rtl() ? 'end' : 'start',
								'right' => is_rtl() ? 'start' : 'end',
							),
							'selectors'            => array( '{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-inner' => 'text-align: {{VALUE}}' ),
							'conditions'           => array(
								'terms' => array(
									array(
										'name'  => 'custom_style',
										'value' => 'yes',
									),
								),
							),
							'default'              => '',
						),
					),
					array(
						'control',
						'content_color',
						array(
							'label'      => __( 'Content color', 'openbuilder' ),
							'type'       => 'color',
							'selectors'  => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-inner .elementor-slide-heading' => 'color: {{VALUE}}',
								'{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-inner .elementor-slide-description' => 'color: {{VALUE}}',
								'{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-inner .elementor-slide-button' => 'color: {{VALUE}}; border-color: {{VALUE}}',
							),
							'conditions' => array(
								'terms' => array(
									array(
										'name'  => 'custom_style',
										'value' => 'yes',
									),
								),
							),
							'default'    => '',
						),
					),
					array(
						'group',
						'text-shadow',
						array(
							'name'       => 'repeater_text_shadow',
							'selector'   => '{{WRAPPER}} {{CURRENT_ITEM}} .swiper-slide-contents',
							'conditions' => array(
								'terms' => array(
									array(
										'name'  => 'custom_style',
										'value' => 'yes',
									),
								),
							),
						),
					),
					array( 'end_tab' ),
					array( 'end_tabs' ),
				),
			),
			'default'     => array(
				array(
					'heading'          => 'Slide 1 Heading',
					'description'      => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
					'button_text'      => 'Click Here',
					'background_color' => '#833ca3',
					'background_image' => array( 'url' => '' ),
				),
				array(
					'heading'          => 'Slide 2 Heading',
					'description'      => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
					'button_text'      => 'Click Here',
					'background_color' => '#4054b2',
					'background_image' => array( 'url' => '' ),
				),
				array(
					'heading'          => 'Slide 3 Heading',
					'description'      => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
					'button_text'      => 'Click Here',
					'background_color' => '#1abc9c',
					'background_image' => array( 'url' => '' ),
				),
			),
			'title_field' => '{{{ heading }}}',
		),
	),
	array(
		'responsive',
		'slides_height',
		array(
			'label'      => __( 'Slides height', 'openbuilder' ),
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
			'default'    => array( 'size' => 400 ),
			'selectors'  => array( '{{WRAPPER}} .swiper-slide' => 'height: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'before',
		),
	),
	array(
		'control',
		'slides_title_tag',
		array(
			'label'   => __( 'Slides title tag', 'openbuilder' ),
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
		'control',
		'slides_description_tag',
		array(
			'label'   => __( 'Slides description tag', 'openbuilder' ),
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
	array( 'end_section' ),
	array(
		'section',
		'section_slider_options',
		array(
			'label' => __( 'Slider options', 'openbuilder' ),
			'type'  => 'section',
		),
	),
	array(
		'control',
		'navigation',
		array(
			'label'              => __( 'Navigation', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'both',
			'options'            => array(
				'both'   => __( 'Both', 'openbuilder' ),
				'arrows' => __( 'Arrows', 'openbuilder' ),
				'dots'   => __( 'Dots', 'openbuilder' ),
				'none'   => __( 'None', 'openbuilder' ),
			),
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
			'render_type'        => 'none',
			'frontend_available' => true,
			'condition'          => array( 'autoplay!' => '' ),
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
			'render_type'        => 'none',
			'frontend_available' => true,
			'condition'          => array( 'autoplay!' => '' ),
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
			'selectors'          => array( '{{WRAPPER}} .swiper-slide' => 'transition-duration: calc({{VALUE}}ms*1.2)' ),
			'render_type'        => 'none',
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
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'transition',
		array(
			'label'              => __( 'Transition', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'slide',
			'options'            => array(
				'slide' => __( 'Slide', 'openbuilder' ),
				'fade'  => __( 'Fade', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'transition_speed',
		array(
			'label'              => __( 'Transition speed', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 500,
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'content_animation',
		array(
			'label'   => __( 'Content animation', 'openbuilder' ),
			'type'    => 'animation_slides_content',
			'default' => 'fadeInUp',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_slides',
		array(
			'label' => __( 'Style slides', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'content_max_width',
		array(
			'label'          => __( 'Content max width', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'          => array(
				'px'  => array( 'max' => 1000 ),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
			),
			'default'        => array(
				'size' => 66,
				'unit' => '%',
			),
			'tablet_default' => array( 'unit' => '%' ),
			'mobile_default' => array( 'unit' => '%' ),
			'selectors'      => array( '{{WRAPPER}} .swiper-slide-contents' => 'max-width: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'slides_padding',
		array(
			'label'      => __( 'Slides padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .swiper-slide-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'slides_horizontal_position',
		array(
			'label'        => __( 'Slides horizontal position', 'openbuilder' ),
			'type'         => 'choose',
			'default'      => 'center',
			'options'      => array(
				'left'   => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'right'  => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'prefix_class' => 'elementor--h-position-',
		),
	),
	array(
		'control',
		'slides_vertical_position',
		array(
			'label'        => __( 'Slides vertical position', 'openbuilder' ),
			'type'         => 'choose',
			'default'      => 'middle',
			'options'      => array(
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
			'prefix_class' => 'elementor--v-position-',
		),
	),
	array(
		'control',
		'slides_text_align',
		array(
			'label'                => __( 'Slides text align', 'openbuilder' ),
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
			'selectors'            => array( '{{WRAPPER}} .swiper-slide-inner' => 'text-align: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'text_shadow',
			'selector' => '{{WRAPPER}} .swiper-slide-contents',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_title',
		array(
			'label' => __( 'Style title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_spacing',
		array(
			'label'      => __( 'Heading spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .swiper-slide-inner .elementor-slide-heading:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'heading_color',
		array(
			'label'     => __( 'Heading color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-slide-heading' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'heading_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-slide-heading',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_description',
		array(
			'label' => __( 'Style description', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'description_spacing',
		array(
			'label'      => __( 'Description spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .swiper-slide-inner .elementor-slide-description:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'description_color',
		array(
			'label'     => __( 'Description color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-slide-description' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'description_typography',
			'global'   => array( 'default' => 'globals/typography?id=secondary' ),
			'selector' => '{{WRAPPER}} .elementor-slide-description',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_button',
		array(
			'label' => __( 'Style button', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'button_size',
		array(
			'label'   => __( 'Button size', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'sm',
			'options' => array(
				'xs' => __( 'Xs', 'openbuilder' ),
				'sm' => __( 'Sm', 'openbuilder' ),
				'md' => __( 'Md', 'openbuilder' ),
				'lg' => __( 'Lg', 'openbuilder' ),
				'xl' => __( 'Xl', 'openbuilder' ),
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .elementor-slide-button',
			'global'   => array( 'default' => 'globals/typography?id=accent' ),
		),
	),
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
			'selectors'  => array( '{{WRAPPER}} .elementor-slide-button' => 'border-width: {{SIZE}}{{UNIT}};' ),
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
			'selectors'  => array( '{{WRAPPER}} .elementor-slide-button' => 'border-radius: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'tabs', 'button_tabs' ),
	array( 'tab', 'normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-slide-button' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-slide-button',
			'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
		),
	),
	array(
		'control',
		'button_border_color',
		array(
			'label'     => __( 'Button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-slide-button' => 'border-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'button_hover_text_color',
		array(
			'label'     => __( 'Button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-slide-button:hover' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_hover_background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-slide-button:hover',
			'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
		),
	),
	array(
		'control',
		'button_hover_border_color',
		array(
			'label'     => __( 'Button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-slide-button:hover' => 'border-color: {{VALUE}};' ),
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
				'{{WRAPPER}} .elementor-slide-button' => 'transition-duration: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_style_navigation',
		array(
			'label'     => __( 'Style navigation', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'navigation' => array( 'arrows', 'dots', 'both' ) ),
		),
	),
	array(
		'control',
		'heading_style_arrows',
		array(
			'label'     => __( 'Heading style arrows', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'navigation' => array( 'arrows', 'both' ) ),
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
			'condition'    => array( 'navigation' => array( 'arrows', 'both' ) ),
		),
	),
	array(
		'responsive',
		'arrows_size',
		array(
			'label'      => __( 'Arrows size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-swiper-button' => 'font-size: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'navigation' => array( 'arrows', 'both' ) ),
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
			'condition' => array( 'navigation' => array( 'arrows', 'both' ) ),
		),
	),
	array(
		'control',
		'heading_style_dots',
		array(
			'label'     => __( 'Heading style dots', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'navigation' => array( 'dots', 'both' ) ),
		),
	),
	array(
		'control',
		'dots_position',
		array(
			'label'        => __( 'Dots position', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'inside',
			'options'      => array(
				'outside' => __( 'Outside', 'openbuilder' ),
				'inside'  => __( 'Inside', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-pagination-position-',
			'condition'    => array( 'navigation' => array( 'dots', 'both' ) ),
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
			'condition'  => array( 'navigation' => array( 'dots', 'both' ) ),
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
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .swiper-pagination-bullet'   => 'height: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}} .swiper-horizontal .swiper-pagination-progressbar' => 'height: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}} .swiper-pagination-fraction' => 'font-size: {{SIZE}}{{UNIT}}',
			),
			'condition'  => array( 'navigation' => array( 'dots', 'both' ) ),
		),
	),
	array(
		'control',
		'dots_color_inactive',
		array(
			'label'     => __( 'Dots color inactive', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .swiper-pagination-bullet:not(.swiper-pagination-bullet-active)' => 'background-color: {{VALUE}}; opacity: 1;',
			),
			'condition' => array( 'navigation' => array( 'dots', 'both' ) ),
		),
	),
	array(
		'control',
		'dots_color',
		array(
			'label'     => __( 'Dots color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .swiper-pagination-bullet-active' => 'background-color: {{VALUE}};' ),
			'condition' => array( 'navigation' => array( 'dots', 'both' ) ),
		),
	),
	array( 'end_section' ),
);
