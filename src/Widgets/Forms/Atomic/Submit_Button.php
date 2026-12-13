<?php
/**
 * Atomic form submit button.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Inline_Editing_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Dimensions_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_States;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-submit-button`.
 */
class Submit_Button extends Field_Element {

	/**
	 * Buttons keep the ID they were given.
	 *
	 * @var bool
	 */
	protected static $stable_field_id = false;

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-submit-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return 'button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Submit button', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-submit-button';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'button', 'submit', 'send' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return array(
			'classes'    => Classes_Prop_Type::make()->default( array() ),
			'text'       => self::text_prop( __( 'Submit', 'openbuilder' ) ),
			'tag'        => String_Prop_Type::make()->default( 'button' )->description( 'The HTML tag for the button element.' ),
			'attributes' => self::attributes_prop(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		return array(
			Section::make()
				->set_label( __( 'Content', 'openbuilder' ) )
				->set_id( 'content' )
				->set_items( array( Inline_Editing_Control::bind_to( 'text' )->set_label( __( 'Button text', 'openbuilder' ) ) ) ),
			$this->settings_section(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/submit-button' => self::template( 'submit-button' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		$zero = self::size( 0 );
		return array(
			'base' => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->add_prop( 'background', self::background( '#000' ) )
						->add_prop( 'color', Color_Prop_Type::generate( '#fff' ) )
						->add_prop( 'display', String_Prop_Type::generate( 'flex' ) )
						->add_prop(
							'padding',
							Dimensions_Prop_Type::generate(
								array(
									'block-start'  => self::size( 10 ),
									'inline-end'   => self::size( 30 ),
									'block-end'    => self::size( 10 ),
									'inline-start' => self::size( 28 ),
								)
							)
						)
						->add_prop( 'justify-content', String_Prop_Type::generate( 'center' ) )
						->add_prop( 'align-items', String_Prop_Type::generate( 'center' ) )
						->add_prop( 'border-radius', $zero )
						->add_prop( 'border-width', $zero )
				)
				->add_variant(
					Style_Variant::make()
						->set_state( Style_States::HOVER )
						->add_prop( 'background', self::background( '#323232' ) )
				),
		);
	}
}
