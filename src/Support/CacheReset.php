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
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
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
	 *
	 * WordPress passes the network-wide flag to deactivation callbacks. A network
	 * deactivation turns the plugin off on every site, so every site is cleared
	 * now: the callback is gone afterwards, so nothing could do it later.
	 *
	 * @param bool $network_wide Whether the plugin is deactivated for the whole network.
	 */
	public static function clear_now( $network_wide = false ) {
		self::clear_sites( self::sites_to_clear( true === $network_wide ) );
	}

	/**
	 * Ids of the sites a clear applies to.
	 *
	 * @param bool $network_wide Whether the change applies to the whole network.
	 * @return int[]
	 */
	public static function sites_to_clear( $network_wide ) {
		if ( $network_wide && is_multisite() ) {
			return array_map(
				'intval',
				get_sites(
					array(
						'fields' => 'ids',
						'number' => 0,
					)
				)
			);
		}
		return array( get_current_blog_id() );
	}

	/**
	 * Clears the cache of each given site.
	 *
	 * @param int[] $site_ids Site ids.
	 */
	public static function clear_sites( array $site_ids ) {
		foreach ( $site_ids as $site_id ) {
			$switched = get_current_blog_id() !== (int) $site_id;
			if ( $switched ) {
				switch_to_blog( $site_id );
			}
			self::clear_current_site();
			if ( $switched ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Clears the current site's cache now, or on its next request when Elementor is not loaded.
	 */
	private static function clear_current_site() {
		if ( did_action( 'elementor/init' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			$manager = \Elementor\Plugin::$instance->files_manager;
			// With optimized CSS files Elementor clears once per request; each site needs its own pass.
			\Closure::bind(
				static function ( $manager ) {
					if ( property_exists( $manager, 'has_cleared_cache_this_request' ) ) {
						$manager->has_cleared_cache_this_request = false;
					}
				},
				null,
				$manager
			)( $manager );
			$manager->clear_cache();
			delete_option( self::OPTION );
			return;
		}
		update_option( self::OPTION, 1, true );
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
