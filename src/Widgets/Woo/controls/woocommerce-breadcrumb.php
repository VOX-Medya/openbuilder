<?php
/**
 * Controls of the woocommerce-breadcrumb widget, in registration order.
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
		'text_color',
		array(
			'label'     => __( 'Text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .woocommerce-breadcrumb' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'link_color',
		array(
			'label'     => __( 'Link color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .woocommerce-breadcrumb > a' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'text_typography',
			'selector' => '{{WRAPPER}} .woocommerce-breadcrumb',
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
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => 'start',
				'right' => 'end',
			),
			'selectors'            => array( '{{WRAPPER}} .woocommerce-breadcrumb' => 'text-align: {{VALUE}}' ),
		),
	),
	array( 'end_section' ),
);
