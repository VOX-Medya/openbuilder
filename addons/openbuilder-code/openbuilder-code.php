<?php
/**
 * Plugin Name:       OpenBuilder Code
 * Description:       Adds the Custom Code module to the WordPress.org edition of OpenBuilder: head and body snippets with display conditions. Not needed with OpenBuilder from GitHub, which already contains it.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Requires Plugins:  elementor, openbuilder
 * Author:            Mehmet Aksoy
 * Author URI:        https://mehmetaksoy.dev/open-source/#openbuilder
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Update URI:        https://github.com/VOX-Medya/openbuilder
 * Text Domain:       openbuilder-code
 * Domain Path:       /languages
 *
 * The module's own files are not kept here: tools/build-code-addon.sh copies them from OpenBuilder's src
 * folder, so both editions run the same code. They keep OpenBuilder's text domain; the translations travel
 * in this plugin's domain and are found through OpenBuilder's fallback domains.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// OpenBuilder starts at priority 20.
add_action(
	'plugins_loaded',
	static function () {
		// Without OpenBuilder there is nothing to extend; versions before 1.2.1 and the GitHub edition have the module.
		if ( ! is_callable( array( '\OpenBuilder\Modules', 'has_custom_code' ) ) || \OpenBuilder\Modules::has_custom_code() ) {
			return;
		}

		spl_autoload_register(
			static function ( $class_name ) {
				if ( 0 !== strpos( $class_name, 'OpenBuilder\\' ) ) {
					return;
				}
				$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, 12 ) ) . '.php';
				if ( is_readable( $file ) ) {
					require_once $file;
				}
			}
		);

		add_filter(
			'openbuilder/modules/statuses',
			static function ( $statuses ) {
				$statuses['custom-code'] = 'stable';
				return $statuses;
			}
		);

		add_filter(
			'openbuilder/modules',
			static function ( $definitions ) {
				$definitions['custom-code'] = array(
					'title'       => __( 'Custom Code', 'openbuilder' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
					'description' => __( 'Code snippets in the head or body, with display conditions.', 'openbuilder' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
					'icon'        => 'code',
					'tone'        => 'rose',
					'status'      => 'stable',
				);
				return $definitions;
			}
		);

		add_filter(
			'openbuilder/widgets/families',
			static function ( $families ) {
				if ( ( new \OpenBuilder\Modules() )->is_active( 'custom-code' ) ) {
					$families['CustomCode'] = ( include __DIR__ . '/src/Widgets/CustomCode/family.php' );
				}
				return $families;
			}
		);

		add_filter(
			'openbuilder/kit/components',
			static function ( $components ) {
				$components[] = new \OpenBuilder\ThemeBuilder\Kit\Components\CustomCode\Component();
				return $components;
			}
		);

		add_filter(
			'openbuilder/i18n/fallback_domains',
			static function ( $domains ) {
				array_unshift( $domains, 'openbuilder-code' );
				return $domains;
			}
		);
	},
	5
);
