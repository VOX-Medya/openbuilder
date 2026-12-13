<?php
/**
 * Atomic checkbox.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Transform\Transform_Origin_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Transform\Transform_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_States;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-checkbox`. Also the base of the radio button.
 */
class Checkbox extends Field_Element {

	/**
	 * Fade length in ms.
	 */
	const FADE_MS = 200;

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-checkbox';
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
		return esc_html__( 'Checkbox', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-checkbox';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'checkbox', 'check', 'tick' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return array_merge(
			array(
				'classes'            => Classes_Prop_Type::make()->default( array() ),
				'name'               => String_Prop_Type::make()->default( '' ),
				'value'              => String_Prop_Type::make()->default( '' ),
				'required'           => Boolean_Prop_Type::make()->default( false ),
				self::DEFAULT_TOGGLE => self::default_toggle_prop(),
				'checked'            => Boolean_Prop_Type::make()->default( false )->set_dependencies( self::default_dependencies() ),
				'attributes'         => self::attributes_prop(),
				self::CSSID          => self::cssid_prop(),
			),
			self::webmcp_props()
		);
	}

	/**
	 * Placeholder of the group name control.
	 *
	 * @return string
	 */
	protected function group_placeholder() {
		return __( 'Checkbox group name', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_controls(): array {
		return array_merge(
			array(
				Section::make()
					->set_label( __( 'Content', 'openbuilder' ) )
					->set_id( 'content' )
					->set_items(
						array(
							Text_Control::bind_to( 'name' )
								->set_label( __( 'Group name', 'openbuilder' ) )
								->set_placeholder( $this->group_placeholder() )
								->set_meta( array( 'layout' => 'two-columns' ) ),
							Text_Control::bind_to( 'value' )
								->set_label( __( 'Choice value', 'openbuilder' ) )
								->set_placeholder( __( 'Choice value', 'openbuilder' ) )
								->set_meta( array( 'layout' => 'two-columns' ) ),
							Switch_Control::bind_to( 'required' )->set_label( __( 'Required', 'openbuilder' ) ),
							Switch_Control::bind_to( self::DEFAULT_TOGGLE )->set_label( __( 'Default value', 'openbuilder' ) ),
							Switch_Control::bind_to( 'checked' )->set_label( __( 'Checked', 'openbuilder' ) ),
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
		return array( 'openbuilder/forms/checkbox' => self::template( 'checkbox' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			'base'                 => $this->box_style(),
			'base::before'         => $this->mark_style(),
			'base:checked::before' => Style_Definition::make()->add_variant( Style_Variant::make()->add_props( array( 'opacity' => self::size( 100, '%' ) ) ) ),
		);
	}

	/**
	 * Props of the box itself.
	 *
	 * @return array
	 */
	protected function box_props() {
		return array(
			'appearance'    => String_Prop_Type::generate( 'none' ),
			'color'         => Color_Prop_Type::generate( '#ffffff' ),
			'display'       => String_Prop_Type::generate( 'grid' ),
			'background'    => self::background( 'transparent' ),
			'align-items'   => String_Prop_Type::generate( 'center' ),
			'justify-items' => String_Prop_Type::generate( 'center' ),
			'border-radius' => self::size( 0 ),
			'border-color'  => Color_Prop_Type::generate( '#D6D5D5' ),
			'border-width'  => self::size( 1 ),
			'border-style'  => String_Prop_Type::generate( 'solid' ),
			'width'         => self::size( 1.15, 'em' ),
			'height'        => self::size( 1.15, 'em' ),
			'transition'    => self::transition( 'Background color', 'background-color', self::FADE_MS ),
		);
	}

	/**
	 * Background when checked.
	 *
	 * @return string
	 */
	protected function checked_background() {
		return '#69727D';
	}

	/**
	 * Box style with focus and checked states.
	 *
	 * @return Style_Definition
	 */
	protected function box_style() {
		return Style_Definition::make()
			->add_variant( Style_Variant::make()->add_props( $this->box_props() ) )
			->add_variant( self::focus_variant() )
			->add_variant(
				Style_Variant::make()
					->set_state( Style_States::CHECKED )
					->add_props( array( 'background' => self::background( $this->checked_background() ) ) )
			);
	}

	/**
	 * The tick drawn in ::before.
	 *
	 * @return Style_Definition
	 */
	protected function mark_style() {
		return Style_Definition::make()->add_variant(
			Style_Variant::make()->add_props(
				array(
					'clip-path'  => String_Prop_Type::generate( 'polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%)' ),
					'background' => self::background( 'currentColor' ),
					'content'    => String_Prop_Type::generate( '""' ),
					'height'     => self::size( 65, '%' ),
					'width'      => self::size( 65, '%' ),
					'opacity'    => self::size( 0, '%' ),
					'transition' => self::transition( 'Opacity', 'opacity', self::FADE_MS ),
					'transform'  => Transform_Prop_Type::generate(
						array(
							'transform-origin' => Transform_Origin_Prop_Type::generate(
								array(
									'x' => self::size( 0, '%' ),
									'y' => self::size( 100, '%' ),
								)
							),
						)
					),
				)
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_pseudo_states(): array {
		return array( Style_States::get_pseudo_states_map()['checked'] );
	}
}
