<?php
/**
 * Controls of the Hotspot widget, in registration order.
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
	array( 'parent' ),
	array( 'remove', 'caption_source' ),
	array( 'remove', 'caption' ),
	array( 'remove', 'link_to' ),
	array( 'remove', 'link' ),
	array( 'remove', 'open_lightbox' ),
	array( 'section', 'hotspot_section', array( 'label' => __( 'Hotspot', 'openbuilder' ) ) ),
	array(
		'control',
		'hotspot',
		array(
			'label'              => __( 'Hotspot', 'openbuilder' ),
			'type'               => 'repeater',
			'fields'             => array(
				'__ops' => array(
					array( 'tabs', 'hotspot_repeater' ),
					array(
						'tab',
						'hotspot_content_tab',
						array( 'label' => __( 'Hotspot content', 'openbuilder' ) ),
					),
					array(
						'control',
						'hotspot_label',
						array(
							'label'       => __( 'Hotspot label', 'openbuilder' ),
							'type'        => 'text',
							'default'     => '',
							'label_block' => true,
							'dynamic'     => array( 'active' => true ),
						),
					),
					array(
						'control',
						'hotspot_link',
						array(
							'label'   => __( 'Hotspot link', 'openbuilder' ),
							'type'    => 'url',
							'dynamic' => array( 'active' => true ),
							'default' => array(
								'url'               => '',
								'is_external'       => '',
								'nofollow'          => '',
								'custom_attributes' => '',
							),
						),
					),
					array(
						'control',
						'hotspot_icon',
						array(
							'label'       => __( 'Hotspot icon', 'openbuilder' ),
							'type'        => 'icons',
							'skin'        => 'inline',
							'label_block' => false,
							'default'     => array(
								'value'   => '',
								'library' => '',
							),
						),
					),
					array(
						'control',
						'hotspot_icon_position',
						array(
							'label'                => __( 'Hotspot icon position', 'openbuilder' ),
							'type'                 => 'choose',
							'options'              => array(
								'start' => array(
									'title' => __( 'Start', 'openbuilder' ),
									'icon'  => 'eicon-h-align-' . ( is_rtl() ? 'right' : 'left' ),
								),
								'end'   => array(
									'title' => __( 'End', 'openbuilder' ),
									'icon'  => 'eicon-h-align-' . ( is_rtl() ? 'left' : 'right' ),
								),
							),
							'selectors_dictionary' => array(
								'start' => 'grid-column: 1;',
								'end'   => 'grid-column: 2;',
							),
							'condition'            => array(
								'hotspot_icon[value]!'  => '',
								'hotspot_label[value]!' => '',
							),
							'selectors'            => array( '{{WRAPPER}} {{CURRENT_ITEM}} .e-hotspot__icon' => '{{VALUE}}' ),
							'default'              => 'start',
						),
					),
					array(
						'control',
						'hotspot_icon_spacing',
						array(
							'label'      => __( 'Hotspot icon spacing', 'openbuilder' ),
							'type'       => 'slider',
							'size_units' => array( 'px', 'em', 'rem', 'custom' ),
							'range'      => array(
								'px'  => array( 'max' => 100 ),
								'em'  => array( 'max' => 10 ),
								'rem' => array( 'max' => 10 ),
							),
							'default'    => array(
								'unit'  => 'px',
								'size'  => 5,
								'sizes' => array(),
							),
							'selectors'  => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} .e-hotspot__button' => 'grid-gap: {{SIZE}}{{UNIT}};',
							),
							'condition'  => array(
								'hotspot_icon[value]!'  => '',
								'hotspot_label[value]!' => '',
							),
						),
					),
					array(
						'control',
						'hotspot_custom_size',
						array(
							'label'     => __( 'Hotspot custom size', 'openbuilder' ),
							'label_on'  => __( 'Yes', 'openbuilder' ),
							'label_off' => __( 'No', 'openbuilder' ),
							'type'      => 'switcher',
							'default'   => 'no',
						),
					),
					array(
						'control',
						'hotspot_width',
						array(
							'label'      => __( 'Hotspot width', 'openbuilder' ),
							'type'       => 'slider',
							'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
							'range'      => array(
								'px'  => array( 'max' => 1000 ),
								'em'  => array( 'max' => 100 ),
								'rem' => array( 'max' => 100 ),
							),
							'selectors'  => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--hotspot-min-width: {{SIZE}}{{UNIT}}' ),
							'condition'  => array( 'hotspot_custom_size' => 'yes' ),
							'default'    => array(
								'unit'  => 'px',
								'size'  => '',
								'sizes' => array(),
							),
						),
					),
					array(
						'control',
						'hotspot_height',
						array(
							'label'      => __( 'Hotspot height', 'openbuilder' ),
							'type'       => 'slider',
							'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
							'range'      => array(
								'px'  => array( 'max' => 1000 ),
								'em'  => array( 'max' => 100 ),
								'rem' => array( 'max' => 100 ),
							),
							'selectors'  => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--hotspot-min-height: {{SIZE}}{{UNIT}}' ),
							'condition'  => array( 'hotspot_custom_size' => 'yes' ),
							'default'    => array(
								'unit'  => 'px',
								'size'  => '',
								'sizes' => array(),
							),
						),
					),
					array(
						'control',
						'hotspot_tooltip_content',
						array(
							'label'       => __( 'Hotspot tooltip content', 'openbuilder' ),
							'type'        => 'wysiwyg',
							'render_type' => 'template',
							'default'     => 'Add Your Tooltip Text Here',
						),
					),
					array( 'end_tab' ),
					array(
						'tab',
						'hotspot_position_tab',
						array( 'label' => __( 'Hotspot position', 'openbuilder' ) ),
					),
					array(
						'control',
						'hotspot_horizontal',
						array(
							'label'   => __( 'Hotspot horizontal', 'openbuilder' ),
							'type'    => 'choose',
							'default' => is_rtl() ? 'right' : 'left',
							'options' => array(
								'left'  => array(
									'title' => __( 'Left', 'openbuilder' ),
									'icon'  => 'eicon-h-align-left',
								),
								'right' => array(
									'title' => __( 'Right', 'openbuilder' ),
									'icon'  => 'eicon-h-align-right',
								),
							),
							'toggle'  => false,
						),
					),
					array(
						'responsive',
						'hotspot_offset_x',
						array(
							'label'      => __( 'Hotspot offset x', 'openbuilder' ),
							'type'       => 'slider',
							'size_units' => array( '%' ),
							'default'    => array(
								'unit'  => '%',
								'size'  => 50,
								'sizes' => array(),
							),
							'selectors'  => array(
								'{{WRAPPER}} {{CURRENT_ITEM}}' => '{{hotspot_horizontal.VALUE}}: {{SIZE}}%; --hotspot-translate-x: {{SIZE}}%;',
							),
						),
					),
					array(
						'control',
						'hotspot_vertical',
						array(
							'label'   => __( 'Hotspot vertical', 'openbuilder' ),
							'type'    => 'choose',
							'options' => array(
								'top'    => array(
									'title' => __( 'Top', 'openbuilder' ),
									'icon'  => 'eicon-v-align-top',
								),
								'bottom' => array(
									'title' => __( 'Bottom', 'openbuilder' ),
									'icon'  => 'eicon-v-align-bottom',
								),
							),
							'default' => 'top',
							'toggle'  => false,
						),
					),
					array(
						'responsive',
						'hotspot_offset_y',
						array(
							'label'      => __( 'Hotspot offset y', 'openbuilder' ),
							'type'       => 'slider',
							'size_units' => array( '%' ),
							'default'    => array(
								'unit'  => '%',
								'size'  => 50,
								'sizes' => array(),
							),
							'selectors'  => array(
								'{{WRAPPER}} {{CURRENT_ITEM}}' => '{{hotspot_vertical.VALUE}}: {{SIZE}}%; --hotspot-translate-y: {{SIZE}}%;',
							),
						),
					),
					array(
						'control',
						'hotspot_tooltip_position',
						array(
							'label'     => __( 'Hotspot tooltip position', 'openbuilder' ),
							'label_on'  => __( 'Yes', 'openbuilder' ),
							'label_off' => __( 'No', 'openbuilder' ),
							'type'      => 'switcher',
							'default'   => 'no',
						),
					),
					array(
						'control',
						'hotspot_heading',
						array(
							'label'     => __( 'Hotspot heading', 'openbuilder' ),
							'type'      => 'heading',
							'condition' => array( 'hotspot_tooltip_position' => 'yes' ),
						),
					),
					array(
						'responsive',
						'hotspot_position',
						array(
							'label'       => __( 'Hotspot position', 'openbuilder' ),
							'type'        => 'choose',
							'options'     => array(
								'right'  => array(
									'title' => __( 'Right', 'openbuilder' ),
									'icon'  => 'eicon-h-align-left',
								),
								'bottom' => array(
									'title' => __( 'Bottom', 'openbuilder' ),
									'icon'  => 'eicon-v-align-top',
								),
								'left'   => array(
									'title' => __( 'Left', 'openbuilder' ),
									'icon'  => 'eicon-h-align-right',
								),
								'top'    => array(
									'title' => __( 'Top', 'openbuilder' ),
									'icon'  => 'eicon-v-align-bottom',
								),
							),
							'selectors'   => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} .e-hotspot--tooltip-position' => 'right: initial;bottom: initial;left: initial;top: initial;{{VALUE}}: calc(100% + 5px );',
							),
							'condition'   => array( 'hotspot_tooltip_position' => 'yes' ),
							'render_type' => 'template',
							'default'     => '',
						),
					),
					array(
						'responsive',
						'hotspot_tooltip_width',
						array(
							'label'      => __( 'Hotspot tooltip width', 'openbuilder' ),
							'type'       => 'slider',
							'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
							'range'      => array(
								'px'  => array( 'max' => 2000 ),
								'em'  => array( 'max' => 200 ),
								'rem' => array( 'max' => 200 ),
							),
							'selectors'  => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} .e-hotspot__tooltip' => 'min-width: {{SIZE}}{{UNIT}}',
							),
							'condition'  => array( 'hotspot_tooltip_position' => 'yes' ),
							'default'    => array(
								'unit'  => 'px',
								'size'  => '',
								'sizes' => array(),
							),
						),
					),
					array(
						'control',
						'hotspot_tooltip_text_wrap',
						array(
							'label'     => __( 'Hotspot tooltip text wrap', 'openbuilder' ),
							'label_on'  => __( 'Yes', 'openbuilder' ),
							'label_off' => __( 'No', 'openbuilder' ),
							'type'      => 'switcher',
							'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--white-space: normal' ),
							'condition' => array( 'hotspot_tooltip_position' => 'yes' ),
							'default'   => '',
						),
					),
					array( 'end_tab' ),
					array( 'end_tabs' ),
				),
			),
			'title_field'        => '{{{ hotspot_label }}}',
			'default'            => array( array() ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'hotspot_animation',
		array(
			'label'     => __( 'Hotspot animation', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'e-hotspot--soft-beat' => __( 'Soft beat', 'openbuilder' ),
				'e-hotspot--expand'    => __( 'Expand', 'openbuilder' ),
				'e-hotspot--overlay'   => __( 'Overlay', 'openbuilder' ),
				''                     => __( 'Default', 'openbuilder' ),
			),
			'default'   => 'e-hotspot--expand',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'hotspot_sequenced_animation',
		array(
			'label'              => __( 'Hotspot sequenced animation', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'no',
			'frontend_available' => true,
			'render_type'        => 'none',
		),
	),
	array(
		'control',
		'hotspot_sequenced_animation_duration',
		array(
			'label'              => __( 'Hotspot sequenced animation duration', 'openbuilder' ),
			'type'               => 'slider',
			'range'              => array(
				'px' => array(
					'min'  => 0,
					'max'  => 20000,
					'step' => 100,
				),
			),
			'condition'          => array( 'hotspot_sequenced_animation' => 'yes' ),
			'frontend_available' => true,
			'render_type'        => 'ui',
		),
	),
	array( 'end_section' ),
	array( 'section', 'tooltip_section', array( 'label' => __( 'Tooltip', 'openbuilder' ) ) ),
	array(
		'responsive',
		'tooltip_position',
		array(
			'label'              => __( 'Tooltip position', 'openbuilder' ),
			'type'               => 'choose',
			'toggle'             => false,
			'options'            => array(
				'right'  => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'bottom' => array(
					'title' => __( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'left'   => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
				'top'    => array(
					'title' => __( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'selectors'          => array(
				'{{WRAPPER}} .e-hotspot--tooltip-position' => 'right: initial;bottom: initial;left: initial;top: initial;{{VALUE}}: calc(100% + 5px );',
			),
			'frontend_available' => true,
			'desktop_default'    => 'top',
		),
	),
	array(
		'responsive',
		'tooltip_trigger',
		array(
			'label'              => __( 'Tooltip trigger', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'mouseenter' => __( 'Hover', 'openbuilder' ),
				'click'      => __( 'Click', 'openbuilder' ),
				'none'       => __( 'None', 'openbuilder' ),
			),
			'frontend_available' => true,
			'desktop_default'    => 'click',
		),
	),
	array(
		'control',
		'tooltip_animation',
		array(
			'label'              => __( 'Tooltip animation', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'e-hotspot--fade-in-out'     => __( 'Fade in out', 'openbuilder' ),
				'e-hotspot--fade-grow'       => __( 'Fade grow', 'openbuilder' ),
				'e-hotspot--fade-direction'  => __( 'Fade direction', 'openbuilder' ),
				'e-hotspot--slide-direction' => __( 'Slide direction', 'openbuilder' ),
			),
			'default'            => 'e-hotspot--fade-in-out',
			'condition'          => array( 'tooltip_trigger!' => 'none' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'tooltip_animation_duration',
		array(
			'label'     => __( 'Tooltip animation duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 10000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--tooltip-transition-duration: {{SIZE}}ms;' ),
			'condition' => array( 'tooltip_trigger!' => 'none' ),
		),
	),
	array( 'end_section' ),
	array( 'remove', 'section_style_caption' ),
	array( 'remove', 'caption_align' ),
	array( 'remove', 'text_color' ),
	array( 'remove', 'caption_background_color' ),
	array( 'remove', 'caption_typography' ),
	array( 'remove', 'caption_text_shadow' ),
	array( 'remove', 'caption_space' ),
	array(
		'update',
		'align',
		array(
			'options'   => array(
				'flex-start' => array(
					'title' => 'Start',
					'icon'  => 'eicon-text-align-left',
				),
				'center'     => array(
					'title' => 'Center',
					'icon'  => 'eicon-text-align-center',
				),
				'flex-end'   => array(
					'title' => 'End',
					'icon'  => 'eicon-text-align-right',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--background-align: {{VALUE}};' ),
		),
	),
	array(
		'update',
		'width',
		array(
			'selectors' => array( '{{WRAPPER}}' => '--container-width: {{SIZE}}{{UNIT}}; --image-width: 100%;' ),
		),
	),
	array(
		'update',
		'space',
		array(
			'selectors' => array( '{{WRAPPER}}' => '--container-max-width: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'update', 'height', array( 'selectors' => array( '{{WRAPPER}}' => '--container-height: {{SIZE}}{{UNIT}};' ) ) ),
	array( 'remove', 'hover_animation' ),
	array( 'update', 'opacity', array( 'selectors' => array( '{{WRAPPER}}' => '--opacity: {{SIZE}};' ) ) ),
	array(
		'update',
		'opacity_hover',
		array(
			'selectors' => array( '{{WRAPPER}} .elementor-widget-container>img:hover' => '--opacity: {{SIZE}};' ),
		),
	),
	array(
		'section',
		'section_style_hotspot',
		array(
			'label' => __( 'Hotspot', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'style_hotspot_color',
		array(
			'label'     => __( 'Hotspot color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--hotspot-color: {{VALUE}};' ),
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
		),
	),
	array(
		'responsive',
		'style_hotspot_size',
		array(
			'label'      => __( 'Hotspot size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 300 ),
				'em'  => array( 'max' => 30 ),
				'rem' => array( 'max' => 30 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--hotspot-size: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'style_typography',
			'selector' => '{{WRAPPER}} .e-hotspot__label',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
		),
	),
	array(
		'responsive',
		'style_hotspot_width',
		array(
			'label'      => __( 'Hotspot width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 1000 ),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--hotspot-min-width: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'style_hotspot_height',
		array(
			'label'      => __( 'Hotspot height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 1000 ),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--hotspot-min-height: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'style_hotspot_box_color',
		array(
			'label'     => __( 'Hotspot box color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--hotspot-box-color: {{VALUE}};' ),
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
		),
	),
	array(
		'responsive',
		'style_hotspot_padding',
		array(
			'label'      => __( 'Hotspot padding', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--hotspot-padding: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'style_hotspot_border_radius',
		array(
			'label'      => __( 'Hotspot border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--hotspot-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'style_hotspot_box_shadow',
			'selector' => '
					{{WRAPPER}} .e-hotspot:not(.e-hotspot--circle) .e-hotspot__button,
					{{WRAPPER}} .e-hotspot.e-hotspot--circle .e-hotspot__button .e-hotspot__outer-circle
				',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_tooltip',
		array(
			'label' => __( 'Tooltip', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'style_tooltip_text_color',
		array(
			'label'     => __( 'Tooltip text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tooltip-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'style_tooltip_typography',
			'selector' => '{{WRAPPER}} .e-hotspot__tooltip',
			'global'   => array( 'default' => 'globals/typography?id=secondary' ),
		),
	),
	array(
		'responsive',
		'style_tooltip_align',
		array(
			'label'     => __( 'Tooltip align', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'left'    => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'right'   => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--tooltip-align: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'style_tooltip_heading',
		array(
			'label'     => __( 'Tooltip heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'style_tooltip_width',
		array(
			'label'      => __( 'Tooltip width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 2000 ),
				'em'  => array( 'max' => 200 ),
				'rem' => array( 'max' => 200 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--tooltip-min-width: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'style_tooltip_max_width',
		array(
			'label'      => __( 'Tooltip max width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 2000 ),
				'em'  => array( 'max' => 200 ),
				'rem' => array( 'max' => 200 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--tooltip-max-width: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'style_tooltip_padding',
		array(
			'label'      => __( 'Tooltip padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--tooltip-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'style_tooltip_color',
		array(
			'label'     => __( 'Tooltip color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tooltip-color: {{VALUE}}' ),
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
		),
	),
	array(
		'control',
		'style_tooltip_border_radius',
		array(
			'label'      => __( 'Tooltip border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--tooltip-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'style_tooltip_box_shadow',
			'selector' => '{{WRAPPER}} .e-hotspot__tooltip',
		),
	),
	array( 'end_section' ),
);
