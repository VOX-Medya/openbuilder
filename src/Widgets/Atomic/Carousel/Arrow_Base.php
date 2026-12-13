<?php
/**
 * Carousel part: arrow base.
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
 * Previous/next button: a container whose content is the arrow.
 */
abstract class Arrow_Base extends Child_Base {

	const IS_CONTAINER = true;
	const ICON_COLOR   = 'rgba(238, 238, 238, 0.9)';

	/**
	 * Which inline edge the button sits on.
	 *
	 * @return string inline-start or inline-end.
	 */
	abstract protected static function edge();

	/**
	 * Icon name.
	 *
	 * @return string
	 */
	abstract protected static function icon();

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_html_tag() {
		return 'button';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_style_states(): array {
		$states = Style_States::get_class_states_map();
		return array( $states['disabled'] );
	}

	/**
	 * Colors in every state, so theme button colors never reach the icon.
	 *
	 * @return array
	 */
	private static function colors() {
		return array_merge( array( 'color' => Color_Prop_Type::generate( self::ICON_COLOR ) ), static::fill( 'transparent' ) );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		$start = 'inline-start' === static::edge();
		$props = array(
			'grid-row'        => Span_Prop_Type::generate( '1 / 2' ),
			'grid-column'     => Span_Prop_Type::generate( '1 / 2' ),
			'align-self'      => String_Prop_Type::generate( 'center' ),
			'width'           => static::auto(),
			'margin'          => Dimensions_Prop_Type::generate(
				array(
					'inline-start' => $start ? static::px( 0 ) : static::auto(),
					'inline-end'   => $start ? static::auto() : static::px( 0 ),
				)
			),
			'z-index'         => Number_Prop_Type::generate( 1 ),
			'display'         => String_Prop_Type::generate( 'flex' ),
			'align-items'     => String_Prop_Type::generate( 'center' ),
			'justify-content' => String_Prop_Type::generate( 'center' ),
			'cursor'          => String_Prop_Type::generate( 'pointer' ),
			'border-style'    => String_Prop_Type::generate( 'none' ),
			'padding'         => Dimensions_Prop_Type::generate(
						array(
							'block-start'  => static::px( 8 ),
							'block-end'    => static::px( 8 ),
							'inline-start' => static::px( 8 ),
							'inline-end'   => static::px( 8 ),
						)
					),
		);

		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant( Style_Variant::make()->add_props( array_merge( $props, self::colors() ) ) )
				->add_variant( Style_Variant::make()->set_state( Style_States::FOCUS )->add_props( self::colors() ) )
				->add_variant( Style_Variant::make()->set_state( Style_States::HOVER )->add_props( self::colors() ) )
				->add_variant( Style_Variant::make()->set_state( Style_States::FOCUS_VISIBLE )->add_props( static::focus_ring( self::ICON_COLOR ) ) )
				->add_variant(
					Style_Variant::make()->set_state( Style_States::DISABLED )->add_props(
						array(
							'cursor'  => String_Prop_Type::generate( 'default' ),
							'opacity' => static::percent( 30 ),
						)
					)
				),
		);
	}

	/**
	 * Default arrow icon element.
	 *
	 * @return array
	 */
	public static function default_icon() {
		return static::svg_icon( static::icon() );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		return array( static::svg_icon( static::icon() ) );
	}
}
