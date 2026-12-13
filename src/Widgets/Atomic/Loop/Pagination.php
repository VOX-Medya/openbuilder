<?php
/**
 * Prev / next navigation of a loop.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Core\Breakpoints\Manager as Breakpoints_Manager;
use Elementor\Modules\AtomicWidgets\PropTypes\Dimensions_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-pagination`.
 */
class Pagination extends Part {

	const ELEMENT_TYPE = 'e-pagination';
	const TAG          = 'nav';
	const TEMPLATE     = 'pagination';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Pagination', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-pagination';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		$eight = self::px( 8 );
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->set_breakpoint( Breakpoints_Manager::BREAKPOINT_KEY_DESKTOP )
						->add_prop( 'display', String_Prop_Type::generate( 'flex' ) )
						->add_prop( 'flex-wrap', String_Prop_Type::generate( 'wrap' ) )
						->add_prop( 'justify-content', String_Prop_Type::generate( 'flex-start' ) )
						->add_prop( 'align-items', String_Prop_Type::generate( 'center' ) )
						->add_prop( 'gap', $eight )
						->add_prop( 'margin', Dimensions_Prop_Type::generate( array( 'block-start' => $eight ) ) )
						->add_prop(
							'padding',
							Dimensions_Prop_Type::generate(
								array(
									'block-start'  => $eight,
									'inline-end'   => $eight,
									'block-end'    => $eight,
									'inline-start' => $eight,
								)
							)
						)
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		return array(
			Pagination_Prev::generate()->meta( array( 'required' => true ) )->build(),
			Pagination_Next::generate()->meta( array( 'required' => true ) )->build(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_template_context(): array {
		$context = self::loop_context();
		$a11y    = array( 'nav_label' => __( 'Pagination', 'openbuilder' ) );
		if ( ! empty( $context['pagination_enabled'] ) ) {
			$a11y['status_label'] = sprintf(
				/* translators: 1: Current page number, 2: Total number of pages. */
				__( 'Page %1$s of %2$s', 'openbuilder' ),
				(int) ( isset( $context['current_page'] ) ? $context['current_page'] : 1 ),
				(int) ( isset( $context['max_pages'] ) ? $context['max_pages'] : 1 )
			);
		}
		return array_merge(
			$this->build_base_template_context(),
			array(
				'loop_context' => $context,
				'a11y'         => $a11y,
			)
		);
	}
}
