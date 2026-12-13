<?php
/**
 * Actions after submit.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds the actions in the order they run.
 */
class Registry {

	/**
	 * Actions by name.
	 *
	 * @var Action_Base[]
	 */
	private $actions = array();

	/**
	 * Registers the built-in actions.
	 */
	public function __construct() {
		if ( \OpenBuilder\Widgets\Forms\Module::instance()->submissions_enabled() ) {
			$this->register( new Save_To_Database() );
		}
		$this->register( new Email() );
		$this->register( new Email2() );
		$this->register( new Redirect() );
		$this->register( new Webhook() );
		foreach ( Integration::definitions() as $name => $definition ) {
			$this->register( new Integration( $name, $definition ) );
		}
		$this->register( new Slack() );
		$this->register( new Discord() );
		$this->register( new Activity_Log() );
		$this->register( new Cf7db() );

		if ( class_exists( '\WYSIJA' ) ) {
			$this->register( new Integration( 'mailpoet', Integration::mailpoet_definition( 'mailpoet' ) ) );
		}
		if ( class_exists( '\MailPoet\API\API' ) ) {
			$this->register( new Integration( 'mailpoet3', Integration::mailpoet_definition( 'mailpoet3' ) ) );
		}

		/**
		 * Lets other code add actions after submit.
		 *
		 * @param Registry $registry Registry.
		 */
		do_action( 'openbuilder/forms/actions/register', $this );
	}

	/**
	 * Adds an action.
	 *
	 * @param Action_Base $action Action.
	 */
	public function register( $action ) {
		$this->actions[ $action->get_name() ] = $action;
	}

	/**
	 * All actions.
	 *
	 * @return Action_Base[]
	 */
	public function all() {
		return $this->actions;
	}

	/**
	 * One action.
	 *
	 * @param string $name Name.
	 * @return Action_Base|null
	 */
	public function get( $name ) {
		return isset( $this->actions[ $name ] ) ? $this->actions[ $name ] : null;
	}
}
