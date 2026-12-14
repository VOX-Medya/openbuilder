<?php
/**
 * Fontello and Fontastic packs.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts icons of a Fontello or Fontastic pack to inline SVG.
 */
final class Fontello_Converter implements Svg_Converter {

	/**
	 * {@inheritdoc}
	 *
	 * @param array $tab Icon library tab.
	 */
	public function supports( array $tab ): bool {
		return in_array( Pack_Directory::detect_type( $tab ), array( 'fontello', 'fontastic' ), true );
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

		$config    = Pack_Directory::read_file( $dir, 'config.json' );
		$font_path = Pack_Directory::find_svg_font( $dir );
		$font      = '' !== $font_path ? Pack_Directory::read_file( $dir, substr( $font_path, strlen( $dir ) + 1 ) ) : '';

		$prefix    = isset( $tab['prefix'] ) && is_string( $tab['prefix'] ) ? $tab['prefix'] : '';
		$icon_name = self::icon_name_from_value( $icon_value, $prefix );

		return Fontello_Glyph_Parser::to_svg( '' !== $config ? $config : '{}', $font, $icon_name, $prefix );
	}

	/**
	 * Tab values read from the pack itself, for a library whose stored tab lacks them.
	 *
	 * @param string $library Library name.
	 * @return array|null
	 */
	public static function tab_from_disk( string $library ): ?array {
		$tab  = array( 'name' => $library );
		$dir  = self::pack_dir( $tab );
		$type = Pack_Directory::detect_type( $tab );

		if ( '' === $dir || ! in_array( $type, array( 'fontello', 'fontastic' ), true ) ) {
			return null;
		}

		$config_raw = Pack_Directory::read_file( $dir, 'config.json' );
		$config     = '' !== $config_raw ? json_decode( $config_raw, true ) : null;
		$prefix     = '';
		$names      = array();

		if ( is_array( $config ) ) {
			if ( isset( $config['css_prefix_text'] ) && is_string( $config['css_prefix_text'] ) ) {
				$prefix = $config['css_prefix_text'];
			}

			$names = self::names_from_config( $config );
		}

		return array(
			'name'             => $library,
			'prefix'           => $prefix,
			'displayPrefix'    => '',
			'icons'            => $names,
			'custom_icon_type' => $type,
		);
	}

	/**
	 * Icon names listed in config.json.
	 *
	 * @param array $config Decoded config.json.
	 * @return string[]
	 */
	public static function names_from_config( array $config ): array {
		if ( empty( $config['glyphs'] ) || ! is_array( $config['glyphs'] ) ) {
			return array();
		}

		$names = array();

		foreach ( $config['glyphs'] as $glyph ) {
			if ( ! is_array( $glyph ) || empty( $glyph['css'] ) || ! is_string( $glyph['css'] ) ) {
				continue;
			}

			$names[] = $glyph['css'];
		}

		return $names;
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
	 * The icon name of a saved value: its last class, without the prefix.
	 *
	 * @param string $icon_value Saved value.
	 * @param string $prefix     Class prefix.
	 * @return string
	 */
	public static function icon_name_from_value( string $icon_value, string $prefix ): string {
		$parts = preg_split( '/\s+/', trim( $icon_value ) );

		if ( ! is_array( $parts ) || empty( $parts ) ) {
			return $icon_value;
		}

		$last = $parts[ count( $parts ) - 1 ];

		if ( '' !== $prefix && 0 === strpos( $last, $prefix ) ) {
			return substr( $last, strlen( $prefix ) );
		}

		return $last;
	}
}
