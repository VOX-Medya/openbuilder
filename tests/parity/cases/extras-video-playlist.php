<?php
// Video playlist widget cases.
$ids   = get_option( 'ob_parity_ids', array() );
$image = array( 'id' => $ids['att'], 'url' => wp_get_attachment_url( $ids['att'] ) );
$row   = function ( $id, $settings ) {
	return array_merge( array( '_id' => $id ), $settings );
};
return array(
	'video-playlist-default' => array( 'elements' => array( ob_c( array( ob_w( 'video-playlist' ) ) ) ) ),
	'video-playlist-items'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'video-playlist',
						array(
							'playlist_title'     => 'My <i>list</i>',
							'playlist_title_tag' => 'h3',
							'tabs'               => array(
								$row( 'aa11bb2', array( 'type' => 'section', 'title' => 'Part one', 'section_html_tag' => 'h5' ) ),
								$row( 'bb22cc3', array( 'type' => 'youtube', 'title' => 'First', 'youtube_url' => 'https://www.youtube.com/watch?v=abc', 'duration' => '1:00', 'thumbnail' => $image, 'inner_tab_content_1' => '<p>One</p>', 'inner_tab_content_2' => '<p>Two</p>' ) ),
								$row( 'cc33dd4', array( 'type' => 'vimeo', 'title' => 'Second', 'vimeo_url' => 'https://vimeo.com/1', 'video_html_tag' => 'h6', 'inner_tab_content_1' => '', 'inner_tab_content_2' => '<p>Only second</p>' ) ),
								$row( 'dd44ee5', array( 'type' => 'hosted', 'title' => 'Third', 'hosted_url' => array( 'url' => 'https://example.com/v.mp4', 'id' => '' ), 'inner_tab_is_content_visible' => '' ) ),
								$row( 'ee55ff6', array( 'type' => 'hosted', 'title' => 'Fourth', 'is_external_url' => 'yes', 'external_url' => array( 'url' => 'https://example.com/e.mp4' ), 'inner_tab_content_1' => '', 'inner_tab_content_2' => '' ) ),
							),
							'show_image_overlay' => 'yes',
							'image_overlay'      => $image,
							'image_overlay_size' => 'medium',
							'show_play_icon'     => array( 'value' => 'fas fa-play', 'library' => 'fa-solid' ),
							'inner_tab_is_content_collapsible' => 'collapsible',
							'inner_tab_title_1'  => 'About',
							'inner_tab_label_show_more' => 'More',
						)
					),
					ob_w( 'video-playlist', array( 'show_video_count' => '', 'show_duration' => '', 'show_thumbnail' => '', 'autoplay_on_load' => 'yes', 'show_image_overlay' => 'yes', 'image_overlay' => $image, 'tabs_alignment' => 'end', 'lazy_load' => 'yes', 'autoplay_next' => 'yes' ) ),
				)
			),
		),
	),
	'video-playlist-style'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'video-playlist', array( 'layout_height' => array( 'unit' => 'px', 'size' => 500 ), 'layout_height_mobile' => array( 'unit' => 'px', 'size' => 300 ), 'playlist_name_background' => '#222222', 'playlist_name_color' => '#ffffff', 'normal_background' => '#eeeeee', 'normal_color' => '#111111', 'normal_icon_size' => array( 'unit' => 'px', 'size' => 18 ), 'normal_separator_style' => 'dashed', 'active_background' => '#cccccc', 'active_separator_style' => 'dotted', 'section_background' => '#f0f0f0', 'section_border_type' => 'solid', 'inner_tab_border_width' => array( 'unit' => 'px', 'size' => 2 ), 'inner_tab_title_color' => '#ff0000', 'inner_tab_content_color' => '#00ff00' ) ),
				)
			),
		),
	),
);
