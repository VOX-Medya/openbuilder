<?php
/**
 * Updates from OpenBuilder's own update server.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Offers new OpenBuilder versions in wp-admin from a JSON file on the update server.
 *
 * The plugin header's `Update URI` points at the server, so WordPress asks this class through the
 * `update_plugins_{hostname}` filter and never offers a WordPress.org plugin with the same slug.
 * The JSON file is described in docs/developers.md ("Updates"). A package is accepted only over
 * HTTPS from the host that served the JSON file, and its SHA-256 is checked before it is installed.
 */
class Updater {

	const SLUG          = 'openbuilder';
	const UPDATE_URI    = 'https://mehmetaksoy.dev/updates/openbuilder/';
	const INFO_URL      = 'https://mehmetaksoy.dev/updates/openbuilder/info.json';
	const CACHE_KEY     = 'openbuilder_update_info';
	const CACHE_TTL     = HOUR_IN_SECONDS;
	const FAILURE_TTL   = 15 * MINUTE_IN_SECONDS;
	const MAX_JSON_SIZE = 262144;

	/**
	 * Hooks into WordPress's plugin updates. Runs even when Elementor is missing or too old, so a
	 * site can still update OpenBuilder.
	 */
	public static function register() {
		// WordPress names the filter after the host in the plugin header's Update URI.
		add_filter( 'update_plugins_' . wp_parse_url( self::UPDATE_URI, PHP_URL_HOST ), array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'details' ), 10, 3 );
		add_filter( 'upgrader_pre_download', array( __CLASS__, 'verify_package' ), 10, 4 );
		// Before core's own update check on the same hook, so it reads fresh information.
		add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ), 5, 0 );
		// "Check again" on the Updates screen deletes this transient: ask the server again too.
		add_action( 'delete_site_transient_update_plugins', array( __CLASS__, 'flush' ), 10, 0 );
	}

	/**
	 * Address of the JSON file. `OPENBUILDER_UPDATE_INFO_URL` in wp-config.php or the
	 * `openbuilder/update/info_url` filter can change it; an empty string switches updates off.
	 *
	 * @return string
	 */
	public static function info_url() {
		$url = defined( 'OPENBUILDER_UPDATE_INFO_URL' ) ? (string) OPENBUILDER_UPDATE_INFO_URL : self::INFO_URL;

		/**
		 * Filters the address of OpenBuilder's update information. Return '' to switch updates off.
		 *
		 * @param string $url HTTPS address of info.json.
		 */
		$url = (string) apply_filters( 'openbuilder/update/info_url', $url );

		return 0 === strpos( $url, 'https://' ) ? $url : '';
	}

	/**
	 * `update_plugins_{hostname}`: the update entry for OpenBuilder, or false.
	 *
	 * @param array|false $update      Update data from an earlier filter.
	 * @param array       $plugin_data Plugin header data.
	 * @param string      $plugin_file Plugin basename.
	 * @return array|false
	 */
	public static function check( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( OPENBUILDER_FILE ) !== $plugin_file ) {
			return $update;
		}
		$info = self::info();
		if ( ! $info ) {
			return $update;
		}

		return array(
			'id'           => isset( $plugin_data['UpdateURI'] ) ? $plugin_data['UpdateURI'] : '',
			'slug'         => self::SLUG,
			'plugin'       => $plugin_file,
			'version'      => $info['version'],
			'new_version'  => $info['version'],
			'url'          => $info['homepage'],
			'package'      => $info['download_url'],
			'requires'     => $info['requires'],
			'tested'       => $info['tested'],
			'requires_php' => $info['requires_php'],
			'icons'        => array(),
			'banners'      => array(),
			'translations' => array(),
		);
	}

	/**
	 * `plugins_api`: the "View details" window for OpenBuilder.
	 *
	 * @param false|object|array $result Result from an earlier filter.
	 * @param string             $action API action.
	 * @param object             $args   Request arguments.
	 * @return false|object|array
	 */
	public static function details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}
		$info = self::info();
		if ( ! $info ) {
			return $result;
		}

		return (object) array(
			'name'          => $info['name'],
			'slug'          => self::SLUG,
			'version'       => $info['version'],
			'author'        => $info['author'],
			'homepage'      => $info['homepage'],
			'requires'      => $info['requires'],
			'tested'        => $info['tested'],
			'requires_php'  => $info['requires_php'],
			'last_updated'  => $info['last_updated'],
			'sections'      => $info['sections'],
			'download_link' => $info['download_url'],
			'external'      => true,
		);
	}

	/**
	 * `upgrader_pre_download`: downloads OpenBuilder's package itself and refuses it when its SHA-256
	 * does not match the one in info.json. A package counts as OpenBuilder's when the upgrade is for
	 * this plugin or the URL lies in the update folder; such a package is never handed to WordPress
	 * unchecked. Other packages are left to WordPress.
	 *
	 * @param bool|string|\WP_Error $reply      Result from an earlier filter.
	 * @param string                $package    Package URL.
	 * @param object|null           $upgrader   Upgrader instance (unused).
	 * @param array                 $hook_extra Upgrade details, with 'plugin' for plugin updates.
	 * @return bool|string|\WP_Error
	 */
	public static function verify_package( $reply, $package, $upgrader = null, $hook_extra = array() ) {
		unset( $upgrader );
		if ( false !== $reply || ! is_string( $package ) ) {
			return $reply;
		}
		$for_us = is_array( $hook_extra ) && isset( $hook_extra['plugin'] ) && plugin_basename( OPENBUILDER_FILE ) === $hook_extra['plugin'];
		if ( ! $for_us && ! self::in_update_folder( $package ) ) {
			return $reply;
		}
		$info = self::info();
		if ( ! $info || $package !== $info['download_url'] ) {
			// The cached answer may be older than the update WordPress offered: ask the server once more.
			self::flush();
			$info = self::info();
		}
		if ( ! $info || $package !== $info['download_url'] ) {
			return new \WP_Error( 'openbuilder_update_unknown_package', __( 'The OpenBuilder update package is not the one the update server lists, so it was not installed.', 'openbuilder' ) );
		}
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$file = download_url( $package, 300 );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		if ( ! hash_equals( $info['sha256'], (string) hash_file( 'sha256', $file ) ) ) {
			wp_delete_file( $file );
			return new \WP_Error( 'openbuilder_update_checksum', __( 'The OpenBuilder update package failed its checksum test and was not installed.', 'openbuilder' ) );
		}

		return $file;
	}

	/**
	 * Whether a URL lies in the update folder, the folder info.json is in.
	 *
	 * @param string      $url      Address.
	 * @param string|null $info_url Address of info.json (default: the configured one).
	 * @return bool
	 */
	private static function in_update_folder( $url, $info_url = null ) {
		$info_url = null === $info_url ? self::info_url() : (string) $info_url;
		if ( '' === $info_url ) {
			return false;
		}
		$folder = untrailingslashit( dirname( (string) wp_parse_url( $info_url, PHP_URL_PATH ) ) ) . '/';
		$path   = (string) wp_parse_url( $url, PHP_URL_PATH );

		return strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( $info_url, PHP_URL_HOST ) )
			&& wp_parse_url( $url, PHP_URL_PORT ) === wp_parse_url( $info_url, PHP_URL_PORT )
			&& 0 === strpos( $path, $folder )
			&& false === strpos( $path, '..' );
	}

	/**
	 * Forgets the cached update information.
	 */
	public static function flush() {
		delete_site_transient( self::CACHE_KEY );
	}

	/**
	 * Valid update information from the server (cached), or null.
	 *
	 * @return array|null
	 */
	public static function info() {
		$cached = get_site_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}

		$info = self::fetch();
		set_site_transient( self::CACHE_KEY, $info ? $info : array(), $info ? self::CACHE_TTL : self::FAILURE_TTL );

		return $info;
	}

	/**
	 * Downloads and validates info.json.
	 *
	 * @return array|null
	 */
	private static function fetch() {
		$url = self::info_url();
		if ( '' === $url ) {
			return null;
		}
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'redirection'         => 0,
				'limit_response_size' => self::MAX_JSON_SIZE,
				'headers'             => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		return is_array( $data ) ? self::validate( $data, $url ) : null;
	}

	/**
	 * Checks and normalises the fields of info.json.
	 *
	 * @param array  $data     Decoded JSON.
	 * @param string $info_url Address the JSON came from.
	 * @return array|null
	 */
	public static function validate( array $data, $info_url ) {
		$string  = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? trim( $data[ $key ] ) : '';
		};
		$version = $string( 'version' );
		if ( ! preg_match( '/^\d+(\.\d+){0,3}(-[0-9A-Za-z.]+)?$/', $version ) ) {
			return null;
		}
		if ( isset( $data['slug'] ) && self::SLUG !== $data['slug'] ) {
			return null;
		}
		// The package must come over HTTPS from the folder info.json is in (same host and port).
		$package = $string( 'download_url' );
		if ( 'https' !== wp_parse_url( $package, PHP_URL_SCHEME ) || ! self::in_update_folder( $package, $info_url ) ) {
			return null;
		}
		$sha256 = strtolower( $string( 'sha256' ) );
		if ( ! preg_match( '/^[0-9a-f]{64}$/', $sha256 ) ) {
			return null;
		}

		$text     = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? sanitize_text_field( (string) $data[ $key ] ) : '';
		};
		$sections = array();
		if ( isset( $data['sections'] ) && is_array( $data['sections'] ) ) {
			foreach ( $data['sections'] as $name => $html ) {
				if ( is_string( $name ) && is_string( $html ) ) {
					$sections[ sanitize_key( $name ) ] = wp_kses_post( $html );
				}
			}
		}
		$homepage = isset( $data['homepage'] ) ? esc_url_raw( (string) $data['homepage'], array( 'https' ) ) : '';

		return array(
			'name'         => '' !== $text( 'name' ) ? $text( 'name' ) : 'OpenBuilder',
			'version'      => $version,
			'download_url' => esc_url_raw( $package, array( 'https' ) ),
			'sha256'       => $sha256,
			'homepage'     => $homepage,
			'author'       => $text( 'author' ),
			'requires'     => $text( 'requires' ),
			'tested'       => $text( 'tested' ),
			'requires_php' => $text( 'requires_php' ),
			'last_updated' => $text( 'last_updated' ),
			'sections'     => $sections,
		);
	}
}
