<?php
// Woo stream fixtures for the WooCommerce stand-in (test tooling).
// Usage: php boot.php woo-fixtures.php   (with ob-wc-standin active)
// Creates products, product categories/tags, WooCommerce pages and one order.
// Idempotent: stores ids in option obwc_ids.

if ( ! function_exists( 'WC' ) ) {
	fwrite( STDERR, "ob-wc-standin is not active\n" );
	exit( 1 );
}

$ids = get_option( 'obwc_ids', array() );
$att = (int) ( get_option( 'ob_parity_ids' )['att'] ?? 0 );

$ob_term = function ( $name, $tax, $args = array() ) {
	$t = term_exists( $name, $tax );
	if ( ! $t ) {
		$t = wp_insert_term( $name, $tax, $args );
	}
	return (int) $t['term_id'];
};

$shirts = $ob_term( 'Shirts', 'product_cat', array( 'description' => 'All our shirts.' ) );
$tees   = $ob_term( 'Tees', 'product_cat', array( 'parent' => $shirts, 'description' => 'Short sleeves.' ) );
$acc    = $ob_term( 'Accessories', 'product_cat' );
$empty  = $ob_term( 'Empty Cat', 'product_cat' );
$cotton = $ob_term( 'cotton', 'product_tag' );
$summer = $ob_term( 'summer', 'product_tag' );
if ( $att ) {
	update_term_meta( $shirts, 'thumbnail_id', $att );
	update_term_meta( $acc, 'thumbnail_id', $att );
}

$ob_page = function ( $key, $title, $content = '' ) use ( &$ids ) {
	if ( empty( $ids[ $key ] ) || ! get_post( $ids[ $key ] ) ) {
		$ids[ $key ] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => 'wc-' . $key, 'post_content' => $content ) );
	}
	return $ids[ $key ];
};
update_option( 'woocommerce_shop_page_id', $ob_page( 'shop', 'Shop', 'Welcome to the shop.' ) );
update_option( 'woocommerce_cart_page_id', $ob_page( 'cart', 'Cart' ) );
update_option( 'woocommerce_checkout_page_id', $ob_page( 'checkout', 'Checkout' ) );
update_option( 'woocommerce_myaccount_page_id', $ob_page( 'myaccount', 'My account' ) );
update_option( 'woocommerce_terms_page_id', $ob_page( 'terms', 'Terms' ) );

$products = array(
	'alpha' => array( 'Alpha Shirt', array( '_price' => '15', '_regular_price' => '20', '_sale_price' => '15', '_sku' => 'AS-1', '_stock_status' => 'instock', '_manage_stock' => 'yes', '_stock' => '7', '_wc_average_rating' => '4', '_wc_rating_count' => '2', '_wc_review_count' => '2', '_weight' => '0.5', '_obwc_attributes' => array( 'Color' => 'Blue, Red' ), 'total_sales' => '5', '_featured' => 'yes' ), array( $shirts, $tees ), array( $cotton, $summer ) ),
	'beta'  => array( 'Beta Hoodie', array( '_price' => '40', '_regular_price' => '40', '_sku' => 'BH-2', '_stock_status' => 'instock', '_wc_average_rating' => '3', '_wc_rating_count' => '1', '_wc_review_count' => '1', 'total_sales' => '2' ), array( $shirts ), array( $cotton ) ),
	'gamma' => array( 'Gamma Cap', array( '_price' => '12', '_regular_price' => '12', '_sku' => '', '_stock_status' => 'outofstock', 'total_sales' => '9' ), array( $acc ), array() ),
	'delta' => array( 'Delta Bag', array( '_price' => '30', '_regular_price' => '30', '_sku' => 'DB-4', '_obwc_type' => 'external', '_product_url' => 'https://example.com/bag', '_button_text' => 'Buy bag', 'total_sales' => '1' ), array( $acc ), array() ),
);
$i = 0;
foreach ( $products as $key => $p ) {
	++$i;
	if ( empty( $ids[ $key ] ) || ! get_post( $ids[ $key ] ) ) {
		$ids[ $key ] = wp_insert_post(
			array(
				'post_type'    => 'product',
				'post_status'  => 'publish',
				'post_title'   => $p[0],
				'post_name'    => sanitize_title( $p[0] ),
				'post_content' => $p[0] . ' long description.',
				'post_excerpt' => $p[0] . ' short description.',
				'post_date'    => '2024-01-0' . $i . ' 10:00:00',
				'menu_order'   => $i,
			)
		);
	}
	foreach ( $p[1] as $k => $v ) {
		update_post_meta( $ids[ $key ], $k, $v );
	}
	update_post_meta( $ids[ $key ], '_obwc_description', $p[0] . ' long description.' );
	if ( $att ) {
		update_post_meta( $ids[ $key ], '_thumbnail_id', $att );
	}
	wp_set_object_terms( $ids[ $key ], $p[2], 'product_cat' );
	wp_set_object_terms( $ids[ $key ], $p[3], 'product_tag' );
}
update_post_meta( $ids['alpha'], '_upsell_ids', array( $ids['beta'], $ids['gamma'] ) );
update_post_meta( $ids['alpha'], '_crosssell_ids', array( $ids['gamma'], $ids['delta'] ) );
update_post_meta( $ids['beta'], '_crosssell_ids', array( $ids['delta'] ) );
if ( $att ) {
	update_post_meta( $ids['alpha'], '_product_image_gallery', (string) $att );
}

if ( empty( $ids['order'] ) || ! get_post( $ids['order'] ) ) {
	$ids['order'] = wp_insert_post( array( 'post_type' => 'shop_order', 'post_status' => 'publish', 'post_title' => 'Order', 'post_date' => '2024-02-01 12:00:00' ) );
}
update_post_meta( $ids['order'], '_order_key', 'wc_order_obtest' );
update_post_meta( $ids['order'], '_order_total', '70' );
update_post_meta( $ids['order'], '_obwc_items', array( array( 'name' => 'Alpha Shirt', 'qty' => 2, 'total' => 30 ), array( 'name' => 'Beta Hoodie', 'qty' => 1, 'total' => 40 ) ) );

update_option( 'woocommerce_enable_coupons', 'yes' );
update_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );
update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
update_option( 'obwc_ids', $ids );
flush_rewrite_rules( false );
echo 'obwc fixtures: ' . wp_json_encode( $ids ) . "\n";
