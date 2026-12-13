<?php
/**
 * Carousel part: autoplay button base.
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
 * Play or pause button; a container whose content is the icon.
 */
abstract class Autoplay_Button_Base extends Child_Base {

	const IS_CONTAINER = true;
	const ICON_COLOR   = '#000';

	/**
	 * Icon name.
	 *
	 * @return string
	 */
	abstract protected static function icon();

	/**
	 * Default aria-label.
	 *
	 * @return string
	 */
	abstract public static function aria_label();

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
		return array(
			'type'       => 'button',
			'aria-label' => static::aria_label(),
		);
	}

	/**
	 * Colors in every state.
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
		$props = array(
			'display'         => String_Prop_Type::generate( 'flex' ),
			'width'           => static::auto(),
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
				->add_variant( Style_Variant::make()->set_state( Style_States::FOCUS_VISIBLE )->add_props( static::focus_ring() ) ),
		);
	}

	/**
	 * Default element with its icon.
	 *
	 * @param bool $required Mark as required.
	 * @return array
	 */
	public static function default_element( $required = false ) {
		$builder = static::generate()->children( array( static::svg_icon( static::icon() ) ) );
		if ( $required ) {
			$builder->meta( array( 'required' => true ) );
		}
		return $builder->build();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		return array( static::svg_icon( static::icon() ) );
	}
}
