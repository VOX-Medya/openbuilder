<?php
/**
 * Strict checks for icon geometry and inline SVG markup.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pro runs converter output through Elementor's SVG sanitizer, which still lets style, foreignObject,
 * image and anchor elements through. Icon markup here is generated from path data only, so it is
 * validated against a tiny allowlist (svg, g, path) after Elementor's sanitizer has run.
 */
final class Svg_Guard {

	/**
	 * Longest path data string accepted for one glyph.
	 */
	const MAX_PATH_LENGTH = 100000;

	/**
	 * Largest viewBox side accepted.
	 */
	const MAX_SIDE = 100000;

	/**
	 * Allowed attributes per element, each with the pattern its value must match.
	 *
	 * @var array<string, array<string, string>>
	 */
	const ATTRIBUTES = array(
		'svg'  => array(
			'xmlns'       => '~^http://www\.w3\.org/2000/svg$~D',
			'viewbox'     => '~^[0-9]+(\.[0-9]+)? [0-9]+(\.[0-9]+)? [0-9]+(\.[0-9]+)? [0-9]+(\.[0-9]+)?$~D',
			'fill'        => '~^(currentColor|none)$~D',
			'width'       => '~^[0-9]+(\.[0-9]+)?%?$~D',
			'height'      => '~^[0-9]+(\.[0-9]+)?%?$~D',
			'aria-hidden' => '~^true$~D',
		),
		'g'    => array(
			'transform' => '~^(translate|scale)\(-?[0-9]+(\.[0-9]+)?(,-?[0-9]+(\.[0-9]+)?)?\)( (translate|scale)\(-?[0-9]+(\.[0-9]+)?(,-?[0-9]+(\.[0-9]+)?)?\))*$~D',
			'fill'      => '~^(currentColor|none)$~D',
		),
		'path' => array(
			'd'         => '',
			'fill'      => '~^(currentColor|none)$~D',
			'fill-rule' => '~^(nonzero|evenodd)$~D',
			'clip-rule' => '~^(nonzero|evenodd)$~D',
		),
	);

	/**
	 * Whether the text is SVG path data: command letters, numbers, separators and nothing else.
	 *
	 * @param mixed $path Candidate path data.
	 * @return bool
	 */
	public static function is_path( $path ) {
		return is_string( $path )
			&& '' !== $path
			&& strlen( $path ) <= self::MAX_PATH_LENGTH
			&& 1 === preg_match( '/^[MmLlHhVvCcSsQqTtAaZz0-9eE+\-.,\s]+$/D', $path )
			&& 1 === preg_match( '/^\s*[Mm]/', $path );
	}

	/**
	 * A positive integer side length, or the fallback when the value is not one.
	 *
	 * @param mixed $value    Candidate.
	 * @param int   $fallback Fallback.
	 * @return int
	 */
	public static function side( $value, $fallback ) {
		if ( ! is_numeric( $value ) ) {
			return $fallback;
		}
		$value = (int) $value;
		return $value > 0 && $value <= self::MAX_SIDE ? $value : $fallback;
	}

	/**
	 * Sanitizes icon markup: Elementor's sanitizer first, then the strict allowlist.
	 *
	 * @param string $markup SVG markup.
	 * @return string Canonical markup, or an empty string when anything is not allowed.
	 */
	public static function clean( $markup ) {
		if ( ! is_string( $markup ) || '' === $markup || strlen( $markup ) > 4 * self::MAX_PATH_LENGTH ) {
			return '';
		}
		if ( class_exists( '\Elementor\Core\Utils\Svg\Svg_Sanitizer' ) ) {
			$markup = ( new \Elementor\Core\Utils\Svg\Svg_Sanitizer() )->sanitize( $markup );
			if ( ! is_string( $markup ) || '' === $markup ) {
				return '';
			}
		}
		return self::strict( $markup );
	}

	/**
	 * Parses the markup and rebuilds it from allowed elements, attributes and values only.
	 *
	 * @param string $markup SVG markup.
	 * @return string
	 */
	private static function strict( $markup ) {
		if ( false !== stripos( $markup, '<!DOCTYPE' ) || false !== stripos( $markup, '<!ENTITY' ) || false !== strpos( $markup, '<![CDATA[' ) ) {
			return '';
		}
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$loaded   = $document->loadXML( $markup, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $loaded || ! $document->documentElement || 'svg' !== $document->documentElement->tagName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
			return '';
		}
		if ( ! self::check_element( $document->documentElement ) || ! self::only_svg_namespace( $document ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
			return '';
		}
		$out = $document->saveXML( $document->documentElement, LIBXML_NOEMPTYTAG ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
		return is_string( $out ) ? $out : '';
	}

	/**
	 * Whether the only namespaces declared are the XML one and the SVG one (xmlns attributes are not DOM attributes).
	 *
	 * @param \DOMDocument $document Document.
	 * @return bool
	 */
	private static function only_svg_namespace( $document ) {
		$nodes = ( new \DOMXPath( $document ) )->query( '//namespace::*' );
		if ( false === $nodes ) {
			return false;
		}
		foreach ( $nodes as $node ) {
			if ( ! in_array( $node->nodeValue, array( 'http://www.w3.org/XML/1998/namespace', 'http://www.w3.org/2000/svg' ), true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
				return false;
			}
		}
		return true;
	}

	/**
	 * Checks one element and its children.
	 *
	 * @param \DOMElement $element Element.
	 * @return bool
	 */
	private static function check_element( $element ) {
		$name = $element->tagName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
		if ( ! isset( self::ATTRIBUTES[ $name ] ) ) {
			return false;
		}
		foreach ( $element->attributes as $attribute ) {
			$key = $attribute->name;
			if ( ! array_key_exists( $key, self::ATTRIBUTES[ $name ] ) && ! array_key_exists( strtolower( $key ), self::ATTRIBUTES[ $name ] ) ) {
				return false;
			}
			$pattern = self::ATTRIBUTES[ $name ][ array_key_exists( $key, self::ATTRIBUTES[ $name ] ) ? $key : strtolower( $key ) ];
			$value   = $attribute->value;
			if ( 'd' === strtolower( $key ) ? ! self::is_path( $value ) : 1 !== preg_match( $pattern, $value ) ) {
				return false;
			}
		}
		foreach ( $element->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
			if ( XML_ELEMENT_NODE === $child->nodeType ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
				if ( 'path' === $name || ! self::check_element( $child ) ) {
					return false;
				}
			} elseif ( XML_TEXT_NODE !== $child->nodeType || '' !== trim( $child->nodeValue ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
				return false;
			}
		}
		return true;
	}

	/**
	 * Code point of a string that is exactly one valid UTF-8 character. Needs no mbstring.
	 *
	 * @param string $character Text.
	 * @return int|null Null for an empty, longer or invalid string.
	 */
	public static function codepoint( string $character ): ?int {
		if ( 1 !== preg_match( '/^.$/Dsu', $character ) ) {
			return null;
		}
		$bytes = array_values( unpack( 'C*', $character ) );
		$count = count( $bytes );
		$code  = 1 === $count ? $bytes[0] : $bytes[0] & ( 0xff >> ( $count + 1 ) );
		for ( $i = 1; $i < $count; $i++ ) {
			$code = ( $code << 6 ) | ( $bytes[ $i ] & 0x3f );
		}
		return $code;
	}
}
