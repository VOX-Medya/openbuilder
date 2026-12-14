<?php
/**
 * Atomic (v4) form fields.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the atomic form field elements, their shared inline styles and
 * the real `e-form` container in place of Elementor's upgrade placeholder.
 */
class Module {

	const FORM_HANDLERS_HANDLE = 'elementor-v2-form-handlers';

	/**
	 * Whether atomic forms are available on this site.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return defined( 'ELEMENTOR_VERSION' )
			&& version_compare( ELEMENTOR_VERSION, '4.0', '>=' )
			&& \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_atomic_elements' )
			&& \OpenBuilder\Compat\Experiments::is_on( 'e_pro_atomic_form' )
			&& class_exists( '\Elementor\Modules\AtomicWidgets\Elements\Base\Atomic_Widget_Base' );
	}

	/**
	 * Score based reCAPTCHA needs Elementor 4.4.
	 *
	 * @return bool
	 */
	public static function has_recaptcha_score() {
		return version_compare( ELEMENTOR_VERSION, '4.4', '>=' );
	}

	/**
	 * Class that hides the honeypot input; differs per site.
	 *
	 * @return string
	 */
	public static function honeypot_class() {
		return 'e-' . substr( wp_hash( 'e-form-field-hidden-class' ), 0, 7 );
	}

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		// Exports must stay clean even while atomic forms are switched off.
		( new Export_Sanitizer() )->register();
		if ( did_action( 'elementor/init' ) ) {
			$this->init();
		} else {
			add_action( 'elementor/init', array( $this, 'init' ) );
		}
	}

	/**
	 * Starts once Elementor's experiments are known.
	 */
	public function init() {
		if ( ! self::is_active() ) {
			return;
		}
		( new Mailchimp_Properties() )->register();
		( new Collection_Controls() )->register();
		( new Popup_Controls() )->register();
		( new Mailchimp_Controls() )->register();
		( new Recaptcha_Admin() )->register();
		( new Akismet() )->register();
		// Elementor Pro runs the same fixes for its own atomic form fields.
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			add_filter( 'elementor/document/load/data', array( Legacy_Defaults::class, 'normalize' ) );
			add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
			add_action( 'elementor/atomic-widgets/frontend/loader/scripts/register', array( $this, 'require_frontend_config' ) );
		}
		add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'add_inline_styles' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/elements/elements_registered', array( $this, 'register_form_element' ), 20 );
		add_filter( 'elementor/atomic/form/email_action_count', array( $this, 'email_action_count' ) );
		if ( Submit_Handler::is_form_submitted() ) {
			( new Submit_Handler() )->register();
			/**
			 * Fires when an atomic form post arrives.
			 *
			 * @param Module $module The atomic forms module.
			 */
			do_action( 'openbuilder/forms/atomic/form_submitted', $this );
		}
	}

	/**
	 * Makes the form handler load Elementor's frontend script.
	 *
	 * The handler posts to the AJAX URL and nonce in `elementorFrontendConfig`, which that script prints. Elementor
	 * loads it for the form only when something else on the page needs it (Pro does), so on a page with just
	 * atomic widgets, such as the Canvas template, the form silently did nothing.
	 */
	public function require_frontend_config() {
		$scripts = wp_scripts();
		if ( isset( $scripts->registered[ self::FORM_HANDLERS_HANDLE ] ) && ! in_array( 'elementor-frontend', $scripts->registered[ self::FORM_HANDLERS_HANDLE ]->deps, true ) ) {
			$scripts->registered[ self::FORM_HANDLERS_HANDLE ]->deps[] = 'elementor-frontend';
		}
	}

	/**
	 * Editor script that gives copies of fields new IDs and relinks their labels.
	 */
	public function enqueue_editor_script() {
		wp_enqueue_script( 'openbuilder-atomic-form-editor', \OpenBuilder\Support\Assets::src( 'assets/js/editor/atomic-form.js' ), array( 'elementor-editor' ), OPENBUILDER_VERSION, true );
	}

	/**
	 * Element classes by type.
	 *
	 * @return string[]
	 */
	public static function widget_classes() {
		$classes = array( Input::class, Label::class, Textarea::class, Submit_Button::class, Checkbox::class, Radio_Button::class );
		if ( version_compare( ELEMENTOR_VERSION, '4.1', '>=' ) ) {
			$ranges = '\\Elementor\\Modules\\AtomicWidgets\\';
			$extra  = array( Date_Picker::class, Time_Picker::class, Select::class, File_Upload::class, Hidden::class, Honeypot::class );
			// The pickers need Elementor's range prop and control, which some 4.x builds lack.
			foreach ( array(
				Date_Picker::class => 'Date',
				Time_Picker::class => 'Time',
			) as $picker => $kind ) {
				if ( ! class_exists( $ranges . 'PropTypes\\' . $kind . '_Range_Prop_Type' ) || ! class_exists( $ranges . 'Controls\\Types\\' . $kind . '_Range_Control' ) ) {
					$extra = array_diff( $extra, array( $picker ) );
				}
			}
			$classes = array_merge( $classes, array_values( $extra ) );
		}
		if ( self::has_recaptcha_score() ) {
			$classes[] = Recaptcha_Score::class;
		}
		return $classes;
	}

	/**
	 * Registers the field elements.
	 *
	 * @param \Elementor\Widgets_Manager $widgets Widgets manager.
	 */
	public function register_widgets( $widgets ) {
		foreach ( self::widget_classes() as $class ) {
			if ( class_exists( $class ) ) {
				$widgets->register( new $class() );
			}
		}
	}

	/**
	 * Uses Elementor's real `e-form` container (and its message elements)
	 * instead of the upgrade placeholder it registers without the add-on.
	 *
	 * @param \Elementor\Elements_Manager $elements Elements manager.
	 */
	public function register_form_element( $elements ) {
		$ns = '\\Elementor\\Modules\\AtomicWidgets\\Elements\\Atomic_Form\\';
		if ( ! class_exists( $ns . 'Atomic_Form' ) ) {
			return;
		}
		$form    = $ns . 'Atomic_Form';
		$current = $elements->get_element_types( 'e-form' );
		if ( $current instanceof $form ) {
			return;
		}
		$elements->unregister_element_type( 'e-form' );
		$elements->register_element_type( new $form() );
		foreach ( array( 'Form_Success_Message\\Form_Success_Message', 'Form_Error_Message\\Form_Error_Message' ) as $class ) {
			$class = $ns . $class;
			if ( class_exists( $class ) ) {
				$elements->register_element_type( new $class() );
			}
		}
	}

	/**
	 * Two email actions, like before.
	 *
	 * @return int
	 */
	public function email_action_count() {
		return 2;
	}

	/**
	 * Base rules the atomic fields rely on, printed with Elementor's styles.
	 */
	public function add_inline_styles() {
		$rules = array(
			'.e-form-textarea-base:not([data-resizable]) { resize: none; }',
			'.e-form-submit-button-base { cursor: pointer; box-sizing: border-box; }',
			Honeypot::get_inline_styles(),
		);
		if ( self::has_recaptcha_score() ) {
			$rules[] = Recaptcha_Score::get_inline_styles();
		}
		wp_add_inline_style( 'elementor-frontend', implode( ' ', $rules ) );
	}
}
