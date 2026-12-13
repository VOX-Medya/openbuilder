<?php
/**
 * Controls of the woocommerce-menu-cart widget, in registration order.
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
		'icon',
		array(
			'label'        => __( 'Icon', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'cart-light'    => __( 'Cart light', 'openbuilder' ),
				'cart-medium'   => __( 'Cart medium', 'openbuilder' ),
				'cart-solid'    => __( 'Cart solid', 'openbuilder' ),
				'basket-light'  => __( 'Basket light', 'openbuilder' ),
				'basket-medium' => __( 'Basket medium', 'openbuilder' ),
				'basket-solid'  => __( 'Basket solid', 'openbuilder' ),
				'bag-light'     => __( 'Bag light', 'openbuilder' ),
				'bag-medium'    => __( 'Bag medium', 'openbuilder' ),
				'bag-solid'     => __( 'Bag solid', 'openbuilder' ),
				'custom'        => __( 'Custom', 'openbuilder' ),
			),
			'default'      => 'cart-medium',
			'prefix_class' => 'toggle-icon--',
			'render_type'  => 'template',
		),
	),
	array(
		'control',
		'menu_icon_svg',
		array(
			'label'            => __( 'Menu icon svg', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon_active',
			'default'          => array(
				'value'   => 'fas fa-shopping-cart',
				'library' => 'fa-solid',
			),
			'skin_settings'    => array( 'inline' => array( 'none' => array( 'label' => 'None' ) ) ),
			'recommended'      => array(
				'fa-solid' => array(
					'shopping-bag',
					'shopping-basket',
					'shopping-cart',
					'cart-arrow-down',
					'cart-plus',
				),
			),
			'skin'             => 'inline',
			'label_block'      => false,
			'condition'        => array( 'icon' => 'custom' ),
		),
	),
	array(
		'control',
		'items_indicator',
		array(
			'label'        => __( 'Items indicator', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'none'   => __( 'None', 'openbuilder' ),
				'bubble' => __( 'Bubble', 'openbuilder' ),
				'plain'  => __( 'Plain', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-menu-cart--items-indicator-',
			'default'      => 'bubble',
		),
	),
	array(
		'control',
		'hide_empty_indicator',
		array(
			'label'        => __( 'Hide empty indicator', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'hide',
			'prefix_class' => 'elementor-menu-cart--empty-indicator-',
			'condition'    => array( 'items_indicator!' => 'none' ),
		),
	),
	array(
		'control',
		'show_subtotal',
		array(
			'label'        => __( 'Show subtotal', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'yes',
			'default'      => 'yes',
			'prefix_class' => 'elementor-menu-cart--show-subtotal-',
		),
	),
	array(
		'responsive',
		'alignment',
		array(
			'label'     => __( 'Alignment', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'left'   => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'right'  => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--main-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_cart', array( 'label' => __( 'Cart', 'openbuilder' ) ) ),
	array(
		'control',
		'cart_type',
		array(
			'label'              => __( 'Cart type', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'side-cart' => __( 'Side cart', 'openbuilder' ),
				'mini-cart' => __( 'Mini cart', 'openbuilder' ),
			),
			'default'            => 'side-cart',
			'prefix_class'       => 'elementor-menu-cart--cart-type-',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'open_cart',
		array(
			'label'              => __( 'Open cart', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'click'     => __( 'Click', 'openbuilder' ),
				'mouseover' => __( 'Mouseover', 'openbuilder' ),
			),
			'default'            => 'click',
			'frontend_available' => true,
			'render_type'        => 'template',
		),
	),
	array(
		'responsive',
		'side_cart_alignment',
		array(
			'label'                => __( 'Side cart alignment', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start' => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'end'   => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'condition'            => array( 'cart_type' => 'side-cart' ),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start' => '--side-cart-alignment-transform: translateX(-100%); --side-cart-alignment-right: auto; --side-cart-alignment-left: 0;',
				'end'   => '--side-cart-alignment-transform: translateX(100%); --side-cart-alignment-left: auto; --side-cart-alignment-right: 0;',
			),
		),
	),
	array(
		'responsive',
		'mini_cart_alignment',
		array(
			'label'                => __( 'Mini cart alignment', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start'  => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'end'    => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'condition'            => array( 'cart_type' => 'mini-cart' ),
			'selectors'            => array(
				'{{WRAPPER}}.elementor-menu-cart--cart-type-mini-cart .elementor-menu-cart__container' => '{{VALUE}}',
			),
			'selectors_dictionary' => array(
				'start'  => 'left: 0; right: auto; transform: none;',
				'center' => 'left: 50%; right: auto; transform: translateX(-50%);',
				'end'    => 'right: 0; left: auto; transform: none;',
			),
		),
	),
	array(
		'responsive',
		'mini_cart_spacing',
		array(
			'label'      => __( 'Mini cart spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => -300,
					'max' => 300,
				),
				'em'  => array(
					'min' => -30,
					'max' => 30,
				),
				'rem' => array(
					'min' => -30,
					'max' => 30,
				),
				'%'   => array(
					'min' => -100,
					'max' => 100,
				),
			),
			'condition'  => array( 'cart_type' => 'mini-cart' ),
			'selectors'  => array( '{{WRAPPER}}' => '--mini-cart-spacing: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'heading_close_cart_button',
		array(
			'label'     => __( 'Heading close cart button', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'close_cart_button_show',
		array(
			'label'                => __( 'Close cart button show', 'openbuilder' ),
			'label_on'             => __( 'Yes', 'openbuilder' ),
			'label_off'            => __( 'No', 'openbuilder' ),
			'type'                 => 'switcher',
			'return_value'         => 'yes',
			'default'              => 'yes',
			'selectors'            => array(
				'{{WRAPPER}} .elementor-menu-cart__close-button, {{WRAPPER}} .elementor-menu-cart__close-button-custom' => '{{VALUE}}',
			),
			'selectors_dictionary' => array( '' => 'display: none;' ),
			'control_type'         => 'content',
		),
	),
	array(
		'control',
		'close_cart_icon_svg',
		array(
			'label'            => __( 'Close cart icon svg', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon_active',
			'skin_settings'    => array(
				'inline' => array(
					'none' => array(
						'label' => 'Default',
						'icon'  => 'fas fa-times',
					),
					'icon' => array( 'icon' => 'eicon-star' ),
				),
			),
			'recommended'      => array(
				'fa-regular' => array( 'times-circle' ),
				'fa-solid'   => array( 'times', 'times-circle' ),
			),
			'skin'             => 'inline',
			'label_block'      => false,
			'condition'        => array( 'close_cart_button_show!' => '' ),
		),
	),
	array(
		'control',
		'close_cart_button_alignment',
		array(
			'label'                => __( 'Close cart button alignment', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'start' => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'end'   => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'condition'            => array( 'close_cart_button_show!' => '' ),
			'selectors_dictionary' => array(
				'start' => 'margin-right: auto',
				'end'   => 'margin-left: auto',
			),
			'selectors'            => array(
				'{{WRAPPER}} .elementor-menu-cart__close-button, {{WRAPPER}} .elementor-menu-cart__close-button-custom' => '{{VALUE}};',
			),
		),
	),
	array(
		'control',
		'heading_remove_item_button',
		array(
			'label'     => __( 'Heading remove item button', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'show_remove_icon',
		array(
			'label'        => __( 'Show remove icon', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'yes',
			'default'      => 'yes',
			'prefix_class' => 'elementor-menu-cart--show-remove-button-',
		),
	),
	array(
		'control',
		'remove_item_button_position',
		array(
			'label'        => __( 'Remove item button position', 'openbuilder' ),
			'type'         => 'choose',
			'options'      => array(
				'top'    => array(
					'title' => __( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'middle' => array(
					'title' => __( 'Middle', 'openbuilder' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'bottom' => array(
					'title' => __( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'default'      => '',
			'prefix_class' => 'remove-item-position--',
			'condition'    => array( 'show_remove_icon!' => '' ),
		),
	),
	array(
		'control',
		'heading_price_quantity',
		array(
			'label'     => __( 'Heading price quantity', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'price_quantity_position',
		array(
			'label'                => __( 'Price quantity position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'top'    => array(
					'title' => __( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'bottom' => array(
					'title' => __( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'top'    => '--price-quantity-position--grid-template-rows: auto 75%; --price-quantity-position--align-self: start;',
				'bottom' => '',
			),
		),
	),
	array(
		'control',
		'show_divider',
		array(
			'label'                => __( 'Show divider', 'openbuilder' ),
			'label_on'             => __( 'Yes', 'openbuilder' ),
			'label_off'            => __( 'No', 'openbuilder' ),
			'type'                 => 'switcher',
			'separator'            => 'before',
			'return_value'         => 'yes',
			'default'              => 'yes',
			'selectors'            => array(
				'{{WRAPPER}}' => '--divider-style: {{VALUE}}; --subtotal-divider-style: {{VALUE}};',
			),
			'selectors_dictionary' => array(
				''    => 'none',
				'yes' => 'solid',
			),
		),
	),
	array(
		'control',
		'heading_buttons',
		array(
			'label'     => __( 'Heading buttons', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'view_cart_button_show',
		array(
			'label'                => __( 'View cart button show', 'openbuilder' ),
			'label_on'             => __( 'Yes', 'openbuilder' ),
			'label_off'            => __( 'No', 'openbuilder' ),
			'type'                 => 'switcher',
			'return_value'         => 'yes',
			'default'              => 'yes',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array( '' => '--view-cart-button-display: none; --cart-footer-layout: 1fr;' ),
		),
	),
	array(
		'control',
		'view_cart_button_alignment',
		array(
			'label'                => __( 'View cart button alignment', 'openbuilder' ),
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
			'condition'            => array(
				'view_cart_button_show!' => '',
				'checkout_button_show'   => '',
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'   => '--cart-footer-buttons-alignment-display: block; --cart-footer-buttons-alignment-text-align: left; --cart-footer-buttons-alignment-button-width: auto;',
				'center'  => '--cart-footer-buttons-alignment-display: block; --cart-footer-buttons-alignment-text-align: center; --cart-footer-buttons-alignment-button-width: auto;',
				'end'     => '--cart-footer-buttons-alignment-display: block; --cart-footer-buttons-alignment-text-align: right; --cart-footer-buttons-alignment-button-width: auto;',
				'justify' => '--cart-footer-layout: 1fr;',
			),
		),
	),
	array(
		'control',
		'checkout_button_show',
		array(
			'label'                => __( 'Checkout button show', 'openbuilder' ),
			'label_on'             => __( 'Yes', 'openbuilder' ),
			'label_off'            => __( 'No', 'openbuilder' ),
			'type'                 => 'switcher',
			'return_value'         => 'yes',
			'default'              => 'yes',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array( '' => '--checkout-button-display: none; --cart-footer-layout: 1fr;' ),
		),
	),
	array(
		'control',
		'checkout_button_alignment',
		array(
			'label'                => __( 'Checkout button alignment', 'openbuilder' ),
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
			'condition'            => array(
				'checkout_button_show!' => '',
				'view_cart_button_show' => '',
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'   => '--cart-footer-buttons-alignment-display: block; --cart-footer-buttons-alignment-text-align: left; --cart-footer-buttons-alignment-button-width: auto;',
				'center'  => '--cart-footer-buttons-alignment-display: block; --cart-footer-buttons-alignment-text-align: center; --cart-footer-buttons-alignment-button-width: auto;',
				'end'     => '--cart-footer-buttons-alignment-display: block; --cart-footer-buttons-alignment-text-align: right; --cart-footer-buttons-alignment-button-width: auto;',
				'justify' => '--cart-footer-layout: 1fr;',
			),
		),
	),
	array(
		'control',
		'checkout_button_display',
		array(
			'type'      => 'hidden',
			'condition' => array(
				'checkout_button_show'  => '',
				'view_cart_button_show' => '',
			),
			'default'   => '--cart-footer-buttons-alignment-display: none;',
			'selectors' => array( '{{WRAPPER}}' => '{{VALUE}}' ),
		),
	),
	array(
		'control',
		'buttons_position',
		array(
			'label'                => __( 'Buttons position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
				'top'    => array(
					'title' => __( 'Top', 'openbuilder' ),
					'icon'  => 'eicon-v-align-top',
				),
				'bottom' => array(
					'title' => __( 'Bottom', 'openbuilder' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			),
			'default'              => '',
			'condition'            => array( 'cart_type' => 'side-cart' ),
			'conditions'           => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'view_cart_button_show',
						'operator' => '!=',
						'value'    => '',
					),
					array(
						'name'     => 'checkout_button_show',
						'operator' => '!=',
						'value'    => '',
					),
				),
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array( 'bottom' => '--cart-buttons-position-margin: auto;' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_additional_options', array( 'label' => __( 'Additional options', 'openbuilder' ) ) ),
	array(
		'control',
		'heading_additional_options',
		array(
			'label' => __( 'Heading additional options', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'automatically_open_cart',
		array(
			'label'              => __( 'Automatically open cart', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'return_value'       => 'yes',
			'default'            => 'no',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'automatically_update_cart',
		array(
			'label'                => __( 'Automatically update cart', 'openbuilder' ),
			'label_on'             => __( 'Yes', 'openbuilder' ),
			'label_off'            => __( 'No', 'openbuilder' ),
			'type'                 => 'switcher',
			'return_value'         => 'yes',
			'default'              => 'yes',
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'yes' => '--elementor-remove-from-cart-button: none; --remove-from-cart-button: block;',
				''    => '--elementor-remove-from-cart-button: block; --remove-from-cart-button: none;',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_toggle_style',
		array(
			'label' => __( 'Toggle', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array( 'tabs', 'toggle_button_colors' ),
	array( 'tab', 'toggle_button_normal_colors', array( 'label' => __( 'Toggle button normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'toggle_button_text_color',
		array(
			'label'     => __( 'Toggle button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-text-color: {{VALUE}};' ),
			'condition' => array( 'show_subtotal!' => '' ),
		),
	),
	array(
		'control',
		'toggle_button_icon_color',
		array(
			'label'     => __( 'Toggle button icon color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-icon-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'toggle_button_background_color',
		array(
			'label'     => __( 'Toggle button background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-background-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'toggle_button_border_color',
		array(
			'label'     => __( 'Toggle button border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-border-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'toggle_button_normal_box_shadow',
			'selector' => '{{WRAPPER}} .elementor-menu-cart__toggle .elementor-button',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'toggle_button_hover_colors', array( 'label' => __( 'Toggle button hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'toggle_button_hover_text_color',
		array(
			'label'     => __( 'Toggle button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-hover-text-color: {{VALUE}};' ),
			'condition' => array( 'show_subtotal!' => '' ),
		),
	),
	array(
		'control',
		'toggle_button_hover_icon_color',
		array(
			'label'     => __( 'Toggle button hover icon color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-icon-hover-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'toggle_button_hover_background_color',
		array(
			'label'     => __( 'Toggle button hover background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-hover-background-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'toggle_button_hover_border_color',
		array(
			'label'     => __( 'Toggle button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--toggle-button-hover-border-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'toggle_button_hover_box_shadow',
			'selector' => '{{WRAPPER}} .elementor-menu-cart__toggle .elementor-button:hover',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'toggle_button_border_width',
		array(
			'label'      => __( 'Toggle button border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'separator'  => 'before',
			'selectors'  => array( '{{WRAPPER}}' => '--toggle-button-border-width: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'toggle_button_border_radius',
		array(
			'label'      => __( 'Toggle button border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--toggle-button-border-radius: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'toggle_button_typography',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'selector'  => '{{WRAPPER}} .elementor-menu-cart__toggle .elementor-button',
			'separator' => 'before',
			'condition' => array( 'show_subtotal!' => '' ),
		),
	),
	array(
		'control',
		'heading_icon_style',
		array(
			'label'     => __( 'Heading icon', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'toggle_icon_size',
		array(
			'label'      => __( 'Toggle icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--toggle-icon-size: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'toggle_icon_spacing',
		array(
			'label'      => __( 'Toggle icon spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-menu-cart__toggle .elementor-button' => 'gap: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array( 'show_subtotal!' => '' ),
		),
	),
	array(
		'control',
		'toggle_icon_position',
		array(
			'label'     => __( 'Toggle icon position', 'openbuilder' ),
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
			'selectors' => array(
				'{{WRAPPER}} .elementor-menu-cart__toggle .elementor-button' => 'flex-direction: {{VALUE}};',
			),
			'condition' => array( 'show_subtotal!' => '' ),
		),
	),
	array(
		'responsive',
		'toggle_button_padding',
		array(
			'label'      => __( 'Toggle button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--toggle-icon-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'items_indicator_style',
		array(
			'label'     => __( 'Items indicator', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'items_indicator!' => 'none' ),
		),
	),
	array(
		'control',
		'items_indicator_text_color',
		array(
			'label'     => __( 'Items indicator text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--items-indicator-text-color: {{VALUE}};' ),
			'condition' => array( 'items_indicator!' => 'none' ),
		),
	),
	array(
		'control',
		'items_indicator_background_color',
		array(
			'label'     => __( 'Items indicator background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--items-indicator-background-color: {{VALUE}};' ),
			'condition' => array( 'items_indicator' => 'bubble' ),
		),
	),
	array(
		'responsive',
		'items_indicator_distance',
		array(
			'label'      => __( 'Items indicator distance', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}} .elementor-menu-cart__toggle .elementor-button-icon .elementor-button-icon-qty[data-counter]' => 'right: -{{SIZE}}{{UNIT}}; top: -{{SIZE}}{{UNIT}};',
				'body.rtl {{WRAPPER}} .elementor-menu-cart__toggle .elementor-button-icon .elementor-button-icon-qty[data-counter]' => 'right: {{SIZE}}{{UNIT}}; top: -{{SIZE}}{{UNIT}}; left: auto;',
			),
			'condition'  => array( 'items_indicator' => 'bubble' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_cart_style',
		array(
			'label' => __( 'Cart', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'background_color',
		array(
			'label'     => __( 'Background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--cart-background-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'border_type',
		array(
			'label'     => __( 'Border type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'none'   => __( 'None', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}}' => '--cart-border-style: {{VALUE}};' ),
			'default'   => 'none',
		),
	),
	array(
		'responsive',
		'border_width',
		array(
			'label'      => __( 'Border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-menu-cart__main' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'border_type!' => 'none' ),
		),
	),
	array(
		'control',
		'border_color',
		array(
			'label'     => __( 'Border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--cart-border-color: {{VALUE}};' ),
			'condition' => array( 'border_type!' => 'none' ),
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
				'{{WRAPPER}}' => '--cart-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'cart_box_shadow',
			'selector' => '{{WRAPPER}} .elementor-menu-cart__main',
		),
	),
	array(
		'responsive',
		'cart_padding',
		array(
			'label'      => __( 'Cart padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--cart-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'heading_close',
		array(
			'label'     => __( 'Heading close', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'close_cart_button_show!' => '' ),
			'separator' => 'before',
		),
	),
	array(
		'responsive',
		'close_cart_icon_size',
		array(
			'label'      => __( 'Close cart icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--cart-close-icon-size: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'close_cart_button_show!' => '' ),
		),
	),
	array( 'tabs', 'cart_icon_style' ),
	array(
		'tab',
		'icon_normal',
		array(
			'label'     => __( 'Normal', 'openbuilder' ),
			'condition' => array( 'close_cart_button_show!' => '' ),
		),
	),
	array(
		'control',
		'close_cart_icon_color',
		array(
			'label'     => __( 'Close cart icon color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--cart-close-button-color: {{VALUE}};' ),
			'condition' => array( 'close_cart_button_show!' => '' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'icon_hover',
		array(
			'label'     => __( 'Hover', 'openbuilder' ),
			'condition' => array( 'close_cart_button_show!' => '' ),
		),
	),
	array(
		'control',
		'close_cart_icon_hover_color',
		array(
			'label'     => __( 'Close cart icon hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--cart-close-button-hover-color: {{VALUE}};' ),
			'condition' => array( 'close_cart_button_show!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'heading_remove_item_button_style',
		array(
			'label'     => __( 'Heading remove item button', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'show_remove_icon!' => '' ),
		),
	),
	array(
		'responsive',
		'remove_item_button_size',
		array(
			'label'      => __( 'Remove item button size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--remove-item-button-size: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'show_remove_icon!' => '' ),
		),
	),
	array( 'tabs', 'cart_remove_item_button_style', array( 'condition' => array( 'show_remove_icon!' => '' ) ) ),
	array(
		'tab',
		'remove_item_button_normal',
		array(
			'label'     => __( 'Normal', 'openbuilder' ),
			'condition' => array( 'show_remove_icon!' => '' ),
		),
	),
	array(
		'control',
		'remove_item_button_color',
		array(
			'label'     => __( 'Remove item button color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--remove-item-button-color: {{VALUE}}' ),
			'condition' => array( 'show_remove_icon!' => '' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'remove_item_button_hover',
		array(
			'label'     => __( 'Hover', 'openbuilder' ),
			'condition' => array( 'show_remove_icon!' => '' ),
		),
	),
	array(
		'control',
		'remove_item_button_hover_color',
		array(
			'label'     => __( 'Remove item button hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--remove-item-button-hover-color: {{VALUE}};' ),
			'condition' => array( 'show_remove_icon!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'heading_subtotal_style',
		array(
			'label'     => __( 'Heading subtotal', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'subtotal_color',
		array(
			'label'     => __( 'Subtotal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--menu-cart-subtotal-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'subtotal_typography',
			'selector' => '{{WRAPPER}} .elementor-menu-cart__subtotal',
		),
	),
	array(
		'responsive',
		'subtotal_alignment',
		array(
			'label'     => __( 'Subtotal alignment', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'left'   => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center' => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'right'  => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--menu-cart-subtotal-text-align: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'subtotal_divider_style',
		array(
			'label'                => __( 'Subtotal divider style', 'openbuilder' ),
			'type'                 => 'select',
			'options'              => array(
				''       => __( 'Default', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors'            => array( '{{WRAPPER}} .widget_shopping_cart_content' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				''       => '--subtotal-divider-left-width: 0; --subtotal-divider-right-width: 0;',
				'solid'  => '--subtotal-divider-style: solid;',
				'double' => '--subtotal-divider-style: double;',
				'dotted' => '--subtotal-divider-style: dotted;',
				'dashed' => '--subtotal-divider-style: dashed;',
				'groove' => '--subtotal-divider-style: groove;',
			),
		),
	),
	array(
		'responsive',
		'subtotal_divider_width',
		array(
			'label'      => __( 'Subtotal divider width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .widget_shopping_cart_content' => '--subtotal-divider-top-width: {{TOP}}{{UNIT}}; --subtotal-divider-right-width: {{RIGHT}}{{UNIT}}; --subtotal-divider-bottom-width: {{BOTTOM}}{{UNIT}}; --subtotal-divider-left-width: {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'subtotal_divider_color',
		array(
			'label'     => __( 'Subtotal divider color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .widget_shopping_cart_content' => '--subtotal-divider-color: {{VALUE}}',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_product_tabs_style',
		array(
			'label' => __( 'Product tabs', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_product_title_style',
		array(
			'label'     => __( 'Heading product title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'product_title_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-menu-cart__product-name a',
		),
	),
	array( 'tabs', 'product_title_colors' ),
	array( 'tab', 'product_title_normal_colors', array( 'label' => __( 'Product title normal colors', 'openbuilder' ) ) ),
	array(
		'control',
		'product_title_color',
		array(
			'label'     => __( 'Product title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-menu-cart__product-name a' => 'color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'product_title_hover_colors', array( 'label' => __( 'Product title hover colors', 'openbuilder' ) ) ),
	array(
		'control',
		'product_title_hover_color',
		array(
			'label'     => __( 'Product title hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-menu-cart__product-name a:hover' => 'color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'heading_product_variations_style',
		array(
			'label'     => __( 'Heading product variations', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'product_variations_color',
		array(
			'label'     => __( 'Product variations color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--product-variations-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'product_variations_typography',
			'selector' => '{{WRAPPER}} .elementor-menu-cart__product .variation',
		),
	),
	array(
		'control',
		'heading_product_price_style',
		array(
			'label'     => __( 'Heading product price', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'product_price_color',
		array(
			'label'     => __( 'Product price color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--product-price-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'product_price_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-menu-cart__product-price',
		),
	),
	array(
		'control',
		'heading_quantity_title_style',
		array(
			'label'     => __( 'Heading quantity title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'product_quantity_color',
		array(
			'label'     => __( 'Product quantity color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-menu-cart__product-price .product-quantity' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'product_quantity_typography',
			'selector' => '{{WRAPPER}} .elementor-menu-cart__product-price .product-quantity',
		),
	),
	array(
		'control',
		'heading_product_divider_style',
		array(
			'label'     => __( 'Heading product divider', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'divider_style',
		array(
			'label'     => __( 'Divider style', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				''       => __( 'Default', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}}' => '--divider-style: {{VALUE}}; --subtotal-divider-style: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'divider_color',
		array(
			'label'     => __( 'Divider color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}}' => '--divider-color: {{VALUE}}; --subtotal-divider-color: {{VALUE}};',
			),
		),
	),
	array(
		'responsive',
		'divider_width',
		array(
			'label'      => __( 'Divider width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 10 ),
				'em'  => array( 'max' => 1 ),
				'rem' => array( 'max' => 1 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--divider-width: {{SIZE}}{{UNIT}}; --subtotal-divider-top-width: {{SIZE}}{{UNIT}}; --subtotal-divider-right-width: {{SIZE}}{{UNIT}}; --subtotal-divider-bottom-width: {{SIZE}}{{UNIT}}; --subtotal-divider-left-width: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'divider_gap',
		array(
			'label'      => __( 'Divider gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--product-divider-gap: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_buttons',
		array(
			'label'      => __( 'Style buttons', 'openbuilder' ),
			'tab'        => 'style',
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'view_cart_button_show',
						'operator' => '!=',
						'value'    => '',
					),
					array(
						'name'     => 'checkout_button_show',
						'operator' => '!=',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'responsive',
		'buttons_layout',
		array(
			'label'                => __( 'Buttons layout', 'openbuilder' ),
			'type'                 => 'select',
			'options'              => array(
				'inline'  => __( 'Inline', 'openbuilder' ),
				'stacked' => __( 'Stacked', 'openbuilder' ),
			),
			'default'              => 'inline',
			'condition'            => array(
				'view_cart_button_show!' => '',
				'checkout_button_show!'  => '',
			),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'inline'  => '--cart-footer-layout: 1fr 1fr; --products-max-height-sidecart: calc(100vh - 240px); --products-max-height-minicart: calc(100vh - 385px)',
				'stacked' => '--cart-footer-layout: 1fr; --products-max-height-sidecart: calc(100vh - 300px); --products-max-height-minicart: calc(100vh - 450px)',
			),
			'devices'              => array( 'desktop', 'tablet', 'mobile' ),
		),
	),
	array(
		'responsive',
		'space_between_buttons',
		array(
			'label'      => __( 'Space between buttons', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--space-between-buttons: {{SIZE}}{{UNIT}};' ),
			'condition'  => array(
				'view_cart_button_show!' => '',
				'checkout_button_show!'  => '',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'product_buttons_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-menu-cart__footer-buttons .elementor-button',
		),
	),
	array(
		'control',
		'button_border_radius',
		array(
			'label'      => __( 'Button border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--cart-footer-buttons-border-radius: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'heading_view_cart_button_style',
		array(
			'label'     => __( 'Heading view cart button', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'view_cart_buttons_typography',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'selector'  => '{{WRAPPER}} .elementor-menu-cart__footer-buttons a.elementor-button--view-cart',
			'separator' => 'before',
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array( 'tabs', 'view_cart_button_text_colors', array( 'condition' => array( 'view_cart_button_show!' => '' ) ) ),
	array(
		'tab',
		'heading_view_cart_button_normal_style',
		array(
			'label'     => __( 'Heading view cart button normal', 'openbuilder' ),
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'control',
		'view_cart_button_text_color',
		array(
			'label'     => __( 'View cart button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--view-cart-button-text-color: {{VALUE}};' ),
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'control',
		'view_cart_button_background_color',
		array(
			'label'     => __( 'View cart button background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--view-cart-button-background-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'heading_view_cart_button_hover_style',
		array(
			'label'     => __( 'Heading view cart button hover', 'openbuilder' ),
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'control',
		'view_cart_button_hover_text_color',
		array(
			'label'     => __( 'View cart button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--view-cart-button-hover-text-color: {{VALUE}};' ),
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'control',
		'view_cart_button_hover_background',
		array(
			'label'     => __( 'View cart button hover background', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--view-cart-button-hover-background-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'view_cart_button_border_hover_color',
		array(
			'label'     => __( 'View cart button border hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-menu-cart__footer-buttons .elementor-button--view-cart:hover' => 'border-color: {{VALUE}};',
			),
			'condition' => array( 'view_cart_border_border!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'view_cart_border',
			'selector'  => '{{WRAPPER}} .elementor-button--view-cart',
			'separator' => 'before',
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'responsive',
		'view_cart_button_border_radius',
		array(
			'label'      => __( 'View cart button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-menu-cart__footer-buttons a.elementor-button--view-cart' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'view_cart_button_box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button--view-cart',
			'condition' => array( 'view_cart_button_show!' => '' ),
		),
	),
	array(
		'responsive',
		'view_cart_button_padding',
		array(
			'label'      => __( 'View cart button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--view-cart-button-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'view_cart_button_show!' => '' ),
			'separator'  => 'after',
		),
	),
	array(
		'control',
		'heading_checkout_button_style',
		array(
			'label'     => __( 'Heading checkout button', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'cart_checkout_button_typography',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'selector'  => '{{WRAPPER}} .elementor-menu-cart__footer-buttons a.elementor-button--checkout',
			'separator' => 'before',
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array( 'tabs', 'cart_checkout_button_text_colors', array( 'condition' => array( 'checkout_button_show!' => '' ) ) ),
	array(
		'tab',
		'heading_cart_checkout_button_normal_style',
		array(
			'label'     => __( 'Heading cart checkout button normal', 'openbuilder' ),
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'control',
		'checkout_button_text_color',
		array(
			'label'     => __( 'Checkout button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-text-color: {{VALUE}};' ),
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'control',
		'checkout_button_background_color',
		array(
			'label'     => __( 'Checkout button background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-background-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'heading_cart_checkout_button_hover_style',
		array(
			'label'     => __( 'Heading cart checkout button hover', 'openbuilder' ),
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'control',
		'checkout_button_hover_text_color',
		array(
			'label'     => __( 'Checkout button hover text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-hover-text-color: {{VALUE}};' ),
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'control',
		'checkout_button_hover_background',
		array(
			'label'     => __( 'Checkout button hover background', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--checkout-button-hover-background-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'checkout_button_border_hover_color',
		array(
			'label'     => __( 'Checkout button border hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-menu-cart__footer-buttons .elementor-button--checkout:hover' => 'border-color: {{VALUE}};',
			),
			'condition' => array( 'checkout_border_border!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'checkout_border',
			'selector'  => '{{WRAPPER}} .elementor-button--checkout',
			'separator' => 'before',
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'responsive',
		'view_checkout_button_border_radius',
		array(
			'label'      => __( 'View checkout button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-menu-cart__footer-buttons a.elementor-button--checkout' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'view_checkout_button_box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button--checkout',
			'condition' => array( 'checkout_button_show!' => '' ),
		),
	),
	array(
		'responsive',
		'view_checkout_button_padding',
		array(
			'label'      => __( 'View checkout button padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--checkout-button-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'checkout_button_show!' => '' ),
			'separator'  => 'after',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_messages',
		array(
			'label' => __( 'Style messages', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'cart_empty_message_typography',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .woocommerce-mini-cart__empty-message',
		),
	),
	array(
		'control',
		'empty_message_color',
		array(
			'label'     => __( 'Empty message color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--empty-message-color: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'empty_message_alignment',
		array(
			'label'     => __( 'Empty message alignment', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--empty-message-alignment: {{VALUE}};' ),
		),
	),
	array( 'end_section' ),
);
