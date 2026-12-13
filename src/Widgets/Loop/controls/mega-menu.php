<?php
/**
 * Controls of the Mega Menu widget, in registration order.
 *
 * Control IDs, defaults, selectors and conditions follow the saved data
 * format, so existing pages keep their look.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$horizontal_controls = array(
	'left'   => array(
		'title' => __( 'Left', 'openbuilder' ),
		'icon'  => 'eicon-h-align-left',
	),
	'center' => array(
		'title' => __( 'Center', 'openbuilder' ),
		'icon'  => 'eicon-h-align-center',
	),
	'right'  => array(
		'title' => __( 'Right', 'openbuilder' ),
		'icon'  => 'eicon-h-align-right',
	),
);

$dropdown_options = array( 'none' => esc_html__( 'None', 'openbuilder' ) );

foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $breakpoint_key => $breakpoint ) {
	if ( 'widescreen' === $breakpoint_key ) {
		continue;
	}

	$dropdown_options[ $breakpoint_key ] = sprintf(
		/* translators: 1: Breakpoint label, 2: Comparison operator, 3: Breakpoint value in pixels. */
		esc_html__( '%1$s (%2$s %3$dpx)', 'openbuilder' ),
		$breakpoint->get_label(),
		'>',
		$breakpoint->get_value()
	);
}

return array(
	array( 'section', 'section_layout', array( 'label' => __( 'Layout', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_name',
		array(
			'label'   => __( 'Menu name', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Menu',
		),
	),
	array(
		'control',
		'menu_items',
		array(
			'label'              => __( 'Menu items', 'openbuilder' ),
			'type'               => 'nested-elements-repeater',
			'fields'             => array(
				'__ops' => array(
					array(
						'control',
						'item_title',
						array(
							'label'       => __( 'Item title', 'openbuilder' ),
							'type'        => 'text',
							'default'     => 'Item Title',
							'dynamic'     => array( 'active' => true ),
							'label_block' => true,
						),
					),
					array(
						'control',
						'item_link',
						array(
							'label'              => __( 'Item link', 'openbuilder' ),
							'type'               => 'url',
							'dynamic'            => array( 'active' => true ),
							'frontend_available' => true,
							'default'            => array(
								'url'               => '',
								'is_external'       => '',
								'nofollow'          => '',
								'custom_attributes' => '',
							),
						),
					),
					array(
						'control',
						'item_dropdown_content',
						array(
							'label'              => __( 'Item dropdown content', 'openbuilder' ),
							'label_on'           => __( 'Yes', 'openbuilder' ),
							'label_off'          => __( 'No', 'openbuilder' ),
							'type'               => 'switcher',
							'default'            => 'no',
							'frontend_available' => true,
						),
					),
					array(
						'control',
						'item_icon',
						array(
							'label'            => __( 'Item icon', 'openbuilder' ),
							'type'             => 'icons',
							'fa4compatibility' => 'icon',
							'skin'             => 'inline',
							'label_block'      => false,
							'default'          => array(
								'value'   => '',
								'library' => '',
							),
						),
					),
					array(
						'control',
						'item_icon_active',
						array(
							'label'            => __( 'Item icon active', 'openbuilder' ),
							'type'             => 'icons',
							'fa4compatibility' => 'icon',
							'skin'             => 'inline',
							'label_block'      => false,
							'condition'        => array( 'item_icon[value]!' => '' ),
							'default'          => array(
								'value'   => '',
								'library' => '',
							),
						),
					),
					array(
						'control',
						'element_id',
						array(
							'label'          => __( 'Element id', 'openbuilder' ),
							'type'           => 'text',
							'default'        => '',
							'dynamic'        => array( 'active' => true ),
							'style_transfer' => false,
						),
					),
				),
			),
			'default'            => array(
				array( 'item_title' => 'Item #1' ),
				array( 'item_title' => 'Item #2' ),
				array( 'item_title' => 'Item #3' ),
			),
			'title_field'        => '{{{ item_title }}}',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'content_width',
		array(
			'label'                => __( 'Content width', 'openbuilder' ),
			'type'                 => 'select',
			'default'              => 'full_width',
			'separator'            => 'before',
			'options'              => array(
				'full_width'     => __( 'Full width', 'openbuilder' ),
				'fit_to_content' => __( 'Fit to content', 'openbuilder' ),
			),
			'prefix_class'         => 'e-',
			'frontend_available'   => true,
			'selectors'            => array( '{{WRAPPER}}' => '--n-menu-dropdown-content-max-width: {{VALUE}};' ),
			'selectors_dictionary' => array(
				'full_width'     => 'initial',
				'fit_to_content' => 'fit-content',
			),
		),
	),
	array(
		'control',
		'content_horizontal_position',
		array(
			'label'              => __( 'Content horizontal position', 'openbuilder' ),
			'type'               => 'choose',
			'options'            => is_rtl() ? array_reverse( $horizontal_controls ) : $horizontal_controls,
			'default'            => 'center',
			'condition'          => array( 'content_width' => 'fit_to_content' ),
			'frontend_available' => true,
			'render_type'        => 'ui',
		),
	),
	array(
		'control',
		'item_layout',
		array(
			'label'              => __( 'Item layout', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'horizontal',
			'options'            => array(
				'horizontal' => __( 'Horizontal', 'openbuilder' ),
				'dropdown'   => __( 'Dropdown', 'openbuilder' ),
			),
			'prefix_class'       => 'e-n-menu-layout-',
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'item_position_horizontal',
		array(
			'label'                => __( 'Item position horizontal', 'openbuilder' ),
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
	array(
		'responsive',
		'item_position_dropdown',
		array(
			'label'                => __( 'Item position dropdown', 'openbuilder' ),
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
			'selectors_dictionary' => array(
				'start'  => '--n-menu-title-justify-content: initial;  --n-menu-title-justify-content-mobile: initial;',
				'center' => '--n-menu-title-justify-content: center; --n-menu-title-justify-content-mobile: center;',
				'end'    => '--n-menu-title-justify-content: flex-end; --n-menu-title-justify-content-mobile: flex-end;',
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'condition'            => array( 'item_layout' => 'dropdown' ),
		),
	),
	array(
		'control',
		'submenu_indicator_title',
		array(
			'label'     => __( 'Submenu indicator title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'menu_item_icon',
		array(
			'label'       => __( 'Menu item icon', 'openbuilder' ),
			'type'        => 'icons',
			'default'     => array(
				'value'   => 'fas fa-caret-down',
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
		),
	),
	array(
		'control',
		'menu_item_icon_active',
		array(
			'label'            => __( 'Menu item icon active', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon_active',
			'default'          => array(
				'value'   => 'fas fa-caret-up',
				'library' => 'fa-solid',
			),
			'recommended'      => array(
				'fa-solid'   => array( 'chevron-up', 'angle-up', 'angle-double-up', 'caret-up', 'caret-square-up' ),
				'fa-regular' => array( 'caret-square-up' ),
			),
			'skin'             => 'inline',
			'label_block'      => false,
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_dropdown_effect', array( 'label' => __( 'Dropdown effect', 'openbuilder' ) ) ),
	array(
		'control',
		'open_on',
		array(
			'label'              => __( 'Open on', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'hover',
			'options'            => array(
				'hover' => __( 'Hover', 'openbuilder' ),
				'click' => __( 'Click', 'openbuilder' ),
			),
			'condition'          => array( 'item_layout' => 'horizontal' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'open_on_hover_description',
		array(
			'raw'             => __( 'Hover does not open items while you edit; check it in the preview.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-control-field-description',
			'condition'       => array(
				'item_layout' => 'horizontal',
				'open_on'     => 'hover',
			),
		),
	),
	array(
		'control',
		'open_animation',
		array(
			'label'              => __( 'Open animation', 'openbuilder' ),
			'type'               => 'animation_menu_dropdown',
			'default'            => '',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'open_animation_duration',
		array(
			'label'      => __( 'Open animation duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array(
				'unit' => 'ms',
				'size' => 500,
			),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-open-animation-duration: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'open_animation!' => '' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'menu_toggle_section', array( 'label' => __( 'Menu toggle', 'openbuilder' ) ) ),
	array(
		'responsive',
		'toggle_align',
		array(
			'label'     => __( 'Toggle align', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'flex-start' => array(
					'title' => __( 'Flex start', 'openbuilder' ),
					'icon'  => 'eicon-align-start-h',
				),
				'center'     => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'flex-end'   => array(
					'title' => __( 'Flex end', 'openbuilder' ),
					'icon'  => 'eicon-align-end-h',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-toggle-align: {{VALUE}}' ),
		),
	),
	array( 'tabs', 'menu_toggle_tabs_section' ),
	array( 'tab', 'menu_toggle_normal_options', array( 'label' => __( 'Menu toggle normal options', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_toggle_icon_normal',
		array(
			'label'            => __( 'Menu toggle icon normal', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'label_block'      => false,
			'skin_settings'    => array(
				'inline' => array(
					'none' => array(
						'label' => 'Default',
						'icon'  => 'eicon-menu-bar',
					),
					'icon' => array( 'icon' => 'eicon-star' ),
				),
			),
			'recommended'      => array(
				'fa-solid'   => array( 'plus-square', 'plus', 'plus-circle', 'bars' ),
				'fa-regular' => array( 'plus-square' ),
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'menu_toggle_hover_options', array( 'label' => __( 'Menu toggle hover options', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_toggle_icon_hover_animation',
		array(
			'label'              => __( 'Menu toggle icon hover animation', 'openbuilder' ),
			'type'               => 'hover_animation',
			'frontend_available' => true,
			'render_type'        => 'template',
		),
	),
	array(
		'control',
		'menu_toggle_animation_duration',
		array(
			'label'       => __( 'Menu toggle animation duration', 'openbuilder' ),
			'type'        => 'slider',
			'size_units'  => array( 's', 'ms', 'custom' ),
			'render_type' => 'ui',
			'default'     => array(
				'unit' => 'ms',
				'size' => 500,
			),
			'selectors'   => array(
				'{{WRAPPER}}' => '--n-menu-toggle-icon-wrapper-animation-duration: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'menu_toggle_active_options', array( 'label' => __( 'Menu toggle active options', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_toggle_icon_active',
		array(
			'label'            => __( 'Menu toggle icon active', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'label_block'      => false,
			'skin_settings'    => array(
				'inline' => array(
					'none' => array(
						'label' => 'Default',
						'icon'  => 'eicon-close',
					),
					'icon' => array( 'icon' => 'eicon-star' ),
				),
			),
			'recommended'      => array(
				'fa-solid'   => array( 'window-close', 'times-circle', 'times', 'minus-square', 'minus-circle', 'minus' ),
				'fa-regular' => array( 'window-close', 'times-circle', 'minus-square' ),
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array( 'section', 'section_responsive_mega_menu', array( 'label' => __( 'Responsive mega menu', 'openbuilder' ) ) ),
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
			'selectors_dictionary' => array(
				'disable' => '--n-menu-heading-wrap: wrap; --n-menu-heading-overflow-x: initial;',
				'enable'  => '--n-menu-heading-wrap: nowrap; --n-menu-heading-overflow-x: scroll;',
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'frontend_available'   => true,
			'condition'            => array( 'item_layout' => 'horizontal' ),
			'desktop_default'      => 'disable',
		),
	),
	array(
		'control',
		'breakpoint_selector',
		array(
			'label'              => __( 'Breakpoint selector', 'openbuilder' ),
			'type'               => 'select',
			'options'            => $dropdown_options,
			'default'            => 'tablet',
			'prefix_class'       => 'e-n-menu-',
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_menu_items_style',
		array(
			'label' => __( 'Menu items', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'menu_item_title_space_between',
		array(
			'label'      => __( 'Menu item title space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'default'    => array( 'size' => 0 ),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-title-space-between: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'menu_item_title_distance_from_content',
		array(
			'label'              => __( 'Menu item title distance from content', 'openbuilder' ),
			'type'               => 'slider',
			'size_units'         => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'              => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'          => array( '{{WRAPPER}}' => '--n-menu-title-distance-from-content: {{SIZE}}{{UNIT}}' ),
			'frontend_available' => true,
			'desktop_default'    => array( 'size' => 0 ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'           => 'menu_item_title_typography',
			'global'         => array( 'default' => 'globals/typography?id=accent' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title, {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title > .e-n-menu-title-container, {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title > .e-n-menu-title-container > span',
			'fields_options' => array(
				'font_size'   => array(
					'selectors' => array( '{{WRAPPER}}' => '--n-menu-title-font-size: {{SIZE}}{{UNIT}}' ),
				),
				'line_height' => array( 'selectors' => array( '{{SELECTOR}}' => '--n-menu-title-line-height: {{SIZE}}' ) ),
			),
		),
	),
	array( 'tabs', 'menu_item_title_style' ),
	array( 'tab', 'menu_item_title_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_item_title_text_color_normal',
		array(
			'label'     => __( 'Menu item title text color normal', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-title-color-normal: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'           => 'menu_item_title_text_shadow_normal',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
			'fields_options' => array(
				'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'menu_item_title_background_color',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'menu_item_title_box_border',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'menu_item_title_box_shadow',
			'selector' => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current ):not( :hover )',
		),
	),
	array(
		'control',
		'menu_divider',
		array(
			'label'     => __( 'Menu divider', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'condition' => array( 'item_layout' => 'horizontal' ),
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-divider-content: "";' ),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'menu_divider_style',
		array(
			'label'     => __( 'Menu divider style', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
			),
			'default'   => 'solid',
			'condition' => array(
				'menu_divider' => 'yes',
				'item_layout'  => 'horizontal',
			),
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-divider-style: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'menu_divider_width',
		array(
			'label'      => __( 'Menu divider width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 1,
					'max' => 20,
				),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'condition'  => array(
				'menu_divider' => 'yes',
				'item_layout'  => 'horizontal',
			),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-divider-width: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'menu_divider_height',
		array(
			'label'      => __( 'Menu divider height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 1,
					'max' => 100,
				),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
				'%'   => array(
					'min' => 1,
					'max' => 100,
				),
			),
			'condition'  => array(
				'menu_divider' => 'yes',
				'item_layout'  => 'horizontal',
			),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-divider-height: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'menu_divider_color',
		array(
			'label'     => __( 'Menu divider color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'condition' => array(
				'menu_divider' => 'yes',
				'item_layout'  => 'horizontal',
			),
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-divider-color: {{VALUE}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'menu_item_title_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_item_title_text_color_hover',
		array(
			'label'     => __( 'Menu item title text color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} ' => '--n-menu-title-color-hover: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'           => 'menu_item_title_text_shadow_hover',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
			'fields_options' => array(
				'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'menu_item_title_background_color_hover',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'menu_item_title_box_border_hover',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'menu_item_title_box_shadow_hover',
			'selector' => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:hover:not( .e-current )',
		),
	),
	array(
		'control',
		'hover_animation',
		array(
			'label' => __( 'Hover animation', 'openbuilder' ),
			'type'  => 'hover_animation',
		),
	),
	array(
		'control',
		'menu_item_title_transition_duration',
		array(
			'label'      => __( 'Menu item title transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-title-transition: {{SIZE}}{{UNIT}}' ),
			'default'    => array(
				'unit' => 'ms',
				'size' => 300,
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'menu_item_title_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_item_title_text_color_active',
		array(
			'label'     => __( 'Menu item title text color active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} ' => '--n-menu-title-color-active: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'           => 'menu_item_title_text_shadow_active',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			'fields_options' => array(
				'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'menu_item_title_background_color_active',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'menu_item_title_box_border_active',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'menu_item_title_box_shadow_active',
			'selector' => '{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'menu_item_title_border_radius',
		array(
			'label'      => __( 'Menu item title border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'menu_item_title_padding',
		array(
			'label'      => __( 'Menu item title padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--n-menu-title-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'icon_section_style',
		array(
			'label' => __( 'Icon section', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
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
					'icon'  => 'eicon-h-align-right',
				),
				'block-end'    => array(
					'title' => __( 'Block end', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
				'inline-start' => array(
					'title' => __( 'Inline start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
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
	array(
		'responsive',
		'icon_size',
		array(
			'label'      => __( 'Icon size', 'openbuilder' ),
			'type'       => 'slider',
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array(
					'min' => 0,
					'max' => 10,
				),
				'rem' => array(
					'min' => 0,
					'max' => 10,
				),
			),
			'default'    => array(
				'unit' => 'px',
				'size' => 16,
			),
			'size_units' => array( 'px', 'em', 'rem' ),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-icon-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'icon_spacing',
		array(
			'label'      => __( 'Icon spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 400 ),
				'em'  => array( 'max' => 40 ),
				'rem' => array( 'max' => 40 ),
				'vw'  => array(
					'min'  => 0,
					'max'  => 50,
					'step' => 0.1,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-icon-gap: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'tabs', 'icon_style_states' ),
	array( 'tab', 'icon_section_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'icon_color',
		array(
			'label'     => __( 'Icon color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-icon-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'icon_section_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'icon_color_hover',
		array(
			'label'     => __( 'Icon color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-icon-color-hover: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'icon_section_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'icon_color_active',
		array(
			'label'     => __( 'Icon color active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-icon-color-active: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_dropdown_indicator_style',
		array(
			'label'      => __( 'Dropdown indicator', 'openbuilder' ),
			'tab'        => 'style',
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'menu_item_icon[value]',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'menu_item_icon_active[value]',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'responsive',
		'style_dropdown_indicator_size',
		array(
			'label'      => __( 'Style dropdown indicator size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-dropdown-indicator-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'style_dropdown_indicator_rotate',
		array(
			'label'          => __( 'Style dropdown indicator rotate', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'deg', 'grad', 'rad', 'turn', 'custom' ),
			'default'        => array( 'unit' => 'deg' ),
			'tablet_default' => array( 'unit' => 'deg' ),
			'mobile_default' => array( 'unit' => 'deg' ),
			'selectors'      => array( '{{WRAPPER}}' => '--n-menu-dropdown-indicator-rotate: rotate({{SIZE}}{{UNIT}})' ),
		),
	),
	array(
		'responsive',
		'style_dropdown_indicator_space',
		array(
			'label'      => __( 'Style dropdown indicator space', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-dropdown-indicator-space: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'tabs', 'style_menu_dropdown_indicator' ),
	array( 'tab', 'style_menu_dropdown_indicator_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_dropdown_indicator_color_normal',
		array(
			'label'     => __( 'Menu dropdown indicator color normal', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-dropdown-indicator-color-normal: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'style_menu_dropdown_indicator_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_dropdown_indicator_color_hover',
		array(
			'label'     => __( 'Menu dropdown indicator color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-dropdown-indicator-color-hover: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'style_menu_dropdown_indicator_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_dropdown_indicator_color_active',
		array(
			'label'     => __( 'Menu dropdown indicator color active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-dropdown-indicator-color-active: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_menu_toggle_style',
		array(
			'label' => __( 'Menu toggle', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'style_menu_toggle_icon_heading',
		array(
			'label' => __( 'Style menu toggle icon heading', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'responsive',
		'style_menu_toggle_icon_size',
		array(
			'label'      => __( 'Style menu toggle icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 20 ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-toggle-icon-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'tabs', 'style_menu_toggle_tabs' ),
	array( 'tab', 'style_menu_toggle_tab_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_toggle_icon_color_normal',
		array(
			'label'       => __( 'Menu toggle icon color normal', 'openbuilder' ),
			'type'        => 'color',
			'render_type' => 'ui',
			'selectors'   => array( '{{WRAPPER}}' => '--n-menu-toggle-icon-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'menu_toggle_icon_background_color_normal',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
			'fields_options' => array(
				'color' => array(
					'label'     => __( 'Color', 'openbuilder' ),
					'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
				),
			),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'menu_toggle_icon_border_normal',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'menu_toggle_icon_box_shadow_normal',
			'selector' => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle[aria-expanded="false"]:not( :hover ) > .e-n-menu-toggle-icon',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'style_menu_toggle_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_toggle_icon_color_hover',
		array(
			'label'       => __( 'Menu toggle icon color hover', 'openbuilder' ),
			'type'        => 'color',
			'render_type' => 'ui',
			'selectors'   => array( '{{WRAPPER}}' => '--n-menu-toggle-icon-color-hover: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'menu_toggle_icon_background_color_hover',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
			'fields_options' => array(
				'color' => array(
					'label'     => __( 'Color', 'openbuilder' ),
					'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
				),
			),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'menu_toggle_icon_border_hover',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'menu_toggle_icon_box_shadow_hover',
			'selector' => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle:hover:is( [aria-expanded="true"], [aria-expanded="false"] ) > .e-n-menu-toggle-icon',
		),
	),
	array(
		'control',
		'menu_toggle_icon_animation_duration',
		array(
			'label'      => __( 'Menu toggle icon animation duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array(
				'unit' => 'ms',
				'size' => 500,
			),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-toggle-icon-hover-duration: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'style_menu_toggle_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'menu_toggle_icon_color_active',
		array(
			'label'       => __( 'Menu toggle icon color active', 'openbuilder' ),
			'type'        => 'color',
			'render_type' => 'ui',
			'selectors'   => array( '{{WRAPPER}}' => '--n-menu-toggle-icon-color-active: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'menu_toggle_icon_background_color_active',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
			'fields_options' => array(
				'color' => array(
					'label'     => __( 'Color', 'openbuilder' ),
					'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
				),
			),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'menu_toggle_icon_border_active',
			'selector'       => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'menu_toggle_icon_box_shadow_active',
			'selector' => '{{WRAPPER}} > .e-n-menu > .e-n-menu-toggle[aria-expanded="true"] > .e-n-menu-toggle-icon',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'menu_toggle_icon_border_radius',
		array(
			'label'      => __( 'Menu toggle icon border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--n-menu-toggle-icon-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'menu_toggle_icon__padding',
		array(
			'label'      => __( 'Menu toggle icon padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--n-menu-toggle-icon-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'menu_toggle_icon_distance_from_dropdown',
		array(
			'label'      => __( 'Menu toggle icon distance from dropdown', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'default'    => array( 'size' => 0 ),
			'selectors'  => array( '{{WRAPPER}}' => '--n-menu-toggle-icon-distance-from-dropdown: {{SIZE}}{{UNIT}}' ),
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
		'group',
		'background',
		array(
			'name'           => 'content_background_color',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => ':where( {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'           => 'content_border',
			'selector'       => ':where( {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
			'fields_options' => array(
				'color' => array( 'label' => __( 'Color', 'openbuilder' ) ),
				'width' => array( 'label' => __( 'Width', 'openbuilder' ) ),
			),
		),
	),
	array(
		'responsive',
		'content_border_radius',
		array(
			'label'      => __( 'Content border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				':where( {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'content_shadow',
			'selector' => ':where( {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con',
		),
	),
	array(
		'responsive',
		'content_padding',
		array(
			'label'      => __( 'Content padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				':where( {{WRAPPER}} > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-top: {{TOP}}{{UNIT}}; --padding-right: {{RIGHT}}{{UNIT}}; --padding-bottom: {{BOTTOM}}{{UNIT}}; --padding-left: {{LEFT}}{{UNIT}};',
				':where( [data-core-v316-plus=\'true\'] .elementor-element.elementor-widget-n-menu > .e-n-menu > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-content ) > .e-con' => '--padding-block-start: {{TOP}}{{UNIT}}; --padding-inline-end: {{RIGHT}}{{UNIT}}; --padding-block-end: {{BOTTOM}}{{UNIT}}; --padding-inline-start: {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_dropdown_menu_style',
		array(
			'label' => __( 'Dropdown menu', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'dropdown_menu_items_title',
		array(
			'label' => __( 'Dropdown menu items title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'dropdown_menu_items_description',
		array(
			'raw'             => __( 'These styles apply once the menu switches to its dropdown layout.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-control-field-description',
		),
	),
	array( 'tabs', 'menu_dropdown_states_section' ),
	array( 'tab', 'normal_menu_dropdown_states', array( 'label' => __( 'Normal menu dropdown states', 'openbuilder' ) ) ),
	array(
		'control',
		'dropdown_menu_item_text_color_normal',
		array(
			'label'     => __( 'Dropdown menu item text color normal', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-title-normal-color-dropdown: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'dropdown_menu_item_background_color_normal',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current )',
			'fields_options' => array(
				'color' => array(
					'label'     => __( 'Color', 'openbuilder' ),
					'selectors' => array( '{{SELECTOR}}' => 'background: {{VALUE}}' ),
				),
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'dropdown_menu_item_box_shadow_normal',
			'selector' => '{{WRAPPER}} > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title:not( .e-current )',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'active_menu_dropdown_states', array( 'label' => __( 'Active menu dropdown states', 'openbuilder' ) ) ),
	array(
		'control',
		'dropdown_menu_item_text_color_active',
		array(
			'label'     => __( 'Dropdown menu item text color active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--n-menu-title-active-color-dropdown: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'dropdown_menu_item_background_color_active',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'dropdown_menu_item_box_shadow_active',
			'selector' => '{{WRAPPER}} > .e-n-menu[data-layout=\'dropdown\'] > .e-n-menu-wrapper > .e-n-menu-heading > .e-n-menu-item > .e-n-menu-title.e-current',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'menu_dropdown_box_title',
		array(
			'label'     => __( 'Menu dropdown box title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'menu_dropdown_box_description',
		array(
			'raw'             => __( 'Styles of the box that holds the dropdown items.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-control-field-description',
		),
	),
	array(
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
						'{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-block-start-width: {{TOP}}{{UNIT}}; --n-menu-dropdown-content-box-border-inline-end-width: {{RIGHT}}{{UNIT}}; --n-menu-dropdown-content-box-border-block-end-width: {{BOTTOM}}{{UNIT}}; --n-menu-dropdown-content-box-border-inline-start-width: {{LEFT}}{{UNIT}};',
					),
				),
			),
		),
	),
	array(
		'control',
		'menu_dropdown_box_border_radius',
		array(
			'label'      => __( 'Menu dropdown box border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--n-menu-dropdown-content-box-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'           => 'menu_dropdown_box_shadow',
			'fields_options' => array(
				'box_shadow' => array(
					'selectors' => array(
						'{{WRAPPER}}' => '--n-menu-dropdown-content-box-shadow-horizontal: {{HORIZONTAL}}px; --n-menu-dropdown-content-box-shadow-vertical: {{VERTICAL}}px; --n-menu-dropdown-content-box-shadow-blur: {{BLUR}}px; --n-menu-dropdown-content-box-shadow-spread: {{SPREAD}}px; --n-menu-dropdown-content-box-shadow-color: {{COLOR}}; --n-menu-dropdown-content-box-shadow-position: {{box_shadow_position.VALUE}};',
					),
				),
			),
		),
	),
	array( 'end_section' ),
);
