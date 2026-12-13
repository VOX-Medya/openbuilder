<?php
// Loop family: taxonomy loops (post_taxonomy skin). Needs loop-0-content.
$ids = get_option( 'ob_loop_ids' );
$tpl = (string) $ids['tpl']['tax'];
$tt  = function ( $term_id ) {
	return (string) get_term( $term_id )->term_taxonomy_id;
};
$one = function ( $settings = array() ) use ( $tpl ) {
	return array( 'elements' => array( ob_c( array( ob_w( 'loop-grid', array( 'template_id' => $tpl, '_skin' => 'post_taxonomy' ) + $settings ) ) ) ) );
};

return array(
	'loop-tax-default'   => $one(),
	'loop-tax-options'   => $one(
		array(
			'columns'                    => '2',
			'posts_per_page'             => 3,
			'post_taxonomy_orderby'      => 'term_id',
			'post_taxonomy_order'        => 'ASC',
			'post_taxonomy_hide_empty'   => 'yes',
			'post_taxonomy_offset'       => 1,
		)
	),
	'loop-tax-tags'      => $one( array( 'post_taxonomy_query_post_type' => 'post_tag' ) ),
	'loop-tax-manual'    => $one(
		array(
			'post_taxonomy_query_filter_by' => 'manual_selection',
			'post_taxonomy_posts_ids'       => array( (string) $ids['a'], (string) $ids['b'] ),
			'post_taxonomy_exclude_ids'     => array( (string) $ids['b'] ),
		)
	),
	'loop-tax-depth'     => $one(
		array(
			'post_taxonomy_hierarchical'         => 'yes',
			'post_taxonomy_child_taxonomy_depth' => '1',
			'posts_per_page'                     => 10,
		)
	),
	'loop-tax-depth-2'   => $one(
		array(
			'post_taxonomy_hierarchical'         => 'yes',
			'post_taxonomy_child_taxonomy_depth' => '2',
			'posts_per_page'                     => 10,
		)
	),
	'loop-tax-avoid'     => array(
		'elements' => array(
			ob_c(
				array(
					ob_w( 'loop-grid', array( 'template_id' => $tpl, '_skin' => 'post_taxonomy', 'posts_per_page' => 2 ) ),
					ob_w( 'loop-grid', array( 'template_id' => $tpl, '_skin' => 'post_taxonomy', 'posts_per_page' => 2, 'post_taxonomy_avoid_duplicates' => 'yes' ) ),
				)
			),
		),
	),
	'loop-tax-none'      => $one(
		array(
			'post_taxonomy_query_filter_by' => 'manual_selection',
			'post_taxonomy_posts_ids'       => array( '999999' ),
		)
	),
	'loop-tax-masonry'   => $one( array( 'masonry' => 'yes', 'columns' => '3', 'column_gap' => array( 'unit' => 'px', 'size' => 5 ) ) ),
);
