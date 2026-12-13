<?php
/**
 * Theme compatibility.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives themes what they only load when Elementor Pro is defined.
 *
 * Some themes ship a stylesheet that fixes how Elementor Pro widgets (forms,
 * search) look and enqueue it only when ELEMENTOR_PRO_VERSION exists. This
 * class is only constructed when the premium add-on is not active, and it never
 * defines that constant, so the same styles are asked for through the theme's
 * own API.
 *
 * To support another theme, add an entry to adapters(): a callable that returns
 * whether the theme is active, and one that enqueues what it would load with Pro.
 */
class Theme_Compat {

	/**
	 * Registers the frontend hooks.
	 */
	public function register() {
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 10002 );
	}

	/**
	 * Theme adapters.
	 *
	 * The enqueue hook runs after Woodmart's own wp_enqueue_scripts callback
	 * (priority 10001), which is where it adds this stylesheet when Pro exists.
	 *
	 * @return array[] Each entry has 'active' and 'enqueue' callables.
	 */
	protected function adapters() {
		return array(
			'woodmart' => array(
				'active'  => static function () {
					return function_exists( 'woodmart_force_enqueue_style' );
				},
				'enqueue' => static function () {
					woodmart_force_enqueue_style( 'elementor-pro-base' );
				},
			),
		);
	}

	/**
	 * Runs the adapters of the active theme.
	 */
	public function enqueue() {
		foreach ( $this->adapters() as $adapter ) {
			if ( call_user_func( $adapter['active'] ) ) {
				call_user_func( $adapter['enqueue'] );
			}
		}
	}
}
