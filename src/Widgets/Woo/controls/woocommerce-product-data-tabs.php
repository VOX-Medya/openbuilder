<?php
/**
 * Controls of the woocommerce-product-data-tabs widget, in registration order.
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
		'section_product_tabs_style',
		array(
			'label' => __( 'Product tabs', 'openbuilder' ),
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
	array( 'tabs', 'tabs_style' ),
	array( 'tab', 'normal_tabs_style', array( 'label' => __( 'Normal tabs', 'openbuilder' ) ) ),
	array(
		'control',
		'tab_text_color',
		array(
			'label'     => __( 'Tab text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li a' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'tab_bg_color',
		array(
			'label'     => __( 'Tab background color', 'openbuilder' ),
			'type'      => 'color',
			'alpha'     => false,
			'selectors' => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'tabs_border_color',
		array(
			'label'     => __( 'Tabs border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel' => 'border-color: {{VALUE}}',
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li' => 'border-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'active_tabs_style', array( 'label' => __( 'Active tabs', 'openbuilder' ) ) ),
	array(
		'control',
		'active_tab_text_color',
		array(
			'label'     => __( 'Active tab text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li.active a' => 'color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'active_tab_bg_color',
		array(
			'label'     => __( 'Active tab background color', 'openbuilder' ),
			'type'      => 'color',
			'alpha'     => false,
			'selectors' => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel, .woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li.active' => 'background-color: {{VALUE}}',
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li.active' => 'border-bottom-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'active_tabs_border_color',
		array(
			'label'     => __( 'Active tabs border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel' => 'border-color: {{VALUE}}',
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li.active' => 'border-color: {{VALUE}} {{VALUE}} {{active_tab_bg_color.VALUE}} {{VALUE}}',
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li:not(.active)' => 'border-bottom-color: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'typography',
		array(
			'name'      => 'tab_typography',
			'selector'  => '.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li a',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'tab_border_radius',
		array(
			'label'      => __( 'Tab border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs li' => 'border-radius: {{SIZE}}{{UNIT}} {{SIZE}}{{UNIT}} 0 0',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_product_panel_style',
		array(
			'label' => __( 'Product panel', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'text_color',
		array(
			'label'     => __( 'Text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .woocommerce-Tabs-panel' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'content_typography',
			'selector' => '.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel',
		),
	),
	array(
		'control',
		'heading_panel_heading_style',
		array(
			'label'     => __( 'Heading panel heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'heading_color',
		array(
			'label'     => __( 'Heading color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '.woocommerce {{WRAPPER}} .woocommerce-Tabs-panel h2' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'content_heading_typography',
			'selector' => '.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel h2',
		),
	),
	array(
		'control',
		'panel_border_width',
		array(
			'label'      => __( 'Panel border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; margin-top: -{{TOP}}{{UNIT}}',
			),
			'separator'  => 'before',
		),
	),
	array(
		'control',
		'panel_border_radius',
		array(
			'label'      => __( 'Panel border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
				'.woocommerce {{WRAPPER}} .woocommerce-tabs ul.wc-tabs' => 'margin-left: {{TOP}}{{UNIT}}; margin-right: {{RIGHT}}{{UNIT}}',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'panel_box_shadow',
			'selector' => '.woocommerce {{WRAPPER}} .woocommerce-tabs .woocommerce-Tabs-panel',
		),
	),
	array( 'end_section' ),
);
