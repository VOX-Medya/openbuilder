<?php
/**
 * WooCommerce widgets, documents, conditions, dynamic tags and site settings.
 * Loaded only when WooCommerce is active.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ob_woo_css = static function ( $file, $responsive = false ) {
	return array(
		'file'       => $file,
		'responsive' => $responsive,
		'deps'       => array( 'elementor-frontend' ),
	);
};

$ob_woo_widgets = array(
	'woocommerce-products'                       => \OpenBuilder\Widgets\Woo\Products::class,
	'wc-products'                                => \OpenBuilder\Widgets\Woo\Products_Deprecated::class,
	'woocommerce-product-add-to-cart'            => \OpenBuilder\Widgets\Woo\Product_Add_To_Cart::class,
	'wc-elements'                                => \OpenBuilder\Widgets\Woo\Elements::class,
	'wc-categories'                              => \OpenBuilder\Widgets\Woo\Categories::class,
	'woocommerce-product-price'                  => \OpenBuilder\Widgets\Woo\Product_Price::class,
	'woocommerce-product-title'                  => \OpenBuilder\Widgets\Woo\Product_Title::class,
	'woocommerce-product-images'                 => \OpenBuilder\Widgets\Woo\Product_Images::class,
	'woocommerce-product-upsell'                 => \OpenBuilder\Widgets\Woo\Product_Upsell::class,
	'woocommerce-product-short-description'      => \OpenBuilder\Widgets\Woo\Product_Short_Description::class,
	'woocommerce-product-meta'                   => \OpenBuilder\Widgets\Woo\Product_Meta::class,
	'woocommerce-product-stock'                  => \OpenBuilder\Widgets\Woo\Product_Stock::class,
	'woocommerce-product-rating'                 => \OpenBuilder\Widgets\Woo\Product_Rating::class,
	'woocommerce-product-data-tabs'              => \OpenBuilder\Widgets\Woo\Product_Data_Tabs::class,
	'woocommerce-product-related'                => \OpenBuilder\Widgets\Woo\Product_Related::class,
	'woocommerce-breadcrumb'                     => \OpenBuilder\Widgets\Woo\Breadcrumb::class,
	'woocommerce-category-image'                 => \OpenBuilder\Widgets\Woo\Category_Image::class,
	'wc-add-to-cart'                             => \OpenBuilder\Widgets\Woo\Add_To_Cart::class,
	'wc-archive-products'                        => \OpenBuilder\Widgets\Woo\Archive_Products::class,
	'woocommerce-archive-products'               => \OpenBuilder\Widgets\Woo\Archive_Products_Deprecated::class,
	'woocommerce-product-additional-information' => \OpenBuilder\Widgets\Woo\Product_Additional_Information::class,
	'woocommerce-menu-cart'                      => \OpenBuilder\Widgets\Woo\Menu_Cart::class,
	'woocommerce-product-content'                => \OpenBuilder\Widgets\Woo\Product_Content::class,
	'woocommerce-archive-description'            => \OpenBuilder\Widgets\Woo\Archive_Description::class,
	'woocommerce-checkout-page'                  => \OpenBuilder\Widgets\Woo\Checkout::class,
	'woocommerce-cart'                           => \OpenBuilder\Widgets\Woo\Cart::class,
	'woocommerce-my-account'                     => \OpenBuilder\Widgets\Woo\My_Account::class,
	'woocommerce-purchase-summary'               => \OpenBuilder\Widgets\Woo\Purchase_Summary::class,
	'woocommerce-notices'                        => \OpenBuilder\Widgets\Woo\Notices::class,
	'wc-single-elements'                         => \OpenBuilder\Widgets\Woo\Single_Elements::class,
);

if ( ! class_exists( 'WooCommerce' ) ) {
	// Not registered, but Pro offers none of these widgets without WooCommerce
	// either, so Elementor's locked placeholders for them are dropped.
	return array( 'withheld' => array_keys( $ob_woo_widgets ) );
}

return array(
	'widgets' => $ob_woo_widgets,
	'styles'  => array(
		'widget-woocommerce-cart'                => $ob_woo_css( 'widget-woocommerce-cart.css', true ),
		'widget-woocommerce-categories'          => $ob_woo_css( 'widget-woocommerce-categories.css' ),
		'widget-woocommerce-checkout-page'       => $ob_woo_css( 'widget-woocommerce-checkout-page.css', true ),
		'widget-woocommerce-menu-cart'           => $ob_woo_css( 'widget-woocommerce-menu-cart.css', true ),
		'widget-woocommerce-my-account'          => $ob_woo_css( 'widget-woocommerce-my-account.css', true ),
		'widget-woocommerce-notices'             => $ob_woo_css( 'widget-woocommerce-notices.css' ),
		'widget-woocommerce-product-add-to-cart' => $ob_woo_css( 'widget-woocommerce-product-add-to-cart.css', true ),
		'widget-woocommerce-product-additional-information' => $ob_woo_css( 'widget-woocommerce-product-additional-information.css' ),
		'widget-woocommerce-product-data-tabs'   => $ob_woo_css( 'widget-woocommerce-product-data-tabs.css' ),
		'widget-woocommerce-product-images'      => $ob_woo_css( 'widget-woocommerce-product-images.css' ),
		'widget-woocommerce-product-meta'        => $ob_woo_css( 'widget-woocommerce-product-meta.css' ),
		'widget-woocommerce-product-price'       => $ob_woo_css( 'widget-woocommerce-product-price.css' ),
		'widget-woocommerce-product-rating'      => $ob_woo_css( 'widget-woocommerce-product-rating.css' ),
		'widget-woocommerce-products'            => $ob_woo_css( 'widget-woocommerce-products.css' ),
		'widget-woocommerce-products-archive'    => $ob_woo_css( 'widget-woocommerce-products-archive.css', true ),
		'widget-woocommerce-purchase-summary'    => $ob_woo_css( 'widget-woocommerce-purchase-summary.css', true ),
	),
	'scripts' => array(
		'ob-woo-menu-cart' => array(
			'file' => 'js/frontend/woo-menu-cart.js',
			'deps' => array( 'openbuilder-frontend', 'jquery' ),
		),
		'ob-woo-pages'     => array(
			'file' => 'js/frontend/woo-pages.js',
			'deps' => array( 'openbuilder-frontend', 'jquery' ),
		),
	),
	'boot'    => array(
		\OpenBuilder\Widgets\Woo\Boot::class,
		\OpenBuilder\Widgets\Woo\Mini_Cart::class,
		\OpenBuilder\Widgets\Woo\Store_Hooks::class,
		\OpenBuilder\Widgets\Woo\Loop_Products::class,
	),
);
