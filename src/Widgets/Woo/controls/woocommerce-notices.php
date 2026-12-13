<?php
/**
 * Controls of the woocommerce-notices widget, in registration order.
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
	array( 'section', 'section', array( 'label' => __( 'Section', 'openbuilder' ) ) ),
	array(
		'control',
		'where_to_appear_notice',
		array(
			'raw'             => __( 'Notices appear where this widget is placed instead of their default place.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-descriptor',
		),
	),
	array(
		'control',
		'site_settings_notice',
		array(
			'raw'             => __( 'Store pages and notice styles can be set in the site settings.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-descriptor elementor-descriptor-subtle',
		),
	),
	array(
		'control',
		'one_per_page_notice',
		array(
			'content'    => __( 'Use one notices widget per page.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
		),
	),
	array( 'end_section' ),
);
