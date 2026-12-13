<?php
/**
 * Atomic text area.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Number_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Textarea_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;
use OpenBuilder\Widgets\Forms\Atomic\Controls\Number_Range_Control;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-textarea`: multi-line text.
 */
class Textarea extends Field_Element {

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-textarea';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return 'textarea';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Text area', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-text-area';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'textarea', 'text', 'email', 'multiline', 'message', 'comments' );
	}

	/**
	 * Whether the min/max pair is one prop (Elementor 4.1+).
	 *
	 * @return bool
	 */
	private static function has_length_range() {
		return version_compare( ELEMENTOR_VERSION, '4.1', '>=' ) && class_exists( '\Elementor\Modules\AtomicWidgets\PropTypes\Number_Range_Prop_Type' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		$schema = array(
			'classes'            => Classes_Prop_Type::make()->default( array() ),
			'placeholder'        => String_Prop_Type::make()->default( '' ),
			'rows'               => Number_Prop_Type::make()->default( 4 ),
			self::DEFAULT_TOGGLE => self::default_toggle_prop(),
			'value'              => String_Prop_Type::make()->default( '' )->set_dependencies( self::default_dependencies() ),
			'required'           => Boolean_Prop_Type::make()->default( false ),
			'readonly'           => Boolean_Prop_Type::make()->default( false ),
			'resizable'          => Boolean_Prop_Type::make()->default( true ),
			'attributes'         => self::attributes_prop(),
			self::CSSID          => self::cssid_prop( 'ID of the text area, should be unique and describe what the field collects (e.g. message).' ),
		);
		if ( self::has_length_range() ) {
			$schema['length'] = \Elementor\Modules\AtomicWidgets\PropTypes\Number_Range_Prop_Type::make();
		} else {
			$schema['minlength'] = Number_Prop_Type::make();
			$schema['maxlength'] = Number_Prop_Type::make();
		}
		return array_merge( $schema, self::webmcp_props() );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		$items = array(
			Text_Control::bind_to( 'placeholder' )->set_label( __( 'Placeholder', 'openbuilder' ) ),
			Number_Control::bind_to( 'rows' )->set_label( __( 'Rows', 'openbuilder' ) )->set_min( 1 )->set_step( 1 ),
			Switch_Control::bind_to( 'required' )->set_label( __( 'Required', 'openbuilder' ) ),
			Switch_Control::bind_to( 'readonly' )->set_label( __( 'Read only', 'openbuilder' ) ),
			Switch_Control::bind_to( 'resizable' )->set_label( __( 'Resizable', 'openbuilder' ) ),
		);
		if ( self::has_length_range() ) {
			$items[] = Number_Range_Control::bind_to( 'length' )
				->set_label( __( 'Length', 'openbuilder' ) )
				->set_min_label( __( 'Min length', 'openbuilder' ) )
				->set_max_label( __( 'Max length', 'openbuilder' ) )
				->set_error_message( __( 'The minimum length cannot be greater than the maximum.', 'openbuilder' ) );
		} else {
			$items[] = Number_Control::bind_to( 'minlength' )->set_label( __( 'Min length', 'openbuilder' ) )->set_min( 0 )->set_step( 1 );
			$items[] = Number_Control::bind_to( 'maxlength' )->set_label( __( 'Max length', 'openbuilder' ) )->set_min( 0 )->set_step( 1 );
		}
		$items[] = Switch_Control::bind_to( self::DEFAULT_TOGGLE )->set_label( __( 'Default value', 'openbuilder' ) );
		$items[] = Textarea_Control::bind_to( 'value' )->set_label( __( 'Value', 'openbuilder' ) );

		return array_merge(
			array(
				Section::make()->set_label( __( 'Content', 'openbuilder' ) )->set_id( 'content' )->set_items( $items ),
				$this->settings_section(),
			),
			self::webmcp_controls()
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/textarea' => self::template( 'textarea' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			'base'              => Style_Definition::make()
				->add_variant(
					Style_Variant::make()->add_props(
						array(
							'border-radius' => self::size( 0 ),
							'border-color'  => Color_Prop_Type::generate( '#D6D5D5' ),
							'font-size'     => self::size( 12 ),
						)
					)
				)
				->add_variant( self::focus_variant() ),
			'base::placeholder' => Style_Definition::make()
				->add_variant( Style_Variant::make()->add_props( array( 'color' => Color_Prop_Type::generate( '#9DA5AE' ) ) ) ),
		);
	}
}
