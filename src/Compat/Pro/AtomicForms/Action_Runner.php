<?php
/**
 * Registry of custom atomic form actions.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\AtomicForms;

use OpenBuilder\Compat\ProHooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\AtomicForm\Actions\Action_Runner`. Add-ons call `register_action()` from
 * `elementor_pro/atomic_forms/actions/register`; the form run looks an unknown action type up here.
 * The built-in actions stay in OpenBuilder's own run and cannot be replaced.
 */
class Action_Runner {

	const PRO_CLASS = 'ElementorPro\Modules\AtomicForm\Actions\Action_Runner';
	const HOOK      = 'elementor_pro/atomic_forms/actions/register';

	/**
	 * Registered actions by type.
	 *
	 * @var Action_Base[]
	 */
	private static $actions = array();

	/**
	 * Whether the registration hook has fired.
	 *
	 * @var bool
	 */
	private static $initialized = false;

	/**
	 * Registers an action; a later one of the same type replaces it.
	 *
	 * @param Action_Base $action Action.
	 */
	public static function register_action( Action_Base $action ): void {
		self::$actions[ $action->get_type() ] = $action;
	}

	/**
	 * The action of a type.
	 *
	 * @param string $type Type.
	 * @return Action_Base|null
	 */
	public static function create_action( string $type ): ?Action_Base {
		return isset( self::$actions[ $type ] ) ? self::$actions[ $type ] : null;
	}

	/**
	 * Registered actions.
	 *
	 * @return Action_Base[]
	 */
	public static function get_registered_actions(): array {
		return self::$actions;
	}

	/**
	 * Whether a type is registered.
	 *
	 * @param string $type Type.
	 * @return bool
	 */
	public static function has_action( string $type ): bool {
		return isset( self::$actions[ $type ] );
	}

	/**
	 * Fires the registration hook once, with the runner class as its argument like the premium add-on does.
	 */
	public static function init(): void {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;
		ProHooks::fire( self::HOOK, self::PRO_CLASS );
	}
}
