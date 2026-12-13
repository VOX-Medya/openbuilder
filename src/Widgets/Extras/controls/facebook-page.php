<?php
/**
 * Controls of the Facebook Page widget, in registration order.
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
	// note control app_id (alert) left out
	// note control app_eu_message (alert) left out
	// note control widget_exclusively_web (alert) left out.
	array(
		'control',
		'url',
		array(
			'label'       => __( 'URL', 'openbuilder' ),
			'default'     => 'https://www.facebook.com/elemntor/',
			'label_block' => true,
		),
	),
	array(
		'control',
		'tabs',
		array(
			'label'       => __( 'Tabs', 'openbuilder' ),
			'type'        => 'select2',
			'multiple'    => true,
			'label_block' => true,
			'default'     => array( 'timeline' ),
			'options'     => array(
				'timeline' => __( 'Timeline', 'openbuilder' ),
				'events'   => __( 'Events', 'openbuilder' ),
				'messages' => __( 'Messages', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'small_header',
		array(
			'label'     => __( 'Small header', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
		),
	),
	array(
		'control',
		'show_cover',
		array(
			'label'     => __( 'Show cover', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_facepile',
		array(
			'label'     => __( 'Show facepile', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_cta',
		array(
			'label'     => __( 'Show call to action', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'height',
		array(
			'label'      => __( 'Height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 500 ),
			'range'      => array(
				'px'  => array(
					'min' => 50,
					'max' => 1000,
				),
				'em'  => array(
					'min' => 5,
					'max' => 100,
				),
				'rem' => array(
					'min' => 5,
					'max' => 100,
				),
			),
		),
	),
	array( 'end_section' ),
);
