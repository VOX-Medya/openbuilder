<?php
/**
 * Resolves a saved custom icon to inline SVG.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Atomic elements store an icon as {library, value}. A library of OpenBuilder's custom icon sets is found by name in
 * Elementor's icon tabs (unknown names resolve to nothing), read from its folder under uploads and written as markup
 * that Svg_Guard has checked. A missing, malformed or unsafe icon gives an empty string, which Elementor answers with
 * its default icon. Results are cached per pack signature, so a changed pack never serves old markup.
 */
final class Resolver {

	const FONT_AWESOME_PREFIX = 'fa-';

	const CACHE_GROUP = 'elementor_custom_icon_svg';

	const MAX_LIBRARY_ICONS = 250;

	const CACHE_TTL = 7 * DAY_IN_SECONDS;

	/**
	 * Bump when the markup the converters write changes.
	 */
	const CONVERTER_VERSION = '3';

	/**
	 * Longest library name or icon value accepted.
	 */
	const MAX_VALUE_LENGTH = 255;

	/**
	 * Markup by cache key, for this request.
	 *
	 * @var array<string, string>
	 */
	private static $memory = array();

	/**
	 * Tab by library, for this request.
	 *
	 * @var array<string, array|null>
	 */
	private static $tab_memory = array();

	/**
	 * Library values by library, for this request.
	 *
	 * @var array<string, array>
	 */
	private static $values_memory = array();

	/**
	 * Icon names by library, for this request.
	 *
	 * @var array<string, array>
	 */
	private static $names_memory = array();

	/**
	 * Pack signature by library, for this request.
	 *
	 * @var array<string, string>
	 */
	private static $signature_memory = array();

	/**
	 * Forgets what this request learned.
	 */
	public static function reset_memory(): void {
		self::$memory           = array();
		self::$tab_memory       = array();
		self::$values_memory    = array();
		self::$names_memory     = array();
		self::$signature_memory = array();
		Fontello_Glyph_Parser::reset_memory();
		Pack_Directory::reset_memory();
	}

	/**
	 * SVG markup of a saved icon, or an empty string.
	 *
	 * @param array $icon Icon with `library` and `value`.
	 * @return string
	 */
	public static function resolve( array $icon ): string {
		$library = isset( $icon['library'] ) && is_string( $icon['library'] ) ? $icon['library'] : '';
		$value   = isset( $icon['value'] ) && is_string( $icon['value'] ) ? $icon['value'] : '';

		if ( '' === $library || '' === $value || strlen( $library ) > self::MAX_VALUE_LENGTH || strlen( $value ) > self::MAX_VALUE_LENGTH ) {
			return '';
		}

		if ( 0 === strpos( $library, self::FONT_AWESOME_PREFIX ) ) {
			return '';
		}

		if ( class_exists( '\Elementor\Core\Page_Assets\Data_Managers\Font_Icon_Svg\Manager' ) && \Elementor\Core\Page_Assets\Data_Managers\Font_Icon_Svg\Manager::get_font_family( $library ) ) {
			return '';
		}

		$tab = self::tab_for_library( $library );

		if ( ! $tab ) {
			return '';
		}

		$cache_key = self::cache_key( $library, $value, $tab );
		$cached    = self::cache_get( $cache_key );

		if ( is_string( $cached ) ) {
			return $cached;
		}

		$converter = Converter_Registry::for_tab( $tab );
		$markup    = $converter ? Svg_Guard::clean( $converter->convert( $tab, $value ) ) : '';

		self::cache_set( $cache_key, $markup );

		return $markup;
	}

	/**
	 * Markup of the icons of a library, keyed by value.
	 *
	 * @param string $library Library name.
	 * @return array<string, string>
	 */
	public static function resolve_library( string $library ): array {
		return self::resolve_library_response( $library )['icons'];
	}

	/**
	 * One page of a library.
	 *
	 * @param string $library Library name.
	 * @param int    $offset  First icon.
	 * @param int    $limit   Page size, at most MAX_LIBRARY_ICONS.
	 * @return array{icons: array<string, string>, truncated: bool, total: int}
	 */
	public static function resolve_library_response( string $library, int $offset = 0, int $limit = self::MAX_LIBRARY_ICONS ): array {
		$values = self::build_library_values( $library, max( 0, $offset ), max( 1, min( $limit, self::MAX_LIBRARY_ICONS ) ) );
		$result = array();

		foreach ( $values['values'] as $value ) {
			$markup = self::resolve(
				array(
					'library' => $library,
					'value'   => $value,
				)
			);

			if ( '' !== $markup ) {
				$result[ $value ] = $markup;
			}
		}

		return array(
			'icons'     => $result,
			'truncated' => $values['truncated'],
			'total'     => $values['total'],
		);
	}

	/**
	 * Saved values of a library, keyed by icon name.
	 *
	 * @param string $library Library name.
	 * @return array{values: array<string, string>, truncated: bool, total: int}
	 */
	public static function resolve_library_values( string $library ): array {
		if ( ! isset( self::$values_memory[ $library ] ) ) {
			self::$values_memory[ $library ] = self::build_library_values( $library, 0, self::MAX_LIBRARY_ICONS );
		}

		return self::$values_memory[ $library ];
	}

	/**
	 * Whether a saved value of a library renders.
	 *
	 * @param string $library Library name.
	 * @param string $value   Saved value.
	 * @return bool
	 */
	public static function is_renderable_value( string $library, string $value ): bool {
		return '' !== self::resolve(
			array(
				'library' => $library,
				'value'   => $value,
			)
		);
	}

	/**
	 * Whether the library is a custom pack this resolver can read.
	 *
	 * @param string $library Library name.
	 * @return bool
	 */
	public static function is_library( string $library ): bool {
		return '' !== $library && strlen( $library ) <= self::MAX_VALUE_LENGTH && 0 !== strpos( $library, self::FONT_AWESOME_PREFIX ) && null !== self::tab_for_library( $library );
	}

	/**
	 * Builds the saved values of a slice of the library.
	 *
	 * @param string $library Library name.
	 * @param int    $offset  First icon.
	 * @param int    $limit   Slice size.
	 * @return array{values: array<string, string>, truncated: bool, total: int}
	 */
	private static function build_library_values( string $library, int $offset, int $limit ): array {
		$tab = self::is_library( $library ) ? self::tab_for_library( $library ) : null;

		if ( ! $tab ) {
			return array(
				'values'    => array(),
				'truncated' => false,
				'total'     => 0,
			);
		}

		if ( ! isset( self::$names_memory[ $library ] ) ) {
			self::$names_memory[ $library ] = self::icon_names( $tab );
		}

		$all_names      = self::$names_memory[ $library ];
		$total          = count( $all_names );
		$names          = array_slice( $all_names, $offset, $limit );
		$prefix         = isset( $tab['prefix'] ) && is_string( $tab['prefix'] ) ? $tab['prefix'] : '';
		$display_prefix = isset( $tab['displayPrefix'] ) && is_string( $tab['displayPrefix'] ) && '' !== $tab['displayPrefix']
			? $tab['displayPrefix']
			: rtrim( $prefix, '-' );

		$values = array();

		foreach ( $names as $name ) {
			$values[ $name ] = trim( $display_prefix . ' ' . $prefix . $name );
		}

		return array(
			'values'    => $values,
			'truncated' => $offset + $limit < $total,
			'total'     => $total,
		);
	}

	/**
	 * Tab of a library, memoized.
	 *
	 * @param string $library Library name.
	 * @return array|null
	 */
	private static function tab_for_library( string $library ): ?array {
		if ( ! array_key_exists( $library, self::$tab_memory ) ) {
			self::$tab_memory[ $library ] = self::load_tab_for_library( $library );
		}

		return self::$tab_memory[ $library ];
	}

	/**
	 * Tab of a library: the stored tab, filled in from the pack where it lacks values.
	 *
	 * @param string $library Library name.
	 * @return array|null
	 */
	private static function load_tab_for_library( string $library ): ?array {
		$tab = self::get_tab( $library );

		if ( ! $tab || ! Pack_Directory::is_supported( $tab ) ) {
			return null;
		}

		$from_disk = Icomoon_Converter::tab_from_disk( $library ) ?? Fontello_Converter::tab_from_disk( $library );

		if ( ! $from_disk ) {
			return $tab;
		}

		if ( empty( $tab['prefix'] ) && ! empty( $from_disk['prefix'] ) ) {
			$tab['prefix'] = $from_disk['prefix'];
		}

		if ( empty( $tab['icons'] ) && ! empty( $from_disk['icons'] ) ) {
			$tab['icons'] = $from_disk['icons'];
		}

		if ( empty( $tab['custom_icon_type'] ) && ! empty( $from_disk['custom_icon_type'] ) ) {
			$tab['custom_icon_type'] = $from_disk['custom_icon_type'];
		}

		return $tab;
	}

	/**
	 * The icon tab Elementor lists under this name. Unknown names are not packs.
	 *
	 * @param string $library Library name.
	 * @return array|null
	 */
	private static function get_tab( string $library ): ?array {
		if ( ! class_exists( '\Elementor\Icons_Manager' ) ) {
			return null;
		}

		foreach ( \Elementor\Icons_Manager::get_icon_manager_tabs() as $name => $tab ) {
			if ( ! is_array( $tab ) || ! empty( $tab['native'] ) ) {
				continue;
			}

			$tab_name = isset( $tab['name'] ) && is_scalar( $tab['name'] ) ? (string) $tab['name'] : '';

			if ( (string) $name === $library || $tab_name === $library ) {
				return $tab + array( 'name' => $library );
			}
		}

		return null;
	}

	/**
	 * Icon names of a tab: from the tab, else from the fetch file, config.json or selection.json of the pack.
	 *
	 * @param array $tab Icon library tab.
	 * @return string[]
	 */
	private static function icon_names( array $tab ): array {
		$names = array();

		if ( ! empty( $tab['icons'] ) && is_array( $tab['icons'] ) ) {
			foreach ( $tab['icons'] as $key => $entry ) {
				if ( is_string( $entry ) && '' !== $entry ) {
					$names[] = $entry;
					continue;
				}

				if ( is_string( $key ) && '' !== $key && ! is_numeric( $key ) ) {
					$names[] = $key;
				}
			}
		}

		if ( ! empty( $names ) ) {
			return $names;
		}

		$dir = Pack_Directory::resolve( $tab );

		if ( '' === $dir ) {
			return array();
		}

		$fetch_json = isset( $tab['fetchJson'] ) && is_string( $tab['fetchJson'] ) ? $tab['fetchJson'] : '';

		if ( '' !== $fetch_json ) {
			$fetch_path = wp_parse_url( $fetch_json, PHP_URL_PATH );
			$from_fetch = self::names_from_json_file( $dir, basename( is_string( $fetch_path ) ? $fetch_path : '' ) );

			if ( ! empty( $from_fetch ) ) {
				return $from_fetch;
			}
		}

		$from_config = self::names_from_json_file( $dir, 'config.json' );

		if ( ! empty( $from_config ) ) {
			return $from_config;
		}

		$raw  = Pack_Directory::read_file( $dir, 'selection.json' );
		$data = '' !== $raw ? json_decode( $raw, true ) : null;

		return is_array( $data ) ? Icomoon_Converter::names_from_selection( $data ) : array();
	}

	/**
	 * Names from a JSON file of the pack: a list of strings under `icons`, or Fontello glyphs.
	 *
	 * @param string $dir      Pack folder.
	 * @param string $relative File name inside the pack.
	 * @return string[]
	 */
	private static function names_from_json_file( string $dir, string $relative ): array {
		$raw  = '' !== $relative ? Pack_Directory::read_file( $dir, $relative ) : '';
		$data = '' !== $raw ? json_decode( $raw, true ) : null;

		if ( ! is_array( $data ) ) {
			return array();
		}

		if ( ! empty( $data['icons'] ) && is_array( $data['icons'] ) ) {
			$names = array();

			foreach ( $data['icons'] as $entry ) {
				if ( is_string( $entry ) && '' !== $entry ) {
					$names[] = $entry;
				}
			}

			if ( ! empty( $names ) ) {
				return $names;
			}
		}

		return Fontello_Converter::names_from_config( $data );
	}

	/**
	 * Cache key of one icon.
	 *
	 * @param string $library Library name.
	 * @param string $value   Saved value.
	 * @param array  $tab     Icon library tab.
	 * @return string
	 */
	private static function cache_key( string $library, string $value, array $tab ): string {
		if ( ! isset( self::$signature_memory[ $library ] ) ) {
			self::$signature_memory[ $library ] = self::pack_signature( $tab );
		}

		return md5( $library . "\0" . $value . "\0" . self::$signature_memory[ $library ] );
	}

	/**
	 * Changes whenever the pack files or the tab version change.
	 *
	 * @param array $tab Icon library tab.
	 * @return string
	 */
	private static function pack_signature( array $tab ): string {
		$ver       = isset( $tab['ver'] ) && ( is_string( $tab['ver'] ) || is_numeric( $tab['ver'] ) ) ? (string) $tab['ver'] : '';
		$dir       = Pack_Directory::resolve( $tab );
		$signature = self::CONVERTER_VERSION . '|' . $ver . '|' . $dir;
		$files     = array(
			Pack_Directory::safe_path( $dir, 'config.json' ),
			Pack_Directory::safe_path( $dir, 'selection.json' ),
			Pack_Directory::find_svg_font( $dir ),
		);

		foreach ( $files as $path ) {
			if ( '' !== $path && is_file( $path ) ) {
				$signature .= '|' . filemtime( $path ) . ':' . filesize( $path );
			}
		}

		return $signature;
	}

	/**
	 * Cached markup.
	 *
	 * @param string $key Cache key.
	 * @return string|null
	 */
	private static function cache_get( string $key ): ?string {
		if ( array_key_exists( $key, self::$memory ) ) {
			return self::$memory[ $key ];
		}

		$cached = wp_cache_get( $key, self::CACHE_GROUP );

		if ( is_string( $cached ) ) {
			self::$memory[ $key ] = $cached;

			return $cached;
		}

		return null;
	}

	/**
	 * Stores markup.
	 *
	 * @param string $key    Cache key.
	 * @param string $markup Markup.
	 */
	private static function cache_set( string $key, string $markup ): void {
		self::$memory[ $key ] = $markup;

		wp_cache_set( $key, $markup, self::CACHE_GROUP, self::CACHE_TTL );
	}
}
