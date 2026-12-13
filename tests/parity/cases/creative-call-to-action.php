<?php
// Call to action widget cases.
$ids = get_option( 'ob_parity_ids', array() );
$img = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
return array(
	'call-to-action-default' => array( 'elements' => array( ob_c( array( ob_w( 'call-to-action' ) ) ) ) ),
	'call-to-action-classic' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'call-to-action', array( 'layout' => 'left', 'layout_mobile' => 'above', 'bg_image' => $img, 'bg_image_size' => 'thumbnail', 'graphic_element' => 'image', 'graphic_image' => $img, 'link' => array( 'url' => 'https://example.com/cta', 'is_external' => 'on' ), 'ribbon_title' => 'Hot', 'ribbon_horizontal_position' => 'left', 'title_tag' => 'h3', 'description_tag' => 'p' ) ),
					ob_w( 'call-to-action', array( 'bg_image' => array( 'url' => '', 'id' => '' ), 'graphic_element' => 'icon', 'selected_icon' => array( 'value' => 'fas fa-bolt', 'library' => 'fa-solid' ), 'icon_view' => 'framed', 'icon_shape' => 'square', 'link' => array( 'url' => 'https://example.com/b' ), 'link_click' => 'box', 'button' => '' ) ),
					ob_w( 'call-to-action', array( 'bg_image' => array( 'url' => '', 'id' => '' ), 'title' => '', 'description' => '', 'button' => '' ) ),
				)
			),
		),
	),
	'call-to-action-cover'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'call-to-action', array( 'skin' => 'cover', 'content_animation' => 'slide-up', 'graphic_element' => 'icon', 'icon' => 'fa fa-star', 'transformation' => 'zoom-out', 'overlay_color' => 'rgba(0,0,0,0.5)', 'overlay_color_hover' => '#000000', 'effect_duration' => 800, 'content_animation_duration' => 500, 'sequenced_animation' => 'yes', 'ribbon_title' => 'New' ) ),
					ob_w( 'call-to-action', array( 'skin' => 'cover', 'content_animation' => '', 'alignment' => 'left', 'vertical_position' => 'bottom', 'padding' => array( 'unit' => 'px', 'top' => '40', 'right' => '40', 'bottom' => '40', 'left' => '40', 'isLinked' => true ), 'min-height' => array( 'unit' => 'px', 'size' => 300 ), 'title_color' => '#ffffff', 'title_typography_typography' => 'custom', 'title_typography_font_size' => array( 'unit' => 'px', 'size' => 32 ), 'button_size' => 'md', 'button_text_color' => '#000000', 'button_background_color' => '#ffffff', 'button_border_width' => array( 'unit' => 'px', 'size' => 2 ), 'content_bg_color' => '#333333', 'ribbon_bg_color' => '#ff0000', 'ribbon_distance' => array( 'unit' => 'px', 'size' => 30 ) ) ),
				)
			),
		),
	),
	'call-to-action-dynamic' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'call-to-action', array( 'title' => 'x', 'link' => array( 'url' => '' ), '__dynamic__' => array( 'title' => ob_tag( 'site-title' ), 'description' => ob_tag( 'site-tagline' ), 'link' => ob_tag( 'site-url' ) ) ) ),
					ob_w( 'blockquote', array( '__dynamic__' => array( 'author_name' => ob_tag( 'site-title' ) ) ) ),
				)
			),
		),
	),
);
