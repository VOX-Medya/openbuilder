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

	const POSITION_BOTTOM_RIGHT = 'bottomright';
	const POSITION_BOTTOM_LEFT  = 'bottomleft';
	const POSITION_INLINE       = 'inline';
	const SETUP_NOTICE_PROP     = '_recaptcha_score_setup_notice';
	const NEW_UNTIL_VERSION     = '4.4';
	const ACTION                = 'atomic_form_submit';
	const TOKEN_FIELD           = 'recaptcha_score_token';
	const SCRIPT_HANDLE         = 'ob-forms-atomic-recaptcha';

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
	 * Whether all three credentials are saved.
	 *
	 * @return bool
	 */
	public static function has_credentials() {
		return '' !== self::site_key()
			&& '' !== trim( (string) get_option( self::OPTION_PROJECT_ID, '' ) )
			&& '' !== trim( (string) get_option( self::OPTION_API_KEY, '' ) );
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
					->set_button_url( admin_url( 'admin.php?page=elementor-settings#tab-integrations' ) ),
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
