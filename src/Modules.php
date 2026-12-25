<?php
/**
 * Module registry: which OpenBuilder features are switched on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder;

use OpenBuilder\Widgets\Icons\Icon_Sets\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the list of modules and their on/off state.
 */
final class Modules {

	/**
	 * Modules the user switched off (all modules that are on by default).
	 */
	const OPTION = 'openbuilder_disabled_modules';

	/**
	 * Modules the user switched on (only modules that are off by default).
	 */
	const ENABLED_OPTION = 'openbuilder_enabled_modules';

	/**
	 * Modules that are off on a fresh install until the user switches them on.
	 */
	const DEFAULT_OFF = array( 'icons-tabler', 'icons-phosphor', 'pro-hooks' );

	/**
	 * Remembers that settle_defaults() has run on this site.
	 */
	const DEFAULTS_OPTION = 'openbuilder_module_defaults';

	/**
	 * Module definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function definitions() {
		$definitions = array(
			'theme-builder'     => array(
				'title'       => __( 'Theme Builder', 'openbuilder' ),
				'description' => __( 'Headers, footers, single and archive templates with display conditions.', 'openbuilder' ),
				'icon'        => 'theme-builder',
				'tone'        => 'lavender',
				'status'      => 'stable',
			),
			'dynamic-tags'      => array(
				'title'       => __( 'Dynamic Tags', 'openbuilder' ),
				'description' => __( 'Post, archive and site data inside any widget field.', 'openbuilder' ),
				'icon'        => 'tag',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'widgets'           => array(
				'title'       => __( 'Premium Widgets', 'openbuilder' ),
				'description' => __( 'Menus, post lists, sliders, galleries, loop grids, WooCommerce and atomic widgets, with the names your pages already use. Forms, popups, effects, custom code and fonts have their own switches.', 'openbuilder' ),
				'icon'        => 'widget',
				'tone'        => 'mint',
				'status'      => 'stable',
			),
			'custom-css'        => array(
				'title'       => __( 'Custom CSS', 'openbuilder' ),
				'description' => __( 'Your own CSS on any element, page or the whole site, with the "selector" shortcut.', 'openbuilder' ),
				'icon'        => 'brush',
				'tone'        => 'lemon',
				'status'      => 'stable',
			),
			'custom-attributes' => array(
				'title'       => __( 'Custom Attributes', 'openbuilder' ),
				'description' => __( 'Extra HTML attributes on any element, one key|value pair per line.', 'openbuilder' ),
				'icon'        => 'link',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'template-library'  => array(
				'title'       => __( 'Saved Templates', 'openbuilder' ),
				'description' => __( 'Template widget, template shortcode and the sidebar widget for saved templates.', 'openbuilder' ),
				'icon'        => 'copy',
				'tone'        => 'peach',
				'status'      => 'stable',
			),
			'forms'             => array(
				'title'       => __( 'Forms', 'openbuilder' ),
				'description' => __( 'Form and login widgets, global widgets, submissions and actions after submit.', 'openbuilder' ),
				'icon'        => 'form',
				'tone'        => 'mint',
				'status'      => 'stable',
			),
			'popups'            => array(
				'title'       => __( 'Popups', 'openbuilder' ),
				'description' => __( 'Popup templates with triggers and display rules.', 'openbuilder' ),
				'icon'        => 'popup',
				'tone'        => 'peach',
				'status'      => 'stable',
			),
			'custom-assets'     => array(
				'title'       => __( 'Custom Fonts & Icons', 'openbuilder' ),
				'description' => __( 'Custom fonts, Adobe Fonts, custom icon sets and Font Awesome Pro kits.', 'openbuilder' ),
				'icon'        => 'edit',
				'tone'        => 'lavender',
				'status'      => 'stable',
			),
			'custom-code'       => array(
				'title'       => __( 'Custom Code', 'openbuilder' ),
				'description' => __( 'Code snippets in the head or body, with display conditions.', 'openbuilder' ),
				'icon'        => 'code',
				'tone'        => 'rose',
				'status'      => 'stable',
			),
			'effects'           => array(
				'title'       => __( 'Effects & Display Conditions', 'openbuilder' ),
				'description' => __( 'Motion effects, sticky elements, display conditions, scroll snap and page transitions. Edit them on the Advanced tab of any element.', 'openbuilder' ),
				'icon'        => 'filter',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'notes'             => array(
				'title'       => __( 'Notes', 'openbuilder' ),
				'description' => __( 'Private and shared notes on pages and widgets, with replies, mentions and read state. Switching it off keeps every saved note.', 'openbuilder' ),
				'icon'        => 'user',
				'tone'        => 'lemon',
				'status'      => 'stable',
			),
			'pro-hooks'         => array(
				'title'       => __( 'Premium Add-on Hooks', 'openbuilder' ),
				'description' => __( 'Keeps custom code and add-ons running that were written for the premium add-on\'s form, theme condition and popup hooks.', 'openbuilder' ),
				'icon'        => 'link',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'icons-lucide'      => array(
				'title'       => __( 'Lucide Icons', 'openbuilder' ),
				'description' => __( 'The Lucide line icons in the icon picker. A page loads only the icons it uses, as inline SVG. Switched off, the set leaves the picker and icons already on your pages keep showing.', 'openbuilder' ),
				'icon'        => 'sparkle',
				'tone'        => 'mint',
				'status'      => 'stable',
			),
			'icons-tabler'      => array(
				'title'       => __( 'Tabler Icons', 'openbuilder' ),
				'description' => __( 'The Tabler icons, outline and filled, in the icon picker. A page loads only the icons it uses, as inline SVG. Switched off, the set leaves the picker and icons already on your pages keep showing.', 'openbuilder' ),
				'icon'        => 'star',
				'tone'        => 'sky',
				'status'      => 'stable',
			),
			'icons-phosphor'    => array(
				'title'       => __( 'Phosphor Icons', 'openbuilder' ),
				'description' => __( 'The Phosphor icons, regular and fill, in the icon picker. A page loads only the icons it uses, as inline SVG. Switched off, the set leaves the picker and icons already on your pages keep showing.', 'openbuilder' ),
				'icon'        => 'heart',
				'tone'        => 'lavender',
				'status'      => 'stable',
			),
		);

		if ( ! self::has_custom_code() ) {
			unset( $definitions['custom-code'] );
			$definitions['widgets']['description'] = __( 'Menus, post lists, sliders, galleries, loop grids, WooCommerce and atomic widgets, with the names your pages already use. Forms, popups, effects and fonts have their own switches.', 'openbuilder' );
		}

		$definitions = self::without_missing_icon_sets( $definitions );

		foreach ( $this->statuses() as $slug => $status ) {
			if ( isset( $definitions[ $slug ] ) ) {
				$definitions[ $slug ]['status'] = $status;
			}
		}

		/**
		 * Filters the module list.
		 *
		 * @param array $definitions Module definitions keyed by slug.
		 */
		return apply_filters( 'openbuilder/modules', $definitions );
	}

	/**
	 * Whether this package contains the Custom Code module. The WordPress.org package does not:
	 * the directory takes no plugins that let users insert scripts (see tools/build-wporg.sh).
	 *
	 * @return bool
	 */
	public static function has_custom_code() {
		return is_file( __DIR__ . '/Widgets/CustomCode/family.php' );
	}

	/**
	 * Drops the switches of icon sets this package does not contain. The "without-iconpack"
	 * package has none of them (see tools/build-wporg.sh).
	 *
	 * @param array $modules Definitions or statuses keyed by module slug.
	 * @return array
	 */
	private static function without_missing_icon_sets( array $modules ) {
		foreach ( Catalog::SETS as $set => $slug ) {
			if ( ! is_file( Catalog::path( $set ) . 'libraries.php' ) ) {
				unset( $modules[ $slug ] );
			}
		}
		return $modules;
	}

	/**
	 * Release status of each module, without translated strings so it is safe
	 * to call before `init`.
	 *
	 * @return array<string, string> Slug => stable|planned.
	 */
	public function statuses() {
		$statuses = array(
			'theme-builder'     => 'stable',
			'dynamic-tags'      => 'stable',
			'widgets'           => 'stable',
			'custom-css'        => 'stable',
			'custom-attributes' => 'stable',
			'template-library'  => 'stable',
			'forms'             => 'stable',
			'popups'            => 'stable',
			'custom-code'       => 'stable',
			'custom-assets'     => 'stable',
			'effects'           => 'stable',
			'notes'             => 'stable',
			'pro-hooks'         => 'stable',
			'icons-lucide'      => 'stable',
			'icons-tabler'      => 'stable',
			'icons-phosphor'    => 'stable',
		);
		if ( ! self::has_custom_code() ) {
			unset( $statuses['custom-code'] );
		}
		$statuses = self::without_missing_icon_sets( $statuses );

		/**
		 * Filters module statuses.
		 *
		 * @param array $statuses Slug => stable|planned.
		 */
		return apply_filters( 'openbuilder/modules/statuses', $statuses );
	}

	/**
	 * Whether a module is on. Planned modules are never on.
	 *
	 * Most modules are on until the user switches them off (OPTION). Modules listed by
	 * default_off() are off until the user switches them on (ENABLED_OPTION).
	 *
	 * @param string $slug Module slug.
	 * @return bool
	 */
	public function is_active( $slug ) {
		$statuses = $this->statuses();
		if ( ! isset( $statuses[ $slug ] ) || 'planned' === $statuses[ $slug ] ) {
			return false;
		}
		if ( $this->is_default_off( $slug ) ) {
			return in_array( $slug, $this->enabled(), true );
		}
		return ! in_array( $slug, $this->disabled(), true );
	}

	/**
	 * Keeps `pro-hooks` on where it was on before it became off by default (1.2.0).
	 *
	 * Runs once per site. A site with any earlier OpenBuilder option has run the plugin before: the
	 * module stays on there, unless the user had switched it off. A site without one is a new
	 * installation and gets the default. Call it before anything else writes an option.
	 */
	public function settle_defaults() {
		if ( get_option( self::DEFAULTS_OPTION ) ) {
			return;
		}

		global $wpdb;
		$like = $wpdb->esc_like( 'openbuilder_' ) . '%';
		$rows = (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( in_array( self::DEFAULTS_OPTION, $rows, true ) ) {
			return; // Another request settled it a moment ago.
		}

		// Activation itself schedules a cache reset, so that option does not show earlier use.
		$ran_before = array_diff( $rows, array( Support\CacheReset::OPTION ) );
		if ( $ran_before && ! in_array( 'pro-hooks', $this->disabled(), true ) && ! in_array( 'pro-hooks', $this->enabled(), true ) ) {
			update_option( self::ENABLED_OPTION, array_merge( $this->enabled(), array( 'pro-hooks' ) ), false );
		}
		update_option( self::DEFAULTS_OPTION, OPENBUILDER_VERSION, true );
	}

	/**
	 * Slugs of modules the user switched off. Modules that are off by default and
	 * were never switched on are not listed: see is_active().
	 *
	 * @return string[]
	 */
	public function disabled() {
		return self::slugs_option( self::OPTION );
	}

	/**
	 * Slugs of off-by-default modules the user switched on.
	 *
	 * @return string[]
	 */
	public function enabled() {
		return self::slugs_option( self::ENABLED_OPTION );
	}

	/**
	 * Modules that are off until the user switches them on. Holds no translated
	 * strings, so it is safe to call before `init`.
	 *
	 * @return string[]
	 */
	public function default_off() {
		/**
		 * Filters the modules that are off on a fresh install.
		 *
		 * @param string[] $slugs Module slugs.
		 */
		$slugs = apply_filters( 'openbuilder/modules/default_off', self::DEFAULT_OFF );
		return is_array( $slugs ) ? array_values( array_filter( $slugs, 'is_string' ) ) : array();
	}

	/**
	 * Whether a module is off until the user switches it on.
	 *
	 * @param string $slug Module slug.
	 * @return bool
	 */
	public function is_default_off( $slug ) {
		return in_array( $slug, $this->default_off(), true );
	}

	/**
	 * Switches a module on or off.
	 *
	 * @param string $slug   Module slug.
	 * @param bool   $active New state.
	 * @return bool Whether the change was valid.
	 */
	public function set_active( $slug, $active ) {
		$statuses = $this->statuses();
		if ( ! isset( $statuses[ $slug ] ) || 'planned' === $statuses[ $slug ] ) {
			return false;
		}

		if ( $this->is_default_off( $slug ) ) {
			$enabled = array_diff( $this->enabled(), array( $slug ) );
			if ( $active ) {
				$enabled[] = $slug;
			}
			update_option( self::ENABLED_OPTION, array_values( $enabled ), false );

			// The other list has no say over this module; keep it clean.
			if ( in_array( $slug, $this->disabled(), true ) ) {
				update_option( self::OPTION, array_values( array_diff( $this->disabled(), array( $slug ) ) ), false );
			}
			return true;
		}

		$disabled = array_diff( $this->disabled(), array( $slug ) );
		if ( ! $active ) {
			$disabled[] = $slug;
		}

		update_option( self::OPTION, array_values( $disabled ), false );
		return true;
	}

	/**
	 * Module slugs stored in an option.
	 *
	 * @param string $option Option name.
	 * @return string[]
	 */
	private static function slugs_option( $option ) {
		$slugs = get_option( $option, array() );
		return is_array( $slugs ) ? array_values( array_filter( $slugs, 'is_string' ) ) : array();
	}
}
