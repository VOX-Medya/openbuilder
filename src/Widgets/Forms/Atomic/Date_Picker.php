<?php
/**
 * Atomic date picker.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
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
 * `e-form-date-picker`: native date input with an optional range.
 */
class Date_Picker extends Field_Element {

	/**
	 * Input type, also the template name stem.
	 */
	const KIND = 'date';

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-date-picker';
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
		return esc_html__( 'Date picker', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-date-picker';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'date', 'picker', 'calendar' );
	}

	/**
	 * Range prop class.
	 *
	 * @return string
	 */
	protected static function range_prop_class() {
		return '\Elementor\Modules\AtomicWidgets\PropTypes\Date_Range_Prop_Type';
	}

	/**
	 * Range control class.
	 *
	 * @return string
	 */
	protected static function range_control_class() {
		return '\Elementor\Modules\AtomicWidgets\Controls\Types\Date_Range_Control';
	}

	/**
	 * Description of the ID prop.
	 *
	 * @return string
	 */
	protected static function id_description() {
		return 'ID of the date picker, should be unique and describe the date requested (e.g. reservation-date).';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		$range = static::range_prop_class();
		return array_merge(
			array(
				'classes'    => Classes_Prop_Type::make()->default( array() ),
				'min_max'    => $range::make(),
				'required'   => Boolean_Prop_Type::make()->default( false ),
				'attributes' => self::attributes_prop(),
				self::CSSID  => self::cssid_prop( static::id_description() ),
			),
			self::webmcp_props()
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		$range = static::range_control_class();
		return array_merge(
			array(
				Section::make()
					->set_label( __( 'Content', 'openbuilder' ) )
					->set_id( 'content' )
					->set_items(
						array(
							$range::bind_to( 'min_max' )->set_meta( array( 'layout' => 'custom' ) ),
							Switch_Control::bind_to( 'required' )->set_label( __( 'Required', 'openbuilder' ) ),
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
		return array( 'openbuilder/forms/' . static::KIND . '-picker' => self::template( static::KIND . '-picker' ) );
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
							'border-radius' => self::size( 0 ),
							'height'        => self::size( 36 ),
							'border-color'  => Color_Prop_Type::generate( '#D6D5D5' ),
							'border-width'  => self::size( 1 ),
							'border-style'  => String_Prop_Type::generate( 'solid' ),
							'font-size'     => self::size( 12 ),
							'color'         => Color_Prop_Type::generate( '#0c0d0e' ),
							'width'         => self::size( 100, '%' ),
						)
					)
				)
				->add_variant( self::focus_variant() ),
		);
	}
}
