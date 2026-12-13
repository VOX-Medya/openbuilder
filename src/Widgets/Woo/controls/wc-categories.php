<?php
/**
 * Controls of the wc-categories widget, in registration order.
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
		'section_layout',
		array(
			'label' => __( 'Layout', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'responsive',
		'columns',
		array(
			'label'               => __( 'Columns', 'openbuilder' ),
			'type'                => 'number',
			'prefix_class'        => 'elementor-grid%s-',
			'min'                 => 1,
			'max'                 => 12,
			'tablet_default'      => '3',
			'mobile_default'      => '2',
			'required'            => true,
			'device_args'         => array(
				'mobile'       => array( 'required' => false ),
				'mobile_extra' => array( 'required' => false ),
				'tablet'       => array( 'required' => false ),
				'tablet_extra' => array( 'required' => false ),
				'laptop'       => array( 'required' => false ),
				'widescreen'   => array( 'required' => false ),
			),
			'min_affected_device' => array(
				'desktop' => 'tablet',
				'tablet'  => 'tablet',
			),
			'desktop_default'     => 4,
		),
	),
	array(
		'control',
		'number',
		array(
			'label'   => __( 'Number', 'openbuilder' ),
			'type'    => 'number',
			'default' => '4',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_filter',
		array(
			'label' => __( 'Filter', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'control',
		'source',
		array(
			'label'       => __( 'Source', 'openbuilder' ),
			'type'        => 'select',
			'options'     => array(
				''                      => __( 'Default', 'openbuilder' ),
				'by_id'                 => __( 'By id', 'openbuilder' ),
				'by_parent'             => __( 'By parent', 'openbuilder' ),
				'current_subcategories' => __( 'Current subcategories', 'openbuilder' ),
			),
			'label_block' => true,
		),
	),
	array(
		'control',
		'categories',
		array(
			'label'       => __( 'Categories', 'openbuilder' ),
			'type'        => 'select2',
			'options'     => array(
				15 => __( '15', 'openbuilder' ),
				13 => __( '13', 'openbuilder' ),
				14 => __( '14', 'openbuilder' ),
			),
			'default'     => array(),
			'label_block' => true,
			'multiple'    => true,
			'condition'   => array( 'source' => 'by_id' ),
		),
	),
	array(
		'control',
		'parent',
		array(
			'label'     => __( 'Parent', 'openbuilder' ),
			'type'      => 'select',
			'default'   => '0',
			'options'   => array(
				0  => __( '0', 'openbuilder' ),
				15 => __( '15', 'openbuilder' ),
				13 => __( '13', 'openbuilder' ),
				14 => __( '14', 'openbuilder' ),
			),
			'condition' => array( 'source' => 'by_parent' ),
		),
	),
	array(
		'control',
		'hide_empty',
		array(
			'label'     => __( 'Hide empty', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
		),
	),
	array(
		'control',
		'orderby',
		array(
			'label'   => __( 'Orderby', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'name',
			'options' => array(
				'name'        => __( 'Name', 'openbuilder' ),
				'slug'        => __( 'Slug', 'openbuilder' ),
				'description' => __( 'Description', 'openbuilder' ),
				'count'       => __( 'Count', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'order',
		array(
			'label'   => __( 'Order', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'desc',
			'options' => array(
				'asc'  => __( 'Asc', 'openbuilder' ),
				'desc' => __( 'Desc', 'openbuilder' ),
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_products_style',
		array(
			'label' => __( 'Products', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'wc_style_warning',
		array(
			'content'    => __( 'Your theme and other plugins can change how this widget looks. If it looks wrong, try a basic theme to compare.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
		),
	),
	array(
		'control',
		'products_class',
		array(
			'type'         => 'hidden',
			'default'      => 'wc-products',
			'prefix_class' => 'elementor-products-grid elementor-',
		),
	),
	array(
		'control',
		'column_gap',
		array(
			'label'      => __( 'Column gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 20 ),
			'range'      => array( 'px' => array( 'max' => 100 ) ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products  ul.products' => 'grid-column-gap: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'row_gap',
		array(
			'label'      => __( 'Row gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 40 ),
			'range'      => array( 'px' => array( 'max' => 100 ) ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products  ul.products' => 'grid-row-gap: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'        => __( 'Align', 'openbuilder' ),
			'type'         => 'choose',
			'options'      => array(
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
			'prefix_class' => 'elementor-product-loop-item--align-',
			'selectors'    => array( '{{WRAPPER}} .product' => 'text-align: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'heading_image_style',
		array(
			'label'     => __( 'Heading image', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'image_border',
			'selector' => '{{WRAPPER}} a > img',
		),
	),
	array(
		'responsive',
		'image_border_radius',
		array(
			'label'      => __( 'Image border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} a > img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'image_spacing',
		array(
			'label'      => __( 'Image spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} a > img' => 'margin-bottom: {{SIZE}}{{UNIT}}' ),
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
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array(
				'{{WRAPPER}} .woocommerce .woocommerce-loop-category__title' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'title_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .woocommerce .woocommerce-loop-category__title',
		),
	),
	array(
		'control',
		'heading_count_style',
		array(
			'label'     => __( 'Heading count', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'count_color',
		array(
			'label'     => __( 'Count color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .woocommerce-loop-category__title .count' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'count_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .woocommerce-loop-category__title .count',
		),
	),
	array( 'end_section' ),
);
