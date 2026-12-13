<?php
/**
 * Controls of the Gallery widget, in registration order.
 *
 * Control IDs, defaults, selectors and conditions follow the saved data
 * format, so existing pages keep their look.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ideal_row_height_device_args = array();
$gap_device_args              = array();

// Widescreen inherits the desktop value; smaller breakpoints have their own defaults.
foreach ( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $breakpoint_name => $breakpoint ) {
	if ( 'widescreen' === $breakpoint_name ) {
		continue;
	}

	$ideal_row_height_device_args[ $breakpoint_name ] = array( 'default' => array( 'size' => 150 ) );
	$gap_device_args[ $breakpoint_name ]              = array( 'default' => array( 'size' => 10 ) );
}

return array(
	array( 'section', 'settings', array( 'label' => __( 'Settings', 'openbuilder' ) ) ),
	array(
		'control',
		'gallery_type',
		array(
			'label'   => __( 'Gallery type', 'openbuilder' ),
			'type'    => 'select',
			'default' => 'single',
			'options' => array(
				'single'   => __( 'Single', 'openbuilder' ),
				'multiple' => __( 'Multiple', 'openbuilder' ),
			),
		),
	),
	array(
		'control',
		'gallery',
		array(
			'label'     => __( 'Gallery', 'openbuilder' ),
			'type'      => 'gallery',
			'condition' => array( 'gallery_type' => 'single' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'galleries',
		array(
			'label'       => __( 'Galleries', 'openbuilder' ),
			'type'        => 'repeater',
			'fields'      => array(
				'__ops' => array(
					array(
						'control',
						'gallery_title',
						array(
							'label'   => __( 'Gallery title', 'openbuilder' ),
							'type'    => 'text',
							'default' => __( 'New Gallery', 'openbuilder' ),
							'dynamic' => array( 'active' => true ),
						),
					),
					array(
						'control',
						'multiple_gallery',
						array(
							'label'   => __( 'Multiple gallery', 'openbuilder' ),
							'type'    => 'gallery',
							'dynamic' => array( 'active' => true ),
							'default' => array(),
						),
					),
				),
			),
			'title_field' => '{{{ gallery_title }}}',
			'default'     => array( array( 'gallery_title' => __( 'New Gallery', 'openbuilder' ) ) ),
			'condition'   => array( 'gallery_type' => 'multiple' ),
		),
	),
	array(
		'control',
		'order_by',
		array(
			'label'   => __( 'Order by', 'openbuilder' ),
			'type'    => 'select',
			'options' => array(
				''       => __( 'Default', 'openbuilder' ),
				'random' => __( 'Random', 'openbuilder' ),
			),
			'default' => '',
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
			'default'            => 'yes',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'gallery_layout',
		array(
			'label'              => __( 'Gallery layout', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'grid',
			'options'            => array(
				'grid'      => __( 'Grid', 'openbuilder' ),
				'justified' => __( 'Justified', 'openbuilder' ),
				'masonry'   => __( 'Masonry', 'openbuilder' ),
			),
			'separator'          => 'before',
			'frontend_available' => true,
		),
	),
	array(
		'responsive',
		'columns',
		array(
			'label'              => __( 'Columns', 'openbuilder' ),
			'type'               => 'number',
			'tablet_default'     => 2,
			'mobile_default'     => 1,
			'min'                => 1,
			'max'                => 24,
			'condition'          => array( 'gallery_layout!' => 'justified' ),
			'render_type'        => 'none',
			'frontend_available' => true,
			'desktop_default'    => 4,
		),
	),
	array(
		'responsive',
		'ideal_row_height',
		array(
			'label'              => __( 'Ideal row height', 'openbuilder' ),
			'type'               => 'slider',
			'range'              => array(
				'px' => array(
					'min' => 50,
					'max' => 500,
				),
			),
			'device_args'        => $ideal_row_height_device_args,
			'condition'          => array( 'gallery_layout' => 'justified' ),
			'required'           => true,
			'render_type'        => 'none',
			'frontend_available' => true,
			'desktop_default'    => array( 'size' => 200 ),
		),
	),
	array(
		'responsive',
		'gap',
		array(
			'label'              => __( 'Gap', 'openbuilder' ),
			'type'               => 'slider',
			'device_args'        => $gap_device_args,
			'required'           => true,
			'render_type'        => 'none',
			'frontend_available' => true,
			'desktop_default'    => array( 'size' => 10 ),
		),
	),
	array(
		'control',
		'link_to',
		array(
			'label'              => __( 'Link to', 'openbuilder' ),
			'type'               => 'select',
			'default'            => 'file',
			'options'            => array(
				''       => __( 'Default', 'openbuilder' ),
				'file'   => __( 'File', 'openbuilder' ),
				'custom' => __( 'Custom', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'url',
		array(
			'label'              => __( 'Url', 'openbuilder' ),
			'type'               => 'url',
			'condition'          => array( 'link_to' => 'custom' ),
			'frontend_available' => true,
			'dynamic'            => array( 'active' => true ),
		),
	),
	array(
		'control',
		'open_lightbox',
		array(
			'label'     => __( 'Open lightbox', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'default',
			'options'   => array(
				'default' => __( 'Default', 'openbuilder' ),
				'yes'     => __( 'Yes', 'openbuilder' ),
				'no'      => __( 'No', 'openbuilder' ),
			),
			'condition' => array( 'link_to' => 'file' ),
			'assets'    => array(
				'styles'  => array(
					array(
						'name'       => 'e-swiper',
						'conditions' => array(
							'terms' => array(
								array(
									'name'     => 'link_to',
									'operator' => '===',
									'value'    => 'file',
								),
								array(
									'name'     => 'open_lightbox',
									'operator' => '!==',
									'value'    => 'no',
								),
							),
						),
					),
				),
				'scripts' => array(
					array(
						'name'       => 'swiper',
						'conditions' => array(
							'terms' => array(
								array(
									'name'     => 'link_to',
									'operator' => '===',
									'value'    => 'file',
								),
								array(
									'name'     => 'open_lightbox',
									'operator' => '!==',
									'value'    => 'no',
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
		'aspect_ratio',
		array(
			'label'              => __( 'Aspect ratio', 'openbuilder' ),
			'type'               => 'select',
			'default'            => '3:2',
			'options'            => array(
				'1:1'  => __( '1:1', 'openbuilder' ),
				'3:2'  => __( '3:2', 'openbuilder' ),
				'4:3'  => __( '4:3', 'openbuilder' ),
				'9:16' => __( '9:16', 'openbuilder' ),
				'16:9' => __( '16:9', 'openbuilder' ),
				'21:9' => __( '21:9', 'openbuilder' ),
			),
			'condition'          => array( 'gallery_layout' => 'grid' ),
			'render_type'        => 'none',
			'frontend_available' => true,
		),
	),
	array(
		'group',
		'image-size',
		array(
			'name'    => 'thumbnail_image',
			'default' => 'medium',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'section_filter_bar_content',
		array(
			'label'     => __( 'Filter bar content', 'openbuilder' ),
			'condition' => array( 'gallery_type' => 'multiple' ),
		),
	),
	array(
		'control',
		'show_all_galleries',
		array(
			'label'              => __( 'Show all galleries', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'show_all_galleries_label',
		array(
			'label'     => __( 'Show all galleries label', 'openbuilder' ),
			'type'      => 'text',
			'default'   => __( 'All', 'openbuilder' ),
			'condition' => array( 'show_all_galleries' => 'yes' ),
			'dynamic'   => array( 'active' => true ),
		),
	),
	array(
		'control',
		'pointer',
		array(
			'label'          => __( 'Pointer', 'openbuilder' ),
			'type'           => 'select',
			'default'        => 'underline',
			'options'        => array(
				'none'        => __( 'None', 'openbuilder' ),
				'underline'   => __( 'Underline', 'openbuilder' ),
				'overline'    => __( 'Overline', 'openbuilder' ),
				'double-line' => __( 'Double line', 'openbuilder' ),
				'framed'      => __( 'Framed', 'openbuilder' ),
				'background'  => __( 'Background', 'openbuilder' ),
				'text'        => __( 'Text', 'openbuilder' ),
			),
			'style_transfer' => true,
		),
	),
	array(
		'control',
		'animation_line',
		array(
			'label'     => __( 'Animation line', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'fade',
			'options'   => array(
				'fade'     => __( 'Fade', 'openbuilder' ),
				'slide'    => __( 'Slide', 'openbuilder' ),
				'grow'     => __( 'Grow', 'openbuilder' ),
				'drop-in'  => __( 'Drop in', 'openbuilder' ),
				'drop-out' => __( 'Drop out', 'openbuilder' ),
				'none'     => __( 'None', 'openbuilder' ),
			),
			'condition' => array( 'pointer' => array( 'underline', 'overline', 'double-line' ) ),
		),
	),
	array(
		'control',
		'animation_framed',
		array(
			'label'     => __( 'Animation framed', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'fade',
			'options'   => array(
				'fade'    => __( 'Fade', 'openbuilder' ),
				'grow'    => __( 'Grow', 'openbuilder' ),
				'shrink'  => __( 'Shrink', 'openbuilder' ),
				'draw'    => __( 'Draw', 'openbuilder' ),
				'corners' => __( 'Corners', 'openbuilder' ),
				'none'    => __( 'None', 'openbuilder' ),
			),
			'condition' => array( 'pointer' => 'framed' ),
		),
	),
	array(
		'control',
		'animation_background',
		array(
			'label'     => __( 'Animation background', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'fade',
			'options'   => array(
				'fade'                   => __( 'Fade', 'openbuilder' ),
				'grow'                   => __( 'Grow', 'openbuilder' ),
				'shrink'                 => __( 'Shrink', 'openbuilder' ),
				'sweep-left'             => __( 'Sweep left', 'openbuilder' ),
				'sweep-right'            => __( 'Sweep right', 'openbuilder' ),
				'sweep-up'               => __( 'Sweep up', 'openbuilder' ),
				'sweep-down'             => __( 'Sweep down', 'openbuilder' ),
				'shutter-in-vertical'    => __( 'Shutter in vertical', 'openbuilder' ),
				'shutter-out-vertical'   => __( 'Shutter out vertical', 'openbuilder' ),
				'shutter-in-horizontal'  => __( 'Shutter in horizontal', 'openbuilder' ),
				'shutter-out-horizontal' => __( 'Shutter out horizontal', 'openbuilder' ),
				'none'                   => __( 'None', 'openbuilder' ),
			),
			'condition' => array( 'pointer' => 'background' ),
		),
	),
	array(
		'control',
		'animation_text',
		array(
			'label'     => __( 'Animation text', 'openbuilder' ),
			'type'      => 'select',
			'default'   => 'grow',
			'options'   => array(
				'grow'   => __( 'Grow', 'openbuilder' ),
				'shrink' => __( 'Shrink', 'openbuilder' ),
				'sink'   => __( 'Sink', 'openbuilder' ),
				'float'  => __( 'Float', 'openbuilder' ),
				'skew'   => __( 'Skew', 'openbuilder' ),
				'rotate' => __( 'Rotate', 'openbuilder' ),
				'none'   => __( 'None', 'openbuilder' ),
			),
			'condition' => array( 'pointer' => 'text' ),
		),
	),
	array( 'end_section' ),
	array( 'section', 'overlay', array( 'label' => __( 'Overlay', 'openbuilder' ) ) ),
	array(
		'control',
		'overlay_background',
		array(
			'label'              => __( 'Overlay background', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'default'            => 'yes',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'overlay_title',
		array(
			'label'              => __( 'Overlay title', 'openbuilder' ),
			'type'               => 'select',
			'default'            => '',
			'options'            => array(
				''            => __( 'Default', 'openbuilder' ),
				'title'       => __( 'Title', 'openbuilder' ),
				'caption'     => __( 'Caption', 'openbuilder' ),
				'alt'         => __( 'Alt', 'openbuilder' ),
				'description' => __( 'Description', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'overlay_description',
		array(
			'label'              => __( 'Overlay description', 'openbuilder' ),
			'type'               => 'select',
			'default'            => '',
			'options'            => array(
				''            => __( 'Default', 'openbuilder' ),
				'title'       => __( 'Title', 'openbuilder' ),
				'caption'     => __( 'Caption', 'openbuilder' ),
				'alt'         => __( 'Alt', 'openbuilder' ),
				'description' => __( 'Description', 'openbuilder' ),
			),
			'frontend_available' => true,
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'image_style',
		array(
			'label' => __( 'Image', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array( 'tabs', 'image_tabs' ),
	array( 'tab', 'image_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'image_border_color',
		array(
			'label'     => __( 'Image border color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--image-border-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'image_border_width',
		array(
			'label'      => __( 'Image border width', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array(
				'px' => array( 'max' => 20 ),
				'em' => array( 'max' => 2 ),
			),
			'selectors'  => array( '{{WRAPPER}}' => '--image-border-width: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'control',
		'image_border_radius',
		array(
			'label'      => __( 'Image border radius', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--image-border-radius: {{SIZE}}{{UNIT}};' ),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'     => 'image_css_filters',
			'selector' => '{{WRAPPER}} .e-gallery-image',
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'image_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'image_border_color_hover',
		array(
			'label'     => __( 'Image border color hover', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}} .elementor-gallery-item:hover' => 'border-color: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'image_border_radius_hover',
		array(
			'label'      => __( 'Image border radius hover', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-gallery-item:hover' => 'border-radius: {{SIZE}}{{UNIT}};',
			),
		),
	),
	array(
		'group',
		'css-filter',
		array(
			'name'     => 'image_css_filters_hover',
			'selector' => '{{WRAPPER}} .e-gallery-item:hover .e-gallery-image',
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'image_hover_animation',
		array(
			'label'              => __( 'Image hover animation', 'openbuilder' ),
			'type'               => 'select',
			'options'            => array(
				''                      => __( 'Default', 'openbuilder' ),
				'grow'                  => __( 'Grow', 'openbuilder' ),
				'shrink-contained'      => __( 'Shrink contained', 'openbuilder' ),
				'move-contained-left'   => __( 'Move contained left', 'openbuilder' ),
				'move-contained-right'  => __( 'Move contained right', 'openbuilder' ),
				'move-contained-top'    => __( 'Move contained top', 'openbuilder' ),
				'move-contained-bottom' => __( 'Move contained bottom', 'openbuilder' ),
			),
			'separator'          => 'before',
			'default'            => '',
			'frontend_available' => true,
			'render_type'        => 'ui',
		),
	),
	array(
		'control',
		'image_animation_duration',
		array(
			'label'     => __( 'Image animation duration', 'openbuilder' ),
			'type'      => 'slider',
			'default'   => array( 'size' => 800 ),
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--image-transition-duration: {{SIZE}}ms' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'overlay_style',
		array(
			'label'     => __( 'Overlay', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'overlay_background' => 'yes' ),
		),
	),
	array( 'tabs', 'overlay_background_tabs' ),
	array( 'tab', 'overlay_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'group',
		'background',
		array(
			'name'           => 'overlay_background',
			'types'          => array( 'classic', 'gradient' ),
			'exclude'        => array( 'image' ),
			'selector'       => '{{WRAPPER}} .elementor-gallery-item__overlay',
			'fields_options' => array( 'background' => array( 'label' => __( 'Background', 'openbuilder' ) ) ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'overlay_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'group',
		'background',
		array(
			'name'           => 'overlay_background_hover',
			'types'          => array( 'classic', 'gradient' ),
			'selector'       => '{{WRAPPER}} .e-gallery-item:hover .elementor-gallery-item__overlay, {{WRAPPER}} .e-gallery-item:focus .elementor-gallery-item__overlay',
			'exclude'        => array( 'image' ),
			'fields_options' => array(
				'background' => array( 'default' => 'classic' ),
				'color'      => array( 'default' => 'rgba(0,0,0,0.5)' ),
			),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'image_blend_mode',
		array(
			'label'       => __( 'Image blend mode', 'openbuilder' ),
			'type'        => 'select',
			'default'     => '',
			'options'     => array(
				''            => __( 'Default', 'openbuilder' ),
				'multiply'    => __( 'Multiply', 'openbuilder' ),
				'screen'      => __( 'Screen', 'openbuilder' ),
				'overlay'     => __( 'Overlay', 'openbuilder' ),
				'darken'      => __( 'Darken', 'openbuilder' ),
				'lighten'     => __( 'Lighten', 'openbuilder' ),
				'color-dodge' => __( 'Color dodge', 'openbuilder' ),
				'color-burn'  => __( 'Color burn', 'openbuilder' ),
				'hue'         => __( 'Hue', 'openbuilder' ),
				'saturation'  => __( 'Saturation', 'openbuilder' ),
				'color'       => __( 'Color', 'openbuilder' ),
				'exclusion'   => __( 'Exclusion', 'openbuilder' ),
				'luminosity'  => __( 'Luminosity', 'openbuilder' ),
			),
			'selectors'   => array( '{{WRAPPER}}' => '--overlay-mix-blend-mode: {{VALUE}}' ),
			'separator'   => 'before',
			'render_type' => 'ui',
		),
	),
	array(
		'control',
		'background_overlay_hover_animation',
		array(
			'label'              => __( 'Background overlay hover animation', 'openbuilder' ),
			'type'               => 'select',
			'groups'             => array(
				array(
					'label'   => __( 'None', 'openbuilder' ),
					'options' => array( '' => __( 'None', 'openbuilder' ) ),
				),
				array(
					'label'   => __( 'Entrance', 'openbuilder' ),
					'options' => array(
						'enter-from-right'  => __( 'Slide In Right', 'openbuilder' ),
						'enter-from-left'   => __( 'Slide In Left', 'openbuilder' ),
						'enter-from-top'    => __( 'Slide In Up', 'openbuilder' ),
						'enter-from-bottom' => __( 'Slide In Down', 'openbuilder' ),
						'enter-zoom-in'     => __( 'Zoom In', 'openbuilder' ),
						'enter-zoom-out'    => __( 'Zoom Out', 'openbuilder' ),
						'fade-in'           => __( 'Fade In', 'openbuilder' ),
					),
				),
				array(
					'label'   => __( 'Exit', 'openbuilder' ),
					'options' => array(
						'exit-to-right'  => __( 'Slide Out Right', 'openbuilder' ),
						'exit-to-left'   => __( 'Slide Out Left', 'openbuilder' ),
						'exit-to-top'    => __( 'Slide Out Up', 'openbuilder' ),
						'exit-to-bottom' => __( 'Slide Out Down', 'openbuilder' ),
						'exit-zoom-in'   => __( 'Zoom In', 'openbuilder' ),
						'exit-zoom-out'  => __( 'Zoom Out', 'openbuilder' ),
						'fade-out'       => __( 'Fade Out', 'openbuilder' ),
					),
				),
			),
			'separator'          => 'before',
			'default'            => '',
			'frontend_available' => true,
			'render_type'        => 'ui',
		),
	),
	array(
		'control',
		'background_overlay_animation_duration',
		array(
			'label'     => __( 'Background overlay animation duration', 'openbuilder' ),
			'type'      => 'slider',
			'default'   => array( 'size' => 800 ),
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array( '{{WRAPPER}}' => '--overlay-transition-duration: {{SIZE}}ms' ),
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'overlay_content_style',
		array(
			'label' => __( 'Overlay content', 'openbuilder' ),
			'tab'   => 'style',
		),
	),
	array(
		'control',
		'content_alignment',
		array(
			'label'     => __( 'Content alignment', 'openbuilder' ),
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
			'selectors' => array( '{{WRAPPER}}' => '--content-text-align: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'content_vertical_position',
		array(
			'label'                => __( 'Content vertical position', 'openbuilder' ),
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
			'selectors'            => array( '{{WRAPPER}}' => '--content-justify-content: {{VALUE}}' ),
		),
	),
	array(
		'responsive',
		'content_padding',
		array(
			'label'      => __( 'Content padding', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'default'    => array( 'size' => 20 ),
			'selectors'  => array( '{{WRAPPER}}' => '--content-padding: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'heading_title',
		array(
			'label'     => __( 'Heading title', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'overlay_title!' => '' ),
		),
	),
	array(
		'control',
		'title_color',
		array(
			'label'     => __( 'Title color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--title-text-color: {{VALUE}}' ),
			'condition' => array( 'overlay_title!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'title_typography',
			'global'    => array( 'default' => 'globals/typography?id=primary' ),
			'selector'  => '{{WRAPPER}} .elementor-gallery-item__title',
			'condition' => array( 'overlay_title!' => '' ),
		),
	),
	array(
		'control',
		'title_spacing',
		array(
			'label'      => __( 'Title spacing', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}}' => '--description-margin-top: {{SIZE}}{{UNIT}}' ),
			'condition'  => array( 'overlay_title!' => '' ),
		),
	),
	array(
		'control',
		'heading_description',
		array(
			'label'     => __( 'Heading description', 'openbuilder' ),
			'type'      => 'heading',
			'separator' => 'before',
			'condition' => array( 'overlay_description!' => '' ),
		),
	),
	array(
		'control',
		'description_color',
		array(
			'label'     => __( 'Description color', 'openbuilder' ),
			'type'      => 'color',
			'selectors' => array( '{{WRAPPER}}' => '--description-text-color: {{VALUE}}' ),
			'condition' => array( 'overlay_description!' => '' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'      => 'description_typography',
			'global'    => array( 'default' => 'globals/typography?id=text' ),
			'selector'  => '{{WRAPPER}} .elementor-gallery-item__description',
			'condition' => array( 'overlay_description!' => '' ),
		),
	),
	array(
		'control',
		'content_hover_animation',
		array(
			'label'              => __( 'Content hover animation', 'openbuilder' ),
			'type'               => 'select',
			'groups'             => array(
				array(
					'label'   => __( 'None', 'openbuilder' ),
					'options' => array( '' => __( 'None', 'openbuilder' ) ),
				),
				array(
					'label'   => __( 'Entrance', 'openbuilder' ),
					'options' => array(
						'enter-from-right'  => __( 'Slide In Right', 'openbuilder' ),
						'enter-from-left'   => __( 'Slide In Left', 'openbuilder' ),
						'enter-from-top'    => __( 'Slide In Up', 'openbuilder' ),
						'enter-from-bottom' => __( 'Slide In Down', 'openbuilder' ),
						'enter-zoom-in'     => __( 'Zoom In', 'openbuilder' ),
						'enter-zoom-out'    => __( 'Zoom Out', 'openbuilder' ),
						'fade-in'           => __( 'Fade In', 'openbuilder' ),
					),
				),
				array(
					'label'   => __( 'Reaction', 'openbuilder' ),
					'options' => array(
						'grow'       => __( 'Grow', 'openbuilder' ),
						'shrink'     => __( 'Shrink', 'openbuilder' ),
						'move-right' => __( 'Move Right', 'openbuilder' ),
						'move-left'  => __( 'Move Left', 'openbuilder' ),
						'move-up'    => __( 'Move Up', 'openbuilder' ),
						'move-down'  => __( 'Move Down', 'openbuilder' ),
					),
				),
				array(
					'label'   => __( 'Exit', 'openbuilder' ),
					'options' => array(
						'exit-to-right'  => __( 'Slide Out Right', 'openbuilder' ),
						'exit-to-left'   => __( 'Slide Out Left', 'openbuilder' ),
						'exit-to-top'    => __( 'Slide Out Up', 'openbuilder' ),
						'exit-to-bottom' => __( 'Slide Out Down', 'openbuilder' ),
						'exit-zoom-in'   => __( 'Zoom In', 'openbuilder' ),
						'exit-zoom-out'  => __( 'Zoom Out', 'openbuilder' ),
						'fade-out'       => __( 'Fade Out', 'openbuilder' ),
					),
				),
			),
			'default'            => 'fade-in',
			'separator'          => 'before',
			'render_type'        => 'ui',
			'frontend_available' => true,
		),
	),
	array(
		'control',
		'content_animation_duration',
		array(
			'label'     => __( 'Content animation duration', 'openbuilder' ),
			'type'      => 'slider',
			'default'   => array( 'size' => 800 ),
			'range'     => array(
				'px' => array(
					'min'  => 0,
					'max'  => 3000,
					'step' => 100,
				),
			),
			'selectors' => array(
				'{{WRAPPER}}' => '--content-transition-duration: {{SIZE}}ms; --content-transition-delay: {{SIZE}}ms;',
			),
			'condition' => array( 'content_hover_animation!' => '' ),
		),
	),
	array(
		'control',
		'content_sequenced_animation',
		array(
			'label'              => __( 'Content sequenced animation', 'openbuilder' ),
			'label_on'           => __( 'Yes', 'openbuilder' ),
			'label_off'          => __( 'No', 'openbuilder' ),
			'type'               => 'switcher',
			'condition'          => array( 'content_hover_animation!' => '' ),
			'frontend_available' => true,
			'render_type'        => 'ui',
		),
	),
	array( 'end_section' ),
	array(
		'section',
		'filter_bar_style',
		array(
			'label'     => __( 'Filter bar', 'openbuilder' ),
			'tab'       => 'style',
			'condition' => array( 'gallery_type' => 'multiple' ),
		),
	),
	array(
		'control',
		'align_filter_bar_items',
		array(
			'label'                => __( 'Align filter bar items', 'openbuilder' ),
			'type'                 => 'choose',
			'options'              => array(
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
			'prefix_class'         => 'elementor-gallery--filter-align-',
			'selectors_dictionary' => array(
				'left'  => 'flex-start',
				'right' => 'flex-end',
			),
			'selectors'            => array( '{{WRAPPER}}' => '--titles-container-justify-content: {{VALUE}}' ),
		),
	),
	array( 'tabs', 'filter_bar_colors' ),
	array( 'tab', 'filter_bar_colors_normal', array( 'label' => __( 'Normal', 'openbuilder' ) ) ),
	array(
		'control',
		'galleries_title_color_normal',
		array(
			'label'     => __( 'Galleries title color normal', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=primary' ),
			'selectors' => array( '{{WRAPPER}}' => '--galleries-title-color-normal: {{VALUE}}' ),
		),
	),
	array(
		'group',
		'typography',
		array(
			'name'     => 'galleries_titles_typography',
			'selector' => '{{WRAPPER}} .elementor-gallery-title',
			'global'   => array( 'default' => 'globals/typography?id=primary' ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'filter_bar_colors_hover', array( 'label' => __( 'Hover', 'openbuilder' ) ) ),
	array(
		'control',
		'galleries_title_color_hover',
		array(
			'label'     => __( 'Galleries title color hover', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}}' => '--galleries-title-color-hover: {{VALUE}}' ),
			'condition' => array( 'pointer!' => 'background' ),
		),
	),
	array(
		'control',
		'galleries_title_color_hover_pointer_bg',
		array(
			'label'     => __( 'Galleries title color hover pointer background', 'openbuilder' ),
			'type'      => 'color',
			'default'   => '#fff',
			'selectors' => array( '{{WRAPPER}}' => '--galleries-title-color-hover: {{VALUE}}' ),
			'condition' => array( 'pointer' => 'background' ),
		),
	),
	array(
		'control',
		'galleries_pointer_color_hover',
		array(
			'label'     => __( 'Galleries pointer color hover', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=accent' ),
			'selectors' => array( '{{WRAPPER}}' => '--galleries-pointer-bg-color-hover: {{VALUE}}' ),
			'condition' => array( 'pointer!' => array( 'none', 'text' ) ),
		),
	),
	array( 'end_tab' ),
	array( 'tab', 'filter_bar_colors_active', array( 'label' => __( 'Active', 'openbuilder' ) ) ),
	array(
		'control',
		'galleries_title_color_active',
		array(
			'label'     => __( 'Galleries title color active', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=secondary' ),
			'selectors' => array( '{{WRAPPER}}' => '--gallery-title-color-active: {{VALUE}}' ),
		),
	),
	array(
		'control',
		'galleries_pointer_color_active',
		array(
			'label'     => __( 'Galleries pointer color active', 'openbuilder' ),
			'type'      => 'color',
			'global'    => array( 'default' => 'globals/colors?id=accent' ),
			'selectors' => array( '{{WRAPPER}}' => '--galleries-pointer-bg-color-active: {{VALUE}}' ),
			'condition' => array( 'pointer!' => array( 'none', 'text' ) ),
		),
	),
	array( 'end_tab' ),
	array( 'end_tabs' ),
	array(
		'control',
		'pointer_width',
		array(
			'label'      => __( 'Pointer width', 'openbuilder' ),
			'type'       => 'slider',
			'devices'    => array( 'desktop', 'tablet' ),
			'size_units' => array( 'px', '%', 'em', 'rem', 'vw', 'custom' ),
			'range'      => array( 'px' => array( 'max' => 30 ) ),
			'selectors'  => array( '{{WRAPPER}}' => '--galleries-pointer-border-width: {{SIZE}}{{UNIT}}' ),
			'separator'  => 'before',
			'condition'  => array( 'pointer' => array( 'underline', 'overline', 'double-line', 'framed' ) ),
		),
	),
	array(
		'control',
		'galleries_titles_space_between',
		array(
			'label'      => __( 'Galleries titles space between', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array( '{{WRAPPER}} .elementor-gallery-title' => '--space-between: {{SIZE}}{{UNIT}}' ),
		),
	),
	array(
		'control',
		'galleries_titles_gap',
		array(
			'label'      => __( 'Galleries titles gap', 'openbuilder' ),
			'type'       => 'slider',
			'size_units' => array( 'px', '%', 'em', 'rem', 'custom' ),
			'selectors'  => array(
				'{{WRAPPER}} .elementor-gallery__titles-container' => 'margin-bottom: {{SIZE}}{{UNIT}}',
			),
		),
	),
	array( 'end_section' ),
);
