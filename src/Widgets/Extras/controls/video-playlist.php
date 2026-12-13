<?php
/**
 * Controls of the Video Playlist widget, in registration order.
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
	array( 'section', 'section_playlist', array( 'label' => __( 'Playlist', 'openbuilder' ) ) ),
	array(
		'control',
		'tabs_direction',
		array(
			'type'         => 'hidden',
			'default'      => 'vertical',
			'options'      => array(
				'horizontal' => __( 'Horizontal', 'openbuilder' ),
				'vertical'   => __( 'Vertical', 'openbuilder' ),
			),
			'prefix_class' => 'e-tabs-view-',
		),
	),
	array(
		'control',
		'playlist_title',
		array(
			'label'              => __( 'Playlist title', 'openbuilder' ),
			'type'               => 'text',
			'default'            => 'Playlist',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'playlist_title_tag',
		array(
			'label'     => __( 'Playlist title tag', 'openbuilder' ),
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
			'default'   => 'h2',
			'condition' => array( 'playlist_title!' => '' ),
		),
	),
	array(
		'control',
		'tabs',
		array(
			'label'              => __( 'Tabs', 'openbuilder' ),
			'type'               => 'repeater',
			'fields'             => array(
				'__ops' => array(
					array(
						'control',
						'type',
						array(
							'label'   => __( 'Type', 'openbuilder' ),
							'type'    => 'select',
							'default' => 'youtube',
							'options' => array(
								'youtube' => __( 'Youtube', 'openbuilder' ),
								'vimeo'   => __( 'Vimeo', 'openbuilder' ),
								'hosted'  => __( 'Hosted', 'openbuilder' ),
								'section' => __( 'Section', 'openbuilder' ),
							),
						),
					),
					array(
						'control',
						'youtube_url',
						array(
							'label'       => __( 'Youtube URL', 'openbuilder' ),
							'type'        => 'text',
							'dynamic'     => array( 'active' => true ),
							'label_block' => true,
							'condition'   => array( 'type' => 'youtube' ),
							'default'     => '',
						),
					),
					array(
						'control',
						'vimeo_url',
						array(
							'label'       => __( 'Vimeo URL', 'openbuilder' ),
							'type'        => 'text',
							'dynamic'     => array(
								'active'     => true,
								'categories' => array( 'post_meta', 'url' ),
							),
							'default'     => 'https://vimeo.com/235215203',
							'label_block' => true,
							'condition'   => array( 'type' => 'vimeo' ),
						),
					),
					array(
						'control',
						'vimeo_fetch_data',
						array(
							'label'       => __( 'Vimeo fetch data', 'openbuilder' ),
							'type'        => 'button',
							'label_block' => true,
							'text'        => 'Get Video Data',
							'event'       => 'elementorPlaylistWidget:fetchVideoData',
							'condition'   => array( 'type' => array( 'youtube', 'vimeo' ) ),
						),
					),
					array(
						'control',
						'is_external_url',
						array(
							'label'     => __( 'Is external URL', 'openbuilder' ),
							'label_on'  => __( 'Yes', 'openbuilder' ),
							'label_off' => __( 'No', 'openbuilder' ),
							'type'      => 'switcher',
							'condition' => array( 'type' => 'hosted' ),
							'default'   => '',
						),
					),
					array(
						'control',
						'hosted_url',
						array(
							'label'       => __( 'Hosted URL', 'openbuilder' ),
							'type'        => 'media',
							'dynamic'     => array(
								'active'     => true,
								'categories' => array( 'media' ),
							),
							'media_types' => array( 'video' ),
							'condition'   => array(
								'type'            => 'hosted',
								'is_external_url' => '',
							),
							'default'     => array(
								'url'  => '',
								'id'   => '',
								'size' => '',
							),
						),
					),
					array(
						'control',
						'external_url',
						array(
							'label'        => __( 'External URL', 'openbuilder' ),
							'type'         => 'url',
							'autocomplete' => false,
							'options'      => false,
							'show_label'   => false,
							'dynamic'      => array(
								'active'     => true,
								'categories' => array( 'post_meta', 'url' ),
							),
							'media_types'  => array( 'video' ),
							'condition'    => array(
								'type'            => 'hosted',
								'is_external_url' => 'yes',
							),
							'default'      => array(
								'url'               => '',
								'is_external'       => '',
								'nofollow'          => '',
								'custom_attributes' => '',
							),
						),
					),
					array(
						'control',
						'title',
						array(
							'label'       => __( 'Title', 'openbuilder' ),
							'type'        => 'text',
							'dynamic'     => array( 'active' => true ),
							'default'     => 'Title',
							'label_block' => true,
						),
					),
					array(
						'control',
						'section_html_tag',
						array(
							'label'     => __( 'Section HTML tag', 'openbuilder' ),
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
							'default'   => 'h3',
							'condition' => array( 'type' => 'section' ),
						),
					),
					array(
						'control',
						'video_html_tag',
						array(
							'label'     => __( 'Video HTML tag', 'openbuilder' ),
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
							'default'   => 'h4',
							'condition' => array( 'type!' => 'section' ),
						),
					),
					array(
						'control',
						'duration',
						array(
							'label'     => __( 'Duration', 'openbuilder' ),
							'type'      => 'text',
							'default'   => '',
							'condition' => array( 'type!' => 'section' ),
						),
					),
					array(
						'control',
						'thumbnail',
						array(
							'label'     => __( 'Thumbnail', 'openbuilder' ),
							'type'      => 'media',
							'dynamic'   => array( 'active' => true ),
							'default'   => array(
								'url'  => \Elementor\Utils::get_placeholder_image_src(),
								'id'   => '',
								'size' => '',
							),
							'condition' => array( 'type!' => 'section' ),
						),
					),
					array(
						'control',
						'inner_tab_is_content_visible',
						array(
							'label'        => __( 'Inner tab is content visible', 'openbuilder' ),
							'label_on'     => __( 'Yes', 'openbuilder' ),
							'label_off'    => __( 'No', 'openbuilder' ),
							'type'         => 'switcher',
							'return_value' => 'show',
							'default'      => '',
							'condition'    => array( 'type' => array( 'youtube', 'hosted', 'vimeo' ) ),
						),
					),
					array( 'tabs', 'video_tabs' ),
					array(
						'tab',
						'inner_tab_1',
						array(
							'label'     => __( 'Tab 1', 'openbuilder' ),
							'condition' => array(
								'type' => array( 'youtube', 'hosted', 'vimeo' ),
								'inner_tab_is_content_visible' => 'show',
							),
						),
					),
					array(
						'control',
						'inner_tab_content_1',
						array(
							'label'     => __( 'Inner tab content 1', 'openbuilder' ),
							'type'      => 'wysiwyg',
							'default'   => '<p>Add some content for each one of your videos, like a description, transcript or external links.To add, remove or edit tab names, go to Tabs.</p>',
							'condition' => array(
								'type' => array( 'youtube', 'hosted', 'vimeo' ),
								'inner_tab_is_content_visible' => 'show',
							),
						),
					),
					array( 'end_tab' ),
					array(
						'tab',
						'inner_tab_2',
						array(
							'label'     => __( 'Tab 2', 'openbuilder' ),
							'condition' => array(
								'type' => array( 'youtube', 'hosted', 'vimeo' ),
								'inner_tab_is_content_visible' => 'show',
							),
						),
					),
					array(
						'control',
						'inner_tab_content_2',
						array(
							'label'     => __( 'Inner tab content 2', 'openbuilder' ),
							'type'      => 'wysiwyg',
							'condition' => array(
								'type' => array( 'youtube', 'hosted', 'vimeo' ),
								'inner_tab_is_content_visible' => 'show',
							),
							'default'   => '',
						),
					),
					array( 'end_tab' ),
					array( 'end_tabs' ),
				),
			),
			'default'            => array(
				array(
					'title'       => 'Sample Video',
					'youtube_url' => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
					'duration'    => '0:16',
					'thumbnail'   => array( 'url' => 'https://img.youtube.com/vi/XHOmBV4js_E/maxresdefault.jpg' ),
				),
				array(
					'title'       => 'Sample Video',
					'youtube_url' => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
					'duration'    => '0:16',
					'thumbnail'   => array( 'url' => 'https://img.youtube.com/vi/XHOmBV4js_E/maxresdefault.jpg' ),
				),
				array(
					'title'       => 'Sample Video',
					'youtube_url' => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
					'duration'    => '0:16',
					'thumbnail'   => array( 'url' => 'https://img.youtube.com/vi/XHOmBV4js_E/maxresdefault.jpg' ),
				),
			),
			'frontend_available' => true,
			'title_field'        => '{{{ title }}}',
			'separator'          => 'before',
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_inner_tab', array( 'label' => __( 'Inner', 'openbuilder' ) ) ),
	array(
		'control',
		'inner_tab_title_1',
		array(
			'label'              => __( 'Inner tab title 1', 'openbuilder' ),
			'type'               => 'text',
			'default'            => 'Tab #1',
			'dynamic'            => array( 'active' => true ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'inner_tab_title_2',
		array(
			'label'              => __( 'Inner tab title 2', 'openbuilder' ),
			'type'               => 'text',
			'default'            => 'Tab #2',
			'dynamic'            => array( 'active' => true ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'inner_tab_is_content_collapsible',
		array(
			'label'              => __( 'Inner tab is content collapsible', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'return_value'       => 'collapsible',
			'default'            => '',
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'inner_tab_label_show_more',
		array(
			'label'     => __( 'Inner tab label show more', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => 'Show More',
			'condition' => array( 'inner_tab_is_content_collapsible' => 'collapsible' ),
		),
	),
	array(
		'control',
		'inner_tab_label_show_less',
		array(
			'label'     => __( 'Inner tab label show less', 'openbuilder' ),
			'type'      => 'text',
			'dynamic'   => array( 'active' => true ),
			'default'   => 'Show Less',
			'condition' => array( 'inner_tab_is_content_collapsible' => 'collapsible' ),
		),
	),
	array(
		'responsive',
		'inner_tab_collapsible_height',
		array(
			'label'              => __( 'Inner tab collapsible height', 'openbuilder' ),
			'type'               => 'slider',
			'size_units'         => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'              => array(
				'px'  => array(
					'min' => 50,
					'max' => 500,
				),
				'em'  => array(
					'min' => 5,
					'max' => 50,
				),
				'rem' => array(
					'min' => 5,
					'max' => 50,
				),
			),
			'render_type'        => 'template',
			'selectors'          => array(
				'{{WRAPPER}} .e-inner-tabs-content-wrapper .collapsible .e-inner-tab-text' => 'height: {{SIZE}}{{UNIT}};',
			),
			'condition'          => array( 'inner_tab_is_content_collapsible' => 'collapsible' ),
			'frontend_available' => true,
			'desktop_default'    => array( 'size' => 54 ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_image_overlay', array( 'label' => __( 'Image overlay', 'openbuilder' ) ) ),
	array(
		'control',
		'show_image_overlay',
		array(
			'label'     => __( 'Show image overlay', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
		),
	),
	array(
		'control',
		'image_overlay',
		array(
			'label'     => __( 'Image overlay', 'openbuilder' ),
			'type'      => 'media',
			'default'   => array( 'url' => \Elementor\Utils::get_placeholder_image_src() ),
			'dynamic'   => array( 'active' => true ),
			'condition' => array( 'show_image_overlay' => 'yes' ),
		),
	),
	array(
		'group',
		'image-size',
		array(
			'name'      => 'image_overlay',
			'default'   => 'full',
			'condition' => array( 'show_image_overlay' => 'yes' ),
		),
	),
	array(
		'control',
		'show_play_icon',
		array(
			'label'            => __( 'Show play icon', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'default'          => array(
				'value'   => 'far fa-play-circle',
				'library' => 'fa-regular',
			),
			'label_block'      => false,
			'skin'             => 'inline',
			'condition'        => array( 'show_image_overlay' => 'yes' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'section_additional_options', array( 'label' => __( 'Additional options', 'openbuilder' ) ) ),
	array(
		'control',
		'heading_autoplay',
		array(
			'label' => __( 'Heading autoplay', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'autoplay_on_load',
		array(
			'label'              => __( 'Autoplay on load', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'autoplay_next',
		array(
			'label'              => __( 'Autoplay next', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'show_watched_indication',
		array(
			'label'              => __( 'Show watched indication', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'show_video_count',
		array(
			'label'     => __( 'Show video count', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_duration',
		array(
			'label'     => __( 'Show duration', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'show_thumbnail',
		array(
			'label'     => __( 'Show thumbnail', 'openbuilder' ),
			'label_on'  => __( 'Yes', 'openbuilder' ),
			'label_off' => __( 'No', 'openbuilder' ),
			'type'      => 'switcher',
			'default'   => 'yes',
		),
	),
	array(
		'control',
		'play_icon',
		array(
			'label'            => __( 'Play icon', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'default'          => array(
				'value'   => 'fas fa-play-circle',
				'library' => 'fa-solid',
			),
			'label_block'      => false,
			'skin'             => 'inline',
		),
	),
	array(
		'control',
		'watched_icon',
		array(
			'label'            => __( 'Watched icon', 'openbuilder' ),
			'type'             => 'icons',
			'fa4compatibility' => 'icon',
			'default'          => array(
				'value'   => 'fas fa-check-circle',
				'library' => 'fa-solid',
			),
			'label_block'      => false,
			'skin'             => 'inline',
		),
	),
	array(
		'control',
		'lazy_load',
		array(
			'label'              => __( 'Lazy load', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_layout',
		array(
			'label' => __( 'Layout', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'tabs_alignment',
		array(
			'label'        => __( 'Tabs alignment', 'openbuilder' ),
			'type'         => 'choose',
			'default'      => 'end',
			'options'      => array(
				'start' => array(
					'title' => __( 'Start', 'openbuilder' ),
					'icon'  => 'eicon-h-align-' . ( is_rtl() ? 'right' : 'left' ),
				),
				'end'   => array(
					'title' => __( 'End', 'openbuilder' ),
					'icon'  => 'eicon-h-align-' . ( is_rtl() ? 'left' : 'right' ),
				),
			),
			'prefix_class' => 'elementor-layout-',
		),
	),
	array(
		'responsive',
		'layout_height',
		array(
			'label'      => __( 'Layout height', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vh', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 200,
					'max' => 1200,
				),
				'em'  => array(
					'min' => 20,
					'max' => 120,
				),
				'rem' => array(
					'min' => 20,
					'max' => 120,
				),
			),
			'selectors'  => array( '{{WRAPPER}} .e-tabs .e-tabs-main-area' => 'height: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_top_bar',
		array(
			'label' => __( 'Top bar', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_playlist_name',
		array(
			'label' => __( 'Heading playlist name', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'playlist_name_background',
		array(
			'label'     => __( 'Playlist name background', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-tabs-wrapper .e-tabs-header' => 'background-color: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'playlist_name_color',
		array(
			'label'     => __( 'Playlist name color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-wrapper .e-tabs-header .e-tabs-title' => 'color: {{VALUE}};',
			),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'playlist_name_typography',
			'selector' => '{{WRAPPER}} .e-tabs-header .e-tabs-title',
		),
	),
	array(
		'control',
		'heading_videos_amount',
		array(
			'label' => __( 'Heading videos amount', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'videos_amount_color',
		array(
			'label'     => __( 'Videos amount color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-wrapper .e-tabs-header .e-tabs-videos-count' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-wrapper .e-tabs-header .e-tabs-header-right-side i' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-wrapper .e-tabs-header .e-tabs-header-right-side svg' => 'fill: {{VALUE}};',
			),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'videos_amount_typography',
			'selector' => '{{WRAPPER}} .e-tabs-header .e-tabs-videos-count',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_style_videos',
		array(
			'label' => __( 'Videos', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array( 'tabs', 'playlist_tabs' ),
	array( 'tab', 'playlist_tabs_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'heading_tab_normal',
		array(
			'label' => __( 'Heading tab normal', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'normal_background',
		array(
			'label'     => __( 'Normal background', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items .e-tab-title:not(:where( .e-active ))' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-wrapper .e-tabs-items-wrapper' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-wrapper .e-tabs-items-wrapper .shadow-bottom' => 'background: linear-gradient(180deg, transparent 0%, {{VALUE}} 100%)',
				'{{WRAPPER}} .e-tabs-wrapper .e-tabs-items-wrapper .shadow-top' => 'background: linear-gradient(0deg, transparent 0%, {{VALUE}} 100%);',
			),
		),
	),
	array(
		'control',
		'normal_color',
		array(
			'label'     => __( 'Normal color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items .e-tab-title .e-tab-title-text' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-items .e-tab-title .e-tab-title-text button' => 'color: {{VALUE}};',
			),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'normal_typography',
			'selector' => '{{WRAPPER}} .e-tabs-items .e-tab-title .e-tab-title-text button',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'control',
		'heading_duration_normal',
		array(
			'label' => __( 'Heading duration normal', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'normal_duration_color',
		array(
			'label'     => __( 'Normal duration color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-tabs-items .e-tab-title .e-tab-duration' => 'color: {{VALUE}};' ),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'normal_duration_typography',
			'selector' => '{{WRAPPER}} .e-tab-title .e-tab-duration',
		),
	),
	array(
		'control',
		'heading_icon_normal',
		array(
			'label' => __( 'Heading icon normal', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'normal_icon_color',
		array(
			'label'     => __( 'Normal icon color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title i' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title svg' => 'fill: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title svg path' => 'fill: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'           => 'normal_icon_top_text_shadow',
			'fields_options' => array(
				'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
				'text_shadow'      => array(
					'selectors' => array(
						'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title i' => 'text-shadow: {{HORIZONTAL}}px {{VERTICAL}}px {{BLUR}}px {{COLOR}};',
						'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title svg' => 'filter: drop-shadow({{HORIZONTAL}}px {{VERTICAL}}px {{BLUR}}px {{COLOR}});',
					),
				),
			),
		),
	),
	array(
		'responsive',
		'normal_icon_size',
		array(
			'label'      => __( 'Normal icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 10,
					'max' => 30,
				),
				'em'  => array(
					'min' => 1,
					'max' => 3,
				),
				'rem' => array(
					'min' => 1,
					'max' => 3,
				),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--playlist-item-icon-size: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'heading_separator_normal',
		array(
			'label'     => __( 'Heading separator normal', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'normal_separator_style',
		array(
			'label'     => __( 'Normal separator style', 'openbuilder' ),
			'type'      => 'select',
			'default'   => '',
			'options'   => array(
				''       => __( 'Default', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array( '{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title' => 'border-style: {{VALUE}};' ),
		),
	),
	array(
		'responsive',
		'normal_separator_weight',
		array(
			'label'      => __( 'Normal separator weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 10 ),
				'em'  => array( 'max' => 1 ),
				'rem' => array( 'max' => 1 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title' => 'border-width: 0 0 {{SIZE}}{{UNIT}} 0;',
			),
			'condition'  => array( 'normal_separator_style!' => '' ),
		),
	),
	array(
		'control',
		'normal_separator_color',
		array(
			'label'     => __( 'Normal separator color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title' => 'border-color: {{VALUE}};' ),
			'condition' => array( 'normal_separator_style!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'playlist_tabs_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'heading_tab_active',
		array(
			'label' => __( 'Heading tab active', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'active_background',
		array(
			'label'     => __( 'Active background', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover )' => 'background-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'active_color',
		array(
			'label'     => __( 'Active color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '#556068',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) .e-tab-title-text' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) .e-tab-title-text button' => 'color: {{VALUE}};',
			),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'active_typography',
			'selector' => '{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) .e-tab-title-text button',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'control',
		'heading_duration_active',
		array(
			'label' => __( 'Heading duration active', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'active_duration_color',
		array(
			'label'     => __( 'Active duration color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) .e-tab-duration' => 'color: {{VALUE}};',
			),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'active_duration_typography',
			'selector' => '{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) .e-tab-duration',
		),
	),
	array(
		'control',
		'heading_icon_active',
		array(
			'label' => __( 'Heading icon active', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'active_icon_color',
		array(
			'label'     => __( 'Active icon color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) i' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) svg' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) svg path' => 'fill: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'text-shadow',
		array(
			'name'           => 'active_icon_top_text_shadow',
			'fields_options' => array(
				'text_shadow_type' => array( 'label' => __( 'Text shadow type', 'openbuilder' ) ),
			),
			'selector'       => '{{WRAPPER}} .e-tab-title:where( .e-active, :hover ) i, {{WRAPPER}} .e-tab-title:where( .e-active, :hover ) svg',
		),
	),
	array(
		'responsive',
		'active_icon_size',
		array(
			'label'      => __( 'Active icon size', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array(
					'min' => 10,
					'max' => 30,
				),
				'em'  => array(
					'min' => 1,
					'max' => 3,
				),
				'rem' => array(
					'min' => 1,
					'max' => 3,
				),
			),
			'selectors'  => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) span i' => 'font-size: {{SIZE}}{{UNIT}}',
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title:where( .e-active, :hover ) span svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'heading_separator_active',
		array(
			'label'     => __( 'Heading separator active', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'active_separator_style',
		array(
			'label'     => __( 'Active separator style', 'openbuilder' ),
			'type'      => 'select',
			'default'   => '',
			'options'   => array(
				''       => __( 'Default', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title.e-active' => 'border-style: {{VALUE}};',
			),
		),
	),
	array(
		'responsive',
		'active_separator_weight',
		array(
			'label'      => __( 'Active separator weight', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 10 ),
				'em'  => array( 'max' => 1 ),
				'rem' => array( 'max' => 1 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title.e-active' => 'border-width: 0 0 {{SIZE}}{{UNIT}} 0;',
			),
			'condition'  => array( 'active_separator_style!' => '' ),
		),
	),
	array(
		'control',
		'active_separator_color',
		array(
			'label'     => __( 'Active separator color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-tab-title.e-active' => 'border-color: {{VALUE}};',
			),
			'condition' => array( 'active_separator_style!' => '' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_style_sections',
		array(
			'label' => __( 'Sections', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'heading_section',
		array(
			'label' => __( 'Heading', 'openbuilder' ),
			'type'  => 'heading',
		),
	),
	array(
		'control',
		'section_background',
		array(
			'label'     => __( 'Section background', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-section-title' => 'background-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'section_color',
		array(
			'label'     => __( 'Section color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}} .e-tabs-items-wrapper .e-section-title' => 'color: {{VALUE}};' ),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'section_typography',
			'selector' => '{{WRAPPER}} .e-tabs-items-wrapper .e-section-title',
		),
	),
	array(
		'control',
		'section_border_type',
		array(
			'label'     => __( 'Section border type', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'solid',
			'options'   => array(
				''       => __( 'Default', 'openbuilder' ),
				'solid'  => __( 'Solid', 'openbuilder' ),
				'double' => __( 'Double', 'openbuilder' ),
				'dotted' => __( 'Dotted', 'openbuilder' ),
				'dashed' => __( 'Dashed', 'openbuilder' ),
				'groove' => __( 'Groove', 'openbuilder' ),
			),
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-section-title' => 'border-style: {{VALUE}};',
			),
		),
	),
	array(
		'responsive',
		'section_border_width',
		array(
			'label'      => __( 'Section border width', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-section-title' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'section_border_color',
		array(
			'label'     => __( 'Section border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-items-wrapper .e-section-title' => 'border-color: {{VALUE}};',
			),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_inner_tab_style',
		array(
			'label' => __( 'Inner tab', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'inner_tab_border_width',
		array(
			'label'      => __( 'Inner tab border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 20 ),
				'em'  => array( 'max' => 2 ),
				'rem' => array( 'max' => 2 ),
			),
			'selectors'  => array(
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-wrapper' => '--inner-tabs-border-height: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-wrapper .e-inner-tab-title.e-inner-tab-active' => 'border-width: 0 0 {{SIZE}}{{UNIT}} 0;',
			),
		),
	),
	array(
		'control',
		'inner_tab_border_color',
		array(
			'label'     => __( 'Inner tab border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-wrapper' => '--inner-tabs-border-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'inner_tab_background_color',
		array(
			'label'     => __( 'Inner tab background color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-wrapper .e-inner-tab-active' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content' => 'background-color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-title' => 'background-color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'heading_inner_tab_title',
		array(
			'label'     => __( 'Heading inner tab title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'inner_tab_title_color',
		array(
			'label'     => __( 'Inner tab title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-wrapper .e-inner-tab-title a' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'control',
		'inner_tab_active_title_color',
		array(
			'label'     => __( 'Inner tab active title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-wrapper .e-inner-tab-title.e-inner-tab-active a' => 'color: {{VALUE}};',
				'{{WRAPPER}} .e-tabs .e-tabs-inner-tabs .e-inner-tabs-wrapper .e-inner-tab-title.e-inner-tab-active' => 'border-color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'inner_tab_title_typography',
			'selector' => '{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-wrapper .e-inner-tab-title a',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'control',
		'heading_inner_tab_content',
		array(
			'label'     => __( 'Heading inner tab content', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array(
		'control',
		'inner_tab_content_color',
		array(
			'label'     => __( 'Inner tab content color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content .e-inner-tab-text' => 'color: {{VALUE}};',
			),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'inner_tab_content_typography',
			'selector' => '{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content .e-inner-tab-text',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'responsive',
		'inner_tab_content_padding',
		array(
			'label'      => __( 'Inner tab content padding', 'openbuilder' ),
			'type'       => 'dimensions',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			),
		),
	),
	array(
		'control',
		'heading_inner_tab_show_more',
		array(
			'label'     => __( 'Heading inner tab show more', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
		),
	),
	array( 'tabs', 'inner_tab_show_more_color' ),
	array( 'tab', 'inner_tab_normal_show_more', array( 'label' => __( 'Inner tab normal show more', 'openbuilder' ) ) ),
	array(
		'control',
		'inner_tab_normal_show_more_color',
		array(
			'label'     => __( 'Inner tab normal show more color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content button' => 'color: {{VALUE}};',
			),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'inner_tab_hover_show_more', array( 'label' => __( 'Inner tab hover show more', 'openbuilder' ) ) ),
	array(
		'control',
		'inner_tab_hover_show_more_color',
		array(
			'label'     => __( 'Inner tab hover show more color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array(
				'{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content button:hover' => 'color: {{VALUE}};',
			),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'control',
		'inner_tab_hover_show_more_color_transition_duration',
		array(
			'label'      => __( 'Inner tab hover show more color transition duration', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 's', 'ms', 'custom' ),
			'default'    => array( 'unit' => 'ms' ),
			'selectors'  => array(
				'{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content button' => 'transition-duration: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'group',
		'typography',
		array(
			'name'     => 'inner_tab_show_more_typography',
			'selector' => '{{WRAPPER}} .e-tabs-inner-tabs .e-inner-tabs-content-wrapper .e-inner-tab-content button',
			'global'   => array( 'default' => 'globals/typography?id=accent' ),
		),
	),
	array( 'end_section' ),
);
