<?php
/**
 * Controls of the Price List widget, in registration order.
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
		'section_list',
		array(
			'label' => __( 'List', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'control',
		'price_list',
		array(
			'label'       => __( 'Price list', 'openbuilder' ),
			'type'        => 'repeater',
			'fields'      => array(
				'__ops' => array(
					array(
						'control',
						'price',
						array(
							'label'   => __( 'Price', 'openbuilder' ),
							'type'    => 'text',
							'dynamic' => array( 'active' => true ),
							'default' => '',
						),
					),
					array(
						'control',
						'title',
						array(
							'label'       => __( 'Title', 'openbuilder' ),
							'type'        => 'text',
							'default'     => '',
							'label_block' => 'true',
							'dynamic'     => array( 'active' => true ),
						),
					),
					array(
						'control',
						'item_description',
						array(
							'label'   => __( 'Item description', 'openbuilder' ),
							'type'    => 'textarea',
							'default' => '',
							'dynamic' => array( 'active' => true ),
						),
					),
					array(
						'control',
						'image',
						array(
							'label'   => __( 'Image', 'openbuilder' ),
							'type'    => 'media',
							'default' => array(
								'url'  => '',
								'id'   => '',
								'size' => '',
							),
							'dynamic' => array( 'active' => true ),
						),
					),
					array(
						'control',
						'link',
						array(
							'label'   => __( 'Link', 'openbuilder' ),
							'type'    => 'url',
							'default' => array(
								'url'               => '#',
								'is_external'       => '',
								'nofollow'          => '',
								'custom_attributes' => '',
							),
							'dynamic' => array( 'active' => true ),
						),
					),
				),
			),
			'default'     => array(
				array(
					'title'            => 'First item on the list',
					'item_description' => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
					'price'            => '$20',
					'link'             => array( 'url' => '#' ),
				),
				array(
					'title'            => 'Second item on the list',
					'item_description' => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
					'price'            => '$9',
					'link'             => array( 'url' => '#' ),
				),
				array(
					'title'            => 'Third item on the list',
					'item_description' => 'Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
					'price'            => '$32',
					'link'             => array( 'url' => '#' ),
				),
			),
			'title_field' => '{{{ title }}}',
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
				'p'    => __( 'P', 'openbuilder' ),
			),
			'default'   => 'span',
			'separator' => 'before',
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
			'default' => 'p',
		),
	),
	array(
		'group',
		'image-size',
		array(
			'name'    => 'image_size',
			'default' => 'thumbnail',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_list_style',
		array(
			'label' => __( 'List', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'vertical_align',
		array(
			'label'                => __( 'Vertical align', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'top'    => array(
					'title' => __( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'bottom' => array(
					'title' => __( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'selectors'            => array( '{{WRAPPER}} .elementor-price-list-item' => 'align-items: {{VALUE}};' ),
			'selectors_dictionary' => array(
				'top'    => 'flex-start',
				'bottom' => 'flex-end',
			),
			'default'              => 'top',
		),
	),
	array(
		'responsive',
		'row_gap',
		array(
			'label'      => __( 'Row gap', 'openbuilder' ),
			'type'       => 'slider',
			'separator'  => 'before',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-list li:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}};',
			),
			'default'    => array( 'size' => 20 ),
		),
	),
	array(
		'responsive',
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
			'selectors'  => array(
				'body.rtl {{WRAPPER}} .elementor-price-list-image' => 'padding-left: calc({{SIZE}}{{UNIT}}/2);',
				'body.rtl {{WRAPPER}} .elementor-price-list-image + .elementor-price-list-text' => 'padding-right: calc({{SIZE}}{{UNIT}}/2);',
				'body:not(.rtl) {{WRAPPER}} .elementor-price-list-image' => 'padding-right: calc({{SIZE}}{{UNIT}}/2);',
				'body:not(.rtl) {{WRAPPER}} .elementor-price-list-image + .elementor-price-list-text' => 'padding-left: calc({{SIZE}}{{UNIT}}/2);',
			),
			'default'    => array( 'size' => 20 ),
		),
	),
	array(
		'responsive',
		'content_spacing',
		array(
			'label'      => __( 'Content spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-price-list-header' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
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
		'heading__title',
		array(
			'label' => __( 'Heading title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'heading_color',
		array(
			'label'     => __( 'Heading color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-price-list-header' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'heading_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-price-list-header',
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'text_stroke',
			'selector' => '{{WRAPPER}} .elementor-price-list-header',
		),
	),
	array(
		'control',
		'price_title',
		array(
			'label'     => __( 'Price title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'price_color',
		array(
			'label'     => __( 'Price color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-price-list-price' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'price_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-price-list-price',
		),
	),
	array(
		'control',
		'heading_item_description',
		array(
			'label'     => __( 'Heading item description', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'description_color',
		array(
			'label'     => __( 'Description color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'selectors' => array( '{{WRAPPER}} .elementor-price-list-description' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'description_typography',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
			'selector' => '{{WRAPPER}} .elementor-price-list-description',
		),
	),
	array(
		'control',
		'heading_separator',
		array(
			'label'     => __( 'Heading separator', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'separator_style',
		array(
			'label'       => __( 'Separator style', 'openbuilder' ),
			'type'        => 'select',
			'options'     => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
			),
			'default'     => 'dotted',
			'render_type' => 'template',
			'selectors'   => array(
				'{{WRAPPER}} .elementor-price-list-separator' => 'border-bottom-style: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'separator_weight',
		array(
			'label'      => __( 'Separator weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 10 ),
				'em'  => array( 'max' => 1 ),
				'rem' => array( 'max' => 1 ),
			),
			'condition'  => array( 'separator_style!' => 'none' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-list-separator' => 'border-bottom-width: {{SIZE}}{{UNIT}}',
			),
			'default'    => array( 'size' => 2 ),
		),
	),
	array(
		'control',
		'separator_color',
		array(
			'label'     => __( 'Separator color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-list-separator' => 'border-bottom-color: {{VALUE}};',
			),
			'condition' => array( 'separator_style!' => 'none' ),
		),
	),
	array(
		'control',
		'separator_spacing',
		array(
			'label'      => __( 'Separator spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 40 ),
				'em'  => array( 'max' => 4 ),
				'rem' => array( 'max' => 4 ),
			),
			'condition'  => array( 'separator_style!' => 'none' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-list-separator' => 'margin-left: {{SIZE}}{{UNIT}}; margin-right: {{SIZE}}{{UNIT}};',
			),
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
		'border_radius',
		array(
			'label'      => __( 'Border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-list-image img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
);
