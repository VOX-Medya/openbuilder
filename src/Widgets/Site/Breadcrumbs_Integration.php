<?php
/**
 * Registers the breadcrumbs widget when an SEO plugin provides a trail.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The breadcrumbs widget exists only while Yoast SEO is active. Without it
 * the saved widget is not registered and prints nothing, as before. Other
 * SEO plugins can turn it on with the filter below and draw the trail with
 * the `openbuilder/site/breadcrumbs/render` action.
 */
class Breadcrumbs_Integration {

	/**
	 * Hooks in.
	 */
	public function register() {
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	/**
	 * Whether the widget should be available.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		/**
		 * Filters whether the breadcrumbs widget is registered.
		 *
		 * @param bool $enabled True while Yoast SEO is active.
		 */
		return (bool) apply_filters( 'openbuilder/site/breadcrumbs/enabled', function_exists( 'yoast_breadcrumb' ) );
	}

	/**
	 * Registers the widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
	 */
	public function register_widget( $widgets ) {
		if ( self::is_enabled() && ! $widgets->get_widget_types( 'breadcrumbs' ) ) {
			$widgets->register( new Breadcrumbs() );
		}
	}
}
