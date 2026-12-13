<?php
// Woo stream fixtures for real WooCommerce (test tooling, including HPOS).
// Usage: php boot.php woo-fixtures-real.php   (with WooCommerce active)
// Creates products, product categories/tags, WooCommerce pages and one order.
// Idempotent: stores ids in option obwc_ids.

if ( ! function_exists( 'WC' ) ) {
	fwrite( STDERR, "WooCommerce is not active\n" );
	exit( 1 );
}

$ids = get_option( 'obwc_ids', array() );
$att = (int) ( get_option( 'ob_parity_ids' )['att'] ?? 0 );

$ob_term = function ( $name, $tax, $args = array() ) {
	$args = wp_parse_args( $args, array( 'description' => '', 'parent' => 0 ) );
	$t    = term_exists( $name, $tax );
	if ( ! $t ) {
		$t = wp_insert_term( $name, $tax, $args );
	} else {
		$t = wp_update_term( (int) $t['term_id'], $tax, $args );
	}
	if ( is_wp_error( $t ) ) {
		fwrite( STDERR, $t->get_error_message() . "\n" );
		exit( 1 );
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
	$post = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => 'wc-' . $key,
		'post_content' => $content,
	);
	if ( ! empty( $ids[ $key ] ) && get_post( $ids[ $key ] ) ) {
		$post['ID'] = $ids[ $key ];
	}
	$id = wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) {
		fwrite( STDERR, $id->get_error_message() . "\n" );
		exit( 1 );
	}
	$ids[ $key ] = $id;
	return $id;
};
update_option( 'woocommerce_shop_page_id', $ob_page( 'shop', 'Shop', 'Welcome to the shop.' ) );
update_option( 'woocommerce_cart_page_id', $ob_page( 'cart', 'Cart' ) );
update_option( 'woocommerce_checkout_page_id', $ob_page( 'checkout', 'Checkout' ) );
update_option( 'woocommerce_myaccount_page_id', $ob_page( 'myaccount', 'My account' ) );
update_option( 'woocommerce_terms_page_id', $ob_page( 'terms', 'Terms' ) );

// Title, regular price, sale price, SKU, stock status, rating, count, sales, categories, tags.
$products = array(
	'alpha' => array( 'Alpha Shirt', '20', '15', 'AS-1', 'instock', 4, 2, 5, array( $shirts, $tees ), array( $cotton, $summer ) ),
	'beta'  => array( 'Beta Hoodie', '40', '', 'BH-2', 'instock', 3, 1, 2, array( $shirts ), array( $cotton ) ),
	'gamma' => array( 'Gamma Cap', '12', '', '', 'outofstock', 0, 0, 9, array( $acc ), array() ),
	'delta' => array( 'Delta Bag', '30', '', 'DB-4', 'instock', 0, 0, 1, array( $acc ), array() ),
);
$i = 0;
foreach ( $products as $key => $p ) {
	++$i;
	$id      = ! empty( $ids[ $key ] ) && get_post( $ids[ $key ] ) ? (int) $ids[ $key ] : 0;
	$product = 'delta' === $key ? new WC_Product_External( $id ) : new WC_Product_Simple( $id );
	$product->set_name( $p[0] );
	$product->set_slug( sanitize_title( $p[0] ) );
	$product->set_status( 'publish' );
	$product->set_description( $p[0] . ' long description.' );
	$product->set_short_description( $p[0] . ' short description.' );
	$product->set_date_created( '2024-01-0' . $i . ' 10:00:00' );
	$product->set_menu_order( $i );
	$product->set_regular_price( $p[1] );
	$product->set_sale_price( $p[2] );
	$product->set_date_on_sale_from( null );
	$product->set_date_on_sale_to( null );
	$product->set_price( '' !== $p[2] ? $p[2] : $p[1] );
	$product->set_sku( $p[3] );
	$product->set_manage_stock( 'alpha' === $key );
	$product->set_stock_quantity( 'alpha' === $key ? 7 : null );
	$product->set_stock_status( $p[4] );
	$product->set_average_rating( $p[5] );
	$product->set_rating_counts( $p[6] ? array( $p[5] => $p[6] ) : array() );
	$product->set_review_count( $p[6] );
	$product->set_total_sales( $p[7] );
	$product->set_weight( 'alpha' === $key ? '0.5' : '' );
	$product->set_featured( 'alpha' === $key );
	$product->set_category_ids( $p[8] );
	$product->set_tag_ids( $p[9] );
	$product->set_attributes( array() );
	if ( 'alpha' === $key ) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( 0 );
		$attribute->set_name( 'Color' );
		$attribute->set_options( array( 'Blue', 'Red' ) );
		$attribute->set_position( 0 );
		$attribute->set_visible( true );
		$attribute->set_variation( false );
		$product->set_attributes( array( $attribute ) );
	}
	if ( 'delta' === $key ) {
		$product->set_product_url( 'https://example.com/bag' );
		$product->set_button_text( 'Buy bag' );
	}
	if ( $att ) {
		$product->set_image_id( $att );
		$product->set_gallery_image_ids( 'alpha' === $key ? array( $att ) : array() );
	}
	$ids[ $key ] = $product->save();
}

foreach ( array_keys( $products ) as $key ) {
	$product = wc_get_product( $ids[ $key ] );
	$product->set_upsell_ids( 'alpha' === $key ? array( $ids['beta'], $ids['gamma'] ) : array() );
	$product->set_cross_sell_ids( 'alpha' === $key ? array( $ids['gamma'], $ids['delta'] ) : ( 'beta' === $key ? array( $ids['delta'] ) : array() ) );
	$product->save();
}

// Order existence and persistence must use the order data store, including HPOS.
$order = ! empty( $ids['order'] ) ? wc_get_order( $ids['order'] ) : false;
if ( ! $order ) {
	$order = wc_create_order();
	if ( is_wp_error( $order ) ) {
		fwrite( STDERR, $order->get_error_message() . "\n" );
		exit( 1 );
	}
}
$order->set_customer_id( 1 );
$order->set_order_key( 'wc_order_obtest' );
$order->set_date_created( '2024-02-01 12:00:00' );
$order->set_billing_first_name( 'Parity' );
$order->set_billing_last_name( 'Tester' );
$order->set_billing_email( 'buyer@example.test' );
$order->set_billing_country( 'US' );
$order->remove_order_items();
$order->add_product( wc_get_product( $ids['alpha'] ), 2, array( 'subtotal' => 30, 'total' => 30 ) );
$order->add_product( wc_get_product( $ids['beta'] ), 1, array( 'subtotal' => 40, 'total' => 40 ) );
$order->set_discount_total( 0 );
$order->set_discount_tax( 0 );
$order->set_shipping_total( 0 );
$order->set_shipping_tax( 0 );
$order->set_cart_tax( 0 );
$order->set_total( 70 );
$order->set_status( 'completed' );
$ids['order'] = $order->save();

// Completion hooks can reduce stock and increase sales; preserve fixture values.
foreach ( array( 'alpha', 'beta' ) as $key ) {
	$product = wc_get_product( $ids[ $key ] );
	$product->set_total_sales( $products[ $key ][7] );
	if ( 'alpha' === $key ) {
		$product->set_stock_quantity( 7 );
		$product->set_stock_status( 'instock' );
	}
	$product->save();
}

update_option( 'woocommerce_enable_coupons', 'yes' );
update_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );
update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
update_option( 'obwc_ids', $ids );
flush_rewrite_rules( false );
echo 'obwc fixtures: ' . wp_json_encode( $ids ) . "\n";
