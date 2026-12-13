<?php
/**
 * Full interactions player.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor's own interactions script plays the base triggers and effects
 * only. When a page has interactions, it is swapped for a player that also
 * handles scroll out, scroll-linked, hover and click triggers, custom
 * keyframes, the extra easings and repeat.
 */
class Interactions {

	const CORE_HANDLE   = 'elementor-interactions';
	const SCRIPT_HANDLE = 'ob-interactions';
	const CONFIG_OBJECT = 'ElementorInteractionsConfig';

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		if ( ! class_exists( '\Elementor\Modules\Interactions\Module' ) ) {
			return;
		}
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_script' ), 20 );
		add_action( 'wp_footer', array( $this, 'swap_script' ), 2 );
	}

	/**
	 * Registers the player with the same libraries as the core script.
	 */
	public function register_script() {
		wp_register_script(
			self::SCRIPT_HANDLE,
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/interactions.js' ),
			array( 'motion-js', 'elementor-interactions-shared-utils' ),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Swaps the core script when it was queued (the page has interactions).
	 */
	public function swap_script() {
		if ( ! wp_script_is( self::CORE_HANDLE, 'enqueued' ) ) {
			return;
		}
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			$this->register_script();
		}
		wp_dequeue_script( self::CORE_HANDLE );
		wp_deregister_script( self::CORE_HANDLE );
		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_localize_script( self::SCRIPT_HANDLE, self::CONFIG_OBJECT, self::config() );
	}

	/**
	 * Presets and breakpoints from Elementor.
	 *
	 * @return array
	 */
	private static function config() {
		$module = \Elementor\Modules\Interactions\Module::instance();
		if ( $module && is_callable( array( $module, 'get_config' ) ) ) {
			return $module->get_config();
		}
		return array(
			'constants'   => class_exists( '\Elementor\Modules\Interactions\Presets' ) ? ( new \Elementor\Modules\Interactions\Presets() )->defaults() : array(),
			'breakpoints' => array(),
		);
	}
}
