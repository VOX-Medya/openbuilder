<?php
// Loop family: taxonomy filter widget and URL filtering. Needs loop-0-content.
$ids = get_option( 'ob_loop_ids' );
$tt  = function ( $term_id ) {
	return (string) get_term( $term_id )->term_taxonomy_id;
};
$grid = function ( $id, $settings = array() ) use ( $ids ) {
	$w       = ob_w( 'loop-grid', $settings + array( 'template_id' => (string) $ids['tpl']['plain'], 'posts_per_page' => 20 ) );
	$w['id'] = $id;
	return $w;
};
$filter = function ( $settings ) {
	return ob_w( 'taxonomy-filter', $settings );
};
$page = function ( $elements, $query = '' ) {
	$case = array( 'elements' => array( ob_c( $elements ) ) );
	if ( $query ) {
		$case['query'] = $query;
	}
	return $case;
};
$cats = array( 'post_query_include' => array( 'terms' ), 'post_query_include_term_ids' => array( $tt( $ids['a'] ), $tt( $ids['b'] ), $tt( $ids['ac'] ) ) );

$cases = array(
	'filter-empty'      => $page( array( $filter( array() ) ) ),
	'filter-no-tax'     => $page( array( $filter( array( 'selected_element' => 'f1a2b3c' ) ), $grid( 'f1a2b3c' ) ) ),
	'filter-default'    => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'category' ) ), $grid( 'f1a2b3c' ) ) ),
	'filter-options'    => $page(
		array(
			$filter(
				array(
					'selected_element'     => 'f1a2b3c',
					'taxonomy'             => 'category',
					'show_empty_items'     => 'yes',
					'show_child_taxonomy'  => 'yes',
					'child_taxonomy_depth' => '2',
					'first_item_title'     => 'Everything',
					'number_of_taxonomies' => 4,
					'direction'            => 'vertical',
					'direction_mobile'     => 'horizontal',
					'item_alignment_horizontal' => 'center',
					'multiple_selection'   => 'yes',
					'logical_combination'  => 'OR',
					'horizontal_scroll'    => 'enable',
					'taxonomy_filter_items_space_between' => array( 'unit' => 'px', 'size' => 12 ),
					'taxonomy_filter_normal_text_color'   => '#111111',
					'taxonomy_filter_active_text_color'   => '#ff0000',
					'taxonomy_filter_padding' => array( 'unit' => 'px', 'top' => '4', 'right' => '8', 'bottom' => '4', 'left' => '8', 'isLinked' => false ),
				)
			),
			$grid( 'f1a2b3c' ),
		)
	),
	'filter-no-first'   => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'post_tag', 'show_first_item' => '' ) ), $grid( 'f1a2b3c' ) ) ),
	'filter-grid-terms' => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'category', 'show_empty_items' => 'yes' ) ), $grid( 'f1a2b3c', $cats ) ) ),
	'filter-grid-excl'  => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'category' ) ), $grid( 'f1a2b3c', array( 'post_query_exclude' => array( 'terms' ), 'post_query_exclude_term_ids' => array( $tt( $ids['b'] ) ) ) ) ) ),
	'filter-active'     => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'category' ) ), $grid( 'f1a2b3c', $cats ) ), 'e-filter-f1a2b3c-category=loop-beta' ),
	'filter-active-or'  => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'category' ) ), $grid( 'f1a2b3c', $cats ) ), 'e-filter-f1a2b3c-category=loop-beta~loop-alpha-child' ),
	'filter-active-and' => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'category' ) ), $grid( 'f1a2b3c', $cats ) ), 'e-filter-f1a2b3c-category=loop-alpha+loop-alpha-child' ),
	'filter-active-parent' => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'category' ) ), $grid( 'f1a2b3c', $cats ) ), 'e-filter-f1a2b3c-category=loop-alpha' ),
	'filter-active-tags' => $page( array( $filter( array( 'selected_element' => 'f1a2b3c', 'taxonomy' => 'post_tag' ) ), $grid( 'f1a2b3c', $cats + array( 'pagination_type' => 'numbers', 'posts_per_page' => 2 ) ) ), 'e-filter-f1a2b3c-post_tag=loop-blue' ),
);

// Cases with a query string: path is set after the page exists.
foreach ( $cases as $slug => $case ) {
	if ( isset( $case['query'] ) ) {
		$cases[ $slug ]['path'] = '/case-' . $slug . '/?' . $case['query'];
	}
}
return $cases;
