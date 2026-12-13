<?php
/**
 * Carousel part: pagination.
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
 * The dots strip.
 */
class Pagination extends Child_Base {

	const IS_CONTAINER = true;
	const ELEMENT_TYPE = 'e-carousel-pagination';
	const TEMPLATE     = 'pagination';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pagination', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-ellipsis-h';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()->add_variant(
				Style_Variant::make()->add_props(
					array(
						'display'         => String_Prop_Type::generate( 'flex' ),
						'justify-content' => String_Prop_Type::generate( 'center' ),
						'align-items'     => String_Prop_Type::generate( 'center' ),
						'gap'             => static::px( 12 ),
						'grid-row'        => Span_Prop_Type::generate( '2' ),
						'grid-column'     => Span_Prop_Type::generate( '1' ),
						'padding'         => Dimensions_Prop_Type::generate(
							array(
								'block-start'  => static::px( 16 ),
								'block-end'    => static::px( 16 ),
								'inline-start' => static::px( 0 ),
								'inline-end'   => static::px( 0 ),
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
	protected function define_initial_attributes() {
		$labels = I18n::labels();
		return array( 'aria-label' => $labels['pagination_aria_label'] );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_allowed_child_types() {
		return array( Dot::ELEMENT_TYPE );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		return array( Dot::default_element() );
	}

	/**
	 * Saved pagination without its dot gets a default one.
	 *
	 * @return string
	 */
	protected function render_children_to_html(): string {
		$html = parent::render_children_to_html();
		foreach ( $this->get_children() as $child ) {
			if ( Dot::ELEMENT_TYPE === $child->get_name() ) {
				return $html;
			}
		}
		$dot = \Elementor\Plugin::$instance->elements_manager->create_element_instance( array_merge( Dot::default_element(), array( 'id' => $this->get_id() . '-dot' ) ) );
		if ( ! $dot ) {
			return $html;
		}
		ob_start();
		$dot->print_element();
		return $html . ob_get_clean();
	}
}
