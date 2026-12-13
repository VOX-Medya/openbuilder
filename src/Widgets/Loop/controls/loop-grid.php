<?php
/**
 * Controls of the Loop Grid widget, in registration order.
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
	array( 'section', 'section_layout', array( 'label' => __( 'Layout', 'openbuilder' ) ) ),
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
				),
				'edit' => array( 'visible' => true ),
			),
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array( 'injection_start', array( 'of' => 'template_id' ) ),
	array(
		'responsive',
		'columns',
		array(
			'label'              => __( 'Columns', 'openbuilder' ),
			'type'               => 'number',
			'tablet_default'     => '2',
			'mobile_default'     => '1',
			'min'                => 1,
			'max'                => 12,
			'prefix_class'       => 'elementor-grid%s-',
			'frontend_available' => true,
			'separator'          => 'before',
			'condition'          => array( 'template_id!' => '' ),
			'selectors'          => array( '{{WRAPPER}}' => '--grid-columns: {{VALUE}}' ),
			'desktop_default'    => '3',
		),
	),
	array(
		'control',
		'posts_per_page',
		array(
			'label'     => __( 'Items Per Page', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 6,
			'min'       => 1,
			'condition' => array( 'template_id!' => '' ),
		),
	),
	array(
		'control',
		'masonry',
		array(
			'label'              => __( 'Masonry', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'condition'          => array(
				'columns!'     => 1,
				'template_id!' => '',
			),
			'render_type'        => 'ui',
			'frontend_available' => true,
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
			'condition' => array(
				'columns!'     => 1,
				'template_id!' => '',
				'masonry'      => '',
			),
			'selectors' => array(
				'{{WRAPPER}} .elementor-loop-container' => 'grid-auto-rows: 1fr',
				'{{WRAPPER}} .e-loop-item > .elementor-section, {{WRAPPER}} .e-loop-item > .elementor-section > .elementor-container, {{WRAPPER}} .e-loop-item > .e-con, {{WRAPPER}} .e-loop-item .elementor-section-wrap  > .e-con' => 'height: 100%',
			),
		),
	),
	array(
		'control',
		'alternate_template',
		array(
			'label'              => __( 'Apply an alternate template', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'condition'          => array(
				'posts_per_page!' => 1,
				'template_id!'    => '',
				'_skin!'          => array( 'post_taxonomy', 'product_taxonomy' ),
			),
			'render_type'        => 'template',
			'frontend_available' => true,
			'separator'          => 'before',
		),
	),
	array(
		'control',
		'alternate_templates',
		array(
			'label'       => __( 'Templates', 'openbuilder' ),
			'type'        => 'repeater',
			'fields'      => array(
				'__ops' => array(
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
							'frontend_available' => true,
							'default'            => '',
						),
					),
					array(
						'control',
						'repeat_template',
						array(
							'label'     => __( 'Position in grid', 'openbuilder' ),
							'type'      => 'number',
							'condition' => array( 'template_id!' => '' ),
							'default'   => '',
						),
					),
					array(
						'control',
						'repeat_template_note',
						array(
							'raw'             => __( 'With "Apply Once" off, the template repeats at every multiple of this position.', 'openbuilder' ),
							'type'            => 'raw_html',
							'content_classes' => 'elementor-descriptor',
							'condition'       => array( 'template_id!' => '' ),
						),
					),
					array(
						'control',
						'show_once',
						array(
							'label'       => __( 'Apply Once', 'openbuilder' ),
							'label_on'    => __( 'Yes', 'openbuilder' ),
							'label_off'   => __( 'No', 'openbuilder' ),
							'type'        => 'switcher',
							'default'     => 'yes',
							'condition'   => array( 'template_id!' => '' ),
							'render_type' => 'template',
						),
					),
					array(
						'responsive',
						'column_span',
						array(
							'label'     => __( 'Column span', 'openbuilder' ),
							'type'      => 'select',
							'default'   => '1',
							'options'   => array(
								1  => __( '1', 'openbuilder' ),
								2  => __( '2', 'openbuilder' ),
								3  => __( '3', 'openbuilder' ),
								4  => __( '4', 'openbuilder' ),
								5  => __( '5', 'openbuilder' ),
								6  => __( '6', 'openbuilder' ),
								7  => __( '7', 'openbuilder' ),
								8  => __( '8', 'openbuilder' ),
								9  => __( '9', 'openbuilder' ),
								10 => __( '10', 'openbuilder' ),
								11 => __( '11', 'openbuilder' ),
								12 => __( '12', 'openbuilder' ),
							),
							'condition' => array( 'template_id!' => '' ),
							'selectors' => array(
								'{{WRAPPER}} {{CURRENT_ITEM}}' => 'grid-column: span min( {{VALUE}}, var(--grid-columns) );',
							),
						),
					),
					array(
						'control',
						'column_span_note',
						array(
							'raw'             => __( 'Number of grid columns this item covers.', 'openbuilder' ),
							'type'            => 'raw_html',
							'content_classes' => 'elementor-descriptor',
							'condition'       => array( 'template_id!' => '' ),
						),
					),
					array(
						'control',
						'column_span_masonry_note',
						array(
							'content'    => __( 'Column spans and masonry together can break the layout.', 'openbuilder' ),
							'type'       => 'alert',
							'alert_type' => 'warning',
							'condition'  => array( 'column_span!' => '1' ),
						),
					),
					array(
						'control',
						'static_position',
						array(
							'label'       => __( 'Static item position', 'openbuilder' ),
							'label_on'    => __( 'Yes', 'openbuilder' ),
							'label_off'   => __( 'No', 'openbuilder' ),
							'type'        => 'switcher',
							'condition'   => array( 'template_id!' => '' ),
							'render_type' => 'template',
							'default'     => '',
						),
					),
					array(
						'control',
						'static_position_note',
						array(
							'raw'             => __( 'A static item keeps its own cell; the posts move one cell further.', 'openbuilder' ),
							'type'            => 'raw_html',
							'content_classes' => 'elementor-descriptor',
							'condition'       => array(
								'static_position!' => '',
								'template_id!'     => '',
							),
						),
					),
				),
			),
			'title_field' => 'Alternate Template',
			'condition'   => array(
				'alternate_template' => 'yes',
				'posts_per_page!'    => 1,
				'template_id!'       => '',
			),
			'default'     => array( array( 'template_id' => null ) ),
		),
	),
	array(
		'control',
		'edit_handle_selector',
		array(
			'type'               => 'hidden',
			'default'            => '[data-elementor-type="loop-item"]',
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array( 'injection_end' ),
	array(
		'section',
		'section_query',
		array(
			'label' => __( 'Query', 'openbuilder' ),
			'tab'   => 'content',
		),
	),
	// HOOK op skipped: group related-query
	// HOOK op skipped: group taxonomy-query.
	array( 'end_section' ),
	array(
		'section',
		'section_pagination',
		array(
			'label'     => __( 'Pagination', 'openbuilder' ),
			'condition' => array( '_skin!' => array( 'post_taxonomy', 'product_taxonomy' ) ),
		),
	),
	array(
		'control',
		'pagination_type',
		array(
			'label'              => __( 'Pagination type', 'openbuilder' ),
			'type'               => 'select',
			'default'            => '',
			'options'            => array(
				''                          => __( 'Default', 'openbuilder' ),
				'numbers'                   => __( 'Numbers', 'openbuilder' ),
				'prev_next'                 => __( 'Prev next', 'openbuilder' ),
				'numbers_and_prev_next'     => __( 'Numbers and prev next', 'openbuilder' ),
				'load_more_on_click'        => __( 'Load more on click', 'openbuilder' ),
				'load_more_infinite_scroll' => __( 'Load more infinite scroll', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'pagination_page_limit',
		array(
			'label'     => __( 'Pagination page limit', 'openbuilder' ),
			'default'   => '5',
			'condition' => array(
				'pagination_type!' => array( 'load_more_on_click', 'load_more_infinite_scroll', '' ),
			),
		),
	),
	array(
		'control',
		'pagination_numbers_shorten',
		array(
			'label'     => __( 'Pagination numbers shorten', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'pagination_type' => array( 'numbers', 'numbers_and_prev_next' ) ),
		),
	),
	array(
		'control',
		'pagination_prev_label',
		array(
			'label'     => __( 'Pagination prev label', 'openbuilder' ),
			'dynamic'   => array( 'active' => true ),
			'default'   => '&laquo; Previous',
			'condition' => array( 'pagination_type' => array( 'prev_next', 'numbers_and_prev_next' ) ),
		),
	),
	array(
		'control',
		'pagination_next_label',
		array(
			'label'     => __( 'Pagination next label', 'openbuilder' ),
			'default'   => 'Next &raquo;',
			'condition' => array( 'pagination_type' => array( 'prev_next', 'numbers_and_prev_next' ) ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'pagination_align',
		array(
			'label'                => __( 'Pagination align', 'openbuilder' ),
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
			'default'              => 'center',
			'classes'              => 'elementor-control-start-end',
			'selectors_dictionary' => array(
				'left'  => 'start',
				'right' => 'end',
			),
			'selectors'            => array( '{{WRAPPER}} .elementor-pagination' => 'text-align: {{VALUE}};' ),
			'condition'            => array(
				'pagination_type!' => array( 'load_more_on_click', 'load_more_infinite_scroll', '' ),
			),
		),
	),
	array(
		'control',
		'pagination_individual_divider',
		array(
			'label'     => __( 'Pagination individual divider', 'openbuilder' ),
			'type'      => 'divider',
			'condition' => array( 'pagination_type' => array( 'numbers', 'numbers_and_prev_next', 'prev_next' ) ),
		),
	),
	array(
		'control',
		'pagination_individual_handle',
		array(
			'label'     => __( 'Individual Pagination', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'pagination_type' => array( 'numbers', 'numbers_and_prev_next', 'prev_next' ) ),
		),
	),
	array(
		'control',
		'pagination_individual_handle_message',
		array(
			'raw'             => __( 'With several loops on one page, turn this on so each one pages on its own. Page URLs then carry a parameter per loop.', 'openbuilder' ),
			'type'            => 'raw_html',
			'content_classes' => 'elementor-control-field-description',
			'condition'       => array( 'pagination_type' => array( 'numbers', 'numbers_and_prev_next', 'prev_next' ) ),
		),
	),
	array(
		'control',
		'load_more_spinner',
		array(
			'label'                  => __( 'Spinner', 'openbuilder' ),
			'type'                   => 'icons',
			'fa4compatibility'       => 'icon',
			'default'                => array(
				'value'   => 'fas fa-spinner',
				'library' => 'fa-solid',
			),
			'exclude_inline_options' => array( 'svg' ),
			'recommended'            => array(
				'fa-solid' => array( 'spinner', 'cog', 'sync', 'sync-alt', 'asterisk', 'circle-notch' ),
			),
			'skin'                   => 'inline',
			'label_block'            => false,
			'condition'              => array( 'pagination_type' => array( 'load_more_on_click', 'load_more_infinite_scroll' ) ),
			'frontend_available'     => true,
		),
	),
	array(
		'control',
		'heading_load_more_button',
		array(
			'label'     => __( 'Heading load more button', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'button_type',
		array(
			'label'        => __( 'Button type', 'openbuilder' ),
			'type'         => 'select',
			'default'      => '',
			'options'      => array(
				''        => __( 'Default', 'openbuilder' ),
				'info'    => __( 'Info', 'openbuilder' ),
				'success' => __( 'Success', 'openbuilder' ),
				'warning' => __( 'Warning', 'openbuilder' ),
				'danger'  => __( 'Danger', 'openbuilder' ),
			),
			'prefix_class' => 'elementor-button-',
			'condition'    => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'text',
		array(
			'label'     => __( 'Button Text', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => 'Load More',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'link',
		array(
			'label'     => __( 'Link', 'openbuilder' ),
			'type'      => 'url',
			'dynamic'   => array( 'active' => true ),
			'default'   => array( 'url' => '#' ),
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'size',
		array(
			'label'          => __( 'Size', 'openbuilder' ),
			'type'           => 'select',
			'default'        => 'sm',
			'options'        => array(
				'xs' => __( 'Xs', 'openbuilder' ),
				'sm' => __( 'Sm', 'openbuilder' ),
				'md' => __( 'Md', 'openbuilder' ),
				'lg' => __( 'Lg', 'openbuilder' ),
				'xl' => __( 'Xl', 'openbuilder' ),
			),
			'style_transfer' => true,
			'condition'      => array(
				'pagination_type' => 'load_more_on_click',
				'size[value]!'    => 'sm',
			),
		),
	),
	array(
		'control',
		'selected_icon',
		array(
			'label'                  => __( 'Icon', 'openbuilder' ),
			'type'                   => 'icons',
			'fa4compatibility'       => 'icon',
			'skin'                   => 'inline',
			'label_block'            => false,
			'condition'              => array( 'pagination_type' => 'load_more_on_click' ),
			'exclude_inline_options' => array( 'svg' ),
		),
	),
	array(
		'control',
		'icon_align',
		array(
			'label'                => __( 'Icon Position', 'openbuilder' ),
			'type'                 => 'choose',
			'default'              => 'row',
			'options'              => array(
				'row'         => array(
					'title' => __( 'Row', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'row-reverse' => array(
					'title' => __( 'Row reverse', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
			),
			'selectors_dictionary' => array(
				'left'  => 'row',
				'right' => 'row-reverse',
			),
			'selectors'            => array( '{{WRAPPER}} .elementor-button-content-wrapper' => 'flex-direction: {{VALUE}};' ),
			'condition'            => array(
				'pagination_type'       => 'load_more_on_click',
				'text!'                 => '',
				'selected_icon[value]!' => '',
			),
		),
	),
	array(
		'control',
		'icon_indent',
		array(
			'label'      => __( 'Icon Spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'gap: {{SIZE}}{{UNIT}};',
			),
			'condition'  => array(
				'pagination_type'       => 'load_more_on_click',
				'text!'                 => '',
				'selected_icon[value]!' => '',
			),
		),
	),
	array(
		'control',
		'button_css_id',
		array(
			'label'     => __( 'Button ID', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => '',
			'separator' => 'before',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array( 'remove', 'button_type' ),
	array( 'remove', 'link' ),
	array( 'remove', 'size' ),
	array(
		'control',
		'heading_load_more_no_posts_message',
		array(
			'label'     => __( 'Heading load more no posts message', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'pagination_type' => array( 'load_more_on_click', 'load_more_infinite_scroll' ) ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'responsive',
		'load_more_no_posts_message_align',
		array(
			'label'     => __( 'Load more no posts message align', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--load-more-message-alignment: {{VALUE}};' ),
			'condition' => array( 'pagination_type' => array( 'load_more_on_click', 'load_more_infinite_scroll' ) ),
		),
	),
	array(
		'control',
		'load_more_no_posts_message_switcher',
		array(
			'label'     => __( 'Load more no posts message switcher', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => '',
			'condition' => array( 'pagination_type' => array( 'load_more_on_click', 'load_more_infinite_scroll' ) ),
		),
	),
	array(
		'control',
		'load_more_no_posts_custom_message',
		array(
			'label'       => __( 'Load more no posts custom message', 'openbuilder' ),
			'type'        => 'text',
			'default'     => 'No more posts to show',
			'condition'   => array(
				'pagination_type'                     => array( 'load_more_on_click', 'load_more_infinite_scroll' ),
				'load_more_no_posts_message_switcher' => 'yes',
			),
			'label_block' => true,
			'dynamic'     => array( 'active' => true ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_pagination_style',
		array(
			'label'     => __( 'Pagination', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array(
				'pagination_type!' => array( 'load_more_on_click', 'load_more_infinite_scroll', '' ),
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'pagination_typography',
			'selector' => '{{WRAPPER}} .elementor-pagination',
			'global'   => array( 'default' => 'globals/typography?id=secondary' ),
		),
	),
	array(
		'control',
		'pagination_color_heading',
		array(
			'label'     => __( 'Pagination color heading', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'pagination_colors' ),
	array( 'tab', 'pagination_color_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'pagination_color',
		array(
			'label'     => __( 'Pagination color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-pagination .page-numbers:not(.dots)' => 'color: {{VALUE}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'pagination_color_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'pagination_hover_color',
		array(
			'label'     => __( 'Pagination hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-pagination a.page-numbers:hover' => 'color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'pagination_color_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'pagination_active_color',
		array(
			'label'     => __( 'Pagination active color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-pagination .page-numbers.current' => 'color: {{VALUE}};' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'responsive',
		'pagination_spacing',
		array(
			'label'      => __( 'Pagination spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'separator'  => 'before',
			'default'    => array( 'size' => 10 ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array(
				'body:not(.rtl) {{WRAPPER}} .elementor-pagination .page-numbers:not(:first-child)' => 'margin-left: calc( {{SIZE}}{{UNIT}}/2 );',
				'body:not(.rtl) {{WRAPPER}} .elementor-pagination .page-numbers:not(:last-child)' => 'margin-right: calc( {{SIZE}}{{UNIT}}/2 );',
				'body.rtl {{WRAPPER}} .elementor-pagination .page-numbers:not(:first-child)' => 'margin-right: calc( {{SIZE}}{{UNIT}}/2 );',
				'body.rtl {{WRAPPER}} .elementor-pagination .page-numbers:not(:last-child)' => 'margin-left: calc( {{SIZE}}{{UNIT}}/2 );',
			),
		),
	),
	array(
		'responsive',
		'pagination_spacing_top',
		array(
			'label'      => __( 'Pagination spacing top', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}} .elementor-pagination' => 'margin-top: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style',
		array(
			'label'     => __( 'Style', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'pagination_type' => array( 'load_more_on_click', 'load_more_infinite_scroll' ) ),
		),
	),
	array(
		'control',
		'heading_load_more_style_button',
		array(
			'label'     => __( 'Heading load more style button', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'           => __( 'Align', 'openbuilder' ),
			'type'            => 'choose',
			'options'         => array(
				'left'    => array(
					'title' => __( 'Left', 'openbuilder' ),
					'icon'  => 'eicon-h-align-left',
				),
				'center'  => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-h-align-center',
				),
				'right'   => array(
					'title' => __( 'Right', 'openbuilder' ),
					'icon'  => 'eicon-h-align-right',
				),
				'justify' => array(
					'title' => __( 'Justify', 'openbuilder' ),
					'icon'  => 'eicon-h-align-stretch',
				),
			),
			'prefix_class'    => 'load-more-align-',
			'condition'       => array( 'pagination_type' => 'load_more_on_click' ),
			'desktop_default' => 'center',
		),
	),
	array(
		'responsive',
		'content_align',
		array(
			'label'     => __( 'Content align', 'openbuilder' ),
			'type'      => 'choose',
			'options'   => array(
				'start'         => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-text-align-left',
				),
				'center'        => array(
					'title' => __( 'Center', 'openbuilder' ),
					'icon'  => 'eicon-text-align-center',
				),
				'end'           => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-text-align-right',
				),
				'space-between' => array(
					'title' => __( 'Space between', 'openbuilder' ),
					'icon'  => 'eicon-text-align-justify',
				),
			),
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .elementor-button .elementor-button-content-wrapper' => 'justify-content: {{VALUE}};',
			),
			'condition' => array(
				'pagination_type' => 'load_more_on_click',
				'align'           => 'justify',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'typography',
			'global'    => array( 'default' => 'globals/typography?id=accent' ),
			'selector'  => '{{WRAPPER}} .elementor-button',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'      => 'text_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array( 'tabs', 'tabs_button_style', array( 'condition' => array( 'pagination_type' => 'load_more_on_click' ) ) ),
	array(
		'tab',
		'tab_button_normal',
		array(
			'label'     => __( 'Normal', 'openbuilder' ),
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'button_text_color',
		array(
			'label'     => __( 'Button text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}} .elementor-button' => 'fill: {{VALUE}}; color: {{VALUE}};' ),
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-button',
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'global' => array( 'default' => 'globals/colors?id=accent' ) ),
			),
			'condition'      => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'button_box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array( 'end_tab' ),
	array(
		'tab',
		'tab_button_hover',
		array(
			'label'     => __( 'Hover', 'openbuilder' ),
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'hover_color',
		array(
			'label'     => __( 'Hover color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus' => 'color: {{VALUE}};',
				'{{WRAPPER}} .elementor-button:hover svg, {{WRAPPER}} .elementor-button:focus svg' => 'fill: {{VALUE}};',
			),
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'group',
		'background',
		array(
			'name'           => 'button_background_hover',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus',
			'fields_options' => array( 'background' => array( 'default' => 'classic' ) ),
			'condition'      => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'button_hover_border_color',
		array(
			'label'     => __( 'Button hover border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus' => 'border-color: {{VALUE}};',
			),
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'group',
		'box-shadow',
		array(
			'name'      => 'button_hover_box_shadow',
			'selector'  => '{{WRAPPER}} .elementor-button:hover, {{WRAPPER}} .elementor-button:focus',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'button_hover_transition_duration',
		array(
			'label'      => __( 'Button hover transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 's' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-button' => 'transition-duration: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'hover_animation',
		array(
			'label'     => __( 'Hover animation', 'openbuilder' ),
			'type'      => 'hover_animation',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'border',
		array(
			'name'      => 'border',
			'selector'  => '{{WRAPPER}} .elementor-button',
			'separator' => 'before',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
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
				'{{WRAPPER}} .elementor-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'condition'  => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'responsive',
		'text_padding',
		array(
			'label'      => __( 'Text padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
			'separator'  => 'before',
			'condition'  => array( 'pagination_type' => 'load_more_on_click' ),
		),
	),
	array(
		'control',
		'heading_load_more_on_click_no_posts_message',
		array(
			'label'     => __( 'Heading load more on click no posts message', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'pagination_type' => 'load_more_on_click' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'heading_load_more_on_click_infinity_scroll_no_posts_message',
		array(
			'label'     => __( 'Heading load more on click infinity scroll no posts message', 'openbuilder' ),
			'type'      => 'heading',
			'condition' => array( 'pagination_type' => 'load_more_infinite_scroll' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'load_more_no_posts_message',
			'selector' => '{{WRAPPER}} .e-load-more-message',
			'global'   => array( 'default' => 'globals/typography?id=secondary' ),
		),
	),
	array(
		'control',
		'load_more_no_posts_message_color',
		array(
			'label'     => __( 'Load more no posts message color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}}' => '--load-more-message-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'load_more_spinner_color',
		array(
			'label'     => __( 'Load more spinner color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}}' => '--load-more-spinner-color: {{VALUE}};' ),
			'separator' => 'before',
			'condition' => array( 'load_more_spinner[value]!' => '' ),
		),
	),
	array(
		'responsive',
		'load_more_spacing',
		array(
			'label'      => __( 'Load more spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 50 ),
				'em'  => array( 'max' => 5 ),
				'rem' => array( 'max' => 5 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--load-more—spacing: {{SIZE}}{{UNIT}};' ),
			'separator'  => 'before',
		),
	),
	array( 'end_section' ),
	array( 'remove_responsive', 'align' ),
	array( 'injection_start', array( 'of' => 'pagination_align' ) ),
	array(
		'responsive',
		'load_more_button_align',
		array(
			'label'                => __( 'Alignment', 'openbuilder' ),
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
			'default'              => 'center',
			'condition'            => array( 'pagination_type' => 'load_more_on_click' ),
			'selectors'            => array( '{{WRAPPER}}' => '{{VALUE}}' ),
			'selectors_dictionary' => array(
				'start'   => '--load-more-button-align: start;',
				'center'  => '--load-more-button-align: center;',
				'end'     => '--load-more-button-align: end;',
				'justify' => '--load-more-button-width: 100%;',
			),
		),
	),
	array(
		'control',
		'pagination_load_type',
		array(
			'label'              => __( 'Load Type', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'page_reload',
			'options'            => array(
				'page_reload' => __( 'Page reload', 'openbuilder' ),
				'ajax'        => __( 'Ajax', 'openbuilder' ),
			),
			'frontend_available' => true,
			'condition'          => array( 'pagination_type' => array( 'numbers', 'prev_next', 'numbers_and_prev_next' ) ),
			'separator'          => 'before',
		),
	),
	array(
		'control',
		'auto_scroll',
		array(
			'label'              => __( 'Autoscroll', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => '',
			'condition'          => array( 'pagination_load_type' => array( 'ajax' ) ),
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'auto_scroll_offset',
		array(
			'label'     => __( 'Autoscroll offset', 'openbuilder' ),
			'type'      => 'number',
			'default'   => 0,
			'selectors' => array( '{{WRAPPER}}' => '--auto-scroll-offset: {{VALUE}}px;' ),
			'condition' => array(
				'pagination_load_type' => array( 'ajax' ),
				'auto_scroll'          => 'yes',
			),
		),
	),
	array( 'injection_end' ),
	array( 'update', 'pagination_prev_label', array( 'default' => 'Previous' ) ),
	array( 'update', 'pagination_next_label', array( 'default' => 'Next' ) ),
	array(
		'update',
		'pagination_individual_divider',
		array(
			'condition' => array(
				'pagination_type'      => array( 'numbers', 'numbers_and_prev_next', 'prev_next' ),
				'pagination_load_type' => array( 'page_reload' ),
			),
		),
	),
	array(
		'update',
		'pagination_individual_handle',
		array(
			'condition' => array(
				'pagination_type'      => array( 'numbers', 'numbers_and_prev_next', 'prev_next' ),
				'pagination_load_type' => array( 'page_reload' ),
			),
		),
	),
	array(
		'update',
		'pagination_individual_handle_message',
		array(
			'condition' => array(
				'pagination_type'      => array( 'numbers', 'numbers_and_prev_next', 'prev_next' ),
				'pagination_load_type' => array( 'page_reload' ),
			),
		),
	),
	array(
		'section',
		'section_additional_options',
		array(
			'label'     => __( 'Additional options', 'openbuilder' ),
			'tab'       => 'content',
			'condition' => array( 'template_id!' => '' ),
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
		),
	),
	array(
		'control',
		'nothing_found_message_text',
		array(
			'label'     => __( 'Nothing found message text', 'openbuilder' ),
			'type'      => 'textarea',
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'enable_nothing_found_message' => 'yes' ),
			'default'   => 'It seems we can’t find what you’re looking for.',
		),
	),
	array(
		'responsive',
		'nothing_found_message_align',
		array(
			'label'       => __( 'Nothing found message align', 'openbuilder' ),
			'type'        => 'choose',
			'options'     => array(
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
			'selectors'   => array( '{{WRAPPER}}' => '--e-loop-nothing-found-message-align: {{VALUE}};' ),
			'condition'   => array( 'enable_nothing_found_message' => 'yes' ),
			'render_type' => 'ui',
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
			'condition' => array( 'enable_nothing_found_message' => 'yes' ),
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
		'column_gap',
		array(
			'label'      => __( 'Gap between columns', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--grid-column-gap: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'responsive',
		'row_gap',
		array(
			'label'              => __( 'Gap between rows', 'openbuilder' ),
			'type'               => 'slider',
			'size_units'         => array( 'px', 'em', 'rem', 'custom' ),
			'range'              => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'frontend_available' => true,
			'selectors'          => array( '{{WRAPPER}}' => '--grid-row-gap: {{SIZE}}{{UNIT}}' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_nothing_found_message_design',
		array(
			'label'     => __( 'Nothing found message design', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array(
				'template_id!'                 => '',
				'enable_nothing_found_message' => 'yes',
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
				'{{WRAPPER}}' => '--e-loop-nothing-found-message-space-from-top: {{SIZE}}{{UNIT}}',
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
			'selectors'  => array(
				'{{WRAPPER}}' => '--e-loop-nothing-found-message-space-from-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'nothing_found_message_typography',
			'selector'  => '{{WRAPPER}} .e-loop-nothing-found-message__text',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'nothing_found_message_color',
		array(
			'label'     => __( 'Nothing found message color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--e-loop-nothing-found-message-color: {{VALUE}};' ),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'     => 'nothing_found_message_text_shadow',
			'selector' => '{{WRAPPER}} .e-loop-nothing-found-message__text',
		),
	),
	array(
		'group',
		'text-stroke',
		array(
			'name'     => 'nothing_found_message_text_stroke',
			'selector' => '{{WRAPPER}} .e-loop-nothing-found-message__text',
		),
	),
	array( 'end_section' ),
	array(
		'update',
		'_skin',
		array(
			'label_block'        => true,
			'frontend_available' => true,
		),
	),
);
