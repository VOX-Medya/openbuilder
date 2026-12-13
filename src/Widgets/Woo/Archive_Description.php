<?php
/**
 * Archive Description widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Archive Description.
 */
class Archive_Description extends Base {

	/**
	 * Saved widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'woocommerce-archive-description';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Archive Description', 'openbuilder' );
	}

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'woocommerce-elements', 'theme-elements-archive' );
	}

	/**
	 * Prints the shop or term description.
	 */
	protected function render() {
		do_action( 'woocommerce_archive_description' );
	}
}
