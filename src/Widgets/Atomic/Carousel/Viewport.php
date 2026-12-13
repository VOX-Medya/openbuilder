<?php
/**
 * Carousel part: viewport.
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
 * The clipping window around the track.
 */
class Viewport extends Child_Base {

	const ELEMENT_TYPE = 'e-carousel-viewport';
	const TEMPLATE     = 'viewport';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Carousel viewport', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-frame-expand';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()->add_variant(
				Style_Variant::make()->add_props(
					array(
						'display'     => String_Prop_Type::generate( 'block' ),
						'overflow'    => String_Prop_Type::generate( 'hidden' ),
						'grid-row'    => Span_Prop_Type::generate( '1' ),
						'grid-column' => Span_Prop_Type::generate( '1' ),
						'padding'     => static::px( 0 ),
					)
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		return array( Container::generate()->meta( array( 'required' => true ) )->build() );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_allowed_child_types() {
		return array( Container::ELEMENT_TYPE );
	}
}
