<?php
// Gallery widget cases. Creates a few extra images (once) for the galleries.
$ids  = get_option( 'ob_parity_ids', array() );
$imgs = array( $ids['att'] );
require_once ABSPATH . 'wp-admin/includes/image.php';
foreach ( array( 'Gallery one' => array( 300, 600 ), 'Gallery two' => array( 800, 300 ), 'Gallery three' => array( 400, 400 ) ) as $title => $size ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'title' => $title, 'post_status' => 'inherit', 'numberposts' => 1 ) );
	if ( $found ) {
		$imgs[] = $found[0]->ID;
		continue;
	}
	$upload = wp_upload_dir();
	$im     = imagecreatetruecolor( $size[0], $size[1] );
	imagefill( $im, 0, 0, imagecolorallocate( $im, 120, 200, 160 ) );
	$file = $upload['path'] . '/' . sanitize_title( $title ) . '.png';
	imagepng( $im, $file );
	$att = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $title, 'post_excerpt' => $title . ' caption', 'post_content' => $title . ' description', 'post_status' => 'inherit' ), $file );
	wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $file ) );
	update_post_meta( $att, '_wp_attachment_image_alt', $title . ' alt' );
	$imgs[] = $att;
}
$item = function ( $id ) {
	return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) );
};
$single = array_map( $item, $imgs );
return array(
	'gallery-default'  => array( 'elements' => array( ob_c( array( ob_w( 'gallery' ) ) ) ) ),
	'gallery-single'   => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'gallery', array( 'gallery' => $single ) ),
					ob_w( 'gallery', array( 'gallery' => $single, 'gallery_layout' => 'justified', 'ideal_row_height' => array( 'unit' => 'px', 'size' => 150 ), 'link_to' => 'none', 'overlay_title' => 'title', 'overlay_description' => 'caption', 'thumbnail_image_size' => 'thumbnail', 'image_hover_animation' => 'zoom-in', 'content_hover_animation' => 'fade-in' ) ),
					ob_w( 'gallery', array( 'gallery' => $single, 'gallery_layout' => 'masonry', 'columns' => 3, 'columns_mobile' => 1, 'gap' => array( 'unit' => 'px', 'size' => 4 ), 'link_to' => 'custom', 'url' => array( 'url' => 'https://example.com/g', 'is_external' => 'on' ), 'overlay_background' => '', 'lazyload' => '' ) ),
					ob_w( 'gallery', array( 'gallery' => $single, 'aspect_ratio' => '1:1', 'open_lightbox' => 'no', 'overlay_title' => 'alt', 'overlay_description' => 'description', 'thumbnail_image_size' => 'custom', 'thumbnail_image_custom_dimension' => array( 'width' => 120, 'height' => 80 ) ) ),
				)
			),
		),
	),
	'gallery-multiple' => array(
		'elements' => array(
			ob_c(
				array(
					ob_w(
						'gallery',
						array(
							'gallery_type' => 'multiple',
							'galleries'    => array(
								array( '_id' => 'ga', 'gallery_title' => 'First', 'multiple_gallery' => array_slice( $single, 0, 3 ) ),
								array( '_id' => 'gb', 'gallery_title' => 'Second <i>set</i>', 'multiple_gallery' => array_slice( $single, 1, 3 ) ),
								array( '_id' => 'gc', 'gallery_title' => 'Empty', 'multiple_gallery' => array() ),
							),
							'pointer'      => 'underline',
							'animation_line' => 'grow',
							'show_all_galleries_label' => 'Everything',
						)
					),
					ob_w(
						'gallery',
						array(
							'gallery_type'       => 'multiple',
							'galleries'          => array( array( '_id' => 'gd', 'gallery_title' => 'Only', 'multiple_gallery' => array_slice( $single, 0, 2 ) ) ),
							'show_all_galleries' => '',
							'pointer'            => 'none',
						)
					),
				)
			),
		),
	),
	'gallery-style'    => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'gallery', array( 'gallery' => $single, 'image_border_border' => 'solid', 'image_border_color' => '#ff0000', 'image_border_radius' => array( 'unit' => 'px', 'top' => '5', 'right' => '5', 'bottom' => '5', 'left' => '5', 'isLinked' => true ), 'overlay_background_background' => 'classic', 'overlay_background_color' => 'rgba(0,0,0,0.5)', 'overlay_title' => 'title', 'overlay_content_alignment' => 'left', 'overlay_content_vertical_alignment' => 'top', 'overlay_title_color' => '#ffffff', 'galleries_titles_color_normal' => '#333333' ) ),
				)
			),
		),
	),
);
