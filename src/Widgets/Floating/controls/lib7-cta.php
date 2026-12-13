<?php
/**
 * Controls of the Business card button widget, in registration order.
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
		'cta_section',
		array(
			'label' => __( 'Call to action', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'control',
		'cta_section_button_text',
		array(
			'label'   => __( 'Call to action section button text', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Download Resume',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'cta_link_type',
		array(
			'label'   => __( 'Call to action link type', 'openbuilder' ),
			'type'    => 'select',
			'groups'  => array(
				array(
					'label'   => '',
					'options' => array(
						'Url'           => 'URL',
						'File Download' => 'File Download',
					),
				),
				array(
					'label'   => '   --',
					'options' => array(
						'WhatsApp'  => 'WhatsApp',
						'Waze'      => 'Waze',
						'Messenger' => 'Messenger',
						'Telephone' => 'Telephone',
						'Email'     => 'Email',
					),
				),
			),
			'default' => 'File Download',
		),
	),
	// note control cta_section_alert (alert) left out.
	array(
		'control',
		'cta_link_file',
		array(
			'label'       => __( 'Call to action link file', 'openbuilder' ),
			'type'        => 'media',
			'label_block' => true,
			'media_type'  => array( 'application/pdf' ),
			'condition'   => array( 'cta_link_type' => 'File Download' ),
		),
	),
	array(
		'control',
		'cta_link_url',
		array(
			'label'        => __( 'Call to action link URL', 'openbuilder' ),
			'type'         => 'url',
			'dynamic'      => array( 'active' => true ),
			'autocomplete' => true,
			'label_block'  => true,
			'condition'    => array( 'cta_link_type' => array( 'Url' ) ),
			'default'      => array( 'is_external' => true ),
		),
	),
	array(
		'control',
		'cta_link_mail',
		array(
			'label'       => __( 'Call to action link mail', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'cta_link_type' => array( 'Email' ) ),
		),
	),
	array(
		'control',
		'cta_link_mail_subject',
		array(
			'label'       => __( 'Call to action link mail subject', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'cta_link_type' => array( 'Email' ) ),
		),
	),
	array(
		'control',
		'cta_link_mail_body',
		array(
			'label'       => __( 'Call to action link mail body', 'openbuilder' ),
			'type'        => 'textarea',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'cta_link_type' => array( 'Email' ) ),
		),
	),
	array(
		'control',
		'cta_link_number',
		array(
			'label'       => __( 'Call to action link number', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'cta_link_type' => array( 'Telephone', 'WhatsApp' ) ),
		),
	),
	array(
		'control',
		'cta_link_location',
		array(
			'label'       => __( 'Call to action link location', 'openbuilder' ),
			'type'        => 'url',
			'dynamic'     => array( 'active' => true ),
			'default'     => array( 'is_external' => true ),
			'label_block' => true,
			'condition'   => array( 'cta_link_type' => array( 'Waze' ) ),
		),
	),
	array(
		'control',
		'cta_link_username',
		array(
			'label'       => __( 'Call to action link username', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'cta_link_type' => array( 'Messenger' ) ),
		),
	),
	array( 'end_section' ),
);
