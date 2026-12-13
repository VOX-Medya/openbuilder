<?php
/**
 * Controls of the woocommerce-product-rating widget, in registration order.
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
		'section_product_rating_style',
		array(
			'label' => __( 'Product rating', 'openbuilder' ),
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
		'star_color',
		array(
			'label'     => __( 'Star color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .star-rating' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'empty_star_color',
		array(
			'label'     => __( 'Empty star color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .star-rating::before' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'link_color',
		array(
			'label'     => __( 'Link color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .woocommerce-review-link' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'text_typography',
			'selector' => '.woocommerce {{WRAPPER}} .woocommerce-review-link',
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
			'selectors'  => array( '.woocommerce {{WRAPPER}} .star-rating' => 'font-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'space_between',
		array(
			'label'      => __( 'Space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'unit' => 'em' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'.woocommerce:not(.rtl) {{WRAPPER}} .star-rating' => 'margin-right: {{SIZE}}{{UNIT}}',
				'.woocommerce.rtl {{WRAPPER}} .star-rating' => 'margin-left: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'alignment',
		array(
			'label'        => __( 'Alignment', 'openbuilder' ),
			'type'         => 'choose',
			'options'      => array(
				'left'    => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'right'   => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'prefix_class' => 'elementor-product-rating--align-',
		),
	),
	array( 'end_section' ),
);
