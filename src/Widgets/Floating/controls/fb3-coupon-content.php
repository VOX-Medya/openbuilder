<?php
/**
 * Controls of the Coupon content widget, in registration order.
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
		'coupon_content_section',
		array(
			'label' => __( 'Coupon content', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'control',
		'coupon_code',
		array(
			'label'       => __( 'Coupon code', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => false,
			'default'     => 'NEW10',
		),
	),
	array(
		'control',
		'coupon_copy_icon',
		array(
			'label'                       => __( 'Coupon copy icon', 'openbuilder' ),
			'type'                        => 'icons',
			'fa4compatibility'            => 'icon',
			'skin'                        => 'inline',
			'default'                     => array(
				'value'   => 'fas fa-copy',
				'library' => 'fa-solid',
			),
			'recommended'                 => array(
				'fa-regular' => array( 'clipboard', 'copy' ),
				'fa-solid'   => array( 'clipboard', 'copy' ),
			),
			'label_block'                 => false,
			'icon_exclude_inline_options' => array(),
		),
	),
	array(
		'control',
		'coupon_success_message',
		array(
			'label'       => __( 'Coupon success message', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => false,
			'default'     => 'Copied',
		),
	),
	array(
		'control',
		'coupon_success_icon',
		array(
			'label'                       => __( 'Coupon success icon', 'openbuilder' ),
			'type'                        => 'icons',
			'fa4compatibility'            => 'icon',
			'skin'                        => 'inline',
			'default'                     => array(
				'value'   => 'fas fa-check',
				'library' => 'fa-solid',
			),
			'recommended'                 => array(
				'fa-regular' => array( 'check-circle', 'check-square' ),
				'fa-solid'   => array( 'check', 'check-circle', 'check-square' ),
			),
			'label_block'                 => false,
			'icon_exclude_inline_options' => array(),
		),
	),
	array( 'end_section' ),
);
