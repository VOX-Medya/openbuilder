<?php
/**
 * Carousel part: slide.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Carousel;

use Elementor\Modules\AtomicWidgets\PropTypes\Dimensions_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Flex_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Responsive_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;
use Elementor\Modules\AtomicWidgets\Styles\Styles_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One slide; holds any elements.
 */
class Slide extends Child_Base {

	const IS_CONTAINER = true;
	const ELEMENT_TYPE = 'e-carousel-slide';
	const TEMPLATE     = 'slide';
	const LAYOUT_CLASS = 'e-carousel__slide';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Slide', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-slider-push';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()->add_variant(
				Style_Variant::make()->add_props(
					array(
						'display'   => String_Prop_Type::generate( 'block' ),
						'position'  => String_Prop_Type::generate( 'relative' ),
						'min-width' => static::px( 0 ),
					)
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_initial_attributes() {
		$labels = I18n::labels();
		return array(
			'role'                 => 'group',
			'aria-roledescription' => $labels['slide_roledescription'],
		);
	}

	/**
	 * Slide width for a slides-per-view expression.
	 *
	 * @param string $per_view CSS expression.
	 * @return array Flex prop.
	 */
	private static function flex( $per_view ) {
		return Flex_Prop_Type::generate(
			array(
				'flexGrow'   => Number_Prop_Type::generate( 0 ),
				'flexShrink' => Number_Prop_Type::generate( 0 ),
				'flexBasis'  => static::custom( sprintf( 'calc((100%% - (%1$s - 1) * var(--e-carousel-gap, 0px)) / %1$s)', $per_view ) ),
			)
		);
	}

	/**
	 * Width rules of the slides: one value per breakpoint, read from the
	 * `--e-carousel-spv-*` variables the carousel prints.
	 *
	 * @return string
	 */
	public static function layout_css() {
		$definition = Style_Definition::make()->add_variant(
			Style_Variant::make()->add_props(
				array(
					'flex'   => self::flex( 'var(--e-carousel-slides-per-view, 3)' ),
					'margin' => Dimensions_Prop_Type::generate( array( 'inline-end' => static::custom( 'var(--e-carousel-gap, 0px)' ) ) ),
				)
			)
		);

		foreach ( array_reverse( Responsive_Prop_Type::breakpoint_keys() ) as $breakpoint ) {
			if ( 'desktop' === $breakpoint ) {
				continue;
			}
			$definition->add_variant(
				Style_Variant::make()
					->set_breakpoint( $breakpoint )
					->add_prop( 'flex', self::flex( Responsive_Prop_Type::css_var_fallback_chain( 'e-carousel-spv', $breakpoint, '3' ) ) )
			);
		}

		$css = Styles_Renderer::make( \Elementor\Plugin::$instance->breakpoints->get_breakpoints_config() )
			->render( array( $definition->build( self::LAYOUT_CLASS ) ) );

		return str_replace( '.elementor .' . self::LAYOUT_CLASS, 'div.' . self::LAYOUT_CLASS, $css );
	}
}
