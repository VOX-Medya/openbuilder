<?php
/**
 * Controls of the Business card icons style widget, in registration order.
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
	array( 'call', 'add_style_icons_controls', array() ),
	array(
		'injection_start',
		array(
			'type' => 'control',
			'at'   => 'after',
			'of'   => 'icons_color',
		),
	),
	array(
		'control',
		'icons_color_background',
		array(
			'label'     => __( 'Icons color background', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-link-in-bio' => '--e-link-in-bio-icon-background-color: {{VALUE}}',
			),
		),
	),
	array(
		'call',
		'add_borders_control',
		array(
			'icons_border',
			array( 'selectors' => array() ),
			array(
				'selectors' => array(
					'{{WRAPPER}} .e-link-in-bio' => '--e-link-in-bio-icon-border-width: {{SIZE}}{{UNIT}}',
				),
			),
			array(
				'selectors' => array( '{{WRAPPER}} .e-link-in-bio' => '--e-link-in-bio-icon-border-color: {{VALUE}}' ),
			),
		),
	),
	array( 'injection_end' ),
	array(
		'injection_start',
		array(
			'type' => 'control',
			'at'   => 'after',
			'of'   => 'icons_size',
		),
	),
	array(
		'control',
		'icons_color_text',
		array(
			'label'     => __( 'Icons color text', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-link-in-bio' => '--e-link-in-bio-icon-text-color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'icons_typography',
			'selector' => '{{WRAPPER}} .e-link-in-bio__icon-label',
		),
	),
	array( 'injection_end' ),
);
