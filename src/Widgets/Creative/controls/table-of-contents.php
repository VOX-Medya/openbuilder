<?php
/**
 * Controls of the Table Of Contents widget, in registration order.
 *
 * Control IDs, defaults, selectors and conditions follow the saved data
 * format, so existing pages keep their look.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$minimized_on_options = array();

foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $breakpoint_key => $breakpoint ) {
	if ( 'widescreen' === $breakpoint_key ) {
		continue;
	}

	$minimized_on_options[ $breakpoint_key ] = sprintf(
		/* translators: 1: Breakpoint label, 2: Comparison operator, 3: Breakpoint value in pixels. */
		esc_html__( '%1$s (%2$s %3$dpx)', 'openbuilder' ),
		$breakpoint->get_label(),
		'<',
		$breakpoint->get_value()
	);
}

$minimized_on_options['desktop'] = esc_html__( 'Desktop (or smaller)', 'openbuilder' );

return array(
	array( 'section', 'table_of_contents', array( 'label' => __( 'Table of contents', 'openbuilder' ) ) ),
	array(
		'control',
		'title',
		array(
			'label'       => __( 'Title', 'openbuilder' ),
			'type'        => 'text',
			'dynamic'     => array( 'active' => true ),
			'label_block' => true,
			'default'     => 'Table of Contents',
		),
	),
	array(
		'control',
		'html_tag',
		array(
			'label'   => __( 'Html tag', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				'h2'  => __( 'H2', 'openbuilder' ),
				'h3'  => __( 'H3', 'openbuilder' ),
				'h4'  => __( 'H4', 'openbuilder' ),
				'h5'  => __( 'H5', 'openbuilder' ),
				'h6'  => __( 'H6', 'openbuilder' ),
				'div' => __( 'Div', 'openbuilder' ),
			),
			'default' => 'h4',
		),
	),
	array( 'tabs', 'include_exclude_tags', array( 'separator' => 'before' ) ),
	array( 'tab', 'include', array( 'label' => __( 'Include', 'openbuilder' ) ) ),
	array(
		'control',
		'headings_by_tags',
		array(
			'label'              => __( 'Headings by tags', 'openbuilder' ),
			'type'               => 'select2',
			'multiple'           => true,
			'default'            => array( 'h2', 'h3', 'h4', 'h5', 'h6' ),
			'options'            => array(
				'h1' => __( 'H1', 'openbuilder' ),
				'h2' => __( 'H2', 'openbuilder' ),
				'h3' => __( 'H3', 'openbuilder' ),
				'h4' => __( 'H4', 'openbuilder' ),
				'h5' => __( 'H5', 'openbuilder' ),
				'h6' => __( 'H6', 'openbuilder' ),
			),
			'label_block'        => true,
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'container',
		array(
			'label'              => __( 'Container', 'openbuilder' ),
			'type'               => 'text',
			'label_block'        => true,
			'frontend_available' => true,
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'exclude', array( 'label' => __( 'Exclude', 'openbuilder' ) ) ),
	array(
		'control',
		'exclude_headings_by_selector',
		array(
			'label'              => __( 'Exclude headings by selector', 'openbuilder' ),
			'type'               => 'text',
			'default'            => array(),
			'label_block'        => true,
			'frontend_available' => true,
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'marker_view',
		array(
			'label'              => __( 'Marker view', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'numbers',
			'options'            => array(
				'numbers' => __( 'Numbers', 'openbuilder' ),
				'bullets' => __( 'Bullets', 'openbuilder' ),
			),
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'icon',
		array(
			'label'                  => __( 'Icon', 'openbuilder' ),
			'type'                   => 'icons',
			'default'                => array(
				'value'   => 'fas fa-circle',
				'library' => 'fa-solid',
			),
			'recommended'            => array(
				'fa-solid'   => array( 'circle', 'dot-circle', 'square-full' ),
				'fa-regular' => array( 'circle', 'dot-circle', 'square-full' ),
			),
			'condition'              => array( 'marker_view' => 'bullets' ),
			'skin'                   => 'inline',
			'label_block'            => false,
			'exclude_inline_options' => array( 'svg' ),
			'frontend_available'     => true,
		),
	),
	array(
		'control',
		'no_headings_message',
		array(
			'label'              => __( 'No headings message', 'openbuilder' ),
			'type'               => 'text',
			'default'            => 'No headings were found on this page.',
			'dynamic'            => array( 'active' => true ),
			'label_block'        => true,
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array( 'section', 'additional_options', array( 'label' => __( 'Additional options', 'openbuilder' ) ) ),
	array(
		'control',
		'word_wrap',
		array(
			'label'        => __( 'Word wrap', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'ellipsis',
			'prefix_class' => 'elementor-toc--content-',
		),
	),
	array(
		'control',
		'minimize_box',
		array(
			'label'              => __( 'Minimize box', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'frontend_available' => true,
			'separator'          => 'before',
		),
	),
	array(
		'control',
		'expand_icon',
		array(
			'label'       => __( 'Expand icon', 'openbuilder' ),
			'type'        => 'icons',
			'default'     => array(
				'value'   => 'fas fa-chevron-down',
				'library' => 'fa-solid',
			),
			'recommended' => array(
				'fa-solid'   => array(
					'chevron-down',
					'angle-down',
					'angle-double-down',
					'caret-down',
					'caret-square-down',
				),
				'fa-regular' => array( 'caret-square-down' ),
			),
			'skin'        => 'inline',
			'label_block' => false,
			'condition'   => array( 'minimize_box' => 'yes' ),
		),
	),
	array(
		'control',
		'collapse_icon',
		array(
			'label'       => __( 'Collapse icon', 'openbuilder' ),
			'type'        => 'icons',
			'default'     => array(
				'value'   => 'fas fa-chevron-up',
				'library' => 'fa-solid',
			),
			'recommended' => array(
				'fa-solid'   => array( 'chevron-up', 'angle-up', 'angle-double-up', 'caret-up', 'caret-square-up' ),
				'fa-regular' => array( 'caret-square-up' ),
			),
			'skin'        => 'inline',
			'label_block' => false,
			'condition'   => array( 'minimize_box' => 'yes' ),
		),
	),
	array(
		'control',
		'minimized_on',
		array(
			'label'              => __( 'Minimized on', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'tablet',
			'options'            => $minimized_on_options,
			'prefix_class'       => 'elementor-toc--minimized-on-',
			'condition'          => array( 'minimize_box!' => '' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'hierarchical_view',
		array(
			'label'              => __( 'Hierarchical view', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'frontend_available' => true,
			'separator'          => 'before',
		),
	),
	array(
		'control',
		'collapse_subitems',
		array(
			'label'              => __( 'Collapse subitems', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'condition'          => array( 'hierarchical_view' => 'yes' ),
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'box_style',
		array(
			'label' => __( 'Box', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'background_color',
		array(
			'label'     => __( 'Background color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}}' => '--box-background-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'border_color',
		array(
			'label'     => __( 'Border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--box-border-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'loader_color',
		array(
			'label'     => __( 'Loader color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-toc__spinner' => 'color: {{VALUE}}; fill: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'border_width',
		array(
			'label'      => __( 'Border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--box-border-width: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'border_radius',
		array(
			'label'      => __( 'Border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--box-border-radius: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'header_separator_width',
		array(
			'label'      => __( 'Header separator width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--separator-width: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'padding',
		array(
			'label'      => __( 'Padding', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--box-padding: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'min_height',
		array(
			'label'              => __( 'Min height', 'openbuilder' ),
			'type'               => 'slider',
			'size_units'         => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'              => array(
				'px'  => array( 'max' => 1000 ),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
			),
			'selectors'          => array( '{{WRAPPER}}' => '--box-min-height: {{SIZE}}{{UNIT}}' ),
			'frontend_available' => true,
			'separator'          => 'after',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_shadow',
			'selector' => '{{WRAPPER}}',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'header_style',
		array(
			'label' => __( 'Header', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'header_text_align',
		array(
			'label'     => __( 'Header text align', 'openbuilder' ),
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
			'default'   => 'start',
			'classes'   => 'elementor-control-start-end',
			'selectors' => array( '{{WRAPPER}} .elementor-toc__header-title' => 'text-align: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'header_background_color',
		array(
			'label'     => __( 'Header background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--header-background-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'header_text_color',
		array(
			'label'     => __( 'Header text color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}}' => '--header-color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'header_typography',
			'selector' => '{{WRAPPER}} .elementor-toc__header, {{WRAPPER}} .elementor-toc__header-title',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
		),
	),
	array(
		'control',
		'toggle_button_color',
		array(
			'label'     => __( 'Toggle button color', 'openbuilder' ),
			'type'      => 'color',
			'condition' => array( 'minimize_box' => 'yes' ),
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-color: {{VALUE}}' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'toggle_button_position',
		array(
			'label'     => __( 'Toggle button position', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'row-reverse' => array(
					'title' => __( 'Row reverse', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'row'         => array(
					'title' => __( 'Row', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'default'   => 'row',
			'toggle'    => false,
			'classes'   => 'elementor-control-start-end',
			'selectors' => array( '{{WRAPPER}} .elementor-toc__header' => 'flex-direction: {{VALUE}};' ),
			'condition' => array( 'minimize_box' => 'yes' ),
		),
	),
	array(
		'responsive',
		'heading_gap',
		array(
			'label'      => __( 'Heading gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array( 'px' => array( 'max' => 100 ) ),
			'selectors'  => array( '{{WRAPPER}} .elementor-toc__header' => 'column-gap: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'minimize_box' => 'yes' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'list_style',
		array(
			'label' => __( 'List', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'max_height',
		array(
			'label'      => __( 'Max height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 1000 ),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--toc-body-max-height: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'list_typography',
			'selector' => '{{WRAPPER}} .elementor-toc__list-item',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'responsive',
		'list_indent',
		array(
			'label'      => __( 'List indent', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'unit' => 'em' ),
			'selectors'  => array( '{{WRAPPER}}' => '--nested-list-indent: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'tabs', 'item_text_style' ),
	array( 'tab', 'normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'item_text_color_normal',
		array(
			'label'     => __( 'Item text color normal', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'selectors' => array( '{{WRAPPER}}' => '--item-text-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'item_text_underline_normal',
		array(
			'label'     => __( 'Item text underline normal', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'selectors' => array( '{{WRAPPER}}' => '--item-text-decoration: underline' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'item_text_color_hover',
		array(
			'label'     => __( 'Item text color hover', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=accent' ),
			'selectors' => array( '{{WRAPPER}}' => '--item-text-hover-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'item_text_underline_hover',
		array(
			'label'     => __( 'Item text underline hover', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'selectors' => array( '{{WRAPPER}}' => '--item-text-hover-decoration: underline' ),
		),
	),
	array(
		'control',
		'item_text_hover_transition_duration',
		array(
			'label'      => __( 'Item text hover transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 'ms' ),
			'selectors'  => array( '{{WRAPPER}}' => '--item-text-transition-duration: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'item_text_color_active',
		array(
			'label'     => __( 'Item text color active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--item-text-active-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'item_text_underline_active',
		array(
			'label'     => __( 'Item text underline active', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'selectors' => array( '{{WRAPPER}}' => '--item-text-active-decoration: underline' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'heading_marker',
		array(
			'label'     => __( 'Heading marker', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'marker_color',
		array(
			'label'     => __( 'Marker color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'selectors' => array( '{{WRAPPER}}' => '--marker-color: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'marker_size',
		array(
			'label'      => __( 'Marker size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--marker-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_section' ),
);
