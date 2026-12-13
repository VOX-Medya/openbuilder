<?php
/**
 * Controls of the wc-elements widget, in registration order.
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
	array( 'section', 'section_product', array( 'label' => __( 'Product', 'openbuilder' ) ) ),
	array(
		'control',
		'element',
		array(
			'label'   => __( 'Element', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				''                           => __( 'Default', 'openbuilder' ),
				'woocommerce_cart'           => __( 'Woocommerce cart', 'openbuilder' ),
				'product_page'               => __( 'Product page', 'openbuilder' ),
				'woocommerce_checkout'       => __( 'Woocommerce checkout', 'openbuilder' ),
				'woocommerce_order_tracking' => __( 'Woocommerce order tracking', 'openbuilder' ),
				'woocommerce_my_account'     => __( 'Woocommerce my account', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'product_id',
		array(
			'label'        => __( 'Product id', 'openbuilder' ),
			'type'         => 'query',
			'options'      => array(),
			'label_block'  => true,
			'autocomplete' => array(
				'object' => 'post',
				'query'  => array( 'post_type' => array( 'product' ) ),
			),
			'condition'    => array( 'element' => array( 'product_page' ) ),
		),
	),
	array( 'end_section' ),
);
