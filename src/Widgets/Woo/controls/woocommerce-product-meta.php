<?php
/**
 * Controls of the woocommerce-product-meta widget, in registration order.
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
		'section_product_meta_style',
		array(
			'label' => __( 'Product meta', 'openbuilder' ),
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
		'view',
		array(
			'label'        => __( 'View', 'openbuilder' ),
			'type'         => 'select',
			'default'      => 'inline',
			'options'      => array(
				'table'   => __( 'Table', 'openbuilder' ),
				'stacked' => __( 'Stacked', 'openbuilder' ),
				'inline'  => __( 'Inline', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-woo-meta--view-',
		),
	),
	array(
		'responsive',
		'space_between',
		array(
			'label'      => __( 'Space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}:not(.elementor-woo-meta--view-inline) .product_meta .detail-container:not(:last-child)' => 'padding-bottom: calc({{SIZE}}{{UNIT}}/2)',
				'{{WRAPPER}}:not(.elementor-woo-meta--view-inline) .product_meta .detail-container:not(:first-child)' => 'margin-top: calc({{SIZE}}{{UNIT}}/2)',
				'{{WRAPPER}}.elementor-woo-meta--view-inline .product_meta .detail-container' => 'margin-right: calc({{SIZE}}{{UNIT}}/2); margin-left: calc({{SIZE}}{{UNIT}}/2)',
				'{{WRAPPER}}.elementor-woo-meta--view-inline .product_meta' => 'margin-right: calc(-{{SIZE}}{{UNIT}}/2); margin-left: calc(-{{SIZE}}{{UNIT}}/2)',
				'body:not(.rtl) {{WRAPPER}}.elementor-woo-meta--view-inline .detail-container:after' => 'right: calc( (-{{SIZE}}{{UNIT}}/2) + (-{{divider_weight.SIZE}}px/2) )',
				'body:not.rtl {{WRAPPER}}.elementor-woo-meta--view-inline .detail-container:after' => 'left: calc( (-{{SIZE}}{{UNIT}}/2) - ({{divider_weight.SIZE}}px/2) )',
			),
		),
	),
	array(
		'control',
		'divider',
		array(
			'label'        => __( 'Divider', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'selectors'    => array(
				'{{WRAPPER}} .product_meta .detail-container:not(:last-child):after' => 'content: ""',
			),
			'return_value' => 'yes',
			'separator'    => 'before',
		),
	),
	array(
		'control',
		'divider_style',
		array(
			'label'     => __( 'Divider style', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
			),
			'default'   => 'solid',
			'condition' => array( 'divider' => 'yes' ),
			'selectors' => array(
				'{{WRAPPER}}:not(.elementor-woo-meta--view-inline) .product_meta .detail-container:not(:last-child):after' => 'border-top-style: {{VALUE}}',
				'{{WRAPPER}}.elementor-woo-meta--view-inline .product_meta .detail-container:not(:last-child):after' => 'border-left-style: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'divider_weight',
		array(
			'label'      => __( 'Divider weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 1 ),
			'range'      => array(
				'px'  => array(
					'min' => 1,
					'max' => 20,
				),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'condition'  => array( 'divider' => 'yes' ),
			'selectors'  => array(
				'{{WRAPPER}}:not(.elementor-woo-meta--view-inline) .product_meta .detail-container:not(:last-child):after' => 'border-top-width: {{SIZE}}{{UNIT}}; margin-bottom: calc(-{{SIZE}}{{UNIT}}/2)',
				'{{WRAPPER}}.elementor-woo-meta--view-inline .product_meta .detail-container:not(:last-child):after' => 'border-left-width: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'divider_width',
		array(
			'label'      => __( 'Divider width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array( 'unit' => '%' ),
			'condition'  => array(
				'divider' => 'yes',
				'view!'   => 'inline',
			),
			'selectors'  => array(
				'{{WRAPPER}} .product_meta .detail-container:not(:last-child):after' => 'width: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'divider_height',
		array(
			'label'      => __( 'Divider height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vh', 'custom' ),
			'default'    => array( 'unit' => '%' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'condition'  => array(
				'divider' => 'yes',
				'view'    => 'inline',
			),
			'selectors'  => array(
				'{{WRAPPER}} .product_meta .detail-container:not(:last-child):after' => 'height: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'divider_color',
		array(
			'label'     => __( 'Divider color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '#ddd',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'condition' => array( 'divider' => 'yes' ),
			'selectors' => array(
				'{{WRAPPER}} .product_meta .detail-container:not(:last-child):after' => 'border-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'heading_text_style',
		array(
			'label'     => __( 'Heading text', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'text_typography',
			'selector' => '{{WRAPPER}}',
		),
	),
	array(
		'control',
		'text_color',
		array(
			'label'     => __( 'Text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'heading_link_style',
		array(
			'label'     => __( 'Heading link', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'link_typography',
			'selector' => '{{WRAPPER}} a',
		),
	),
	array(
		'control',
		'link_color',
		array(
			'label'     => __( 'Link color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} a' => 'color: {{VALUE}}' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_product_meta_captions',
		array(
			'label' => __( 'Product meta captions', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_category_caption',
		array(
			'label' => __( 'Heading category caption', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'category_caption_single',
		array(
			'label'   => __( 'Category caption single', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'category_caption_plural',
		array(
			'label'   => __( 'Category caption plural', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'heading_tag_caption',
		array(
			'label'     => __( 'Heading tag caption', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'tag_caption_single',
		array(
			'label'   => __( 'Tag caption single', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'tag_caption_plural',
		array(
			'label'   => __( 'Tag caption plural', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'heading_sku_caption',
		array(
			'label'     => __( 'Heading sku caption', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'sku_caption',
		array(
			'label'   => __( 'Sku caption', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'sku_missing_caption',
		array(
			'label'   => __( 'Sku missing caption', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
		),
	),
	array( 'end_section' ),
);
