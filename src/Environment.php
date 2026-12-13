<?php
/**
 * Detects what is installed and decides how OpenBuilder runs.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Environment detector.
 *
 * OpenBuilder has three working modes:
 *
 * - "coexist":   the premium add-on is active. The compatibility layer stays off
 *                completely and only OpenBuilder's own screens run.
 * - "migration": the premium add-on is not active but the site holds data saved
 *                with it. The compatibility layer renders that data unchanged.
 * - "clean":     no premium data. The compatibility layer is on and new content
 *                is saved in the same format, so nothing is locked in.
 */
final class Environment {

	const MODE_COEXIST   = 'coexist';
	const MODE_MIGRATION = 'migration';
	const MODE_CLEAN     = 'clean';

	/**
	 * Document types that only exist when the premium add-on (or OpenBuilder) registers them.
	 */
	const PREMIUM_TEMPLATE_TYPES = array(
		'header',
		'footer',
		'single',
		'single-post',
		'single-page',
		'archive',
		'search-results',
		'error-404',
		'section',
		'popup',
		'loop-item',
		'product',
		'product-archive',
		'code_snippet',
	);

	/**
	 * Cached mode.
	 *
	 * @var string|null
	 */
	private static $mode = null;

	/**
	 * Whether Elementor (the free plugin) is loaded.
	 *
	 * @return bool
	 */
	public static function is_elementor_loaded() {
		return defined( 'ELEMENTOR_VERSION' ) && did_action( 'elementor/loaded' );
	}

	/**
	 * Elementor version or an empty string.
	 *
	 * @return string
	 */
	public static function elementor_version() {
		return defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '';
	}

	/**
	 * Whether the premium add-on is loaded in this request.
	 *
	 * The add-on defines this constant in its main file, which WordPress includes
	 * before `plugins_loaded`, so the check is reliable at boot time.
	 *
	 * @return bool
	 */
	public static function is_premium_active() {
		return defined( 'ELEMENTOR_PRO_VERSION' );
	}

	/**
	 * Premium add-on version when active.
	 *
	 * @return string
	 */
	public static function premium_version() {
		return defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : '';
	}

	/**
	 * Whether the premium add-on is installed (active or not).
	 *
	 * @return bool
	 */
	public static function is_premium_installed() {
		return file_exists( WP_PLUGIN_DIR . '/elementor-pro/elementor-pro.php' );
	}

	/**
	 * Whether the database holds content saved with the premium add-on.
	 *
	 * @return bool
	 */
	public static function has_premium_data() {
		$conditions = get_option( 'elementor_pro_theme_builder_conditions' );
		if ( ! empty( $conditions ) ) {
			return true;
		}

		return self::count_premium_templates() > 0;
	}

	/**
	 * Counts templates whose type is one of the premium document types.
	 *
	 * @return int
	 */
	public static function count_premium_templates() {
		global $wpdb;

		$cache_key = 'premium_template_count';
		$count     = wp_cache_get( $cache_key, 'openbuilder' );
		if ( false !== $count ) {
			return (int) $count;
		}

		$placeholders = implode( ',', array_fill( 0, count( self::PREMIUM_TEMPLATE_TYPES ), '%s' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders is a list of %s generated from the constant array's length; the table is $wpdb->postmeta.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_template_type' AND meta_value IN ($placeholders)",
				self::PREMIUM_TEMPLATE_TYPES
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		wp_cache_set( $cache_key, $count, 'openbuilder', MINUTE_IN_SECONDS );

		return $count;
	}

	/**
	 * Current working mode.
	 *
	 * @return string One of the MODE_* constants.
	 */
	public static function mode() {
		if ( null !== self::$mode ) {
			return self::$mode;
		}

		if ( self::is_premium_active() ) {
			self::$mode = self::MODE_COEXIST;
		} elseif ( self::has_premium_data() ) {
			self::$mode = self::MODE_MIGRATION;
		} else {
			self::$mode = self::MODE_CLEAN;
		}

		return self::$mode;
	}

	/**
	 * Whether the compatibility layer should load in this request.
	 *
	 * @return bool
	 */
	public static function compat_enabled() {
		$enabled = ! self::is_premium_active();

		/**
		 * Filters whether OpenBuilder's compatibility layer loads.
		 *
		 * It can never be forced on while the premium add-on is active, because
		 * two plugins registering the same widgets would clash.
		 *
		 * @param bool $enabled Whether the layer loads.
		 */
		$enabled = (bool) apply_filters( 'openbuilder/compat/enabled', $enabled );

		return $enabled && ! self::is_premium_active();
	}

	/**
	 * Resets cached values. Used by tests.
	 */
	public static function reset() {
		self::$mode = null;
		wp_cache_delete( 'premium_template_count', 'openbuilder' );
	}
}
