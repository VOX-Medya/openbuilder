<?php
// Loop family: a search submitted from the search widget (narrowed by its query).
// Needs loop-8-search (the widget's page must exist).
$default = get_page_by_path( 'case-search-default' );
$live    = get_page_by_path( 'case-search-live' );
if ( ! $default || ! $live ) {
	return array();
}

return array(
	'search-results-any'   => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Search page' ) ) ) ) ),
		'path'     => '/?s=loop+post&e_search_props=s3arch1-' . $default->ID,
	),
	'search-results-posts' => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Search page' ) ) ) ) ),
		'path'     => '/?s=loop&e_search_props=s3arch2-' . $live->ID,
	),
	'search-results-bad'   => array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Search page' ) ) ) ) ),
		'path'     => '/?s=loop&e_search_props=zzzzzzz-' . $live->ID,
	),
);
