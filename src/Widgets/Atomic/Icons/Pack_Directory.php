<?php
/**
 * Finds the folder and files of an uploaded icon pack, and nothing outside it.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A pack lives in uploads/elementor/custom-icons/{name}. Every path is resolved with realpath() and must stay
 * strictly inside that folder, symlinks included; files are read through read_file(), which applies the same rule.
 */
final class Pack_Directory {

	/**
	 * SVG font names written by each vendor.
	 */
	const SVG_FONT_RELATIVE_PATHS = array(
		'fontello'  => 'font/fontello.svg',
		'icomoon'   => 'fonts/icomoon.svg',
		'fontastic' => 'fonts/fontastic.svg',
	);

	const ALLOWED_TYPES = array( 'fontello', 'icomoon', 'fontastic' );

	const SVG_FONT_FOLDERS = array( 'font', 'fonts' );

	/**
	 * Largest metadata or font file read, in bytes.
	 */
	const MAX_FILE_SIZE = 8388608;

	/**
	 * SVG font path per pack folder, for this request.
	 *
	 * @var array<string, string>
	 */
	private static $font_memory = array();

	/**
	 * Forgets what this request learned.
	 */
	public static function reset_memory(): void {
		self::$font_memory = array();
	}

	/**
	 * The pack type: fontello, icomoon, fontastic, or an empty string.
	 *
	 * @param array $tab Icon library tab.
	 * @return string
	 */
	public static function detect_type( array $tab ): string {
		$type = isset( $tab['custom_icon_type'] ) && is_string( $tab['custom_icon_type'] )
			? strtolower( $tab['custom_icon_type'] )
			: '';

		if ( in_array( $type, self::ALLOWED_TYPES, true ) ) {
			return $type;
		}

		if ( '' !== $type ) {
			return '';
		}

		$dir = self::resolve( $tab );

		if ( '' === $dir ) {
			return '';
		}

		if ( '' !== self::read_file( $dir, 'selection.json' ) ) {
			return 'icomoon';
		}

		if ( '' !== self::read_file( $dir, 'config.json' ) && '' !== self::find_svg_font( $dir ) ) {
			return 'fontello';
		}

		if ( self::is_svg_font( $dir, self::SVG_FONT_RELATIVE_PATHS['fontastic'] ) ) {
			return 'fontastic';
		}

		return '';
	}

	/**
	 * Whether the tab is a pack this resolver can read.
	 *
	 * @param array $tab Icon library tab.
	 * @return bool
	 */
	public static function is_supported( array $tab ): bool {
		return '' !== self::detect_type( $tab );
	}

	/**
	 * The real path of the pack folder, or an empty string when it is missing or outside the icon root.
	 *
	 * @param array $tab Icon library tab.
	 * @return string
	 */
	public static function resolve( array $tab ): string {
		$candidates = self::candidates( $tab );
		$fallback   = isset( $candidates[0] ) && is_string( $candidates[0] ) ? $candidates[0] : '';

		/**
		 * Filters the folder of an icon pack. Only folders inside uploads/elementor/custom-icons are honoured.
		 *
		 * @param string $fallback Folder found from the tab name.
		 * @param array  $tab      Icon library tab.
		 */
		$filtered = apply_filters( 'elementor-pro/atomic-custom-icons/library-dir', $fallback, $tab ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Pro hook name.

		if ( is_string( $filtered ) && '' !== $filtered && self::is_allowed_pack_dir( $filtered ) ) {
			array_unshift( $candidates, rtrim( $filtered, '/\\' ) );
		}

		foreach ( array_unique( $candidates ) as $dir ) {
			if ( '' !== $dir && self::is_allowed_pack_dir( $dir ) ) {
				$resolved = realpath( $dir );

				return is_string( $resolved ) ? str_replace( '\\', '/', $resolved ) : '';
			}
		}

		return '';
	}

	/**
	 * Reads a file of the pack. The real path must stay inside the pack folder; only regular files of a bounded
	 * size are read.
	 *
	 * @param string $dir      Pack folder from resolve().
	 * @param string $relative Path inside the pack, for example `config.json`.
	 * @return string The contents, or an empty string.
	 */
	public static function read_file( string $dir, string $relative ): string {
		$path = self::safe_path( $dir, $relative );

		if ( '' === $path ) {
			return '';
		}

		$size = filesize( $path );

		if ( false === $size || $size > self::MAX_FILE_SIZE ) {
			return '';
		}

		$raw = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file inside the icon pack.

		return is_string( $raw ) ? $raw : '';
	}

	/**
	 * The real path of a regular file inside the pack folder, or an empty string.
	 *
	 * @param string $dir      Pack folder from resolve().
	 * @param string $relative Path inside the pack.
	 * @return string
	 */
	public static function safe_path( string $dir, string $relative ): string {
		if ( '' === $dir || '' === $relative || false !== strpos( $relative, "\0" ) || false !== strpos( $relative, '\\' ) || 1 === preg_match( '~(^|/)\.\.?(/|$)~', $relative ) || '/' === $relative[0] ) {
			return '';
		}

		$root = realpath( $dir );
		$path = realpath( $dir . '/' . $relative );

		if ( false === $root || false === $path || ! is_file( $path ) ) {
			return '';
		}

		$root = rtrim( str_replace( '\\', '/', $root ), '/' ) . '/';
		$path = str_replace( '\\', '/', $path );

		return 0 === strpos( $path, $root ) ? $path : '';
	}

	/**
	 * Lookup order: the fixed names of each vendor export first, then the first valid SVG font
	 * (alphabetical) in `font/`, then in `fonts/`. Memoized per request; `reset_memory()` clears it.
	 *
	 * @param string $dir Pack folder from resolve().
	 * @return string Real path of the SVG font, or an empty string.
	 */
	public static function find_svg_font( string $dir ): string {
		if ( '' === $dir ) {
			return '';
		}

		if ( isset( self::$font_memory[ $dir ] ) && is_file( self::$font_memory[ $dir ] ) ) {
			return self::$font_memory[ $dir ];
		}

		$path = self::lookup_svg_font( $dir );

		if ( '' !== $path ) {
			self::$font_memory[ $dir ] = $path;
		}

		return $path;
	}

	/**
	 * Finds the SVG font without memoizing.
	 *
	 * @param string $dir Pack folder.
	 * @return string
	 */
	private static function lookup_svg_font( string $dir ): string {
		foreach ( self::SVG_FONT_RELATIVE_PATHS as $relative ) {
			if ( self::is_svg_font( $dir, $relative ) ) {
				return self::safe_path( $dir, $relative );
			}
		}

		foreach ( self::SVG_FONT_FOLDERS as $folder ) {
			$path = self::find_svg_font_in( $dir, $folder );

			if ( '' !== $path ) {
				return $path;
			}
		}

		return '';
	}

	/**
	 * First SVG font in one folder of the pack.
	 *
	 * @param string $dir    Pack folder.
	 * @param string $folder Folder name inside the pack.
	 * @return string
	 */
	private static function find_svg_font_in( string $dir, string $folder ): string {
		$folder_path = self::safe_dir( $dir, $folder );
		$names       = '' !== $folder_path ? scandir( $folder_path ) : false;

		foreach ( false === $names ? array() : $names as $name ) {
			if ( 'svg' === strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) && self::is_svg_font( $dir, $folder . '/' . $name ) ) {
				return self::safe_path( $dir, $folder . '/' . $name );
			}
		}

		return '';
	}

	/**
	 * The real path of a folder inside the pack, or an empty string.
	 *
	 * @param string $dir      Pack folder.
	 * @param string $relative Folder inside the pack.
	 * @return string
	 */
	private static function safe_dir( string $dir, string $relative ): string {
		$root = realpath( $dir );
		$path = realpath( $dir . '/' . $relative );

		if ( false === $root || false === $path || ! is_dir( $path ) ) {
			return '';
		}

		$root = rtrim( str_replace( '\\', '/', $root ), '/' ) . '/';

		return 0 === strpos( str_replace( '\\', '/', $path ) . '/', $root ) ? $path : '';
	}

	/**
	 * Public URLs of the metadata and font files, for the editor.
	 *
	 * @param array $tab Icon library tab.
	 * @return array
	 */
	public static function public_urls( array $tab ): array {
		$dir = self::resolve( $tab );

		if ( '' === $dir || ! function_exists( 'wp_upload_dir' ) ) {
			return array();
		}

		$uploads     = wp_upload_dir();
		$basedir_raw = isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ? $uploads['basedir'] : '';
		$baseurl     = isset( $uploads['baseurl'] ) && is_string( $uploads['baseurl'] ) ? rtrim( $uploads['baseurl'], '/' ) : '';
		$basedir     = false !== realpath( $basedir_raw ) ? str_replace( '\\', '/', rtrim( (string) realpath( $basedir_raw ), '/\\' ) ) : '';

		if ( '' === $basedir || '' === $baseurl || 0 !== strpos( $dir, $basedir . '/' ) ) {
			return array();
		}

		$url  = $baseurl . substr( $dir, strlen( $basedir ) );
		$urls = array();

		if ( isset( $tab['fetchJson'] ) && is_string( $tab['fetchJson'] ) && '' !== $tab['fetchJson'] ) {
			$urls['fetchJson'] = $tab['fetchJson'];
		}

		if ( '' !== self::safe_path( $dir, 'config.json' ) ) {
			$urls['configUrl'] = $url . '/config.json';
		}

		if ( '' !== self::safe_path( $dir, 'selection.json' ) ) {
			$urls['selectionUrl'] = $url . '/selection.json';
		}

		$font = self::find_svg_font( $dir );

		if ( '' !== $font && 0 === strpos( $font, $dir . '/' ) ) {
			$relative        = substr( $font, strlen( $dir ) );
			$urls['fontUrl'] = $url . implode( '/', array_map( 'rawurlencode', explode( '/', $relative ) ) );
		}

		return $urls;
	}

	/**
	 * Candidate folders of a tab, best first. They are only candidates: resolve() checks each one.
	 *
	 * @param array $tab Icon library tab.
	 * @return string[]
	 */
	private static function candidates( array $tab ): array {
		$dirs = array();
		$name = isset( $tab['name'] ) && is_scalar( $tab['name'] ) ? (string) $tab['name'] : '';
		$base = self::uploads_base();
		$root = '' !== $base ? rtrim( $base, '/\\' ) . '/elementor/custom-icons/' : '';

		if ( self::is_pack_name( $name ) && '' !== $root ) {
			$dirs[] = $root . $name;
		}

		$from_json = self::dir_from_url( isset( $tab['fetchJson'] ) && is_string( $tab['fetchJson'] ) ? $tab['fetchJson'] : '' );

		if ( '' !== $from_json ) {
			$dirs[] = $from_json;
		}

		return $dirs;
	}

	/**
	 * Whether the text is a plain folder name: no separators, no control characters, no leading dot. Letters of any
	 * language are fine (sanitize_file_name() keeps them); containment is enforced by is_allowed_pack_dir().
	 *
	 * @param string $name Name.
	 * @return bool
	 */
	private static function is_pack_name( string $name ): bool {
		return '' !== $name
			&& strlen( $name ) <= 190
			&& '.' !== $name[0]
			&& false === strpos( $name, '/' )
			&& false === strpos( $name, '\\' )
			&& 1 !== preg_match( '/[\x00-\x1f\x7f]/', $name );
	}

	/**
	 * Whether the folder is a real folder strictly inside uploads/elementor/custom-icons.
	 *
	 * @param string $dir Folder.
	 * @return bool
	 */
	private static function is_allowed_pack_dir( string $dir ): bool {
		$base_raw = self::uploads_base();

		if ( '' === $base_raw || false !== strpos( $dir, "\0" ) ) {
			return false;
		}

		$root     = realpath( rtrim( $base_raw, '/\\' ) . '/elementor/custom-icons' );
		$resolved = realpath( $dir );

		if ( false === $root || false === $resolved || ! is_dir( $resolved ) ) {
			return false;
		}

		$root_prefix = rtrim( str_replace( '\\', '/', $root ), '/' ) . '/';
		$resolved    = str_replace( '\\', '/', $resolved ) . '/';

		return 0 === strpos( $resolved, $root_prefix ) && $resolved !== $root_prefix;
	}

	/**
	 * Whether the pack file starts like an SVG font.
	 *
	 * @param string $dir      Pack folder.
	 * @param string $relative Path inside the pack.
	 * @return bool
	 */
	private static function is_svg_font( string $dir, string $relative ): bool {
		$path = self::safe_path( $dir, $relative );

		if ( '' === $path ) {
			return false;
		}

		$sample = file_get_contents( $path, false, null, 0, 4096 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file inside the icon pack.

		return is_string( $sample ) && ( false !== strpos( $sample, '<font' ) || false !== strpos( $sample, '<glyph' ) );
	}

	/**
	 * Folder of a pack from the public URL of one of its files, when the URL points into uploads.
	 *
	 * @param string $url File URL.
	 * @return string
	 */
	private static function dir_from_url( string $url ): string {
		if ( '' === $url || ! function_exists( 'wp_upload_dir' ) ) {
			return '';
		}

		$uploads = wp_upload_dir();
		$baseurl = isset( $uploads['baseurl'] ) && is_string( $uploads['baseurl'] ) ? $uploads['baseurl'] : '';
		$basedir = isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ? $uploads['basedir'] : '';

		if ( '' === $baseurl || '' === $basedir || false !== strpos( $url, "\0" ) || in_array( '..', explode( '/', str_replace( '\\', '/', rawurldecode( $url ) ) ), true ) ) {
			return '';
		}

		$url_path  = wp_parse_url( $url, PHP_URL_PATH );
		$base_path = wp_parse_url( $baseurl, PHP_URL_PATH );

		if ( 0 !== strpos( $url, rtrim( $baseurl, '/' ) . '/' ) || ! is_string( $url_path ) || ! is_string( $base_path ) ) {
			return '';
		}

		$base_prefix = rtrim( $base_path, '/' ) . '/';

		if ( 0 !== strpos( $url_path, $base_prefix ) ) {
			return '';
		}

		$dir = rtrim( dirname( rtrim( $basedir, '/\\' ) . '/' . rawurldecode( substr( $url_path, strlen( $base_prefix ) ) ) ), '/\\' );

		return self::is_allowed_pack_dir( $dir ) ? (string) realpath( $dir ) : '';
	}

	/**
	 * Uploads base directory.
	 *
	 * @return string
	 */
	private static function uploads_base(): string {
		if ( ! function_exists( 'wp_upload_dir' ) ) {
			return '';
		}

		$uploads = wp_upload_dir();

		return isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ? $uploads['basedir'] : '';
	}
}
