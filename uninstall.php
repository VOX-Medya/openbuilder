<?php
/**
 * Uninstall: removes OpenBuilder's own options only.
 *
 * Templates, conditions and builder data use the shared format and belong to
 * the site, so they are never deleted here.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! function_exists( 'openbuilder_uninstall_site' ) ) {
	/**
	 * Removes OpenBuilder's own options and transients from the current site.
	 */
	function openbuilder_uninstall_site() {
		// openbuilder_module_defaults stays, so a later reinstall is not taken for an upgrade from a version
		// before 1.2.0. It goes where the premium hooks were on: a reinstall then switches them on again.
		if ( in_array( 'pro-hooks', (array) get_option( 'openbuilder_enabled_modules', array() ), true ) ) {
			delete_option( 'openbuilder_module_defaults' );
		}
		foreach ( array( 'openbuilder_disabled_modules', 'openbuilder_enabled_modules', 'openbuilder_migration_report', 'openbuilder_clear_cache' ) as $option ) {
			delete_option( $option );
		}
		delete_transient( 'openbuilder_user_count' );
		delete_metadata( 'user', 0, $GLOBALS['wpdb']->get_blog_prefix() . 'openbuilder_snippets_notice_dismissed', '', true );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $openbuilder_site_id ) {
		switch_to_blog( $openbuilder_site_id );
		openbuilder_uninstall_site();
		restore_current_blog();
	}
} else {
	openbuilder_uninstall_site();
}
