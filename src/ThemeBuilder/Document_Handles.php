<?php
/**
 * Editor preview: "Edit" handles on the other documents of the page (header, footer, embedded templates).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder;

use OpenBuilder\Environment;
use OpenBuilder\Support\Assets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the handle script and style into the editor preview, as the premium add-on does with its preview
 * script. While the premium add-on is active it shows its own handles and this class loads nothing.
 */
class Document_Handles {

	const HANDLE = 'ob-document-handles';

	/**
	 * Hooks the preview assets.
	 */
	public function register() {
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_script' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_style' ) );
	}

	/**
	 * Whether the handles are OpenBuilder's to show.
	 *
	 * @return bool
	 */
	public static function needed() {
		return ! Environment::is_premium_active();
	}

	/**
	 * Preview script.
	 */
	public function enqueue_script() {
		if ( ! self::needed() ) {
			return;
		}
		wp_enqueue_script(
			self::HANDLE,
			Assets::src( 'assets/js/editor/document-handles.js' ),
			array( 'wp-i18n', 'elementor-frontend' ),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Preview style.
	 */
	public function enqueue_style() {
		if ( ! self::needed() ) {
			return;
		}
		wp_enqueue_style( self::HANDLE, Assets::src( 'assets/css/document-handles.css' ), array(), OPENBUILDER_VERSION );
	}
}
