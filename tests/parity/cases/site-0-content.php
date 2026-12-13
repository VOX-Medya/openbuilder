<?php
// Site family: content the site cases need (menus, users, posts, comments).
// Runs once with the premium add-on active; ids are kept in `ob_site_ids`.
// Archives page after four posts so their pagination shows.
update_option( 'posts_per_page', 4 );

$GLOBALS['ob_site'] = get_option( 'ob_site_ids' );
if ( is_array( $GLOBALS['ob_site'] ) ) {
	return array();
}

$base = get_option( 'ob_parity_ids' );
$ids  = array();

// Users.
$ids['jane'] = wp_insert_user(
	array(
		'user_login'   => 'jane',
		'user_pass'    => 'jane-pass-123',
		'user_email'   => 'jane@example.com',
		'display_name' => 'Jane Writer',
		'first_name'   => 'Jane',
		'last_name'    => 'Writer',
		'user_url'     => 'https://example.com/jane',
		'description'  => 'Jane writes about local news and travel. She has been with the paper for ten years.',
		'role'         => 'author',
	)
);
wp_update_user( array( 'ID' => 1, 'display_name' => 'Site Admin', 'description' => 'The person who runs this site.' ) );

// Terms.
$travel = wp_insert_term( 'Travel', 'category', array( 'description' => 'Trips and places.' ) );
$ids['travel'] = $travel['term_id'];
$ids['tag_a']  = wp_insert_term( 'Featured', 'post_tag' )['term_id'];
$ids['tag_b']  = wp_insert_term( 'Weekend', 'post_tag' )['term_id'];

// Extra posts.
$titles = array( 'Mountain trip', 'City guide', 'Market day', 'Rainy evening', 'Old bridge', 'Harbour lights' );
$ids['posts'] = array();
foreach ( $titles as $i => $title ) {
	$cats = array( 0 === $i % 2 ? $ids['travel'] : $base['cat'] );
	if ( 3 === $i ) {
		$cats[] = $base['sub'];
	}
	$pid = wp_insert_post(
		array(
			'post_title'    => $title,
			'post_content'  => '<p>' . $title . ' body text. ' . str_repeat( 'Words that make the excerpt long enough to be cut by the widget length setting. ', 3 ) . '</p><p>Second paragraph of ' . strtolower( $title ) . '.</p>',
			'post_excerpt'  => 1 === $i ? 'A hand written excerpt for the city guide.' : '',
			'post_status'   => 'publish',
			'post_author'   => 0 === $i % 3 ? 1 : $ids['jane'],
			'post_category' => $cats,
			'post_date'     => sprintf( '2026-02-%02d 09:%02d:00', 10 + $i, 5 * $i ),
			'tags_input'    => 0 === $i % 2 ? array( 'Featured' ) : array( 'Weekend', 'Featured' ),
		)
	);
	if ( 4 !== $i ) {
		set_post_thumbnail( $pid, $base['att'] );
	}
	$ids['posts'][] = $pid;
}
wp_update_post( array( 'ID' => $base['post1'], 'post_author' => $ids['jane'], 'tags_input' => array( 'Featured' ) ) );

// Comments on the first story.
$c1 = wp_insert_comment( array( 'comment_post_ID' => $base['post1'], 'comment_author' => 'Ali Reader', 'comment_author_email' => 'ali@example.com', 'comment_content' => 'Great story, thanks!', 'comment_date' => '2026-03-03 08:00:00', 'comment_date_gmt' => '2026-03-03 08:00:00', 'comment_approved' => 1 ) );
wp_insert_comment( array( 'comment_post_ID' => $base['post1'], 'comment_author' => 'Jane Writer', 'comment_author_email' => 'jane@example.com', 'user_id' => $ids['jane'], 'comment_parent' => $c1, 'comment_content' => 'Glad you liked it.', 'comment_date' => '2026-03-03 09:00:00', 'comment_date_gmt' => '2026-03-03 09:00:00', 'comment_approved' => 1 ) );
wp_insert_comment( array( 'comment_post_ID' => $base['post1'], 'comment_author' => 'Bora', 'comment_author_email' => 'bora@example.com', 'comment_content' => 'When is the next one?', 'comment_date' => '2026-03-04 10:00:00', 'comment_date_gmt' => '2026-03-04 10:00:00', 'comment_approved' => 1 ) );
wp_update_comment_count( $base['post1'] );

// Menus.
$menu = wp_create_nav_menu( 'Main Menu' );
$ids['menu'] = $menu;
$add = function ( $menu, $args ) {
	return wp_update_nav_menu_item( $menu, 0, $args + array( 'menu-item-status' => 'publish' ) );
};
$home  = $add( $menu, array( 'menu-item-title' => 'Home', 'menu-item-url' => home_url( '/' ), 'menu-item-type' => 'custom' ) );
$about = $add( $menu, array( 'menu-item-object-id' => $base['page1'], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type' ) );
$add( $menu, array( 'menu-item-object-id' => $base['page2'], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-parent-id' => $about ) );
$team = $add( $menu, array( 'menu-item-title' => 'Team', 'menu-item-url' => home_url( '/team/' ), 'menu-item-type' => 'custom', 'menu-item-parent-id' => $about ) );
$add( $menu, array( 'menu-item-title' => 'Leadership', 'menu-item-url' => home_url( '/team/leadership/' ), 'menu-item-type' => 'custom', 'menu-item-parent-id' => $team, 'menu-item-target' => '_blank' ) );
$add( $menu, array( 'menu-item-object-id' => $base['cat'], 'menu-item-object' => 'category', 'menu-item-type' => 'taxonomy' ) );
$add( $menu, array( 'menu-item-title' => 'Active page', 'menu-item-url' => home_url( '/case-nav-menu-default/' ), 'menu-item-type' => 'custom' ) );
$add( $menu, array( 'menu-item-title' => 'Jump', 'menu-item-url' => '#section-two', 'menu-item-type' => 'custom', 'menu-item-classes' => 'my-anchor' ) );

$footer = wp_create_nav_menu( 'Footer Menu' );
$ids['footer_menu'] = $footer;
$add( $footer, array( 'menu-item-title' => 'Privacy', 'menu-item-url' => home_url( '/privacy/' ), 'menu-item-type' => 'custom' ) );
$add( $footer, array( 'menu-item-title' => 'Terms', 'menu-item-url' => home_url( '/terms/' ), 'menu-item-type' => 'custom', 'menu-item-attr-title' => 'Read the terms', 'menu-item-xfn' => 'nofollow' ) );

update_option( 'ob_site_ids', $ids );
$GLOBALS['ob_site'] = $ids;
return array();
