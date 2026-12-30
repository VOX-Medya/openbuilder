<?php
/**
 * Hooks of the extras widgets: libraries, front end settings, Facebook
 * App ID, Stripe checkout and Lottie JSON uploads.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Extras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the extras family's features.
 */
class Boot {

	/**
	 * Version of Prism bundled in assets/lib/prism (the code highlight widget).
	 */
	const PRISM_VERSION = '1.30.0';

	/**
	 * Hooks into WordPress and Elementor.
	 */
	public function register() {
		add_action( 'elementor/frontend/before_register_scripts', array( $this, 'register_prism' ) );
		add_filter( 'openbuilder/frontend/settings', array( $this, 'frontend_settings' ) );
		add_action( 'wp_head', array( $this, 'print_app_id_meta' ) );
		add_filter( 'wp_check_filetype_and_ext', array( $this, 'json_file_type' ), 10, 3 );
		add_action( 'elementor/admin/after_create_settings/elementor', array( $this, 'register_settings' ), 999 );
		add_action( 'wp_ajax_' . Stripe_Checkout::ACTION, array( new Stripe_Checkout(), 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . Stripe_Checkout::ACTION, array( new Stripe_Checkout(), 'handle' ) );
	}

	/**
	 * Registers the bundled Prism (MIT) under the handles saved pages use. The
	 * autoloader loads each language from the bundled components folder.
	 */
	public function register_prism() {
		$base    = OPENBUILDER_URL . 'assets/lib/prism';
		$scripts = array(
			'prismjs_core'              => array( '/components/prism-core.min.js', array() ),
			'prismjs_loader'            => array( '/plugins/autoloader/prism-autoloader.min.js', array( 'prismjs_core' ) ),
			'prismjs_normalize'         => array( '/plugins/normalize-whitespace/prism-normalize-whitespace.min.js', array( 'prismjs_core' ) ),
			'prismjs_line_numbers'      => array( '/plugins/line-numbers/prism-line-numbers.min.js', array( 'prismjs_normalize' ) ),
			'prismjs_line_highlight'    => array( '/plugins/line-highlight/prism-line-highlight.min.js', array( 'prismjs_normalize' ) ),
			'prismjs_toolbar'           => array( '/plugins/toolbar/prism-toolbar.min.js', array( 'prismjs_normalize' ) ),
			'prismjs_copy_to_clipboard' => array( '/plugins/copy-to-clipboard/prism-copy-code.min.js', array( 'prismjs_toolbar' ) ),
		);
		foreach ( $scripts as $handle => $script ) {
			if ( ! wp_script_is( $handle, 'registered' ) ) {
				wp_register_script( $handle, $base . $script[0], $script[1], self::PRISM_VERSION, true );
			}
		}
	}

	/**
	 * Facebook SDK language and App ID, and the Lottie placeholder animation.
	 *
	 * @param array $settings Front end settings.
	 * @return array
	 */
	public function frontend_settings( $settings ) {
		$settings['facebook_sdk']                = array(
			'lang'   => get_locale(),
			'app_id' => get_option( Facebook_Base::APP_ID_OPTION, '' ),
		);
		$settings['lottie']                      = array(
			'defaultAnimationUrl' => OPENBUILDER_URL . 'assets/js/frontend/extras-lottie-default.json',
		);
		$settings['i18n']['paymentGatewayError'] = __( 'Gateway not connected. Contact seller', 'openbuilder' );
		$settings['i18n']['paymentGlobalError']  = __( 'Something went wrong', 'openbuilder' );
		return $settings;
	}

	/**
	 * Prints the Facebook App ID meta tag when one is set.
	 */
	public function print_app_id_meta() {
		$app_id = get_option( Facebook_Base::APP_ID_OPTION, '' );
		if ( $app_id ) {
			printf( '<meta property="fb:app_id" content="%s" />', esc_attr( $app_id ) );
		}
	}

	/**
	 * Recognizes uploaded .json files (Lottie animations) when the server's
	 * file type detection gives up.
	 *
	 * @param array  $data     File data.
	 * @param string $file     Full path.
	 * @param string $filename File name.
	 * @return array
	 */
	public function json_file_type( $data, $file, $filename ) {
		if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
			return $data;
		}
		$type = wp_check_filetype( $filename );
		if ( 'json' === $type['ext'] ) {
			$data['ext']  = 'json';
			$data['type'] = 'application/json';
		}
		return $data;
	}

	/**
	 * Adds the Facebook App ID and Stripe keys to Elementor's Integrations
	 * settings. The option names stay the same, so saved values keep working.
	 *
	 * @param \Elementor\Settings $settings Settings page.
	 */
	public function register_settings( $settings ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings->add_section(
			\Elementor\Settings::TAB_INTEGRATIONS,
			'openbuilder_facebook_sdk',
			array(
				'callback' => function () {
					echo '<hr><h2>' . esc_html__( 'Facebook SDK', 'openbuilder' ) . '</h2>';
					echo '<p>' . esc_html__( 'The App ID connects the Facebook widgets to your Facebook app (analytics and comment moderation).', 'openbuilder' ) . '</p>';
				},
				'fields'   => array(
					'pro_facebook_app_id' => array(
						'label'      => esc_html__( 'App ID', 'openbuilder' ),
						'field_args' => array( 'type' => 'text' ),
					),
				),
			)
		);

		$settings->add_section(
			\Elementor\Settings::TAB_INTEGRATIONS,
			'openbuilder_stripe_api_keys',
			array(
				'callback' => function () {
					echo '<hr><h2>' . esc_html__( 'Stripe', 'openbuilder' ) . '</h2>';
					echo '<p>' . esc_html__( 'Secret keys used by the Stripe Button widget to create checkout sessions.', 'openbuilder' ) . '</p>';
				},
				'fields'   => array(
					'pro_stripe_test_secret_key' => array(
						'label'      => esc_html__( 'Test secret key', 'openbuilder' ),
						'field_args' => array( 'type' => 'text' ),
					),
					'pro_stripe_live_secret_key' => array(
						'label'      => esc_html__( 'Live secret key', 'openbuilder' ),
						'field_args' => array( 'type' => 'text' ),
					),
				),
			)
		);
	}
}
