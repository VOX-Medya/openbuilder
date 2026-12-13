<?php
/**
 * Shared behaviour of OpenBuilder widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Common widget helpers.
 */
trait Widget_Trait {

	/**
	 * Keeps the inner `.elementor-widget-container` unless optimized markup is on,
	 * exactly like the widgets these replace.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}
}
