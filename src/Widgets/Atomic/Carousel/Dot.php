<?php
/**
 * Carousel part: dot.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Carousel;

use Elementor\Modules\AtomicWidgets\PropTypes\Dimensions_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Span_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_States;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pagination bullet prototype; the handler clones it per position.
 */
class Dot extends Child_Base {

	const ELEMENT_TYPE = 'e-carousel-dot';
	const TEMPLATE     = 'dot';
	const SIZE         = 6;

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Dot', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-circle';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_html_tag() {
		return 'button';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_initial_attributes() {
		return array( 'type' => 'button' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_style_states(): array {
		$states = Style_States::get_class_states_map();
		return array( $states['selected'] );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		$active = static::fill( '#000' );
		$idle   = static::fill( 'rgba(0, 0, 0, 0.2)' );
		$props  = array(
			'display'       => String_Prop_Type::generate( 'inline-flex' ),
			'appearance'    => String_Prop_Type::generate( 'none' ),
			'width'         => static::px( self::SIZE ),
			'height'        => static::px( self::SIZE ),
			'min-width'     => static::px( self::SIZE ),
			'min-height'    => static::px( self::SIZE ),
			'padding'       => Dimensions_Prop_Type::generate(
				array(
					'block-start'  => static::px( 0 ),
					'block-end'    => static::px( 0 ),
					'inline-start' => static::px( 0 ),
					'inline-end'   => static::px( 0 ),
				)
			),
			'border-style'  => String_Prop_Type::generate( 'none' ),
			'border-width'  => static::px( 0 ),
			'border-radius' => static::percent( 50 ),
			'cursor'        => String_Prop_Type::generate( 'pointer' ),
		);

		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant( Style_Variant::make()->add_props( array_merge( $props, $idle ) ) )
				->add_variant( Style_Variant::make()->set_state( Style_States::FOCUS )->add_props( $idle ) )
				->add_variant( Style_Variant::make()->set_state( Style_States::HOVER )->add_props( $active ) )
				->add_variant( Style_Variant::make()->set_state( Style_States::SELECTED )->add_props( $active ) )
				->add_variant( Style_Variant::make()->set_state( Style_States::FOCUS_VISIBLE )->add_props( static::focus_ring() ) ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_allowed_child_types() {
		return array();
	}

	/**
	 * Default dot.
	 *
	 * @return array
	 */
	public static function default_element() {
		return static::generate()->is_locked( true )->build();
	}
}
