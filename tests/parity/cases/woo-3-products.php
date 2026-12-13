<?php
// Product grids, categories and the older store widgets.
require_once __DIR__ . '/woo-1-single.php';

$ids = get_option( 'obwc_ids', array() );
$cat = get_term_by( 'slug', 'shirts', 'product_cat' );
$acc = get_term_by( 'slug', 'accessories', 'product_cat' );
$page = function ( $elements, $extra = array() ) {
	return array( 'elements' => array( ob_c( $elements ) ) ) + $extra;
};
$archive = function ( $elements, $condition, $path ) {
	return array(
		'type'     => 'product-archive',
		'elements' => array( ob_c( $elements ) ),
		'path'     => $path,
		'after'    => function ( $id ) use ( $condition ) {
			$p = explode( '/', $condition );
			$c = array_combine( array_slice( array( 'type', 'name', 'sub_name', 'sub_id' ), 0, count( $p ) ), $p );
			if ( class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' ) ) {
				\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->save_conditions( $id, array( $c ) );
			}
		},
	);
};

return array(
	'woo-products'             => $page( array( ob_w( 'woocommerce-products' ) ) ),
	'woo-products-grid'        => $page( array( ob_w( 'woocommerce-products', array( 'columns' => '3', 'columns_tablet' => '2', 'columns_mobile' => '1', 'rows' => '1', 'query_orderby' => 'title', 'query_order' => 'asc', 'column_gap' => array( 'unit' => 'px', 'size' => 10 ), 'row_gap' => array( 'unit' => 'px', 'size' => 30 ), 'align' => 'center', 'image_border_radius' => array( 'unit' => 'px', 'top' => '5', 'right' => '5', 'bottom' => '5', 'left' => '5', 'isLinked' => true ), 'title_color' => '#111111', 'price_color' => '#222222', 'button_text_color' => '#333333', 'automatically_align_buttons' => 'yes' ) ) ) ),
	'woo-products-paginate'    => $page( array( ob_w( 'woocommerce-products', array( 'columns' => '2', 'rows' => '1', 'paginate' => 'yes', 'allow_order' => 'yes', 'show_result_count' => 'yes', 'query_orderby' => 'price', 'query_order' => 'asc' ) ) ) ),
	'woo-products-paginate-2'  => $page( array( ob_w( 'woocommerce-products', array( 'columns' => '2', 'rows' => '1', 'paginate' => 'yes', 'query_orderby' => 'title', 'query_order' => 'asc' ) ) ), array( 'path' => null ) ),
	'woo-products-sale'        => $page( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'sale' ) ) ) ),
	'woo-products-featured'    => $page( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'featured', 'nothing_found_message' => 'Nothing featured' ) ) ) ),
	'woo-products-byid'        => $page( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'by_id', 'query_posts_ids' => array( (string) $ids['gamma'], (string) $ids['beta'] ), 'query_orderby' => 'title', 'query_order' => 'asc' ) ) ) ),
	'woo-products-terms'       => $page( array( ob_w( 'woocommerce-products', array( 'query_include' => array( 'terms' ), 'query_include_term_ids' => array( (string) $acc->term_taxonomy_id ), 'query_orderby' => 'popularity' ) ) ) ),
	'woo-products-exclude'     => $page( array( ob_w( 'woocommerce-products', array( 'query_exclude' => array( 'manual_selection', 'terms' ), 'query_exclude_ids' => array( (string) $ids['alpha'] ), 'query_exclude_term_ids' => array( (string) $acc->term_id ), 'query_orderby' => 'rating' ) ) ) ),
	'woo-products-none'        => $page( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'by_id', 'query_posts_ids' => array( '999999' ), 'nothing_found_message' => 'No products here' ) ) ) ),
	'woo-products-current'     => $page( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'current_query' ) ) ) ),
	'woo-products-related'     => ob_woo_product( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'related_products', 'products_related_title_text' => 'More like this' ) ) ) ),
	'woo-products-upsells'     => ob_woo_product( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'upsells', 'columns' => '2' ) ) ) ),
	'woo-products-cross'       => $page( array( ob_w( 'woocommerce-products', array( 'query_post_type' => 'cross_sells', 'products_cross_sells_title_text' => 'Also buy' ) ) ) ),
	'woo-related'              => ob_woo_product( array( ob_w( 'woocommerce-product-related' ) ) ),
	'woo-related-opts'         => ob_woo_product( array( ob_w( 'woocommerce-product-related', array( 'posts_per_page' => '1', 'columns' => '2', 'orderby' => 'title', 'order' => 'asc', 'show_heading' => '', 'automatically_align_buttons' => 'yes' ) ) ) ),
	'woo-upsell'               => ob_woo_product( array( ob_w( 'woocommerce-product-upsell' ) ) ),
	'woo-upsell-opts'          => ob_woo_product( array( ob_w( 'woocommerce-product-upsell', array( 'columns' => '3', 'orderby' => 'price', 'order' => 'asc', 'heading_color' => '#ff0000', 'heading_text_align' => 'center' ) ) ) ),
	'woo-categories'           => $page( array( ob_w( 'wc-categories' ) ) ),
	'woo-categories-opts'      => $page( array( ob_w( 'wc-categories', array( 'columns' => '2', 'number' => '2', 'hide_empty' => '', 'orderby' => 'slug', 'order' => 'desc', 'title_color' => '#123456', 'count_color' => '#654321', 'image_border_border' => 'solid' ) ) ) ),
	'woo-categories-byid'      => $page( array( ob_w( 'wc-categories', array( 'source' => 'by_id', 'categories' => array( (string) $acc->term_id, (string) $cat->term_id ) ) ) ) ),
	'woo-categories-parent'    => $page( array( ob_w( 'wc-categories', array( 'source' => 'by_parent', 'parent' => (string) $cat->term_id, 'hide_empty' => '' ) ) ) ),
	'woo-products-old'         => $page( array( ob_w( 'wc-products' ) ) ),
	'woo-products-old-opts'    => $page( array( ob_w( 'wc-products', array( 'classic_columns' => '2', 'posts_per_page' => '3', 'filter_by' => 'sale', 'orderby' => 'title', 'order' => 'asc' ) ) ) ),
	'woo-products-old-cat'     => $page( array( ob_w( 'wc-products', array( 'posts_product_cat_ids' => array( (string) $acc->term_id ), 'orderby' => 'price' ) ) ) ),
	'woo-elements-product'     => $page( array( ob_w( 'wc-elements', array( 'element' => 'product_page', 'product_id' => (string) $ids['alpha'] ) ) ) ),
	'woo-elements-cart'        => $page( array( ob_w( 'wc-elements', array( 'element' => 'woocommerce_cart' ) ) ) ),
	'woo-elements-checkout'    => $page( array( ob_w( 'wc-elements', array( 'element' => 'woocommerce_checkout' ) ) ) ),
	'woo-elements-tracking'    => $page( array( ob_w( 'wc-elements', array( 'element' => 'woocommerce_order_tracking' ) ), ob_w( 'wc-elements' ) ) ),
	'woo-single-elements'      => ob_woo_product(
		array(
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_output_product_data_tabs' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_template_single_title' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_template_single_rating' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_template_single_price' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_template_single_excerpt' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_template_single_meta' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_show_product_sale_flash' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_product_additional_information_tab' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'woocommerce_upsell_display' ) ),
			ob_w( 'wc-single-elements', array( 'element' => 'wc_get_stock_html' ) ),
			ob_w( 'wc-single-elements' ),
		)
	),
	'woo-archive-shop'         => $archive( array( ob_w( 'woocommerce-archive-description' ), ob_w( 'wc-archive-products', array( 'paginate' => 'yes', 'allow_order' => 'yes', 'show_result_count' => 'yes' ) ), ob_w( 'woocommerce-breadcrumb' ) ), 'include/product_archive/shop_page', '/wc-shop/' ),
	'woo-archive-cat'          => $archive( array( ob_w( 'woocommerce-archive-description', array( 'text_align' => 'center' ) ), ob_w( 'woocommerce-archive-products', array( 'columns' => '2' ) ), ob_w( 'wc-archive-products' ), ob_w( 'image', array( '__dynamic__' => array( 'image' => ob_tag( 'woocommerce-category-image-tag' ) ) ) ) ), 'include/product_archive/product_cat', '/product-category/shirts/' ),
);
