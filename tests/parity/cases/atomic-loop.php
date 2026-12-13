<?php
// Atomic loop (e-collection-loop). The add-on registers it only with a licence
// that has the feature, so the unlicensed reference renders nothing here; the
// output is checked against the reference element classes by a separate
// harness (see notes).
$s = function ( $value, $type = 'string' ) {
	return array( '$$type' => $type, 'value' => $value );
};
$node = function ( $type, $children = array(), $settings = array(), $id = null ) {
	return array( 'id' => $id ? $id : ob_id(), 'elType' => $type, 'settings' => (object) $settings, 'elements' => $children, 'isInner' => false );
};
$widget = function ( $type, $settings ) {
	return array( 'id' => ob_id(), 'elType' => 'widget', 'widgetType' => $type, 'settings' => (object) $settings, 'elements' => array() );
};
$dyn = function ( $name, $group, $settings = array() ) use ( $s ) {
	$out = array();
	foreach ( $settings as $k => $v ) {
		$out[ $k ] = $s( $v );
	}
	return $s( array( 'name' => $name, 'group' => $group, 'settings' => (object) $out ), 'dynamic' );
};
$query = function ( $values ) use ( $s ) {
	$out = array();
	foreach ( $values as $k => $v ) {
		$out[ $k ] = is_array( $v ) && isset( $v['$$type'] ) ? $v : $s( $v, is_bool( $v ) ? 'boolean' : ( is_int( $v ) ? 'number' : 'string' ) );
	}
	return $s( $out, 'loop-query' );
};
$item = function ( $settings = array(), $label = null ) use ( $node, $widget, $dyn, $s ) {
	$children = array( $widget( 'e-heading', array( 'title' => $dyn( 'post-title', 'post' ) ) ) );
	if ( $label ) {
		$children[] = $widget( 'e-paragraph', array( 'paragraph' => $s( $label, 'escaped-html' ) ) );
	}
	return $node( 'e-collection-loop-item', $children, $settings );
};
$pagination = function () use ( $node, $widget, $s ) {
	return $node(
		'e-pagination',
		array(
			$node( 'e-pagination-prev', array( $widget( 'e-paragraph', array( 'paragraph' => $s( 'Previous', 'escaped-html' ), 'tag' => $s( 'span' ) ) ) ) ),
			$node( 'e-pagination-next', array( $widget( 'e-paragraph', array( 'paragraph' => $s( 'Next', 'escaped-html' ), 'tag' => $s( 'span' ) ) ) ) ),
		)
	);
};
$loop = function ( $settings, $items = null, $extra = array(), $id = null ) use ( $node, $item ) {
	$items = $items ? $items : array( $item() );
	return $node( 'e-collection-loop', array_merge( array( $node( 'e-collection-loop-layout', $items ) ), $extra ), $settings, $id );
};
$raw = function ( $elements, $path = null ) {
	$case = array(
		'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'placeholder' ) ) ) ) ),
		'after'    => function ( $id ) use ( $elements ) {
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
		},
	);
	if ( $path ) {
		$case['path'] = $path;
	}
	return $case;
};

$paged = $loop(
	array(
		'query'      => $query( array( 'template_type' => 'post', 'source' => 'post', 'posts_per_page' => 2, 'orderby' => 'post_title', 'order' => 'asc' ) ),
		'pagination' => $s( true, 'boolean' ),
	),
	null,
	array( $pagination() ),
	'ob1loop'
);
$ajax = $loop(
	array(
		'query'                => $query( array( 'template_type' => 'post', 'source' => 'post', 'posts_per_page' => 1 ) ),
		'pagination'           => $s( true, 'boolean' ),
		'pagination_load_type' => $s( 'ajax' ),
	),
	null,
	array( $pagination() ),
	'ob2loop'
);

return array(
	'atomic-loop-default'    => $raw( array( $loop( array() ) ) ),
	'atomic-loop-paged'      => $raw( array( $paged, $ajax ) ),
	'atomic-loop-paged-2'    => $raw( array( $paged, $ajax ), '/case-atomic-loop-paged-2/?e-page-ob1loop=2&e-page-ob2loop=3' ),
	'atomic-loop-alternates' => $raw(
		array(
			$loop(
				array( 'query' => $query( array( 'template_type' => 'post', 'source' => 'post', 'posts_per_page' => 6 ) ) ),
				array(
					$item(),
					$item(
						array(
							'alternate_repeat_every' => $s( 2, 'number' ),
						),
						'Every second'
					),
					$item(
						array(
							'alternate_repeat_every'    => $s( 1, 'number' ),
							'alternate_apply_once'      => $s( true, 'boolean' ),
							'alternate_static_position' => $s( true, 'boolean' ),
						),
						'Static first'
					),
				)
			),
		)
	),
	'atomic-loop-taxonomy'   => $raw(
		array(
			$loop(
				array( 'query' => $query( array( 'template_type' => 'taxonomy', 'taxonomy_source' => 'category', 'taxonomy_orderby' => 'name', 'taxonomy_order' => 'asc', 'posts_per_page' => 10 ) ) ),
				array( $node( 'e-collection-loop-item', array( $widget( 'e-heading', array( 'title' => $dyn( 'archive-title', 'archive' ) ) ) ) ) )
			),
		)
	),
	'atomic-loop-empty'      => $raw(
		array(
			$loop(
				array(
					'query'       => $query( array( 'template_type' => 'post', 'source' => 'manual' ) ),
					'empty_state' => $s( true, 'boolean' ),
				),
				null,
				array( $node( 'e-collection-loop-empty-state', array( $widget( 'e-heading', array( 'title' => $s( 'No items found', 'escaped-html' ), 'tag' => $s( 'h3' ) ) ) ) ) )
			),
			$loop(
				array(
					'query'      => $query( array( 'template_type' => 'post', 'source' => 'post', 'posts_per_page' => 2 ) ),
					'empty_state' => $s( true, 'boolean' ),
				),
				null,
				array( $node( 'e-collection-loop-empty-state', array( $widget( 'e-heading', array( 'title' => $s( 'No items found', 'escaped-html' ) ) ) ) ) )
			),
		)
	),
	'atomic-loop-avoid'      => $raw(
		array(
			$loop( array( 'query' => $query( array( 'template_type' => 'post', 'source' => 'post', 'posts_per_page' => 1 ) ) ) ),
			$loop( array( 'query' => $query( array( 'template_type' => 'post', 'source' => 'post', 'posts_per_page' => 5, 'avoid_duplicates' => true ) ) ) ),
		)
	),
);
