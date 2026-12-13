<?php
/**
 * Controls of the Facebook Button widget, in registration order.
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
		'type',
		array(
			'label'   => __( 'Type', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'like',
			'options' => array(
				'like'      => __( 'Like', 'openbuilder' ),
				'recommend' => __( 'Recommend', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'layout',
		array(
			'label'   => __( 'Layout', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'standard',
			'options' => array(
				'standard'     => __( 'Standard', 'openbuilder' ),
				'button'       => __( 'Button', 'openbuilder' ),
				'button_count' => __( 'Button count', 'openbuilder' ),
				'box_count'    => __( 'Box count', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'size',
		array(
			'label'   => __( 'Size', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'small',
			'options' => array(
				'small' => __( 'Small', 'openbuilder' ),
				'large' => __( 'Large', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'color_scheme',
		array(
			'label'   => __( 'Color scheme', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'light',
			'options' => array(
				'light' => __( 'Light', 'openbuilder' ),
				'dark'  => __( 'Dark', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'show_share',
		array(
			'label'     => __( 'Show share', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'type!' => 'follow' ),
		),
	),
	array(
		'control',
		'show_faces',
		array(
			'label'     => __( 'Show faces', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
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
			'condition' => array( 'type' => array( 'like', 'recommend' ) ),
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
			'condition'   => array(
				'type'     => array( 'like', 'recommend' ),
				'url_type' => 'custom',
			),
		),
	),
	array( 'end_section' ),
);
