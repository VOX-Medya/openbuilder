<?php
// Loop family: content the loop cases need (posts, terms, loop item templates).
// Runs with the premium add-on active. Posts and terms are created once (ids in
// `ob_loop_ids`); the loop item templates are saved again on every run so
// their content can change.
$base = get_option( 'ob_parity_ids' );
$ids  = get_option( 'ob_loop_ids' );

if ( ! is_array( $ids ) ) {
	$ids = array();

	$a       = wp_insert_term( 'Loop Alpha', 'category', array( 'description' => 'Alpha posts.' ) );
	$ids['a'] = $a['term_id'];
	$ac      = wp_insert_term( 'Loop Alpha Child', 'category', array( 'parent' => $ids['a'] ) );
	$ids['ac'] = $ac['term_id'];
	$b       = wp_insert_term( 'Loop Beta', 'category', array( 'description' => 'Beta posts.' ) );
	$ids['b'] = $b['term_id'];
	$ids['empty'] = wp_insert_term( 'Loop Empty', 'category' )['term_id'];
	$ids['t1'] = wp_insert_term( 'Loop Red', 'post_tag' )['term_id'];
	$ids['t2'] = wp_insert_term( 'Loop Blue', 'post_tag' )['term_id'];

	$ids['posts'] = array();
	for ( $i = 1; $i <= 9; $i++ ) {
		$cats = array( 1 === $i % 2 ? $ids['a'] : $ids['b'] );
		if ( 3 === $i || 6 === $i ) {
			$cats[] = $ids['ac'];
		}
		$pid = wp_insert_post(
			array(
				'post_title'    => sprintf( 'Loop post %02d', $i ),
				'post_content'  => '<p>Body of loop post ' . $i . '. ' . str_repeat( 'Some more words for the excerpt. ', 4 ) . '</p>',
				'post_excerpt'  => 2 === $i ? 'Hand written loop excerpt.' : '',
				'post_status'   => 'publish',
				'post_author'   => 1,
				'post_category' => $cats,
				'post_date'     => sprintf( '2026-04-%02d 10:00:00', $i ),
				'tags_input'    => 0 === $i % 3 ? array( 'Loop Red', 'Loop Blue' ) : array( 'Loop Red' ),
			)
		);
		if ( 0 !== $i % 4 ) {
			set_post_thumbnail( $pid, $base['att'] );
		}
		$ids['posts'][] = $pid;
	}

	$ids['tpl'] = array();
	update_option( 'ob_loop_ids', $ids );
}

// Loop item templates: create once, save content on every run.
$GLOBALS['ob_seq'] = 777000;
$templates = array(
	'main' => array(
		'title'    => 'Loop item main',
		'source'   => 'post',
		'elements' => array(
			ob_c(
				array(
					ob_w( 'theme-post-featured-image', array( 'image_size' => 'thumbnail' ) ),
					ob_w( 'theme-post-title', array( 'header_size' => 'h3', 'title_color' => '#223344' ) ),
					ob_w( 'heading', array( 'title' => 'Date', 'header_size' => 'p', '__dynamic__' => array( 'title' => ob_tag( 'post-date', array( 'format' => 'Y-m-d' ) ) ) ) ),
					ob_w( 'theme-post-excerpt', array( 'excerpt_length' => 8 ) ),
				),
				array( 'background_background' => 'classic', 'background_color' => '#f4f4f4', 'padding' => array( 'unit' => 'px', 'top' => '12', 'right' => '12', 'bottom' => '12', 'left' => '12', 'isLinked' => true ) )
			),
		),
		'settings' => array( 'custom_css' => 'selector { border-radius: 4px; }' ),
	),
	'alt' => array(
		'title'    => 'Loop item alternate',
		'source'   => 'post',
		'elements' => array(
			ob_c(
				array(
					ob_w( 'theme-post-title', array( 'header_size' => 'h2', 'title_color' => '#aa0000' ) ),
				),
				array( 'background_background' => 'classic', 'background_color' => '#ffeeee' )
			),
		),
	),
	'plain' => array(
		'title'    => 'Loop item plain',
		'source'   => 'post',
		'elements' => array(
			ob_c( array( ob_w( 'theme-post-title', array() ) ) ),
		),
	),
	'offcanvas' => array(
		'title'    => 'Loop item off-canvas',
		'source'   => 'post',
		'elements' => array(
			ob_c(
				array(
					ob_w( 'theme-post-title', array( 'header_size' => 'h4' ) ),
					ob_w( 'button', array( 'text' => 'Details', '__dynamic__' => array( 'link' => ob_tag( 'off-canvas', array( 'off_canvas' => 'f0ca001', 'action' => 'toggle' ) ) ) ) ),
					array(
						'id'         => 'f0ca001',
						'elType'     => 'widget',
						'widgetType' => 'off-canvas',
						'settings'   => (object) array( 'off_canvas_name' => 'Item details' ),
						'elements'   => array( array( 'id' => 'f0ca002', 'elType' => 'container', 'isInner' => true, 'settings' => (object) array( 'content_width' => 'full' ), 'elements' => array( ob_w( 'theme-post-excerpt', array() ) ) ) ),
					),
				)
			),
		),
	),
	'tax' => array(
		'title'    => 'Loop item taxonomy',
		'source'   => 'post_taxonomy',
		'elements' => array(
			ob_c(
				array(
					ob_w( 'heading', array( 'title' => 'Term', '__dynamic__' => array( 'title' => ob_tag( 'archive-title', array() ) ) ) ),
					ob_w( 'heading', array( 'title' => 'Desc', 'header_size' => 'p', '__dynamic__' => array( 'title' => ob_tag( 'archive-description', array() ) ) ) ),
				),
				array( 'border_border' => 'solid', 'border_width' => array( 'unit' => 'px', 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'isLinked' => true ) )
			),
		),
	),
);

foreach ( $templates as $key => $tpl ) {
	$id = isset( $ids['tpl'][ $key ] ) ? $ids['tpl'][ $key ] : 0;
	if ( ! $id || ! get_post( $id ) ) {
		$doc = \Elementor\Plugin::$instance->documents->create( 'loop-item', array( 'post_title' => $tpl['title'], 'post_status' => 'publish' ), array( '_elementor_source' => $tpl['source'] ) );
		if ( is_wp_error( $doc ) ) {
			fwrite( STDERR, 'loop-item: ' . $doc->get_error_message() . "\n" );
			exit( 1 );
		}
		$id = $doc->get_main_id();
		$ids['tpl'][ $key ] = $id;
		update_option( 'ob_loop_ids', $ids );
	}
	$doc  = \Elementor\Plugin::$instance->documents->get( $id, false );
	$data = array( 'elements' => json_decode( wp_json_encode( $tpl['elements'] ), true ) );
	$data['settings'] = ( isset( $tpl['settings'] ) ? $tpl['settings'] : array() ) + array( 'source' => $tpl['source'] );
	$doc->save( $data );
	update_post_meta( $id, '_elementor_source', $tpl['source'] );
}

return array();
