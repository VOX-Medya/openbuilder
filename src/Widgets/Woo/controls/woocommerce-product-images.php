<?php
/**
 * Controls of the woocommerce-product-images widget, in registration order.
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
		'section_product_gallery_style',
		array(
			'label' => __( 'Product gallery', 'openbuilder' ),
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
		'sale_flash',
		array(
			'label'        => __( 'Sale flash', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'render_type'  => 'template',
			'return_value' => 'yes',
			'default'      => 'yes',
			'prefix_class' => '',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'      => 'image_border',
			'selector'  => '.woocommerce {{WRAPPER}} .woocommerce-product-gallery__trigger + .woocommerce-product-gallery__wrapper,
				.woocommerce {{WRAPPER}} .flex-viewport, .woocommerce {{WRAPPER}} .flex-control-thumbs img',
			'separator' => 'before',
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
				'.woocommerce {{WRAPPER}} .woocommerce-product-gallery__trigger + .woocommerce-product-gallery__wrapper,
					.woocommerce {{WRAPPER}} .flex-viewport' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'spacing',
		array(
			'label'      => __( 'Spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} .flex-viewport:not(:last-child)' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'heading_thumbs_style',
		array(
			'label'     => __( 'Heading thumbs', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'thumbs_border',
			'selector' => '.woocommerce {{WRAPPER}} .flex-control-thumbs img',
		),
	),
	array(
		'responsive',
		'thumbs_border_radius',
		array(
			'label'      => __( 'Thumbs border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} .flex-control-thumbs img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'spacing_thumbs',
		array(
			'label'      => __( 'Spacing thumbs', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} .flex-control-thumbs li' => 'padding-right: calc({{SIZE}}{{UNIT}} / 2); padding-left: calc({{SIZE}}{{UNIT}} / 2); padding-bottom: {{SIZE}}{{UNIT}}',
				'.woocommerce {{WRAPPER}} .flex-control-thumbs' => 'margin-right: calc(-{{SIZE}}{{UNIT}} / 2); margin-left: calc(-{{SIZE}}{{UNIT}} / 2)',
			),
		),
	),
	array( 'end_section' ),
);
