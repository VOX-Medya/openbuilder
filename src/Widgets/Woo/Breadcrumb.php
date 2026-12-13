<?php
/**
 * WooCommerce Breadcrumbs widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce Breadcrumbs.
 */
class Breadcrumb extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-breadcrumb';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'WooCommerce Breadcrumbs', 'openbuilder' );
	}

	/**
	 * Prints the store breadcrumbs.
	 */
	protected function render() {
		woocommerce_breadcrumb();
	}
}
