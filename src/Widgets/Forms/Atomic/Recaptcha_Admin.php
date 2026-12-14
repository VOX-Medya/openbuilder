<?php
/**
 * Elementor > Settings > Integrations section of the score-based reCAPTCHA.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Key ID, project ID, API key, threshold and a "Validate" button, with Pro's field names (so saved settings
 * carry over) and its `elementor_pro_recaptcha_score_validate` request.
 */
class Recaptcha_Admin {

	const SECTION_ID      = 'recaptcha_score';
	const VALIDATE_ACTION = 'elementor_pro_recaptcha_score_validate';
	const VALIDATE_BUTTON = 'elementor_pro_recaptcha_score_validate_button';
	const SECTION_ANCHOR  = 'elementor-pro-recaptcha-score-section';
	const SECTION_ARG     = 'elementor_settings_section';
	const SETUP_GUIDE_URL = 'https://developers.google.com/recaptcha/docs/v3';
	const SCRIPT_HANDLE   = 'openbuilder-atomic-recaptcha-admin';

	/**
	 * Whether this site adds the section: not when Elementor Pro does.
	 *
	 * @return bool
	 */
	public static function is_available() {
		return ! defined( 'ELEMENTOR_PRO_VERSION' ) && Module::has_recaptcha_score();
	}

	/**
	 * Settings URL that opens the Integrations tab at this section.
	 *
	 * @return string
	 */
	public static function get_section_url() {
		return add_query_arg( self::SECTION_ARG, self::SECTION_ID, Settings::get_settings_tab_url( Settings::TAB_INTEGRATIONS ) );
	}

	/**
	 * Hooks the settings, the validation request and the script.
	 */
	public function register() {
		if ( ! self::is_available() ) {
			return;
		}
		if ( is_admin() ) {
			// After the classic reCAPTCHA sections, which register on the default priority.
			add_action( 'elementor/admin/after_create_settings/' . Settings::PAGE_ID, array( $this, 'register_fields' ), 11 );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_script' ) );
		}
		add_action( 'wp_ajax_' . self::VALIDATE_ACTION, array( $this, 'ajax_validate' ) );
	}

	/**
	 * Adds the section.
	 *
	 * @param Settings $settings Settings page.
	 */
	public function register_fields( $settings ) {
		$text = static function ( $label ) {
			return array(
				'label'      => $label,
				'field_args' => array( 'type' => 'text' ),
			);
		};
		$settings->add_section(
			Settings::TAB_INTEGRATIONS,
			self::SECTION_ID,
			array(
				'label'    => esc_html__( 'Score-based reCAPTCHA', 'openbuilder' ),
				'callback' => function () {
					printf( '<span id="%s"></span>', esc_attr( self::SECTION_ANCHOR ) );
					echo esc_html__( 'Protect atomic form submissions from spam with Google\'s score-based reCAPTCHA (reCAPTCHA Enterprise). It works with atomic forms only.', 'openbuilder' );
					echo ' ';
					printf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( self::SETUP_GUIDE_URL ), esc_html__( 'Set up score-based reCAPTCHA', 'openbuilder' ) );
				},
				'fields'   => array(
					'pro_recaptcha_score_site_key'   => $text( esc_html__( 'reCAPTCHA Key ID', 'openbuilder' ) ),
					'pro_recaptcha_score_project_id' => $text( esc_html__( 'Google Cloud Project ID', 'openbuilder' ) ),
					'pro_recaptcha_score_api_key'    => $text( esc_html__( 'Google Cloud API Key', 'openbuilder' ) ),
					'pro_recaptcha_score_threshold'  => array(
						'label'        => esc_html__( 'Spam Score Threshold', 'openbuilder' ),
						'field_args'   => array(
							'attributes' => array(
								'min'         => 0,
								'max'         => 1,
								'placeholder' => '0.5',
								'step'        => '0.1',
							),
							'std'        => Recaptcha_Score::DEFAULT_THRESHOLD,
							'type'       => 'number',
							'desc'       => esc_html__( 'Submissions with a score below this value are treated as spam. Recommended: 0.5.', 'openbuilder' ),
						),
						'setting_args' => array(
							'sanitize_callback' => array( Recaptcha_Score::class, 'sanitize_threshold' ),
						),
					),
					'recaptcha_score_validate'       => array(
						'field_args' => array(
							'type' => 'raw_html',
							'html' => $this->button_html(),
						),
					),
				),
			)
		);
	}

	/**
	 * The Validate button.
	 *
	 * @return string
	 */
	private function button_html() {
		// Validation only proves the project and API key are accepted: Google does not reject a wrong key ID for a placeholder token.
		return sprintf(
			'<button type="button" data-action="%1$s" data-nonce="%2$s" data-success-message="%3$s" data-error-message="%4$s" data-section-query-arg="%7$s" data-section-id="%8$s" data-section-anchor="%9$s" class="button elementor-button-spinner" id="%5$s">%6$s</button><p class="openbuilder-recaptcha-score-validation-message hidden" aria-live="polite"></p>',
			esc_attr( self::VALIDATE_ACTION ),
			esc_attr( wp_create_nonce( self::VALIDATE_ACTION ) ),
			esc_attr__( 'Score-based reCAPTCHA project and API key verified', 'openbuilder' ),
			esc_attr__( 'We couldn’t validate these credentials. Check your details and try again', 'openbuilder' ),
			esc_attr( self::VALIDATE_BUTTON ),
			esc_html__( 'Validate', 'openbuilder' ),
			esc_attr( self::SECTION_ARG ),
			esc_attr( self::SECTION_ID ),
			esc_attr( self::SECTION_ANCHOR )
		);
	}

	/**
	 * Loads the Validate button script on Elementor > Settings.
	 *
	 * @param string $hook Screen hook.
	 */
	public function enqueue_script( $hook ) {
		if ( 'elementor_page_elementor-settings' !== (string) $hook || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_enqueue_script( self::SCRIPT_HANDLE, \OpenBuilder\Support\Assets::src( 'assets/js/admin/atomic-recaptcha.js' ), array(), OPENBUILDER_VERSION, true );
		wp_localize_script(
			self::SCRIPT_HANDLE,
			'obAtomicRecaptcha',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'buttonId'   => self::VALIDATE_BUTTON,
				'fields'     => array(
					'site_key'   => 'elementor_pro_recaptcha_score_site_key',
					'project_id' => 'elementor_pro_recaptcha_score_project_id',
					'api_key'    => 'elementor_pro_recaptcha_score_api_key',
				),
				'sectionArg' => self::SECTION_ARG,
				'sectionId'  => self::SECTION_ID,
				'anchorId'   => self::SECTION_ANCHOR,
			)
		);
	}

	/**
	 * Checks the typed credentials with Google.
	 */
	public function ajax_validate() {
		check_ajax_referer( self::VALIDATE_ACTION, '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( esc_html__( 'Permission denied', 'openbuilder' ) );
		}
		$site_key   = $this->posted( 'site_key' );
		$project_id = $this->posted( 'project_id' );
		$api_key    = $this->posted( 'api_key' );
		if ( '' === $site_key || '' === $project_id || '' === $api_key || ! Recaptcha_Score::validate_credentials( $project_id, $api_key, $site_key ) ) {
			wp_send_json_error();
		}
		wp_send_json_success();
	}

	/**
	 * A posted text value.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in ajax_validate().
		$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		return trim( $value );
	}
}
