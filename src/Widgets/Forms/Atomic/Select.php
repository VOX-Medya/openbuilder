<?php
/**
 * Atomic select.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Repeatable_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Background_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Key_Value_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Options_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;
use OpenBuilder\Widgets\Forms\Atomic\Controls\Options_Select_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-select`: drop-down list.
 */
class Select extends Field_Element {

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-select';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return 'select';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Select', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-select';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'select', 'dropdown', 'options', 'list' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return array_merge(
			array(
				'classes'            => Classes_Prop_Type::make()->default( array() ),
				'name'               => String_Prop_Type::make()->default( '' ),
				'options'            => Options_Prop_Type::make()->default(
					array(
						Key_Value_Prop_Type::generate(
							array(
								'key'   => String_Prop_Type::generate( 'Select from the list' ),
								'value' => String_Prop_Type::generate( 'empty' ),
							)
						),
					)
				),
				'required'           => Boolean_Prop_Type::make()->default( false ),
				'multiple'           => Boolean_Prop_Type::make()->default( false ),
				self::DEFAULT_TOGGLE => self::default_toggle_prop(),
				'value'              => String_Prop_Type::make()->default( '' )->set_dependencies( self::default_dependencies() ),
				'attributes'         => self::attributes_prop(),
				self::CSSID          => self::cssid_prop(),
			),
			self::webmcp_props()
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		$options = Repeatable_Control::bind_to( 'options' )
			->set_child_control_props( (object) array() )
			->set_repeaterLabel( __( 'Options', 'openbuilder' ) )
			->set_patternLabel( '${value.key.value} (${value.value.value})' )
			->set_placeholder( __( 'Empty option', 'openbuilder' ) )
			->set_child_control_type( 'options' )
			->hide_toggle()
			->set_prop_key( 'options' )
			->set_is_sortable( true )
			->set_add_item_tooltip_props( array( 'newItemIndex' => null ) )
			->set_initialValues( array() );

		return array_merge(
			array(
				Section::make()
					->set_label( __( 'Content', 'openbuilder' ) )
					->set_id( 'content' )
					->set_items(
						array(
							$options,
							Switch_Control::bind_to( 'required' )->set_label( __( 'Required', 'openbuilder' ) ),
							Switch_Control::bind_to( 'multiple' )->set_label( __( 'Allow multiple selections', 'openbuilder' ) ),
							Switch_Control::bind_to( self::DEFAULT_TOGGLE )->set_label( __( 'Default value', 'openbuilder' ) ),
							Options_Select_Control::bind_to( 'value' )->set_label( __( 'Value', 'openbuilder' ) ),
						)
					),
				$this->settings_section(),
			),
			self::webmcp_controls()
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/select' => self::template( 'select' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			'base' => Style_Definition::make()
				->add_variant(
					Style_Variant::make()->add_props(
						array(
							'background'   => Background_Prop_Type::generate( array( 'color' => Color_Prop_Type::generate( 'transparent' ) ) ),
							'border-color' => Color_Prop_Type::generate( '#D6D5D5' ),
							'border-width' => self::size( 1 ),
							'border-style' => String_Prop_Type::generate( 'solid' ),
							'font-size'    => self::size( 12 ),
						)
					)
				)
				->add_variant( self::focus_variant() ),
		);
	}
}
