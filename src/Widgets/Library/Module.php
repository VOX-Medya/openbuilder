<?php
/**
 * Registers the starter templates source and editor tab.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Library;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks for the OpenBuilder starter template library.
 */
class Module {

	const SOURCE      = 'openbuilder';
	const AJAX_ACTION = 'openbuilder_library_templates';
	const SCRIPT      = 'openbuilder-library-tab';

	/**
	 * Adds the template source and editor assets.
	 */
	public function register() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}

		add_action( 'elementor/init', array( $this, 'register_source' ), 20 );
		add_action( 'elementor/ajax/register_actions', array( $this, 'register_ajax_action' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_editor_style' ) );

		if ( did_action( 'elementor/init' ) ) {
			$this->register_source();
		}
	}

	/**
	 * Registers the source with Elementor's template manager.
	 */
	public function register_source() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->templates_manager ) ) {
			return;
		}

		$manager = \Elementor\Plugin::$instance->templates_manager;
		if ( ! $manager->get_source( self::SOURCE ) ) {
			$manager->register_source( Source::class );
		}
	}

	/**
	 * Registers a capability-checked listing action. Elementor verifies the
	 * editor AJAX nonce before dispatching this callback.
	 *
	 * @param \Elementor\Core\Common\Modules\Ajax\Module $ajax Elementor AJAX.
	 */
	public function register_ajax_action( $ajax ) {
		$ajax->register_ajax_action( self::AJAX_ACTION, array( $this, 'get_templates' ) );
	}

	/**
	 * Returns the starter template summaries for the editor.
	 *
	 * @param array $data Request data.
	 * @return array
	 * @throws \Exception When the user cannot edit content.
	 */
	public function get_templates( $data = array() ) {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) ) {
			throw new \Exception( 'Access denied.' );
		}

		return ( new Source() )->get_items();
	}

	/**
	 * Loads the template browser after Elementor's editor scripts.
	 */
	public function enqueue_editor_script() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}

		wp_enqueue_script(
			self::SCRIPT,
			\OpenBuilder\Support\Assets::src( 'assets/js/editor/library-tab.js' ),
			array( 'elementor-editor', 'jquery', 'wp-i18n' ),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Loads the template browser styling.
	 */
	public function enqueue_editor_style() {
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			return;
		}

		wp_enqueue_style(
			self::SCRIPT,
			\OpenBuilder\Support\Assets::src( 'assets/css/library-tab.css' ),
			array(),
			OPENBUILDER_VERSION
		);
	}
}
