<?php
/**
 * Atomic Font Awesome Pro icons: stored geometry.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

use OpenBuilder\Widgets\Assets\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Durable store for Font Awesome Pro icon geometry captured from the owner's own kit.
 *
 * The kit is the only source of Pro SVG data and only exists in the browser, so the editor sends the geometry once
 * when an icon is first shown and the server keeps it. Nothing from Font Awesome is bundled or fetched here. Saved
 * icons render only while a kit is configured; without one the default icon is shown. Each icon is its own
 * non-autoloaded option and the first write wins, until an administrator sends it again.
 *
 * Content that never went through a configured editor (imports, templates, cross-site paste) has nothing stored and
 * renders the default icon.
 */
final class Font_Awesome_Pro_Icons {

	const OPTION_PREFIX = 'openbuilder_atomic_fa_pro_icon_';

	const LIBRARIES = array( 'fa-solid', 'fa-regular', 'fa-light', 'fa-brands' );

	const MAX_ENTRIES = 2500;

	const MAX_PATHS = 2;

	const MAX_PATH_LENGTH = 8000;

	const MAX_TOTAL_PATH_LENGTH = 10000;

	const MAX_DIMENSION = 2048;

	const VALUE_PATTERN = '/^fa-[a-z]+ fa-[a-z0-9-]+\z/D';

	const PATH_PATTERN = '/^[MmLlHhVvCcSsQqTtAaZz0-9eE.,\s+-]+\z/D';

	/**
	 * Entries by option name, for this request.
	 *
	 * @var array<string, array|null>
	 */
	private static $entries_cache = array();

	/**
	 * Forgets what this request learned.
	 */
	public static function reset_cache(): void {
		self::$entries_cache = array();
	}

	/**
	 * Whether the owner configured a Font Awesome Pro kit.
	 *
	 * @return bool
	 */
	public static function has_kit(): bool {
		return '' !== Integrations::id( get_option( Integrations::AWESOME, '' ) );
	}

	/**
	 * Whether the library is one of the Font Awesome Pro libraries stored here.
	 *
	 * @param mixed $library Library.
	 * @return bool
	 */
	public static function is_font_awesome_pro_library( $library ): bool {
		return is_string( $library ) && in_array( $library, self::LIBRARIES, true );
	}

	/**
	 * Stores the geometry of an icon.
	 *
	 * @param string $library Library.
	 * @param string $value   Saved value, such as `fa-light fa-star`.
	 * @param int    $width   Width of the icon box.
	 * @param int    $height  Height of the icon box.
	 * @param array  $paths   Path data, one or two paths.
	 * @return true|\WP_Error
	 */
	public static function store( string $library, string $value, int $width, int $height, array $paths ) {
		$error = self::validate( $library, $value, $width, $height, $paths );

		if ( $error ) {
			return $error;
		}

		$option_name = self::get_option_name( $library, $value );
		$entry       = array(
			'library' => $library,
			'value'   => $value,
			'width'   => $width,
			'height'  => $height,
			'paths'   => array_values( $paths ),
		);

		$existing = self::get_entry( $library, $value );

		if ( null !== $existing ) {
			if ( self::is_invalid_entry( $existing ) || current_user_can( 'manage_options' ) ) {
				update_option( $option_name, $entry, false );
				self::$entries_cache[ $option_name ] = $entry;
			}

			return true;
		}

		if ( self::count_entries() >= self::MAX_ENTRIES ) {
			return new \WP_Error( 'font_awesome_pro_icon_limit', __( 'Too many stored icons.', 'openbuilder' ) );
		}

		if ( add_option( $option_name, $entry, '', false ) ) {
			self::$entries_cache[ $option_name ] = $entry;
		} elseif ( self::is_unusable_row( $option_name ) ) {
			// A corrupt or colliding row would otherwise block this icon for good.
			delete_option( $option_name );
			self::$entries_cache[ $option_name ] = add_option( $option_name, $entry, '', false ) ? $entry : null;
		} else {
			unset( self::$entries_cache[ $option_name ] );
		}

		return true;
	}

	/**
	 * SVG markup of a stored icon, or an empty string.
	 *
	 * @param array $icon Icon with `library` and `value`.
	 * @return string
	 */
	public static function resolve( array $icon ): string {
		$library = isset( $icon['library'] ) && is_string( $icon['library'] ) ? $icon['library'] : '';
		$value   = isset( $icon['value'] ) && is_string( $icon['value'] ) ? $icon['value'] : '';

		if ( ! self::is_font_awesome_pro_library( $library ) || '' === $value ) {
			return '';
		}

		$entry = self::get_entry( $library, $value );

		if ( null === $entry || self::is_invalid_entry( $entry ) ) {
			return '';
		}

		$paths_markup = '';

		foreach ( $entry['paths'] as $path ) {
			$paths_markup .= '<path d="' . esc_attr( $path ) . '"></path>';
		}

		return Svg_Guard::clean(
			sprintf(
				'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d">%s</svg>',
				(int) $entry['width'],
				(int) $entry['height'],
				$paths_markup
			)
		);
	}

	/**
	 * Checks the data of an icon.
	 *
	 * @param string $library Library.
	 * @param string $value   Saved value.
	 * @param int    $width   Width.
	 * @param int    $height  Height.
	 * @param array  $paths   Paths.
	 * @return \WP_Error|null
	 */
	private static function validate( string $library, string $value, int $width, int $height, array $paths ) {
		$valid = self::is_font_awesome_pro_library( $library )
			&& 0 === strpos( $value, $library . ' fa-' )
			&& 1 === preg_match( self::VALUE_PATTERN, $value )
			&& $width >= 1 && $width <= self::MAX_DIMENSION
			&& $height >= 1 && $height <= self::MAX_DIMENSION
			&& count( $paths ) >= 1 && count( $paths ) <= self::MAX_PATHS;

		$total_length = 0;

		if ( $valid ) {
			foreach ( $paths as $path ) {
				if ( ! is_string( $path ) || strlen( $path ) > self::MAX_PATH_LENGTH || 1 !== preg_match( self::PATH_PATTERN, $path ) ) {
					$valid = false;
					break;
				}

				$total_length += strlen( $path );
			}
		}

		$valid = $valid && $total_length <= self::MAX_TOTAL_PATH_LENGTH;

		return $valid ? null : new \WP_Error( 'invalid_font_awesome_pro_icon', __( 'Invalid icon data.', 'openbuilder' ) );
	}

	/**
	 * Option name of an icon.
	 *
	 * @param string $library Library.
	 * @param string $value   Saved value.
	 * @return string
	 */
	private static function get_option_name( string $library, string $value ): string {
		return self::OPTION_PREFIX . md5( $library . ':' . $value );
	}

	/**
	 * Stored entry of an icon.
	 *
	 * @param string $library Library.
	 * @param string $value   Saved value.
	 * @return array|null
	 */
	private static function get_entry( string $library, string $value ): ?array {
		$option_name = self::get_option_name( $library, $value );

		if ( ! array_key_exists( $option_name, self::$entries_cache ) ) {
			$entry                               = get_option( $option_name, null );
			self::$entries_cache[ $option_name ] = is_array( $entry ) ? $entry : null;
		}

		$entry = self::$entries_cache[ $option_name ];

		$matches = is_array( $entry )
			&& ( $entry['library'] ?? null ) === $library
			&& ( $entry['value'] ?? null ) === $value;

		return $matches ? $entry : null;
	}

	/**
	 * Whether the row under the option name is something other than a valid entry of this icon.
	 *
	 * @param string $option_name Option name.
	 * @return bool
	 */
	private static function is_unusable_row( string $option_name ): bool {
		unset( self::$entries_cache[ $option_name ] );
		wp_cache_delete( $option_name, 'options' );

		$entry = get_option( $option_name, null );

		if ( ! is_array( $entry ) ) {
			return null !== $entry;
		}

		$library = $entry['library'] ?? null;
		$value   = $entry['value'] ?? null;

		if ( ! is_string( $library ) || ! is_string( $value ) || self::get_option_name( $library, $value ) !== $option_name ) {
			return true;
		}

		return self::is_invalid_entry( $entry );
	}

	/**
	 * Whether a stored entry no longer passes validation.
	 *
	 * @param array $entry Entry.
	 * @return bool
	 */
	private static function is_invalid_entry( array $entry ): bool {
		return null !== self::validate(
			is_string( $entry['library'] ?? null ) ? $entry['library'] : '',
			is_string( $entry['value'] ?? null ) ? $entry['value'] : '',
			(int) ( $entry['width'] ?? 0 ),
			(int) ( $entry['height'] ?? 0 ),
			(array) ( $entry['paths'] ?? array() )
		);
	}

	/**
	 * Number of stored icons.
	 *
	 * @return int
	 */
	private static function count_entries(): int {
		global $wpdb;

		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Counting this module's own option rows.
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( self::OPTION_PREFIX ) . '%'
			)
		);
	}
}
