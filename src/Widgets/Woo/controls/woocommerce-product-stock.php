<?php
/**
 * Controls of the woocommerce-product-stock widget, in registration order.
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
		'section_product_stock_style',
		array(
			'label' => __( 'Product stock', 'openbuilder' ),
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
		'text_color',
		array(
			'label'     => __( 'Text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .stock' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'text_typography',
			'selector' => '.woocommerce {{WRAPPER}} .stock',
		),
	),
	array( 'end_section' ),
);
