<?php
/**
 * Controls of the Taxonomy Filter widget, in registration order.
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
	array( 'section', 'section_taxonomy_filter', array( 'label' => __( 'Taxonomy filter', 'openbuilder' ) ) ),
	array(
		'control',
		'selected_element',
		array(
			'label'              => __( 'Selected element', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array( '' => __( 'Choose', 'openbuilder' ) ),
			'label_block'        => true,
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'taxonomy',
		array(
			'label'              => __( 'Taxonomy', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array( '' => __( 'Choose', 'openbuilder' ) ),
			'label_block'        => true,
			'condition'          => array( 'selected_element!' => '' ),
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'direction',
		array(
			'label'                => __( 'Direction', 'openbuilder' ),
			'type'                 => 'select',
			'options'              => array(
				'horizontal' => __( 'Horizontal', 'openbuilder' ),
				'vertical'   => __( 'Vertical', 'openbuilder' ),
			),
			'default'              => 'horizontal',
			'selectors_dictionary' => array(
				'horizontal' => '--e-filter-direction: row;--e-filter-white-space: nowrap;',
				'vertical'   => '--e-filter-direction: column;--e-filter-white-space: initial;',
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}};' ),
			'condition'            => array( 'selected_element!' => '' ),
			'control_type'         => 'content',
		),
	),
	array(
		'responsive',
		'item_alignment_horizontal',
		array(
			'label'                => __( 'Item alignment horizontal', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'   => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-align-start-h',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-align-center-h',
				),
				'end'     => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-align-end-h',
				),
				'stretch' => array(
					'title' => __( 'Stretch', 'openbuilder' ),
					'icon'  => 'eicon-align-stretch-h',
				),
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}};' ),
			'selectors_dictionary' => array(
				'start'   => '--e-filter-justify-content: flex-start; --e-filter-item-width: initial; --e-filter-item-flex-grow: 0;',
				'center'  => '--e-filter-justify-content: center; --e-filter-item-width: initial; --e-filter-item-flex-grow: 0;',
				'end'     => '--e-filter-justify-content: flex-end; --e-filter-item-width: initial; --e-filter-item-flex-grow: 0;',
				'stretch' => '--e-filter-justify-content: initial; --e-filter-item-width: 100%; --e-filter-item-flex-grow: 1;',
			),
			'condition'            => array(
				'direction'         => 'horizontal',
				'selected_element!' => '',
			),
			'frontend_available'   => true,
		),
	),
	array(
		'responsive',
		'title_alignment_horizontal',
		array(
			'label'                => __( 'Title alignment horizontal', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-align-start-h',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-align-center-h',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-align-end-h',
				),
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}};' ),
			'selectors_dictionary' => array(
				'start'  => '--e-filter-item-justify-content: flex-start;',
				'center' => '--e-filter-item-justify-content: center;',
				'end'    => '--e-filter-item-justify-content: flex-end;',
			),
			'condition'            => array(
				'direction'                 => 'horizontal',
				'selected_element!'         => '',
				'item_alignment_horizontal' => 'stretch',
			),
		),
	),
	array(
		'responsive',
		'item_alignment_vertical',
		array(
			'label'                => __( 'Item alignment vertical', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'   => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-align-start-h',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-align-center-h',
				),
				'end'     => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-align-end-h',
				),
				'stretch' => array(
					'title' => __( 'Stretch', 'openbuilder' ),
					'icon'  => 'eicon-align-stretch-h',
				),
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}};' ),
			'selectors_dictionary' => array(
				'start'   => '--e-filter-align-items: flex-start; --e-filter-item-width: initial; --e-filter-item-max-width: calc(100% - calc(var( --e-filter-item-padding )*3 ) ); --e-filter-item-flex-grow: initial; --e-filter-item-box-sizing: initial; --e-filter-item-align-text: start;',
				'center'  => '--e-filter-align-items: center; --e-filter-item-width: initial; --e-filter-item-max-width: calc(100% - calc(var( --e-filter-item-padding )*3 ) ); --e-filter-item-flex-grow: initial; --e-filter-item-box-sizing: initial; --e-filter-item-align-text: center;',
				'end'     => '--e-filter-align-items: flex-end; --e-filter-item-width: initial; --e-filter-item-max-width: calc(100% - calc(var( --e-filter-item-padding )*3 ) ); --e-filter-item-flex-grow: initial; --e-filter-item-box-sizing: initial; --e-filter-item-align-text: end;',
				'stretch' => '--e-filter-align-items: center; --e-filter-item-width: 100%; --e-filter-item-max-width: 100%; --e-filter-item-flex-grow: 1; --e-filter-item-box-sizing: border-box; --e-filter-item-align-text: center;',
			),
			'condition'            => array(
				'direction'         => 'vertical',
				'selected_element!' => '',
			),
		),
	),
	array(
		'responsive',
		'title_alignment_vertical',
		array(
			'label'                => __( 'Title alignment vertical', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-align-start-h',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-align-center-h',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-align-end-h',
				),
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}};' ),
			'selectors_dictionary' => array(
				'start'  => '--e-filter-item-justify-content: flex-start; --e-filter-item-align-items: flex-start; --e-filter-item-align-text: start;',
				'center' => '--e-filter-item-justify-content: center; --e-filter-item-align-items: center; --e-filter-item-align-text: center;',
				'end'    => '--e-filter-item-justify-content: flex-end; --e-filter-item-align-items: flex-end; --e-filter-item-align-text: end;',
			),
			'condition'            => array(
				'direction'               => 'vertical',
				'selected_element!'       => '',
				'item_alignment_vertical' => 'stretch',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_settings',
		array(
			'label'     => __( 'Settings', 'openbuilder' ),
			'condition' => array( 'selected_element!' => '' ),
		),
	),
	array(
		'control',
		'heading_filter_logic',
		array(
			'label' => __( 'Heading filter logic', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'multiple_selection',
		array(
			'label'              => __( 'Multiple selection', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'no',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'logical_combination',
		array(
			'label'              => __( 'Logical combination', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'AND',
			'options'            => array(
				'AND' => __( 'And', 'openbuilder' ),
				'OR'  => __( 'Or', 'openbuilder' ),
			),
			'condition'          => array( 'multiple_selection' => 'yes' ),
			'separator'          => 'after',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'heading_displayed_elements',
		array(
			'label' => __( 'Heading displayed elements', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'show_empty_items',
		array(
			'label'     => __( 'Show empty items', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'no',
		),
	),
	array(
		'control',
		'show_child_taxonomy',
		array(
			'label'     => __( 'Show child taxonomy', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'no',
		),
	),
	array(
		'control',
		'child_taxonomy_depth',
		array(
			'label'     => __( 'Child taxonomy depth', 'openbuilder' ),
			'type'      => 'select',
			'default'   => '1',
			'options'   => array(
				1 => __( '1', 'openbuilder' ),
				2 => __( '2', 'openbuilder' ),
				3 => __( '3', 'openbuilder' ),
				4 => __( '4', 'openbuilder' ),
				5 => __( '5', 'openbuilder' ),
				6 => __( '6', 'openbuilder' ),
			),
			'condition' => array( 'show_child_taxonomy' => 'yes' ),
		),
	),
	array(
		'control',
		'show_first_item',
		array(
			'label'     => __( 'Show first item', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'first_item_title',
		array(
			'label'       => __( 'First item title', 'openbuilder' ),
			'type'        => 'text',
			'default'     => 'All',
			'label_block' => true,
			'dynamic'     => array( 'active' => true ),
			'condition'   => array( 'show_first_item' => 'yes' ),
		),
	),
	array(
		'control',
		'number_of_taxonomies',
		array(
			'label' => __( 'Number of taxonomies', 'openbuilder' ),
			'type'  => 'number',
			'min'   => 1,
		),
	),
	array(
		'responsive',
		'horizontal_scroll',
		array(
			'label'                => __( 'Horizontal scroll', 'openbuilder' ),
			'type'                 => 'select',
			'options'              => array(
				'disable' => __( 'Disable', 'openbuilder' ),
				'enable'  => __( 'Enable', 'openbuilder' ),
			),
			'condition'            => array( 'direction' => 'horizontal' ),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}};' ),
			'selectors_dictionary' => array(
				'enable'  => '--e-filter-wrap: nowrap; --e-filter-overflow-x: scroll;',
				'disable' => '--e-filter-wrap: wrap; --e-filter-overflow-x: initial;',
			),
			'frontend_available'   => true,
			'separator'            => 'before',
			'desktop_default'      => 'disable',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_design_layout',
		array(
			'label' => __( 'Design layout', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'taxonomy_filter_items_space_between',
		array(
			'label'      => __( 'Taxonomy filter items space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-filter-space-between: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'after',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'taxonomy_filter_typography',
			'selector' => '{{WRAPPER}} .e-filter-item',
		),
	),
	array( 'tabs', 'taxonomy_filter_tabs_section' ),
	array( 'tab', 'taxonomy_filter_tabs_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'taxonomy_filter_normal_text_color',
		array(
			'label'     => __( 'Taxonomy filter normal text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-filter-normal-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'taxonomy_filter_normal_text_shadow',
			'selector' => '{{WRAPPER}} .e-filter-item:not( [aria-pressed=true] ):not( :hover )',
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'taxonomy_filter_normal_background',
			'selector' => '{{WRAPPER}} .e-filter-item:not( [aria-pressed=true] ):not( :hover )',
			'exclude'  => array( 'image', 'video' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'taxonomy_filter_normal_border',
			'selector' => '{{WRAPPER}} .e-filter-item:not( [aria-pressed=true] ):not( :hover )',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'taxonomy_filter_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-filter-item:not( [aria-pressed=true] ):not( :hover )',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'taxonomy_filter_tabs_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'taxonomy_filter_hover_text_color',
		array(
			'label'     => __( 'Taxonomy filter hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-filter-hover-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'taxonomy_filter_hover_text_shadow',
			'selector' => '{{WRAPPER}} .e-filter-item:hover:not( [aria-pressed=true] )',
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'taxonomy_filter_hover_background',
			'selector' => '{{WRAPPER}} .e-filter-item:hover:not( [aria-pressed=true] )',
			'exclude'  => array( 'image', 'video' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'taxonomy_filter_hover_border',
			'selector' => '{{WRAPPER}} .e-filter-item:hover:not( [aria-pressed=true] )',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'taxonomy_filter_hover_box_shadow',
			'selector' => '{{WRAPPER}} .e-filter-item:hover:not( [aria-pressed=true] )',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'taxonomy_filter_tabs_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'taxonomy_filter_active_text_color',
		array(
			'label'     => __( 'Taxonomy filter active text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-filter-active-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'taxonomy_filter_active_text_shadow',
			'selector' => '{{WRAPPER}} .e-filter-item[aria-pressed="true"]',
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'taxonomy_filter_active_background',
			'selector' => '{{WRAPPER}} .e-filter-item[aria-pressed="true"]',
			'exclude'  => array( 'image', 'video' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'taxonomy_filter_active_border',
			'selector' => '{{WRAPPER}} .e-filter-item[aria-pressed="true"]',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'taxonomy_filter_active_box_shadow',
			'selector' => '{{WRAPPER}} .e-filter-item[aria-pressed="true"]',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'taxonomy_filter_border_radius',
		array(
			'label'      => __( 'Taxonomy filter border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-filter-item-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'taxonomy_filter_padding',
		array(
			'label'      => __( 'Taxonomy filter padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vm', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-filter-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
);
