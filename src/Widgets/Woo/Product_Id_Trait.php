<?php
/**
 * Finds the product a WooCommerce widget or tag shows.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product lookup shared by widgets and dynamic tags.
 */
trait Product_Id_Trait {

	/**
	 * The product to show: the one already set up by a product loop, a
	 * variation being viewed, the given ID or the current post.
	 *
	 * @param int|false $product_id Product ID, or false for the current one.
	 * @return \WC_Product|false
	 */
	public function get_product( $product_id = false ) {
		global $product, $wp_query;

		if ( ! empty( $wp_query->is_loop_product ) && $product instanceof \WC_Product ) {
			return $product;
		}

		if ( 'product_variation' === get_post_type() ) {
			return wc_get_product( get_the_ID() );
		}

		$found = wc_get_product( $product_id );
		if ( ! $found ) {
			$found = wc_get_product();
		}

		if ( $product_id && $found && 'publish' !== $found->get_status() ) {
			return false;
		}

		return $found;
	}
}
