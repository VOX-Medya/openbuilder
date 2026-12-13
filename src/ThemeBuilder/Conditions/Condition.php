<?php
/**
 * Base class for a display condition.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Conditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A display condition decides whether a theme template applies to the current request.
 *
 * Conditions are stored as strings like "include/singular/post/42", that is
 * type/name/sub_name/sub_id. The names, the matching rules and the priority
 * numbers follow the format used by existing sites, so templates saved earlier
 * keep matching the same pages.
 */
abstract class Condition {

	/**
	 * Names of conditions nested under this one.
	 *
	 * @var string[]
	 */
	protected $sub_conditions = array();

	/**
	 * Registry used to add nested conditions created at runtime.
	 *
	 * @var ConditionsManager|null
	 */
	protected $manager = null;

	/**
	 * Lower numbers win when several templates match.
	 *
	 * @return int
	 */
	public static function get_priority() {
		return 100;
	}

	/**
	 * Group of the condition: general, archive or singular.
	 *
	 * @return string
	 */
	abstract public static function get_type();

	/**
	 * Machine name stored in the condition string.
	 *
	 * @return string
	 */
	abstract public function get_name();

	/**
	 * Human label.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Label used when the condition has no specific ID ("All posts").
	 *
	 * @return string
	 */
	public function get_all_label() {
		return $this->get_label();
	}

	/**
	 * Kind of object a sub ID refers to: post, term, author or empty.
	 *
	 * @return string
	 */
	public function get_id_object() {
		return '';
	}

	/**
	 * Query args used to look up a sub ID (post type or taxonomy).
	 *
	 * @return array
	 */
	public function get_id_query() {
		return array();
	}

	/**
	 * Whether the condition matches the current request.
	 *
	 * @param array $args Arguments, for example `id` for a specific object.
	 * @return bool
	 */
	public function check( $args ) {
		unset( $args );
		return false;
	}

	/**
	 * Names of nested conditions.
	 *
	 * @return string[]
	 */
	public function get_sub_conditions() {
		return $this->sub_conditions;
	}

	/**
	 * Connects the condition to the registry and registers runtime children.
	 *
	 * @param ConditionsManager $manager Registry.
	 */
	public function attach( ConditionsManager $manager ) {
		$this->manager = $manager;
		$this->register_sub_conditions();
	}

	/**
	 * Override to create nested conditions that depend on post types or taxonomies.
	 */
	protected function register_sub_conditions() {}

	/**
	 * Registers a nested condition instance.
	 *
	 * @param Condition $condition Child condition.
	 */
	protected function add_sub_condition( Condition $condition ) {
		$this->manager->register_instance( $condition );
		$this->sub_conditions[] = $condition->get_name();
	}

	/**
	 * Adds a sub condition from outside, as add-ons written for the premium
	 * add-on do on `elementor/theme/register_conditions`.
	 *
	 * @param Condition $condition Condition.
	 */
	public function register_sub_condition( $condition ) {
		if ( $condition instanceof Condition && null !== $this->manager ) {
			$this->add_sub_condition( $condition );
		}
	}

	/**
	 * Data sent to the admin conditions editor.
	 *
	 * @return array
	 */
	public function get_config() {
		return array(
			'name'           => $this->get_name(),
			'label'          => $this->get_label(),
			'all_label'      => $this->get_all_label(),
			'type'           => static::get_type(),
			'sub_conditions' => array_values( $this->get_sub_conditions() ),
			'id_object'      => $this->get_id_object(),
			'id_query'       => $this->get_id_query(),
		);
	}
}
