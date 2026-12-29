<?php
/**
 * Forms feature: field types, actions after submit and the submit endpoint.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central registry for the form widget: knows the field types, the actions
 * and wires the AJAX endpoint saved forms post to.
 */
class Module {

	/**
	 * Control type of the fields repeater. Saved data is a plain repeater.
	 */
	const FIELDS_REPEATER = Controls_Manager::REPEATER;

	/**
	 * Option that turns the submissions store off ('1' = off), shared with
	 * the premium add-on so the site keeps its choice.
	 */
	const SUBMISSIONS_DISABLED_OPTION = 'elementor_form-submissions';

	/**
	 * Instance.
	 *
	 * @var Module|null
	 */
	private static $instance = null;

	/**
	 * Field handlers by type.
	 *
	 * @var Fields\Field_Base[]|null
	 */
	private $fields = null;

	/**
	 * Actions registry.
	 *
	 * @var Actions\Registry|null
	 */
	private $actions = null;

	/**
	 * AJAX handler for a submission request.
	 *
	 * @var Ajax_Handler|null
	 */
	private $ajax_handler = null;

	/**
	 * Returns the instance.
	 *
	 * @return Module
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		if ( null === $this->ajax_handler && Ajax_Handler::is_form_submitted() ) {
			$this->ajax_handler = new Ajax_Handler();
			add_action( 'wp_ajax_' . Ajax_Handler::ACTION, array( $this->ajax_handler, 'ajax_send_form' ) );
			add_action( 'wp_ajax_nopriv_' . Ajax_Handler::ACTION, array( $this->ajax_handler, 'ajax_send_form' ) );

			/**
			 * Fires when the module initializes the handler for a form submission.
			 *
			 * @param Module $module Form module.
			 */
			do_action( 'openbuilder/forms/form_submitted', $this );
		}

		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
		add_action( 'elementor/frontend/before_register_scripts', array( $this, 'register_recaptcha_scripts' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
		Actions\Mailing_Services::register();
		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			add_action( 'elementor/ajax/register_actions', array( $this, 'register_ajax_actions' ) );
		}

		if ( $this->submissions_enabled() ) {
			add_action( 'admin_init', array( Submissions\Migration::class, 'install' ) );
			add_action( 'wp_scheduled_delete', array( Submissions\Query::class, 'delete_old_trash' ) );
		}
	}

	/**
	 * Registers the field mapping control.
	 *
	 * @param \Elementor\Controls_Manager $controls Controls manager.
	 */
	public function register_controls( $controls ) {
		$controls->register( new Fields_Map_Control() );
	}

	/**
	 * Whether submissions are collected.
	 *
	 * @return bool
	 */
	public function submissions_enabled() {
		return '1' !== get_option( self::SUBMISSIONS_DISABLED_OPTION );
	}

	/**
	 * Field handlers by type.
	 *
	 * @return Fields\Field_Base[]
	 */
	public function fields() {
		if ( null === $this->fields ) {
			$this->fields = array();
			$list         = array(
				new Fields\Time(),
				new Fields\Date(),
				new Fields\Tel(),
				new Fields\Number(),
				new Fields\Acceptance(),
				new Fields\Upload(),
				new Fields\Step(),
				new Fields\Recaptcha(),
				new Fields\Recaptcha_V3(),
				new Fields\Honeypot(),
			);

			/**
			 * Filters the form field handlers.
			 *
			 * @param Fields\Field_Base[] $list Handlers.
			 */
			foreach ( apply_filters( 'openbuilder/forms/fields', $list ) as $field ) {
				$this->fields[ $field->get_type() ] = $field;
			}
		}
		return $this->fields;
	}

	/**
	 * Handler of one field type.
	 *
	 * @param string $type Field type.
	 * @return Fields\Field_Base|null
	 */
	public function field( $type ) {
		$fields = $this->fields();
		return isset( $fields[ $type ] ) ? $fields[ $type ] : null;
	}

	/**
	 * Actions registry.
	 *
	 * @return Actions\Registry
	 */
	public function actions() {
		if ( null === $this->actions ) {
			$this->actions = new Actions\Registry();
		}
		return $this->actions;
	}

	/**
	 * Premium name for the registrars: `$module->actions_registrar` and
	 * `$module->fields_registrar`.
	 *
	 * @param string $name Property name.
	 * @return object|null
	 */
	public function __get( $name ) {
		if ( 'actions_registrar' === $name ) {
			return $this->actions();
		}
		if ( 'fields_registrar' === $name ) {
			return \OpenBuilder\Compat\ProHooks::fields_registrar();
		}
		return null;
	}

	/**
	 * Registers a field type.
	 *
	 * @deprecated 3.5.0 Use `fields_registrar->register()` instead.
	 *
	 * @param string $type     Field type.
	 * @param object $instance Field.
	 */
	public function add_form_field_type( $type, $instance ) {
		_deprecated_function( __METHOD__, '3.5.0', 'fields_registrar->register()' );
		\OpenBuilder\Compat\ProHooks::fields_registrar()->register( $instance, $type );
	}

	/**
	 * Registers an action.
	 *
	 * @deprecated 3.5.0 Use `actions_registrar->register()` instead.
	 *
	 * @param string              $id       Action id.
	 * @param Actions\Action_Base $instance Action.
	 */
	public function add_form_action( $id, $instance ) {
		_deprecated_function( __METHOD__, '3.5.0', 'actions_registrar->register()' );
		$this->actions()->register( $instance, $id );
	}

	/**
	 * One action, or all of them.
	 *
	 * @deprecated 3.5.0 Use `actions_registrar->get()` instead.
	 *
	 * @param string|null $id Action id.
	 * @return Actions\Action_Base|Actions\Action_Base[]|null
	 */
	public function get_form_actions( $id = null ) {
		_deprecated_function( __METHOD__, '3.5.0', 'actions_registrar->get()' );
		return $this->actions()->get( $id );
	}

	/**
	 * Actions a new form starts with.
	 *
	 * @return string[]
	 */
	public function default_submit_actions() {
		$actions = array( 'email' );
		if ( $this->submissions_enabled() ) {
			$actions[] = 'save-to-database';
		}
		/**
		 * Filters the initial actions for a new form.
		 *
		 * @param string[] $actions Default submit actions.
		 */
		return apply_filters( 'openbuilder/forms/default_submit_actions', $actions );
	}

	/**
	 * Main post of the document being rendered.
	 *
	 * @return int
	 */
	public static function current_post_id() {
		$documents = \Elementor\Plugin::$instance->documents;
		if ( isset( $documents ) && $documents->get_current() ) {
			return $documents->get_current()->get_main_id();
		}
		return get_the_ID();
	}

	/**
	 * Finds an element by ID in document data.
	 *
	 * @param array  $elements Elements.
	 * @param string $id       Element ID.
	 * @return array|false
	 */
	public static function find_element( $elements, $id ) {
		foreach ( (array) $elements as $element ) {
			if ( isset( $element['id'] ) && $id === $element['id'] ) {
				return $element;
			}
			if ( ! empty( $element['elements'] ) ) {
				$found = self::find_element( $element['elements'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return false;
	}

	/**
	 * Site domain without "www.".
	 *
	 * @return string
	 */
	public static function site_domain() {
		return str_ireplace( 'www.', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/**
	 * Visitor IP address.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR' );
		foreach ( $keys as $key ) {
			$value = isset( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
			if ( $value && filter_var( $value, FILTER_VALIDATE_IP ) ) {
				return $value;
			}
		}
		return '127.0.0.1';
	}

	/**
	 * Registers the Google reCAPTCHA loader under the handles saved pages use.
	 */
	public function register_recaptcha_scripts() {
		foreach ( array( 'elementor-recaptcha-api', 'elementor-recaptcha_v3-api' ) as $handle ) {
			if ( ! wp_script_is( $handle, 'registered' ) ) {
				wp_register_script( $handle, 'https://www.google.com/recaptcha/api.js?render=explicit', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- external API.
			}
		}
	}

	/**
	 * Registers Pro's editor request for the lists, groups, tags and fields of a mailing service, so
	 * code written against Pro's "pro_forms_panel_action_data" contract keeps working while the
	 * "Premium Add-on Hooks" module is on. Our own editor uses `openbuilder_forms_integration_data`.
	 *
	 * @param \Elementor\Core\Common\Modules\Ajax\Module $ajax Elementor's AJAX manager.
	 */
	public function register_ajax_actions( $ajax ) {
		if ( \OpenBuilder\Compat\ProHooks::is_active() ) {
			$ajax->register_ajax_action( 'pro_forms_panel_action_data', array( $this, 'forms_panel_action_data' ) );
		}
	}

	/**
	 * Answers "pro_forms_panel_action_data": the document must exist and be editable by the current user.
	 *
	 * @param array $data Request values.
	 * @return array|null
	 * @throws \Exception When the request is refused or the service fails.
	 */
	public function forms_panel_action_data( array $data ) {
		return Actions\Mailing_Services::panel_request( $data );
	}

	/**
	 * Editor helper: gives new form fields a unique ID and loads the lists of mailing services.
	 */
	public function enqueue_editor_script() {
		wp_enqueue_script( 'ob-forms-editor', \OpenBuilder\Support\Assets::src( 'assets/js/frontend/forms-editor.js' ), array( 'elementor-editor', 'wp-i18n' ), OPENBUILDER_VERSION, true );
		wp_localize_script(
			'ob-forms-editor',
			'obFormsEditor',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'action'   => Actions\Mailing_Services::AJAX_ACTION,
				'nonce'    => wp_create_nonce( Actions\Mailing_Services::AJAX_ACTION ),
				'services' => array(
					'mailchimp'      => array(
						'source' => 'mailchimp_api_key_source',
						'key'    => 'mailchimp_api_key',
						'list'   => 'mailchimp_list',
						'groups' => 'mailchimp_groups',
						'map'    => 'mailchimp_fields_map',
					),
					'drip'           => array(
						'source' => 'drip_api_token_source',
						'key'    => 'drip_custom_api_token',
						'list'   => 'drip_account',
						'map'    => 'drip_fields_map',
					),
					'activecampaign' => array(
						'source' => 'activecampaign_api_credentials_source',
						'key'    => 'activecampaign_api_key',
						'url'    => 'activecampaign_api_url',
						'list'   => 'activecampaign_list',
						'map'    => 'activecampaign_fields_map',
					),
					'getresponse'    => array(
						'source' => 'getresponse_api_key_source',
						'key'    => 'getresponse_custom_api_key',
						'list'   => 'getresponse_list',
						'map'    => 'getresponse_fields_map',
					),
					'convertkit'     => array(
						'source' => 'convertkit_api_key_source',
						'key'    => 'convertkit_custom_api_key',
						'list'   => 'convertkit_form',
						'tags'   => 'convertkit_tags',
						'map'    => 'convertkit_fields_map',
					),
					'mailerlite'     => array(
						'source' => 'mailerlite_api_key_source',
						'key'    => 'mailerlite_custom_api_key',
						'list'   => 'mailerlite_group',
						'map'    => 'mailerlite_fields_map',
					),
					'mailpoet'       => array(
						'list'     => 'mailpoet_lists',
						'multiple' => true,
						'map'      => 'mailpoet_fields_map',
					),
					'mailpoet3'      => array(
						'list'     => 'mailpoet3_lists',
						'multiple' => true,
						'map'      => 'mailpoet3_fields_map',
					),
				),
			)
		);
	}
}
