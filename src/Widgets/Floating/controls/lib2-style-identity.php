<?php
/**
 * Controls of the Classic identity style widget, in registration order.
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
		'identity_section_style',
		array(
			'label' => __( 'Identity section', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'identity_section_style_cover_heading',
		array(
			'label'     => __( 'Cover', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'none',
		),
	),
	array( 'call', 'add_identity_image_cover_control', array( array() ) ),
	array(
		'control',
		'identity_section_style_profile_heading',
		array(
			'label'     => __( 'Profile', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'call', 'add_identity_image_profile_controls', array( array() ) ),
	array( 'end_section' ),
);
