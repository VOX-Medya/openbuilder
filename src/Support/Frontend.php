<?php
/**
 * Shared front end script and settings for OpenBuilder widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads `openbuilder-frontend` wherever Elementor's front end runs. Widget
 * scripts depend on it for settings such as the AJAX URL and nonce.
 */
class Frontend {

	const HANDLE = 'openbuilder-frontend';
	const NONCE  = 'openbuilder-frontend';

	/**
	 * Hooks into Elementor.
	 */
	public static function register() {
		add_action( 'elementor/frontend/before_register_scripts', array( __CLASS__, 'register_script' ) );
		add_action( 'elementor/frontend/after_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Registers the shared script.
	 */
	public static function register_script() {
		wp_register_script(
			self::HANDLE,
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/openbuilder-frontend.js' ),
			array( 'jquery', 'elementor-frontend-modules' ),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Enqueues it with its settings when the Elementor front end is on the page.
	 */
	public static function enqueue() {
		if ( ! wp_script_is( 'elementor-frontend', 'enqueued' ) && ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return;
		}

		wp_enqueue_script( self::HANDLE );

		/**
		 * Filters the settings passed to OpenBuilder's front end scripts.
		 *
		 * @param array $settings Settings.
		 */
		$settings = apply_filters(
			'openbuilder/frontend/settings',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'urls'    => array(
					'assets' => OPENBUILDER_URL . 'assets/',
					'rest'   => get_rest_url(),
				),
				'i18n'    => array(
					'carouselPrevSlide'  => __( 'Previous slide', 'openbuilder' ),
					'carouselNextSlide'  => __( 'Next slide', 'openbuilder' ),
					'carouselFirstSlide' => __( 'This is the first slide', 'openbuilder' ),
					'carouselLastSlide'  => __( 'This is the last slide', 'openbuilder' ),
				),
			)
		);

		wp_add_inline_script( self::HANDLE, 'var OpenBuilderFrontendConfig = ' . wp_json_encode( $settings ) . ';', 'before' );
	}
}
