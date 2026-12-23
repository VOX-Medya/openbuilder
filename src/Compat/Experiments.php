<?php
/**
 * Experiments of the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat;

use OpenBuilder\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Themes and add-ons ask Elementor whether "mega-menu" and similar experiments are on before they
 * use the matching feature, so the four experiments of the premium add-on are registered with the
 * same metadata (title, visibility, maturity, default and dependencies) and are gated the same way.
 *
 * Existing sites: before this policy, these features were always on. A site that already ran
 * OpenBuilder keeps them on by default (they can now be switched off and back on). A new
 * installation gets the add-on's own defaults: Menu is a visible beta that is off by default on
 * old Elementor sites and on for new ones, and needs the Container experiment. An existing site's
 * Menu has neither the default nor the dependency, so its menus keep working.
 */
class Experiments {

	const NAMES = array( 'mega-menu', 'e_pro_collection_loop', 'theme_builder_v2', 'e_pro_atomic_form' );

	const POLICY_OPTION = 'openbuilder_experiment_policy';
	const LEGACY        = 'legacy';
	const FRESH         = 'fresh';
	const MENU          = 'mega-menu';
	const ATOMIC        = 'e_atomic_elements';

	/**
	 * Options that do not show earlier use of the plugin.
	 *
	 * @var string[]
	 */
	const NEUTRAL_OPTIONS = array( self::POLICY_OPTION, 'openbuilder_clear_cache', Modules::DEFAULTS_OPTION );

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/experiments/default-features-registered', array( $this, 'add' ) );
		add_filter( 'elementor/widgets/is_widget_enabled', array( $this, 'gate_menu_widget' ), 30, 2 );
	}

	/**
	 * Whether this site ran OpenBuilder before the experiment policy: its features stay on.
	 *
	 * Decided once and remembered: a site that has any OpenBuilder setting or content made with
	 * its widgets is an existing site; a site with none is a new installation.
	 *
	 * @return string `legacy` or `fresh`.
	 */
	public static function policy() {
		$saved = get_option( self::POLICY_OPTION );
		if ( in_array( $saved, array( self::LEGACY, self::FRESH ), true ) ) {
			return $saved;
		}
		$policy = self::has_footprint() ? self::LEGACY : self::FRESH;
		/**
		 * Filters the experiment policy chosen for a site that has none yet.
		 *
		 * @param string $policy `legacy` (features stay on) or `fresh` (the add-on's defaults).
		 */
		$policy = apply_filters( 'openbuilder/experiments/policy', $policy );
		$policy = self::FRESH === $policy ? self::FRESH : self::LEGACY;
		update_option( self::POLICY_OPTION, $policy, true );
		return $policy;
	}

	/**
	 * Whether the site holds OpenBuilder settings or content that uses its experiment features.
	 *
	 * @return bool
	 */
	private static function has_footprint() {
		global $wpdb;
		$like = $wpdb->esc_like( 'openbuilder_' ) . '%';
		$rows = (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( array_diff( $rows, self::NEUTRAL_OPTIONS ) ) {
			return true;
		}
		foreach ( array( '"widgetType":"mega-menu"', '"elType":"e-form"', '"elType":"e-loop' ) as $needle ) {
			$found = $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value LIKE %s LIMIT 1", '%' . $wpdb->esc_like( $needle ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $found ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The experiment definitions.
	 *
	 * @param string $policy `legacy` or `fresh`.
	 * @return array[] By name.
	 */
	public static function definitions( $policy ) {
		$manager = '\Elementor\Core\Experiments\Manager';
		$active  = $manager::STATE_ACTIVE;
		$menu    = array(
			'name'           => self::MENU,
			'title'          => __( 'Menu', 'openbuilder' ),
			'description'    => __( 'Create beautiful menus and mega menus with new nested capabilities. Mega menus are ideal for websites with complex navigation structures and unique designs.', 'openbuilder' ),
			'hidden'         => false,
			'release_status' => $manager::RELEASE_STATUS_BETA,
			'default'        => $manager::STATE_INACTIVE,
			'new_site'       => array(
				'default_active'               => true,
				'minimum_installation_version' => '3.30.0',
			),
			'dependencies'   => array( 'container' ),
		);
		if ( self::LEGACY === $policy ) {
			// Menus on an existing site keep working after the upgrade, whatever the Container experiment says.
			$menu['default'] = $active;
			unset( $menu['dependencies'], $menu['new_site'] );
		}
		return array(
			self::MENU              => $menu,
			'e_pro_collection_loop' => array(
				'name'           => 'e_pro_collection_loop',
				'title'          => __( 'Loop', 'openbuilder' ),
				'description'    => __( 'Loop element for repeating dynamic content. Note: This feature requires the "Atomic Widgets" experiment to be enabled.', 'openbuilder' ),
				'hidden'         => true,
				'default'        => $active,
				'release_status' => $manager::RELEASE_STATUS_BETA,
			),
			'e_pro_atomic_form'     => array(
				'name'           => 'e_pro_atomic_form',
				'title'          => __( 'Atomic Form', 'openbuilder' ),
				'description'    => __( 'Atomic form widgets. Note: This feature requires the "Atomic Widgets" experiment to be enabled.', 'openbuilder' ),
				'hidden'         => true,
				'default'        => $active,
				'release_status' => $manager::RELEASE_STATUS_DEV,
			),
			'theme_builder_v2'      => array(
				'name'           => 'theme_builder_v2',
				'title'          => __( 'Default to New Theme Builder', 'openbuilder' ),
				'description'    => __( 'Entering the Theme Builder through WP Dashboard > Templates > Theme Builder opens the New theme builder by default. But don\'t worry, you can always view the WP styled version of the screen with a simple click of a button.', 'openbuilder' ),
				'release_status' => $manager::RELEASE_STATUS_STABLE,
				'default'        => $active,
			),
		);
	}

	/**
	 * Registers the names that nothing else has registered.
	 *
	 * @param \Elementor\Core\Experiments\Manager $manager Experiments manager.
	 */
	public function add( $manager ) {
		if ( ! is_object( $manager ) || ! method_exists( $manager, 'add_feature' ) ) {
			return;
		}

		foreach ( self::definitions( self::policy() ) as $name => $definition ) {
			if ( $manager->get_features( $name ) ) {
				continue;
			}
			$manager->add_feature( $definition );
		}
	}

	/**
	 * Whether an experiment is switched on, counting a missing one as on.
	 *
	 * @param string $name Experiment name.
	 * @return bool
	 */
	public static function is_on( $name ) {
		$experiments = \Elementor\Plugin::$instance->experiments;
		if ( ! $experiments || ! $experiments->get_features( $name ) ) {
			return true;
		}
		return (bool) $experiments->is_feature_active( $name );
	}

	/**
	 * The Menu widget is registered only while its experiment is on.
	 *
	 * @param bool                   $enabled Whether the widget gets registered.
	 * @param \Elementor\Widget_Base $widget  Widget being registered.
	 * @return bool
	 */
	public function gate_menu_widget( $enabled, $widget ) {
		if ( $enabled && $widget instanceof \OpenBuilder\Widgets\Loop\Mega_Menu && ! self::is_on( self::MENU ) ) {
			return false;
		}
		return $enabled;
	}
}
