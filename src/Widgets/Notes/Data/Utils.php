<?php
/**
 * Small helpers of the Notes REST API.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helpers.
 */
class Utils {

	/**
	 * Whether a value is an absolute URL or a path.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function validate_url_or_relative_url( $value ) {
		if ( ! is_string( $value ) ) {
			return false;
		}

		if ( filter_var( $value, FILTER_VALIDATE_URL ) ) {
			return true;
		}

		return (bool) filter_var( 'https://example.com/' . ltrim( $value, '/' ), FILTER_VALIDATE_URL );
	}
}
