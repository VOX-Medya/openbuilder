<?php
/**
 * Atomic score-based reCAPTCHA.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-recaptcha-score`: placeholder that the browser turns into a
 * reCAPTCHA Enterprise score token on submit.
 */
class Recaptcha_Score extends Field_Element {

	const POSITION_BOTTOM_RIGHT   = 'bottomright';
	const POSITION_BOTTOM_LEFT    = 'bottomleft';
	const POSITION_INLINE         = 'inline';
	const SETUP_NOTICE_PROP       = '_recaptcha_score_setup_notice';
	const NEW_UNTIL_VERSION       = '4.4';
	const ACTION                  = 'atomic_form_submit';
	const TOKEN_FIELD             = 'recaptcha_score_token';
	const SCRIPT_HANDLE           = 'ob-forms-atomic-recaptcha';
	const DEFAULT_THRESHOLD       = 0.5;
	const REQUEST_TIMEOUT         = 10;
	const ASSESSMENTS_URL         = 'https://recaptchaenterprise.googleapis.com/v1/projects/%s/assessments';
	const CREDENTIALS_CHECK_TOKEN = 'elementor-credentials-check';

	const OPTION_SITE_KEY   = 'elementor_pro_recaptcha_score_site_key';
	const OPTION_PROJECT_ID = 'elementor_pro_recaptcha_score_project_id';
	const OPTION_API_KEY    = 'elementor_pro_recaptcha_score_api_key';
	const OPTION_THRESHOLD  = 'elementor_pro_recaptcha_score_threshold';

	/**
	 * The element keeps the ID it was given.
	 *
	 * @var bool
	 */
	protected static $stable_field_id = false;

	/**
	 * Hides the style tabs.
	 *
	 * @param array      $data Element data.
	 * @param array|null $args Arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );
		$this->meta( 'hide_design_tabs', true );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-recaptcha-score';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Score-based reCAPTCHA', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-form-recaptcha';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'recaptcha', 'captcha', 'score', 'spam', 'bot', 'protection' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_initial_config() {
		$config                      = parent::get_initial_config();
		$config['new_until_version'] = self::NEW_UNTIL_VERSION;
		return $config;
	}

	/**
	 * Site key option.
	 *
	 * @return string
	 */
	public static function site_key() {
		return trim( (string) get_option( self::OPTION_SITE_KEY, '' ) );
	}

	/**
	 * Project ID option.
	 *
	 * @return string
	 */
	public static function project_id() {
		return trim( (string) get_option( self::OPTION_PROJECT_ID, '' ) );
	}

	/**
	 * API key option.
	 *
	 * @return string
	 */
	public static function api_key() {
		return trim( (string) get_option( self::OPTION_API_KEY, '' ) );
	}

	/**
	 * Score threshold option; a value outside 0 to 1 falls back to the default.
	 *
	 * @return float
	 */
	public static function threshold() {
		$threshold = get_option( self::OPTION_THRESHOLD, self::DEFAULT_THRESHOLD );
		if ( ! is_numeric( $threshold ) || $threshold < 0 || $threshold > 1 ) {
			return self::DEFAULT_THRESHOLD;
		}
		return (float) $threshold;
	}

	/**
	 * Sanitizes the threshold setting.
	 *
	 * @param mixed $value Typed value.
	 * @return float
	 */
	public static function sanitize_threshold( $value ) {
		return is_numeric( $value ) ? min( 1.0, max( 0.0, (float) $value ) ) : self::DEFAULT_THRESHOLD;
	}

	/**
	 * Whether all three credentials are saved.
	 *
	 * @return bool
	 */
	public static function has_credentials() {
		return '' !== self::site_key() && '' !== self::project_id() && '' !== self::api_key();
	}

	/**
	 * Posts an event to the assessments endpoint. The key goes in a header, never in the URL.
	 *
	 * @param string $project_id Project ID.
	 * @param string $api_key    API key.
	 * @param array  $event      Assessment event.
	 * @return array|\WP_Error
	 */
	private static function post_assessment( $project_id, $api_key, array $event ) {
		return wp_remote_post(
			sprintf( self::ASSESSMENTS_URL, rawurlencode( $project_id ) ),
			array(
				'timeout' => self::REQUEST_TIMEOUT,
				'headers' => array(
					'Content-Type'   => 'application/json',
					'X-goog-api-key' => $api_key,
				),
				'body'    => wp_json_encode( array( 'event' => $event ) ),
			)
		);
	}

	/**
	 * Asks Google to assess a token with the saved credentials.
	 *
	 * @param string $token Token the browser posted.
	 * @return array|null The assessment, or null when Google did not give one.
	 */
	public static function create_assessment( $token ) {
		$response = self::post_assessment(
			self::project_id(),
			self::api_key(),
			array(
				'token'          => $token,
				'siteKey'        => self::site_key(),
				'expectedAction' => self::ACTION,
				'userIpAddress'  => \OpenBuilder\Widgets\Forms\Module::client_ip(),
				'userAgent'      => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return is_array( $body ) ? $body : null;
	}

	/**
	 * Whether an assessment lets the submission through: a valid token for our action with a score at or above the threshold.
	 *
	 * @param array|null $assessment Assessment.
	 * @return bool
	 */
	public static function assessment_passed( $assessment ) {
		if ( ! is_array( $assessment ) ) {
			return false;
		}
		$props = isset( $assessment['tokenProperties'] ) && is_array( $assessment['tokenProperties'] ) ? $assessment['tokenProperties'] : array();
		if ( empty( $props['valid'] ) || self::ACTION !== ( isset( $props['action'] ) ? $props['action'] : '' ) ) {
			return false;
		}
		$score = isset( $assessment['riskAnalysis']['score'] ) ? $assessment['riskAnalysis']['score'] : null;
		return is_numeric( $score ) && (float) $score >= self::threshold();
	}

	/**
	 * Whether Google accepts a project and API key. It answers a placeholder token with 200 only then;
	 * a wrong key ID is not caught.
	 *
	 * @param string $project_id Project ID.
	 * @param string $api_key    API key.
	 * @param string $site_key   Key ID.
	 * @return bool
	 */
	public static function validate_credentials( $project_id, $api_key, $site_key ) {
		$response = self::post_assessment(
			$project_id,
			$api_key,
			array(
				'token'   => self::CREDENTIALS_CHECK_TOKEN,
				'siteKey' => $site_key,
			)
		);
		return ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		$notice = String_Prop_Type::make()->default( '' );
		if ( class_exists( '\Elementor\Modules\Components\PropTypes\Overridable_Prop_Type' ) ) {
			$notice->meta( \Elementor\Modules\Components\PropTypes\Overridable_Prop_Type::ignore() );
		}
		if ( class_exists( '\Elementor\Modules\AtomicWidgets\PropTypes\Prop_Duplication_Behavior' ) ) {
			$notice->meta( \Elementor\Modules\AtomicWidgets\PropTypes\Prop_Duplication_Behavior::clear() );
		}

		return array(
			'classes'               => Classes_Prop_Type::make()->default( array() ),
			'position'              => String_Prop_Type::make()
				->enum( array( self::POSITION_BOTTOM_RIGHT, self::POSITION_BOTTOM_LEFT, self::POSITION_INLINE ) )
				->default( self::POSITION_BOTTOM_RIGHT )
				->meta( 'llm_configurable', true )
				->description( 'Where the reCAPTCHA badge is shown: "bottomright" and "bottomleft" pin it to the screen corner, "inline" places it inside the form.' ),
			'attributes'            => self::attributes_prop(),
			self::CSSID             => self::cssid_prop( 'ID of the Score-based reCAPTCHA element, should be unique. Optional, a default is generated' ),
			self::SETUP_NOTICE_PROP => $notice,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		$notice = '\Elementor\Modules\AtomicWidgets\Controls\Types\Notice_Control';
		if ( ! self::has_credentials() && class_exists( $notice ) ) {
			$items = array(
				$notice::bind_to( self::SETUP_NOTICE_PROP )
					->set_notice_type( 'info' )
					->set_heading( esc_html__( 'Connect score-based reCAPTCHA', 'openbuilder' ) )
					->set_content( esc_html__( 'Add your score-based reCAPTCHA keys under Integrations to protect this form from spam.', 'openbuilder' ) )
					->set_button_text( esc_html__( 'Set up', 'openbuilder' ) )
					->set_button_url( Recaptcha_Admin::get_section_url() ),
			);
		} else {
			$items = array(
				Select_Control::bind_to( 'position' )
					->set_label( __( 'Position', 'openbuilder' ) )
					->set_options(
						array(
							array(
								'label' => __( 'Bottom right', 'openbuilder' ),
								'value' => self::POSITION_BOTTOM_RIGHT,
							),
							array(
								'label' => __( 'Bottom left', 'openbuilder' ),
								'value' => self::POSITION_BOTTOM_LEFT,
							),
							array(
								'label' => __( 'Inline', 'openbuilder' ),
								'value' => self::POSITION_INLINE,
							),
						)
					),
			);
		}

		return array(
			Section::make()->set_label( __( 'Content', 'openbuilder' ) )->set_id( 'content' )->set_items( $items ),
			$this->settings_section(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/recaptcha-score' => self::template( 'recaptcha-score' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_template_extra_context(): array {
		return array(
			'site_key'         => self::site_key(),
			'recaptcha_action' => self::ACTION,
			'token_field'      => self::TOKEN_FIELD,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_depends() {
		$depends = parent::get_script_depends();
		if ( ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			$depends[] = self::SCRIPT_HANDLE;
		}
		return $depends;
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_frontend_handlers() {
		wp_register_script(
			self::SCRIPT_HANDLE,
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/forms-atomic-recaptcha.js' ),
			array(),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Not part of the page text.
	 *
	 * @return string
	 */
	public function render_markdown(): string {
		return '';
	}

	/**
	 * Inline rule: no badge inside the editor.
	 *
	 * @return string
	 */
	public static function get_inline_styles() {
		return '.elementor-editor-active .' . self::get_element_type() . '-base { display: none !important; }';
	}
}
