<?php
/**
 * Safe reading of what a kit brings.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helpers for components that read files and values from an uploaded kit.
 *
 * A kit is untrusted. Files are found only inside the folder the kit was extracted to, read as plain JSON
 * (never unserialized, never included) and capped in size. Values are cut down to what a field can hold.
 */
final class Safe_Input {

	/**
	 * Largest JSON file a component reads, in bytes.
	 */
	const MAX_JSON_BYTES = 5242880;

	/**
	 * Deepest JSON nesting accepted.
	 */
	const MAX_JSON_DEPTH = 64;

	/**
	 * Absolute path of a file inside the extracted kit.
	 *
	 * The relative path is made of letters, digits, dots, dashes and underscores in segments separated by
	 * a slash; a segment never starts with a dot. The real path must stay inside the extracted folder and
	 * the file must not be a link.
	 *
	 * @param array  $data     Runner data with `extracted_directory_path`.
	 * @param string $relative Path inside the kit, for example `custom-code.json`.
	 * @return string
	 * @throws \InvalidArgumentException When the path is not allowed or the file is not there.
	 */
	public static function kit_path( array $data, $relative ) {
		$relative = (string) $relative;
		if ( ! self::is_safe_relative_path( $relative ) ) {
			throw new \InvalidArgumentException( 'The path in the kit is not valid.' );
		}
		if ( empty( $data['extracted_directory_path'] ) || ! is_string( $data['extracted_directory_path'] ) ) {
			throw new \InvalidArgumentException( 'The kit has not been extracted.' );
		}

		$root = realpath( $data['extracted_directory_path'] );
		if ( false === $root ) {
			throw new \InvalidArgumentException( 'The kit has not been extracted.' );
		}

		$candidate = rtrim( $data['extracted_directory_path'], '/\\' ) . '/' . $relative;
		if ( is_link( $candidate ) ) {
			throw new \InvalidArgumentException( 'The kit holds a link where a file belongs.' );
		}
		$real = realpath( $candidate );
		if ( false === $real || ! is_file( $real ) || 0 !== strpos( $real, rtrim( $root, '/\\' ) . DIRECTORY_SEPARATOR ) ) {
			throw new \InvalidArgumentException( 'The file is missing from the kit.' );
		}

		return $real;
	}

	/**
	 * Whether a relative path is plain: no `..`, no absolute start, no hidden segment, only safe characters.
	 *
	 * @param string $relative Path.
	 * @return bool
	 */
	public static function is_safe_relative_path( $relative ) {
		$relative = (string) $relative;
		if ( '' === $relative || strlen( $relative ) > 200 ) {
			return false;
		}
		return 1 === preg_match( '/^[A-Za-z0-9_-][A-Za-z0-9_.-]*(?:\/[A-Za-z0-9_-][A-Za-z0-9_.-]*)*$/', $relative ) && false === strpos( $relative, '..' );
	}

	/**
	 * Reads a JSON file of the kit.
	 *
	 * @param array  $data     Runner data.
	 * @param string $relative Path inside the kit, with the `.json` extension.
	 * @return array Decoded content (an object or a list).
	 * @throws \InvalidArgumentException When the file cannot be read, is too large or is not JSON.
	 */
	public static function read_json( array $data, $relative ) {
		$path = self::kit_path( $data, $relative );
		$size = filesize( $path );
		if ( false === $size || $size > self::MAX_JSON_BYTES ) {
			throw new \InvalidArgumentException( 'The file in the kit is too large.' );
		}

		$raw = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the extracted kit, not a URL.
		if ( ! is_string( $raw ) ) {
			throw new \InvalidArgumentException( 'The file in the kit could not be read.' );
		}

		$decoded = json_decode( $raw, true, self::MAX_JSON_DEPTH );
		if ( ! is_array( $decoded ) ) {
			throw new \InvalidArgumentException( 'The file in the kit is not valid JSON.' );
		}
		return $decoded;
	}

	/**
	 * A slug: lower case letters, digits, dashes and underscores.
	 *
	 * @param mixed $value Value.
	 * @param int   $max   Longest accepted length.
	 * @return string Empty when the value is not a slug.
	 */
	public static function slug( $value, $max = 64 ) {
		if ( ! is_string( $value ) || strlen( $value ) > $max || ! preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $value ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * Plain single-line text: valid UTF-8, no tags, no control characters, cut to a length.
	 *
	 * @param mixed $value Value.
	 * @param int   $max   Longest accepted length in characters.
	 * @return string
	 */
	public static function text( $value, $max = 200 ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$text = sanitize_text_field( (string) $value );
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * A positive integer ID; zero for anything else.
	 *
	 * @param mixed $value Value.
	 * @return int
	 */
	public static function id( $value ) {
		if ( is_int( $value ) ) {
			return $value > 0 ? $value : 0;
		}
		if ( is_string( $value ) && preg_match( '/^[1-9][0-9]{0,18}$/', $value ) ) {
			return (int) $value;
		}
		return 0;
	}

	/**
	 * A boolean from a JSON value or a form string; null when it is neither.
	 *
	 * @param mixed $value Value.
	 * @return bool|null
	 */
	public static function bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( 1 === $value || '1' === $value || 'true' === $value ) {
			return true;
		}
		if ( 0 === $value || '0' === $value || 'false' === $value ) {
			return false;
		}
		return null;
	}
}
