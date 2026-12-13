<?php
/**
 * Controls of the Business card bio style widget, in registration order.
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
	array( 'call', 'add_style_bio_controls', array() ),
	array(
		'injection_start',
		array(
			'type' => 'control',
			'at'   => 'before',
			'of'   => 'bio_description_heading',
		),
	),
	array(
		'control',
		'bio_about_heading',
		array(
			'label'     => __( 'Bio about heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'bio_about_text_color',
		array(
			'label'     => __( 'Bio about text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-link-in-bio' => '--e-link-in-bio-about-heading-color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'bio_about_typography',
			'selector' => '{{WRAPPER}} .e-link-in-bio__about-heading',
		),
	),
	array( 'injection_end' ),
);
