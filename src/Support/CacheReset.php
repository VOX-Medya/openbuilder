<?php
/**
 * Clears Elementor's rendered-output cache when the renderer changes.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor keeps rendered widget HTML, generated CSS and page asset lists per
 * post. When the premium add-on is switched off and OpenBuilder takes over (or
 * the other way round), those caches still hold the previous plugin's output,
 * so they are cleared once on the next request.
 */
class CacheReset {

	const OPTION = 'openbuilder_clear_cache';

	/**
	 * Hooks into WordPress.
	 */
	public static function register() {
		register_activation_hook( OPENBUILDER_FILE, array( __CLASS__, 'schedule' ) );
		register_deactivation_hook( OPENBUILDER_FILE, array( __CLASS__, 'clear_now' ) );
		add_action( 'activated_plugin', array( __CLASS__, 'on_plugin_change' ), 10, 2 );
		add_action( 'deactivated_plugin', array( __CLASS__, 'on_plugin_change' ), 10, 2 );
		add_action( 'elementor/init', array( __CLASS__, 'maybe_clear' ), 20 );
	}

	/**
	 * Marks the cache for clearing: on every site of the network when the change
	 * is network-wide, otherwise on the current site.
	 *
	 * @param bool $network_wide Whether the plugin change applies to the whole network.
	 */
	public static function schedule( $network_wide = false ) {
		if ( true === $network_wide && is_multisite() ) {
			foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
				switch_to_blog( $site_id );
				update_option( self::OPTION, 1, true );
				restore_current_blog();
			}
			return;
		}

		update_option( self::OPTION, 1, true );
	}

	/**
	 * Schedules a clear when the premium add-on is switched on or off.
	 *
	 * @param string $plugin       Plugin basename.
	 * @param bool   $network_wide Whether the change applies to the whole network.
	 */
	public static function on_plugin_change( $plugin, $network_wide = false ) {
		if ( 'elementor-pro/elementor-pro.php' === $plugin ) {
			self::schedule( true === $network_wide );
		}
	}

	/**
	 * Clears right away when Elementor is loaded, otherwise on the next request.
	 */
	public static function clear_now() {
		if ( did_action( 'elementor/init' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
			delete_option( self::OPTION );
			return;
		}
		self::schedule();
	}

	/**
	 * Clears the cache when scheduled.
	 */
	public static function maybe_clear() {
		if ( get_option( self::OPTION ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			delete_option( self::OPTION );
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}
}
