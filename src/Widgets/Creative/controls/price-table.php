<?php
/**
 * Controls of the Price Table widget, in registration order.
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
	array( 'section', 'section_header', array( 'label' => __( 'Header', 'openbuilder' ) ) ),
	array(
		'control',
		'heading',
		array(
			'label'   => __( 'Heading', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Enter your title',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'sub_heading',
		array(
			'label'   => __( 'Sub heading', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Enter your description',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'heading_tag',
		array(
			'label'     => __( 'Heading tag', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'h2' => __( 'H2', 'openbuilder' ),
				'h3' => __( 'H3', 'openbuilder' ),
				'h4' => __( 'H4', 'openbuilder' ),
				'h5' => __( 'H5', 'openbuilder' ),
				'h6' => __( 'H6', 'openbuilder' ),
			),
			'default'   => 'h3',
			'condition' => array( 'heading!' => '' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_pricing', array( 'label' => __( 'Pricing', 'openbuilder' ) ) ),
	array(
		'control',
		'currency_symbol',
		array(
			'label'   => __( 'Currency symbol', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				''             => __( 'Default', 'openbuilder' ),
				'dollar'       => __( 'Dollar', 'openbuilder' ),
				'euro'         => __( 'Euro', 'openbuilder' ),
				'baht'         => __( 'Baht', 'openbuilder' ),
				'franc'        => __( 'Franc', 'openbuilder' ),
				'guilder'      => __( 'Guilder', 'openbuilder' ),
				'krona'        => __( 'Krona', 'openbuilder' ),
				'lira'         => __( 'Lira', 'openbuilder' ),
				'peseta'       => __( 'Peseta', 'openbuilder' ),
				'peso'         => __( 'Peso', 'openbuilder' ),
				'pound'        => __( 'Pound', 'openbuilder' ),
				'real'         => __( 'Real', 'openbuilder' ),
				'ruble'        => __( 'Ruble', 'openbuilder' ),
				'rupee'        => __( 'Rupee', 'openbuilder' ),
				'indian_rupee' => __( 'Indian rupee', 'openbuilder' ),
				'shekel'       => __( 'Shekel', 'openbuilder' ),
				'yen'          => __( 'Yen', 'openbuilder' ),
				'won'          => __( 'Won', 'openbuilder' ),
				'custom'       => __( 'Custom', 'openbuilder' ),
			),
			'default' => 'dollar',
		),
	),
	array(
		'control',
		'currency_symbol_custom',
		array(
			'label'     => __( 'Currency symbol custom', 'openbuilder' ),
			'type'      => 'text',
			'condition' => array( 'currency_symbol' => 'custom' ),
		),
	),
	array(
		'control',
		'price',
		array(
			'label'   => __( 'Price', 'openbuilder' ),
			'type'    => 'text',
			'default' => '39.99',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'currency_format',
		array(
			'label'   => __( 'Currency format', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				''  => __( 'Default', 'openbuilder' ),
				',' => __( ',', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'sale',
		array(
			'label'     => __( 'Sale', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
		),
	),
	array(
		'control',
		'original_price',
		array(
			'label'     => __( 'Original price', 'openbuilder' ),
			'type'      => 'number',
			'default'   => '59',
			'condition' => array( 'sale' => 'yes' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'period',
		array(
			'label'   => __( 'Period', 'openbuilder' ),
			'type'    => 'text',
			'dynamic' => array( 'active' => true ),
			'default' => 'Monthly',
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_features', array( 'label' => __( 'Features', 'openbuilder' ) ) ),
	array(
		'control',
		'features_list',
		array(
			'label'       => __( 'Features list', 'openbuilder' ),
			'type'        => 'repeater',
			'fields'      => array(
				'__ops' => array(
					array(
						'control',
						'item_text',
						array(
							'label'   => __( 'Item text', 'openbuilder' ),
							'type'    => 'text',
							'dynamic' => array( 'active' => true ),
							'default' => 'List Item',
						),
					),
					array(
						'control',
						'selected_item_icon',
						array(
							'label'            => __( 'Selected item icon', 'openbuilder' ),
							'type'             => 'icons',
							'fa4compatibility' => 'item_icon',
							'default'          => array(
								'value'   => 'far fa-check-circle',
								'library' => 'fa-regular',
							),
						),
					),
					array(
						'control',
						'item_icon_color',
						array(
							'label'     => __( 'Item icon color', 'openbuilder' ),
							'type'      => 'color',
							'selectors' => array(
								'{{WRAPPER}} {{CURRENT_ITEM}} i'   => 'color: {{VALUE}}',
								'{{WRAPPER}} {{CURRENT_ITEM}} svg' => 'fill: {{VALUE}}',
							),
							'default'   => '',
						),
					),
				),
			),
			'default'     => array(
				array(
					'item_text'          => 'List Item #1',
					'selected_item_icon' => array(
						'value'   => 'far fa-check-circle',
						'library' => 'fa-regular',
					),
				),
				array(
					'item_text'          => 'List Item #2',
					'selected_item_icon' => array(
						'value'   => 'far fa-check-circle',
						'library' => 'fa-regular',
					),
				),
				array(
					'item_text'          => 'List Item #3',
					'selected_item_icon' => array(
						'value'   => 'far fa-check-circle',
						'library' => 'fa-regular',
					),
				),
			),
			'title_field' => '{{{ item_text }}}',
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_footer', array( 'label' => __( 'Footer', 'openbuilder' ) ) ),
	array(
		'control',
		'button_text',
		array(
			'label'   => __( 'Button text', 'openbuilder' ),
			'type'    => 'text',
			'default' => 'Click Here',
			'dynamic' => array( 'active' => true ),
		),
	),
	array(
		'control',
		'link',
		array(
			'label'     => __( 'Link', 'openbuilder' ),
			'type'      => 'url',
			'default'   => array( 'url' => '#' ),
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'footer_additional_info',
		array(
			'label'     => __( 'Footer additional info', 'openbuilder' ),
			'type'      => 'textarea',
			'default'   => 'This is text element',
			'rows'      => 3,
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_ribbon', array( 'label' => __( 'Ribbon', 'openbuilder' ) ) ),
	array(
		'control',
		'show_ribbon',
		array(
			'label'     => __( 'Show ribbon', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'ribbon_title',
		array(
			'label'     => __( 'Ribbon title', 'openbuilder' ),
			'type'      => 'text',
			'default'   => 'Popular',
			'condition' => array( 'show_ribbon' => 'yes' ),
			'dynamic'   => array( 'active' => true ),
			'assets'    => array(
				'styles' => array(
					array(
						'name'       => 'e-ribbon',
						'conditions' => array(
							'terms' => array(
								array(
									'name'     => 'ribbon_title',
									'operator' => '!==',
									'value'    => '',
								),
							),
						),
					),
				),
			),
		),
	),
	array(
		'control',
		'ribbon_horizontal_position',
		array(
			'label'     => __( 'Ribbon horizontal position', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'left'  => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'right' => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'condition' => array( 'show_ribbon' => 'yes' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_header_style',
		array(
			'label'      => __( 'Header', 'openbuilder' ),
			'tab'        => 'style',
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'heading',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'sub_heading',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'control',
		'header_bg_color',
		array(
			'label'      => __( 'Header background color', 'openbuilder' ),
			'type'       => 'color',
			'global'     => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-price-table-header-background-color: {{VALUE}}' ),
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'heading',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'sub_heading',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'responsive',
		'header_padding',
		array(
			'label'      => __( 'Header padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__header' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'heading',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'sub_heading',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'control',
		'heading_heading_style',
		array(
			'label'     => __( 'Heading heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'heading!' => '' ),
		),
	),
	array(
		'control',
		'heading_color',
		array(
			'label'     => __( 'Heading color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__heading' => 'color: {{VALUE}}' ),
			'condition' => array( 'heading!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'heading_typography',
			'selector'  => '{{WRAPPER}} .elementor-price-table__heading',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'condition' => array( 'heading!' => '' ),
		),
	),
	array(
		'control',
		'heading_sub_heading_style',
		array(
			'label'     => __( 'Heading sub heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'sub_heading!' => '' ),
		),
	),
	array(
		'control',
		'sub_heading_color',
		array(
			'label'     => __( 'Sub heading color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__subheading' => 'color: {{VALUE}}' ),
			'condition' => array( 'sub_heading!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'sub_heading_typography',
			'selector'  => '{{WRAPPER}} .elementor-price-table__subheading',
			'global'    => array( 'default' => 'globals/typography?id=secondary' ),
			'condition' => array( 'sub_heading!' => '' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_pricing_element_style',
		array(
			'label' => __( 'Pricing element', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'pricing_element_bg_color',
		array(
			'label'     => __( 'Pricing element background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__price' => 'background-color: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'pricing_element_padding',
		array(
			'label'      => __( 'Pricing element padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__price' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'price_color',
		array(
			'label'     => __( 'Price color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__currency, {{WRAPPER}} .elementor-price-table__integer-part, {{WRAPPER}} .elementor-price-table__fractional-part' => 'color: {{VALUE}}',
			),
			'separator' => 'before',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'price_typography',
			'selector' => '{{WRAPPER}} .elementor-price-table .elementor-price-table__price',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
		),
	),
	array(
		'control',
		'heading_currency_style',
		array(
			'label'     => __( 'Heading currency', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'currency_symbol!' => '' ),
		),
	),
	array(
		'control',
		'currency_size',
		array(
			'label'     => __( 'Currency size', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array( 'px' => array( 'max' => 100 ) ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__price > .elementor-price-table__currency' => 'font-size: calc({{SIZE}}em/100)',
			),
			'condition' => array( 'currency_symbol!' => '' ),
		),
	),
	array(
		'control',
		'currency_position',
		array(
			'label'   => __( 'Currency position', 'openbuilder' ),
			'type'    => 'choose',
			'default' => 'before',
			'options' => array(
				'before' => array(
					'title' => __( 'Before', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'after'  => array(
					'title' => __( 'After', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
		),
	),
	array(
		'control',
		'currency_vertical_position',
		array(
			'label'                => __( 'Currency vertical position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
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
			'default'              => 'top',
			'selectors_dictionary' => array(
				'top'    => 'flex-start',
				'middle' => 'center',
				'bottom' => 'flex-end',
			),
			'selectors'            => array( '{{WRAPPER}} .elementor-price-table__currency' => 'align-self: {{VALUE}}' ),
			'condition'            => array( 'currency_symbol!' => '' ),
		),
	),
	array(
		'control',
		'fractional_part_style',
		array(
			'label'     => __( 'Fractional part', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'fractional-part_size',
		array(
			'label'     => __( 'Fractional part size', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array( 'px' => array( 'max' => 100 ) ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__fractional-part' => 'font-size: calc({{SIZE}}em/100)',
			),
		),
	),
	array(
		'control',
		'fractional_part_vertical_position',
		array(
			'label'                => __( 'Fractional part vertical position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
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
			'default'              => 'top',
			'selectors_dictionary' => array(
				'top'    => 'flex-start',
				'middle' => 'center',
				'bottom' => 'flex-end',
			),
			'selectors'            => array(
				'{{WRAPPER}} .elementor-price-table__after-price' => 'justify-content: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'heading_original_price_style',
		array(
			'label'     => __( 'Heading original price', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array(
				'sale'            => 'yes',
				'original_price!' => '',
			),
		),
	),
	array(
		'control',
		'original_price_color',
		array(
			'label'     => __( 'Original price color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__original-price' => 'color: {{VALUE}}' ),
			'condition' => array(
				'sale'            => 'yes',
				'original_price!' => '',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'original_price_typography',
			'selector'  => '{{WRAPPER}} .elementor-price-table__original-price',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'condition' => array(
				'sale'            => 'yes',
				'original_price!' => '',
			),
		),
	),
	array(
		'control',
		'original_price_vertical_position',
		array(
			'label'                => __( 'Original price vertical position', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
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
			'selectors_dictionary' => array(
				'top'    => 'flex-start',
				'middle' => 'center',
				'bottom' => 'flex-end',
			),
			'default'              => 'bottom',
			'selectors'            => array( '{{WRAPPER}} .elementor-price-table__original-price' => 'align-self: {{VALUE}}' ),
			'condition'            => array(
				'sale'            => 'yes',
				'original_price!' => '',
			),
		),
	),
	array(
		'control',
		'heading_period_style',
		array(
			'label'     => __( 'Heading period', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'period!' => '' ),
		),
	),
	array(
		'control',
		'period_color',
		array(
			'label'     => __( 'Period color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__period' => 'color: {{VALUE}}' ),
			'condition' => array( 'period!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'period_typography',
			'selector'  => '{{WRAPPER}} .elementor-price-table__period',
			'global'    => array( 'default' => 'globals/typography?id=secondary' ),
			'condition' => array( 'period!' => '' ),
		),
	),
	array(
		'control',
		'period_position',
		array(
			'label'       => __( 'Period position', 'openbuilder' ),
			'type'        => 'select',
			'label_block' => false,
			'options'     => array(
				'below'  => __( 'Below', 'openbuilder' ),
				'beside' => __( 'Beside', 'openbuilder' ),
			),
			'default'     => 'below',
			'condition'   => array( 'period!' => '' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_features_list_style',
		array(
			'label' => __( 'Features list', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'features_list_bg_color',
		array(
			'label'     => __( 'Features list background color', 'openbuilder' ),
			'type'      => 'color',
			'separator' => 'before',
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__features-list' => 'background-color: {{VALUE}}',
			),
		),
	),
	array(
		'responsive',
		'features_list_padding',
		array(
			'label'      => __( 'Features list padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__features-list' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'features_list_color',
		array(
			'label'     => __( 'Features list color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'separator' => 'before',
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__features-list' => '--e-price-table-features-list-color: {{VALUE}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'features_list_typography',
			'selector' => '{{WRAPPER}} .elementor-price-table__features-list li',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'control',
		'features_list_alignment',
		array(
			'label'                => __( 'Features list alignment', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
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
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => is_rtl() ? 'end' : 'start',
				'right' => is_rtl() ? 'start' : 'end',
			),
			'selectors'            => array( '{{WRAPPER}} .elementor-price-table__features-list' => 'text-align: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'item_width',
		array(
			'label'     => __( 'Item width', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'%' => array(
					'min' => 25,
					'max' => 100,
				),
			),
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__feature-inner' => 'margin-left: calc((100% - {{SIZE}}%)/2); margin-right: calc((100% - {{SIZE}}%)/2)',
			),
		),
	),
	array(
		'control',
		'list_divider',
		array(
			'label'     => __( 'List divider', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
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
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
			),
			'default'   => 'solid',
			'condition' => array( 'list_divider' => 'yes' ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__features-list li:before' => 'border-top-style: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'divider_color',
		array(
			'label'     => __( 'Divider color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '#ddd',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'condition' => array( 'list_divider' => 'yes' ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__features-list li:before' => 'border-top-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'divider_weight',
		array(
			'label'      => __( 'Divider weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 2 ),
			'range'      => array(
				'px'  => array(
					'min' => 1,
					'max' => 10,
				),
				'em'  => array( 'max' => 1 ),
				'rem' => array( 'max' => 1 ),
			),
			'condition'  => array( 'list_divider' => 'yes' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__features-list li:before' => 'border-top-width: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'divider_width',
		array(
			'label'     => __( 'Divider width', 'openbuilder' ),
			'type'      => 'slider',
			'condition' => array( 'list_divider' => 'yes' ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-price-table__features-list li:before' => 'margin-left: calc((100% - {{SIZE}}%)/2); margin-right: calc((100% - {{SIZE}}%)/2)',
			),
		),
	),
	array(
		'control',
		'divider_gap',
		array(
			'label'      => __( 'Divider gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 15 ),
			'range'      => array(
				'px'  => array(
					'min' => 1,
					'max' => 50,
				),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'condition'  => array( 'list_divider' => 'yes' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__features-list li:before' => 'margin-top: {{SIZE}}{{UNIT}}; margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_footer_style',
		array(
			'label'     => __( 'Footer', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'footer_bg_color',
		array(
			'label'     => __( 'Footer background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__footer' => 'background-color: {{VALUE}}' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'responsive',
		'footer_padding',
		array(
			'label'      => __( 'Footer padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__footer' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'heading_footer_button',
		array(
			'label'     => __( 'Heading footer button', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_size',
		array(
			'label'     => __( 'Button size', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'md',
			'options'   => array(
				'xs' => __( 'Xs', 'openbuilder' ),
				'sm' => __( 'Sm', 'openbuilder' ),
				'md' => __( 'Md', 'openbuilder' ),
				'lg' => __( 'Lg', 'openbuilder' ),
				'xl' => __( 'Xl', 'openbuilder' ),
			),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array( 'tabs', 'tabs_button_style' ),
	array(
		'tab',
		'tab_button_normal',
		array(
			'label'     => __( 'Normal', 'openbuilder' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__button' => 'color: {{VALUE}};' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'button_typography',
			'global'    => array( 'default' => 'globals/typography?id=accent' ),
			'selector'  => '{{WRAPPER}} .elementor-price-table__button',
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-price-table__button',
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'global' => array( 'default' => 'globals/colors?id=accent' ) ),
			),
			'condition'      => array( 'button_text!' => '' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'      => 'button_border',
			'selector'  => '{{WRAPPER}} .elementor-price-table__button',
			'separator' => 'before',
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_border_radius',
		array(
			'label'      => __( 'Button border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_text_padding',
		array(
			'label'      => __( 'Button text padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'button_text!' => '' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'tab_button_hover',
		array(
			'label'     => __( 'Hover', 'openbuilder' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_hover_color',
		array(
			'label'     => __( 'Button hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__button:hover' => 'color: {{VALUE}};' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_background_hover',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-price-table__button:hover',
			'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
			'condition'      => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_hover_border_color',
		array(
			'label'     => __( 'Button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-price-table__button:hover' => 'border-color: {{VALUE}};' ),
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array(
		'control',
		'button_hover_animation',
		array(
			'label'     => __( 'Button hover animation', 'openbuilder' ),
			'type'      => 'hover_animation',
			'condition' => array( 'button_text!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'heading_additional_info',
		array(
			'label'      => __( 'Heading additional info', 'openbuilder' ),
			'type'       => 'heading',
			'separator'  => 'before',
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'button_text',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'footer_additional_info',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'control',
		'additional_info_color',
		array(
			'label'      => __( 'Additional info color', 'openbuilder' ),
			'type'       => 'color',
			'global'     => array( 'default' => 'globals/colors?id=text' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-price-table__additional_info' => 'color: {{VALUE}}' ),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'button_text',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'footer_additional_info',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'       => 'additional_info_typography',
			'selector'   => '{{WRAPPER}} .elementor-price-table__additional_info',
			'global'     => array( 'default' => 'globals/typography?id=text' ),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'button_text',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'footer_additional_info',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array(
		'control',
		'additional_info_margin',
		array(
			'label'      => __( 'Additional info margin', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array(
				'top'    => 15,
				'right'  => 30,
				'bottom' => 0,
				'left'   => 30,
				'unit'   => 'px',
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-price-table__additional_info' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}',
			),
			'conditions' => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'button_text',
						'operator' => '!==',
						'value'    => '',
					),
					array(
						'name'     => 'footer_additional_info',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_ribbon_style',
		array(
			'label'     => __( 'Ribbon', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'show_ribbon' => 'yes' ),
		),
	),
	array(
		'control',
		'ribbon_bg_color',
		array(
			'label'     => __( 'Ribbon background color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=accent' ),
			'selectors' => array( '{{WRAPPER}} .elementor-ribbon-inner' => 'background-color: {{VALUE}}' ),
			'condition' => array( 'show_ribbon' => 'yes' ),
		),
	),
	array(
		'responsive',
		'ribbon_distance',
		array(
			'label'      => __( 'Ribbon distance', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-ribbon-inner' => 'margin-top: {{SIZE}}{{UNIT}}; transform: ' . ( is_rtl() ? 'translateY(-50%) translateX({{SIZE}}{{UNIT}}) rotate(-45deg)' : 'translateY(-50%) translateX(-50%) translateX({{SIZE}}{{UNIT}}) rotate(-45deg)' ),
			),
			'condition'  => array( 'show_ribbon' => 'yes' ),
		),
	),
	array(
		'control',
		'ribbon_text_color',
		array(
			'label'     => __( 'Ribbon text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '#ffffff',
			'separator' => 'before',
			'selectors' => array( '{{WRAPPER}} .elementor-ribbon-inner' => 'color: {{VALUE}}' ),
			'condition' => array( 'show_ribbon' => 'yes' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'ribbon_typography',
			'selector'  => '{{WRAPPER}} .elementor-ribbon-inner',
			'global'    => array( 'default' => 'globals/typography?id=accent' ),
			'condition' => array( 'show_ribbon' => 'yes' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-ribbon-inner',
			'condition' => array( 'show_ribbon' => 'yes' ),
		),
	),
	array( 'end_section' ),
);
