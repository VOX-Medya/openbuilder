<?php
/**
 * Controls of the Search widget, in registration order.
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
	array( 'section', 'content_section_search_field', array( 'label' => __( 'Content section search field', 'openbuilder' ) ) ),
	array(
		'control',
		'heading_input',
		array(
			'label' => __( 'Heading input', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'search_input_placeholder_text',
		array(
			'label'       => __( 'Search input placeholder text', 'openbuilder' ),
			'label_block' => true,
			'type'        => 'text',
			'default'     => 'Type to start searching...',
			'dynamic'     => array( 'active' => true ),
		),
	),
	array(
		'control',
		'icon_search',
		array(
			'label'            => __( 'Icon search', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'label_block'      => false,
		),
	),
	array(
		'control',
		'autocomplete',
		array(
			'label'        => __( 'Autocomplete', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'separator'    => 'before',
			'return_value' => 'yes',
		),
	),
	array(
		'control',
		'heading_clear',
		array(
			'label'     => __( 'Heading clear', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'icon_clear',
		array(
			'label'            => __( 'Icon clear', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'skin_settings'    => array( 'inline' => array( 'icon' => array( 'icon' => 'eicon-close' ) ) ),
			'label_block'      => false,
			'default'          => array(
				'value'   => 'fas fa-times',
				'library' => 'fa-solid',
			),
		),
	),
	array(
		'control',
		'heading_submit',
		array(
			'label'     => __( 'Heading submit', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'submit_trigger',
		array(
			'label'              => __( 'Submit trigger', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'click_submit' => __( 'Click submit', 'openbuilder' ),
				'key_enter'    => __( 'Key enter', 'openbuilder' ),
				'both'         => __( 'Both', 'openbuilder' ),
			),
			'default'            => 'click_submit',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'submit_button_text',
		array(
			'label'     => __( 'Submit button text', 'openbuilder' ),
			'type'      => 'text',
			'default'   => 'Search',
			'condition' => array( 'submit_trigger!' => 'key_enter' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'icon_submit',
		array(
			'label'            => __( 'Icon submit', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'skin'             => 'inline',
			'label_block'      => false,
			'condition'        => array( 'submit_trigger!' => 'key_enter' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'content_section_results', array( 'label' => __( 'Content section results', 'openbuilder' ) ) ),
	array(
		'control',
		'live_results',
		array(
			'label'              => __( 'Live results', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => '',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'template_id',
		array(
			'label'              => __( 'Choose a template', 'openbuilder' ),
			'type'               => 'template_query',
			'label_block'        => true,
			'autocomplete'       => array(
				'object' => 'library_template',
				'query'  => array(
					'post_status' => 'publish',
					'meta_query'  => array(
						array(
							'key'     => '_elementor_template_type',
							'value'   => 'loop-item',
							'compare' => 'IN',
						),
					),
				),
			),
			'actions'            => array(
				'new'  => array(
					'visible'         => true,
					'document_config' => array( 'type' => 'loop-item' ),
					'after_action'    => 'redirect',
				),
				'edit' => array(
					'visible'      => true,
					'after_action' => 'redirect',
				),
			),
			'condition'          => array( 'live_results' => 'yes' ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'minimum_search_characters',
		array(
			'label'              => __( 'Minimum search characters', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 3,
			'min'                => 1,
			'condition'          => array(
				'live_results' => 'yes',
				'template_id!' => '',
			),
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'number_of_columns',
		array(
			'label'     => __( 'Number of columns', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 1,
			'min'       => 1,
			'selectors' => array( '{{WRAPPER}}' => '--e-search-results-columns: {{VALUE}}' ),
			'condition' => array(
				'live_results' => 'yes',
				'template_id!' => '',
			),
		),
	),
	array(
		'responsive',
		'number_of_items',
		array(
			'label'     => __( 'Number of items', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 6,
			'min'       => 1,
			'condition' => array(
				'live_results' => 'yes',
				'template_id!' => '',
			),
		),
	),
	array(
		'control',
		'equal_height',
		array(
			'label'     => __( 'Equal height', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array(
				'live_results' => 'yes',
				'template_id!' => '',
			),
			'selectors' => array(
				'{{WRAPPER}}' => '--e-search-results-grid-auto-rows: 1fr; --e-search-loop-item-equal-height: 100%',
			),
		),
	),
	array(
		'control',
		'enable_loader',
		array(
			'label'     => __( 'Enable loader', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'condition' => array(
				'live_results' => 'yes',
				'template_id!' => '',
			),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'enable_nothing_found_message',
		array(
			'label'     => __( 'Nothing Found Message', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
			'condition' => array(
				'live_results' => 'yes',
				'template_id!' => '',
			),
			'separator' => 'before',
		),
	),
	array(
		'control',
		'nothing_found_message_description',
		array(
			'raw'             => __( 'Shown when a search finds nothing.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-descriptor',
			'condition'       => array(
				'enable_nothing_found_message' => 'yes',
				'live_results'                 => 'yes',
				'template_id!'                 => '',
			),
		),
	),
	array(
		'control',
		'nothing_found_message_text',
		array(
			'label'     => __( 'Nothing found message text', 'openbuilder' ),
			'type'      => 'textarea',
			'dynamic'   => array( 'active' => true ),
			'condition' => array(
				'enable_nothing_found_message' => 'yes',
				'live_results'                 => 'yes',
				'template_id!'                 => '',
			),
			'default'   => 'It seems we can’t find what you’re looking for.',
		),
	),
	array(
		'control',
		'nothing_found_message_html_tag',
		array(
			'label'     => __( 'Nothing found message html tag', 'openbuilder' ),
			'type'      => 'select',
			'options'   => array(
				'h1'   => __( 'H1', 'openbuilder' ),
				'h2'   => __( 'H2', 'openbuilder' ),
				'h3'   => __( 'H3', 'openbuilder' ),
				'h4'   => __( 'H4', 'openbuilder' ),
				'h5'   => __( 'H5', 'openbuilder' ),
				'h6'   => __( 'H6', 'openbuilder' ),
				'div'  => __( 'Div', 'openbuilder' ),
				'span' => __( 'Span', 'openbuilder' ),
			),
			'default'   => 'div',
			'condition' => array(
				'enable_nothing_found_message' => 'yes',
				'live_results'                 => 'yes',
				'template_id!'                 => '',
			),
		),
	),
	array( 'end_section' ),
	array( 'section', 'content_section_query', array( 'label' => __( 'Content section query', 'openbuilder' ) ) ),
	array(
		'group',
		'query-group',
		array(
			'name'           => 'search_query',
			'presets'        => array( 'full' ),
			'fields_options' => array(
				'post_type' => array(
					'default' => 'any',
					'options' => array(
						'any'                => 'All',
						'product'            => 'Products',
						'post'               => 'Posts',
						'page'               => 'Pages',
						'e-floating-buttons' => 'Floating Elements',
					),
				),
				'exclude'   => array(
					'options' => array(
						'terms'            => 'Term',
						'authors'          => 'Author',
						'manual_selection' => 'Manual Selection',
					),
				),
			),
			'exclude'        => array( 'avoid_duplicates', 'offset', 'posts_per_page' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'content_section_additional_settings', array( 'label' => __( 'Content section additional settings', 'openbuilder' ) ) ),
	array(
		'control',
		'heading_pagination',
		array(
			'label' => __( 'Heading pagination', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'pagination_type_options',
		array(
			'label'              => __( 'Pagination type options', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'none'                  => __( 'None', 'openbuilder' ),
				'numbers'               => __( 'Numbers', 'openbuilder' ),
				'previous_next'         => __( 'Previous next', 'openbuilder' ),
				'numbers_previous_next' => __( 'Numbers previous next', 'openbuilder' ),
			),
			'default'            => 'none',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'pagination_prev_label',
		array(
			'label'     => __( 'Pagination prev label', 'openbuilder' ),
			'dynamic'   => array( 'active' => true ),
			'default'   => 'Previous',
			'condition' => array( 'pagination_type_options' => array( 'previous_next', 'numbers_previous_next' ) ),
		),
	),
	array(
		'control',
		'pagination_next_label',
		array(
			'label'     => __( 'Pagination next label', 'openbuilder' ),
			'default'   => 'Next',
			'condition' => array( 'pagination_type_options' => array( 'previous_next', 'numbers_previous_next' ) ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'page_limit_settings',
		array(
			'label'              => __( 'Page limit settings', 'openbuilder' ),
			'type'               => 'number',
			'default'            => 5,
			'frontend_available' => true,
			'condition'          => array(
				'pagination_type_options' => array( 'numbers_previous_next', 'numbers', 'previous_next' ),
			),
		),
	),
	array(
		'control',
		'pagination_shorten_settings',
		array(
			'label'        => __( 'Pagination shorten settings', 'openbuilder' ),
			'label_on'     => __( 'Yes', 'openbuilder' ),
			'label_off'    => __( 'No', 'openbuilder' ),
			'type'         => 'switcher',
			'return_value' => 'yes',
			'condition'    => array( 'pagination_type_options' => array( 'numbers_previous_next', 'numbers' ) ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_search_field_style',
		array(
			'label' => __( 'Search field', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'search_field_typography',
			'selector' => '{{WRAPPER}} .e-search-input',
		),
	),
	array(
		'control',
		'placeholder_color',
		array(
			'label'     => __( 'Placeholder color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-placeholder-color: {{VALUE}};' ),
		),
	),
	array( 'tabs', 'search_field_tabs' ),
	array( 'tab', 'search_field_tab_input_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'group',
		'background',
		array(
			'name'           => 'search_field_background_normal',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .e-search-input',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'control',
		'search_field_input_text_color_normal',
		array(
			'label'     => __( 'Search field input text color normal', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'selectors' => array( '{{WRAPPER}}' => '--e-search-input-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'search_field_icon_search_normal_color_normal',
		array(
			'label'     => __( 'Search field icon search normal color normal', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-icon-label-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'search_field_border_normal',
			'selector' => '{{WRAPPER}} .e-search-input',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'search_field_box_shadow__normal',
			'selector' => '{{WRAPPER}} .e-search-input',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'search_field_tab_input_focus', array( 'label' => __( 'Focus', 'openbuilder' ) ) ),
	array(
		'group',
		'background',
		array(
			'name'           => 'search_field_background_focus',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}}.e-focus .e-search-input',
			'fields_options' => array( 'color' => array( 'label' => __( 'Color', 'openbuilder' ) ) ),
		),
	),
	array(
		'control',
		'search_field_input_text_color_focus',
		array(
			'label'     => __( 'Search field input text color focus', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=text' ),
			'selectors' => array( '{{WRAPPER}}.e-focus' => '--e-search-input-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'search_field_icon_search_normal_color_focus',
		array(
			'label'     => __( 'Search field icon search normal color focus', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}.e-focus' => '--e-search-icon-label-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'search_field_border_focus',
			'selector' => '{{WRAPPER}}.e-focus .e-search-input',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'search_field_box_shadow__focus',
			'selector' => '{{WRAPPER}}.e-focus .e-search-input',
		),
	),
	array(
		'control',
		'search_field_search_input_transition',
		array(
			'label'      => __( 'Search field search input transition', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 's' ),
			'range'      => array(
				's'  => array( 'max' => 5 ),
				'ms' => array( 'max' => 5000 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-input-transition: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'search_field_border_radius',
		array(
			'label'      => __( 'Search field border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-search-input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'search_field_padding',
		array(
			'label'      => __( 'Search field padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-search-input-padding-block-start: {{TOP}}{{UNIT}}; --e-search-input-padding-inline-start: {{LEFT}}{{UNIT}}; --e-search-input-padding-block-end: {{BOTTOM}}{{UNIT}}; --e-search-input-padding-inline-end: {{RIGHT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'search_field_icon_label_size',
		array(
			'label'      => __( 'Search field icon label size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-icon-label-size: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'before',
			'condition'  => array( 'icon_search[value]!' => '' ),
		),
	),
	array(
		'responsive',
		'search_field_icon_gap',
		array(
			'label'      => __( 'Search field icon gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
				'vw'  => array( 'max' => 50 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-input-gap: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'icon_search[value]!' => '' ),
		),
	),
	array(
		'responsive',
		'search_field_submit_gap',
		array(
			'label'      => __( 'Search field submit gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
				'vw'  => array( 'max' => 50 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-submit-margin-inline-start: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'style_section_clear',
		array(
			'label'     => __( 'Style section clear', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'icon_clear[value]!' => '' ),
		),
	),
	array(
		'responsive',
		'icon_clear_size',
		array(
			'label'      => __( 'Icon clear size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
				'vw'  => array( 'max' => 50 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-icon-clear-size: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'tabs', 'icon_clear_color_tabs' ),
	array( 'tab', 'icon_clear_normal_tab', array( 'label' => __( 'Icon clear normal', 'openbuilder' ) ) ),
	array(
		'control',
		'icon_clear_normal_color',
		array(
			'label'     => __( 'Icon clear normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-icon-clear-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'icon_clear_hover_tab', array( 'label' => __( 'Icon clear hover', 'openbuilder' ) ) ),
	array(
		'control',
		'icon_clear_hover_color',
		array(
			'label'     => __( 'Icon clear hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-search-input-wrapper > svg:hover' => '--e-search-icon-clear-color: {{VALUE}};',
				'{{WRAPPER}} .e-search-input-wrapper > i:hover' => '--e-search-icon-clear-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'icon_clear_hover_transition',
		array(
			'label'      => __( 'Icon clear hover transition', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 's' ),
			'range'      => array(
				's'  => array( 'max' => 5 ),
				'ms' => array( 'max' => 5000 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-icon-clear-transition: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'style_section_submit',
		array(
			'label'     => __( 'Style section submit', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'submit_trigger!' => 'key_enter' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'submit_typography',
			'selector' => '{{WRAPPER}} .e-search-submit span',
		),
	),
	array(
		'responsive',
		'icon_submit_position',
		array(
			'label'                => __( 'Icon submit position', 'openbuilder' ),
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
			'condition'            => array( 'icon_submit[value]!' => '' ),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start' => '--e-search-submit-button-flex-direction: row; --e-search-submit-icon-margin-inline-start: 0px; --e-search-submit-icon-margin-inline-end: var(--e-search-submit-icon-gap);',
				'end'   => '--e-search-submit-button-flex-direction: row-reverse; --e-search-submit-icon-margin-inline-start: var(--e-search-submit-icon-gap); --e-search-submit-icon-margin-inline-end: 0px;',
			),
		),
	),
	array(
		'responsive',
		'icon_submit_size',
		array(
			'label'      => __( 'Icon submit size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
				'vw'  => array( 'max' => 50 ),
			),
			'condition'  => array( 'icon_submit[value]!' => '' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-icon-submit-size: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'icon_submit_gap',
		array(
			'label'      => __( 'Icon submit gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
				'vw'  => array( 'max' => 50 ),
			),
			'condition'  => array( 'icon_submit[value]!' => '' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-submit-icon-gap: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'tabs', 'submit_style_tabs' ),
	array( 'tab', 'submit_style_normal_tab', array( 'label' => __( 'Submit style normal', 'openbuilder' ) ) ),
	array(
		'control',
		'submit_text_color_normal',
		array(
			'label'     => __( 'Submit text color normal', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-submit-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'submit_icon_color_normal',
		array(
			'label'     => __( 'Submit icon color normal', 'openbuilder' ),
			'type'      => 'color',
			'condition' => array( 'icon_submit[value]!' => '' ),
			'selectors' => array( '{{WRAPPER}}' => '--e-search-icon-submit-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'submit_background_normal',
			'types'    => array( 'classic', 'gradient' ),
			'exclude'  => array( 'image' ),
			'selector' => '{{WRAPPER}} .e-search-submit',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'submit_border_normal',
			'selector' => '{{WRAPPER}} .e-search-submit',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'submit_box_shadow_normal',
			'selector' => '{{WRAPPER}} .e-search-submit',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'submit_style_hover_tab', array( 'label' => __( 'Submit style hover', 'openbuilder' ) ) ),
	array(
		'control',
		'submit_text_color_hover',
		array(
			'label'     => __( 'Submit text color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-search-submit:hover' => '--e-search-submit-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'submit_icon_color_hover',
		array(
			'label'     => __( 'Submit icon color hover', 'openbuilder' ),
			'type'      => 'color',
			'condition' => array( 'icon_submit[value]!' => '' ),
			'selectors' => array(
				'{{WRAPPER}} .e-search-submit:hover' => '--e-search-icon-submit-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'submit_background_hover',
			'types'    => array( 'classic', 'gradient' ),
			'exclude'  => array( 'image' ),
			'selector' => '{{WRAPPER}} .e-search-submit:hover',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'submit_border_hover',
			'selector' => '{{WRAPPER}} .e-search-submit:hover',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'submit_box_shadow_hover',
			'selector' => '{{WRAPPER}} .e-search-submit:hover',
		),
	),
	array(
		'control',
		'submit_hover_animation',
		array(
			'label' => __( 'Submit hover animation', 'openbuilder' ),
			'type'  => 'hover_animation',
		),
	),
	array(
		'control',
		'submit_hover_transition',
		array(
			'label'      => __( 'Submit hover transition', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 's' ),
			'range'      => array(
				's'  => array( 'max' => 5 ),
				'ms' => array( 'max' => 5000 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-submit-hover-transition: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'submit_border_radius',
		array(
			'label'      => __( 'Submit border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-search-submit-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'submit_padding',
		array(
			'label'      => __( 'Submit padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-search-submit-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'style_section_results',
		array(
			'label'     => __( 'Style section results', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'live_results' => 'yes' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'     => 'results_background',
			'types'    => array( 'classic', 'gradient' ),
			'exclude'  => array( 'image' ),
			'selector' => '{{WRAPPER}} .e-search-results-container',
		),
	),
	array(
		'group',
		'border',
		array(
			'name'     => 'results_border_type',
			'selector' => '{{WRAPPER}} .e-search-results-container > div',
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'     => 'results_box_shadow',
			'selector' => '{{WRAPPER}} .e-search-results-container > div',
		),
	),
	array(
		'responsive',
		'results_border_radius',
		array(
			'label'      => __( 'Results border radius', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-search-results-border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'results_padding',
		array(
			'label'      => __( 'Results padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-search-results-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'responsive',
		'results_distance_from_search_field',
		array(
			'label'      => __( 'Results distance from search field', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
				'vw'  => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-input-and-results-gap: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'before',
		),
	),
	array(
		'control',
		'results_is_dropdown_width',
		array(
			'label'              => __( 'Results is dropdown width', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				'search_field' => __( 'Search field', 'openbuilder' ),
				'widget_width' => __( 'Widget width', 'openbuilder' ),
			),
			'default'            => 'search_field',
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'results_is_custom_width',
		array(
			'label'     => __( 'Results is custom width', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
		),
	),
	array(
		'responsive',
		'results_custom_width',
		array(
			'label'      => __( 'Results custom width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 1000 ),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-results-width: {{SIZE}}{{UNIT}};' ),
			'condition'  => array( 'results_is_custom_width' => 'yes' ),
		),
	),
	array(
		'responsive',
		'results_max_height',
		array(
			'label'      => __( 'Results max height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 500 ),
				'%'   => array( 'max' => 50 ),
				'em'  => array( 'max' => 50 ),
				'rem' => array( 'max' => 50 ),
				'vw'  => array( 'max' => 50 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-results-max-height: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'results_alignment',
		array(
			'label'                => __( 'Results alignment', 'openbuilder' ),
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
			'toggle'               => true,
			'condition'            => array( 'results_is_custom_width' => 'yes' ),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'  => '--e-search-results-inset-inline-start: 0; --e-search-results-inset-inline-end: initial; --e-search-results-transform: initial;',
				'center' => '--e-search-results-inset-inline-start: 50%; --e-search-results-inset-inline-end: initial; --e-search-results-transform: translateX(-50%);',
				'end'    => '--e-search-results-inset-inline-start: initial; --e-search-results-inset-inline-end: 0; --e-search-results-transform: initial;',
			),
		),
	),
	array(
		'responsive',
		'search_result_column_gap',
		array(
			'label'      => __( 'Search result column gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-results-column-gap: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'search_result_row_gap',
		array(
			'label'      => __( 'Search result row gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-results-row-gap: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'heading_search_reasult_loader',
		array(
			'label'     => __( 'Heading search reasult loader', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array(
				'live_results'  => 'yes',
				'template_id!'  => '',
				'enable_loader' => 'yes',
			),
		),
	),
	array(
		'control',
		'search_result_loader_icon_color',
		array(
			'label'     => __( 'Search result loader icon color', 'openbuilder' ),
			'type'      => 'color',
			'condition' => array(
				'live_results'  => 'yes',
				'template_id!'  => '',
				'enable_loader' => 'yes',
			),
			'selectors' => array( '{{WRAPPER}}' => '--e-search-loader-icon-color: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'search_result_loader_icon_size',
		array(
			'label'      => __( 'Search result loader icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'condition'  => array(
				'live_results'  => 'yes',
				'template_id!'  => '',
				'enable_loader' => 'yes',
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-loader-icon-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'style_additional_settings',
		array(
			'label'     => __( 'Style additional settings', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array(
				'pagination_type_options' => array( 'numbers_previous_next', 'previous_next', 'numbers' ),
			),
		),
	),
	array(
		'control',
		'heading_style_additional_settings',
		array(
			'label' => __( 'Heading style additional settings', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'style_additional_settings_alignment',
		array(
			'label'     => __( 'Style additional settings alignment', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'flex-start' => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center'     => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'flex-end'   => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'toggle'    => true,
			'selectors' => array( '{{WRAPPER}}' => '--e-search-pagination-justify-content: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'style_additional_settings_vertical_position',
		array(
			'label'                => __( 'Style additional settings vertical position', 'openbuilder' ),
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
				'top'    => '--e-search-pagination-vertical-position: column-reverse',
				'bottom' => '--e-search-pagination-vertical-position: column',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'typography_title',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
			'selector' => '{{WRAPPER}} .elementor-pagination',
		),
	),
	array(
		'control',
		'heading_style_additional_settings_colors',
		array(
			'label'     => __( 'Heading style additional settings colors', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'style_additional_settings_color_tabs' ),
	array( 'tab', 'style_additional_settings_normal_tab', array( 'label' => __( 'Style additional settings normal', 'openbuilder' ) ) ),
	array(
		'control',
		'style_additional_settings_normal_color',
		array(
			'label'     => __( 'Style additional settings normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-pagination-color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'style_additional_settings_hover_tab', array( 'label' => __( 'Style additional settings hover', 'openbuilder' ) ) ),
	array(
		'control',
		'style_additional_settings_hover_color',
		array(
			'label'     => __( 'Style additional settings hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-pagination-hover: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'style_button_color_tabs_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'style_button_color_icon_active',
		array(
			'label'     => __( 'Style button color icon active', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-pagination-current: {{VALUE}}' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'page_numbers_space_between',
		array(
			'label'      => __( 'Page numbers space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem' ),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-pagination-page-numbers-gap: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'top_spacing',
		array(
			'label'      => __( 'Top spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-pagination-block-start-spacing: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'before',
		),
	),
	array(
		'responsive',
		'bottom_spacing',
		array(
			'label'      => __( 'Bottom spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-pagination-block-end-spacing: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'style_section_nothing_found_message',
		array(
			'label'     => __( 'Style section nothing found message', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array(
				'enable_nothing_found_message' => 'yes',
				'live_results'                 => 'yes',
				'template_id!'                 => '',
			),
		),
	),
	array(
		'responsive',
		'nothing_found_message_space_from_top',
		array(
			'label'      => __( 'Nothing found message space from top', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-search-nothing-found-padding-block-start: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'responsive',
		'nothing_found_message_space_from_bottom',
		array(
			'label'      => __( 'Nothing found message space from bottom', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 200 ),
				'em'  => array( 'max' => 20 ),
				'rem' => array( 'max' => 20 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--e-search-nothing-found-padding-block-end: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'nothing_found_message_alignment',
		array(
			'label'     => __( 'Nothing found message alignment', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--e-search-nothing-found-message-alignment: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'nothing_found_message_typography',
			'selector'  => '{{WRAPPER}} .e-search-nothing-found-message',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'nothing_found_message_color',
		array(
			'label'     => __( 'Nothing found message color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-search-nothing-found-message-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'nothing_found_message_text_shadow',
			'selector' => '{{WRAPPER}} .e-search-nothing-found-message',
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'nothing_found_message_text_stroke',
			'selector' => '{{WRAPPER}} .e-search-nothing-found-message',
		),
	),
	array( 'end_section' ),
);
