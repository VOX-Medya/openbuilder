<?php
/**
 * Plugin Name:       OpenBuilder
 * Description:       Free and open-source theme builder, forms and popups for Elementor. Keeps sites built with the premium add-on working after it is switched off.
 * Version:           1.2.2
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Elementor requires at least: 3.30.0
 * Elementor tested up to: 4.4.3
 * Author:            Mehmet Aksoy
 * Author URI:        https://mehmetaksoy.dev/open-source/#openbuilder
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       openbuilder
 * Domain Path:       /languages
 * Update URI:        https://github.com/VOX-Medya/openbuilder
 *
 * OpenBuilder is an independent project. It is not affiliated with, endorsed by or
 * sponsored by Elementor Ltd. "Elementor" is a trademark of Elementor Ltd.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OPENBUILDER_VERSION', '1.2.2' );
define( 'OPENBUILDER_FILE', __FILE__ );
define( 'OPENBUILDER_PATH', plugin_dir_path( __FILE__ ) );
define( 'OPENBUILDER_URL', plugin_dir_url( __FILE__ ) );
// Lowest Elementor on which the front end, admin and editor were checked clean with every widget (2026-12-14).
define( 'OPENBUILDER_MIN_ELEMENTOR', '3.30.0' );
// Where "Mehmet Aksoy" links go: the project's page on mehmetaksoy.dev.
if ( ! defined( 'OPENBUILDER_AUTHOR_URL' ) ) {
	define( 'OPENBUILDER_AUTHOR_URL', 'https://mehmetaksoy.dev/open-source/#openbuilder' );
}

// Where "Support the project" links go. Define it as '' in wp-config.php to hide those links.
if ( ! defined( 'OPENBUILDER_DONATE_URL' ) ) {
	define( 'OPENBUILDER_DONATE_URL', 'https://buymeacoffee.com/mehmetaksoy' );
}

require_once OPENBUILDER_PATH . 'src/Autoloader.php';
\OpenBuilder\Autoloader::register();

\OpenBuilder\Support\CacheReset::register();
add_action( 'plugins_loaded', array( \OpenBuilder\Plugin::class, 'boot' ), 20 );
