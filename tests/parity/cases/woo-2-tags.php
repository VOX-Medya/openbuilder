<?php
// WooCommerce dynamic tags inside free widgets on a product post.
require_once __DIR__ . '/woo-1-single.php';

$h = function ( $tag, $settings = array() ) {
	return ob_w( 'heading', array( '__dynamic__' => array( 'title' => ob_tag( $tag, $settings ) ) ) );
};
$ids = get_option( 'obwc_ids', array() );

return array(
	'woo-tags-text'  => ob_woo_product(
		array(
			$h( 'woocommerce-product-title-tag' ),
			$h( 'woocommerce-product-title-tag', array( 'product_id' => $ids['beta'] ) ),
			$h( 'woocommerce-product-price-tag' ),
			$h( 'woocommerce-product-price-tag', array( 'format' => 'original' ) ),
			$h( 'woocommerce-product-price-tag', array( 'format' => 'sale' ) ),
			$h( 'woocommerce-product-rating-tag' ),
			$h( 'woocommerce-product-rating-tag', array( 'field' => 'review_count' ) ),
			$h( 'woocommerce-product-sale-tag' ),
			$h( 'woocommerce-product-sale-tag', array( 'text' => 'Deal' ) ),
			$h( 'woocommerce-product-sku-tag' ),
			$h( 'woocommerce-product-stock-tag' ),
			$h( 'woocommerce-product-stock-tag', array( 'show_text' => '' ) ),
			$h( 'woocommerce-product-terms-tag' ),
			$h( 'woocommerce-product-terms-tag', array( 'taxonomy' => 'product_tag', 'separator' => ' | ', 'before' => 'Tags: ' ) ),
			$h( 'woocommerce-product-short-description-tag' ),
			$h( 'woocommerce-product-content-tag', array( 'product_id' => $ids['gamma'] ) ),
		)
	),
	'woo-tags-media' => ob_woo_product(
		array(
			ob_w( 'image', array( '__dynamic__' => array( 'image' => ob_tag( 'woocommerce-product-image-tag' ) ) ) ),
			ob_w( 'image', array( '__dynamic__' => array( 'image' => ob_tag( 'woocommerce-category-image-tag' ) ) ) ),
			ob_w( 'image-gallery', array( '__dynamic__' => array( 'wp_gallery' => ob_tag( 'woocommerce-product-gallery-tag' ) ) ) ),
			ob_w( 'button', array( 'text' => 'Add', '__dynamic__' => array( 'link' => ob_tag( 'woocommerce-add-to-cart', array( 'quantity' => 2 ) ) ) ) ),
			ob_w( 'button', array( 'text' => 'Add beta', '__dynamic__' => array( 'link' => ob_tag( 'woocommerce-add-to-cart', array( 'product_id' => $ids['beta'] ) ) ) ) ),
		)
	),
);
