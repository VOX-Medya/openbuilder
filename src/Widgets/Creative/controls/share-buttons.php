<?php
/**
 * Controls of the Share Buttons widget, in registration order.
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
	array( 'section', 'section_buttons_content', array( 'label' => __( 'Buttons content', 'openbuilder' ) ) ),
	array(
		'control',
		'share_buttons',
		array(
			'label'       => __( 'Share buttons', 'openbuilder' ),
			'type'        => 'repeater',
			'fields'      => array(
				'__ops' => array(
					array(
						'control',
						'button',
						array(
							'label'   => __( 'Button', 'openbuilder' ),
							'type'    => 'select',
							'options' => array(
								'facebook'      => __( 'Facebook', 'openbuilder' ),
								'twitter'       => __( 'Twitter', 'openbuilder' ),
								'linkedin'      => __( 'LinkedIn', 'openbuilder' ),
								'pinterest'     => __( 'Pinterest', 'openbuilder' ),
								'reddit'        => __( 'Reddit', 'openbuilder' ),
								'vk'            => __( 'VK', 'openbuilder' ),
								'odnoklassniki' => __( 'OK', 'openbuilder' ),
								'tumblr'        => __( 'Tumblr', 'openbuilder' ),
								'digg'          => __( 'Digg', 'openbuilder' ),
								'skype'         => __( 'Skype', 'openbuilder' ),
								'stumbleupon'   => __( 'StumbleUpon', 'openbuilder' ),
								'mix'           => __( 'Mix', 'openbuilder' ),
								'telegram'      => __( 'Telegram', 'openbuilder' ),
								'pocket'        => __( 'Pocket', 'openbuilder' ),
								'xing'          => __( 'XING', 'openbuilder' ),
								'whatsapp'      => __( 'WhatsApp', 'openbuilder' ),
								'email'         => __( 'Email', 'openbuilder' ),
								'print'         => __( 'Print', 'openbuilder' ),
								'x-twitter'     => __( 'X', 'openbuilder' ),
								'threads'       => __( 'Threads', 'openbuilder' ),
							),
							'default' => 'facebook',
						),
					),
					array(
						'control',
						'text',
						array(
							'label'   => __( 'Text', 'openbuilder' ),
							'type'    => 'text',
							'dynamic' => array( 'active' => true ),
							'default' => '',
						),
					),
				),
			),
			'default'     => array(
				array( 'button' => 'facebook' ),
				array( 'button' => 'x-twitter' ),
				array( 'button' => 'linkedin' ),
			),
			'title_field' => '{{{ text || button }}}',
		),
	),
	array(
		'control',
		'view',
		array(
			'label'        => __( 'View', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'icon-text' => __( 'Icon text', 'openbuilder' ),
				'icon'      => __( 'Icon', 'openbuilder' ),
				'text'      => __( 'Text', 'openbuilder' ),
			),
			'default'      => 'icon-text',
			'separator'    => 'before',
			'prefix_class' => 'elementor-share-buttons--view-',
			'render_type'  => 'template',
		),
	),
	array(
		'control',
		'show_label',
		array(
			'label'     => __( 'Show label', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'condition' => array( 'view' => 'icon-text' ),
		),
	),
	array(
		'control',
		'skin',
		array(
			'label'        => __( 'Skin', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'gradient' => __( 'Gradient', 'openbuilder' ),
				'minimal'  => __( 'Minimal', 'openbuilder' ),
				'framed'   => __( 'Framed', 'openbuilder' ),
				'boxed'    => __( 'Boxed', 'openbuilder' ),
				'flat'     => __( 'Flat', 'openbuilder' ),
			),
			'default'      => 'gradient',
			'prefix_class' => 'elementor-share-buttons--skin-',
		),
	),
	array(
		'control',
		'shape',
		array(
			'label'        => __( 'Shape', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'square'  => __( 'Square', 'openbuilder' ),
				'rounded' => __( 'Rounded', 'openbuilder' ),
				'circle'  => __( 'Circle', 'openbuilder' ),
			),
			'default'      => 'square',
			'prefix_class' => 'elementor-share-buttons--shape-',
		),
	),
	array(
		'responsive',
		'columns',
		array(
			'label'           => __( 'Columns', 'openbuilder' ),
			'type'            => 'select',
			'options'         => array(
				__( '0', 'openbuilder' ),
				__( '1', 'openbuilder' ),
				__( '2', 'openbuilder' ),
				__( '3', 'openbuilder' ),
				__( '4', 'openbuilder' ),
				__( '5', 'openbuilder' ),
				__( '6', 'openbuilder' ),
			),
			'prefix_class'    => 'elementor-grid%s-',
			'desktop_default' => '0',
		),
	),
	array(
		'responsive',
		'alignment',
		array(
			'label'     => __( 'Alignment', 'openbuilder' ),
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
			'condition' => array( 'columns' => '0' ),
			'selectors' => array( '{{WRAPPER}}' => '--alignment: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'share_url_type',
		array(
			'label'     => __( 'Share url type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'current_page' => __( 'Current page', 'openbuilder' ),
				'custom'       => __( 'Custom', 'openbuilder' ),
			),
			'default'   => 'current_page',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'share_url',
		array(
			'label'              => __( 'Share url', 'openbuilder' ),
			'type'               => 'url',
			'dynamic'            => array( 'active' => true ),
			'options'            => false,
			'condition'          => array( 'share_url_type' => 'custom' ),
			'show_label'         => false,
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_buttons_style',
		array(
			'label' => __( 'Buttons', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'column_gap',
		array(
			'label'      => __( 'Column gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 10 ),
			'selectors'  => array(
				'{{WRAPPER}}'          => '--grid-side-margin: {{SIZE}}{{UNIT}}; --grid-column-gap: {{SIZE}}{{UNIT}}; --grid-row-gap: {{SIZE}}{{UNIT}}',
				'(tablet) {{WRAPPER}}' => '--grid-side-margin: {{SIZE}}{{UNIT}}; --grid-column-gap: {{SIZE}}{{UNIT}}',
				'(mobile) {{WRAPPER}}' => '--grid-side-margin: {{SIZE}}{{UNIT}}; --grid-column-gap: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'row_gap',
		array(
			'label'      => __( 'Row gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 10 ),
			'selectors'  => array(
				'{{WRAPPER}}'          => '--grid-row-gap: {{SIZE}}{{UNIT}}; --grid-bottom-margin: {{SIZE}}{{UNIT}}',
				'(tablet) {{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}; --grid-bottom-margin: {{SIZE}}{{UNIT}}',
				'(mobile) {{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}; --grid-bottom-margin: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'button_size',
		array(
			'label'     => __( 'Button size', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0.5,
					'max'  => 2,
					'step' => 0.05,
				),
			),
			'selectors' => array( '{{WRAPPER}} .elementor-share-btn' => 'font-size: calc({{SIZE}}{{UNIT}} * 10);' ),
		),
	),
	array(
		'responsive',
		'icon_size',
		array(
			'label'          => __( 'Icon size', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', 'em', 'rem', 'custom' ),
			'range'          => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'default'        => array( 'unit' => 'em' ),
			'tablet_default' => array( 'unit' => 'em' ),
			'mobile_default' => array( 'unit' => 'em' ),
			'selectors'      => array(
				'{{WRAPPER}} .elementor-share-btn__icon' => '--e-share-buttons-icon-size: {{SIZE}}{{UNIT}};',
			),
			'condition'      => array( 'view!' => 'text' ),
		),
	),
	array(
		'responsive',
		'button_height',
		array(
			'label'          => __( 'Button height', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'          => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'default'        => array( 'unit' => 'em' ),
			'tablet_default' => array( 'unit' => 'em' ),
			'mobile_default' => array( 'unit' => 'em' ),
			'selectors'      => array( '{{WRAPPER}} .elementor-share-btn' => 'height: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'border_size',
		array(
			'label'      => __( 'Border size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array( 'size' => 2 ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-share-btn' => 'border-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'skin' => array( 'framed', 'boxed' ) ),
		),
	),
	array(
		'control',
		'color_source',
		array(
			'label'        => __( 'Color source', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'official' => __( 'Official', 'openbuilder' ),
				'custom'   => __( 'Custom', 'openbuilder' ),
			),
			'default'      => 'official',
			'prefix_class' => 'elementor-share-buttons--color-',
			'separator'    => 'before',
		),
	),
	array( 'tabs', 'tabs_button_style', array( 'condition' => array( 'color_source' => 'custom' ) ) ),
	array( 'tab', 'tab_button_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'primary_color',
		array(
			'label'     => __( 'Primary color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}}' => '--e-share-buttons-primary-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'secondary_color',
		array(
			'label'     => __( 'Secondary color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-share-buttons-secondary-color: {{VALUE}}' ),
			'separator' => 'after',
			'condition' => array( 'skin!' => 'framed' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tab_button_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'primary_color_hover',
		array(
			'label'     => __( 'Primary color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-share-btn:hover' => '--e-share-buttons-primary-color: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'secondary_color_hover',
		array(
			'label'     => __( 'Secondary color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-share-btn:hover' => '--e-share-buttons-secondary-color: {{VALUE}}',
			),
			'separator' => 'after',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'typography',
		array(
			'name'     => 'typography',
			'selector' => '{{WRAPPER}} .elementor-share-btn__title',
			'exclude'  => array( 'line_height' ),
		),
	),
	array(
		'control',
		'text_padding',
		array(
			'label'      => __( 'Text padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} a.elementor-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
			'condition'  => array( 'view' => 'text' ),
		),
	),
	array( 'end_section' ),
);
