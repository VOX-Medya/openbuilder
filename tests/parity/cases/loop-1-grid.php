<?php
// Loop family: loop grid widget. Needs loop-0-content (run it first).
$ids = get_option( 'ob_loop_ids' );
$tpl = $ids['tpl'];
$tt  = function ( $term_id ) {
	return (string) get_term( $term_id )->term_taxonomy_id;
};
$one = function ( $settings = array(), $container = array() ) {
	return array( 'elements' => array( ob_c( array( ob_w( 'loop-grid', $settings ) ), $container ) ) );
};
$main = (string) $tpl['main'];
$only_loop = array( 'post_query_include' => array( 'terms' ), 'post_query_include_term_ids' => array( $tt( $ids['a'] ), $tt( $ids['b'] ) ) );

return array(
	'loop-grid-empty'          => $one(),
	'loop-grid-default'        => $one( array( 'template_id' => $main ) ),
	'loop-grid-layout'         => $one(
		array(
			'template_id'    => $main,
			'columns'        => '4',
			'columns_tablet' => '3',
			'columns_mobile' => '2',
			'posts_per_page' => 5,
			'column_gap'     => array( 'unit' => 'px', 'size' => 30 ),
			'row_gap'        => array( 'unit' => 'px', 'size' => 12 ),
			'row_gap_mobile' => array( 'unit' => 'em', 'size' => 1 ),
			'equal_height'   => 'yes',
		) + $only_loop
	),
	'loop-grid-masonry'        => $one( array( 'template_id' => $main, 'masonry' => 'yes', 'columns' => '2', 'posts_per_page' => 3 ) ),
	'loop-grid-query'          => $one(
		array(
			'template_id'            => (string) $tpl['plain'],
			'posts_per_page'         => 4,
			'post_query_orderby'     => 'title',
			'post_query_order'       => 'asc',
			'post_query_offset'      => 1,
			'post_query_exclude'     => array( 'terms' ),
			'post_query_exclude_term_ids' => array( $tt( $ids['ac'] ) ),
		) + $only_loop
	),
	'loop-grid-manual'         => $one(
		array(
			'template_id'          => (string) $tpl['plain'],
			'post_query_post_type' => 'by_id',
			'post_query_posts_ids' => array( (string) $ids['posts'][4], (string) $ids['posts'][1] ),
		)
	),
	'loop-grid-alternate'      => $one(
		array(
			'template_id'         => $main,
			'posts_per_page'      => 7,
			'alternate_template'  => 'yes',
			'alternate_templates' => array(
				array( '_id' => 'a1b2c3d', 'template_id' => (string) $tpl['alt'], 'repeat_template' => 3, 'show_once' => '', 'column_span' => '2', 'column_span_mobile' => '1' ),
				array( '_id' => 'e4f5a6b', 'template_id' => (string) $tpl['plain'], 'repeat_template' => 2, 'show_once' => 'yes' ),
			),
		) + $only_loop
	),
	'loop-grid-static'         => $one(
		array(
			'template_id'         => $main,
			'posts_per_page'      => 4,
			'alternate_template'  => 'yes',
			'alternate_templates' => array(
				array( '_id' => 'c7d8e9f', 'template_id' => (string) $tpl['alt'], 'repeat_template' => 2, 'show_once' => '', 'static_position' => 'yes' ),
			),
			'pagination_type'     => 'numbers',
		) + $only_loop
	),
	'loop-grid-numbers'        => $one(
		array(
			'template_id'     => (string) $tpl['plain'],
			'posts_per_page'  => 3,
			'pagination_type' => 'numbers_and_prev_next',
			'pagination_page_limit' => '4',
			'pagination_numbers_shorten' => 'yes',
			'pagination_align' => 'end',
			'pagination_spacing' => array( 'unit' => 'px', 'size' => 6 ),
			'pagination_color' => '#333333',
		) + $only_loop
	),
	'loop-grid-numbers-page2'  => array(
		'elements' => array( ob_c( array( ob_w( 'loop-grid', array( 'template_id' => (string) $tpl['plain'], 'posts_per_page' => 3, 'pagination_type' => 'numbers' ) + $only_loop ) ) ) ),
		'path'     => '/case-loop-grid-numbers-page2/2/',
	),
	'loop-grid-ajax'           => $one(
		array(
			'template_id'          => (string) $tpl['plain'],
			'posts_per_page'       => 3,
			'pagination_type'      => 'prev_next',
			'pagination_load_type' => 'ajax',
			'auto_scroll'          => 'yes',
			'auto_scroll_offset'   => 40,
			'pagination_prev_label' => 'Back',
		) + $only_loop
	),
	'loop-grid-individual'     => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'loop-grid', array( 'template_id' => (string) $tpl['plain'], 'posts_per_page' => 2, 'pagination_type' => 'numbers', 'pagination_individual_handle' => 'yes' ) + $only_loop ),
					ob_w( 'loop-grid', array( 'template_id' => (string) $tpl['alt'], 'posts_per_page' => 4, 'pagination_type' => 'prev_next' ) + $only_loop ),
				)
			),
		),
	),
	'loop-grid-load-more'      => $one(
		array(
			'template_id'            => (string) $tpl['plain'],
			'posts_per_page'         => 4,
			'pagination_type'        => 'load_more_on_click',
			'load_more_button_align' => 'justify',
			'load_more_button_align_tablet' => 'start',
			'text'                   => 'More please',
			'selected_icon'          => array( 'value' => 'fas fa-arrow-down', 'library' => 'fa-solid' ),
			'load_more_no_posts_message_switcher' => 'yes',
			'load_more_no_posts_custom_message' => 'All done',
			'load_more_spacing'      => array( 'unit' => 'px', 'size' => 20 ),
		) + $only_loop
	),
	'loop-grid-infinite'       => $one(
		array(
			'template_id'       => (string) $tpl['plain'],
			'posts_per_page'    => 4,
			'pagination_type'   => 'load_more_infinite_scroll',
			'load_more_spinner' => array( 'value' => 'fas fa-sync', 'library' => 'fa-solid' ),
		) + $only_loop
	),
	'loop-grid-nothing-found'  => $one(
		array(
			'template_id'                    => $main,
			'post_query_include'             => array( 'terms' ),
			'post_query_include_term_ids'    => array( $tt( $ids['empty'] ) ),
			'enable_nothing_found_message'   => 'yes',
			'nothing_found_message_text'     => 'Nothing here',
			'nothing_found_message_html_tag' => 'h4',
			'nothing_found_message_align'    => 'center',
			'nothing_found_message_color'    => '#990000',
			'nothing_found_message_space_from_top' => array( 'unit' => 'px', 'size' => 10 ),
			'nothing_found_message_typography_typography' => 'custom',
			'nothing_found_message_typography_font_size' => array( 'unit' => 'px', 'size' => 18 ),
		)
	),
	'loop-grid-nothing-silent' => $one(
		array(
			'template_id'                 => $main,
			'post_query_include'          => array( 'terms' ),
			'post_query_include_term_ids' => array( $tt( $ids['empty'] ) ),
		)
	),
	'loop-grid-twice'          => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'loop-grid', array( 'template_id' => $main, 'posts_per_page' => 2 ) + $only_loop ),
					ob_w( 'loop-grid', array( 'template_id' => $main, 'posts_per_page' => 2, 'post_query_avoid_duplicates' => 'yes' ) + $only_loop ),
				)
			),
		),
	),
);
