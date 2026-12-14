<?php
/**
 * IcoMoon packs.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts icons of an IcoMoon pack to inline SVG, from selection.json or, failing that, the SVG font.
 */
final class Icomoon_Converter implements Svg_Converter {

	const DEFAULT_VIEWBOX = 1024;

	/**
	 * Most paths one icon may have; multicolor icons use many.
	 */
	const MAX_PATHS = 1024;

	/**
	 * {@inheritdoc}
	 *
	 * @param array $tab Icon library tab.
	 */
	public function supports( array $tab ): bool {
		return 'icomoon' === Pack_Directory::detect_type( $tab );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array  $tab        Icon library tab.
	 * @param string $icon_value Saved value.
	 */
	public function convert( array $tab, string $icon_value ): string {
		$dir = self::pack_dir( $tab );

		if ( '' === $dir ) {
			return '';
		}

		$prefix    = isset( $tab['prefix'] ) && is_string( $tab['prefix'] ) ? $tab['prefix'] : '';
		$icon_name = Fontello_Converter::icon_name_from_value( $icon_value, $prefix );
		$selection = Pack_Directory::read_file( $dir, 'selection.json' );

		if ( '' !== $selection ) {
			$from_selection = self::svg_from_selection( $selection, $icon_name, $prefix );

			if ( '' !== $from_selection ) {
				return $from_selection;
			}
		}

		$font_path = Pack_Directory::find_svg_font( $dir );

		if ( '' === $font_path ) {
			return '';
		}

		$font   = Pack_Directory::read_file( $dir, substr( $font_path, strlen( $dir ) + 1 ) );
		$config = Pack_Directory::read_file( $dir, 'config.json' );

		return Fontello_Glyph_Parser::to_svg( '' !== $config ? $config : '{}', $font, $icon_name, $prefix );
	}

	/**
	 * Tab values read from the pack itself, for a library whose stored tab lacks them.
	 *
	 * @param string $library Library name.
	 * @return array|null
	 */
	public static function tab_from_disk( string $library ): ?array {
		$tab = array( 'name' => $library );
		$dir = self::pack_dir( $tab );
		$raw = '' !== $dir ? Pack_Directory::read_file( $dir, 'selection.json' ) : '';

		if ( '' === $raw ) {
			return null;
		}

		$data   = json_decode( $raw, true );
		$prefix = '';
		$names  = array();

		if ( is_array( $data ) ) {
			$prefix = self::prefix_from_selection( $data );
			$names  = self::names_from_selection( $data );
		}

		return array(
			'name'             => $library,
			'prefix'           => $prefix,
			'displayPrefix'    => '',
			'icons'            => $names,
			'custom_icon_type' => 'icomoon',
		);
	}

	/**
	 * Public URLs of the pack files.
	 *
	 * @param array $tab Icon library tab.
	 * @return array
	 */
	public static function pack_urls( array $tab ): array {
		return Pack_Directory::public_urls( $tab );
	}

	/**
	 * Real folder of the pack.
	 *
	 * @param array $tab Icon library tab.
	 * @return string
	 */
	public static function pack_dir( array $tab ): string {
		return Pack_Directory::resolve( $tab );
	}

	/**
	 * Builds the SVG of one icon from selection.json. Every path is validated; one bad path rejects the icon.
	 *
	 * @param string $json      selection.json.
	 * @param string $icon_name Icon name.
	 * @param string $prefix    Class prefix.
	 * @return string
	 */
	public static function svg_from_selection( string $json, string $icon_name, string $prefix ): string {
		$data = json_decode( $json, true );

		if ( ! is_array( $data ) || empty( $data['icons'] ) || ! is_array( $data['icons'] ) ) {
			return '';
		}

		$candidates = array( $icon_name );

		if ( '' !== $prefix && 0 === strpos( $icon_name, $prefix ) ) {
			$candidates[] = substr( $icon_name, strlen( $prefix ) );
		}

		foreach ( $data['icons'] as $icon ) {
			if ( ! is_array( $icon ) ) {
				continue;
			}

			$name = self::icon_entry_name( $icon );

			if ( '' === $name || ! in_array( $name, $candidates, true ) ) {
				continue;
			}

			$paths = $icon['icon']['paths'] ?? array();

			if ( ! is_array( $paths ) || empty( $paths ) || count( $paths ) > self::MAX_PATHS ) {
				return '';
			}

			$path_markup = '';

			foreach ( $paths as $d ) {
				if ( ! Svg_Guard::is_path( $d ) ) {
					return '';
				}

				$path_markup .= '<path d="' . htmlspecialchars( $d, ENT_QUOTES, 'UTF-8' ) . '" fill="currentColor"></path>';
			}

			$height = self::em_size( $data );
			$width  = Svg_Guard::side( $icon['icon']['width'] ?? null, $height );

			return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height . '" fill="currentColor" width="100%" height="100%">'
				. $path_markup
				. '</svg>';
		}

		return '';
	}

	/**
	 * Em size of the pack, from selection.json.
	 *
	 * @param array $data Decoded selection.json.
	 * @return int
	 */
	private static function em_size( array $data ): int {
		return Svg_Guard::side( $data['preferences']['fontPref']['metrics']['emSize'] ?? null, self::DEFAULT_VIEWBOX );
	}

	/**
	 * Icon names listed in selection.json.
	 *
	 * @param array $data Decoded selection.json.
	 * @return string[]
	 */
	public static function names_from_selection( array $data ): array {
		if ( empty( $data['icons'] ) || ! is_array( $data['icons'] ) ) {
			return array();
		}

		$names = array();

		foreach ( $data['icons'] as $icon ) {
			if ( ! is_array( $icon ) ) {
				continue;
			}

			$name = self::icon_entry_name( $icon );

			if ( '' !== $name ) {
				$names[] = $name;
			}
		}

		return $names;
	}

	/**
	 * Name of one selection.json entry.
	 *
	 * @param array $icon Entry.
	 * @return string
	 */
	private static function icon_entry_name( array $icon ): string {
		if ( isset( $icon['properties']['name'] ) && is_string( $icon['properties']['name'] ) ) {
			return $icon['properties']['name'];
		}

		if ( isset( $icon['icon']['tags'][0] ) && is_string( $icon['icon']['tags'][0] ) ) {
			return $icon['icon']['tags'][0];
		}

		return '';
	}

	/**
	 * Class prefix stored in selection.json.
	 *
	 * @param array $data Decoded selection.json.
	 * @return string
	 */
	private static function prefix_from_selection( array $data ): string {
		$prefix = $data['preferences']['fontPref']['prefix'] ?? '';

		return is_string( $prefix ) ? $prefix : '';
	}
}
