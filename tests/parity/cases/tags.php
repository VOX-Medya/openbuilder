<?php
// Tags family: every remaining dynamic tag, inside ordinary widgets.
// Context (author bio, comments, terms, meta, featured image, block images) is
// added to each case page from its 'after' callback, with the add-on active.
$base = get_option( 'ob_parity_ids' );
$att  = (int) $base['att'];

// Author and image data used by the tags.
update_user_meta( 1, 'description', 'Writes about <b>cities</b> and food.' );
update_user_meta( 1, 'first_name', 'Ada' );
update_user_meta( 1, 'ob_color', 'teal' );
wp_update_user( array( 'ID' => 1, 'user_url' => 'https://example.com/ada' ) );
wp_update_post( array( 'ID' => $att, 'post_title' => 'Parity image', 'post_excerpt' => 'Image caption', 'post_content' => 'Image description' ) );
update_post_meta( $att, '_wp_attachment_image_alt', 'Parity alt' );
$cat  = (int) $base['cat'];
$tag1 = wp_insert_term( 'Tag One', 'post_tag' );
$tag1 = is_wp_error( $tag1 ) ? (int) $tag1->get_error_data() : (int) $tag1['term_id'];
$tag2 = wp_insert_term( 'Tag Two', 'post_tag' );
$tag2 = is_wp_error( $tag2 ) ? (int) $tag2->get_error_data() : (int) $tag2['term_id'];

// A second attachment, attached to the gallery page.
$extra = get_page_by_path( 'ob-tags-attached', OBJECT, 'attachment' );
if ( ! $extra ) {
	$file     = get_attached_file( $att );
	$extra_id = wp_insert_attachment( array( 'post_title' => 'Attached image', 'post_name' => 'ob-tags-attached', 'post_mime_type' => 'image/png', 'guid' => wp_get_attachment_url( $att ), 'post_status' => 'inherit' ), $file );
	wp_update_attachment_metadata( $extra_id, wp_get_attachment_metadata( $att ) );
} else {
	$extra_id = $extra->ID;
}

$context = function ( $id ) use ( $att, $cat, $tag1, $tag2 ) {
	set_post_thumbnail( $id, $att );
	wp_set_object_terms( $id, array( $tag1, $tag2 ), 'post_tag' );
	wp_set_object_terms( $id, array( $cat ), 'category' );
	update_post_meta( $id, 'ob_field', 'Custom <em>value</em>' );
	update_post_meta( $id, 'ob_array', array( 'a', 'b' ) );
	if ( ! get_comments( array( 'post_id' => $id, 'count' => true ) ) ) {
		foreach ( array( 'First', 'Second' ) as $i => $text ) {
			wp_insert_comment( array( 'comment_post_ID' => $id, 'comment_author' => 'Reader', 'comment_author_email' => 'reader@example.com', 'comment_content' => $text, 'comment_date' => '2026-03-0' . ( $i + 1 ) . ' 10:00:00', 'comment_date_gmt' => '2026-03-0' . ( $i + 1 ) . ' 10:00:00', 'comment_approved' => 1 ) );
		}
		wp_update_comment_count( $id );
	}
};

$h = function ( $tag, $settings = array(), $extra = array() ) {
	return ob_w( 'heading', array( 'title' => 'static', '__dynamic__' => array( 'title' => ob_tag( $tag, $settings ) ) ) + $extra );
};
$t = function ( $tag, $settings = array() ) {
	return ob_w( 'text-editor', array( 'editor' => 'static', '__dynamic__' => array( 'editor' => ob_tag( $tag, $settings ) ) ) );
};
$b = function ( $tag, $settings = array() ) {
	return ob_w( 'button', array( 'text' => 'Go', 'link' => array( 'url' => '' ), '__dynamic__' => array( 'link' => ob_tag( $tag, $settings ) ) ) );
};
$i = function ( $tag, $settings = array() ) {
	return ob_w( 'image', array( 'image' => array( 'url' => '', 'id' => '' ), '__dynamic__' => array( 'image' => ob_tag( $tag, $settings ) ) ) );
};

return array(
	'tags-author'   => array(
		'elements' => array(
			ob_c(
				array(
					$h( 'author-info' ),
					$h( 'author-info', array( 'key' => 'url' ) ),
					$h( 'author-info', array( 'key' => 'email' ) ),
					$h( 'author-meta', array( 'key' => 'first_name' ) ),
					$h( 'author-meta', array( 'key' => 'ob_color', 'before' => 'Color: ', 'after' => '!' ) ),
					$h( 'author-meta', array( 'key' => 'user_pass', 'fallback' => 'hidden' ) ),
					$h( 'author-meta', array( 'key' => 'user_email', 'fallback' => 'no mail' ) ),
					$h( 'author-meta', array() ),
					$i( 'author-profile-picture' ),
					$i( 'user-profile-picture' ),
					$h( 'user-info', array( 'type' => 'display_name', 'fallback' => 'Guest' ) ),
					$h( 'user-info', array() ),
					$h( 'archive-meta', array( 'key' => 'x', 'fallback' => 'no archive' ) ),
					$h( 'archive-meta', array() ),
				)
			),
		),
		'after'    => $context,
	),
	'tags-post'     => array(
		'elements' => array(
			ob_c(
				array(
					$h( 'comments-number' ),
					$h( 'comments-number', array( 'link_to' => 'comments_link', 'format_many_comments' => '{number} notes' ) ),
					$h( 'post-terms' ),
					$h( 'post-terms', array( 'taxonomy' => 'category', 'separator' => ' | ' ) ),
					$h( 'post-terms', array( 'taxonomy' => 'post_tag', 'link' => '', 'separator' => ' / ' ) ),
					$h( 'post-terms', array( 'taxonomy' => 'post_format', 'link' => '', 'fallback' => 'no format' ) ),
					$h( 'post-custom-field', array( 'key' => 'ob_field' ) ),
					$h( 'post-custom-field', array( 'custom_key' => 'ob_field', 'before' => '[', 'after' => ']' ) ),
					$h( 'post-custom-field', array( 'key' => 'ob_array', 'fallback' => 'not text' ) ),
					$h( 'post-custom-field', array() ),
					$t( 'featured-image-data' ),
					$t( 'featured-image-data', array( 'attachment_data' => 'alt' ) ),
					$t( 'featured-image-data', array( 'attachment_data' => 'caption' ) ),
					$t( 'featured-image-data', array( 'attachment_data' => 'description' ) ),
					$t( 'featured-image-data', array( 'attachment_data' => 'src' ) ),
					$t( 'featured-image-data', array( 'attachment_data' => 'href' ) ),
				)
			),
		),
		'after'    => $context,
	),
	'tags-no-context' => array(
		'elements' => array(
			ob_c(
				array(
					$h( 'comments-number' ),
					$h( 'post-terms', array( 'fallback' => 'none' ) ),
					$t( 'featured-image-data', array( 'fallback' => 'no image' ) ),
					$b( 'comments-url' ),
				)
			),
		),
	),
	'tags-site'     => array(
		'elements' => array(
			ob_c(
				array(
					$h( 'current-date-time', array( 'date_format' => 'Y', 'time_format' => '' ) ),
					$h( 'current-date-time', array( 'date_format' => 'custom', 'custom_format' => 'Y-m' ) ),
					$h( 'current-date-time', array( 'date_format' => 'default', 'time_format' => '' ) ),
					$h( 'current-date-time', array( 'date_format' => '', 'time_format' => '' , 'fallback' => 'nothing' ) ),
					$h( 'request-arg', array( 'request_type' => 'get', 'param_name' => 'ob', 'fallback' => 'no param' ) ),
					$h( 'request-arg', array( 'request_type' => 'query_var', 'param_name' => 'pagename' ) ),
					$h( 'request-arg', array() ),
					$t( 'shortcode', array( 'shortcode' => '[caption width="100"]<b>Caption</b> text[/caption]' ) ),
					$t( 'shortcode', array( 'shortcode' => '[not_a_shortcode] plain <script>x</script>' ) ),
					$t( 'shortcode', array() ),
				)
			),
		),
	),
	'tags-request'  => array(
		'elements' => array(
			ob_c(
				array(
					$h( 'request-arg', array( 'request_type' => 'get', 'param_name' => 'ob' ) ),
					$h( 'request-arg', array( 'request_type' => 'get', 'param_name' => 'html' ) ),
					$h( 'request-arg', array( 'request_type' => 'post', 'param_name' => 'ob', 'fallback' => 'no post' ) ),
				)
			),
		),
		'path'     => '/case-tags-request/?ob=caf%C3%A9+%26+bar&html=%3Cb%3Ebold%3C%2Fb%3E%22q%22',
	),
	'tags-actions'  => array(
		'elements' => array(
			ob_c(
				array(
					$b( 'comments-url' ),
					$b( 'reload-page' ),
					$b( 'lightbox', array( 'type' => 'image', 'image' => array( 'id' => $att, 'url' => wp_get_attachment_url( $att ) ) ) ),
					$b( 'lightbox', array( 'type' => 'image', 'image' => array( 'id' => '', 'url' => 'https://example.com/x.jpg' ) ) ),
					$b( 'lightbox', array( 'type' => 'video', 'video_url' => 'https://www.youtube.com/watch?v=XHOmBV4js_E' ) ),
					$b( 'lightbox', array( 'type' => 'video', 'video_url' => 'https://vimeo.com/235215203' ) ),
					$b( 'lightbox', array( 'type' => 'video', 'video_url' => 'https://example.com/clip.mp4' ) ),
					$b( 'lightbox', array() ),
					$b( 'off-canvas', array( 'off_canvas' => 'abc1234' ) ),
					$b( 'off-canvas', array( 'off_canvas' => 'abc1234', 'action' => 'toggle' ) ),
					$b( 'off-canvas', array() ),
				)
			),
		),
		'after'    => $context,
	),
	'tags-urls'     => array(
		'elements' => array(
			ob_c(
				array(
					$b( 'internal-url', array( 'type' => 'post', 'post_id' => (string) $base['post1'] ) ),
					$b( 'internal-url', array( 'type' => 'taxonomy', 'taxonomy_id' => (string) $cat ) ),
					$b( 'internal-url', array( 'type' => 'attachment', 'attachment_id' => (string) $att ) ),
					$b( 'internal-url', array( 'type' => 'author', 'author_id' => '1' ) ),
					$b( 'internal-url', array( 'type' => 'post' ) ),
					$b( 'internal-url', array() ),
					$b( 'contact-url', array( 'link_type' => 'email', 'mail_to' => 'hello@example.com', 'mail_subject' => 'Hi there', 'mail_body' => 'Line one & two' ) ),
					$b( 'contact-url', array( 'link_type' => 'email' ) ),
					$b( 'contact-url', array( 'link_type' => 'tel', 'tel_number' => '+90 555 000' ) ),
					$b( 'contact-url', array( 'link_type' => 'sms', 'tel_number' => '+905550001' ) ),
					$b( 'contact-url', array( 'link_type' => 'whatsapp', 'tel_number' => '905550001' ) ),
					$b( 'contact-url', array( 'link_type' => 'messenger', 'username' => 'obpage' ) ),
					$b( 'contact-url', array( 'link_type' => 'viber', 'tel_number' => '+90 555', 'viber_action' => 'add' ) ),
					$b( 'contact-url', array( 'link_type' => 'viber', 'tel_number' => '+90555' ) ),
					$b( 'contact-url', array( 'link_type' => 'waze', 'waze_address' => 'Konya Selcuklu' ) ),
					$b( 'contact-url', array( 'link_type' => 'google_calendar', 'event_title' => 'Launch day', 'event_description' => 'All about it', 'event_location' => 'Konya', 'event_start_date' => '2027-01-05 10:00', 'event_end_date' => '2027-01-05 12:30' ) ),
					$b( 'contact-url', array( 'link_type' => 'google_calendar', 'event_title' => 'All day', 'event_start_date' => '2027-01-05 10:00' ) ),
					$b( 'contact-url', array( 'link_type' => 'outlook_calendar', 'event_title' => 'Launch ~day', 'event_description' => 'A&B', 'event_location' => 'Konya', 'event_start_date' => '2027-01-05 14:00', 'event_end_date' => '2027-01-05 15:00' ) ),
					$b( 'contact-url', array( 'link_type' => 'yahoo_calendar', 'event_title' => 'Launch', 'event_start_date' => '2027-01-05 14:00', 'event_end_date' => '2027-01-06 15:00' ) ),
					$b( 'contact-url', array() ),
				)
			),
		),
	),
	'tags-gallery'  => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'image-gallery', array( 'wp_gallery' => array(), '__dynamic__' => array( 'wp_gallery' => ob_tag( 'post-gallery' ) ) ) ),
					ob_w( 'image-carousel', array( 'carousel' => array(), '__dynamic__' => array( 'carousel' => ob_tag( 'post-gallery' ) ) ) ),
				)
			),
		),
		'after'    => function ( $id ) use ( $att, $extra_id ) {
			global $wpdb;
			$content = '<!-- wp:image {"id":' . $att . '} --><figure class="wp-block-image"><img src="x" class="wp-image-' . $att . '"/></figure><!-- /wp:image -->'
				. '<!-- wp:gallery --><figure class="wp-block-gallery"><!-- wp:image {"id":' . $att . '} --><figure class="wp-block-image"><img src="x"/></figure><!-- /wp:image --></figure><!-- /wp:gallery -->';
			$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
			$wpdb->update( $wpdb->posts, array( 'post_parent' => $id ), array( 'ID' => $extra_id ) );
			clean_post_cache( $id );
			clean_post_cache( $extra_id );
		},
	),
	'tags-fields'   => array(
		'elements' => array(
			ob_c(
				array(
					$h( 'acf-text', array( 'key' => 'field_1:ob_field', 'fallback' => 'acf off' ) ),
					$h( 'acf-number', array( 'key' => 'field_2:ob_num' ) ),
					$b( 'acf-url', array( 'key' => 'field_3:ob_url', 'fallback' => 'https://example.com/fallback' ) ),
					$i( 'acf-image', array( 'key' => 'field_4:ob_img' ) ),
					$h( 'pods-text', array( 'key' => 'page:1:ob_field', 'fallback' => 'pods off' ) ),
					$b( 'Pods-url', array( 'key' => 'page:1:ob_url' ) ),
					$h( 'toolset-text', array( 'key' => 'grp:ob_field', 'fallback' => 'toolset off' ) ),
					$i( 'toolset-image', array( 'key' => 'grp:ob_img' ) ),
				)
			),
		),
	),
);
