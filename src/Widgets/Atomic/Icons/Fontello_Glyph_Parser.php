<?php
/**
 * Glyph geometry of Fontello, Fontastic and IcoMoon packs.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads glyph outlines from config.json or from the SVG font and writes them as inline SVG. Same output as Pro:
 * config paths are already Y down; SVG font glyphs are baseline relative, so they are flipped by the font ascent.
 * Every path is checked with Svg_Guard::is_path() before it is used.
 */
final class Fontello_Glyph_Parser {

	/**
	 * Most glyphs indexed from one SVG font.
	 */
	const MAX_GLYPHS = 20000;

	/**
	 * Glyph indexes by the hash of the font text.
	 *
	 * @var array<string, array>
	 */
	private static $glyph_indexes = array();

	/**
	 * Forgets what this request learned.
	 */
	public static function reset_memory(): void {
		self::$glyph_indexes = array();
	}

	/**
	 * Builds the SVG of one icon.
	 *
	 * @param string $config_json Contents of config.json, or `{}`.
	 * @param string $svg_font    Contents of the SVG font, or an empty string.
	 * @param string $icon_name   Icon name, with or without the prefix.
	 * @param string $prefix      Class prefix of the pack.
	 * @return string
	 */
	public static function to_svg( string $config_json, string $svg_font, string $icon_name, string $prefix = '' ): string {
		$from_config = self::svg_path_from_config( $config_json, $icon_name, $prefix );

		if ( '' !== $from_config ) {
			return $from_config;
		}

		$codepoint = self::find_codepoint( $config_json, $icon_name, $prefix );
		$glyph     = self::find_glyph( $svg_font, null === $codepoint ? -1 : $codepoint, $icon_name, $prefix );

		if ( ! $glyph ) {
			return '';
		}

		if ( ! Svg_Guard::is_path( $glyph['d'] ) || $glyph['units'] <= 0 || $glyph['advance'] <= 0 ) {
			return '';
		}

		return self::markup( $glyph['d'], $glyph['advance'], $glyph['units'], $glyph['ascent'] );
	}

	/**
	 * Icon from the path stored in config.json (Fontello keeps one per glyph).
	 *
	 * @param string $config_json config.json.
	 * @param string $icon_name   Icon name.
	 * @param string $prefix      Class prefix.
	 * @return string
	 */
	private static function svg_path_from_config( string $config_json, string $icon_name, string $prefix ): string {
		$data = json_decode( $config_json, true );

		if ( ! is_array( $data ) || empty( $data['glyphs'] ) || ! is_array( $data['glyphs'] ) ) {
			return '';
		}

		$candidates = self::name_candidates( $icon_name, $prefix );

		foreach ( $data['glyphs'] as $glyph ) {
			if ( ! is_array( $glyph ) ) {
				continue;
			}

			$css = isset( $glyph['css'] ) && is_string( $glyph['css'] ) ? $glyph['css'] : '';

			if ( '' === $css || ! in_array( $css, $candidates, true ) ) {
				continue;
			}

			$path = '';

			if ( isset( $glyph['svg'] ) && is_string( $glyph['svg'] ) ) {
				$path = $glyph['svg'];
			} elseif ( isset( $glyph['svg']['path'] ) && is_string( $glyph['svg']['path'] ) ) {
				$path = $glyph['svg']['path'];
			}

			if ( ! Svg_Guard::is_path( $path ) ) {
				return '';
			}

			return self::config_markup( $path, Svg_Guard::side( $glyph['svg']['width'] ?? null, 1000 ) );
		}

		return '';
	}

	/**
	 * Fontello stores uploaded glyph paths in regular SVG coordinates (Y down, 0..1000), so no flip is needed.
	 *
	 * @param string $path  Path data.
	 * @param int    $width Glyph width.
	 * @return string
	 */
	private static function config_markup( string $path, int $width ): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' 1000" fill="currentColor" width="100%" height="100%">'
			. '<path d="' . htmlspecialchars( $path, ENT_QUOTES, 'UTF-8' ) . '" fill="currentColor"></path>'
			. '</svg>';
	}

	/**
	 * SVG font glyphs are baseline relative (Y up), so the flip translates by the font ascent.
	 *
	 * @param string $path    Path data.
	 * @param int    $advance Glyph advance.
	 * @param int    $units   Units per em.
	 * @param int    $ascent  Font ascent.
	 * @return string
	 */
	private static function markup( string $path, int $advance, int $units, int $ascent ): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $advance . ' ' . $units . '" fill="currentColor" width="100%" height="100%">'
			. '<g transform="translate(0,' . $ascent . ') scale(1,-1)">'
			. '<path d="' . htmlspecialchars( $path, ENT_QUOTES, 'UTF-8' ) . '" fill="currentColor"></path>'
			. '</g>'
			. '</svg>';
	}

	/**
	 * Code point of a glyph from config.json.
	 *
	 * @param string $config_json config.json.
	 * @param string $icon_name   Icon name.
	 * @param string $prefix      Class prefix.
	 * @return int|null
	 */
	private static function find_codepoint( string $config_json, string $icon_name, string $prefix ): ?int {
		$data = json_decode( $config_json, true );

		if ( ! is_array( $data ) || empty( $data['glyphs'] ) || ! is_array( $data['glyphs'] ) ) {
			return null;
		}

		$candidates = self::name_candidates( $icon_name, $prefix );

		foreach ( $data['glyphs'] as $glyph ) {
			if ( ! is_array( $glyph ) ) {
				continue;
			}

			$css = isset( $glyph['css'] ) && is_string( $glyph['css'] ) ? $glyph['css'] : '';

			if ( '' === $css || ! in_array( $css, $candidates, true ) ) {
				continue;
			}

			if ( ! isset( $glyph['code'] ) || ! is_numeric( $glyph['code'] ) ) {
				return null;
			}

			return (int) $glyph['code'];
		}

		return null;
	}

	/**
	 * The names an icon can be stored under.
	 *
	 * @param string $icon_name Icon name.
	 * @param string $prefix    Class prefix.
	 * @return string[]
	 */
	private static function name_candidates( string $icon_name, string $prefix ): array {
		$names = array( $icon_name );

		if ( '' !== $prefix && 0 === strpos( $icon_name, $prefix ) ) {
			$names[] = substr( $icon_name, strlen( $prefix ) );
		}

		return array_values(
			array_unique(
				array_filter(
					$names,
					static function ( $name ) {
						return '' !== $name;
					}
				)
			)
		);
	}

	/**
	 * Looks a glyph up by name first, then by code point.
	 *
	 * @param string $svg_font  SVG font text.
	 * @param int    $codepoint Code point, or -1.
	 * @param string $icon_name Icon name.
	 * @param string $prefix    Class prefix.
	 * @return array|null
	 */
	private static function find_glyph( string $svg_font, int $codepoint, string $icon_name, string $prefix ): ?array {
		$index = self::glyph_index( $svg_font );

		foreach ( self::name_candidates( $icon_name, $prefix ) as $name ) {
			if ( isset( $index['by_name'][ $name ] ) ) {
				return $index['by_name'][ $name ];
			}
		}

		if ( $codepoint >= 0 && isset( $index['by_code'][ $codepoint ] ) ) {
			return $index['by_code'][ $codepoint ];
		}

		return null;
	}

	/**
	 * Indexes the glyphs of an SVG font. External entities and network access are off, DOCTYPEs are dropped.
	 *
	 * @param string $svg_font SVG font text.
	 * @return array{by_name: array, by_code: array}
	 */
	private static function glyph_index( string $svg_font ): array {
		$key = md5( $svg_font );

		if ( isset( self::$glyph_indexes[ $key ] ) ) {
			return self::$glyph_indexes[ $key ];
		}

		$index = array(
			'by_name' => array(),
			'by_code' => array(),
		);

		if ( '' === $svg_font || false !== stripos( $svg_font, '<!ENTITY' ) ) {
			self::$glyph_indexes[ $key ] = $index;

			return $index;
		}

		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $document->loadXML( self::strip_doctype( $svg_font ), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( ! $loaded ) {
			self::$glyph_indexes[ $key ] = $index;

			return $index;
		}

		$xpath        = new \DOMXPath( $document );
		$font         = $xpath->query( '//*[local-name()="font"]' )->item( 0 );
		$face         = $xpath->query( '//*[local-name()="font-face"]' )->item( 0 );
		$font_advance = self::positive_int_attribute( $font, 'horiz-adv-x', 1000 );
		$units        = self::positive_int_attribute( $face, 'units-per-em', $font_advance );
		$ascent       = self::font_ascent( $face, $units );
		$count        = 0;

		foreach ( $xpath->query( '//*[local-name()="glyph"]' ) as $node ) {
			if ( ! $node instanceof \DOMElement || ++$count > self::MAX_GLYPHS ) {
				continue;
			}

			$d = $node->getAttribute( 'd' );

			if ( ! Svg_Guard::is_path( $d ) ) {
				continue;
			}

			$record     = array(
				'd'       => $d,
				'units'   => $units,
				'advance' => self::positive_int_attribute( $node, 'horiz-adv-x', $font_advance ),
				'ascent'  => $ascent,
			);
			$glyph_name = $node->getAttribute( 'glyph-name' );
			$code       = self::unicode_codepoint( $node->getAttribute( 'unicode' ) );

			if ( '' !== $glyph_name ) {
				$index['by_name'][ $glyph_name ] = $record;
			}

			if ( null !== $code ) {
				$index['by_code'][ $code ] = $record;
			}
		}

		self::$glyph_indexes[ $key ] = $index;

		return $index;
	}

	/**
	 * Ascent of the font, from `ascent`, else from `descent`, else the em size.
	 *
	 * @param \DOMNode|null $face  font-face element.
	 * @param int           $units Units per em.
	 * @return int
	 */
	private static function font_ascent( $face, int $units ): int {
		if ( ! $face instanceof \DOMElement ) {
			return $units;
		}

		$ascent = $face->getAttribute( 'ascent' );

		if ( '' !== $ascent && is_numeric( $ascent ) && (int) $ascent > 0 ) {
			return min( (int) $ascent, Svg_Guard::MAX_SIDE );
		}

		$descent = $face->getAttribute( 'descent' );

		if ( '' !== $descent && is_numeric( $descent ) ) {
			return max( 1, $units - abs( (int) $descent ) );
		}

		return $units;
	}

	/**
	 * Drops the DOCTYPE so no entity or DTD is ever loaded.
	 *
	 * @param string $svg_font SVG font text.
	 * @return string
	 */
	private static function strip_doctype( string $svg_font ): string {
		$stripped = preg_replace( '/<!DOCTYPE[^>]*>/si', '', $svg_font );

		return is_string( $stripped ) ? $stripped : $svg_font;
	}

	/**
	 * Code point of a one-character unicode attribute.
	 *
	 * @param string $unicode Attribute value.
	 * @return int|null
	 */
	private static function unicode_codepoint( string $unicode ): ?int {
		if ( '' === $unicode || mb_strlen( $unicode, 'UTF-8' ) !== 1 ) {
			return null;
		}

		$code = mb_ord( $unicode, 'UTF-8' );

		return false === $code ? null : $code;
	}

	/**
	 * A positive integer attribute, or the fallback.
	 *
	 * @param \DOMNode|null $node      Element.
	 * @param string        $attribute Attribute name.
	 * @param int           $fallback  Fallback.
	 * @return int
	 */
	private static function positive_int_attribute( $node, string $attribute, int $fallback ): int {
		if ( ! $node instanceof \DOMElement ) {
			return $fallback;
		}

		return Svg_Guard::side( $node->getAttribute( $attribute ), $fallback );
	}
}
