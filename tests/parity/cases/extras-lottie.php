<?php
// Lottie widget cases. Creates a JSON attachment (once) for the caption sources.
$ids   = get_option( 'ob_parity_ids', array() );
$found = get_posts( array( 'post_type' => 'attachment', 'title' => 'Lottie sample', 'post_status' => 'inherit', 'numberposts' => 1 ) );
if ( $found ) {
	$json_id = $found[0]->ID;
} else {
	$upload = wp_upload_dir();
	$file   = $upload['path'] . '/lottie-sample.json';
	file_put_contents( $file, '{"v":"5.6.8","fr":30,"ip":0,"op":30,"w":10,"h":10,"layers":[]}' );
	$json_id = wp_insert_attachment( array( 'post_mime_type' => 'application/json', 'post_title' => 'Lottie sample', 'post_excerpt' => 'Lottie sample caption', 'post_status' => 'inherit' ), $file );
}
$json = array( 'id' => $json_id, 'url' => wp_get_attachment_url( $json_id ) );
return array(
	'lottie-default' => array( 'elements' => array( ob_c( array( ob_w( 'lottie' ) ) ) ) ),
	'lottie-media'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'lottie', array( 'source_json' => $json, 'caption_source' => 'title', 'loop' => 'yes', 'number_of_times' => 3, 'trigger' => 'on_hover', 'on_hover_out' => 'reverse', 'hover_area' => 'container', 'renderer' => 'canvas' ) ),
					ob_w( 'lottie', array( 'source_json' => $json, 'caption_source' => 'caption', 'trigger' => 'on_click', 'link_to' => 'custom', 'custom_link' => array( 'url' => 'https://example.com/l', 'is_external' => 'on', 'nofollow' => 'on' ), 'link_timeout' => array( 'unit' => 'px', 'size' => 300 ) ) ),
					ob_w( 'lottie', array( 'source_json' => $json, 'caption_source' => 'custom', 'caption' => 'My <b>caption</b>', 'trigger' => 'bind_to_scroll', 'effects_relative_to' => 'page', 'viewport' => array( 'unit' => '%', 'sizes' => array( 'start' => 10, 'end' => 80 ) ) ) ),
					ob_w( 'lottie', array( 'source_json' => $json, 'caption_source' => 'none', 'caption' => 'hidden', 'trigger' => 'none', 'start_point' => array( 'unit' => '%', 'size' => 20 ), 'end_point' => array( 'unit' => '%', 'size' => 70 ), 'reverse_animation' => 'yes', 'play_speed' => array( 'unit' => 'px', 'size' => 2 ), 'lazyload' => 'yes' ) ),
				)
			),
		),
	),
	'lottie-external' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'lottie', array( 'source' => 'external_url', 'source_external_url' => array( 'url' => 'https://example.com/anim.json' ), 'caption' => 'External caption', 'link_to' => 'custom', 'custom_link' => array( 'url' => '' ) ) ),
					ob_w( 'lottie', array( 'source' => 'external_url', 'source_external_url' => array( 'url' => 'https://example.com/anim.json' ), 'caption_source' => 'caption', 'source_json' => $json ) ),
				)
			),
		),
	),
	'lottie-style'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'lottie', array( 'source_json' => $json, 'caption_source' => 'custom', 'caption' => 'Styled', 'align' => 'left', 'align_mobile' => 'right', 'width' => array( 'unit' => 'px', 'size' => 200 ), 'width_tablet' => array( 'unit' => '%', 'size' => 50 ), 'space' => array( 'unit' => '%', 'size' => 80 ), 'opacity' => array( 'unit' => 'px', 'size' => 0.5 ), 'opacity_hover' => array( 'unit' => 'px', 'size' => 1 ), 'background_hover_transition' => array( 'unit' => 'px', 'size' => 0.6 ), 'css_filters_css_filter' => 'custom', 'css_filters_blur' => array( 'unit' => 'px', 'size' => 2 ), 'caption_align' => 'right', 'text_color' => '#123456', 'caption_typography_typography' => 'custom', 'caption_typography_font_size' => array( 'unit' => 'px', 'size' => 18 ), 'caption_space' => array( 'unit' => 'px', 'size' => 12 ) ) ),
				)
			),
		),
	),
);
