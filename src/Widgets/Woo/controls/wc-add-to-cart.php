<?php
/**
 * Controls of the wc-add-to-cart widget, in registration order.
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
	array( 'section', 'section_product', array( 'label' => __( 'Product', 'openbuilder' ) ) ),
	array(
		'control',
		'product_id',
		array(
			'label'        => __( 'Product id', 'openbuilder' ),
			'type'         => 'query',
			'options'      => array(),
			'label_block'  => true,
			'autocomplete' => array(
				'object' => 'post',
				'query'  => array( 'post_type' => array( 'product' ) ),
			),
		),
	),
	array(
		'control',
		'show_quantity',
		array(
			'label'     => __( 'Show quantity', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
		),
	),
	array(
		'control',
		'quantity',
		array(
			'label'     => __( 'Quantity', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 1,
			'condition' => array( 'show_quantity' => '' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_button', array( 'label' => __( 'Button', 'openbuilder' ) ) ),
	array(
		'control',
		'button_type',
		array(
			'label'        => __( 'Button type', 'openbuilder' ),
			'type'         => 'select',
			'default'      => '',
			'options'      => array(
				''        => __( 'Default', 'openbuilder' ),
				'info'    => __( 'Info', 'openbuilder' ),
				'success' => __( 'Success', 'openbuilder' ),
				'warning' => __( 'Warning', 'openbuilder' ),
				'danger'  => __( 'Danger', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-button-',
			'condition'    => array(),
		),
	),
	array(
		'control',
		'text',
		array(
			'label'     => __( 'Text', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => 'Click here',
			'condition' => array(),
		),
	),
	array(
		'control',
		'link',
		array(
			'label'     => __( 'Link', 'openbuilder' ),
			'type'      => 'url',
			'dynamic'   => array( 'active' => true ),
			'default'   => array( 'url' => '#' ),
			'condition' => array(),
		),
	),
	array(
		'control',
		'size',
		array(
			'label'          => __( 'Size', 'openbuilder' ),
			'type'           => 'select',
			'default'        => 'sm',
			'options'        => array(
				'xs' => __( 'Xs', 'openbuilder' ),
				'sm' => __( 'Sm', 'openbuilder' ),
				'md' => __( 'Md', 'openbuilder' ),
				'lg' => __( 'Lg', 'openbuilder' ),
				'xl' => __( 'Xl', 'openbuilder' ),
			),
			'style_transfer' => true,
			'condition'      => array( 'size[value]!' => 'sm' ),
		),
	),
	array(
		'control',
		'selected_icon',
		array(
			'label'                       => __( 'Selected icon', 'openbuilder' ),
			'type'                        => 'icons',
			'fa4compatibility'            => 'icon',
			'skin'                        => 'inline',
			'label_block'                 => false,
			'condition'                   => array(),
			'icon_exclude_inline_options' => array(),
		),
	),
	array(
		'control',
		'icon_align',
		array(
			'label'                => __( 'Icon align', 'openbuilder' ),
			'type'                 => 'choose',
			'default'              => 'row',
			'options'              => array(
				'row'         => array(
					'title' => __( 'Row', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'row-reverse' => array(
					'title' => __( 'Row reverse', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => 'row',
				'right' => 'row-reverse',
			),
			'selectors'            => array( '{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};' ),
			'condition'            => array(
				'text!'                 => '',
				'selected_icon[value]!' => '',
			),
		),
	),
	array(
		'control',
		'icon_indent',
		array(
			'label'      => __( 'Icon indent', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'gap: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array(
				'text!'                 => '',
				'selected_icon[value]!' => '',
			),
		),
	),
	array(
		'control',
		'button_css_id',
		array(
			'label'     => __( 'Button css id', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => '',
			'separator' => 'before',
			'condition' => array(),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style',
		array(
			'label' => __( 'Style', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'           => __( 'Align', 'openbuilder' ),
			'type'            => 'choose',
			'options'         => array(
				'left'    => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'right'   => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-h-align-stretch',
				),
			),
			'prefix_class'    => 'elementor%s-align-',
			'condition'       => array(),
			'desktop_default' => '',
		),
	),
	array(
		'responsive',
		'content_align',
		array(
			'label'     => __( 'Content align', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'start'         => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'        => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'           => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'space-between' => array(
					'title' => __( 'Space between', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'default'   => '',
			'classes'   => 'elementor-control-start-end',
			'selectors' => array(
				'{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'justify-content: {{VALUE}};',
			),
			'condition' => array( 'align' => 'justify' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'typography',
			'global'    => array( 'default' => 'globals/typography?id=accent' ),
			'selector'  => '{{WRAPPER}} .elementor-button',
			'condition' => array(),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'      => 'text_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button',
			'condition' => array(),
		),
	),
	array( 'tabs', 'tabs_button_style', array( 'condition' => array() ) ),
	array(
		'tab',
		'tab_button_normal',
		array(
			'label'     => __( 'Normal', 'openbuilder' ),
			'condition' => array(),
		),
	),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}} .elementor-button' => 'fill: {{VALUE}}; color: {{VALUE}};' ),
			'condition' => array(),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-button',
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'global' => array( 'default' => 'globals/colors?id=accent' ) ),
			),
			'condition'      => array(),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'button_box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button',
			'condition' => array(),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'tab_button_hover',
		array(
			'label'     => __( 'Hover', 'openbuilder' ),
			'condition' => array(),
		),
	),
	array(
		'control',
		'hover_color',
		array(
			'label'     => __( 'Hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus' => 'color: {{VALUE}};',
				'{{WRAPPER}} .elementor-button:hover svg, {{WRAPPER}} .elementor-button:focus svg' => 'fill: {{VALUE}};',
			),
			'condition' => array(),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_background_hover',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus',
			'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
			'condition'      => array(),
		),
	),
	array(
		'control',
		'button_hover_border_color',
		array(
			'label'     => __( 'Button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus' => 'border-color: {{VALUE}};',
			),
			'condition' => array(),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'button_hover_box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus',
			'condition' => array(),
		),
	),
	array(
		'control',
		'button_hover_transition_duration',
		array(
			'label'      => __( 'Button hover transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 's' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-button' => 'transition-duration: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'hover_animation',
		array(
			'label'     => __( 'Hover animation', 'openbuilder' ),
			'type'      => 'hover_animation',
			'condition' => array(),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'border',
			'selector'  => '{{WRAPPER}} .elementor-button',
			'separator' => 'before',
			'condition' => array(),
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
				'{{WRAPPER}} .elementor-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array(),
		),
	),
	array(
		'responsive',
		'text_padding',
		array(
			'label'      => __( 'Text padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
			'condition'  => array(),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_layout',
		array(
			'label' => __( 'Layout', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	array(
		'control',
		'layout',
		array(
			'label'        => __( 'Layout', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				''        => __( 'Default', 'openbuilder' ),
				'stacked' => __( 'Stacked', 'openbuilder' ),
				'auto'    => __( 'Auto', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-add-to-cart--layout-',
			'render_type'  => 'template',
		),
	),
	array( 'end_section' ),
	array(
		'update',
		'link',
		array(
			'type'    => 'hidden',
			'default' => array( 'url' => '' ),
		),
	),
	array( 'update', 'text', array( 'default' => 'Add to Cart' ) ),
	array( 'update_responsive', 'align', array( 'prefix_class' => 'elementor-add-to-cart%s--align-' ) ),
	array(
		'update',
		'selected_icon',
		array(
			'default' => array(
				'value'   => 'fas fa-shopping-cart',
				'library' => 'fa-solid',
			),
		),
	),
	array( 'update', 'size', array( 'condition' => array( 'show_quantity' => '' ) ) ),
);
