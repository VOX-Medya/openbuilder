<?php
// WooCommerce theme templates: single product document, product archive documents and the store conditions.
$ids = get_option( 'obwc_ids', array() );

// A product of its own for the single product template (so other product cases are not affected).
$tee = get_page_by_path( 'template-tee', OBJECT, 'product' );
if ( ! $tee ) {
	$tee_id = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 'publish', 'post_title' => 'Template Tee', 'post_name' => 'template-tee', 'post_content' => 'Template Tee long description.', 'post_excerpt' => 'Template Tee short description.', 'post_date' => '2024-01-09 10:00:00' ) );
	foreach ( get_post_meta( $ids['alpha'] ) as $k => $v ) {
		if ( 0 !== strpos( $k, '_elementor' ) && '_edit_lock' !== $k ) {
			update_post_meta( $tee_id, $k, maybe_unserialize( $v[0] ) );
		}
	}
	wp_set_object_terms( $tee_id, wp_get_post_terms( $ids['alpha'], 'product_cat', array( 'fields' => 'ids' ) ), 'product_cat' );
	wp_set_object_terms( $tee_id, wp_get_post_terms( $ids['alpha'], 'product_tag', array( 'fields' => 'ids' ) ), 'product_tag' );
} else {
	$tee_id = $tee->ID;
}

$template = function ( $type, $elements, $conditions, $path ) {
	return array(
		'type'     => $type,
		'elements' => array( ob_c( $elements ) ),
		'path'     => $path,
		'after'    => function ( $id ) use ( $conditions ) {
			$parts = array();
			foreach ( $conditions as $c ) {
				$p       = explode( '/', $c );
				$parts[] = array_combine( array_slice( array( 'type', 'name', 'sub_name', 'sub_id' ), 0, count( $p ) ), $p );
			}
			if ( class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' ) ) {
				\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions( $id, $parts );
			}
		},
	);
};

$tag = get_term_by( 'slug', 'cotton', 'product_tag' );

return array(
	'woo-tpl-single'    => $template(
		'product',
		array(
			ob_w( 'woocommerce-breadcrumb' ),
			ob_w( 'woocommerce-product-images' ),
			ob_w( 'woocommerce-product-title', array( '__dynamic__' => array( 'title' => ob_tag( 'woocommerce-product-title-tag' ) ) ) ),
			ob_w( 'woocommerce-product-rating' ),
			ob_w( 'woocommerce-product-price' ),
			ob_w( 'woocommerce-product-short-description' ),
			ob_w( 'woocommerce-product-add-to-cart' ),
			ob_w( 'woocommerce-product-meta' ),
			ob_w( 'woocommerce-product-data-tabs' ),
			ob_w( 'woocommerce-product-upsell' ),
			ob_w( 'woocommerce-product-related' ),
			ob_w( 'woocommerce-notices' ),
		),
		array( 'include/product/product/' . $tee_id ),
		'/product/template-tee/'
	),
	'woo-tpl-search'    => $template(
		'product-archive',
		array( ob_w( 'woocommerce-archive-description' ), ob_w( 'wc-archive-products', array( 'show_result_count' => 'yes' ) ) ),
		array( 'include/product_archive/product_search' ),
		'/?s=shirt&post_type=product'
	),
	'woo-tpl-search-none' => array( 'elements' => array( ob_c( array( ob_w( 'heading', array( 'title' => 'Search placeholder' ) ) ) ) ), 'path' => '/?s=nothingmatches&post_type=product' ),
	'woo-tpl-tag'       => $template(
		'product-archive',
		array( ob_w( 'woocommerce-archive-description' ), ob_w( 'woocommerce-products', array( 'query_post_type' => 'current_query', 'columns' => '3' ) ), ob_w( 'woocommerce-menu-cart' ) ),
		array( 'include/product_archive/product_tag' ),
		'/product-tag/cotton/'
	),
	'woo-tpl-store-header' => $template(
		'header',
		array( ob_w( 'woocommerce-menu-cart' ), ob_w( 'heading', array( 'title' => 'Store header' ) ) ),
		array( 'include/woocommerce', 'exclude/product' ),
		'/product-category/accessories/'
	),
);
