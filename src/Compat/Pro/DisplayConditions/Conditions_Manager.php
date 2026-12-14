<?php
/**
 * Registry of element display conditions added by add-ons.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro\DisplayConditions;

use OpenBuilder\Compat\ProHooks;
use OpenBuilder\Widgets\Effects\Display_Conditions_Checker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `ElementorPro\Modules\DisplayConditions\Classes\Conditions_Manager`.
 * The rules OpenBuilder ships stay in `Display_Conditions_Checker`; this
 * registry only holds what add-ons register on
 * `elementor/display_conditions/register`, adds their groups from
 * `elementor/display_conditions/register_groups`, describes them to the
 * editor and runs them when an element renders.
 */
class Conditions_Manager {

	/**
	 * Registered rules by name.
	 *
	 * @var Condition_Base[]
	 */
	private $conditions = array();

	/**
	 * Groups, null until first needed.
	 *
	 * @var array|null
	 */
	private $groups = null;

	/**
	 * Constructor. The premium registry takes its module here; there is none.
	 *
	 * @param mixed $display_conditions_module Unused.
	 */
	public function __construct( $display_conditions_module = null ) {
		unset( $display_conditions_module );
	}

	/**
	 * Lets add-ons register their rules.
	 */
	public function register_conditions() {
		/**
		 * Fires when display conditions are registered, so add-ons can call
		 * `register_condition_instance()`.
		 *
		 * @param Conditions_Manager $manager Registry.
		 */
		ProHooks::fire( 'elementor/display_conditions/register', $this );
	}

	/**
	 * Registers a rule. The first rule of a name stays; names must be plain
	 * and must not reuse a rule that OpenBuilder ships.
	 *
	 * @param Condition_Base $instance Rule.
	 * @return false|void False when it was not registered.
	 */
	public function register_condition_instance( Condition_Base $instance ) {
		$id = $instance->get_name();

		if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9_\-]+$/i', $id ) || Display_Conditions_Checker::is_builtin( $id ) ) {
			return false;
		}
		if ( false !== $this->get_condition( $id ) ) {
			return false;
		}

		$this->conditions[ $id ] = $instance;
	}

	/**
	 * Adds a group to the rule picker. An existing group is kept.
	 *
	 * @param string $group_name       Group name.
	 * @param array  $group_properties Properties, `label` at least.
	 */
	public function add_group( $group_name, $group_properties ) {
		if ( null === $this->groups ) {
			$this->get_groups();
		}

		if ( is_string( $group_name ) && '' !== $group_name && is_array( $group_properties ) && ! isset( $this->groups[ $group_name ] ) ) {
			$this->groups[ $group_name ] = $group_properties;
		}
	}

	/**
	 * Groups, "other" last.
	 *
	 * @return array
	 */
	private function get_groups() {
		if ( null === $this->groups ) {
			$this->groups = array(
				'page'    => array( 'label' => __( 'Page', 'openbuilder' ) ),
				'post'    => array( 'label' => __( 'Post', 'openbuilder' ) ),
				'user'    => array( 'label' => __( 'User', 'openbuilder' ) ),
				'date'    => array( 'label' => __( 'Date and Time', 'openbuilder' ) ),
				'archive' => array( 'label' => __( 'Archive', 'openbuilder' ) ),
			);

			/**
			 * Fires so add-ons can add groups with `add_group()`.
			 *
			 * @param Conditions_Manager $manager Registry.
			 */
			ProHooks::fire( 'elementor/display_conditions/register_groups', $this );

			$this->groups['other'] = array( 'label' => __( 'Other', 'openbuilder' ) );
		}

		return $this->groups;
	}

	/**
	 * A registered rule.
	 *
	 * @param string $id Name.
	 * @return Condition_Base|false
	 */
	public function get_condition( $id ) {
		return is_string( $id ) && isset( $this->conditions[ $id ] ) ? $this->conditions[ $id ] : false;
	}

	/**
	 * Config in the premium shape.
	 *
	 * @return array
	 */
	public function get_conditions_config() {
		$config                      = array( 'conditions' => array() );
		$config['groups']            = $this->get_groups();
		$config['show_cache_notice'] = false;

		foreach ( $this->conditions as $condition ) {
			$config['conditions'][ $condition->get_name() ] = $condition->get_config();
		}

		return $config;
	}

	/**
	 * Evaluates a saved rule. Rules this registry does not know return null,
	 * so the caller keeps its own answer. A rule that throws fails, so a
	 * broken add-on never shows what it was meant to protect.
	 *
	 * @param array $rule Saved rule.
	 * @return bool|null
	 */
	public function check_rule( array $rule ) {
		$name     = isset( $rule['condition'] ) ? $rule['condition'] : '';
		$instance = $this->get_condition( $name );
		if ( ! $instance ) {
			return null;
		}

		try {
			foreach ( $this->controls( $instance ) as $key => $control ) {
				if ( ! array_key_exists( $key, $rule ) && array_key_exists( 'default', $control ) ) {
					$rule[ $key ] = $control['default'];
				}
			}
			return (bool) $instance->check( $rule );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Controls of a rule that the editor can draw: id => control.
	 *
	 * @param Condition_Base $condition Rule.
	 * @return array
	 */
	private function controls( Condition_Base $condition ) {
		$controls = array();
		foreach ( (array) $condition->get_controls() as $id => $control ) {
			if ( is_array( $control ) && isset( $control['type'] ) && 'section' !== $control['type'] ) {
				$controls[ $id ] = $control;
			}
		}
		return $controls;
	}

	/**
	 * Converts a control into an editor field, or null when the editor
	 * cannot draw its type.
	 *
	 * @param string $id      Control id.
	 * @param array  $control Control.
	 * @return array|null
	 */
	private function field( $id, array $control ) {
		$options = array();
		$raw     = isset( $control['options'] ) && is_array( $control['options'] ) ? $control['options'] : array();
		foreach ( $raw as $value => $label ) {
			if ( is_array( $label ) ) {
				$label = isset( $label['title'] ) ? $label['title'] : ( isset( $label['label'] ) ? $label['label'] : '' );
			}
			if ( is_scalar( $label ) ) {
				$options[] = array(
					'value' => (string) $value,
					'label' => wp_strip_all_tags( (string) $label ),
				);
			}
		}

		$type = $control['type'];
		$kind = null;
		if ( 'select' === $type || 'choose' === $type ) {
			$kind = 'select';
		} elseif ( 'select2' === $type ) {
			$kind = ! empty( $control['multiple'] ) ? 'multi-select' : 'select';
		} elseif ( 'switcher' === $type ) {
			$kind    = 'select';
			$on      = isset( $control['return_value'] ) ? (string) $control['return_value'] : 'yes';
			$options = array(
				array(
					'value' => $on,
					'label' => isset( $control['label_on'] ) ? wp_strip_all_tags( (string) $control['label_on'] ) : __( 'Yes', 'openbuilder' ),
				),
				array(
					'value' => '',
					'label' => isset( $control['label_off'] ) ? wp_strip_all_tags( (string) $control['label_off'] ) : __( 'No', 'openbuilder' ),
				),
			);
		} elseif ( 'number' === $type ) {
			$kind = 'number';
		} elseif ( in_array( $type, array( 'text', 'textarea', 'url' ), true ) ) {
			$kind = 'text';
		}

		if ( null === $kind || ( in_array( $kind, array( 'select', 'multi-select' ), true ) && empty( $options ) ) ) {
			return null;
		}

		$field = array(
			'key'     => (string) $id,
			'label'   => isset( $control['label'] ) ? wp_strip_all_tags( (string) $control['label'] ) : (string) $id,
			'type'    => $kind,
			'options' => 'text' === $kind || 'number' === $kind ? array() : $options,
		);
		if ( isset( $control['default'] ) && ( is_scalar( $control['default'] ) || is_array( $control['default'] ) ) ) {
			$field['default'] = $control['default'];
		}
		return $field;
	}

	/**
	 * Rules and groups in the shape of the OpenBuilder editor schema. A
	 * `comparator` control becomes the comparator list; without one the
	 * rule has none. Controls the editor cannot draw are left out.
	 *
	 * @return array{conditions: array, groups: array}
	 */
	public function get_editor_schema() {
		$groups     = $this->get_groups();
		$conditions = array();

		foreach ( $this->conditions as $name => $condition ) {
			$comparators = array();
			$fields      = array();
			foreach ( $this->controls( $condition ) as $id => $control ) {
				$field = $this->field( $id, $control );
				if ( ! $field ) {
					continue;
				}
				if ( 'comparator' === $id && 'select' === $field['type'] ) {
					$comparators = $field['options'];
					continue;
				}
				$fields[] = $field;
			}

			$group = $condition->get_group();

			$conditions[] = array(
				'name'        => $name,
				'label'       => wp_strip_all_tags( (string) $condition->get_label() ),
				'group'       => is_string( $group ) && isset( $groups[ $group ] ) ? $group : 'other',
				'comparators' => $comparators,
				'fields'      => $fields,
			);
		}

		$group_list = array();
		foreach ( $groups as $value => $properties ) {
			$group_list[] = array(
				'value' => (string) $value,
				'label' => wp_strip_all_tags( isset( $properties['label'] ) ? (string) $properties['label'] : (string) $value ),
			);
		}

		return array(
			'conditions' => $conditions,
			'groups'     => $group_list,
		);
	}
}
