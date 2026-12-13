<?php
/**
 * Controls of the Facebook Comments widget, in registration order.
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
	array( 'section', 'section_content', array( 'label' => __( 'Content', 'openbuilder' ) ) ),
	// note control app_deprecated (alert) left out.
	array(
		'control',
		'comments_number',
		array(
			'label'   => __( 'Comments number', 'openbuilder' ),
			'type'    => 'number',
			'min'     => 5,
			'max'     => 100,
			'default' => '10',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'order_by',
		array(
			'label'   => __( 'Order by', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'social',
			'options' => array(
				'social'       => __( 'Social', 'openbuilder' ),
				'reverse_time' => __( 'Reverse time', 'openbuilder' ),
				'time'         => __( 'Time', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'url_type',
		array(
			'label'     => __( 'URL type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'current_page' => __( 'Current page', 'openbuilder' ),
				'custom'       => __( 'Custom', 'openbuilder' ),
			),
			'default'   => 'current_page',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'url_format',
		array(
			'label'     => __( 'URL format', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'plain'  => __( 'Plain', 'openbuilder' ),
				'pretty' => __( 'Pretty', 'openbuilder' ),
			),
			'default'   => 'plain',
			'condition' => array( 'url_type' => 'current_page' ),
		),
	),
	array(
		'control',
		'url',
		array(
			'label'       => __( 'URL', 'openbuilder' ),
			'label_block' => true,
			'condition'   => array( 'url_type' => 'custom' ),
		),
	),
	array( 'end_section' ),
);
