<?php
/**
 * Template functions themes call to print locations.
 *
 * These are global, unprefixed functions on purpose: themes such as Hello,
 * Astra or GeneratePress call them by these exact names. They are only
 * declared when no other plugin declared them first.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'elementor_theme_do_location' ) ) {
	/**
	 * Prints the templates assigned to a location.
	 *
	 * @param string $location Location name, for example "header".
	 * @return bool Whether anything was printed.
	 */
	function elementor_theme_do_location( $location ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared API name.
		return \OpenBuilder\ThemeBuilder\Module::instance()->get_locations_manager()->do_location( $location );
	}
}

if ( ! function_exists( 'elementor_location_exits' ) ) {
	/**
	 * Whether a location is registered, optionally with a matching template.
	 *
	 * @param string $location    Location name.
	 * @param bool   $check_match Also require a template.
	 * @return bool
	 */
	function elementor_location_exits( $location, $check_match = false ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Shared API name.
		return \OpenBuilder\ThemeBuilder\Module::instance()->get_locations_manager()->location_exits( $location, $check_match );
	}
}

/**
 * OpenBuilder's own, prefixed alias.
 *
 * @param string $location Location name.
 * @return bool
 */
function openbuilder_do_location( $location ) {
	return \OpenBuilder\ThemeBuilder\Module::instance()->get_locations_manager()->do_location( $location );
}
