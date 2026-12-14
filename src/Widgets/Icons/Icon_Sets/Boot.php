<?php
/**
 * Bundled icon sets: Lucide, Tabler and Phosphor in Elementor's icon library.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Icons\Icon_Sets;

use OpenBuilder\Support\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks the icon sets into Elementor.
 *
 * Loaded by the always-on IconSets widget family (src/Widgets/IconSets/family.php), not
 * by the Icons family, which follows the Premium Widgets switch: icons saved on a page
 * must keep rendering whatever modules are on. Each set's own module (icons-lucide,
 * icons-tabler, icons-phosphor) only decides whether the picker offers it; the switches
 * are read inside the callbacks, so a change takes effect on the next request.
 */
final class Boot {

	/**
	 * Script handle of the editor renderer.
	 */
	const HANDLE = 'openbuilder-icon-sets-renderer';

	/**
	 * Registers the Elementor hooks while the generated files are present.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'picker_style' ) );

		if ( ! Catalog::variants() ) {
			return;
		}

		add_filter( 'elementor/icons_manager/additional_tabs', array( Library::class, 'additional_tabs' ) );
		add_filter( 'elementor/editor/localize_settings', array( Library::class, 'editor_settings' ), 20 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_renderer' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_renderer' ) );
	}

	/**
	 * Lets the library list of the icon picker scroll on its own. With many libraries (the built-in sets, an
	 * icon plugin) the list is taller than the dialog; Elementor then scrolls the whole dialog body, and the
	 * icon grid, which only draws the rows it thinks are on screen, is cut off halfway.
	 *
	 * @return void
	 */
	public static function picker_style() {
		wp_add_inline_style( 'elementor-editor', '#elementor-icons-manager__sidebar{overflow-y:auto}' );
	}

	/**
	 * Enqueues the renderer in the Elementor editor and its preview, never on the
	 * front end, where the icons arrive as inline SVG.
	 *
	 * It loads even while every set is switched off, so icons already saved on the page
	 * still show in the editor canvas. It only fetches the SVG files of icons on screen.
	 *
	 * @return void
	 */
	public function enqueue_renderer() {
		wp_enqueue_script( self::HANDLE, Assets::src( 'assets/js/editor/icon-sets-renderer.js' ), array(), OPENBUILDER_VERSION, true );
		wp_localize_script( self::HANDLE, 'OpenBuilderIconSets', self::renderer_config() );
	}

	/**
	 * Data for the renderer: where each library's files are, and the tabs removed
	 * from the picker, so the editor can still draw icons saved from them.
	 *
	 * @return array
	 */
	public static function renderer_config() {
		$libraries = array();
		foreach ( Catalog::variants() as $variant => $data ) {
			$libraries[ Catalog::library( $variant ) ] = array(
				'url' => Catalog::url( $data['set'] ) . 'icons/' . $variant . '/',
				'ver' => Catalog::version( $variant ),
			);
		}

		$hidden = array();
		foreach ( array_keys( Library::hidden_libraries() ) as $library ) {
			$tab = Library::tab( Catalog::variant_of( $library ) );
			unset( $tab['render_callback'], $tab['fetchJson'] );
			$hidden[ $library ] = $tab;
		}

		return array(
			'iconPrefix' => Catalog::ICON_PREFIX,
			'libraries'  => $libraries,
			'hidden'     => (object) $hidden,
		);
	}
}
