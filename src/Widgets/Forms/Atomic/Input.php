<?php
/**
 * Atomic input field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-input`: text, email, number, tel, password or URL input.
 */
class Input extends Field_Element {

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-input';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return 'input';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Input', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-input';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'input', 'text', 'email', 'number', 'tel', 'password' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return array_merge(
			array(
				'classes'            => Classes_Prop_Type::make()->default( array() ),
				'placeholder'        => String_Prop_Type::make()->default( '' ),
				'type'               => String_Prop_Type::make()->default( 'text' )->enum( array( 'text', 'email', 'number', 'tel', 'password', 'url' ) ),
				self::DEFAULT_TOGGLE => self::default_toggle_prop(),
				'value'              => String_Prop_Type::make()->default( '' )->set_dependencies( self::default_dependencies() ),
				'required'           => Boolean_Prop_Type::make()->default( false ),
				'autocomplete'       => Boolean_Prop_Type::make()->default( true ),
				'readonly'           => Boolean_Prop_Type::make()->default( false ),
				'attributes'         => self::attributes_prop(),
				self::CSSID          => self::cssid_prop( 'ID of the input, should be unique and map to a label id' ),
			),
			self::webmcp_props()
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		$types = array();
		foreach ( array(
			'text'     => __( 'Text', 'openbuilder' ),
			'email'    => __( 'Email', 'openbuilder' ),
			'number'   => __( 'Number', 'openbuilder' ),
			'tel'      => __( 'Phone', 'openbuilder' ),
			'password' => __( 'Password', 'openbuilder' ),
			'url'      => __( 'URL', 'openbuilder' ),
		) as $value => $label ) {
			$types[] = array(
				'label' => $label,
				'value' => $value,
			);
		}
		return array_merge(
			array(
				Section::make()
					->set_label( __( 'Content', 'openbuilder' ) )
					->set_id( 'content' )
					->set_items(
						array(
							Text_Control::bind_to( 'placeholder' )->set_label( __( 'Placeholder', 'openbuilder' ) ),
							Select_Control::bind_to( 'type' )->set_label( __( 'Type', 'openbuilder' ) )->set_options( $types ),
							Switch_Control::bind_to( 'required' )->set_label( __( 'Required', 'openbuilder' ) ),
							Switch_Control::bind_to( 'autocomplete' )->set_label( __( 'Autocomplete', 'openbuilder' ) ),
							Switch_Control::bind_to( 'readonly' )->set_label( __( 'Read only', 'openbuilder' ) ),
							Switch_Control::bind_to( self::DEFAULT_TOGGLE )->set_label( __( 'Default value', 'openbuilder' ) ),
							Text_Control::bind_to( 'value' )->set_label( __( 'Value', 'openbuilder' ) ),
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
		return array( 'openbuilder/forms/input' => self::template( 'input' ) );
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
							'height'        => self::size( 36 ),
							'border-color'  => Color_Prop_Type::generate( '#D6D5D5' ),
							'font-size'     => self::size( 12 ),
							'color'         => Color_Prop_Type::generate( '#0c0d0e' ),
						)
					)
				)
				->add_variant( self::focus_variant() ),
			'base::placeholder' => Style_Definition::make()
				->add_variant( Style_Variant::make()->add_props( array( 'color' => Color_Prop_Type::generate( '#9DA5AE' ) ) ) ),
		);
	}
}
