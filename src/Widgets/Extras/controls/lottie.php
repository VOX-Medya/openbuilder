<?php
/**
 * Controls of the Lottie widget, in registration order.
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
	array( 'section', 'lottie', array( 'label' => __( 'Lottie', 'openbuilder' ) ) ),
	array(
		'control',
		'source',
		array(
			'label'              => __( 'Source', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'media_file',
			'options'            => array(
				'media_file'   => __( 'Media file', 'openbuilder' ),
				'external_url' => __( 'External URL', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'source_external_url',
		array(
			'label'              => __( 'Source external URL', 'openbuilder' ),
			'type'               => 'url',
			'condition'          => array( 'source' => 'external_url' ),
			'dynamic'            => array(
				'active'   => true,
				'property' => 'url',
			),
			'default'            => array(
				'url'               => '',
				'is_external'       => '',
				'nofollow'          => '',
				'custom_attributes' => '',
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'source_json',
		array(
			'label'              => __( 'Source json', 'openbuilder' ),
			'type'               => 'media',
			'media_types'        => array( 'application/json' ),
			'frontend_available' => true,
			'condition'          => array( 'source' => 'media_file' ),
		),
	),
	array(
		'responsive',
		'align',
		array(
			'label'           => __( 'Align', 'openbuilder' ),
			'type'            => 'choose',
			'options'         => array(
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
			'prefix_class'    => 'elementor%s-align-',
			'desktop_default' => 'center',
		),
	),
	array(
		'control',
		'caption_source',
		array(
			'label'              => __( 'Caption source', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'none',
			'options'            => array(
				'none'    => __( 'None', 'openbuilder' ),
				'title'   => __( 'Title', 'openbuilder' ),
				'caption' => __( 'Caption', 'openbuilder' ),
				'custom'  => __( 'Custom', 'openbuilder' ),
			),
			'condition'          => array(
				'source!'           => 'external_url',
				'source_json[url]!' => '',
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'caption',
		array(
			'label'              => __( 'Caption', 'openbuilder' ),
			'type'               => 'text',
			'render_type'        => 'none',
			'conditions'         => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'  => 'caption_source',
						'value' => 'custom',
					),
					array(
						'name'  => 'source',
						'value' => 'external_url',
					),
				),
			),
			'dynamic'            => array( 'active' => true ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'link_to',
		array(
			'label'              => __( 'Link to', 'openbuilder' ),
			'type'               => 'select',
			'render_type'        => 'none',
			'default'            => 'none',
			'options'            => array(
				'none'   => __( 'None', 'openbuilder' ),
				'custom' => __( 'Custom', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'custom_link',
		array(
			'label'              => __( 'Custom link', 'openbuilder' ),
			'type'               => 'url',
			'render_type'        => 'none',
			'condition'          => array( 'link_to' => 'custom' ),
			'dynamic'            => array( 'active' => true ),
			'default'            => array( 'url' => '' ),
			'show_label'         => false,
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array( 'section', 'settings', array( 'label' => __( 'Settings', 'openbuilder' ) ) ),
	array(
		'control',
		'trigger',
		array(
			'label'              => __( 'Trigger', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'arriving_to_viewport',
			'options'            => array(
				'arriving_to_viewport' => __( 'Arriving to viewport', 'openbuilder' ),
				'on_click'             => __( 'On click', 'openbuilder' ),
				'on_hover'             => __( 'On hover', 'openbuilder' ),
				'bind_to_scroll'       => __( 'Bind to scroll', 'openbuilder' ),
				'none'                 => __( 'None', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'viewport',
		array(
			'label'              => __( 'Viewport', 'openbuilder' ),
			'type'               => 'slider',
			'render_type'        => 'none',
			'conditions'         => array(
				'relation' => 'or',
				'terms'    => array(
					array(
						'name'     => 'trigger',
						'operator' => '===',
						'value'    => 'arriving_to_viewport',
					),
					array(
						'name'     => 'trigger',
						'operator' => '===',
						'value'    => 'bind_to_scroll',
					),
				),
			),
			'default'            => array(
				'sizes' => array(
					'start' => 0,
					'end'   => 100,
				),
				'unit'  => '%',
			),
			'labels'             => array( 'Bottom', 'Top' ),
			'scales'             => 1,
			'handles'            => 'range',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'effects_relative_to',
		array(
			'label'              => __( 'Effects relative to', 'openbuilder' ),
			'type'               => 'select',
			'render_type'        => 'none',
			'condition'          => array( 'trigger' => 'bind_to_scroll' ),
			'default'            => 'viewport',
			'options'            => array(
				'viewport' => __( 'Viewport', 'openbuilder' ),
				'page'     => __( 'Page', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'loop',
		array(
			'label'              => __( 'Loop', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'render_type'        => 'none',
			'condition'          => array( 'trigger!' => 'bind_to_scroll' ),
			'return_value'       => 'yes',
			'default'            => '',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'number_of_times',
		array(
			'label'              => __( 'Number of times', 'openbuilder' ),
			'type'               => 'number',
			'render_type'        => 'none',
			'conditions'         => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'trigger',
						'operator' => '!==',
						'value'    => 'bind_to_scroll',
					),
					array(
						'name'     => 'loop',
						'operator' => '===',
						'value'    => 'yes',
					),
				),
			),
			'min'                => 0,
			'step'               => 1,
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'link_timeout',
		array(
			'label'              => __( 'Link timeout', 'openbuilder' ),
			'type'               => 'number',
			'render_type'        => 'none',
			'conditions'         => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'link_to',
						'operator' => '===',
						'value'    => 'custom',
					),
					array(
						'name'     => 'trigger',
						'operator' => '===',
						'value'    => 'on_click',
					),
					array(
						'name'     => 'custom_link[url]',
						'operator' => '!==',
						'value'    => '',
					),
				),
			),
			'min'                => 0,
			'max'                => 5000,
			'step'               => 1,
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'on_hover_out',
		array(
			'label'              => __( 'On hover out', 'openbuilder' ),
			'type'               => 'select',
			'render_type'        => 'none',
			'condition'          => array( 'trigger' => 'on_hover' ),
			'default'            => 'default',
			'options'            => array(
				'default' => __( 'Default', 'openbuilder' ),
				'reverse' => __( 'Reverse', 'openbuilder' ),
				'pause'   => __( 'Pause', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'hover_area',
		array(
			'label'              => __( 'Hover area', 'openbuilder' ),
			'type'               => 'select',
			'render_type'        => 'none',
			'condition'          => array( 'trigger' => 'on_hover' ),
			'default'            => 'animation',
			'options'            => array(
				'animation' => __( 'Animation', 'openbuilder' ),
				'column'    => __( 'Column', 'openbuilder' ),
				'section'   => __( 'Section', 'openbuilder' ),
				'container' => __( 'Container', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'play_speed',
		array(
			'label'              => __( 'Play speed', 'openbuilder' ),
			'type'               => 'slider',
			'render_type'        => 'none',
			'condition'          => array( 'trigger!' => 'bind_to_scroll' ),
			'default'            => array( 'size' => 1 ),
			'range'              => array(
				'px' => array(
					'min'  => 0.1,
					'max'  => 5,
					'step' => 0.1,
				),
			),
			'size_units'         => array( 'px' ),
			'dynamic'            => array( 'active' => true ),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'start_point',
		array(
			'label'              => __( 'Start point', 'openbuilder' ),
			'type'               => 'slider',
			'frontend_available' => true,
			'render_type'        => 'none',
			'default'            => array(
				'size' => 0,
				'unit' => '%',
			),
			'size_units'         => array( '%' ),
		),
	),
	array(
		'control',
		'end_point',
		array(
			'label'              => __( 'End point', 'openbuilder' ),
			'type'               => 'slider',
			'frontend_available' => true,
			'render_type'        => 'none',
			'default'            => array(
				'size' => 100,
				'unit' => '%',
			),
			'size_units'         => array( '%' ),
		),
	),
	array(
		'control',
		'reverse_animation',
		array(
			'label'              => __( 'Reverse animation', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'render_type'        => 'none',
			'conditions'         => array(
				'relation' => 'and',
				'terms'    => array(
					array(
						'name'     => 'trigger',
						'operator' => '!==',
						'value'    => 'bind_to_scroll',
					),
					array(
						'name'     => 'trigger',
						'operator' => '!==',
						'value'    => 'on_hover',
					),
				),
			),
			'return_value'       => 'yes',
			'default'            => '',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'renderer',
		array(
			'label'              => __( 'Renderer', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'svg',
			'options'            => array(
				'svg'    => __( 'Svg', 'openbuilder' ),
				'canvas' => __( 'Canvas', 'openbuilder' ),
			),
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'lazyload',
		array(
			'label'              => __( 'Lazyload', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'return_value'       => 'yes',
			'default'            => '',
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'style',
		array(
			'label' => __( 'Style', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'responsive',
		'width',
		array(
			'label'          => __( 'Width', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'        => array( 'unit' => '%' ),
			'tablet_default' => array( 'unit' => '%' ),
			'mobile_default' => array( 'unit' => '%' ),
			'range'          => array(
				'%'   => array(
					'min' => 1,
					'max' => 100,
				),
				'px'  => array(
					'min' => 1,
					'max' => 1000,
				),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
				'vw'  => array(
					'min' => 1,
					'max' => 100,
				),
			),
			'selectors'      => array( '{{WRAPPER}}' => '--lottie-container-width: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'responsive',
		'space',
		array(
			'label'          => __( 'Space', 'openbuilder' ),
			'type'           => 'slider',
			'size_units'     => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'        => array( 'unit' => '%' ),
			'tablet_default' => array( 'unit' => '%' ),
			'mobile_default' => array( 'unit' => '%' ),
			'range'          => array(
				'%'   => array(
					'min' => 1,
					'max' => 100,
				),
				'px'  => array(
					'min' => 1,
					'max' => 1000,
				),
				'em'  => array( 'max' => 100 ),
				'rem' => array( 'max' => 100 ),
				'vw'  => array(
					'min' => 1,
					'max' => 100,
				),
			),
			'selectors'      => array( '{{WRAPPER}}' => '--lottie-container-max-width: {{SIZE}}{{UNIT}};' ),
			'separator'      => 'after',
		),
	),
	array( 'tabs', 'image_effects' ),
	array( 'tab', 'normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'opacity',
		array(
			'label'     => __( 'Opacity', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'max'  => 1,
					'min'  => 0.1,
					'step' => 0.01,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--lottie-container-opacity: {{SIZE}};' ),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'     => 'css_filters',
			'selector' => '{{WRAPPER}} .e-lottie__container',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'opacity_hover',
		array(
			'label'     => __( 'Opacity hover', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'max'  => 1,
					'min'  => 0.1,
					'step' => 0.01,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--lottie-container-opacity-hover: {{SIZE}};' ),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'     => 'css_filters_hover',
			'selector' => '{{WRAPPER}} .e-lottie__container:hover',
		),
	),
	array(
		'control',
		'background_hover_transition',
		array(
			'label'     => __( 'Background hover transition', 'openbuilder' ),
			'type'      => 'slider',
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3,
					'step' => 0.1,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--lottie-container-transition-duration-hover: {{SIZE}}s' ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array( 'end_section' ),
	array(
		'section',
		'section_style_caption',
		array(
			'label'     => __( 'Caption', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'caption_source!' => 'none' ),
		),
	),
	array(
		'control',
		'caption_align',
		array(
			'label'     => __( 'Caption align', 'openbuilder' ),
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
			'default'   => 'center',
			'selectors' => array( '{{WRAPPER}}' => '--caption-text-align: {{VALUE}};' ),
		),
	),
	array(
		'control',
		'text_color',
		array(
			'label'     => __( 'Text color', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '',
			'selectors' => array( '{{WRAPPER}}' => '--caption-color: {{VALUE}};' ),
			'global'    => array( 'default' => 'globals/colors?id=text' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'caption_typography',
			'selector' => '{{WRAPPER}} .e-lottie__caption',
			'global'   => array( 'default' => 'globals/typography?id=text' ),
		),
	),
	array(
		'responsive',
		'caption_space',
		array(
			'label'      => __( 'Caption space', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', 'em', 'rem', 'custom' ),
			'range'      => array(
				'px'  => array( 'max' => 100 ),
				'em'  => array( 'max' => 10 ),
				'rem' => array( 'max' => 10 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--caption-margin-top: {{SIZE}}{{UNIT}};' ),
		),
	),
	array( 'end_section' ),
);
