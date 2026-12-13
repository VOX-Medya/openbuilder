<?php
/**
 * Controls of the woocommerce-my-account widget, in registration order.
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
	array( 'section', 'section_menu_icon_content', array( 'label' => __( 'Menu icon content', 'openbuilder' ) ) ),
	array(
		'control',
		'tabs_layout',
		array(
			'label'        => __( 'Tabs layout', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'vertical'   => __( 'Vertical', 'openbuilder' ),
				'horizontal' => __( 'Horizontal', 'openbuilder' ),
			),
			'default'      => 'vertical',
			'render_type'  => 'template',
			'prefix_class' => 'e-my-account-tabs-',
		),
	),
	array(
		'responsive',
		'tabs_content_spacing',
		array(
			'label'      => __( 'Tabs content spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--tab-content-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'tabs_position',
		array(
			'label'                => __( 'Tabs position', 'openbuilder' ),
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
			'condition'            => array( 'tabs_layout' => 'horizontal' ),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'   => '--tabs-container-justify-content: flex-start; --tab-width: auto',
				'center'  => '--tabs-container-justify-content: center; --tab-width: auto',
				'end'     => '--tabs-container-justify-content: flex-end; --tab-width: auto',
				'stretch' => '--tabs-container-justify-content: space-between; --tab-width: 100%',
			),
		),
	),
	array(
		'control',
		'tabs',
		array(
			'label'        => __( 'Tabs', 'openbuilder' ),
			'type'         => 'repeater',
			'fields'       => array(
				'__ops' => array(
					array(
						'control',
						'tab_name',
						array(
							'label'   => __( 'Tab name', 'openbuilder' ),
							'type'    => 'text',
							'dynamic' => array( 'active' => true ),
							'default' => '',
						),
					),
					array(
						'control',
						'order_display_description',
						array(
							'raw'             => __( 'In the editor, the latest order is shown when no order is chosen.', 'openbuilder' ),
							'type'            => 'raw_html',
							'content_classes' => 'elementor-descriptor',
							'condition'       => array( 'field_key' => 'orders' ),
						),
					),
				),
			),
			'item_actions' => array(
				'add'       => false,
				'duplicate' => false,
				'remove'    => false,
				'sort'      => false,
			),
			'default'      => array(
				array(
					'field_key'   => 'dashboard',
					'field_label' => esc_html__( 'Dashboard', 'openbuilder' ),
					'tab_name'    => esc_html__( 'Dashboard', 'openbuilder' ),
				),
				array(
					'field_key'   => 'orders',
					'field_label' => esc_html__( 'Orders', 'openbuilder' ),
					'tab_name'    => esc_html__( 'Orders', 'openbuilder' ),
				),
				array(
					'field_key'   => 'downloads',
					'field_label' => esc_html__( 'Downloads', 'openbuilder' ),
					'tab_name'    => esc_html__( 'Downloads', 'openbuilder' ),
				),
				array(
					'field_key'   => 'edit-address',
					'field_label' => esc_html__( 'Addresses', 'openbuilder' ),
					'tab_name'    => esc_html__( 'Addresses', 'openbuilder' ),
				),
				array(
					'field_key'   => 'edit-account',
					'field_label' => esc_html__( 'Account Details', 'openbuilder' ),
					'tab_name'    => esc_html__( 'Account Details', 'openbuilder' ),
				),
				array(
					'field_key'   => 'customer-logout',
					'field_label' => esc_html__( 'Logout', 'openbuilder' ),
					'tab_name'    => esc_html__( 'Logout', 'openbuilder' ),
				),
			),
			'title_field'  => '{{{ tab_name }}}',
		),
	),
	array(
		'responsive',
		'tabs_alignment',
		array(
			'label'      => __( 'Tabs alignment', 'openbuilder' ),
			'type'       => 'choose',
			'options'    => array(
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
			'selectors'  => array( '{{WRAPPER}}' => '--tabs-alignment: {{VALUE}};' ),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'tabs_position',
						'operator' => '!==',
						'value'    => 'start',
					),
					array(
						'name'     => 'tabs_position',
						'operator' => '!==',
						'value'    => 'center',
					),
					array(
						'name'     => 'tabs_position',
						'operator' => '!==',
						'value'    => 'end',
					),
				),
			),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_additional_options', array( 'label' => __( 'Additional options', 'openbuilder' ) ) ),
	array(
		'control',
		'customize_dashboard_check',
		array(
			'label'              => __( 'Customize dashboard check', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'frontend_available' => true,
			'render_type'        => 'template',
		),
	),
	array(
		'control',
		'customize_dashboard_description',
		array(
			'raw'             => __( 'Choose a saved template to show on the account dashboard.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-control-field-description elementor-descriptor elementor-descriptor-subtle',
			'condition'       => array( 'customize_dashboard_check' => 'yes' ),
		),
	),
	array(
		'control',
		'customize_dashboard_select_heading',
		array(
			'label'     => __( 'Customize dashboard select heading', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'customize_dashboard_check' => 'yes' ),
		),
	),
	array(
		'control',
		'customize_dashboard_select',
		array(
			'label'        => __( 'Customize dashboard select', 'openbuilder' ),
			'type'         => 'query',
			'label_block'  => true,
			'show_label'   => false,
			'autocomplete' => array(
				'object' => 'library_template',
				'query'  => array(
					'meta_query' => array(
						array(
							'key'     => '_elementor_template_type',
							'value'   => array(
								'page',
								'section',
								'container',
								'e-div-block',
								'e-flexbox',
								'e-grid',
								'e-form',
								'header',
								'footer',
								'single',
								'single-post',
								'single-page',
								'archive',
								'search-results',
								'error-404',
								'product',
								'product-archive',
								'loop-item',
							),
							'compare' => 'IN',
						),
					),
				),
			),
			'condition'    => array( 'customize_dashboard_check' => 'yes' ),
			'render_type'  => 'template',
		),
	),
	array(
		'control',
		'edit_button',
		array(
			'raw'             => __( 'Edit the chosen template in its own editor.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-edit-template-wrapper',
			'condition'       => array( 'customize_dashboard_check' => 'yes' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'tabs_style',
		array(
			'label' => __( 'Style', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'tabs_typography',
			'selector' => '{{WRAPPER}} .e-my-account-tab .woocommerce .woocommerce-MyAccount-navigation ul li a',
		),
	),
	array( 'tabs', 'tabs_section' ),
	array( 'tab', 'tabs_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'group',
		'background',
		array(
			'name'     => 'tabs_normal_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab .woocommerce .woocommerce-MyAccount-navigation ul li:not(.is-active) a',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'tabs_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-my-account-tab .woocommerce .woocommerce-MyAccount-navigation ul li:not(.is-active) a',
		),
	),
	array(
		'control',
		'tabs_normal_color',
		array(
			'label'     => __( 'Tabs normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tabs-normal-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tabs_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'group',
		'background',
		array(
			'name'     => 'tabs_hover_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab .woocommerce .woocommerce-MyAccount-navigation ul li a:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'tabs_hover_box_shadow',
			'selector' => '{{WRAPPER}} .e-my-account-tab .woocommerce .woocommerce-MyAccount-navigation ul li a:hover',
		),
	),
	array(
		'control',
		'tabs_hover_color',
		array(
			'label'     => __( 'Tabs hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tabs-hover-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'tabs_hover_border_color',
		array(
			'label'     => __( 'Tabs hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tabs-hover-border-color: {{VALUE}}' ),
			'condition' => array( 'tabs_border_type!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tabs_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'group',
		'background',
		array(
			'name'     => 'tabs_active_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab .woocommerce .woocommerce-MyAccount-navigation ul li.is-active a',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'tabs_active_box_shadow',
			'selector' => '{{WRAPPER}} .woocommerce-MyAccount-navigation ul li.is-active a',
		),
	),
	array(
		'control',
		'tabs_active_color',
		array(
			'label'     => __( 'Tabs active color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tabs-active-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'tabs_active_border_color',
		array(
			'label'     => __( 'Tabs active border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tabs-active-border-color: {{VALUE}}' ),
			'condition' => array( 'tabs_border_type!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'tabs_border_type',
		array(
			'label'     => __( 'Tabs border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--tabs-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'tabs_border_width',
		array(
			'label'      => __( 'Tabs border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-my-account-tab .woocommerce .woocommerce-MyAccount-navigation ul li a' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'tabs_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'tabs_border_color',
		array(
			'label'     => __( 'Tabs border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tabs-border-color: {{VALUE}};' ),
			'condition' => array( 'tabs_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'tabs_border_radius',
		array(
			'label'      => __( 'Tabs border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--tabs-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'tabs_padding',
		array(
			'label'      => __( 'Tabs padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--tabs-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'tabs_spacing',
		array(
			'label'      => __( 'Tabs spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--tabs-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'tabs_divider_title',
		array(
			'label'     => __( 'Divider title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'tabs_divider_color',
		array(
			'label'     => __( 'Tabs divider color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tabs-divider-color: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'tabs_divider_weight',
		array(
			'label'      => __( 'Tabs divider weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--tabs-divider-weight: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'sections_title',
		array(
			'label' => __( 'Sections title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'my_account_sections_background_color',
		array(
			'label'     => __( 'My account sections background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-background-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'my_account_sections_box_shadow',
			'selector' => '{{WRAPPER}} .e-my-account-tab__dashboard:not(.e-my-account-tab__dashboard--custom) .woocommerce-MyAccount-content-wrapper, {{WRAPPER}} .e-my-account-tab__orders .woocommerce-MyAccount-content-wrapper, {{WRAPPER}} .e-my-account-tab__downloads .woocommerce-MyAccount-content-wrapper, {{WRAPPER}} address, {{WRAPPER}} .e-my-account-tab__edit-account .woocommerce-MyAccount-content-wrapper, {{WRAPPER}} .e-my-account-tab__view-order .order_details, {{WRAPPER}} .woocommerce-form-login, {{WRAPPER}} .woocommerce-form-register, {{WRAPPER}} .woocommerce-ResetPassword, {{WRAPPER}} .e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper',
		),
	),
	array(
		'control',
		'sections_border_type',
		array(
			'label'     => __( 'Sections border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--sections-border-type: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'sections_border_width',
		array(
			'label'      => __( 'Sections border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--sections-border-top-width: {{TOP}}{{UNIT}}; --sections-border-right-width: {{RIGHT}}{{UNIT}}; --sections-border-bottom-width: {{BOTTOM}}{{UNIT}}; --sections-border-left-width: {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'sections_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'sections_border_color',
		array(
			'label'     => __( 'Sections border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--sections-border-color: {{VALUE}};' ),
			'condition' => array( 'sections_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'sections_border_radius',
		array(
			'label'      => __( 'Sections border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--sections-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'sections_padding',
		array(
			'label'      => __( 'Sections padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}'                         => '--sections-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; --edit-link-margin-top: {{TOP}}{{UNIT}}; --edit-link-margin-start: {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .e-my-account-tab__edit-address .woocommerce-Address address' => 'padding-top: calc( {{TOP}}{{UNIT}} + 40px );',
				'{{WRAPPER}} .woocommerce-pagination' => 'padding-bottom: {{BOTTOM}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'typography_title',
		array(
			'label' => __( 'Typography title', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'typography_titles',
		array(
			'label'     => __( 'Typography titles', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'typography_section_titles_color',
		array(
			'label'     => __( 'Typography section titles color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--typography-section-titles-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'section_titles_typography',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) h2, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) h3',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'section_titles_typography_text_shadow',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) h2, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) h3',
		),
	),
	array(
		'responsive',
		'section_title_spacing',
		array(
			'label'      => __( 'Section title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--section-title-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'typography_secondary_titles',
		array(
			'label' => __( 'Typography secondary titles', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'general_text_color',
		array(
			'label'     => __( 'General text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--general-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'general_text_typography',
			'selector' => '{{WRAPPER}} .woocommerce-MyAccount-content > div > p, {{WRAPPER}} address, {{WRAPPER}} .woocommerce-EditAccountForm fieldset legend, {{WRAPPER}} .woocommerce-ResetPassword p:nth-child(1), {{WRAPPER}} .woocommerce-OrderUpdate',
		),
	),
	array(
		'control',
		'typography_login_messages_title',
		array(
			'label' => __( 'Typography login messages title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'login_messages_color',
		array(
			'label'     => __( 'Login messages color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--login-messages-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'login_messages_typography',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .register p:not([class]), {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce em',
		),
	),
	array(
		'control',
		'checkboxes_title',
		array(
			'label' => __( 'Checkboxes title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'checkboxes_color',
		array(
			'label'     => __( 'Checkboxes color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkboxes-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'checkboxes_typography',
			'selector' => '{{WRAPPER}} .woocommerce-form__label-for-checkbox span',
		),
	),
	array(
		'control',
		'payment_methods_radio_buttons_title',
		array(
			'label'     => __( 'Payment methods radio buttons title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'payment_methods_radio_buttons_color',
		array(
			'label'     => __( 'Payment methods radio buttons color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--payment-methods-radio-buttons-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'payment_methods_radio_buttons_typography',
			'selector' => '{{WRAPPER}} .woocommerce-PaymentMethod .input-radio + label',
		),
	),
	array(
		'control',
		'links_title',
		array(
			'label'     => __( 'Links title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'links_colors' ),
	array( 'tab', 'links_normal_colors', array( 'label' => __( 'Links normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'links_normal_color',
		array(
			'label'     => __( 'Links normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--links-normal-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'links_hover_colors', array( 'label' => __( 'Links hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'links_hover_color',
		array(
			'label'     => __( 'Links hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--links-hover-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'forms_section',
		array(
			'label' => __( 'Forms', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'forms_columns_gap',
		array(
			'label'      => __( 'Forms columns gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-columns-gap-padding-right: calc( {{SIZE}}{{UNIT}}/2 ); --forms-columns-gap-padding-left: calc( {{SIZE}}{{UNIT}}/2 ); --forms-columns-gap-margin-left: calc( -{{SIZE}}{{UNIT}}/2 ); --forms-columns-gap-margin-right: calc( -{{SIZE}}{{UNIT}}/2 );',
			),
		),
	),
	array(
		'responsive',
		'forms_rows_gap',
		array(
			'label'      => __( 'Forms rows gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--forms-rows-gap: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'forms_label_title',
		array(
			'label' => __( 'Forms label title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'forms_label_color',
		array(
			'label'     => __( 'Forms label color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-labels-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'forms_label_typography',
			'selector' => '{{WRAPPER}} .woocommerce-form-row label, {{WRAPPER}} .woocommerce-address-fields label',
		),
	),
	array(
		'responsive',
		'forms_label_spacing',
		array(
			'label'      => __( 'Forms label spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--forms-label-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'forms_field_title',
		array(
			'label' => __( 'Forms field title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'forms_field_typography',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row .input-text, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row select, {{WRAPPER}} ::placeholder, {{WRAPPER}} .select2-container--default .select2-selection--single, .select2-results__option, {{WRAPPER}} .e-my-account-tab__payment-methods input[type=text]',
		),
	),
	array( 'tabs', 'forms_fields_styles' ),
	array( 'tab', 'forms_fields_normal_styles', array( 'label' => __( 'Forms fields normal styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_fields_normal_color',
		array(
			'label'     => __( 'Forms fields normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}' => '--forms-fields-normal-color: {{VALUE}};',
				'.e-woo-select2-wrapper .select2-results__option' => 'color: {{VALUE}};',
				'{{WRAPPER}} .select2-container--default .select2-selection--single .select2-selection__arrow b' => 'border-color: {{VALUE}} transparent transparent transparent;',
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_fields_normal_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row .input-text, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row select, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default .select2-selection--single, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default, .select2-results__option, {{WRAPPER}} .e-my-account-tab__payment-methods input[type=text]',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_fields_normal_box_shadow',
			'selector' => '{{WRAPPER}} .input-text, {{WRAPPER}} select, {{WRAPPER}} .select2-container--default .select2-selection--single, {{WRAPPER}} .e-my-account-tab__payment-methods input[type=text]',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'forms_fields_focus_styles', array( 'label' => __( 'Forms fields focus styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_fields_focus_color',
		array(
			'label'     => __( 'Forms fields focus color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}' => '--forms-fields-focus-color: {{VALUE}}',
				'.e-woo-select2-wrapper .select2-results__option:focus' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_fields_focus_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row .input-text:focus, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row select:focus, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default.select2-container--focus .select2-selection--single, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default.select2-container--focus, {{WRAPPER}} .e-my-account-tab__payment-methods input[type=text]:focus',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_fields_focus_box_shadow',
			'selector' => '{{WRAPPER}} .input-text:focus, {{WRAPPER}} select:focus, {{WRAPPER}} .select2-container--default .select2-selection--single:focus, {{WRAPPER}} .e-my-account-tab__payment-methods input[type=text]:focus',
		),
	),
	array(
		'control',
		'forms_fields_focus_border_color',
		array(
			'label'     => __( 'Forms fields focus border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row .input-text:focus, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row select:focus, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default.select2-container--focus, .select2-results__option:focus, {{WRAPPER}} .e-my-account-tab__payment-methods input[type=text]:focus' => 'border-color: {{VALUE}}',
			),
			'condition' => array( 'forms_fields_border_border!' => '' ),
		),
	),
	array(
		'control',
		'forms_fields_focus_transition_duration',
		array(
			'label'     => __( 'Forms fields focus transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--forms-fields-focus-transition-duration: {{SIZE}}ms' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'forms_fields_border',
			'selector'  => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row .input-text, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .form-row select, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default, {{WRAPPER}} .e-my-account-tab__payment-methods input[type=text]',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'forms_fields_border_radius',
		array(
			'label'      => __( 'Forms fields border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-fields-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'forms_fields_padding',
		array(
			'label'      => __( 'Forms fields padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-fields-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				'{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default .select2-selection--single .select2-selection__rendered' => 'line-height: calc( ({{TOP}}{{UNIT}}*2) + 16px ); padding-left: {{LEFT}}{{UNIT}}; padding-right: {{RIGHT}}{{UNIT}};',
				'{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default .select2-selection--single .select2-selection__arrow' => 'height: calc( ({{TOP}}{{UNIT}}*2) + 16px ); right: {{RIGHT}}{{UNIT}};',
				'{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .select2-container--default .select2-selection--single' => 'height: auto;',
			),
		),
	),
	array(
		'control',
		'forms_button_title',
		array(
			'label' => __( 'Forms button title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'forms_button_typography',
			'selector' => '{{WRAPPER}} button.button, {{WRAPPER}} #add_payment_method #payment #place_order',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'forms_button_text_shadow',
			'selector' => '{{WRAPPER}} button.button, {{WRAPPER}} #add_payment_method #payment #place_order',
		),
	),
	array( 'tabs', 'forms_buttons_styles' ),
	array( 'tab', 'forms_buttons_normal_styles', array( 'label' => __( 'Forms buttons normal styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_buttons_normal_text_color',
		array(
			'label'     => __( 'Forms buttons normal text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-normal-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_buttons_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-EditAccountForm .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-address-fields .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .login .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .register .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-ResetPassword .button, {{WRAPPER}} #add_payment_method #payment #place_order',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_buttons_normal_box_shadow',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-EditAccountForm .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-address-fields .button, {{WRAPPER}} button.button, {{WRAPPER}} #add_payment_method #payment #place_order',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'forms_buttons_hover_styles', array( 'label' => __( 'Forms buttons hover styles', 'openbuilder' ) ) ),
	array(
		'control',
		'forms_buttons_hover_text_color',
		array(
			'label'     => __( 'Forms buttons hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-hover-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'forms_buttons_hover_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-EditAccountForm .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-address-fields .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .login .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .register .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-ResetPassword .button:hover, {{WRAPPER}} #add_payment_method #payment #place_order:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'forms_buttons_focus_box_shadow',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-EditAccountForm .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-address-fields .button:hover, {{WRAPPER}} button.button:hover, {{WRAPPER}} #add_payment_method #payment #place_order:hover',
		),
	),
	array(
		'control',
		'forms_buttons_hover_border_color',
		array(
			'label'     => __( 'Forms buttons hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-EditAccountForm .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-address-fields .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .login .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .register .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-ResetPassword .button:hover, {{WRAPPER}} #add_payment_method #payment #place_order:hover' => 'border-color: {{VALUE}}',
			),
			'condition' => array( 'forms_buttons_border_border!' => '' ),
		),
	),
	array(
		'control',
		'forms_buttons_hover_transition_duration',
		array(
			'label'     => __( 'Forms buttons hover transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--forms-buttons-hover-transition-duration: {{SIZE}}ms' ),
		),
	),
	array(
		'control',
		'forms_buttons_hover_animation',
		array(
			'label'              => __( 'Forms buttons hover animation', 'openbuilder' ),
			'type'               => 'hover_animation',
			'frontend_available' => true,
			'render_type'        => 'template',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'forms_buttons_border',
			'selector'  => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-EditAccountForm .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-address-fields .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .login .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .register .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-ResetPassword .button, {{WRAPPER}} #add_payment_method #payment #place_order',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'forms_buttons_border_radius',
		array(
			'label'      => __( 'Forms buttons border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-buttons-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'forms_buttons_padding',
		array(
			'label'      => __( 'Forms buttons padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--forms-buttons-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'tables_section',
		array(
			'label' => __( 'Tables', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'tables_rows_gap',
		array(
			'label'      => __( 'Tables rows gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--order-summary-rows-gap-top: calc( {{SIZE}}{{UNIT}}/2 ); --order-summary-rows-gap-bottom: calc( {{SIZE}}{{UNIT}}/2 );',
			),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'tables_titles',
		array(
			'label' => __( 'Tables titles', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'tables_title_color',
		array(
			'label'     => __( 'Tables title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tables-title-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'tables_titles_typography',
			'selector' => '{{WRAPPER}} .order_details thead th, {{WRAPPER}} .order_details tfoot td, {{WRAPPER}} .order_details tfoot th, {{WRAPPER}} .nobr',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'tables_titles_text_shadow',
			'selector' => '{{WRAPPER}} .order_details thead th, {{WRAPPER}} .order_details tfoot td, {{WRAPPER}} .order_details tfoot th, {{WRAPPER}} .nobr',
		),
	),
	array(
		'control',
		'tables_items_title',
		array(
			'label' => __( 'Tables items title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'tables_items_color',
		array(
			'label'     => __( 'Tables items color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tables-items-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'tables_items_typography',
			'selector' => '{{WRAPPER}} .e-my-account-tab__orders tbody td, {{WRAPPER}} .e-my-account-tab__downloads tbody td, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .product-quantity, {{WRAPPER}} .woocommerce-table--order-downloads tbody td, {{WRAPPER}} .woocommerce-table--order-details td a, {{WRAPPER}} td.product-total, {{WRAPPER}} td.payment-method-method, {{WRAPPER}} td.payment-method-expires',
		),
	),
	array(
		'control',
		'variations_title',
		array(
			'label' => __( 'Variations title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'variations_color',
		array(
			'label'     => __( 'Variations color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--variations-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'variations_typography',
			'selector' => '{{WRAPPER}} .wc-item-meta',
		),
	),
	array(
		'control',
		'sections_links_title',
		array(
			'label' => __( 'Sections links title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array( 'tabs', 'tables_links_colors' ),
	array( 'tab', 'tables_links_normal_colors', array( 'label' => __( 'Tables links normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'tables_links_normal_color',
		array(
			'label'     => __( 'Tables links normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tables-links-normal-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tables_links_hover_colors', array( 'label' => __( 'Tables links hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'tables_links_hover_color',
		array(
			'label'     => __( 'Tables links hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tables-links-hover-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'tables_divider_title',
		array(
			'label'     => __( 'Tables divider title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'tables_divider_border_type',
		array(
			'label'     => __( 'Tables divider border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--tables-divider-border-type: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'tables_divider_border_width',
		array(
			'label'      => __( 'Tables divider border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--tables-divider-border-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'tables_divider_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'tables_divider_border_color',
		array(
			'label'     => __( 'Tables divider border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tables-divider-border-color: {{VALUE}};' ),
			'condition' => array( 'tables_divider_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'tables_button_title',
		array(
			'label' => __( 'Tables button title', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'tables_button_typography',
			'selector' => '{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button, {{WRAPPER}} .woocommerce-pagination .button, {{WRAPPER}} .e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper .button',
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'tables_button_text_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button, {{WRAPPER}} .woocommerce-pagination .button, {{WRAPPER}} .e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper .button',
		),
	),
	array( 'tabs', 'tables_button_styles' ),
	array( 'tab', 'tables_button_styles_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'tables_button_normal_text_color',
		array(
			'label'     => __( 'Tables button normal text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--tables-button-normal-text-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'tables_button_normal_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .shop_table .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .order-again .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-pagination .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom).e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper .button',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'tables_button_normal_box_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button, {{WRAPPER}} .order-again .button, {{WRAPPER}} .woocommerce-pagination .button, {{WRAPPER}} .e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper .button',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tables_button_styles_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'tables_button_hover_text_color',
		array(
			'label'     => __( 'Tables button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .shop_table .button:hover, {{WRAPPER}} .woocommerce-pagination .button:hover, {{WRAPPER}} .order-again .button:hover, {{WRAPPER}} .e-my-account-tab__payment-methods .woocommerce .woocommerce-MyAccount-content-wrapper .button:hover' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'tables_button_hover_background',
			'selector' => '{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .shop_table .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .order-again .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-pagination .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom).e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper .button:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'tables_button_hover_box_shadow',
			'selector' => '{{WRAPPER}} .shop_table .button:hover, {{WRAPPER}} .order-again .button:hover, {{WRAPPER}} .woocommerce-pagination .button:hover, {{WRAPPER}} .e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper .button:hover',
		),
	),
	array(
		'control',
		'tables_button_hover_border_color',
		array(
			'label'     => __( 'Tables button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .shop_table .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .order-again .button:hover, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce-pagination .button:hover, {{WRAPPER}} .e-my-account-tab__payment-methods:not(.e-my-account-tab__dashboard--custom) .woocommerce-MyAccount-content-wrapper .button:hover' => 'border-color: {{VALUE}}',
			),
			'condition' => array( 'tables_button_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'tables_button_hover_transition_duration',
		array(
			'label'     => __( 'Tables button hover transition duration', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--tables-button-hover-transition-duration: {{SIZE}}ms' ),
		),
	),
	array(
		'control',
		'tables_button_hover_animation',
		array(
			'label'              => __( 'Tables button hover animation', 'openbuilder' ),
			'type'               => 'hover_animation',
			'frontend_available' => true,
			'render_type'        => 'template',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'tables_button_border_type',
		array(
			'label'     => __( 'Tables button border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--tables-buttons-border-type: {{VALUE}};' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'tables_button_border_width',
		array(
			'label'      => __( 'Tables button border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .shop_table .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .order-again .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom) .woocommerce .woocommerce-pagination .button, {{WRAPPER}} .e-my-account-tab:not(.e-my-account-tab__dashboard--custom).e-my-account-tab__payment-methods .woocommerce-MyAccount-content-wrapper .button' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'tables_button_border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'tables_button_border_color',
		array(
			'label'     => __( 'Tables button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} ' => '--tables-buttons-border-color: {{VALUE}};' ),
			'condition' => array( 'tables_button_border_type!' => 'none' ),
		),
	),
	array(
		'responsive',
		'tables_button_border_radius',
		array(
			'label'      => __( 'Tables button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--tables-button-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'tables_button_padding',
		array(
			'label'      => __( 'Tables button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--tables-button-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array( 'end_section' ),
);
