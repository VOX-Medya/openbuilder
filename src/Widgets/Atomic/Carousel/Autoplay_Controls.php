<?php
/**
 * Carousel part: autoplay controls.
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
 * Holds the play and pause buttons.
 */
class Autoplay_Controls extends Child_Base {

	const IS_CONTAINER = true;
	const ELEMENT_TYPE = 'e-carousel-autoplay-controls';
	const TEMPLATE     = 'autoplay-controls';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Play/Pause Controls', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-play';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()->add_variant(
				Style_Variant::make()->add_props(
					array(
						'display'     => String_Prop_Type::generate( 'flex' ),
						'width'       => static::auto(),
						'align-items' => String_Prop_Type::generate( 'center' ),
						'grid-row'    => Span_Prop_Type::generate( '3' ),
						'grid-column' => Span_Prop_Type::generate( '1' ),
						'margin'      => Dimensions_Prop_Type::generate(
							array(
								'inline-start' => static::auto(),
								'inline-end'   => static::auto(),
							)
						),
					)
				)
			),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_style_states(): array {
		$states = Style_States::get_class_states_map();
		return array( $states['playing'], $states['paused'] );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_allowed_child_types() {
		return array( Autoplay_Play::ELEMENT_TYPE, Autoplay_Pause::ELEMENT_TYPE );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		return array( Autoplay_Play::default_element( true ), Autoplay_Pause::default_element( true ) );
	}

	/**
	 * Saved controls without a play or pause button get a default one.
	 *
	 * @return string
	 */
	protected function render_children_to_html(): string {
		$html = parent::render_children_to_html();

		foreach ( array( Autoplay_Play::class, Autoplay_Pause::class ) as $class ) {
			foreach ( $this->get_children() as $child ) {
				if ( $class::ELEMENT_TYPE === $child->get_name() ) {
					continue 2;
				}
			}
			$data    = self::with_ids( $class::default_element(), $this->get_id() . '-' . $class::ELEMENT_TYPE );
			$element = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $data );
			if ( $element ) {
				ob_start();
				$element->print_element();
				$html .= ob_get_clean();
			}
		}

		return $html;
	}

	/**
	 * Gives a generated subtree stable ids.
	 *
	 * @param array  $element Element data.
	 * @param string $id      Id.
	 * @return array
	 */
	private static function with_ids( array $element, $id ) {
		$element['id'] = $id;
		foreach ( isset( $element['elements'] ) ? $element['elements'] : array() as $i => $child ) {
			$element['elements'][ $i ] = self::with_ids( $child, $id . '-' . $i );
		}
		return $element;
	}
}
