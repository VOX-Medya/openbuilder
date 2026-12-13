<?php
// Facebook widget cases.
return array(
	'social-default' => array(
		'elements' => array( ob_c( array( ob_w( 'facebook-button' ), ob_w( 'facebook-comments' ), ob_w( 'facebook-embed' ), ob_w( 'facebook-page' ) ) ) ),
	),
	'social-options' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'facebook-button', array( 'type' => 'recommend', 'layout' => 'box_count', 'size' => 'large', 'color_scheme' => 'dark', 'show_share' => 'yes', 'show_faces' => 'yes', 'url_type' => 'custom', 'url' => 'https://example.com/like' ) ),
					ob_w( 'facebook-button', array( 'url_type' => 'current_page', 'url_format' => 'pretty' ) ),
					ob_w( 'facebook-button', array( 'url_type' => 'custom', 'url' => 'not a url' ) ),
					ob_w( 'facebook-comments', array( 'comments_number' => 5, 'order_by' => 'reverse_time', 'url_type' => 'custom', 'url' => 'https://example.com/c' ) ),
					ob_w( 'facebook-comments', array( 'url_type' => 'current_page', 'url_format' => 'pretty' ) ),
					ob_w( 'facebook-comments', array( 'url_type' => 'custom', 'url' => '' ) ),
					ob_w( 'facebook-embed', array( 'type' => 'video', 'show_text' => 'yes', 'video_allowfullscreen' => 'yes', 'video_autoplay' => 'yes', 'video_show_captions' => 'yes' ) ),
					ob_w( 'facebook-embed', array( 'type' => 'comment', 'include_parent' => 'yes' ) ),
					ob_w( 'facebook-embed', array( 'type' => 'post', 'post_url' => '' ) ),
					ob_w( 'facebook-page', array( 'tabs' => array( 'timeline', 'events', 'messages' ), 'small_header' => 'yes', 'show_cover' => '', 'show_facepile' => '', 'show_cta' => '', 'height' => array( 'unit' => 'px', 'size' => 300 ) ) ),
					ob_w( 'facebook-page', array( 'url' => '' ) ),
				)
			),
		),
	),
);
