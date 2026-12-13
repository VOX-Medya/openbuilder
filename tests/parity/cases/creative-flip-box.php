<?php
// Flip box widget cases.
$ids = get_option( 'ob_parity_ids', array() );
$img = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
return array(
	'flip-box-default' => array( 'elements' => array( ob_c( array( ob_w( 'flip-box' ) ) ) ) ),
	'flip-box-image'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'flip-box', array( 'graphic_element' => 'image', 'image' => $img, 'image_size' => 'medium', 'title_tag' => 'h2', 'description_tag' => 'p', 'link' => array( 'url' => 'https://example.com/flip', 'is_external' => 'on' ), 'link_click' => 'box', 'flip_effect' => 'slide', 'flip_direction' => 'down', 'height' => array( 'unit' => 'px', 'size' => 400 ), 'height_mobile' => array( 'unit' => 'px', 'size' => 250 ) ) ),
					ob_w( 'flip-box', array( 'graphic_element' => 'none', 'title_text_a' => '', 'description_text_a' => '', 'button_text' => '', 'flip_effect' => '3d', 'link' => array( 'url' => 'https://example.com' ) ) ),
				)
			),
		),
	),
	'flip-box-icon'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'flip-box', array( 'selected_icon' => array( 'value' => 'fas fa-heart', 'library' => 'fa-solid' ), 'icon_view' => 'stacked', 'icon_shape' => 'square', 'icon_primary_color' => '#ff0000', 'icon_size' => array( 'unit' => 'px', 'size' => 50 ), 'button_size' => 'lg', 'link' => array( 'url' => 'https://example.com/b' ), 'flip_effect' => 'zoom-out' ) ),
					ob_w( 'flip-box', array( 'icon' => 'fa fa-star', 'icon_view' => 'framed' ) ),
				)
			),
		),
	),
	'flip-box-style'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'flip-box', array( 'background_a_background' => 'classic', 'background_a_color' => '#112233', 'background_b_background' => 'gradient', 'background_b_color' => '#445566', 'background_b_color_b' => '#778899', 'padding_a' => array( 'unit' => 'px', 'top' => '30', 'right' => '30', 'bottom' => '30', 'left' => '30', 'isLinked' => true ), 'alignment_a' => 'left', 'vertical_position_a' => 'top', 'alignment_b' => 'right', 'vertical_position_b' => 'bottom', 'title_color_a' => '#ffffff', 'title_typography_a_typography' => 'custom', 'title_typography_a_font_size' => array( 'unit' => 'px', 'size' => 30 ), 'description_color_b' => '#eeeeee', 'button_text_color' => '#000000', 'button_background_background' => 'classic', 'button_background_color' => '#ffff00', 'button_border_width' => array( 'unit' => 'px', 'size' => 2 ), 'border_radius' => array( 'unit' => 'px', 'size' => 10 ), 'background_overlay_a' => 'rgba(0,0,0,0.3)' ) ),
				)
			),
		),
	),
);
