<?php
/**
 * Controls of the wc-archive-products widget, in registration order.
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
	array( 'section', 'section_content', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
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
		'rows',
		array(
			'label'       => __( 'Rows', 'openbuilder' ),
			'type'        => 'number',
			'default'     => 4,
			'render_type' => 'template',
			'range'       => array( 'px' => array( 'max' => 20 ) ),
		),
	),
	array(
		'control',
		'paginate',
		array(
			'label'     => __( 'Paginate', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'query_post_type!' => array( 'related_products', 'upsells', 'cross_sells' ) ),
		),
	),
	array(
		'control',
		'allow_order',
		array(
			'label'     => __( 'Allow order', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'paginate' => 'yes' ),
		),
	),
	array(
		'control',
		'wc_notice_frontpage',
		array(
			'content'    => __( 'Shop settings such as columns may not apply on the front page.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
			'condition'  => array(
				'paginate'    => 'yes',
				'allow_order' => 'yes',
			),
		),
	),
	array(
		'control',
		'show_result_count',
		array(
			'label'     => __( 'Show result count', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'paginate' => 'yes' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_query',
		array(
			'label' => __( 'Query', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'group',
		'query-group',
		array(
			'name'           => 'query',
			'post_type'      => 'product',
			'presets'        => array( 'include', 'exclude', 'order' ),
			'fields_options' => array(
				'post_type'        => array(
					'default' => 'product',
					'options' => array(
						'current_query'    => 'Current Query',
						'product'          => 'Latest Products',
						'sale'             => 'Sale',
						'featured'         => 'Featured',
						'by_id'            => 'Manual Selection',
						'related_products' => 'Related Products',
						'upsells'          => 'Upsells',
						'cross_sells'      => 'Cross-Sells',
					),
				),
				'orderby'          => array(
					'default' => 'date',
					'options' => array(
						'date'       => 'Date',
						'title'      => 'Title',
						'price'      => 'Price',
						'popularity' => 'Popularity',
						'rating'     => 'Rating',
						'rand'       => 'Random',
						'menu_order' => 'Menu Order',
					),
				),
				'exclude'          => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'include'          => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'avoid_duplicates' => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'date_after'       => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'date_before'      => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'exclude_authors'  => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'exclude_ids'      => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'exclude_term_ids' => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'include_authors'  => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'include_term_ids' => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'offset'           => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'query_exclude'    => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'query_include'    => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
				'select_date'      => array(
					'condition' => array( 'post_type!' => array( 'cross_sells', 'related_products', 'upsells' ) ),
				),
			),
			'exclude'        => array(
				'posts_per_page',
				'exclude_authors',
				'authors',
				'offset',
				'related_fallback',
				'related_ids',
				'query_id',
				'avoid_duplicates',
				'ignore_sticky_posts',
			),
		),
	),
	array(
		'control',
		'related_products_note',
		array(
			'content'    => __( 'Related products need a single product context, such as a single product template.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
			'condition'  => array( 'query_post_type' => 'related_products' ),
		),
	),
	array(
		'control',
		'upsells_products_note',
		array(
			'content'    => __( 'Upsells need a single product context, such as a single product template.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
			'condition'  => array( 'query_post_type' => 'upsells' ),
		),
	),
	array(
		'control',
		'cross_sells_products_note',
		array(
			'content'    => __( 'Cross-sells show products linked to the items in the cart; use this on a cart page.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
			'condition'  => array( 'query_post_type' => 'cross_sells' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_products_title',
		array(
			'label'      => __( 'Products title', 'openbuilder' ),
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'query_post_type',
						'operator' => '=',
						'value'    => 'related_products',
					),
					array(
						'name'     => 'query_post_type',
						'operator' => '=',
						'value'    => 'upsells',
					),
					array(
						'name'     => 'query_post_type',
						'operator' => '=',
						'value'    => 'cross_sells',
					),
				),
			),
		),
	),
	array(
		'control',
		'products_title_show',
		array(
			'label'        => __( 'Products title show', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'default'      => '',
			'return_value' => 'show',
			'prefix_class' => 'products-heading-',
		),
	),
	array(
		'control',
		'products_related_products_title_text',
		array(
			'label'       => __( 'Products related products title text', 'openbuilder' ),
			'type'        => 'text',
			'label_block' => true,
			'default'     => 'Related Products',
			'dynamic'     => array( 'active' => true ),
			'condition'   => array(
				'products_title_show!' => '',
				'query_post_type'      => 'related_products',
			),
		),
	),
	array(
		'control',
		'products_upsells_title_text',
		array(
			'label'       => __( 'Products upsells title text', 'openbuilder' ),
			'type'        => 'text',
			'label_block' => true,
			'default'     => 'You may also like...',
			'dynamic'     => array( 'active' => true ),
			'condition'   => array(
				'products_title_show!' => '',
				'query_post_type'      => 'upsells',
			),
		),
	),
	array(
		'control',
		'products_cross_sells_title_text',
		array(
			'label'       => __( 'Products cross sells title text', 'openbuilder' ),
			'type'        => 'text',
			'label_block' => true,
			'default'     => 'You may be interested in...',
			'dynamic'     => array( 'active' => true ),
			'condition'   => array(
				'products_title_show!' => '',
				'query_post_type'      => 'cross_sells',
			),
		),
	),
	array(
		'responsive',
		'products_title_alignment',
		array(
			'label'     => __( 'Products title alignment', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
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
			'selectors' => array( '{{WRAPPER}}' => '--products-title-alignment: {{VALUE}};' ),
			'condition' => array( 'products_title_show!' => '' ),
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
		'responsive',
		'column_gap',
		array(
			'label'          => __( 'Column gap', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', 'em', 'rem', 'custom' ),
			'default'        => array( 'size' => 20 ),
			'tablet_default' => array( 'size' => 20 ),
			'mobile_default' => array( 'size' => 20 ),
			'range'          => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'      => array(
				'{{WRAPPER}}.elementor-wc-products  ul.products' => 'grid-column-gap: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'row_gap',
		array(
			'label'          => __( 'Row gap', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', 'em', 'rem', 'custom' ),
			'default'        => array( 'size' => 40 ),
			'tablet_default' => array( 'size' => 40 ),
			'mobile_default' => array( 'size' => 40 ),
			'range'          => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'      => array(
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
			'selectors'    => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product' => 'text-align: {{VALUE}}',
			),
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
			'selector' => '{{WRAPPER}}.elementor-wc-products .attachment-woocommerce_thumbnail',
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
				'{{WRAPPER}}.elementor-wc-products .attachment-woocommerce_thumbnail' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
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
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products .attachment-woocommerce_thumbnail' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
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
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .woocommerce-loop-product__title' => 'color: {{VALUE}}',
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .woocommerce-loop-category__title' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'title_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}}.elementor-wc-products ul.products li.product .woocommerce-loop-product__title, {{WRAPPER}}.elementor-wc-products ul.products li.product .woocommerce-loop-category__title',
		),
	),
	array(
		'responsive',
		'title_spacing',
		array(
			'label'      => __( 'Title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .woocommerce-loop-product__title' => 'margin-bottom: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .woocommerce-loop-category__title' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'heading_rating_style',
		array(
			'label'     => __( 'Heading rating', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'star_color',
		array(
			'label'     => __( 'Star color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .star-rating' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'empty_star_color',
		array(
			'label'     => __( 'Empty star color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .star-rating::before' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'star_size',
		array(
			'label'      => __( 'Star size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'unit' => 'em' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .star-rating' => 'font-size: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'rating_spacing',
		array(
			'label'      => __( 'Rating spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .star-rating' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'heading_price_style',
		array(
			'label'     => __( 'Heading price', 'openbuilder' ),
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
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .price' => 'color: {{VALUE}}',
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .price ins' => 'color: {{VALUE}}',
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .price ins .amount' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'price_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}}.elementor-wc-products ul.products li.product .price',
		),
	),
	array(
		'control',
		'heading_old_price_style',
		array(
			'label'     => __( 'Heading old price', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'old_price_color',
		array(
			'label'     => __( 'Old price color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .price del' => 'color: {{VALUE}}',
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .price del .amount' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'old_price_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}}.elementor-wc-products ul.products li.product .price del ',
		),
	),
	array(
		'control',
		'heading_button_style',
		array(
			'label'     => __( 'Heading button', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'tabs_button_style' ),
	array( 'tab', 'tab_button_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'button_background_color',
		array(
			'label'     => __( 'Button background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button' => 'background-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'button_border_color',
		array(
			'label'     => __( 'Button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button' => 'border-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'button_typography',
			'global'   => array( 'default' => 'globals/typography?id=accent' ),
			'selector' => '{{WRAPPER}}.elementor-wc-products ul.products li.product .button',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tab_button_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'button_hover_color',
		array(
			'label'     => __( 'Button hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button:hover' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'button_hover_background_color',
		array(
			'label'     => __( 'Button hover background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button:hover' => 'background-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'button_hover_border_color',
		array(
			'label'     => __( 'Button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button:hover' => 'border-color: {{VALUE}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'button_border',
			'exclude'   => array( 'color' ),
			'selector'  => '{{WRAPPER}}.elementor-wc-products ul.products li.product .button',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'button_border_radius',
		array(
			'label'      => __( 'Button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'button_text_padding',
		array(
			'label'      => __( 'Button text padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'button_spacing',
		array(
			'label'      => __( 'Button spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product .button' => 'margin-top: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'automatically_align_buttons',
		array(
			'label'       => __( 'Automatically align buttons', 'openbuilder' ),
			'label_on'    => __( 'Yes', 'openbuilder' ),
			'label_off'   => __( 'No', 'openbuilder' ),
			'type'        => 'switcher',
			'default'     => '',
			'selectors'   => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product' => '--button-align-display: flex; --button-align-direction: column; --button-align-justify: space-between;',
			),
			'render_type' => 'template',
		),
	),
	array(
		'control',
		'heading_view_cart_style',
		array(
			'label'     => __( 'Heading view cart', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'view_cart_color',
		array(
			'label'     => __( 'View cart color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}.elementor-wc-products .added_to_cart' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'view_cart_typography',
			'global'   => array( 'default' => 'globals/typography?id=accent' ),
			'selector' => '{{WRAPPER}}.elementor-wc-products .added_to_cart',
		),
	),
	array(
		'responsive',
		'view_cart_spacing',
		array(
			'label'      => __( 'View cart spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products .added_to_cart' => 'margin-inline-start: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_design_box',
		array(
			'label' => __( 'Design box', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'box_border_width',
		array(
			'label'      => __( 'Box border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product' => 'border-style: solid; border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'box_border_radius',
		array(
			'label'      => __( 'Box border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'box_padding',
		array(
			'label'      => __( 'Box padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px' => array(
					'min' => 0,
					'max' => 50,
				),
			),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array( 'tabs', 'box_style_tabs' ),
	array( 'tab', 'classic_style_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}}.elementor-wc-products ul.products li.product',
		),
	),
	array(
		'control',
		'box_bg_color',
		array(
			'label'     => __( 'Box background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'box_border_color',
		array(
			'label'     => __( 'Box border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product' => 'border-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'classic_style_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_shadow_hover',
			'selector' => '{{WRAPPER}}.elementor-wc-products ul.products li.product:hover',
		),
	),
	array(
		'control',
		'box_bg_color_hover',
		array(
			'label'     => __( 'Box background color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product:hover' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'box_border_color_hover',
		array(
			'label'     => __( 'Box border color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product:hover' => 'border-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_pagination_style',
		array(
			'label'     => __( 'Pagination', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'paginate' => 'yes' ),
		),
	),
	array(
		'control',
		'pagination_spacing',
		array(
			'label'      => __( 'Pagination spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} nav.woocommerce-pagination' => 'margin-top: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'show_pagination_border',
		array(
			'label'        => __( 'Show pagination border', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'default'      => 'yes',
			'return_value' => 'yes',
			'prefix_class' => 'elementor-show-pagination-border-',
		),
	),
	array(
		'control',
		'pagination_border_color',
		array(
			'label'     => __( 'Pagination border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} nav.woocommerce-pagination ul'    => 'border-color: {{VALUE}}',
				'{{WRAPPER}} nav.woocommerce-pagination ul li' => 'border-right-color: {{VALUE}}; border-left-color: {{VALUE}}',
			),
			'condition' => array( 'show_pagination_border' => 'yes' ),
		),
	),
	array(
		'control',
		'pagination_padding',
		array(
			'label'      => __( 'Pagination padding', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} nav.woocommerce-pagination ul li a, {{WRAPPER}} nav.woocommerce-pagination ul li span' => 'padding: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'pagination_typography',
			'selector' => '{{WRAPPER}} nav.woocommerce-pagination',
		),
	),
	array( 'tabs', 'pagination_style_tabs' ),
	array( 'tab', 'pagination_style_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'pagination_link_color',
		array(
			'label'     => __( 'Pagination link color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} nav.woocommerce-pagination ul li a' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'pagination_link_bg_color',
		array(
			'label'     => __( 'Pagination link background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} nav.woocommerce-pagination ul li a' => 'background-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'pagination_style_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'pagination_link_color_hover',
		array(
			'label'     => __( 'Pagination link color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} nav.woocommerce-pagination ul li a:hover' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'pagination_link_bg_color_hover',
		array(
			'label'     => __( 'Pagination link background color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} nav.woocommerce-pagination ul li a:hover' => 'background-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'pagination_style_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'pagination_link_color_active',
		array(
			'label'     => __( 'Pagination link color active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} nav.woocommerce-pagination ul li span.current' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'pagination_link_bg_color_active',
		array(
			'label'     => __( 'Pagination link background color active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} nav.woocommerce-pagination ul li span.current' => 'background-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'sale_flash_style',
		array(
			'label' => __( 'Sale flash', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'show_onsale_flash',
		array(
			'label'        => __( 'Show onsale flash', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'separator'    => 'before',
			'default'      => 'yes',
			'return_value' => 'yes',
			'selectors'    => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => 'display: block',
			),
		),
	),
	array(
		'control',
		'onsale_text_color',
		array(
			'label'     => __( 'Onsale text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => 'color: {{VALUE}}',
			),
			'condition' => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array(
		'control',
		'onsale_text_background_color',
		array(
			'label'     => __( 'Onsale text background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => 'background-color: {{VALUE}}',
			),
			'condition' => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'onsale_typography',
			'selector'  => '{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale',
			'condition' => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array(
		'control',
		'onsale_border_radius',
		array(
			'label'      => __( 'Onsale border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
			'condition'  => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array(
		'control',
		'onsale_width',
		array(
			'label'      => __( 'Onsale width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => 'min-width: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array(
		'control',
		'onsale_height',
		array(
			'label'      => __( 'Onsale height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => 'min-height: {{SIZE}}{{UNIT}}; line-height: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array(
		'control',
		'onsale_horizontal_position',
		array(
			'label'                => __( 'Onsale horizontal position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'left'  => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'right' => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'selectors'            => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => '{{VALUE}}',
			),
			'selectors_dictionary' => array(
				'left'  => 'right: auto; left: 0',
				'right' => 'left: auto; right: 0',
			),
			'condition'            => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array(
		'control',
		'onsale_distance',
		array(
			'label'      => __( 'Onsale distance', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -20,
					'max' => 20,
				),
				'em'  => array(
					'min' => -2,
					'max' => 2,
				),
				'rem' => array(
					'min' => -2,
					'max' => 2,
				),
			),
			'selectors'  => array(
				'{{WRAPPER}}.elementor-wc-products ul.products li.product span.onsale' => 'margin: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'show_onsale_flash' => 'yes' ),
		),
	),
	array( 'end_section' ),
	array( 'injection_start', array( 'of' => 'section_design_box' ) ),
	array(
		'section',
		'products_title_style',
		array(
			'label'      => __( 'Products title', 'openbuilder' ),
			'tab'        => 'style',
			'condition'  => array( 'products_title_show!' => '' ),
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'query_post_type',
						'operator' => '=',
						'value'    => 'related_products',
					),
					array(
						'name'     => 'query_post_type',
						'operator' => '=',
						'value'    => 'upsells',
					),
					array(
						'name'     => 'query_post_type',
						'operator' => '=',
						'value'    => 'cross_sells',
					),
				),
			),
		),
	),
	array(
		'control',
		'products_title_color',
		array(
			'label'     => __( 'Products title color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array( '{{WRAPPER}}' => '--products-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'products_title_typography',
			'selector' => '{{WRAPPER}}.products-heading-show .related-products > h2, {{WRAPPER}}.products-heading-show .upsells > h2, {{WRAPPER}}.products-heading-show .cross-sells > h2',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
		),
	),
	array(
		'responsive',
		'products_title_spacing',
		array(
			'label'      => __( 'Products title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--products-title-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array( 'injection_end' ),
	array( 'remove_responsive', 'columns' ),
	array( 'remove_responsive', 'rows' ),
	array( 'remove', 'orderby' ),
	array( 'remove', 'order' ),
	array( 'update', 'products_class', array( 'prefix_class' => 'elementor-products-grid elementor-' ) ),
	array(
		'update',
		'paginate',
		array(
			'type'    => 'hidden',
			'default' => 'yes',
		),
	),
	array( 'update', 'allow_order', array( 'default' => 'yes' ) ),
	array( 'injection_start', array( 'of' => 'paginate' ) ),
	array(
		'control',
		'wc_notice_wc_not_supported',
		array(
			'content'    => __( 'Your theme may not declare shop support; some features can look different.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'warning',
		),
	),
	array(
		'control',
		'wc_notice_use_customizer',
		array(
			'content'    => __( 'Product image sizes come from the theme customizer settings.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
		),
	),
	array(
		'control',
		'wc_notice_wrong_data',
		array(
			'content'    => __( 'Shop data looks incomplete; check your store settings.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
		),
	),
	array( 'injection_end' ),
	array( 'update', 'show_result_count', array( 'default' => 'yes' ) ),
	array( 'update', 'section_query', array( 'type' => 'hidden' ) ),
	array( 'update', 'query_post_type', array( 'default' => 'current_query' ) ),
	array( 'section', 'section_advanced', array( 'label' => __( 'Advanced', 'openbuilder' ) ) ),
	array(
		'control',
		'nothing_found_message',
		array(
			'label'   => __( 'Nothing found message', 'openbuilder' ),
			'type'    => 'textarea',
			'default' => 'It seems we can’t find what you’re looking for.',
			'dynamic' => array( 'active' => true ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_nothing_found_style',
		array(
			'label'     => __( 'Nothing found', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'nothing_found_message!' => '' ),
		),
	),
	array(
		'control',
		'nothing_found_color',
		array(
			'label'     => __( 'Nothing found color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'selectors' => array( '{{WRAPPER}} .elementor-products-nothing-found' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'nothing_found_typography',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
			'selector' => '{{WRAPPER}} .elementor-products-nothing-found',
		),
	),
	array( 'end_section' ),
);
