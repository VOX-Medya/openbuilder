<?php
/**
 * Controls of the woocommerce-product-title widget, in registration order.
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
	array( 'section', 'section_title', array( 'label' => __( 'Title', 'openbuilder' ) ) ),
	array(
		'control',
		'title',
		array(
			'label'   => __( 'Title', 'openbuilder' ),
			'type'    => 'textarea',
			'dynamic' => array( 'active' => true ),
			'default' => 'Add Your Heading Text Here',
		),
	),
	array(
		'control',
		'link',
		array(
			'label'   => __( 'Link', 'openbuilder' ),
			'type'    => 'url',
			'dynamic' => array( 'active' => true ),
			'default' => array( 'url' => '' ),
		),
	),
	array(
		'control',
		'size',
		array(
			'label'     => __( 'Size', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'default' => __( 'Default', 'openbuilder' ),
				'small'   => __( 'Small', 'openbuilder' ),
				'medium'  => __( 'Medium', 'openbuilder' ),
				'large'   => __( 'Large', 'openbuilder' ),
				'xl'      => __( 'Xl', 'openbuilder' ),
				'xxl'     => __( 'Xxl', 'openbuilder' ),
			),
			'default'   => 'default',
			'condition' => array( 'size!' => 'default' ),
		),
	),
	array(
		'control',
		'header_size',
		array(
			'label'   => __( 'Header size', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				'h1'   => __( 'H1', 'openbuilder' ),
				'h2'   => __( 'H2', 'openbuilder' ),
				'h3'   => __( 'H3', 'openbuilder' ),
				'h4'   => __( 'H4', 'openbuilder' ),
				'h5'   => __( 'H5', 'openbuilder' ),
				'h6'   => __( 'H6', 'openbuilder' ),
				'div'  => __( 'Div', 'openbuilder' ),
				'span' => __( 'Span', 'openbuilder' ),
				'p'    => __( 'P', 'openbuilder' ),
			),
			'default' => 'h2',
		),
	),
	array(
		'control',
		'ally_heading_notice',
		array(
			'raw'  => __( 'Ally heading notice', 'openbuilder' ),
			'type' => 'raw_html',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_title_style',
		array(
			'label' => __( 'Title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'                => __( 'Align', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'   => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'     => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => 'start',
				'right' => 'end',
			),
			'default'              => '',
			'selectors'            => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ),
			'separator'            => 'after',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-heading-title',
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'text_stroke',
			'selector' => '{{WRAPPER}} .elementor-heading-title',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'text_shadow',
			'selector' => '{{WRAPPER}} .elementor-heading-title',
		),
	),
	array(
		'control',
		'blend_mode',
		array(
			'label'     => __( 'Blend mode', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				''            => __( 'Default', 'openbuilder' ),
				'multiply'    => __( 'Multiply', 'openbuilder' ),
				'screen'      => __( 'Screen', 'openbuilder' ),
				'overlay'     => __( 'Overlay', 'openbuilder' ),
				'darken'      => __( 'Darken', 'openbuilder' ),
				'lighten'     => __( 'Lighten', 'openbuilder' ),
				'color-dodge' => __( 'Color dodge', 'openbuilder' ),
				'saturation'  => __( 'Saturation', 'openbuilder' ),
				'color'       => __( 'Color', 'openbuilder' ),
				'difference'  => __( 'Difference', 'openbuilder' ),
				'exclusion'   => __( 'Exclusion', 'openbuilder' ),
				'hue'         => __( 'Hue', 'openbuilder' ),
				'luminosity'  => __( 'Luminosity', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}} .elementor-heading-title' => 'mix-blend-mode: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'separator',
		array(
			'label' => __( 'Separator', 'openbuilder' ),
			'type'  => 'divider',
		),
	),
	array( 'tabs', 'title_colors' ),
	array( 'tab', 'title_colors_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'title_color',
		array(
			'label'     => __( 'Title color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-heading-title' => 'color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'title_colors_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'title_hover_color',
		array(
			'label'     => __( 'Title hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-heading-title a:hover, {{WRAPPER}} .elementor-heading-title a:focus' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'title_hover_color_transition_duration',
		array(
			'label'      => __( 'Title hover color transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 's' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-heading-title a' => 'transition-duration: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'update',
		'title',
		array(
			'dynamic' => array(
				'default' => '[elementor-tag id="" name="woocommerce-product-title-tag" settings="%7B%22product_id%22%3Afalse%2C%22before%22%3A%22%22%2C%22after%22%3A%22%22%2C%22fallback%22%3A%22%22%7D"]',
			),
		),
		array( 'recursive' => true ),
	),
	array( 'update', 'header_size', array( 'default' => 'h1' ) ),
);
