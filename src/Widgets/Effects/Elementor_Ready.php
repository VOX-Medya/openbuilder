<?php
/**
 * Runs feature setup once Elementor has initialised.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Element hooks added at `elementor/init` run after Elementor's own modules,
 * which keeps control order (and so saved data order) the same as before.
 */
final class Elementor_Ready {

	/**
	 * Calls back now if Elementor is ready, otherwise on `elementor/init`.
	 *
	 * @param callable $callback Callback.
	 */
	public static function run( callable $callback ) {
		if ( did_action( 'elementor/init' ) ) {
			call_user_func( $callback );
			return;
		}
		add_action( 'elementor/init', $callback );
	}
}
