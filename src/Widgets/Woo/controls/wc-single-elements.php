<?php
/**
 * Controls of the wc-single-elements widget, in registration order.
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
				''                                     => __( 'Default', 'openbuilder' ),
				'woocommerce_output_product_data_tabs' => __( 'Woocommerce output product data tabs', 'openbuilder' ),
				'woocommerce_template_single_title'    => __( 'Woocommerce template single title', 'openbuilder' ),
				'woocommerce_template_single_rating'   => __( 'Woocommerce template single rating', 'openbuilder' ),
				'woocommerce_template_single_price'    => __( 'Woocommerce template single price', 'openbuilder' ),
				'woocommerce_template_single_excerpt'  => __( 'Woocommerce template single excerpt', 'openbuilder' ),
				'woocommerce_template_single_meta'     => __( 'Woocommerce template single meta', 'openbuilder' ),
				'woocommerce_template_single_sharing'  => __( 'Woocommerce template single sharing', 'openbuilder' ),
				'woocommerce_show_product_sale_flash'  => __( 'Woocommerce show product sale flash', 'openbuilder' ),
				'woocommerce_product_additional_information_tab' => __( 'Woocommerce product additional information tab', 'openbuilder' ),
				'woocommerce_upsell_display'           => __( 'Woocommerce upsell display', 'openbuilder' ),
				'wc_get_stock_html'                    => __( 'Wc get stock html', 'openbuilder' ),
			),
		),
	),
	array( 'end_section' ),
);
