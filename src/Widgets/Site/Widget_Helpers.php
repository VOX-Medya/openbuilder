<?php
/**
 * Helpers shared by the site widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Small helpers for experiments and markup.
 */
trait Widget_Helpers {

	/**
	 * Whether an Elementor experiment is on.
	 *
	 * @param string $feature Feature name.
	 * @return bool
	 */
	protected function is_feature_active( $feature ) {
		return \Elementor\Plugin::$instance->experiments->is_feature_active( $feature );
	}

	/**
	 * Whether optimized markup (no inner widget container) is on.
	 *
	 * @return bool
	 */
	protected function is_optimized_markup() {
		return $this->is_feature_active( 'e_optimized_markup' );
	}
}
