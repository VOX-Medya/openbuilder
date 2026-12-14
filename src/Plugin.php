<?php
/**
 * Main plugin class.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder;

use OpenBuilder\Admin\Admin;
use OpenBuilder\Admin\Rest;
use OpenBuilder\Compat\Compat;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots OpenBuilder once Elementor is available.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Compatibility layer, when loaded.
	 *
	 * @var Compat|null
	 */
	private $compat = null;

	/**
	 * Module registry.
	 *
	 * @var Modules
	 */
	private $modules;

	/**
	 * Returns the instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Entry point, hooked to `plugins_loaded`.
	 */
	public static function boot() {
		self::instance()->init();
	}

	/**
	 * Wires everything up.
	 */
	private function init() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		Support\I18n::register();

		$this->modules = new Modules();

		if ( is_admin() ) {
			( new Admin( $this->modules ) )->register();
		}
		( new Rest( $this->modules ) )->register();

		if ( ! Environment::is_elementor_loaded() ) {
			add_action( 'admin_notices', array( $this, 'notice_elementor_missing' ) );
			return;
		}

		if ( version_compare( Environment::elementor_version(), OPENBUILDER_MIN_ELEMENTOR, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_elementor_outdated' ) );
			return;
		}

		if ( Environment::compat_enabled() ) {
			$this->compat = new Compat( $this->modules );
			$this->compat->register();
		}

		/**
		 * Fires after OpenBuilder has loaded.
		 *
		 * @param Plugin $plugin The plugin instance.
		 */
		do_action( 'openbuilder/loaded', $this );
	}

	/**
	 * Loads translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'openbuilder', false, dirname( plugin_basename( OPENBUILDER_FILE ) ) . '/languages' );
	}

	/**
	 * Compatibility layer, or null when it is off.
	 *
	 * @return Compat|null
	 */
	public function compat() {
		return $this->compat;
	}

	/**
	 * Module registry.
	 *
	 * @return Modules
	 */
	public function modules() {
		return $this->modules;
	}

	/**
	 * Admin notice: Elementor is missing.
	 */
	public function notice_elementor_missing() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'OpenBuilder needs the free Elementor plugin. Install and activate Elementor to use it.', 'openbuilder' )
		);
	}

	/**
	 * Admin notice: Elementor is too old.
	 */
	public function notice_elementor_outdated() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: minimum Elementor version. */
					__( 'OpenBuilder needs Elementor %s or newer and stays switched off until then. Your templates and settings are kept. Please update Elementor.', 'openbuilder' ),
					OPENBUILDER_MIN_ELEMENTOR
				)
			)
		);
	}
}
