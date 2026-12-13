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
	 * Register Elementor hooks unless the standalone MX Icons plugin is active.
	 *
	 * @return void
	 */
	public function register() {
		if ( defined( 'MX_ICONS_FOR_ELEMENTOR_VERSION' ) ) {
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
