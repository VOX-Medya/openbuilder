<?php
/**
 * Shared bits of every WooCommerce widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Woo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Categories, group and wrapper markup of the WooCommerce widgets.
 */
trait Widget_Common {

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'woocommerce-elements' );
	}

	/**
	 * Widget group.
	 *
	 * @return string
	 */
	public function get_group_name() {
		return 'woocommerce';
	}

	/**
	 * Icon in the panel.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-woocommerce';
	}

	/**
	 * Most of these widgets drop the inner wrapper with optimized markup.
	 * Widgets that always keep it set `$keeps_inner_wrapper`.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		if ( ! empty( $this->keeps_inner_wrapper ) ) {
			return true;
		}
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Server rendering only.
	 */
	protected function content_template() {}

	/**
	 * Nothing for the plain text export.
	 */
	public function render_plain_content() {}
}
