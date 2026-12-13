<?php
// Animated headline widget cases.
return array(
	'animated-headline-default'   => array( 'elements' => array( ob_c( array( ob_w( 'animated-headline' ) ) ) ) ),
	'animated-headline-highlight' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'animated-headline', array( 'marker' => 'x', 'before_text' => 'We make', 'highlighted_text' => 'great <em>things</em>', 'after_text' => '', 'loop' => '', 'tag' => 'h1', 'link' => array( 'url' => 'https://example.com', 'is_external' => 'on', 'nofollow' => 'on' ) ) ),
					ob_w( 'animated-headline', array( 'marker' => 'underline_zigzag', 'highlighted_text' => '', 'marker_color' => '#ff00aa', 'stroke_width' => array( 'unit' => 'px', 'size' => 12 ), 'above_content' => 'yes', 'rounded_edges' => 'yes', 'highlight_animation_duration' => 2000, 'highlight_iteration_delay' => 3000 ) ),
				)
			),
		),
	),
	'animated-headline-rotate'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'animated-headline', array( 'headline_style' => 'rotate' ) ),
					ob_w( 'animated-headline', array( 'headline_style' => 'rotate', 'animation_type' => 'clip', 'rotating_text' => "First one\nSecond\nThird & last", 'rotate_iteration_delay' => 4000, 'alignment' => 'left', 'tag' => 'div' ) ),
					ob_w( 'animated-headline', array( 'headline_style' => 'rotate', 'animation_type' => 'flip', 'rotating_text' => '' ) ),
					ob_w( 'animated-headline', array( 'headline_style' => 'rotate', 'animation_type' => 'wave', 'title_color' => '#111111', 'words_color' => '#222222', 'title_typography_typography' => 'custom', 'title_typography_font_size' => array( 'unit' => 'px', 'size' => 50 ), 'words_typography_typography' => 'custom', 'words_typography_font_weight' => '700' ) ),
					ob_w( 'animated-headline', array( 'headline_style' => 'rotate', 'animation_type' => 'typing', 'typing_selected_color' => '#ffffff', 'typing_selected_bg_color' => '#000000', 'loop' => '' ) ),
				)
			),
		),
	),
);
