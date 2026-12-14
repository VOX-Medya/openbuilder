<?php
/**
 * Mailchimp props of the atomic form and their export sensitivity.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\PropDependencies\Manager as Dependency_Manager;
use Elementor\Modules\AtomicWidgets\PropTypes\Options_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Array_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Prop_Sensitivity;
use Elementor\Modules\Components\PropTypes\Overridable_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Mailchimp settings of an atomic form in its props schema, with the
 * sensitivity meta that keeps credentials and site specific ids out of exported
 * templates, kits and cloud templates (the same meta Elementor Pro uses).
 */
class Mailchimp_Properties {

	const ACTIONS_PROP        = 'actions-after-submit';
	const API_KEY_NOTICE_PROP = '_mailchimp_api_key_notice';
	const API_KEY_SOURCE_PROP = 'mailchimp-api-key-source';
	const CUSTOM_API_KEY_PROP = 'mailchimp-api-key';
	const AUDIENCE_PROP       = 'mailchimp-audience';
	const GROUPS_PROP         = 'mailchimp-groups';
	const FIELDS_MAP_PROP     = 'mailchimp-fields-map';
	const TAGS_PROP           = 'mailchimp-tags';
	const DOUBLE_OPT_IN_PROP  = 'mailchimp-double-opt-in';
	const SOURCE_DEFAULT      = 'default';
	const SOURCE_CUSTOM       = 'custom';
	const ACTION_NAME         = 'mailchimp';
	const PRIORITY            = 5;

	/**
	 * Settings that never leave the site on export: the custom API key (a secret) and the
	 * values that only make sense with the account it belongs to.
	 *
	 * @return string[]
	 */
	public static function non_exportable_keys() {
		return array(
			self::API_KEY_SOURCE_PROP,
			self::CUSTOM_API_KEY_PROP,
			self::AUDIENCE_PROP,
			self::GROUPS_PROP,
			self::FIELDS_MAP_PROP,
		);
	}

	/**
	 * Whether Elementor Pro registers these props itself.
	 *
	 * @return bool
	 */
	public static function pro_registers_props() {
		return class_exists( '\\ElementorPro\\Modules\\AtomicForm\\Classes\\Mailchimp_Form_Action' );
	}

	/**
	 * Whether this Elementor has the classes the Mailchimp props and controls are built on.
	 * Elementor 4.1 and older lack the sensitivity meta and the notice control.
	 *
	 * @return bool
	 */
	public static function elementor_supports() {
		return class_exists( Prop_Sensitivity::class )
			&& class_exists( Overridable_Prop_Type::class )
			&& class_exists( '\Elementor\Modules\AtomicWidgets\Controls\Types\Notice_Control' );
	}

	/**
	 * Hooks the props into the schema of the atomic form.
	 */
	public function register() {
		if ( self::pro_registers_props() || ! self::elementor_supports() ) {
			return;
		}
		add_filter( 'elementor/atomic-widgets/props-schema', array( $this, 'register_props' ), self::PRIORITY );
	}

	/**
	 * Adds the Mailchimp props to the schema of the form element (recognised by its actions prop).
	 *
	 * @param array $schema Props schema.
	 * @return array
	 */
	public function register_props( $schema ) {
		if ( ! is_array( $schema ) || ! isset( $schema[ self::ACTIONS_PROP ] ) ) {
			return $schema;
		}
		$ignore   = Overridable_Prop_Type::ignore();
		$audience = array(
			'operator' => 'exists',
			'path'     => array( self::AUDIENCE_PROP ),
			'effect'   => 'hide',
		);

		$description = isset( $schema[ self::ACTIONS_PROP ]->get_meta()['description'] ) ? $schema[ self::ACTIONS_PROP ]->get_meta()['description'] : '';
		if ( false === strpos( $description, 'mailchimp (' ) ) {
			$schema[ self::ACTIONS_PROP ]->description( trim( $description . ' Also valid: mailchimp (adds or updates the subscriber in a Mailchimp audience).' ) );
		}

		$schema[ self::API_KEY_NOTICE_PROP ] = String_Prop_Type::make()
			->default( '' )
			->set_dependencies( $this->dependencies() )
			->meta( $ignore )
			->meta( 'llm_configurable', false )
			->description( 'Editor only: informational notice when no global Mailchimp API key is configured. Not rendered on the page.' );

		$schema[ self::API_KEY_SOURCE_PROP ] = String_Prop_Type::make()
			->enum( array( self::SOURCE_DEFAULT, self::SOURCE_CUSTOM ) )
			->default( self::SOURCE_DEFAULT )
			->set_dependencies( $this->dependencies() )
			->meta( $ignore )
			->meta( 'llm_configurable', false )
			->meta( Prop_Sensitivity::not_exportable() );

		$schema[ self::CUSTOM_API_KEY_PROP ] = String_Prop_Type::make()
			->default( '' )
			->set_dependencies(
				$this->dependencies(
					array(
						'operator' => 'eq',
						'path'     => array( self::API_KEY_SOURCE_PROP ),
						'value'    => self::SOURCE_CUSTOM,
						'effect'   => 'hide',
					)
				)
			)
			->meta( $ignore )
			->meta( 'llm_configurable', false )
			->meta( Prop_Sensitivity::sensitive() );

		$schema[ self::AUDIENCE_PROP ] = String_Prop_Type::make()
			->default( '' )
			->set_dependencies( $this->dependencies() )
			->meta( $ignore )
			->meta( Prop_Sensitivity::not_exportable() );

		$schema[ self::GROUPS_PROP ] = String_Array_Prop_Type::make()
			->set_dependencies( $this->dependencies( $audience ) )
			->meta( $ignore )
			->meta( Prop_Sensitivity::not_exportable() );

		$schema[ self::TAGS_PROP ] = String_Prop_Type::make()
			->default( '' )
			->set_dependencies( $this->dependencies( $audience ) )
			->meta( $ignore );

		$schema[ self::DOUBLE_OPT_IN_PROP ] = Boolean_Prop_Type::make()
			->default( false )
			->set_dependencies( $this->dependencies( $audience ) )
			->meta( $ignore );

		$schema[ self::FIELDS_MAP_PROP ] = Options_Prop_Type::make()
			->set_dependencies( $this->dependencies( $audience ) )
			->meta( $ignore )
			->meta( Prop_Sensitivity::not_exportable() );

		return $schema;
	}

	/**
	 * Shows a prop only when the Mailchimp action is chosen, plus optional extra terms.
	 *
	 * @param array ...$terms Extra dependency terms.
	 * @return array|null
	 */
	private function dependencies( array ...$terms ) {
		$dependencies = Dependency_Manager::make( Dependency_Manager::RELATION_AND )
			->where(
				array(
					'operator' => 'contains',
					'path'     => array( self::ACTIONS_PROP ),
					'value'    => self::ACTION_NAME,
					'effect'   => 'hide',
				)
			);
		foreach ( $terms as $term ) {
			$dependencies->where( $term );
		}
		return $dependencies->get();
	}
}
