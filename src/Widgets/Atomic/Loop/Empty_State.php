<?php
/**
 * Shown when the loop finds nothing.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\Elements\Atomic_Heading\Atomic_Heading;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-collection-loop-empty-state`.
 */
class Empty_State extends Part {

	const ELEMENT_TYPE = 'e-collection-loop-empty-state';
	const TEMPLATE     = 'empty-state';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Empty state', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-library-grid';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->add_prop( 'display', String_Prop_Type::generate( 'flex' ) )
						->add_prop( 'justify-content', String_Prop_Type::generate( 'center' ) )
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		if ( ! class_exists( Atomic_Heading::class ) || ! class_exists( '\Elementor\Modules\AtomicWidgets\PropTypes\Escaped_Html_Prop_Type' ) ) {
			return array();
		}
		$title = __( 'No items found', 'openbuilder' );
		return array(
			Atomic_Heading::generate()
				->settings(
					array(
						'title' => \Elementor\Modules\AtomicWidgets\PropTypes\Escaped_Html_Prop_Type::generate( $title ),
						'tag'   => String_Prop_Type::generate( 'h3' ),
					)
				)
				->build(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_template_context(): array {
		return array_merge( $this->build_base_template_context(), array( 'loop_context' => self::loop_context() ) );
	}
}
