<?php
// Media carousel widget cases.
$ids = get_option( 'ob_parity_ids', array() );
$img = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
$slides = array(
	array( '_id' => 'm1', 'type' => 'image', 'image' => $img, 'image_link_to_type' => 'file' ),
	array( '_id' => 'm2', 'type' => 'image', 'image' => $img, 'image_link_to_type' => 'custom', 'image_link_to' => array( 'url' => 'https://example.com/m2', 'is_external' => 'on' ) ),
	array( '_id' => 'm3', 'type' => 'video', 'image' => $img, 'video' => array( 'url' => 'https://www.youtube.com/watch?v=XHOmBV4js_E' ) ),
	array( '_id' => 'm4', 'type' => 'image', 'image' => array( 'url' => '', 'id' => '' ) ),
);
return array(
	'media-carousel-default'   => array( 'elements' => array( ob_c( array( ob_w( 'media-carousel' ) ) ) ) ),
	'media-carousel-carousel'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'media-carousel', array( 'slides' => $slides, 'slides_per_view' => '2', 'slides_per_view_mobile' => '1', 'slides_to_scroll' => '2', 'overlay' => 'text', 'caption' => 'title', 'overlay_animation' => 'slide-up', 'pagination' => 'fraction', 'lazyload' => 'yes', 'image_size_size' => 'medium', 'loop' => '', 'autoplay' => '', 'space_between' => array( 'unit' => 'px', 'size' => 20 ), 'space_between_mobile' => array( 'unit' => 'px', 'size' => 5 ) ) ),
					ob_w( 'media-carousel', array( 'slides' => array( $slides[0] ), 'overlay' => 'icon', 'icon' => 'search-plus', 'show_arrows' => '' ) ),
				)
			),
		),
	),
	'media-carousel-skins'     => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'media-carousel', array( 'skin' => 'slideshow', 'slides' => $slides, 'thumbs_ratio' => '43', 'slideshow_slides_per_view' => '4', 'centered_slides' => 'yes', 'slideshow_height' => array( 'unit' => 'px', 'size' => 400 ), 'image_fit' => 'contain', 'play_icon_color' => '#ff0000', 'play_icon_size' => array( 'unit' => 'px', 'size' => 60 ) ) ),
					ob_w( 'media-carousel', array( 'skin' => 'coverflow', 'height' => array( 'unit' => 'px', 'size' => 300 ), 'width' => array( 'unit' => '%', 'size' => 90 ) ) ),
					ob_w( 'media-carousel', array( 'effect' => 'cube', 'slides_per_view' => '1', 'speed' => 800, 'autoplay_speed' => 3000, 'pause_on_hover' => '', 'pause_on_interaction' => '' ) ),
				)
			),
		),
	),
	'media-carousel-style'     => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'media-carousel', array( 'slide_background_color' => '#eeeeee', 'slide_border_size' => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ), 'slide_border_radius' => array( 'unit' => '%', 'size' => 5 ), 'slide_border_color' => '#ff0000', 'slide_padding' => array( 'unit' => 'px', 'size' => 10 ), 'arrows_size' => array( 'unit' => 'px', 'size' => 30 ), 'arrows_color' => '#00ff00', 'pagination_position' => 'inside', 'pagination_size' => array( 'unit' => 'px', 'size' => 10 ), 'pagination_color' => '#0000ff', 'lightbox_color' => '#000000', 'lightbox_ui_color' => '#ffffff', 'overlay' => 'text', 'overlay_background_color' => 'rgba(0,0,0,0.5)', 'overlay_color' => '#ffffff' ) ),
				)
			),
		),
	),
);
