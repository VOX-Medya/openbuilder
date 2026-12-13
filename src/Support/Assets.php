<?php
/**
 * URLs of OpenBuilder's own scripts and stylesheets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serves the minified copy of a script or stylesheet (name.min.js, name.min.css,
 * written by `npm run build`) unless SCRIPT_DEBUG is on, so the readable source
 * is what a developer sees while debugging.
 */
final class Assets {

	/**
	 * URL of an asset file.
	 *
	 * @param string    $path  Path from the plugin folder, for example assets/js/admin.js.
	 * @param bool|null $debug Whether to serve the source; null follows SCRIPT_DEBUG.
	 * @return string Minified copy's URL when it exists and debugging is off, otherwise the file's own URL.
	 */
	public static function src( $path, $debug = null ) {
		if ( null === $debug ) {
			$debug = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;
		}
		if ( ! $debug ) {
			$min = preg_replace( '/(?<!\.min)\.(js|css)$/', '.min.$1', $path );
			if ( $min !== $path && is_readable( OPENBUILDER_PATH . $min ) ) {
				$path = $min;
			}
		}
		return OPENBUILDER_URL . $path;
	}
}
