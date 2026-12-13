<?php
/**
 * Product gallery assets for template previews.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo\Documents;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the store's product gallery scripts and styles.
 */
trait Gallery_Assets {

	/**
	 * Enqueues gallery assets as the store does on product pages.
	 */
	protected function enqueue_gallery_assets() {
		if ( current_theme_supports( 'wc-product-gallery-zoom' ) ) {
			wp_enqueue_script( 'zoom' );
		}
		if ( current_theme_supports( 'wc-product-gallery-slider' ) ) {
			wp_enqueue_script( 'flexslider' );
		}
		if ( current_theme_supports( 'wc-product-gallery-lightbox' ) ) {
			wp_enqueue_script( 'photoswipe-ui-default' );
			wp_enqueue_style( 'photoswipe-default-skin' );
			add_action( 'wp_footer', 'woocommerce_photoswipe' );
		}
		wp_enqueue_script( 'wc-single-product' );
		wp_enqueue_style( 'photoswipe' );
		wp_enqueue_style( 'photoswipe-default-skin' );
		wp_enqueue_style( 'woocommerce_prettyPhoto_css' );
	}
}
