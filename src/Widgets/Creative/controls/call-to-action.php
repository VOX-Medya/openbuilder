<?php
/**
 * Controls of the Call To Action widget, in registration order.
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
	array( 'section', 'section_main_image', array( 'label' => __( 'Main image', 'openbuilder' ) ) ),
	array(
		'control',
		'skin',
		array(
			'label'        => __( 'Skin', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'classic' => __( 'Classic', 'openbuilder' ),
				'cover'   => __( 'Cover', 'openbuilder' ),
			),
			'render_type'  => 'template',
			'prefix_class' => 'elementor-cta--skin-',
			'default'      => 'classic',
		),
	),
	array(
		'responsive',
		'layout',
		array(
			'label'        => __( 'Layout', 'openbuilder' ),
			'type'         => 'choose',
			'options'      => array(
				'left'  => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'above' => array(
					'title' => __( 'Above', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'right' => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
				'below' => array(
					'title' => __( 'Below', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'prefix_class' => 'elementor-cta-%s-layout-image-',
			'condition'    => array( 'skin!' => 'cover' ),
		),
	),
	array(
		'control',
		'bg_image',
		array(
			'label'   => __( 'Background image', 'openbuilder' ),
			'type'    => 'media',
			'dynamic' => array( 'active' => true ),
			'default' => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
		),
	),
	array(
		'group',
		'image-size',
		array(
			'label'     => __( 'Background image', 'openbuilder' ),
			'name'      => 'bg_image',
			'default'   => 'large',
			'condition' => array( 'bg_image[id]!' => '' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_content', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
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
			'default' => 'none',
		),
	),
	array(
		'control',
		'graphic_image',
		array(
			'label'      => __( 'Graphic image', 'openbuilder' ),
			'type'       => 'media',
			'dynamic'    => array( 'active' => true ),
			'default'    => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
			'condition'  => array( 'graphic_element' => 'image' ),
			'show_label' => false,
		),
	),
	array(
		'group',
		'image-size',
		array(
			'name'      => 'graphic_image',
			'default'   => 'thumbnail',
			'condition' => array(
				'graphic_element'    => 'image',
				'graphic_image[id]!' => '',
			),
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
		'title',
		array(
			'label'       => __( 'Title', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'default'     => __( 'This is the heading', 'openbuilder' ),
			'label_block' => true,
			'separator'   => 'before',
		),
	),
	array(
		'control',
		'title_tag',
		array(
			'label'     => __( 'Title tag', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'h1'   => __( 'H1', 'openbuilder' ),
				'h2'   => __( 'H2', 'openbuilder' ),
				'h3'   => __( 'H3', 'openbuilder' ),
				'h4'   => __( 'H4', 'openbuilder' ),
				'h5'   => __( 'H5', 'openbuilder' ),
				'h6'   => __( 'H6', 'openbuilder' ),
				'div'  => __( 'Div', 'openbuilder' ),
				'span' => __( 'Span', 'openbuilder' ),
			),
			'default'   => 'h2',
			'condition' => array( 'title!' => '' ),
		),
	),
	array(
		'control',
		'description',
		array(
			'label'     => __( 'Description', 'openbuilder' ),
			'type'      => 'textarea',
			'dynamic'   => array( 'active' => true ),
			'default'   => __( 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor', 'openbuilder' ),
			'separator' => 'before',
			'rows'      => 5,
		),
	),
	array(
		'control',
		'description_tag',
		array(
			'label'     => __( 'Description tag', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'h1'   => __( 'H1', 'openbuilder' ),
				'h2'   => __( 'H2', 'openbuilder' ),
				'h3'   => __( 'H3', 'openbuilder' ),
				'h4'   => __( 'H4', 'openbuilder' ),
				'h5'   => __( 'H5', 'openbuilder' ),
				'h6'   => __( 'H6', 'openbuilder' ),
				'div'  => __( 'Div', 'openbuilder' ),
				'span' => __( 'Span', 'openbuilder' ),
			),
			'default'   => 'div',
			'condition' => array( 'description!' => '' ),
		),
	),
	array(
		'control',
		'button',
		array(
			'label'     => __( 'Button', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => __( 'Click Here', 'openbuilder' ),
			'separator' => 'before',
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
	array( 'section', 'section_ribbon', array( 'label' => __( 'Ribbon', 'openbuilder' ) ) ),
	array(
		'control',
		'ribbon_title',
		array(
			'label'   => __( 'Ribbon title', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'assets'  => array(
				'styles' => array(
					array(
						'name'       => 'e-ribbon',
						'conditions' => array(
							'terms' => array(
								array(
									'name'     => 'ribbon_title',
									'operator' => '!==',
									'value'    => '',
								),
							),
						),
					),
				),
			),
		),
	),
	array(
		'control',
		'ribbon_horizontal_position',
		array(
			'label'     => __( 'Ribbon horizontal position', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'left'  => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'right' => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'condition' => array( 'ribbon_title!' => '' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'box_style',
		array(
			'label' => __( 'Box', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'min-height',
		array(
			'label'      => __( 'Min height', 'openbuilder' ),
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
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__content' => 'min-height: {{SIZE}}{{UNIT}}' ),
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
			'selectors'            => array( '{{WRAPPER}} .elementor-cta__content' => 'text-align: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'vertical_position',
		array(
			'label'        => __( 'Vertical position', 'openbuilder' ),
			'type'         => 'choose',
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
			'prefix_class' => 'elementor-cta--valign-',
		),
	),
	array(
		'responsive',
		'padding',
		array(
			'label'      => __( 'Padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-cta__content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'heading_bg_image_style',
		array(
			'label'     => __( 'Heading background image', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array(
				'bg_image[url]!' => '',
				'skin'           => 'classic',
			),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'image_min_width',
		array(
			'label'      => __( 'Image min width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 500 ),
				'em'  => array( 'max' => 50 ),
				'rem' => array( 'max' => 50 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__bg-wrapper' => 'min-width: {{SIZE}}{{UNIT}}' ),
			'condition'  => array(
				'skin'    => 'classic',
				'layout!' => 'above',
			),
		),
	),
	array(
		'responsive',
		'image_min_height',
		array(
			'label'      => __( 'Image min height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 500 ),
				'em'  => array( 'max' => 50 ),
				'rem' => array( 'max' => 50 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__bg-wrapper' => 'min-height: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'skin' => 'classic' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'graphic_element_style',
		array(
			'label'     => __( 'Graphic element', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'graphic_element!' => array( 'none', '' ) ),
		),
	),
	array(
		'control',
		'graphic_image_spacing',
		array(
			'label'      => __( 'Graphic image spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__image' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'control',
		'graphic_image_width',
		array(
			'label'      => __( 'Graphic image width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array( 'unit' => '%' ),
			'range'      => array(
				'%' => array(
					'min' => 5,
					'max' => 100,
				),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__image img' => 'width: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'      => 'graphic_image_border',
			'selector'  => '{{WRAPPER}} .elementor-cta__image img',
			'condition' => array( 'graphic_element' => 'image' ),
		),
	),
	array(
		'control',
		'graphic_image_border_radius',
		array(
			'label'      => __( 'Graphic image border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__image img' => 'border-radius: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'graphic_element' => 'image' ),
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
				'{{WRAPPER}} .elementor-view-framed .elementor-icon, {{WRAPPER}} .elementor-view-default .elementor-icon svg' => 'fill: {{VALUE}};',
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
			'selectors'  => array( '{{WRAPPER}} .elementor-icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'graphic_element' => 'icon' ),
		),
	),
	array(
		'control',
		'icon_padding',
		array(
			'label'      => __( 'Icon padding', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-icon' => 'padding: {{SIZE}}{{UNIT}};' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array(
					'min' => 0,
					'max' => 5,
				),
				'rem' => array(
					'min' => 0,
					'max' => 5,
				),
			),
			'condition'  => array(
				'graphic_element' => 'icon',
				'icon_view!'      => 'default',
			),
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
	array( 'end_section' ),
	array(
		'section',
		'section_content_style',
		array(
			'label'      => __( 'Content', 'openbuilder' ),
			'tab'        => 'style',
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'title',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'description',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'control',
		'heading_style_title',
		array(
			'label'     => __( 'Heading style title', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'title!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'title_typography',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'selector'  => '{{WRAPPER}} .elementor-cta__title',
			'condition' => array( 'title!' => '' ),
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'text_stroke',
			'selector' => '{{WRAPPER}} .elementor-cta__title',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'title_text_shadow',
			'selector' => '{{WRAPPER}} .elementor-cta__title',
		),
	),
	array(
		'responsive',
		'title_spacing',
		array(
			'label'      => __( 'Title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-cta__title:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'title!' => '' ),
		),
	),
	array(
		'control',
		'heading_style_description',
		array(
			'label'     => __( 'Heading style description', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'description!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'description_typography',
			'global'    => array( 'default' => 'globals/typography?id=text' ),
			'selector'  => '{{WRAPPER}} .elementor-cta__description',
			'condition' => array( 'description!' => '' ),
		),
	),
	array(
		'responsive',
		'description_spacing',
		array(
			'label'      => __( 'Description spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-cta__description:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'description!' => '' ),
		),
	),
	array(
		'control',
		'heading_content_colors',
		array(
			'label'     => __( 'Heading content colors', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'color_tabs' ),
	array( 'tab', 'colors_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'content_bg_color',
		array(
			'label'     => __( 'Content background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__content' => 'background-color: {{VALUE}}' ),
			'condition' => array( 'skin' => 'classic' ),
		),
	),
	array(
		'control',
		'title_color',
		array(
			'label'     => __( 'Title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__title' => 'color: {{VALUE}}' ),
			'condition' => array( 'title!' => '' ),
		),
	),
	array(
		'control',
		'description_color',
		array(
			'label'     => __( 'Description color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__description' => 'color: {{VALUE}}' ),
			'condition' => array( 'description!' => '' ),
		),
	),
	array(
		'control',
		'button_color',
		array(
			'label'     => __( 'Button color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-cta__button' => 'color: {{VALUE}}; border-color: {{VALUE}}',
			),
			'condition' => array( 'button!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'colors_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'content_bg_color_hover',
		array(
			'label'     => __( 'Content background color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-cta:hover .elementor-cta__content' => 'background-color: {{VALUE}}',
			),
			'condition' => array( 'skin' => 'classic' ),
		),
	),
	array(
		'control',
		'title_color_hover',
		array(
			'label'     => __( 'Title color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta:hover .elementor-cta__title' => 'color: {{VALUE}}' ),
			'condition' => array( 'title!' => '' ),
		),
	),
	array(
		'control',
		'description_color_hover',
		array(
			'label'     => __( 'Description color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-cta:hover .elementor-cta__description' => 'color: {{VALUE}}',
			),
			'condition' => array( 'description!' => '' ),
		),
	),
	array(
		'control',
		'button_color_hover',
		array(
			'label'     => __( 'Button color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-cta:hover .elementor-cta__button' => 'color: {{VALUE}}; border-color: {{VALUE}}',
			),
			'condition' => array( 'button!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'button_style',
		array(
			'label'     => __( 'Button', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'button!' => '' ),
		),
	),
	array(
		'control',
		'button_size',
		array(
			'label'     => __( 'Button size', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'xs' => __( 'Xs', 'openbuilder' ),
				'sm' => __( 'Sm', 'openbuilder' ),
				'md' => __( 'Md', 'openbuilder' ),
				'lg' => __( 'Lg', 'openbuilder' ),
				'xl' => __( 'Xl', 'openbuilder' ),
			),
			'default'   => 'sm',
			'condition' => array( 'button_size!' => 'sm' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'button_typography',
			'selector' => '{{WRAPPER}} .elementor-cta__button',
			'global'   => array( 'default' => 'globals/typography?id=accent' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'button_text_shadow',
			'selector' => '{{WRAPPER}} .elementor-cta__button',
		),
	),
	array( 'tabs', 'button_tabs' ),
	array( 'tab', 'button_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__button' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'button_background_color',
		array(
			'label'     => __( 'Button background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__button' => 'background-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'button_border_color',
		array(
			'label'     => __( 'Button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__button' => 'border-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'button-hover', array( 'label' => __( 'Button hover', 'openbuilder' ) ) ),
	array(
		'control',
		'button_hover_text_color',
		array(
			'label'     => __( 'Button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__button:hover' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'button_hover_background_color',
		array(
			'label'     => __( 'Button hover background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__button:hover' => 'background-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'button_hover_border_color',
		array(
			'label'     => __( 'Button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-cta__button:hover' => 'border-color: {{VALUE}};' ),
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
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__button' => 'border-width: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'before',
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
			'selectors'  => array( '{{WRAPPER}} .elementor-cta__button' => 'border-radius: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'button_box_shadow',
			'selector' => '{{WRAPPER}} .elementor-cta__button',
		),
	),
	array(
		'responsive',
		'button_padding',
		array(
			'label'      => __( 'Button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-cta__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_ribbon_style',
		array(
			'label'      => __( 'Ribbon', 'openbuilder' ),
			'tab'        => 'style',
			'show_label' => false,
			'condition'  => array( 'ribbon_title!' => '' ),
		),
	),
	array(
		'control',
		'ribbon_bg_color',
		array(
			'label'     => __( 'Ribbon background color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=accent' ),
			'selectors' => array( '{{WRAPPER}} .elementor-ribbon-inner' => 'background-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'ribbon_text_color',
		array(
			'label'     => __( 'Ribbon text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-ribbon-inner' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'ribbon_distance',
		array(
			'label'      => __( 'Ribbon distance', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px' => array( 'max' => 50 ),
				'em' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-ribbon-inner' => 'margin-top: {{SIZE}}{{UNIT}}; transform: ' . ( is_rtl() ? 'translateY(-50%) translateX({{SIZE}}{{UNIT}}) rotate(-45deg)' : 'translateY(-50%) translateX(-50%) translateX({{SIZE}}{{UNIT}}) rotate(-45deg)' ),
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'ribbon_typography',
			'selector' => '{{WRAPPER}} .elementor-ribbon-inner',
			'global'   => array( 'default' => 'globals/typography?id=accent' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .elementor-ribbon-inner',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'hover_effects',
		array(
			'label' => __( 'Hover effects', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'content_hover_heading',
		array(
			'label'     => __( 'Content hover heading', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'skin' => 'cover' ),
		),
	),
	array(
		'control',
		'content_animation',
		array(
			'label'     => __( 'Content animation', 'openbuilder' ),
			'type'      => 'select',
			'groups'    => array(
				array(
					'label'   => __( 'None', 'openbuilder' ),
					'options' => array( '' => __( 'None', 'openbuilder' ) ),
				),
				array(
					'label'   => __( 'Entrance', 'openbuilder' ),
					'options' => array(
						'enter-from-right'  => __( 'Slide In Right', 'openbuilder' ),
						'enter-from-left'   => __( 'Slide In Left', 'openbuilder' ),
						'enter-from-top'    => __( 'Slide In Up', 'openbuilder' ),
						'enter-from-bottom' => __( 'Slide In Down', 'openbuilder' ),
						'enter-zoom-in'     => __( 'Zoom In', 'openbuilder' ),
						'enter-zoom-out'    => __( 'Zoom Out', 'openbuilder' ),
						'fade-in'           => __( 'Fade In', 'openbuilder' ),
					),
				),
				array(
					'label'   => __( 'Reaction', 'openbuilder' ),
					'options' => array(
						'grow'       => __( 'Grow', 'openbuilder' ),
						'shrink'     => __( 'Shrink', 'openbuilder' ),
						'move-right' => __( 'Move Right', 'openbuilder' ),
						'move-left'  => __( 'Move Left', 'openbuilder' ),
						'move-up'    => __( 'Move Up', 'openbuilder' ),
						'move-down'  => __( 'Move Down', 'openbuilder' ),
					),
				),
				array(
					'label'   => __( 'Exit', 'openbuilder' ),
					'options' => array(
						'exit-to-right'  => __( 'Slide Out Right', 'openbuilder' ),
						'exit-to-left'   => __( 'Slide Out Left', 'openbuilder' ),
						'exit-to-top'    => __( 'Slide Out Up', 'openbuilder' ),
						'exit-to-bottom' => __( 'Slide Out Down', 'openbuilder' ),
						'exit-zoom-in'   => __( 'Zoom In', 'openbuilder' ),
						'exit-zoom-out'  => __( 'Zoom Out', 'openbuilder' ),
						'fade-out'       => __( 'Fade Out', 'openbuilder' ),
					),
				),
			),
			'default'   => 'grow',
			'condition' => array( 'skin' => 'cover' ),
		),
	),
	array(
		'control',
		'animation_class',
		array(
			'type'         => 'hidden',
			'default'      => 'animated-content',
			'prefix_class' => 'elementor-',
			'condition'    => array( 'content_animation!' => '' ),
		),
	),
	array(
		'control',
		'content_animation_duration',
		array(
			'label'       => __( 'Content animation duration', 'openbuilder' ),
			'type'        => 'slider',
			'render_type' => 'template',
			'default'     => array( 'size' => 1000 ),
			'range'       => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors'   => array(
				'{{WRAPPER}} .elementor-cta__content-item' => 'transition-duration: {{SIZE}}ms',
				'{{WRAPPER}}.elementor-cta--sequenced-animation .elementor-cta__content-item:nth-child(2)' => 'transition-delay: calc( {{SIZE}}ms / 3 )',
				'{{WRAPPER}}.elementor-cta--sequenced-animation .elementor-cta__content-item:nth-child(3)' => 'transition-delay: calc( ( {{SIZE}}ms / 3 ) * 2 )',
				'{{WRAPPER}}.elementor-cta--sequenced-animation .elementor-cta__content-item:nth-child(4)' => 'transition-delay: calc( ( {{SIZE}}ms / 3 ) * 3 )',
			),
			'condition'   => array(
				'content_animation!' => '',
				'skin'               => 'cover',
			),
		),
	),
	array(
		'control',
		'sequenced_animation',
		array(
			'label'        => __( 'Sequenced animation', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'elementor-cta--sequenced-animation',
			'prefix_class' => '',
			'condition'    => array(
				'content_animation!' => '',
				'skin'               => 'cover',
			),
		),
	),
	array(
		'control',
		'background_hover_heading',
		array(
			'label'     => __( 'Background hover heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'skin' => 'cover' ),
		),
	),
	array(
		'control',
		'transformation',
		array(
			'label'        => __( 'Transformation', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				''           => __( 'Default', 'openbuilder' ),
				'zoom-in'    => __( 'Zoom in', 'openbuilder' ),
				'zoom-out'   => __( 'Zoom out', 'openbuilder' ),
				'move-left'  => __( 'Move left', 'openbuilder' ),
				'move-right' => __( 'Move right', 'openbuilder' ),
				'move-up'    => __( 'Move up', 'openbuilder' ),
				'move-down'  => __( 'Move down', 'openbuilder' ),
			),
			'default'      => 'zoom-in',
			'prefix_class' => 'elementor-bg-transform elementor-bg-transform-',
		),
	),
	array( 'tabs', 'bg_effects_tabs' ),
	array( 'tab', 'normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'overlay_color',
		array(
			'label'     => __( 'Overlay color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-cta:not(:hover) .elementor-cta__bg-overlay' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'     => 'bg_filters',
			'selector' => '{{WRAPPER}} .elementor-cta__bg',
		),
	),
	array(
		'control',
		'overlay_blend_mode',
		array(
			'label'     => __( 'Overlay blend mode', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}} .elementor-cta__bg-overlay' => 'mix-blend-mode: {{VALUE}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'overlay_color_hover',
		array(
			'label'     => __( 'Overlay color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-cta:hover .elementor-cta__bg-overlay' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'     => 'bg_filters_hover',
			'selector' => '{{WRAPPER}} .elementor-cta:hover .elementor-cta__bg',
		),
	),
	array(
		'control',
		'effect_duration',
		array(
			'label'       => __( 'Effect duration', 'openbuilder' ),
			'type'        => 'slider',
			'render_type' => 'template',
			'default'     => array( 'size' => 1500 ),
			'range'       => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors'   => array(
				'{{WRAPPER}} .elementor-cta .elementor-cta__bg, {{WRAPPER}} .elementor-cta .elementor-cta__bg-overlay' => 'transition-duration: {{SIZE}}ms',
			),
			'separator'   => 'before',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
);
