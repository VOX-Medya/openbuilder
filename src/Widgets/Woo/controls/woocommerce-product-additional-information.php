<?php
/**
 * Controls of the woocommerce-product-additional-information widget, in registration order.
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
		'section_additional_info_style',
		array(
			'label' => __( 'Additional info', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'show_heading',
		array(
			'label'        => __( 'Show heading', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'render_type'  => 'ui',
			'return_value' => 'yes',
			'default'      => 'yes',
			'prefix_class' => 'elementor-show-heading-',
		),
	),
	array(
		'control',
		'heading_color',
		array(
			'label'     => __( 'Heading color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} h2' => 'color: {{VALUE}}' ),
			'condition' => array( 'show_heading!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'heading_typography',
			'selector'  => '.woocommerce {{WRAPPER}} h2',
			'condition' => array( 'show_heading!' => '' ),
		),
	),
	array(
		'control',
		'content_color',
		array(
			'label'     => __( 'Content color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .shop_attributes' => 'color: {{VALUE}}' ),
			'separator' => 'before',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'content_typography',
			'selector' => '.woocommerce {{WRAPPER}} .shop_attributes',
		),
	),
	array( 'end_section' ),
);
