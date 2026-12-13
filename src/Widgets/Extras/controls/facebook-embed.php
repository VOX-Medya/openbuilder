<?php
/**
 * Controls of the Facebook Embed widget, in registration order.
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
		'type',
		array(
			'label'   => __( 'Type', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'post',
			'options' => array(
				'post'    => __( 'Post', 'openbuilder' ),
				'video'   => __( 'Video', 'openbuilder' ),
				'comment' => __( 'Comment', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'post_url',
		array(
			'label'       => __( 'Post URL', 'openbuilder' ),
			'default'     => 'https://www.facebook.com/elemntor/posts/2624214124556197',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'type' => 'post' ),
		),
	),
	array(
		'control',
		'video_url',
		array(
			'label'       => __( 'Video URL', 'openbuilder' ),
			'default'     => 'https://www.facebook.com/elemntor/videos/1683988961912056/',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'type' => 'video' ),
		),
	),
	array(
		'control',
		'comment_url',
		array(
			'label'       => __( 'Comment URL', 'openbuilder' ),
			'default'     => 'https://www.facebook.com/elemntor/videos/1811703749140576/?comment_id=1812873919023559',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'condition'   => array( 'type' => 'comment' ),
		),
	),
	array(
		'control',
		'include_parent',
		array(
			'label'     => __( 'Include parent', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'type' => 'comment' ),
		),
	),
	array(
		'control',
		'show_text',
		array(
			'label'     => __( 'Show text', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'type' => array( 'post', 'video' ) ),
		),
	),
	array(
		'control',
		'video_allowfullscreen',
		array(
			'label'     => __( 'Video allowfullscreen', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'type' => 'video' ),
		),
	),
	array(
		'control',
		'video_autoplay',
		array(
			'label'     => __( 'Video autoplay', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'type' => 'video' ),
		),
	),
	array(
		'control',
		'video_show_captions',
		array(
			'label'     => __( 'Video show captions', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'type' => 'video' ),
		),
	),
	array( 'end_section' ),
);
