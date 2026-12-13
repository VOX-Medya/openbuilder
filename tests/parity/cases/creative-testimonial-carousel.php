<?php
// Testimonial carousel widget cases.
$ids = get_option( 'ob_parity_ids', array() );
$img = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ), 'alt' => 'Face' );
$slides = array(
	array( '_id' => 't1', 'content' => 'Great <b>work</b>.', 'image' => $img, 'name' => 'Ann', 'title' => 'CTO' ),
	array( '_id' => 't2', 'content' => '', 'image' => array( 'url' => '', 'id' => '' ), 'name' => 'Bob', 'title' => '' ),
	array( '_id' => 't3', 'content' => 'No name', 'image' => array( 'url' => '', 'id' => '' ), 'name' => '', 'title' => '' ),
);
return array(
	'testimonial-carousel-default' => array( 'elements' => array( ob_c( array( ob_w( 'testimonial-carousel' ) ) ) ) ),
	'testimonial-carousel-layouts' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'testimonial-carousel', array( 'slides' => $slides, 'layout' => 'image_above', 'alignment' => 'left', 'lazyload' => 'yes', 'slides_per_view' => '2', 'pagination' => 'progressbar' ) ),
					ob_w( 'testimonial-carousel', array( 'slides' => $slides, 'skin' => 'bubble', 'layout' => 'image_left', 'show_arrows' => '' ) ),
					ob_w( 'testimonial-carousel', array( 'slides' => $slides, 'layout' => 'image_stacked', 'image_size_size' => 'thumbnail' ) ),
					ob_w( 'testimonial-carousel', array( 'slides' => array( $slides[0] ), 'layout' => 'image_right' ) ),
				)
			),
		),
	),
	'testimonial-carousel-style'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'testimonial-carousel', array( 'skin' => 'bubble', 'background_color' => '#f5f5f5', 'text_padding' => array( 'unit' => 'px', 'size' => 25 ), 'border_radius' => array( 'unit' => 'px', 'size' => 8 ), 'border' => 'yes', 'border_color' => '#cccccc', 'border_width' => array( 'unit' => 'px', 'size' => 2 ), 'content_gap' => array( 'unit' => 'px', 'size' => 15 ), 'content_color' => '#333333', 'name_color' => '#111111', 'title_color' => '#555555', 'image_size' => array( 'unit' => 'px', 'size' => 80 ), 'image_gap' => array( 'unit' => 'px', 'size' => 10 ), 'image_border' => 'yes', 'image_border_color' => '#ff0000', 'image_border_width' => array( 'unit' => 'px', 'size' => 3 ), 'width' => array( 'unit' => '%', 'size' => 80 ), 'width_tablet' => array( 'unit' => '%', 'size' => 100 ) ) ),
				)
			),
		),
	),
);
