<?php
/**
 * Inline SVG renderer of the bundled icon sets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Icons\Icon_Sets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor render_callback: reads one generated SVG file and returns it inline, so a
 * page carries only the icons it uses. No font, sprite or stylesheet is loaded.
 */
final class Svg_Renderer {

	/**
	 * In-request SVG file cache, "variant/slug" => markup.
	 *
	 * @var array<string, string>
	 */
	private static $svg_cache = array();

	/**
	 * Attributes from Elementor that may be copied to the wrapper.
	 */
	const SAFE_ATTRIBUTES = array( 'aria-hidden', 'aria-label', 'role', 'focusable', 'tabindex', 'title' );

	/**
	 * Elementor render_callback implementation.
	 *
	 * Works whether the set's module is on or off: switching a set off only hides it
	 * from the picker (see Library).
	 *
	 * @param mixed  $icon       Elementor icon value: library and value.
	 * @param mixed  $attributes Attributes from Elementor for the icon element.
	 * @param string $tag        Ignored: the wrapper is always <i>, the element Elementor's icon styles target.
	 * @return string Markup, or '' for an unknown or invalid icon.
	 */
	public static function render_icon( $icon, $attributes = array(), $tag = 'i' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$key = self::parse( $icon );
		if ( ! $key ) {
			return '';
		}

		$svg = self::load_svg( $key['variant'], $key['slug'] );
		if ( '' === $svg ) {
			return '';
		}

		$svg = self::prepare_root( $svg );
		if ( '' === $svg ) {
			return '';
		}

		return self::wrap( $svg, Catalog::library( $key['variant'] ), $key['slug'], is_array( $attributes ) ? $attributes : array() );
	}

	/**
	 * Validated variant and slug of a saved icon.
	 *
	 * @param mixed $icon Elementor icon value.
	 * @return array{variant: string, slug: string}|null
	 */
	public static function parse( $icon ) {
		if ( ! is_array( $icon ) || empty( $icon['library'] ) || empty( $icon['value'] ) || ! is_string( $icon['value'] ) ) {
			return null;
		}

		$variant = Catalog::variant_of( $icon['library'] );
		if ( '' === $variant ) {
			return null;
		}

		$value = $icon['value'];
		if ( false !== strpos( $value, '..' ) || false !== strpos( $value, '/' ) || false !== strpos( $value, '\\' ) || false !== strpos( $value, "\0" ) ) {
			return null;
		}
		if ( ! preg_match( '/(?:^|\s)' . preg_quote( Catalog::ICON_PREFIX, '/' ) . '(' . Catalog::SLUG_PATTERN . ')(?:\s|$)/', $value, $match ) ) {
			return null;
		}

		return array(
			'variant' => $variant,
			'slug'    => $match[1],
		);
	}

	/**
	 * Loads one generated SVG, confined to its variant folder.
	 *
	 * @param string $variant Variant name.
	 * @param string $slug    Icon name.
	 * @return string Markup, or '' when the icon does not exist.
	 */
	public static function load_svg( $variant, $slug ) {
		$data = Catalog::variant( $variant );
		if ( ! $data || ! is_string( $slug ) || ! preg_match( '/^' . Catalog::SLUG_PATTERN . '$/', $slug ) ) {
			return '';
		}

		$key = $variant . '/' . $slug;
		if ( isset( self::$svg_cache[ $key ] ) ) {
			return self::$svg_cache[ $key ];
		}

		$base      = Catalog::path( $data['set'] ) . 'icons/' . $variant;
		$real_base = realpath( $base );
		$real_file = realpath( $base . '/' . $slug . '.svg' );
		if ( false === $real_base || false === $real_file ) {
			return '';
		}

		$prefix = rtrim( $real_base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		if ( 0 !== strpos( $real_file, $prefix ) || ! is_file( $real_file ) || ! is_readable( $real_file ) ) {
			return '';
		}

		$contents = file_get_contents( $real_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local generated asset only.
		if ( false === $contents ) {
			return '';
		}
		$contents = trim( $contents );
		if ( 0 !== strpos( $contents, '<svg ' ) || '</svg>' !== substr( $contents, -6 ) ) {
			return '';
		}

		self::$svg_cache[ $key ] = $contents;

		return $contents;
	}

	/**
	 * Adds the size and accessibility attributes to the SVG root. The files carry no
	 * size, and the front end loads no stylesheet, so the icon is 1em square and
	 * follows the font size Elementor's icon controls set.
	 *
	 * @param string $svg Generated SVG markup.
	 * @return string
	 */
	private static function prepare_root( $svg ) {
		if ( ! preg_match( '/^<svg\s([^>]*)>/', $svg, $root_match ) ) {
			return '';
		}

		$attributes = array();
		if ( preg_match_all( '/([A-Za-z_:][A-Za-z0-9:._-]*)="([^"]*)"/', $root_match[1], $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$attributes[ $match[1] ] = html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' );
			}
		}
		unset( $attributes['class'], $attributes['width'], $attributes['height'], $attributes['style'] );

		$ordered = array(
			'class'       => 'ob-iconset-svg',
			'xmlns'       => isset( $attributes['xmlns'] ) ? $attributes['xmlns'] : 'http://www.w3.org/2000/svg',
			'viewBox'     => isset( $attributes['viewBox'] ) ? $attributes['viewBox'] : '',
			'width'       => '1em',
			'height'      => '1em',
			'aria-hidden' => 'true',
			'focusable'   => 'false',
		);
		if ( '' === $ordered['viewBox'] ) {
			return '';
		}
		unset( $attributes['xmlns'], $attributes['viewBox'] );
		ksort( $attributes );
		$ordered += $attributes;

		$parts = array();
		foreach ( $ordered as $name => $value ) {
			$parts[] = $name . '="' . esc_attr( $value ) . '"';
		}

		return '<svg ' . implode( ' ', $parts ) . '>' . substr( $svg, strlen( $root_match[0] ) );
	}

	/**
	 * Wraps the SVG in the <i> element Elementor's icon styles target, with the
	 * library and icon classes and a strict allowlist of Elementor's attributes.
	 *
	 * @param string $svg        Prepared SVG markup.
	 * @param string $library    Validated library name.
	 * @param string $slug       Validated icon name.
	 * @param array  $attributes Attributes supplied by Elementor.
	 * @return string
	 */
	private static function wrap( $svg, $library, $slug, $attributes ) {
		$classes = array( $library, Catalog::ICON_PREFIX . $slug );
		$safe    = array();

		foreach ( $attributes as $name => $value ) {
			$name = strtolower( (string) $name );
			if ( 'class' === $name ) {
				$incoming = is_array( $value ) ? $value : preg_split( '/\s+/', (string) $value );
				foreach ( (array) $incoming as $class_name ) {
					$class_name = sanitize_html_class( is_scalar( $class_name ) ? (string) $class_name : '' );
					if ( '' !== $class_name ) {
						$classes[] = $class_name;
					}
				}
				continue;
			}
			if ( ( in_array( $name, self::SAFE_ATTRIBUTES, true ) || preg_match( '/^data-[a-z0-9_.-]+$/', $name ) ) && is_scalar( $value ) ) {
				$safe[ $name ] = (string) $value;
			}
		}

		$ordered = array( 'class' => implode( ' ', array_values( array_unique( $classes ) ) ) );
		foreach ( self::SAFE_ATTRIBUTES as $name ) {
			if ( array_key_exists( $name, $safe ) ) {
				$ordered[ $name ] = $safe[ $name ];
				unset( $safe[ $name ] );
			}
		}
		ksort( $safe );
		$ordered += $safe;

		$parts = array();
		foreach ( $ordered as $name => $value ) {
			$parts[] = $name . '="' . esc_attr( $value ) . '"';
		}

		return '<i ' . implode( ' ', $parts ) . '>' . $svg . '</i>';
	}

	/**
	 * Forgets the loaded files (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$svg_cache = array();
	}
}
