<?php
/**
 * Carousel part: slides track.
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
 * The track holding the slides.
 */
class Container extends Child_Base {

	const ELEMENT_TYPE = 'e-carousel-container';
	const TEMPLATE     = 'container';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Slides', 'openbuilder' );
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
						'display' => String_Prop_Type::generate( 'flex' ),
						'padding' => static::px( 0 ),
					)
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_initial_attributes() {
		return array( 'aria-live' => 'off' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_allowed_child_types() {
		return array( Slide::ELEMENT_TYPE );
	}
}
