<?php
/**
 * Base for the prev / next links.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Modules\AtomicWidgets\Elements\Atomic_Paragraph\Atomic_Paragraph;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Dimensions_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Size_Constants;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_States;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Link to the previous or next page of the loop.
 */
abstract class Pagination_Button extends Part {

	const TAG       = 'a';
	const TEMPLATE  = 'pagination-button';
	const DIRECTION = 'next';

	/**
	 * Default text.
	 *
	 * @return string
	 */
	abstract protected static function label();

	/**
	 * Page the link goes to.
	 *
	 * @param int $current Current page.
	 * @return int
	 */
	abstract protected function target_page( $current );

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-e-button';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_atomic_style_states(): array {
		$states = Style_States::get_class_states_map();
		return isset( $states['disabled'] ) ? array( $states['disabled'] ) : array();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->add_prop( 'display', String_Prop_Type::generate( 'inline-flex' ) )
						->add_prop(
							'width',
							Size_Prop_Type::generate(
								array(
									'size' => '',
									'unit' => Size_Constants::UNIT_AUTO,
								)
							)
						)
						->add_prop( 'align-items', String_Prop_Type::generate( 'center' ) )
						->add_prop( 'gap', self::px( 8 ) )
						->add_prop(
							'padding',
							Dimensions_Prop_Type::generate(
								array(
									'block-start'  => self::px( 8 ),
									'inline-end'   => self::px( 12 ),
									'block-end'    => self::px( 8 ),
									'inline-start' => self::px( 12 ),
								)
							)
						)
						->add_prop( 'border-radius', self::px( 4 ) )
						->add_prop( 'border-width', self::px( 1 ) )
						->add_prop( 'border-style', String_Prop_Type::generate( 'solid' ) )
						->add_prop( 'border-color', Color_Prop_Type::generate( '#E5E7EB' ) )
						->add_prop( 'color', Color_Prop_Type::generate( '#1F2937' ) )
						->add_prop( 'font-size', self::px( 14 ) )
						->add_prop( 'text-align', String_Prop_Type::generate( 'center' ) )
						->add_prop( 'text-decoration', String_Prop_Type::generate( 'none' ) )
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_default_children() {
		if ( ! class_exists( Atomic_Paragraph::class ) || ! class_exists( '\Elementor\Modules\AtomicWidgets\PropTypes\Escaped_Html_Prop_Type' ) ) {
			return array();
		}
		return array(
			Atomic_Paragraph::generate()
				->settings(
					array(
						'paragraph' => \Elementor\Modules\AtomicWidgets\PropTypes\Escaped_Html_Prop_Type::generate( static::label() ),
						'tag'       => String_Prop_Type::generate( 'span' ),
					)
				)
				->build(),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_template_context(): array {
		return array_merge( $this->build_base_template_context(), array( 'pagination' => $this->view() ) );
	}

	/**
	 * Link state.
	 *
	 * @return array
	 */
	private function view() {
		$direction = static::DIRECTION;
		$label     = 'prev' === $direction ? __( 'Previous page', 'openbuilder' ) : __( 'Next page', 'openbuilder' );
		$context   = self::loop_context();

		if ( empty( $context['loop_id'] ) || ! isset( $context['max_pages'] ) || $context['max_pages'] <= 1 ) {
			return array(
				'aria_controls' => '',
				'aria_label'    => $label,
				'direction'     => $direction,
				'has_context'   => false,
				'href'          => '',
				'is_disabled'   => false,
			);
		}

		$current  = (int) ( isset( $context['current_page'] ) ? $context['current_page'] : 1 );
		$max      = (int) $context['max_pages'];
		$target   = $this->target_page( $current );
		$disabled = $target < 1 || $target > $max;

		return array(
			'aria_controls' => (string) ( isset( $context['layout_content_id'] ) ? $context['layout_content_id'] : '' ),
			'aria_label'    => $label,
			'direction'     => $direction,
			'has_context'   => true,
			'href'          => $disabled ? '' : self::page_url( (string) $context['loop_id'], $target ),
			'is_disabled'   => $disabled,
		);
	}

	/**
	 * URL of a page of the loop.
	 *
	 * @param string $loop_id Loop id.
	 * @param int    $page    Page.
	 * @return string
	 */
	public static function page_url( $loop_id, $page ) {
		if ( $page < 1 ) {
			return '';
		}
		$key  = Query::page_var( $loop_id );
		$base = html_entity_decode( remove_query_arg( $key ), ENT_QUOTES, 'UTF-8' );
		if ( $page <= 1 ) {
			return $base;
		}
		return $base . ( false !== strpos( $base, '?' ) ? '&' : '?' ) . $key . '=' . $page;
	}
}
