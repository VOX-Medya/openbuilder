<?php
// Slides widget cases.
$ids = get_option( 'ob_parity_ids', array() );
$img = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
return array(
	'slides-default'  => array( 'elements' => array( ob_c( array( ob_w( 'slides' ) ) ) ) ),
	'slides-variants' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'slides',
						array(
							'slides'                 => array(
								array( '_id' => 's1a', 'heading' => 'With image', 'description' => 'Text <b>here</b>', 'button_text' => 'Go', 'background_color' => '#123456', 'background_image' => $img, 'background_size' => 'contain', 'background_ken_burns' => 'yes', 'zoom_direction' => 'out', 'background_overlay' => 'yes', 'background_overlay_color' => 'rgba(0,0,0,0.4)', 'link' => array( 'url' => 'https://example.com/s1', 'is_external' => 'on' ), 'link_click' => 'button' ),
								array( '_id' => 's2b', 'heading' => '', 'description' => '', 'button_text' => 'Whole slide', 'link' => array( 'url' => 'https://example.com/s2' ), 'custom_style' => 'yes', 'horizontal_position' => 'left', 'vertical_position' => 'top', 'text_align' => 'right', 'content_color' => '#ff0000', 'repeater_text_shadow_text_shadow_type' => 'yes', 'repeater_text_shadow_text_shadow' => array( 'horizontal' => 1, 'vertical' => 1, 'blur' => 2, 'color' => '#000000' ) ),
							),
							'slides_name'            => 'Hero',
							'slides_title_tag'       => 'h2',
							'slides_description_tag' => 'p',
							'navigation'             => 'dots',
							'autoplay'               => '',
							'infinite'               => '',
							'transition'             => 'fade',
							'transition_speed'       => 900,
							'content_animation'      => 'zoomIn',
							'slides_height'          => array( 'unit' => 'px', 'size' => 500 ),
							'slides_height_mobile'   => array( 'unit' => 'vh', 'size' => 60 ),
							'button_size'            => 'lg',
						)
					),
					ob_w( 'slides', array( 'slides' => array( array( '_id' => 'only', 'heading' => 'Single' ) ), 'navigation' => 'arrows' ) ),
					ob_w( 'slides', array( 'slides' => array() ) ),
					ob_w( 'slides', array( 'navigation' => 'none', 'content_animation' => '', 'button_size' => '' ) ),
				)
			),
		),
	),
	'slides-style'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'slides', array( 'content_max_width' => array( 'unit' => '%', 'size' => 50 ), 'slides_padding' => array( 'unit' => 'px', 'top' => '20', 'right' => '20', 'bottom' => '20', 'left' => '20', 'isLinked' => true ), 'slides_horizontal_position' => 'left', 'slides_vertical_position' => 'bottom', 'slides_text_align' => 'left', 'heading_spacing' => array( 'unit' => 'px', 'size' => 10 ), 'heading_color' => '#eeeeee', 'heading_typography_typography' => 'custom', 'heading_typography_font_size' => array( 'unit' => 'px', 'size' => 40 ), 'description_color' => '#dddddd', 'button_border_width' => array( 'unit' => 'px', 'size' => 3 ), 'button_text_color' => '#ffffff', 'button_hover_border_color' => '#ff0000', 'arrows_position' => 'outside', 'arrows_size' => array( 'unit' => 'px', 'size' => 30 ), 'arrows_color' => '#00ff00', 'dots_position' => 'outside', 'dots_size' => array( 'unit' => 'px', 'size' => 12 ), 'dots_color' => '#0000ff', 'dots_color_inactive' => '#cccccc' ) ),
				)
			),
		),
	),
);
