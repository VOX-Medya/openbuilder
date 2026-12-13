<?php
/**
 * Controls of the Ticker accessible name widget, in registration order.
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
		'control',
		'accessible_name',
		array(
			'label'      => __( 'Accessible name', 'openbuilder' ),
			'type'       => 'text',
			'dynamic'    => array( 'active' => true ),
			'default'    => 'Banner',
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'floating_bar_close_switch',
						'operator' => '===',
						'value'    => 'yes',
					),
					array(
						'name'     => 'floating_bar_pause_switch',
						'operator' => '===',
						'value'    => 'yes',
					),
				),
			),
		),
	),
);
