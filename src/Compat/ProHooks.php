<?php
/**
 * Runs code written for the premium add-on's hooks.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat;

use OpenBuilder\Environment;
use OpenBuilder\Support\Frontend;
use OpenBuilder\Widgets\Forms\Actions\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sites built with the premium add-on often carry custom code and add-ons that
 * hook into it: a CRM hand-off on `elementor_pro/forms/new_record`, an extra
 * form action, a custom theme condition, a button that opens a popup through
 * `elementorProFrontend`. OpenBuilder fires its own `openbuilder/*` hooks, so
 * that code would stop running without a word.
 *
 * This class fires the premium hook next to each OpenBuilder hook that mirrors
 * it, with the same arguments, and answers the premium class names that such
 * code extends or type-hints with OpenBuilder's own classes.
 *
 * It only loads while the premium add-on is not active (see Compat), so no
 * hook ever fires twice. `elementor_pro/init` is deliberately not fired: code
 * hooked there expects the whole premium plugin object.
 */
class ProHooks {

	/**
	 * Actions: OpenBuilder hook => premium hook and number of arguments.
	 *
	 * @var array<string, array{0: string, 1: int}>
	 */
	const ACTIONS = array(
		'openbuilder/forms/new_record'            => array( 'elementor_pro/forms/new_record', 2 ),
		'openbuilder/forms/validation'            => array( 'elementor_pro/forms/validation', 2 ),
		'openbuilder/forms/process'               => array( 'elementor_pro/forms/process', 2 ),
		'openbuilder/forms/actions/after_run'     => array( 'elementor_pro/forms/actions/after_run', 2 ),
		'openbuilder/forms/actions/register'      => array( 'elementor_pro/forms/actions/register', 1 ),
		'openbuilder/forms/form_submitted'        => array( 'elementor_pro/forms/form_submitted', 1 ),
		'openbuilder/forms/mail_sent'             => array( 'elementor_pro/forms/mail_sent', 2 ),
		'openbuilder/forms/webhooks/response'     => array( 'elementor_pro/forms/webhooks/response', 2 ),
		'openbuilder/forms/pre_render'            => array( 'elementor-pro/forms/pre_render', 2 ),
		'openbuilder/theme/register_conditions'   => array( 'elementor/theme/register_conditions', 1 ),
		'openbuilder/forms/atomic/form_submitted' => array( 'elementor_pro/atomic_forms/form_submitted', 1 ),
	);

	/**
	 * Filters: OpenBuilder hook => premium hook and number of arguments.
	 *
	 * @var array<string, array{0: string, 1: int}>
	 */
	const FILTERS = array(
		'openbuilder/forms/record/actions_before'     => array( 'elementor_pro/forms/record/actions_before', 2 ),
		'openbuilder/forms/submit_actions'            => array( 'elementor_pro/forms/submit_actions', 3 ),
		'openbuilder/forms/default_submit_actions'    => array( 'elementor_pro/forms/default_submit_actions', 1 ),
		'openbuilder/forms/validation/skip_all'       => array( 'elementor_pro/forms/validation/skip_all', 3 ),
		'openbuilder/forms/validation/skip_all_strip_types' => array( 'elementor_pro/forms/validation/skip_all_strip_types', 1 ),
		'openbuilder/forms/validation/skip_types'     => array( 'elementor_pro/forms/validation/skip_types', 1 ),
		'openbuilder/forms/wp_mail_fields'            => array( 'elementor_pro/forms/wp_mail_fields', 2 ),
		'openbuilder/forms/wp_mail_headers'           => array( 'elementor_pro/forms/wp_mail_headers', 1 ),
		'openbuilder/forms/wp_mail_message'           => array( 'elementor_pro/forms/wp_mail_message', 1 ),
		'openbuilder/forms/webhooks/request_args'     => array( 'elementor_pro/forms/webhooks/request_args', 2 ),
		'openbuilder/forms/slack/webhook_args'        => array( 'elementor_pro/forms/slack/webhook_args', 1 ),
		'openbuilder/forms/discord/webhook_args'      => array( 'elementor_pro/forms/discord/webhook_args', 1 ),
		'openbuilder/forms/upload/blocked_extensions' => array( 'elementor_pro/forms/filetypes/blacklist', 1 ),
		'openbuilder/forms/upload_path'               => array( 'elementor_pro/forms/upload_path', 1 ),
		'openbuilder/forms/upload_url'                => array( 'elementor_pro/forms/upload_url', 2 ),
		'openbuilder/forms/render/item'               => array( 'elementor_pro/forms/render/item', 3 ),
		'openbuilder/forms/atomic/spam_check'         => array( 'elementor_pro/atomic_forms/spam_check', 5 ),
		'openbuilder/forms/atomic/email_headers'      => array( 'elementor_pro/atomic_forms/email_headers', 3 ),
		'openbuilder/forms/atomic/email_message'      => array( 'elementor_pro/atomic_forms/email_message', 3 ),
		'openbuilder/forms/atomic/webhook_args'       => array( 'elementor_pro/atomic_forms/webhooks/request_args', 4 ),
		'openbuilder/forms/atomic/action_log_label'   => array( 'elementor_pro/atomic_forms/action_log_label', 2 ),
	);

	/**
	 * Premium class names that custom code extends or type-hints, and the
	 * OpenBuilder class that answers each.
	 *
	 * @var array<string, string>
	 */
	const CLASS_MAP = array(
		'ElementorPro\Modules\Forms\Classes\Form_Record'  => 'OpenBuilder\Widgets\Forms\Form_Record',
		'ElementorPro\Modules\Forms\Classes\Ajax_Handler' => 'OpenBuilder\Widgets\Forms\Ajax_Handler',
		'ElementorPro\Modules\Forms\Classes\Action_Base'  => 'OpenBuilder\Widgets\Forms\Actions\Action_Base',
		'ElementorPro\Core\Utils\Registrar'               => 'OpenBuilder\Compat\Pro\Registrar',
		'ElementorPro\Modules\Forms\Registrars\Form_Actions_Registrar' => 'OpenBuilder\Widgets\Forms\Actions\Registry',
		'ElementorPro\Modules\Forms\Registrars\Form_Fields_Registrar' => 'OpenBuilder\Compat\Pro\Fields_Registrar',
		'ElementorPro\Modules\Forms\Module'               => 'OpenBuilder\Widgets\Forms\Module',
		'ElementorPro\Modules\Forms\Fields\Field_Base'    => 'OpenBuilder\Compat\Pro\Field_Base',
		'ElementorPro\Modules\ThemeBuilder\Conditions\Condition_Base' => 'OpenBuilder\ThemeBuilder\Conditions\Condition',
		'ElementorPro\Modules\ThemeBuilder\Classes\Conditions_Manager' => 'OpenBuilder\ThemeBuilder\Conditions\ConditionsManager',
		'ElementorPro\Modules\DisplayConditions\Conditions\Base\Condition_Base' => 'OpenBuilder\Compat\Pro\DisplayConditions\Condition_Base',
		'ElementorPro\Modules\DisplayConditions\Classes\Conditions_Manager' => 'OpenBuilder\Compat\Pro\DisplayConditions\Conditions_Manager',
		'ElementorPro\Modules\DisplayConditions\Classes\And_Condition' => 'OpenBuilder\Compat\Pro\DisplayConditions\And_Condition',
		'ElementorPro\Modules\DisplayConditions\Classes\Or_Condition' => 'OpenBuilder\Compat\Pro\DisplayConditions\Or_Condition',
		'ElementorPro\Modules\ThemeBuilder\Module'        => 'OpenBuilder\ThemeBuilder\Module',
		'ElementorPro\Modules\AtomicForm\Actions\Action_Base' => 'OpenBuilder\Compat\Pro\AtomicForms\Action_Base',
		'ElementorPro\Modules\AtomicForm\Actions\Action_Runner' => 'OpenBuilder\Compat\Pro\AtomicForms\Action_Runner',
		'ElementorPro\Modules\AtomicForm\Actions\Action_Log_Presenter' => 'OpenBuilder\Compat\Pro\AtomicForms\Action_Log_Presenter',
		'ElementorPro\Modules\AtomicForm\Actions\Action_Type' => 'OpenBuilder\Compat\Pro\AtomicForms\Action_Type',
	);

	/**
	 * Whether the layer is running in this request.
	 *
	 * @var bool
	 */
	private static $active = false;

	/**
	 * Form fields added through `elementor_pro/forms/fields/register`.
	 *
	 * @var Pro\Fields_Registrar|null
	 */
	private static $fields_registrar = null;

	/**
	 * Display conditions added through `elementor/display_conditions/register`.
	 *
	 * @var Pro\DisplayConditions\Conditions_Manager|null
	 */
	private static $display_conditions = null;

	/**
	 * Whether `elementor_pro/forms/fields/register` has fired.
	 *
	 * @var bool
	 */
	private static $fields_registered = false;

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		if ( self::$active || Environment::is_premium_active() ) {
			return;
		}
		self::$active = true;

		spl_autoload_register( array( __CLASS__, 'autoload_alias' ) );

		foreach ( self::ACTIONS as $hook => $target ) {
			add_action(
				$hook,
				static function ( ...$args ) use ( $target ) {
					self::fire( $target[0], ...$args );
				},
				10,
				$target[1]
			);
		}

		foreach ( self::FILTERS as $hook => $target ) {
			add_filter(
				$hook,
				static function ( ...$args ) use ( $target ) {
					return self::filter( $target[0], ...$args );
				},
				10,
				$target[1]
			);
		}

		// Field add-ons register on their own hook; the premium add-on fires it once Elementor is ready.
		if ( did_action( 'elementor/init' ) ) {
			$this->register_fields();
		} else {
			add_action( 'elementor/init', array( $this, 'register_fields' ), 20 );
		}

		add_action( 'elementor/frontend/after_enqueue_scripts', array( $this, 'print_frontend_object' ), 20 );
	}

	/**
	 * Whether the layer is running.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return self::$active;
	}

	/**
	 * Fires a premium action when the layer is running.
	 *
	 * @param string $hook    Premium hook name.
	 * @param mixed  ...$args Arguments.
	 */
	public static function fire( $hook, ...$args ) {
		if ( ! self::$active || ! has_action( $hook ) ) {
			return;
		}
		self::alias_loaded_classes();
		do_action( $hook, ...$args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Relays an Elementor Pro compatible hook whose name is passed in by the caller.
	}

	/**
	 * Applies a premium filter when the layer is running.
	 *
	 * @param string $hook    Premium hook name.
	 * @param mixed  $value   Value.
	 * @param mixed  ...$args Further arguments.
	 * @return mixed
	 */
	public static function filter( $hook, $value, ...$args ) {
		if ( ! self::$active || ! has_filter( $hook ) ) {
			return $value;
		}
		self::alias_loaded_classes();
		return apply_filters( $hook, $value, ...$args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Relays an Elementor Pro compatible hook whose name is passed in by the caller.
	}

	/**
	 * Answers a premium class name with OpenBuilder's class when code extends it.
	 *
	 * @param string $class Class name being loaded.
	 */
	public static function autoload_alias( $class ) {
		$class = ltrim( $class, '\\' );
		if ( isset( self::CLASS_MAP[ $class ] ) && class_exists( self::CLASS_MAP[ $class ] ) ) {
			class_alias( self::CLASS_MAP[ $class ], $class );
		}
	}

	/**
	 * A type hint does not load a class, so the names of classes that are
	 * already in memory are answered before a premium hook runs. Otherwise
	 * a callback declared with the premium class name would reject
	 * OpenBuilder's object.
	 */
	private static function alias_loaded_classes() {
		foreach ( self::CLASS_MAP as $alias => $class ) {
			if ( class_exists( $class, false ) && ! class_exists( $alias, false ) ) {
				class_alias( $class, $alias );
			}
		}
	}

	/**
	 * Lets older add-ons register actions before the current registration hook,
	 * as `Form_Actions_Registrar::init()` does.
	 *
	 * @param Registry $registrar Form actions registrar.
	 */
	public static function register_legacy_form_actions( $registrar ) {
		if ( ! self::$active || ! has_action( 'elementor_pro/forms/register_action' ) ) {
			return;
		}

		self::alias_loaded_classes();
		$modules     = isset( \Elementor\Plugin::$instance->modules_manager ) ? \Elementor\Plugin::$instance->modules_manager : null;
		$dev_tools   = $modules ? $modules->get_modules( 'dev-tools' ) : null;
		$deprecation = $dev_tools && isset( $dev_tools->deprecation ) ? $dev_tools->deprecation : null;
		if ( $deprecation ) {
			$deprecation->do_deprecated_action(
				'elementor_pro/forms/register_action',
				array( $registrar ),
				'3.5.0',
				'elementor_pro/forms/actions/register'
			);
			return;
		}

		_deprecated_hook( 'elementor_pro/forms/register_action', '3.5.0', 'elementor_pro/forms/actions/register' );
		do_action( 'elementor_pro/forms/register_action', $registrar ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Premium hook kept for older add-ons.
	}

	/**
	 * Registrar of custom field types, the premium `Form_Fields_Registrar`.
	 *
	 * @return Pro\Fields_Registrar
	 */
	public static function fields_registrar() {
		if ( null === self::$fields_registrar ) {
			self::$fields_registrar = new Pro\Fields_Registrar();
		}
		return self::$fields_registrar;
	}

	/**
	 * The custom atomic form action of a type that an add-on registered on
	 * `elementor_pro/atomic_forms/actions/register`; null when the layer is not
	 * running or no add-on registered that type.
	 *
	 * @param string $type Action type.
	 * @return Pro\AtomicForms\Action_Base|null
	 */
	public static function atomic_action( $type ) {
		if ( ! self::$active ) {
			return null;
		}
		self::alias_loaded_classes();
		Pro\AtomicForms\Action_Runner::init();
		return Pro\AtomicForms\Action_Runner::create_action( (string) $type );
	}

	/**
	 * Registry of display conditions that add-ons registered, created on
	 * first use and filled once; null when the layer is not running.
	 *
	 * @return Pro\DisplayConditions\Conditions_Manager|null
	 */
	public static function display_conditions() {
		if ( ! self::$active ) {
			return null;
		}
		if ( null === self::$display_conditions ) {
			self::alias_loaded_classes();
			self::$display_conditions = new Pro\DisplayConditions\Conditions_Manager();
			self::$display_conditions->register_conditions();
		}
		return self::$display_conditions;
	}

	/**
	 * Lets field add-ons register their field types, once.
	 */
	public function register_fields() {
		if ( ! self::$active || self::$fields_registered ) {
			return;
		}
		self::$fields_registered = true;
		self::fire( 'elementor_pro/forms/fields/register', self::fields_registrar() );
	}

	/**
	 * Gives front-end scripts the `elementorProFrontend` object they call to
	 * open and close popups.
	 */
	public function print_frontend_object() {
		if ( ! wp_script_is( Frontend::HANDLE, 'enqueued' ) ) {
			return;
		}

		$script = '( function ( w ) {'
			. 'if ( w.elementorProFrontend ) { return; }'
			. 'var c = w.OpenBuilderFrontendConfig || {};'
			. 'function call( method, settings, event ) {'
			. 'if ( w.openBuilderPopups && w.openBuilderPopups[ method ] ) { w.openBuilderPopups[ method ]( settings || {}, event ); }'
			. '}'
			. 'w.elementorProFrontend = {'
			. 'config: { ajaxurl: c.ajaxurl, urls: c.urls || {} },'
			. 'modules: { popup: {'
			. 'showPopup: function ( settings, event ) { call( "show", settings, event ); },'
			. 'closePopup: function ( settings, event ) { call( "close", settings, event ); }'
			. '} }'
			. '};'
			. '}( window ) );';

		wp_add_inline_script( Frontend::HANDLE, $script, 'after' );
	}
}
