<?php
/**
 * Secure inline SVG renderer for Elementor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves generated SVG assets and returns them through Elementor's render callback.
 */
final class Mx_Svg_Renderer {

	/**
	 * In-request SVG file cache.
	 *
	 * @var array<string,string>
	 */
	private static $svg_cache = array();

	/**
	 * Elementor render_callback implementation.
	 *
	 * @param array  $icon       Elementor icon value.
	 * @param array  $attributes Safe root attributes from Elementor.
	 * @param string $tag        Ignored: MX Icons use a fixed <i> wrapper for Elementor styling compatibility.
	 * @return string
	 */
	public static function render_icon( $icon, $attributes = array(), $tag = 'i' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( defined( 'MX_ICONS_FOR_ELEMENTOR_VERSION' ) || ! is_array( $icon ) || empty( $icon['library'] ) || empty( $icon['value'] ) ) {
			return '';
		}

		$library = (string) $icon['library'];
		if ( ! preg_match( '/^mx-icons-([a-z0-9-]+)$/', $library, $match ) ) {
			return '';
		}

		$variant = $match[1];
		if ( ! Mx_Icon_Library::has_variant( $variant ) ) {
			return '';
		}

		$value = is_string( $icon['value'] ) ? $icon['value'] : '';
		if ( false !== strpos( $value, '..' ) || false !== strpos( $value, '/' ) || false !== strpos( $value, '\\' ) ) {
			return '';
		}
		if ( ! preg_match( '/(?:^|\s)mx-icon-([a-z0-9-]+)(?:\s|$)/', $value, $slug_match ) ) {
			return '';
		}
		$slug = $slug_match[1];

		$svg = self::load_svg( $variant, $slug );
		if ( '' === $svg ) {
			return '';
		}

		$svg = self::merge_root_attributes( $svg, $library, $slug, array() );
		if ( '' === $svg ) {
			return '';
		}

		return self::wrap_svg( $svg, $library, $slug, is_array( $attributes ) ? $attributes : array() );
	}

	/**
	 * Load one generated SVG while confining resolution to its variant directory.
	 *
	 * @param string $variant Variant slug.
	 * @param string $slug    Icon slug.
	 * @return string
	 */
	private static function load_svg( $variant, $slug ) {
		if ( ! Mx_Icon_Library::has_variant( $variant ) || ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
			return '';
		}

		$key = $variant . '/' . $slug;
		if ( isset( self::$svg_cache[ $key ] ) ) {
			return self::$svg_cache[ $key ];
		}

		$base      = OPENBUILDER_PATH . 'assets/mx-icons/icons/' . $variant;
		$file      = $base . '/' . $slug . '.svg';
		$real_base = realpath( $base );
		$real_file = realpath( $file );
		if ( false === $real_base || false === $real_file ) {
			return '';
		}

		$prefix = rtrim( $real_base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		if ( 0 !== strpos( $real_file, $prefix ) || ! is_readable( $real_file ) ) {
			return '';
		}

		$contents = file_get_contents( $real_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local generated asset only.
		if ( false === $contents || 0 !== strpos( ltrim( $contents ), '<svg' ) ) {
			return '';
		}

		self::$svg_cache[ $key ] = $contents;

		return $contents;
	}

	/**
	 * Wrap the SVG in Elementor's font-icon element so persistent widget color rules
	 * target color/currentColor as well as SVG fill rules.
	 *
	 * @param string $svg        Rendered SVG markup.
	 * @param string $library    Validated Elementor library identifier.
	 * @param string $slug       Validated icon slug.
	 * @param array  $attributes Attributes supplied by Elementor.
	 * @return string
	 */
	private static function wrap_svg( $svg, $library, $slug, $attributes ) {
		$classes         = array( $library, 'mx-icon-' . $slug );
		$safe_attributes = array();

		foreach ( $attributes as $name => $value ) {
			$name = strtolower( (string) $name );
			if ( 'class' === $name ) {
				$incoming = is_array( $value ) ? $value : preg_split( '/\s+/', (string) $value );
				foreach ( $incoming as $class_name ) {
					$class_name = sanitize_html_class( (string) $class_name );
					if ( '' !== $class_name ) {
						$classes[] = $class_name;
					}
				}
				continue;
			}

			if ( in_array( $name, array( 'aria-hidden', 'aria-label', 'role', 'focusable', 'tabindex', 'title' ), true ) || 0 === strpos( $name, 'data-' ) ) {
				if ( is_scalar( $value ) ) {
					$safe_attributes[ $name ] = (string) $value;
				}
			}
		}

		$classes                  = array_values( array_unique( array_filter( $classes ) ) );
		$safe_attributes['class'] = implode( ' ', $classes );
		$preferred                = array( 'class', 'aria-hidden', 'aria-label', 'role', 'focusable', 'tabindex', 'title' );
		$ordered                  = array();

		foreach ( $preferred as $name ) {
			if ( array_key_exists( $name, $safe_attributes ) ) {
				$ordered[ $name ] = $safe_attributes[ $name ];
				unset( $safe_attributes[ $name ] );
			}
		}

		ksort( $safe_attributes );
		$ordered += $safe_attributes;
		$parts    = array();

		foreach ( $ordered as $name => $value ) {
			$parts[] = $name . '="' . esc_attr( $value ) . '"';
		}

		return '<i ' . implode( ' ', $parts ) . '>' . $svg . '</i>';
	}

	/**
	 * Merge a strict allowlist of Elementor attributes into the generated SVG root.
	 *
	 * @param string $svg        Generated SVG markup.
	 * @param string $library    Validated Elementor library identifier.
	 * @param string $slug       Validated icon slug.
	 * @param array  $attributes Root attributes supplied by Elementor.
	 * @return string
	 */
	private static function merge_root_attributes( $svg, $library, $slug, $attributes ) {
		if ( ! preg_match( '/^\s*<svg\s+([^>]*)>/', $svg, $root_match ) ) {
			return '';
		}

		$root_attributes = array();
		if ( preg_match_all( '/([A-Za-z_:][A-Za-z0-9:._-]*)="([^"]*)"/', $root_match[1], $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				$root_attributes[ $match[1] ] = html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' );
			}
		}

		$classes = array( 'mx-icons-svg', $library, 'mx-icon-' . $slug );
		if ( isset( $root_attributes['class'] ) ) {
			$classes = array_merge( $classes, preg_split( '/\s+/', trim( $root_attributes['class'] ) ) );
			unset( $root_attributes['class'] );
		}

		foreach ( $attributes as $name => $value ) {
			$name = strtolower( (string) $name );
			if ( 'class' === $name ) {
				$incoming = is_array( $value ) ? $value : preg_split( '/\s+/', (string) $value );
				foreach ( $incoming as $class_name ) {
					$class_name = sanitize_html_class( (string) $class_name );
					if ( '' !== $class_name ) {
						$classes[] = $class_name;
					}
				}
				continue;
			}

			if ( in_array( $name, array( 'aria-hidden', 'aria-label', 'role', 'focusable', 'tabindex', 'title' ), true ) || 0 === strpos( $name, 'data-' ) ) {
				if ( is_scalar( $value ) ) {
					$root_attributes[ $name ] = (string) $value;
				}
			}
		}

		$classes                  = array_values( array_unique( array_filter( $classes ) ) );
		$root_attributes['class'] = implode( ' ', $classes );
		$preferred                = array( 'class', 'viewBox', 'xmlns', 'width', 'height', 'aria-hidden', 'aria-label', 'role', 'focusable', 'tabindex', 'title' );
		$ordered                  = array();

		foreach ( $preferred as $name ) {
			if ( array_key_exists( $name, $root_attributes ) ) {
				$ordered[ $name ] = $root_attributes[ $name ];
				unset( $root_attributes[ $name ] );
			}
		}

		ksort( $root_attributes );
		$ordered += $root_attributes;
		$parts    = array();

		foreach ( $ordered as $name => $value ) {
			$parts[] = $name . '="' . esc_attr( $value ) . '"';
		}

		$new_root = '<svg ' . implode( ' ', $parts ) . '>';

		return preg_replace( '/^\s*<svg\s+[^>]*>/', $new_root, $svg, 1 );
	}
}
