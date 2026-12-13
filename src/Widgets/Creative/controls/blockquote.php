<?php
/**
 * Controls of the Blockquote widget, in registration order.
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
	array( 'section', 'section_blockquote_content', array( 'label' => __( 'Blockquote content', 'openbuilder' ) ) ),
	array(
		'control',
		'blockquote_skin',
		array(
			'label'        => __( 'Blockquote skin', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'border'    => __( 'Border', 'openbuilder' ),
				'quotation' => __( 'Quotation', 'openbuilder' ),
				'boxed'     => __( 'Boxed', 'openbuilder' ),
				'clean'     => __( 'Clean', 'openbuilder' ),
			),
			'default'      => 'border',
			'prefix_class' => 'elementor-blockquote--skin-',
			'separator'    => 'after',
		),
	),
	array(
		'control',
		'blockquote_content',
		array(
			'label'   => __( 'Blockquote content', 'openbuilder' ),
			'type'    => 'textarea',
			'dynamic' => array( 'active' => true ),
			'default' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Ut elit tellus, luctus nec ullamcorper mattis, pulvinar dapibus leo.Lorem ipsum dolor sit amet consectetur adipiscing elit dolor',
			'rows'    => 10,
		),
	),
	array(
		'control',
		'author_name',
		array(
			'label'     => __( 'Author name', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => 'John Doe',
			'separator' => 'after',
		),
	),
	array(
		'control',
		'tweet_button',
		array(
			'label'     => __( 'Tweet button', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'tweet_button_view',
		array(
			'label'        => __( 'Tweet button view', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'icon-text' => __( 'Icon text', 'openbuilder' ),
				'icon'      => __( 'Icon', 'openbuilder' ),
				'text'      => __( 'Text', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-blockquote--button-view-',
			'default'      => 'icon-text',
			'render_type'  => 'template',
			'condition'    => array( 'tweet_button' => 'yes' ),
		),
	),
	array(
		'control',
		'tweet_button_skin',
		array(
			'label'        => __( 'Tweet button skin', 'openbuilder' ),
			'type'         => 'select',
			'options'      => array(
				'classic' => __( 'Classic', 'openbuilder' ),
				'bubble'  => __( 'Bubble', 'openbuilder' ),
				'link'    => __( 'Link', 'openbuilder' ),
			),
			'default'      => 'classic',
			'prefix_class' => 'elementor-blockquote--button-skin-',
			'condition'    => array( 'tweet_button' => 'yes' ),
		),
	),
	array(
		'control',
		'tweet_button_label',
		array(
			'label'     => __( 'Tweet button label', 'openbuilder' ),
			'type'      => 'text',
			'default'   => 'Tweet',
			'condition' => array(
				'tweet_button'       => 'yes',
				'tweet_button_view!' => 'icon',
			),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'user_name',
		array(
			'label'     => __( 'User name', 'openbuilder' ),
			'type'      => 'text',
			'condition' => array( 'tweet_button' => 'yes' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'url_type',
		array(
			'label'     => __( 'Url type', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'current_page' => __( 'Current page', 'openbuilder' ),
				'none'         => __( 'None', 'openbuilder' ),
				'custom'       => __( 'Custom', 'openbuilder' ),
			),
			'default'   => 'current_page',
			'condition' => array( 'tweet_button' => 'yes' ),
		),
	),
	array(
		'control',
		'url',
		array(
			'label'       => __( 'Url', 'openbuilder' ),
			'type'        => 'text',
			'input_type'  => 'url',
			'dynamic'     => array(
				'active'     => true,
				'categories' => array( 'post_meta', 'url' ),
			),
			'label_block' => true,
			'condition'   => array(
				'tweet_button' => 'yes',
				'url_type'     => 'custom',
			),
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
		'responsive',
		'alignment',
		array(
			'label'        => __( 'Alignment', 'openbuilder' ),
			'type'         => 'choose',
			'options'      => array(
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
			'prefix_class' => 'elementor-blockquote--align-',
			'separator'    => 'after',
		),
	),
	array(
		'control',
		'heading_content_style',
		array(
			'label'     => __( 'Heading content', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'content_text_color',
		array(
			'label'     => __( 'Content text color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'selectors' => array( '{{WRAPPER}} .elementor-blockquote__content' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'content_typography',
			'selector' => '{{WRAPPER}} .elementor-blockquote__content',
		),
	),
	array(
		'responsive',
		'content_gap',
		array(
			'label'      => __( 'Content gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-blockquote__content +.e-q-footer' => 'margin-top: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'heading_author_style',
		array(
			'label'     => __( 'Heading author', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'author_text_color',
		array(
			'label'     => __( 'Author text color', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}} .elementor-blockquote__author' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'author_typography',
			'selector' => '{{WRAPPER}} .elementor-blockquote__author',
		),
	),
	array(
		'responsive',
		'author_gap',
		array(
			'label'      => __( 'Author gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'default'    => array( 'size' => 20 ),
			'selectors'  => array( '{{WRAPPER}} .elementor-blockquote__author' => 'margin-bottom: {{SIZE}}{{UNIT}}' ),
			'condition'  => array(
				'alignment'    => 'center',
				'tweet_button' => 'yes',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_button_style',
		array(
			'label' => __( 'Button', 'openbuilder' ),
			'tab'   => 'style',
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
					'step' => 0.1,
				),
			),
			'selectors' => array(
				'{{WRAPPER}} .elementor-blockquote__tweet-button' => 'font-size: calc({{SIZE}}{{UNIT}} * 10);',
			),
		),
	),
	array(
		'responsive',
		'button_border_radius',
		array(
			'label'      => __( 'Button border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-blockquote__tweet-button' => 'border-radius: {{SIZE}}{{UNIT}}',
			),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array(
					'min' => 0,
					'max' => 5,
				),
				'rem' => array(
					'min' => 0,
					'max' => 5,
				),
			),
		),
	),
	array( 'tabs', 'tabs_button_style' ),
	array( 'tab', 'tab_button_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'button_background_color',
		array(
			'label'     => __( 'Button background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-blockquote__tweet-button' => 'background-color: {{VALUE}}',
				'body:not(.rtl) {{WRAPPER}} .elementor-blockquote__tweet-button:before, body {{WRAPPER}}.elementor-blockquote--align-left .elementor-blockquote__tweet-button:before' => 'border-right-color: {{VALUE}}; border-left-color: transparent',
				'body.rtl {{WRAPPER}} .elementor-blockquote__tweet-button:before, body {{WRAPPER}}.elementor-blockquote--align-right .elementor-blockquote__tweet-button:before' => 'border-left-color: {{VALUE}}; border-right-color: transparent',
			),
			'condition' => array( 'tweet_button_skin!' => 'link' ),
		),
	),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-blockquote__tweet-button' => 'color: {{VALUE}}',
				'{{WRAPPER}} .elementor-blockquote__tweet-button svg' => 'fill: {{VALUE}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tab_button_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'button_background_color_hover',
		array(
			'label'     => __( 'Button background color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-blockquote__tweet-button:hover' => 'background-color: {{VALUE}}',
				'body:not(.rtl) {{WRAPPER}} .elementor-blockquote__tweet-button:hover:before, body {{WRAPPER}}.elementor-blockquote--align-left .elementor-blockquote__tweet-button:hover:before' => 'border-right-color: {{VALUE}}; border-left-color: transparent',
				'body.rtl {{WRAPPER}} .elementor-blockquote__tweet-button:before, body {{WRAPPER}}.elementor-blockquote--align-right .elementor-blockquote__tweet-button:hover:before' => 'border-left-color: {{VALUE}}; border-right-color: transparent',
			),
			'condition' => array( 'tweet_button_skin!' => 'link' ),
		),
	),
	array(
		'control',
		'button_text_color_hover',
		array(
			'label'     => __( 'Button text color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-blockquote__tweet-button:hover' => 'color: {{VALUE}}',
				'{{WRAPPER}} .elementor-blockquote__tweet-button:hover svg' => 'fill: {{VALUE}}',
			),
		),
	),
	array(
		'control',
		'button_transition_duration',
		array(
			'label'      => __( 'Button transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 'ms' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-blockquote__tweet-button' => 'transition-duration: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'typography',
		array(
			'name'           => 'button_typography',
			'selector'       => '{{WRAPPER}} .elementor-blockquote__tweet-button span, {{WRAPPER}} .elementor-blockquote__tweet-button i',
			'separator'      => 'before',
			'fields_options' => array(
				'font_family' => array(
					'selectors' => array(
						'{{WRAPPER}} .elementor-blockquote__tweet-button' => 'font-family: "{{VALUE}}", Sans-serif;',
					),
				),
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_border_style',
		array(
			'label'     => __( 'Border', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'blockquote_skin' => 'border' ),
		),
	),
	array( 'tabs', 'tabs_border_style' ),
	array( 'tab', 'tab_border_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'border_color',
		array(
			'label'     => __( 'Border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-blockquote' => 'border-color: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'border_width',
		array(
			'label'      => __( 'Border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}} .elementor-blockquote' => 'border-left-width: {{SIZE}}{{UNIT}}',
				'body.rtl {{WRAPPER}} .elementor-blockquote' => 'border-right-width: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'border_gap',
		array(
			'label'      => __( 'Border gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}} .elementor-blockquote' => 'padding-left: {{SIZE}}{{UNIT}}',
				'body.rtl {{WRAPPER}} .elementor-blockquote' => 'padding-right: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tab_border_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'border_color_hover',
		array(
			'label'     => __( 'Border color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-blockquote:hover' => 'border-color: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'border_width_hover',
		array(
			'label'      => __( 'Border width hover', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}} .elementor-blockquote:hover' => 'border-left-width: {{SIZE}}{{UNIT}}',
				'body.rtl {{WRAPPER}} .elementor-blockquote:hover' => 'border-right-width: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'border_gap_hover',
		array(
			'label'      => __( 'Border gap hover', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}} .elementor-blockquote:hover' => 'padding-left: {{SIZE}}{{UNIT}}',
				'body.rtl {{WRAPPER}} .elementor-blockquote:hover' => 'padding-right: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'control',
		'border_transition_duration',
		array(
			'label'      => __( 'Border transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 'ms' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-blockquote' => 'transition-duration: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'border_vertical_padding',
		array(
			'label'      => __( 'Border vertical padding', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-blockquote' => 'padding-top: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}}',
			),
			'separator'  => 'before',
			'condition'  => array( 'blockquote_skin' => 'border' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_box_style',
		array(
			'label'     => __( 'Box', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'blockquote_skin!' => 'border' ),
		),
	),
	array(
		'responsive',
		'box_padding',
		array(
			'label'      => __( 'Box padding', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-blockquote' => 'padding: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'tabs', 'tabs_box_style' ),
	array( 'tab', 'tab_box_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'box_background_color',
		array(
			'label'     => __( 'Box background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-blockquote' => 'background-color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'box_border',
			'selector' => '{{WRAPPER}} .elementor-blockquote',
		),
	),
	array(
		'responsive',
		'box_border_radius',
		array(
			'label'      => __( 'Box border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-blockquote' => 'border-radius: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_box_shadow',
			'exclude'  => array( 'box_shadow_position' ),
			'selector' => '{{WRAPPER}} .elementor-blockquote',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'tab_box_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'box_background_color_hover',
		array(
			'label'     => __( 'Box background color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-blockquote:hover' => 'background-color: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'box_border_hover',
			'selector' => '{{WRAPPER}} .elementor-blockquote:hover',
		),
	),
	array(
		'responsive',
		'box_border_radius_hover',
		array(
			'label'      => __( 'Box border radius hover', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-blockquote:hover' => 'border-radius: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'box_box_shadow_hover',
			'exclude'  => array( 'box_shadow_position' ),
			'selector' => '{{WRAPPER}} .elementor-blockquote:hover',
		),
	),
	array(
		'control',
		'box_transition_duration',
		array(
			'label'      => __( 'Box transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 'ms' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-blockquote' => 'transition-duration: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_quote_style',
		array(
			'label'     => __( 'Quote', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'blockquote_skin' => 'quotation' ),
		),
	),
	array(
		'control',
		'quote_text_color',
		array(
			'label'     => __( 'Quote text color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-blockquote:before' => 'color: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'quote_size',
		array(
			'label'     => __( 'Quote size', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0.5,
					'max'  => 2,
					'step' => 0.1,
				),
			),
			'default'   => array( 'size' => 1 ),
			'selectors' => array(
				'{{WRAPPER}} .elementor-blockquote:before' => 'font-size: calc({{SIZE}}{{UNIT}} * 100)',
			),
		),
	),
	array(
		'responsive',
		'quote_gap',
		array(
			'label'      => __( 'Quote gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-blockquote__content' => 'margin-top: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_section' ),
);
