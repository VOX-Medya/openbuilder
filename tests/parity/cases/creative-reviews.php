<?php
// Reviews widget cases.
$ids = get_option( 'ob_parity_ids', array() );
$img = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
$slides = array(
	array( '_id' => 'r1', 'content' => 'Loved it', 'image' => $img, 'name' => 'Ann', 'title' => '@ann', 'rating' => 4.5, 'selected_social_icon' => array( 'value' => 'fab fa-facebook', 'library' => 'fa-brands' ), 'link' => array( 'url' => 'https://example.com/r1', 'is_external' => 'on' ) ),
	array( '_id' => 'r2', 'content' => 'Fine', 'image' => array( 'url' => '', 'id' => '' ), 'name' => 'Bob', 'title' => '', 'rating' => 3, 'selected_social_icon' => array( 'value' => '', 'library' => '' ), 'link' => array( 'url' => '' ) ),
	array( '_id' => 'r3', 'content' => '', 'image' => array( 'url' => '', 'id' => '' ), 'name' => '', 'title' => '', 'rating' => '', 'social_icon' => 'fa fa-google-plus', 'link' => array( 'url' => '' ) ),
	array( '_id' => 'r4', 'content' => 'Over five', 'image' => $img, 'name' => 'Cy', 'title' => 'x', 'rating' => 7, 'selected_social_icon' => array( 'value' => 'fas fa-star', 'library' => 'fa-solid' ), 'link' => array( 'url' => '' ) ),
);
return array(
	'reviews-default'  => array( 'elements' => array( ob_c( array( ob_w( 'reviews' ) ) ) ) ),
	'reviews-variants' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'reviews', array( 'slides' => $slides, 'star_style' => 'star_unicode', 'unmarked_star_style' => 'outline', 'lazyload' => 'yes', 'show_separator' => '' ) ),
					ob_w( 'reviews', array( 'slides' => $slides, 'star_style' => 'star_fontawesome', 'unmarked_star_style' => 'outline', 'pagination' => '', 'slides_per_view' => '3', 'slides_per_view_tablet' => '2' ) ),
				)
			),
		),
	),
	'reviews-style'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'reviews', array( 'header_background_color' => '#fafafa', 'content_gap' => array( 'unit' => 'px', 'size' => 12 ), 'separator_color' => '#dddddd', 'separator_size' => array( 'unit' => 'px', 'size' => 2 ), 'name_color' => '#111111', 'title_color' => '#666666', 'content_color' => '#222222', 'image_size' => array( 'unit' => 'px', 'size' => 50 ), 'image_border_radius' => array( 'unit' => '%', 'size' => 50 ), 'icon_color' => 'custom', 'icon_custom_color' => '#ff0000', 'icon_size' => array( 'unit' => 'px', 'size' => 20 ), 'star_size' => array( 'unit' => 'px', 'size' => 18 ), 'star_space' => array( 'unit' => 'px', 'size' => 3 ), 'stars_color' => '#ffcc00', 'stars_unmarked_color' => '#cccccc', 'slide_padding' => array( 'unit' => 'px', 'top' => '10', 'right' => '10', 'bottom' => '10', 'left' => '10', 'isLinked' => true ) ) ),
				)
			),
		),
	),
);
