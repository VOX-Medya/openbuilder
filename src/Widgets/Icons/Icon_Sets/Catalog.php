<?php
/**
 * The bundled icon sets (Lucide, Tabler, Phosphor) and their variants.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Icons\Icon_Sets;

use OpenBuilder\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the generated metadata in assets/icon-sets/<set>/libraries.php (written by
 * tools/build-icon-sets.mjs) and maps Elementor library names to sets and variants.
 *
 * Each variant is one Elementor icon library named "ob-<variant>", for example
 * "ob-lucide" or "ob-tabler-outline". A saved icon's value is
 * "ob-<variant> obi-<slug>": the library class Elementor's picker writes as the
 * display prefix, then the icon class.
 */
final class Catalog {

	/**
	 * Prefix of Elementor library names.
	 */
	const LIBRARY_PREFIX = 'ob-';

	/**
	 * Prefix of the icon class in a saved value. Kept apart from the library prefix and
	 * from the admin's .ob-icon classes, so neither can be read as an icon name.
	 */
	const ICON_PREFIX = 'obi-';

	/**
	 * Set => module slug that switches it on and off.
	 */
	const SETS = array(
		'lucide'   => 'icons-lucide',
		'tabler'   => 'icons-tabler',
		'phosphor' => 'icons-phosphor',
	);

	/**
	 * Pattern of a set, variant or icon name.
	 */
	const SLUG_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

	/**
	 * Loaded metadata, set => array (empty when the files are missing).
	 *
	 * @var array<string, array>
	 */
	private static $metadata = array();

	/**
	 * Variants of all sets, built on first use.
	 *
	 * @var array<string, array>|null
	 */
	private static $variants = null;

	/**
	 * Generated metadata of one set.
	 *
	 * @param string $set Set name.
	 * @return array Empty when the set is unknown or its files are missing.
	 */
	public static function metadata( $set ) {
		if ( ! isset( self::SETS[ $set ] ) ) {
			return array();
		}
		if ( ! array_key_exists( $set, self::$metadata ) ) {
			$file = self::path( $set ) . 'libraries.php';
			$data = is_readable( $file ) ? include $file : array();

			self::$metadata[ $set ] = is_array( $data ) && isset( $data['variants'] ) && is_array( $data['variants'] ) ? $data : array();
		}
		return self::$metadata[ $set ];
	}

	/**
	 * Every variant whose files are present, whatever the module state.
	 *
	 * @return array<string, array> Variant => set, module, label, count, version.
	 */
	public static function variants() {
		if ( null !== self::$variants ) {
			return self::$variants;
		}

		self::$variants = array();
		foreach ( self::SETS as $set => $module ) {
			$metadata = self::metadata( $set );
			if ( ! $metadata ) {
				continue;
			}
			$set_label = isset( $metadata['label'] ) ? (string) $metadata['label'] : ucfirst( $set );
			foreach ( $metadata['variants'] as $variant => $info ) {
				if ( ! is_string( $variant ) || ! preg_match( '/^' . self::SLUG_PATTERN . '$/', $variant ) || ! is_array( $info ) ) {
					continue;
				}
				$variant_label = isset( $info['label'] ) ? (string) $info['label'] : $variant;

				self::$variants[ $variant ] = array(
					'set'     => $set,
					'module'  => $module,
					// A set with one variant is named after the set alone ("Lucide"), others "Tabler Outline".
					'label'   => 1 === count( $metadata['variants'] ) ? $set_label : $set_label . ' ' . $variant_label,
					'count'   => isset( $info['count'] ) ? (int) $info['count'] : 0,
					'version' => isset( $metadata['version'] ) ? (string) $metadata['version'] : '',
				);
			}
		}

		return self::$variants;
	}

	/**
	 * Variant data, or null for an unknown variant.
	 *
	 * @param string $variant Variant name.
	 * @return array|null
	 */
	public static function variant( $variant ) {
		$variants = self::variants();
		return is_string( $variant ) && isset( $variants[ $variant ] ) ? $variants[ $variant ] : null;
	}

	/**
	 * Elementor library name of a variant.
	 *
	 * @param string $variant Variant name.
	 * @return string
	 */
	public static function library( $variant ) {
		return self::LIBRARY_PREFIX . $variant;
	}

	/**
	 * Variant of an Elementor library name, or '' when it is not one of these sets.
	 *
	 * @param mixed $library Library name.
	 * @return string
	 */
	public static function variant_of( $library ) {
		if ( ! is_string( $library ) || ! preg_match( '/^' . preg_quote( self::LIBRARY_PREFIX, '/' ) . '(' . self::SLUG_PATTERN . ')$/', $library, $match ) ) {
			return '';
		}
		return null !== self::variant( $match[1] ) ? $match[1] : '';
	}

	/**
	 * Whether the module of a set is switched on.
	 *
	 * @param string $set Set name.
	 * @return bool
	 */
	public static function is_set_active( $set ) {
		return isset( self::SETS[ $set ] ) && ( new Modules() )->is_active( self::SETS[ $set ] );
	}

	/**
	 * Folder of a set, with a trailing slash.
	 *
	 * @param string $set Set name.
	 * @return string
	 */
	public static function path( $set ) {
		return OPENBUILDER_PATH . 'assets/icon-sets/' . $set . '/';
	}

	/**
	 * URL of a set's folder, with a trailing slash. Always the plugin's own URL.
	 *
	 * @param string $set Set name.
	 * @return string
	 */
	public static function url( $set ) {
		return OPENBUILDER_URL . 'assets/icon-sets/' . $set . '/';
	}

	/**
	 * Cache-busting version of a variant's files: the plugin and the package version.
	 *
	 * @param string $variant Variant name.
	 * @return string
	 */
	public static function version( $variant ) {
		$data = self::variant( $variant );
		return OPENBUILDER_VERSION . ( $data && '' !== $data['version'] ? '-' . $data['version'] : '' );
	}

	/**
	 * Forgets the loaded metadata (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$metadata = array();
		self::$variants = null;
	}
}
