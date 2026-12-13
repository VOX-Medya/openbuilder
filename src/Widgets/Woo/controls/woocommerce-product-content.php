<?php
/**
 * Controls of the woocommerce-product-content widget, in registration order.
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
		'section_style',
		array(
			'label' => __( 'Style', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'                => __( 'Align', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'   => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'     => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => 'start',
				'right' => 'end',
			),
			'selectors'            => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'text_color',
		array(
			'label'     => __( 'Text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}}' => 'color: {{VALUE}};' ),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'   => 'typography',
			'global' => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array( 'end_section' ),
);
