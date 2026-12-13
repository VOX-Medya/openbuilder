<?php
/**
 * Controls of the Countdown widget, in registration order.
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
	array( 'section', 'section_countdown', array( 'label' => __( 'Countdown', 'openbuilder' ) ) ),
	array(
		'control',
		'countdown_type',
		array(
			'label'   => __( 'Countdown type', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				'due_date'  => __( 'Due date', 'openbuilder' ),
				'evergreen' => __( 'Evergreen', 'openbuilder' ),
			),
			'default' => 'due_date',
		),
	),
	array(
		'control',
		'due_date',
		array(
			'label'     => __( 'Due date', 'openbuilder' ),
			'type'      => 'date_time',
			'default'   => gmdate( 'Y-m-d H:i', strtotime( '+1 month' ) + (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ),
			'condition' => array( 'countdown_type' => 'due_date' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'evergreen_counter_hours',
		array(
			'label'     => __( 'Evergreen counter hours', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 47,
			'condition' => array( 'countdown_type' => 'evergreen' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'evergreen_counter_minutes',
		array(
			'label'     => __( 'Evergreen counter minutes', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 59,
			'condition' => array( 'countdown_type' => 'evergreen' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'show_days',
		array(
			'label'     => __( 'Show days', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_hours',
		array(
			'label'     => __( 'Show hours', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_minutes',
		array(
			'label'     => __( 'Show minutes', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_seconds',
		array(
			'label'     => __( 'Show seconds', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_labels',
		array(
			'label'     => __( 'Show labels', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'custom_labels',
		array(
			'label'     => __( 'Custom labels', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'condition' => array( 'show_labels!' => '' ),
		),
	),
	array(
		'control',
		'label_days',
		array(
			'label'     => __( 'Label days', 'openbuilder' ),
			'type'      => 'text',
			'default'   => 'Days',
			'condition' => array(
				'show_labels!'   => '',
				'custom_labels!' => '',
				'show_days'      => 'yes',
			),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'label_hours',
		array(
			'label'     => __( 'Label hours', 'openbuilder' ),
			'type'      => 'text',
			'default'   => 'Hours',
			'condition' => array(
				'show_labels!'   => '',
				'custom_labels!' => '',
				'show_hours'     => 'yes',
			),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'label_minutes',
		array(
			'label'     => __( 'Label minutes', 'openbuilder' ),
			'type'      => 'text',
			'default'   => 'Minutes',
			'condition' => array(
				'show_labels!'   => '',
				'custom_labels!' => '',
				'show_minutes'   => 'yes',
			),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'label_seconds',
		array(
			'label'     => __( 'Label seconds', 'openbuilder' ),
			'type'      => 'text',
			'default'   => 'Seconds',
			'condition' => array(
				'show_labels!'   => '',
				'custom_labels!' => '',
				'show_seconds'   => 'yes',
			),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'expire_actions',
		array(
			'label'       => __( 'Expire actions', 'openbuilder' ),
			'type'        => 'select2',
			'options'     => array(
				'redirect' => __( 'Redirect', 'openbuilder' ),
				'hide'     => __( 'Hide', 'openbuilder' ),
				'message'  => __( 'Message', 'openbuilder' ),
			),
			'label_block' => true,
			'separator'   => 'before',
			'render_type' => 'none',
			'multiple'    => true,
		),
	),
	array(
		'control',
		'message_after_expire',
		array(
			'label'     => __( 'Message after expire', 'openbuilder' ),
			'type'      => 'textarea',
			'separator' => 'before',
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'expire_actions' => 'message' ),
		),
	),
	array(
		'control',
		'expire_redirect_url',
		array(
			'label'     => __( 'Expire redirect url', 'openbuilder' ),
			'type'      => 'url',
			'separator' => 'before',
			'options'   => false,
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'expire_actions' => 'redirect' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_countdown_style',
		array(
			'label' => __( 'Countdown', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_container',
		array(
			'label' => __( 'Heading container', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'label_display',
		array(
			'label'        => __( 'Label display', 'openbuilder' ),
			'type'         => 'choose',
			'options'      => array(
				'block'  => array(
					'title' => __( 'Block', 'openbuilder' ),
					'icon'  => 'eicon-grow',
				),
				'inline' => array(
					'title' => __( 'Inline', 'openbuilder' ),
					'icon'  => 'eicon-shrink',
				),
			),
			'default'      => 'block',
			'prefix_class' => 'elementor-countdown--label-',
		),
	),
	array(
		'responsive',
		'container_width',
		array(
			'label'          => __( 'Container width', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'        => array(
				'unit' => '%',
				'size' => 100,
			),
			'tablet_default' => array( 'unit' => '%' ),
			'mobile_default' => array( 'unit' => '%' ),
			'range'          => array(
				'px'  => array( 'max' => 2000 ),
				'em'  => array( 'max' => 200 ),
				'rem' => array( 'max' => 200 ),
			),
			'selectors'      => array( '{{WRAPPER}} .elementor-countdown-wrapper' => 'max-width: {{SIZE}}{{UNIT}};' ),
			'condition'      => array( 'label_display' => 'block' ),
		),
	),
	array(
		'control',
		'boxes_alignment',
		array(
			'label'     => __( 'Boxes alignment', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
			),
			'classes'   => 'elementor-control-start-end',
			'selectors' => array( '{{WRAPPER}} .elementor-countdown-wrapper' => 'text-align: {{VALUE}};' ),
			'condition' => array( 'label_display' => 'inline' ),
		),
	),
	array(
		'responsive',
		'box_spacing',
		array(
			'label'      => __( 'Box spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 10 ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}} .elementor-countdown-item:not(:first-of-type)' => 'margin-left: calc( {{SIZE}}{{UNIT}}/2 );',
				'body:not(.rtl) {{WRAPPER}} .elementor-countdown-item:not(:last-of-type)' => 'margin-right: calc( {{SIZE}}{{UNIT}}/2 );',
				'body.rtl {{WRAPPER}} .elementor-countdown-item:not(:first-of-type)' => 'margin-right: calc( {{SIZE}}{{UNIT}}/2 );',
				'body.rtl {{WRAPPER}} .elementor-countdown-item:not(:last-of-type)' => 'margin-left: calc( {{SIZE}}{{UNIT}}/2 );',
			),
		),
	),
	array(
		'control',
		'heading_boxes',
		array(
			'label'     => __( 'Heading boxes', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'box_padding',
		array(
			'label'      => __( 'Box padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-countdown-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'box_background_color',
		array(
			'label'     => __( 'Box background color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-countdown-item' => 'background-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'box_border',
			'selector' => '{{WRAPPER}} .elementor-countdown-item',
		),
	),
	array(
		'control',
		'box_border_radius',
		array(
			'label'      => __( 'Box border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-countdown-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .elementor-countdown-item',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_content_style',
		array(
			'label' => __( 'Content', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_digits',
		array(
			'label' => __( 'Heading digits', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'digits_color',
		array(
			'label'     => __( 'Digits color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-countdown-digits' => 'color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'digits_typography',
			'selector' => '{{WRAPPER}} .elementor-countdown-digits',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'digits_text_shadow',
			'selector' => '{{WRAPPER}} .elementor-countdown-digits',
		),
	),
	array(
		'control',
		'heading_label',
		array(
			'label'     => __( 'Heading label', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'show_labels!' => '' ),
		),
	),
	array(
		'control',
		'label_color',
		array(
			'label'     => __( 'Label color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-countdown-label' => 'color: {{VALUE}};' ),
			'condition' => array( 'show_labels!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'label_typography',
			'selector'  => '{{WRAPPER}} .elementor-countdown-label',
			'global'    => array( 'default' => 'globals/typography?id=secondary' ),
			'condition' => array( 'show_labels!' => '' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'      => 'label_text_shadow',
			'selector'  => '{{WRAPPER}} .elementor-countdown-label',
			'condition' => array( 'show_labels!' => '' ),
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'      => 'text_stroke',
			'selector'  => '{{WRAPPER}} .elementor-countdown-label',
			'condition' => array( 'show_labels!' => '' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_expire_message_style',
		array(
			'label'     => __( 'Expire message', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'expire_actions' => 'message' ),
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'                => __( 'Align', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
			),
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => is_rtl() ? 'end' : 'start',
				'right' => is_rtl() ? 'start' : 'end',
			),
			'selectors'            => array( '{{WRAPPER}} .elementor-countdown-expire--message' => 'text-align: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'text_color',
		array(
			'label'     => __( 'Text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}} .elementor-countdown-expire--message' => 'color: {{VALUE}};' ),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'typography',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
			'selector' => '{{WRAPPER}} .elementor-countdown-expire--message',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'message_text_shadow',
			'selector' => '{{WRAPPER}} .elementor-countdown-expire--message',
		),
	),
	array(
		'responsive',
		'message_padding',
		array(
			'label'      => __( 'Message padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-countdown-expire--message' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
);
