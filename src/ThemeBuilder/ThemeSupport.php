<?php
/**
 * Header and footer support for themes that do not register locations.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces the theme's header.php/footer.php output when a header or footer
 * template applies and the theme does not print the locations itself.
 */
class ThemeSupport {

	/**
	 * Theme builder module.
	 *
	 * @var Module
	 */
	private $module;

	/**
	 * Constructor.
	 *
	 * @param Module $module Theme builder module.
	 */
	public function __construct( Module $module ) {
		$this->module = $module;
		add_action( 'init', array( $this, 'init' ) );
	}

	/**
	 * Hooks in after the theme registered its locations.
	 */
	public function init() {
		add_action( 'elementor/theme/register_locations', array( $this, 'after_register_locations' ), 99 );
	}

	/**
	 * Registers missing core locations and takes over the header/footer when needed.
	 *
	 * @param LocationsManager $locations Locations manager.
	 */
	public function after_register_locations( $locations ) {
		$overwrite_header = false;
		$overwrite_footer = false;

		foreach ( array_keys( $locations->get_core_locations() ) as $location ) {
			if ( $locations->get_location( $location ) ) {
				continue;
			}
			if ( 'header' === $location ) {
				$overwrite_header = true;
			} elseif ( 'footer' === $location ) {
				$overwrite_footer = true;
			}
			$locations->register_core_location( $location, array( 'overwrite' => true ) );
		}

		if ( ! $overwrite_header && ! $overwrite_footer ) {
			return;
		}

		$conditions = $this->module->get_conditions_manager();
		$headers    = $conditions->get_documents_for_location( 'header' );
		$footers    = $conditions->get_documents_for_location( 'footer' );

		if ( ! empty( $headers ) || ! empty( $footers ) ) {
			add_action( 'get_header', array( $this, 'get_header' ) );
			add_action( 'get_footer', array( $this, 'get_footer' ) );
			add_filter( 'show_admin_bar', array( $this, 'filter_admin_bar_from_body_open' ) );
		}
	}

	/**
	 * Prints our header and loads the theme header silently, so it is not loaded twice.
	 *
	 * @param string|null $name Header name.
	 */
	public function get_header( $name ) {
		require OPENBUILDER_PATH . 'views/theme/header.php';

		$templates = array();
		$name      = (string) $name;
		if ( '' !== $name ) {
			$templates[] = "header-{$name}.php";
		}
		$templates[] = 'header.php';

		remove_all_actions( 'wp_head' ); // Do not run wp_head twice.
		ob_start();
		locate_template( $templates, true );
		ob_get_clean();
	}

	/**
	 * Prints our footer and loads the theme footer silently.
	 *
	 * @param string|null $name Footer name.
	 */
	public function get_footer( $name ) {
		require OPENBUILDER_PATH . 'views/theme/footer.php';

		$templates = array();
		$name      = (string) $name;
		if ( '' !== $name ) {
			$templates[] = "footer-{$name}.php";
		}
		$templates[] = 'footer.php';

		remove_all_actions( 'wp_footer' );
		ob_start();
		locate_template( $templates, true );
		ob_get_clean();
	}

	/**
	 * Keeps the admin bar out of `wp_body_open`, then turns it back on for the footer.
	 *
	 * @param bool $show Whether to show the admin bar.
	 * @return bool
	 */
	public function filter_admin_bar_from_body_open( $show ) {
		global $wp_current_filter;
		static $switched = false;

		if ( $show && in_array( 'wp_body_open', (array) $wp_current_filter, true ) ) {
			$show     = false;
			$switched = true;
		} elseif ( $switched ) {
			$show = true;
		}

		return $show;
	}
}
