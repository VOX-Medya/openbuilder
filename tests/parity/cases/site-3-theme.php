<?php
// Site family: theme elements (post info, author box, post navigation,
// post comments, search form, sitemap, breadcrumbs).
$ids   = get_option( 'ob_site_ids' );
$base  = get_option( 'ob_parity_ids' );
$posts = $ids['posts'];

// Comments on "City guide" for the comments widget (added once).
if ( ! get_comments( array( 'post_id' => $posts[1], 'count' => true ) ) ) {
	$c = wp_insert_comment( array( 'comment_post_ID' => $posts[1], 'comment_author' => 'Deniz', 'comment_author_email' => 'deniz@example.com', 'comment_content' => 'Which market did you visit?', 'comment_date' => '2026-02-20 12:00:00', 'comment_date_gmt' => '2026-02-20 12:00:00', 'comment_approved' => 1 ) );
	wp_insert_comment( array( 'comment_post_ID' => $posts[1], 'comment_author' => 'Jane Writer', 'comment_author_email' => 'jane@example.com', 'user_id' => $ids['jane'], 'comment_parent' => $c, 'comment_content' => 'The one by the river.', 'comment_date' => '2026-02-20 13:00:00', 'comment_date_gmt' => '2026-02-20 13:00:00', 'comment_approved' => 1 ) );
	wp_update_comment_count( $posts[1] );
}

$one = function ( $type, $settings = array() ) {
	return array( 'elements' => array( ob_c( array( ob_w( $type, $settings ) ) ) ) );
};
// A single post template shown on one post.
$single = function ( $widgets, $post_id ) {
	return array(
		'type'     => 'single-post',
		'elements' => array( ob_c( $widgets ) ),
		'path'     => wp_make_link_relative( get_permalink( $post_id ) ),
		'after'    => function ( $id ) use ( $post_id ) {
			\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions( $id, array( array( 'type' => 'include', 'name' => 'singular', 'sub_name' => 'post', 'sub_id' => $post_id ) ) );
		},
	);
};
$item = function ( $id, $settings ) {
	return array( '_id' => $id ) + $settings;
};

$info_rich = ob_w(
	'post-info',
	array(
		'view'               => 'traditional',
		'icon_list'          => array(
			$item( 'a1', array( 'type' => 'author', 'show_avatar' => 'yes', 'avatar_size' => array( 'unit' => 'px', 'size' => 30 ), 'text_prefix' => 'By <b>' ) ),
			$item( 'a2', array( 'type' => 'date', 'date_format' => 'custom', 'custom_date_format' => 'Y/m/d', 'link' => '', 'selected_icon' => array( 'value' => 'fas fa-calendar', 'library' => 'fa-solid' ) ) ),
			$item( 'a3', array( 'type' => 'time', 'time_format' => '2', 'show_icon' => 'none' ) ),
			$item( 'a4', array( 'type' => 'comments', 'comments_custom_strings' => 'yes', 'string_no_comments' => 'Be first', 'string_one_comment' => 'One note', 'string_comments' => '%s notes', 'show_icon' => 'custom', 'selected_icon' => array( 'value' => 'far fa-comment', 'library' => 'fa-regular' ) ) ),
			$item( 'a5', array( 'type' => 'terms', 'taxonomy' => array( 'post_tag' ), 'text_prefix' => 'Tags:' ) ),
			$item( 'a6', array( 'type' => 'custom', 'custom_text' => 'Read more', 'custom_url' => array( 'url' => 'https://example.com/more', 'is_external' => 'on', 'nofollow' => 'on' ) ) ),
			$item( 'a7', array( 'type' => 'custom', 'custom_text' => 'Plain note', 'show_icon' => 'default' ) ),
		),
		'space_between'      => array( 'unit' => 'px', 'size' => 12 ),
		'icon_align'         => 'center',
		'divider'            => 'yes',
		'divider_style'      => 'dashed',
		'divider_weight'     => array( 'unit' => 'px', 'size' => 2 ),
		'divider_color'      => '#cccccc',
		'icon_color'         => '#aa0000',
		'icon_size'          => array( 'unit' => 'px', 'size' => 18 ),
		'text_color'         => '#222222',
		'text_indent'        => array( 'unit' => 'px', 'size' => 6 ),
	)
);
$info_terms = ob_w(
	'post-info',
	array(
		'icon_list' => array(
			$item( 'b1', array( 'type' => 'terms', 'taxonomy' => array( 'category' ), 'link' => '' ) ),
			$item( 'b2', array( 'type' => 'author', 'link' => '', 'show_icon' => 'custom', 'selected_icon' => array( 'value' => 'fas fa-user', 'library' => 'fa-solid' ) ) ),
			$item( 'b3', array( 'type' => 'date', 'date_format' => '1' ) ),
			$item( 'b4', array( 'type' => 'comments' ) ),
		),
		'icon_align' => 'right',
	)
);
$author_rich = ob_w(
	'author-box',
	array(
		'link_to'          => 'posts_archive',
		'show_link'        => 'yes',
		'link_text'        => 'More from this writer',
		'author_name_tag'  => 'h3',
		'layout'           => 'above',
		'alignment'        => 'center',
		'image_size'       => array( 'unit' => 'px', 'size' => 80 ),
		'image_border'     => 'yes',
		'image_border_radius' => array( 'unit' => 'px', 'size' => 50 ),
		'name_color'       => '#004488',
		'button_text_color' => '#ffffff',
		'button_background_color' => '#004488',
	)
);
$author_custom = ob_w(
	'author-box',
	array(
		'source'         => 'custom',
		'author_name'    => 'Guest Author',
		'author_bio'     => 'A visiting writer.',
		'author_website' => array( 'url' => 'https://example.com/guest', 'is_external' => 'on' ),
		'show_link'      => 'yes',
		'posts_url'      => array( 'url' => 'https://example.com/guest/posts' ),
		'layout'         => 'right',
	)
);
$author_website = ob_w( 'author-box', array( 'link_to' => 'website', 'show_biography' => '', 'show_avatar' => '' ) );
$nav_term = ob_w(
	'post-navigation',
	array(
		'in_same_term'        => array( 'post' ),
		'post_taxonomy'       => 'category',
		'prev_label'          => 'Older',
		'next_label'          => 'Newer',
		'arrow_previous_icon' => array( 'value' => 'fas fa-arrow-left', 'library' => 'fa-solid' ),
		'arrow_next_icon'     => array( 'value' => 'fas fa-arrow-right', 'library' => 'fa-solid' ),
		'arrow_size'          => array( 'unit' => 'px', 'size' => 20 ),
		'label_color'         => '#555555',
	)
);
$nav_plain = ob_w( 'post-navigation', array( 'show_label' => '', 'show_arrow' => '', 'show_borders' => '' ) );
$nav_labels = ob_w( 'post-navigation', array( 'show_title' => '', 'show_arrow' => 'yes' ) );

$sitemap_items = array(
	array( '_id' => 's1', 'sitemap_type_selector' => 'post_type', 'sitemap_source_post_type' => 'post', 'sitemap_title' => 'Stories', 'sitemap_orderby_post_type' => 'post_title', 'sitemap_order' => 'asc' ),
	array( '_id' => 's2', 'sitemap_type_selector' => 'taxonomy', 'sitemap_source_taxonomy' => 'category', 'sitemap_title' => '', 'sitemap_hierarchical' => 'yes', 'sitemap_hide_empty' => '' ),
	array( '_id' => 's3', 'sitemap_type_selector' => 'taxonomy', 'sitemap_source_taxonomy' => 'post_tag', 'sitemap_title' => 'Tags', 'sitemap_orderby_taxonomy' => 'id', 'sitemap_order' => 'asc' ),
	array( '_id' => 's4', 'sitemap_type_selector' => 'post_type', 'sitemap_source_post_type' => 'page', 'sitemap_title' => '', 'sitemap_hierarchical' => 'yes', 'sitemap_depth' => '1', 'sitemap_orderby_post_type' => 'menu_order', 'sitemap_order' => 'asc' ),
	array( '_id' => 's5', 'sitemap_type_selector' => 'taxonomy', 'sitemap_source_taxonomy' => 'post_format', 'sitemap_title' => 'Formats' ),
);

return array(
	// Single post templates.
	'theme-single-default' => $single( array( ob_w( 'post-info' ), ob_w( 'author-box' ), ob_w( 'post-navigation' ) ), $posts[0] ),
	'theme-single-rich'    => $single( array( $info_rich, $author_rich, ob_w( 'post-comments', array( '_skin' => 'theme_comments' ) ) ), $posts[1] ),
	'theme-single-custom'  => $single( array( $nav_term, $author_custom, ob_w( 'post-comments', array( '_skin' => 'theme_comments', 'source_type' => 'custom', 'source_custom' => (string) $posts[1] ) ) ), $posts[2] ),
	'theme-single-plain'   => $single( array( $info_terms, $nav_plain, $author_website, ob_w( 'post-comments' ) ), $posts[3] ),
	'theme-single-labels'  => $single( array( $nav_labels, ob_w( 'post-info', array( 'view' => 'inline', 'icon_list' => array( $item( 'c1', array( 'type' => 'terms', 'taxonomy' => array( 'category', 'post_tag' ) ) ) ) ) ) ), $posts[5] ),

	// Theme elements on a page.
	'theme-page-info'      => $one( 'post-info' ),
	'theme-page-author'    => $one( 'author-box', array( 'link_to' => 'posts_archive' ) ),
	'theme-page-nav'       => $one( 'post-navigation' ),
	'theme-page-comments'  => $one( 'post-comments', array( '_skin' => 'theme_comments' ) ),

	// Search form.
	'search-classic'       => $one( 'search-form' ),
	'search-classic-text'  => $one(
		'search-form',
		array(
			'placeholder'              => 'Find "stories" & more',
			'button_type'              => 'text',
			'button_text'              => 'Go',
			'input_text_color'         => '#111111',
			'input_background_color'   => '#f5f5f5',
			'input_border_color'       => '#999999',
			'border_width'             => array( 'unit' => 'px', 'size' => 1 ),
			'border_radius'            => array( 'unit' => 'px', 'size' => 4 ),
			'button_background_color'  => '#004488',
			'button_width'             => array( 'unit' => 'px', 'size' => 2 ),
			'size'                     => array( 'unit' => 'px', 'size' => 44 ),
		)
	),
	'search-arrow'         => $one( 'search-form', array( 'icon' => 'arrow' ) ),
	'search-minimal'       => $one( 'search-form', array( 'skin' => 'minimal', 'icon_size_minimal' => array( 'unit' => 'px', 'size' => 18 ) ) ),
	'search-full-screen'   => $one(
		'search-form',
		array(
			'skin'                    => 'full_screen',
			'toggle_align'            => 'right',
			'toggle_size'             => array( 'unit' => 'px', 'size' => 40 ),
			'toggle_color'            => '#ffffff',
			'toggle_background_color' => '#222222',
			'overlay_background_color' => 'rgba(0,0,0,0.8)',
		)
	),

	// Sitemap.
	'sitemap-default'      => $one( 'sitemap' ),
	'sitemap-options'      => $one(
		'sitemap',
		array(
			'sitemap_items'              => $sitemap_items,
			'sitemap_columns'            => '3',
			'sitemap_columns_tablet'     => '2',
			'sitemap_title_tag'          => 'h4',
			'sitemap_add_nofollow'       => 'yes',
			'sitemap_exclude'            => array( 'manual_selection' ),
			'sitemap_exclude_ids'        => array( (string) $posts[2], (string) $posts[4] ),
			'sitemap_password_protected' => 'yes',
			'sitemap_list_indent'        => array( 'unit' => 'px', 'size' => 15 ),
			'sitemap_title_color'        => '#333333',
			'sitemap_bullet_color'       => '#ff0000',
			'sitemap_list_item_bullet_style' => 'square',
		)
	),

	// Breadcrumbs: without Yoast SEO the widget is not registered and the
	// saved widget prints nothing.
	'breadcrumbs-no-yoast' => array( 'elements' => array( ob_c( array( ob_w( 'breadcrumbs', array( 'html_tag' => 'nav', 'align' => 'center' ) ), ob_w( 'heading', array( 'title' => 'After breadcrumbs' ) ) ) ) ) ),
);
