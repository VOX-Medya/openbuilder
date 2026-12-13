<?php
// Loop grid / carousel with the Products and Product taxonomy skins.
$ids   = get_option( 'obwc_ids', array() );
$store = get_option( 'obwc_loop_ids', array() );
$templates = array(
	'product' => array(
		'title'    => 'OB woo loop product',
		'source'   => 'product',
		'elements' => array(
			ob_c(
				array(
					ob_w( 'image', array( '__dynamic__' => array( 'image' => ob_tag( 'woocommerce-product-image-tag' ) ) ) ),
					ob_w( 'heading', array( 'title' => 'Product', '__dynamic__' => array( 'title' => ob_tag( 'woocommerce-product-title-tag' ) ) ) ),
					ob_w( 'woocommerce-product-price' ),
					ob_w( 'woocommerce-product-rating' ),
					ob_w( 'button', array( 'text' => 'Add', '__dynamic__' => array( 'link' => ob_tag( 'woocommerce-add-to-cart' ) ) ) ),
				)
			),
		),
	),
	'tax'     => array(
		'title'    => 'OB woo loop product cat',
		'source'   => 'product_taxonomy',
		'elements' => array(
			ob_c(
				array(
					ob_w( 'heading', array( 'title' => 'Term', '__dynamic__' => array( 'title' => ob_tag( 'archive-title', array() ) ) ) ),
					ob_w( 'image', array( '__dynamic__' => array( 'image' => ob_tag( 'woocommerce-category-image-tag' ) ) ) ),
				)
			),
		),
	),
);
foreach ( $templates as $key => $tpl ) {
	$id = isset( $store[ $key ] ) ? $store[ $key ] : 0;
	if ( ! $id || ! get_post( $id ) ) {
		$doc = \Elementor\Plugin::$instance->documents->create( 'loop-item', array( 'post_title' => $tpl['title'], 'post_status' => 'publish' ), array( '_elementor_source' => $tpl['source'] ) );
		$id  = $doc->get_main_id();
		$store[ $key ] = $id;
		update_option( 'obwc_loop_ids', $store );
	}
	$doc = \Elementor\Plugin::$instance->documents->get( $id, false );
	$doc->save( array( 'elements' => json_decode( wp_json_encode( $tpl['elements'] ), true ), 'settings' => array( 'source' => $tpl['source'] ) ) );
	update_post_meta( $id, '_elementor_source', $tpl['source'] );
}
$page = function ( $elements, $extra = array() ) {
	return array( 'elements' => array( ob_c( $elements ) ) ) + $extra;
};
$acc = get_term_by( 'slug', 'accessories', 'product_cat' );

return array(
	'woo-loop-products'      => $page( array( ob_w( 'loop-grid', array( '_skin' => 'product', 'template_id' => (string) $store['product'], 'posts_per_page' => 4, 'columns' => 2, 'product_query_orderby' => 'title', 'product_query_order' => 'asc' ) ) ) ),
	'woo-loop-products-sale' => $page( array( ob_w( 'loop-grid', array( '_skin' => 'product', 'template_id' => (string) $store['product'], 'product_query_post_type' => 'sale' ) ) ) ),
	'woo-loop-products-ids'  => $page( array( ob_w( 'loop-grid', array( '_skin' => 'product', 'template_id' => (string) $store['product'], 'product_query_post_type' => 'by_id', 'product_query_posts_ids' => array( (string) $ids['beta'], (string) $ids['gamma'] ), 'pagination_type' => 'numbers', 'posts_per_page' => 1 ) ) ) ),
	'woo-loop-products-cat'  => $page( array( ob_w( 'loop-grid', array( '_skin' => 'product', 'template_id' => (string) $store['product'], 'product_query_include' => array( 'terms' ), 'product_query_include_term_ids' => array( (string) $acc->term_taxonomy_id ), 'product_query_orderby' => 'price' ) ) ) ),
	'woo-loop-carousel'      => $page( array( ob_w( 'loop-carousel', array( '_skin' => 'product', 'template_id' => (string) $store['product'], 'posts_per_page' => 3 ) ) ) ),
	'woo-loop-product-cats'  => $page( array( ob_w( 'loop-grid', array( '_skin' => 'product_taxonomy', 'template_id' => (string) $store['tax'] ) ) ) ),
	'woo-loop-product-tags'  => $page( array( ob_w( 'loop-grid', array( '_skin' => 'product_taxonomy', 'template_id' => (string) $store['tax'], 'product_taxonomy_query_post_type' => 'product_tag' ) ) ) ),
);
