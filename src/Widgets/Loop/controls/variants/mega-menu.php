<?php
/**
 * Control entries of the mega-menu widget that differ on right-to-left sites
 * and when the optimized markup feature is off, by entry index.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'rtl'        => array(
		6   => array(
			'responsive',
			'item_position_horizontal',
			array(
				'label'                => __( 'Item position horizontal', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
					'stretch' => array(
						'title' => __( 'Stretch', 'openbuilder' ),
						'icon'  => 'eicon-align-stretch-h',
					),
				),
				'selectors_dictionary' => array(
					'start'   => '--n-menu-heading-justify-content: initial; --n-menu-title-flex-grow: initial; --n-menu-title-justify-content: initial; --n-menu-title-justify-content-mobile: initial;',
					'center'  => '--n-menu-heading-justify-content: center; --n-menu-title-flex-grow: initial; --n-menu-title-justify-content: initial; --n-menu-title-justify-content-mobile: center;',
					'end'     => '--n-menu-heading-justify-content: flex-end; --n-menu-title-flex-grow: initial; --n-menu-title-justify-content: initial; --n-menu-title-justify-content-mobile: flex-end;',
					'stretch' => '--n-menu-heading-justify-content: space-between; --n-menu-title-flex-grow: 1; --n-menu-title-justify-content: center; --n-menu-title-justify-content-mobile: center;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'condition'            => array( 'item_layout' => 'horizontal' ),
				'frontend_available'   => true,
			),
		),
		7   => array(
			'responsive',
			'item_position_dropdown',
			array(
				'label'                => __( 'Item position dropdown', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
				),
				'selectors_dictionary' => array(
					'start'  => '--n-menu-title-justify-content: initial;  --n-menu-title-justify-content-mobile: initial;',
					'center' => '--n-menu-title-justify-content: center; --n-menu-title-justify-content-mobile: center;',
					'end'    => '--n-menu-title-justify-content: flex-end; --n-menu-title-justify-content-mobile: flex-end;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'condition'            => array( 'item_layout' => 'dropdown' ),
			),
		),
		19  => array(
			'responsive',
			'toggle_align',
			array(
				'label'     => __( 'Toggle align', 'openbuilder' ),
				'type'      => 'choose',
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Flex start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center'     => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Flex end', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
				),
				'selectors' => array( '{{WRAPPER}}' => '--n-menu-toggle-align: {{VALUE}}' ),
			),
		),
		75  => array(
			'responsive',
			'icon_position',
			array(
				'label'                => __( 'Icon position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'block-start'  => array(
						'title' => __( 'Block start', 'openbuilder' ),
						'icon'  => 'eicon-v-align-top',
					),
					'inline-end'   => array(
						'title' => __( 'Inline end', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'block-end'    => array(
						'title' => __( 'Block end', 'openbuilder' ),
						'icon'  => 'eicon-v-align-bottom',
					),
					'inline-start' => array(
						'title' => __( 'Inline start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'block-start'  => '--n-menu-title-direction: column; --n-menu-icon-order: initial; --n-menu-icon-align-items: flex-end; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'inline-end'   => '--n-menu-title-direction: row; --n-menu-icon-order: 1; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
					'block-end'    => '--n-menu-title-direction: column; --n-menu-icon-order: 1; --n-menu-icon-align-items: flex-start; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'inline-start' => '--n-menu-title-direction: row; --n-menu-icon-order: initial; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
					'top'          => '--n-menu-title-direction: column; --n-menu-icon-order: initial; --n-menu-icon-align-items: flex-end; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'end'          => '--n-menu-title-direction: row; --n-menu-icon-order: 1; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
					'bottom'       => '--n-menu-title-direction: column; --n-menu-icon-order: 1; --n-menu-icon-align-items: flex-start; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'start'        => '--n-menu-title-direction: row; --n-menu-icon-order: initial; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			),
		),
		139 => array(
			'responsive',
			'content_padding',
			array(
				'label'      => __( 'Content padding', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array(
					':where( {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}};',
					':where( [data-core-v316-plus=\'true\'] .elementor-element.elementor-widget-n-menu > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-block-start: {{TOP}}{{UNIT}}; --padding-inline-end: {{LEFT}}{{UNIT}}; --padding-block-end: {{BOTTOM}}{{UNIT}}; --padding-inline-start: {{RIGHT}}{{UNIT}};',
				),
				'separator'  => 'before',
			),
		),
		158 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_dropdown_box_border',
				'fields_options' => array(
					'border' => array(
						'selectors' => array( '{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-style: {{VALUE}}' ),
					),
					'color'  => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-color: {{VALUE}}' ),
					),
					'width'  => array(
						'label'     => __( 'Width', 'openbuilder' ),
						'selectors' => array(
							'{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-block-start-width: {{TOP}}{{UNIT}}; --n-menu-dropdown-content-box-border-inline-end-width: {{LEFT}}{{UNIT}}; --n-menu-dropdown-content-box-border-block-end-width: {{BOTTOM}}{{UNIT}}; --n-menu-dropdown-content-box-border-inline-start-width: {{RIGHT}}{{UNIT}};',
						),
					),
				),
			),
		),
	),
	'markup'     => array(
		40  => array(
			'group',
			'typography',
			array(
				'name'           => 'menu_item_title_typography',
				'global'         => array( 'default' => 'globals/typography?id=accent' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title, {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title > .e-n-menu-title-container, {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title > .e-n-menu-title-container > span',
				'fields_options' => array(
					'font_size'   => array(
						'selectors' => array( '{{WRAPPER}}' => '--n-menu-title-font-size: {{SIZE}}{{UNIT}}' ),
					),
					'line_height' => array( 'selectors' => array( '{{SELECTOR}}' => '--n-menu-title-line-height: {{SIZE}}' ) ),
				),
			),
		),
		44  => array(
			'group',
			'text-shadow',
			array(
				'name'           => 'menu_item_title_text_shadow_normal',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
				'fields_options' => array(
					'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
				),
			),
		),
		45  => array(
			'group',
			'background',
			array(
				'name'           => 'menu_item_title_background_color',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		46  => array(
			'group',
			'border',
			array(
				'name'           => 'menu_item_title_box_border',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		47  => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_item_title_box_shadow',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
			),
		),
		56  => array(
			'group',
			'text-shadow',
			array(
				'name'           => 'menu_item_title_text_shadow_hover',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
				'fields_options' => array(
					'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
				),
			),
		),
		57  => array(
			'group',
			'background',
			array(
				'name'           => 'menu_item_title_background_color_hover',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		58  => array(
			'group',
			'border',
			array(
				'name'           => 'menu_item_title_box_border_hover',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		59  => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_item_title_box_shadow_hover',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
			),
		),
		65  => array(
			'group',
			'text-shadow',
			array(
				'name'           => 'menu_item_title_text_shadow_active',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array(
					'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
				),
			),
		),
		66  => array(
			'group',
			'background',
			array(
				'name'           => 'menu_item_title_background_color_active',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		67  => array(
			'group',
			'border',
			array(
				'name'           => 'menu_item_title_box_border_active',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		68  => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_item_title_box_shadow_active',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			),
		),
		71  => array(
			'responsive',
			'menu_item_title_border_radius',
			array(
				'label'      => __( 'Menu item title border radius', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'separator'  => 'before',
			),
		),
		112 => array(
			'group',
			'background',
			array(
				'name'           => 'menu_toggle_icon_background_color_normal',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		113 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_toggle_icon_border_normal',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		114 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_toggle_icon_box_shadow_normal',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
			),
		),
		118 => array(
			'group',
			'background',
			array(
				'name'           => 'menu_toggle_icon_background_color_hover',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		119 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_toggle_icon_border_hover',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		120 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_toggle_icon_box_shadow_hover',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
			),
		),
		125 => array(
			'group',
			'background',
			array(
				'name'           => 'menu_toggle_icon_background_color_active',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		126 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_toggle_icon_border_active',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		127 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_toggle_icon_box_shadow_active',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
			),
		),
		135 => array(
			'group',
			'background',
			array(
				'name'           => 'content_background_color',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => ':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		136 => array(
			'group',
			'border',
			array(
				'name'           => 'content_border',
				'selector'       => ':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		137 => array(
			'responsive',
			'content_border_radius',
			array(
				'label'      => __( 'Content border radius', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			),
		),
		138 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'content_shadow',
				'selector' => ':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
			),
		),
		139 => array(
			'responsive',
			'content_padding',
			array(
				'label'      => __( 'Content padding', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array(
					':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}};',
					':where( [data-core-v316-plus=\'true\'] .elementor-element.elementor-widget-n-menu > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-block-start: {{TOP}}{{UNIT}}; --padding-inline-end: {{RIGHT}}{{UNIT}}; --padding-block-end: {{BOTTOM}}{{UNIT}}; --padding-inline-start: {{LEFT}}{{UNIT}};',
				),
				'separator'  => 'before',
			),
		),
		147 => array(
			'group',
			'background',
			array(
				'name'           => 'dropdown_menu_item_background_color_normal',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current )',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		148 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'dropdown_menu_item_box_shadow_normal',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current )',
			),
		),
		152 => array(
			'group',
			'background',
			array(
				'name'           => 'dropdown_menu_item_background_color_active',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		153 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'dropdown_menu_item_box_shadow_active',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			),
		),
	),
	'rtl-markup' => array(
		6   => array(
			'responsive',
			'item_position_horizontal',
			array(
				'label'                => __( 'Item position horizontal', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'   => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center'  => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'     => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
					'stretch' => array(
						'title' => __( 'Stretch', 'openbuilder' ),
						'icon'  => 'eicon-align-stretch-h',
					),
				),
				'selectors_dictionary' => array(
					'start'   => '--n-menu-heading-justify-content: initial; --n-menu-title-flex-grow: initial; --n-menu-title-justify-content: initial; --n-menu-title-justify-content-mobile: initial;',
					'center'  => '--n-menu-heading-justify-content: center; --n-menu-title-flex-grow: initial; --n-menu-title-justify-content: initial; --n-menu-title-justify-content-mobile: center;',
					'end'     => '--n-menu-heading-justify-content: flex-end; --n-menu-title-flex-grow: initial; --n-menu-title-justify-content: initial; --n-menu-title-justify-content-mobile: flex-end;',
					'stretch' => '--n-menu-heading-justify-content: space-between; --n-menu-title-flex-grow: 1; --n-menu-title-justify-content: center; --n-menu-title-justify-content-mobile: center;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'condition'            => array( 'item_layout' => 'horizontal' ),
				'frontend_available'   => true,
			),
		),
		7   => array(
			'responsive',
			'item_position_dropdown',
			array(
				'label'                => __( 'Item position dropdown', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'start'  => array(
						'title' => __( 'Start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center' => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-align-center-h',
					),
					'end'    => array(
						'title' => __( 'End', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
				),
				'selectors_dictionary' => array(
					'start'  => '--n-menu-title-justify-content: initial;  --n-menu-title-justify-content-mobile: initial;',
					'center' => '--n-menu-title-justify-content: center; --n-menu-title-justify-content-mobile: center;',
					'end'    => '--n-menu-title-justify-content: flex-end; --n-menu-title-justify-content-mobile: flex-end;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
				'condition'            => array( 'item_layout' => 'dropdown' ),
			),
		),
		19  => array(
			'responsive',
			'toggle_align',
			array(
				'label'     => __( 'Toggle align', 'openbuilder' ),
				'type'      => 'choose',
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Flex start', 'openbuilder' ),
						'icon'  => 'eicon-align-end-h',
					),
					'center'     => array(
						'title' => __( 'Center', 'openbuilder' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Flex end', 'openbuilder' ),
						'icon'  => 'eicon-align-start-h',
					),
				),
				'selectors' => array( '{{WRAPPER}}' => '--n-menu-toggle-align: {{VALUE}}' ),
			),
		),
		40  => array(
			'group',
			'typography',
			array(
				'name'           => 'menu_item_title_typography',
				'global'         => array( 'default' => 'globals/typography?id=accent' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title, {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title > .e-n-menu-title-container, {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title > .e-n-menu-title-container > span',
				'fields_options' => array(
					'font_size'   => array(
						'selectors' => array( '{{WRAPPER}}' => '--n-menu-title-font-size: {{SIZE}}{{UNIT}}' ),
					),
					'line_height' => array( 'selectors' => array( '{{SELECTOR}}' => '--n-menu-title-line-height: {{SIZE}}' ) ),
				),
			),
		),
		44  => array(
			'group',
			'text-shadow',
			array(
				'name'           => 'menu_item_title_text_shadow_normal',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
				'fields_options' => array(
					'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
				),
			),
		),
		45  => array(
			'group',
			'background',
			array(
				'name'           => 'menu_item_title_background_color',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		46  => array(
			'group',
			'border',
			array(
				'name'           => 'menu_item_title_box_border',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		47  => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_item_title_box_shadow',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
			),
		),
		56  => array(
			'group',
			'text-shadow',
			array(
				'name'           => 'menu_item_title_text_shadow_hover',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
				'fields_options' => array(
					'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
				),
			),
		),
		57  => array(
			'group',
			'background',
			array(
				'name'           => 'menu_item_title_background_color_hover',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		58  => array(
			'group',
			'border',
			array(
				'name'           => 'menu_item_title_box_border_hover',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		59  => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_item_title_box_shadow_hover',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
			),
		),
		65  => array(
			'group',
			'text-shadow',
			array(
				'name'           => 'menu_item_title_text_shadow_active',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array(
					'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
				),
			),
		),
		66  => array(
			'group',
			'background',
			array(
				'name'           => 'menu_item_title_background_color_active',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		67  => array(
			'group',
			'border',
			array(
				'name'           => 'menu_item_title_box_border_active',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		68  => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_item_title_box_shadow_active',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			),
		),
		71  => array(
			'responsive',
			'menu_item_title_border_radius',
			array(
				'label'      => __( 'Menu item title border radius', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					'{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
				'separator'  => 'before',
			),
		),
		75  => array(
			'responsive',
			'icon_position',
			array(
				'label'                => __( 'Icon position', 'openbuilder' ),
				'type'                 => 'choose',
				'options'              => array(
					'block-start'  => array(
						'title' => __( 'Block start', 'openbuilder' ),
						'icon'  => 'eicon-v-align-top',
					),
					'inline-end'   => array(
						'title' => __( 'Inline end', 'openbuilder' ),
						'icon'  => 'eicon-h-align-left',
					),
					'block-end'    => array(
						'title' => __( 'Block end', 'openbuilder' ),
						'icon'  => 'eicon-v-align-bottom',
					),
					'inline-start' => array(
						'title' => __( 'Inline start', 'openbuilder' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'block-start'  => '--n-menu-title-direction: column; --n-menu-icon-order: initial; --n-menu-icon-align-items: flex-end; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'inline-end'   => '--n-menu-title-direction: row; --n-menu-icon-order: 1; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
					'block-end'    => '--n-menu-title-direction: column; --n-menu-icon-order: 1; --n-menu-icon-align-items: flex-start; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'inline-start' => '--n-menu-title-direction: row; --n-menu-icon-order: initial; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
					'top'          => '--n-menu-title-direction: column; --n-menu-icon-order: initial; --n-menu-icon-align-items: flex-end; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'end'          => '--n-menu-title-direction: row; --n-menu-icon-order: 1; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
					'bottom'       => '--n-menu-title-direction: column; --n-menu-icon-order: 1; --n-menu-icon-align-items: flex-start; --n-menu-title-justify-content: center; --n-menu-title-align-items-toggle: initial;',
					'start'        => '--n-menu-title-direction: row; --n-menu-icon-order: initial; --n-menu-icon-align-items: initial; --n-menu-title-justify-content: initial; --n-menu-title-align-items-toggle: center;',
				),
				'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			),
		),
		112 => array(
			'group',
			'background',
			array(
				'name'           => 'menu_toggle_icon_background_color_normal',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		113 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_toggle_icon_border_normal',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		114 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_toggle_icon_box_shadow_normal',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
			),
		),
		118 => array(
			'group',
			'background',
			array(
				'name'           => 'menu_toggle_icon_background_color_hover',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		119 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_toggle_icon_border_hover',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		120 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_toggle_icon_box_shadow_hover',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
			),
		),
		125 => array(
			'group',
			'background',
			array(
				'name'           => 'menu_toggle_icon_background_color_active',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		126 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_toggle_icon_border_active',
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		127 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'menu_toggle_icon_box_shadow_active',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
			),
		),
		135 => array(
			'group',
			'background',
			array(
				'name'           => 'content_background_color',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => ':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		136 => array(
			'group',
			'border',
			array(
				'name'           => 'content_border',
				'selector'       => ':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
				'fields_options' => array(
					'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
					'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
				),
			),
		),
		137 => array(
			'responsive',
			'content_border_radius',
			array(
				'label'      => __( 'Content border radius', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
				'selectors'  => array(
					':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			),
		),
		138 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'content_shadow',
				'selector' => ':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
			),
		),
		139 => array(
			'responsive',
			'content_padding',
			array(
				'label'      => __( 'Content padding', 'openbuilder' ),
				'type'       => 'dimensions',
				'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
				'selectors'  => array(
					':where( {{WRAPPER}} > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}};',
					':where( [data-core-v316-plus=\'true\'] .elementor-element.elementor-widget-n-menu > .elementor-widget-container > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-block-start: {{TOP}}{{UNIT}}; --padding-inline-end: {{LEFT}}{{UNIT}}; --padding-block-end: {{BOTTOM}}{{UNIT}}; --padding-inline-start: {{RIGHT}}{{UNIT}};',
				),
				'separator'  => 'before',
			),
		),
		147 => array(
			'group',
			'background',
			array(
				'name'           => 'dropdown_menu_item_background_color_normal',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current )',
				'fields_options' => array(
					'color' => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
					),
				),
			),
		),
		148 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'dropdown_menu_item_box_shadow_normal',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current )',
			),
		),
		152 => array(
			'group',
			'background',
			array(
				'name'           => 'dropdown_menu_item_background_color_active',
				'types'          => array( 'classic', 'gradient' ),
				'exclude'        => array( 'image' ),
				'selector'       => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
				'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
			),
		),
		153 => array(
			'group',
			'box-shadow',
			array(
				'name'     => 'dropdown_menu_item_box_shadow_active',
				'selector' => '{{WRAPPER}} > .elementor-widget-container > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			),
		),
		158 => array(
			'group',
			'border',
			array(
				'name'           => 'menu_dropdown_box_border',
				'fields_options' => array(
					'border' => array(
						'selectors' => array( '{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-style: {{VALUE}}' ),
					),
					'color'  => array(
						'label'     => __( 'Color', 'openbuilder' ),
						'selectors' => array( '{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-color: {{VALUE}}' ),
					),
					'width'  => array(
						'label'     => __( 'Width', 'openbuilder' ),
						'selectors' => array(
							'{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-block-start-width: {{TOP}}{{UNIT}}; --n-menu-dropdown-content-box-border-inline-end-width: {{LEFT}}{{UNIT}}; --n-menu-dropdown-content-box-border-block-end-width: {{BOTTOM}}{{UNIT}}; --n-menu-dropdown-content-box-border-inline-start-width: {{RIGHT}}{{UNIT}};',
						),
					),
				),
			),
		),
	),
);
