<?php
/**
 * Controls of the Off-Canvas widget, in registration order.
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
	array( 'section', 'section_layout', array( 'label' => __( 'Layout', 'openbuilder' ) ) ),
	array(
		'control',
		'learn_more_alert',
		array(
			'content'    => __( 'To open the off-canvas, add a link or button to the page and set its link to the \'Off-Canvas\' dynamic tag.', 'openbuilder' ),
			'type'       => 'alert',
			'alert_type' => 'info',
		),
	),
	array(
		'control',
		'editing_mode',
		array(
			'label'            => __( 'Editing mode', 'openbuilder' ),
			'label_on'         => __( 'Yes', 'openbuilder' ),
			'label_off'        => __( 'No', 'openbuilder' ),
			'type'             => 'switcher',
			'return_value'     => 'yes',
			'default'          => 'yes',
			'editor_available' => true,
			'render_type'      => 'ui',
			'separator'        => 'after',
		),
	),
	array(
		'control',
		'off_canvas_name',
		array(
			'label'   => __( 'Off canvas name', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Off-Canvas',
		),
	),
	array(
		'responsive',
		'horizontal_position',
		array(
			'label'     => __( 'Horizontal position', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'flex-start' => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center'     => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'flex-end'   => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--e-off-canvas-justify-content: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'vertical_position',
		array(
			'label'     => __( 'Vertical position', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'flex-start' => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center'     => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'flex-end'   => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--e-off-canvas-align-items: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'width',
		array(
			'label'      => __( 'Width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 500 ),
				'%'   => array( 'max' => 50 ),
				'em'  => array(
					'min' => 0,
					'max' => 5,
				),
				'rem' => array(
					'min' => 0,
					'max' => 5,
				),
				'vw'  => array( 'max' => 50 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-off-canvas-width: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'height',
		array(
			'label'                => __( 'Height', 'openbuilder' ),
			'type'                 => 'select',
			'options'              => array(
				'fit-content' => __( 'Fit content', 'openbuilder' ),
				'custom'      => __( 'Custom', 'openbuilder' ),
			),
			'selectors_dictionary' => array(
				'fit-content' => '--e-off-canvas-height: fit-content; --e-off-canvas-content-overflow: initial;',
				'custom'      => '--e-off-canvas-height: 100vh; --e-off-canvas-content-overflow: auto;',
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'default'              => 'custom',
		),
	),
	array(
		'responsive',
		'custom_height',
		array(
			'label'      => __( 'Custom height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 1000 ),
				'em'  => array( 'min' => 0 ),
				'rem' => array( 'min' => 0 ),
			),
			'condition'  => array( 'height' => 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-off-canvas-height: {{SIZE}}{{UNIT}};' ),
			'default'    => array( 'unit' => 'vh' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_settings', array( 'label' => __( 'Settings', 'openbuilder' ) ) ),
	array(
		'control',
		'animation',
		array(
			'label' => __( 'Animation', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'responsive',
		'entrance_animation',
		array(
			'label'              => __( 'Entrance animation', 'openbuilder' ),
			'type'               => 'animation',
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'exit_animation',
		array(
			'label'              => __( 'Exit animation', 'openbuilder' ),
			'type'               => 'exit_animation',
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'offcanvas_animation_duration',
		array(
			'label'      => __( 'Offcanvas animation duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array(
				'unit' => 's',
				'size' => 1.5,
			),
			'range'      => array(
				's'  => array( 'max' => 5 ),
				'ms' => array( 'max' => 5000 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-off-canvas-animation-duration: {{SIZE}}{{UNIT}}' ),
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'entrance_animation',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'exit_animation',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'control',
		'interactions',
		array(
			'label'     => __( 'Interactions', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'is_not_close_on_overlay',
		array(
			'label'              => __( 'Is not close on overlay', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'return_value'       => 'yes',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'is_not_close_on_esc_overlay',
		array(
			'label'              => __( 'Is not close on esc overlay', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'return_value'       => 'yes',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'prevent_scroll',
		array(
			'label'              => __( 'Prevent scroll', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'return_value'       => 'yes',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'wrapper_html_tag',
		array(
			'label'     => __( 'Wrapper html tag', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'div',
			'options'   => array(
				'div'     => __( 'Div', 'openbuilder' ),
				'main'    => __( 'Main', 'openbuilder' ),
				'article' => __( 'Article', 'openbuilder' ),
				'header'  => __( 'Header', 'openbuilder' ),
				'footer'  => __( 'Footer', 'openbuilder' ),
				'section' => __( 'Section', 'openbuilder' ),
				'aside'   => __( 'Aside', 'openbuilder' ),
				'nav'     => __( 'Nav', 'openbuilder' ),
			),
			'separator' => 'before',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_background',
		array(
			'label' => __( 'Background', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .e-off-canvas__content',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'border',
			'selector' => '{{WRAPPER}} .e-off-canvas__content',
		),
	),
	array(
		'responsive',
		'border_radius',
		array(
			'label'      => __( 'Border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-off-canvas__content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}} .e-off-canvas__content',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_overlay',
		array(
			'label' => __( 'Overlay', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'has_overlay',
		array(
			'label'                => __( 'Has overlay', 'openbuilder' ),
			'label_on'             => __( 'Yes', 'openbuilder' ),
			'label_off'            => __( 'No', 'openbuilder' ),
			'type'                 => 'switcher',
			'return_value'         => 'yes',
			'default'              => 'yes',
			'selectors_dictionary' => array(
				'yes' => '1',
				''    => '0',
			),
			'selectors'            => array( '{{WRAPPER}}' => '--e-off-canvas-overlay-opacity: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'overlay_background',
			'types'          => array( 'classic', 'gradient' ),
			'selector'       => '{{WRAPPER}} .e-off-canvas__overlay',
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'default' => 'rgba(0,0,0,.8)' ),
			),
			'condition'      => array( 'has_overlay' => 'yes' ),
		),
	),
	array( 'end_section' ),
);
