<?php
/**
 * Compatibility layer.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat;

use OpenBuilder\DynamicTags\Module as DynamicTagsModule;
use OpenBuilder\Environment;
use OpenBuilder\Features\CustomAttributes;
use OpenBuilder\Features\CustomCss;
use OpenBuilder\Library\Module as LibraryModule;
use OpenBuilder\Modules;
use OpenBuilder\Support\Categories;
use OpenBuilder\Support\Frontend;
use OpenBuilder\Widgets\Registry;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilderModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the parts that take over saved premium content.
 *
 * This class is only constructed when the premium add-on is not active
 * (see Environment::compat_enabled()), so nothing here can register a second
 * copy of a widget, document type or table.
 */
class Compat {

	/**
	 * Module registry.
	 *
	 * @var Modules
	 */
	private $modules;

	/**
	 * Dynamic tags module.
	 *
	 * @var DynamicTagsModule|null
	 */
	private $dynamic_tags = null;

	/**
	 * Constructor.
	 *
	 * @param Modules $modules Module registry.
	 */
	public function __construct( Modules $modules ) {
		$this->modules = $modules;
	}

	/**
	 * Starts the enabled modules.
	 */
	public function register() {
		if ( Environment::is_premium_active() ) {
			return; // Defensive: never run next to the premium add-on.
		}

		Categories::register();
		Frontend::register();
		( new Theme_Compat() )->register();

		if ( $this->modules->is_active( 'pro-hooks' ) ) {
			( new ProHooks() )->register();
		}

		if ( $this->modules->is_active( 'custom-css' ) ) {
			( new CustomCss() )->register();
		}

		if ( $this->modules->is_active( 'custom-attributes' ) ) {
			( new CustomAttributes() )->register();
		}

		if ( $this->modules->is_active( 'template-library' ) ) {
			( new LibraryModule() )->register();
		}

		// Always built: every family follows its own switch on the Modules screen (see Registry::families()).
		( new Registry() )->register();
		( new Experiments() )->register();

		if ( $this->modules->is_active( 'dynamic-tags' ) || $this->modules->is_active( 'theme-builder' ) ) {
			// Theme widgets depend on these tags, so they load with the theme builder too.
			$this->dynamic_tags = new DynamicTagsModule();
		}

		if ( $this->modules->is_active( 'theme-builder' ) ) {
			// Elementor's sidebar "Theme Builder": our screen instead of the free plugin's upgrade page.
			add_filter(
				'elementor/editor-one/menu/theme_builder_url',
				function () {
					return admin_url( 'admin.php?page=openbuilder-theme-builder' );
				}
			);

			// Elementor's own services (preview, documents) exist from `elementor/init`.
			if ( did_action( 'elementor/init' ) ) {
				ThemeBuilderModule::instance();
			} else {
				add_action(
					'elementor/init',
					function () {
						ThemeBuilderModule::instance();
					}
				);
			}
		}
	}

	/**
	 * Whether the theme builder is running.
	 *
	 * @return bool
	 */
	public function has_theme_builder() {
		return $this->modules->is_active( 'theme-builder' );
	}
}
