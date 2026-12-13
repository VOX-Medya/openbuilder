<?php
/**
 * Atomic carousel.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Carousel;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `e-carousel` element family in place of Elementor's upgrade
 * placeholder, its inline layout rules and its front end handler.
 */
class Module {

	const STYLE_HANDLE  = 'elementor-pro-atomic-carousel';
	const SCRIPT_HANDLE = 'ob-atomic-carousel';

	/**
	 * Base rules for arrows, autoplay buttons and their visible state.
	 */
	const INLINE_CSS = '.e-carousel__arrow { --e-svg-width: 25px; --e-svg-height: 25px; }'
		. ':where([dir="rtl"] .e-carousel__arrow svg) { transform: scaleX(-1); }'
		. '.e-carousel__autoplay-play, .e-carousel__autoplay-pause { --e-svg-width: 20px; --e-svg-height: 20px; appearance: none; -webkit-appearance: none; }'
		. '.e-carousel.e-carousel--autoplay-playing > .e-carousel__autoplay-controls > .e-carousel__autoplay-play { display: none; }'
		. '.e-carousel.e-carousel--autoplay-paused > .e-carousel__autoplay-controls > .e-carousel__autoplay-pause { display: none; }'
		. '.e-carousel:not(.e-carousel--autoplay-playing):not(.e-carousel--autoplay-paused) > .e-carousel__autoplay-controls { display: none; }'
		. '@media (prefers-reduced-motion: reduce) { .elementor:not(.elementor-edit-mode) .e-carousel > .e-carousel__autoplay-controls { display: none; } }'
		. '.e-carousel > .e-carousel__autoplay-controls > :is(.e-carousel__autoplay-play, .e-carousel__autoplay-pause):not(:has(*)) { display: none; }';

	/**
	 * Element classes.
	 *
	 * @return string[]
	 */
	public static function element_classes() {
		return array(
			Carousel::class,
			Viewport::class,
			Container::class,
			Slide::class,
			Arrow_Prev::class,
			Arrow_Next::class,
			Pagination::class,
			Dot::class,
			Autoplay_Controls::class,
			Autoplay_Play::class,
			Autoplay_Pause::class,
		);
	}

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( version_compare( ELEMENTOR_VERSION, '4.4', '<' ) || ! trait_exists( '\Elementor\Modules\AtomicWidgets\Elements\Base\Has_Element_Template' ) ) {
			return;
		}
		add_action( 'elementor/elements/elements_registered', array( $this, 'register_elements' ), 20 );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_style' ) );
	}

	/**
	 * Replaces the placeholder with the real elements.
	 *
	 * @param \Elementor\Elements_Manager $elements Elements manager.
	 */
	public function register_elements( $elements ) {
		if ( $elements->get_element_types( Carousel::ELEMENT_TYPE ) ) {
			$elements->unregister_element_type( Carousel::ELEMENT_TYPE );
		}
		foreach ( self::element_classes() as $class ) {
			$elements->register_element_type( new $class() );
		}
	}

	/**
	 * Inline only style, loaded through the carousel's style dependencies.
	 */
	public function register_style() {
		wp_register_style( self::STYLE_HANDLE, false, array(), OPENBUILDER_VERSION );
		wp_add_inline_style( self::STYLE_HANDLE, self::INLINE_CSS . Slide::layout_css() );
	}
}
