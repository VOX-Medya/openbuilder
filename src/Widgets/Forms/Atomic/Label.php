<?php
/**
 * Atomic form label.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Inline_Editing_Control;
use Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Classes_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-label`: a label tied to a field by its ID.
 */
class Label extends Field_Element {

	/**
	 * Labels keep the ID they were given.
	 *
	 * @var bool
	 */
	protected static $stable_field_id = false;

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-label';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_computed_html_tag( array $settings ): string {
		return 'label';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Label', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-label';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'label', 'text', 'caption' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function define_props_schema(): array {
		return array(
			'tag'        => String_Prop_Type::make()->default( 'label' ),
			'classes'    => Classes_Prop_Type::make()->default( array() ),
			'text'       => self::text_prop( __( 'Form label', 'openbuilder' ) ),
			'input-id'   => String_Prop_Type::make()->default( '' )->description( 'ID of connected input' ),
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
				->set_items(
					array(
						Inline_Editing_Control::bind_to( 'text' )->set_label( __( 'Label text', 'openbuilder' ) ),
						Select_Control::bind_to( 'input-id' )
							->set_options( array() )
							->set_collection_id( 'form-elements' )
							->set_label( __( 'Connected field ID', 'openbuilder' ) )
							->set_meta( array( 'layout' => 'full' ) ),
					)
				),
			$this->settings_section(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_templates(): array {
		return array( 'openbuilder/forms/label' => self::template( 'label' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			'base' => Style_Definition::make()->add_variant(
				Style_Variant::make()->add_props(
					array(
						'color'     => Color_Prop_Type::generate( '#0c0d0e' ),
						'font-size' => self::size( 14 ),
					)
				)
			),
		);
	}
}
