<?php
/**
 * MX Icons integration with Elementor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the MX Icons library tabs and editor-only SVG renderer.
 */
final class Mx_Icons {

	/**
	 * Whether the MX Icons library is switched on.
	 *
	 * It is off by default and its files are left out of the release ZIP. Define
	 * OPENBUILDER_MX_ICONS as true, or return true from the
	 * "openbuilder/mx_icons/enabled" filter, to switch it back on in a copy that
	 * still has the assets/mx-icons folder. Saved MX icons are kept in the page
	 * data either way, and show again once the library is back.
	 *
	 * @return bool
	 */
	public static function enabled() {
		$enabled = defined( 'OPENBUILDER_MX_ICONS' ) && OPENBUILDER_MX_ICONS;

		/**
		 * Filters whether the MX Icons library is switched on.
		 *
		 * @param bool $enabled Default false.
		 */
		$enabled = (bool) apply_filters( 'openbuilder/mx_icons/enabled', $enabled );

		return $enabled && is_readable( OPENBUILDER_PATH . 'assets/mx-icons/libraries.php' );
	}

	/**
	 * Register Elementor hooks while the library is switched on and the standalone
	 * MX Icons plugin is not active.
	 *
	 * @return void
	 */
	public function register() {
		if ( defined( 'MX_ICONS_FOR_ELEMENTOR_VERSION' ) || ! self::enabled() ) {
			return;
		}

		add_filter( 'elementor/icons_manager/additional_tabs', array( Mx_Icon_Library::class, 'additional_tabs' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_renderer' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_renderer' ) );
	}

	/**
	 * Enqueue renderer assets in the Elementor editor and preview only.
	 *
	 * @return void
	 */
	public function enqueue_renderer() {
		if ( defined( 'MX_ICONS_FOR_ELEMENTOR_VERSION' ) ) {
			return;
		}

		$handle = 'openbuilder-mx-icons-renderer';

		wp_enqueue_style(
			'openbuilder-mx-icons-editor',
			\OpenBuilder\Support\Assets::src( 'assets/css/mx-icons-editor.css' ),
			array(),
			OPENBUILDER_VERSION
		);
		wp_enqueue_script(
			$handle,
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/mx-icons-renderer.js' ),
			array(),
			OPENBUILDER_VERSION,
			true
		);
		wp_localize_script(
			$handle,
			'OpenBuilderMxIcons',
			array(
				'iconsBaseUrl' => OPENBUILDER_URL . 'assets/mx-icons/icons/',
				'variants'     => array_keys( Mx_Icon_Library::variants() ),
			)
		);
	}
}
