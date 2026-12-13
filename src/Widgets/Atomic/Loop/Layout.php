<?php
/**
 * Grid that repeats the item template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

use Elementor\Core\Breakpoints\Manager as Breakpoints_Manager;
use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;
use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-collection-loop-layout`.
 */
class Layout extends Part {
	const ELEMENT_TYPE = 'e-collection-loop-layout';
	const TEMPLATE     = 'layout';
	const FORMAT_IDS   = '\Elementor\Modules\AtomicWidgets\Utils\Format_Element_Ids';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return esc_html__( 'Loop Layout', 'openbuilder' );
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
	protected function define_atomic_controls(): array {
		return array(
			Section::make()
				->set_label( __( 'Settings', 'openbuilder' ) )
				->set_id( 'settings' )
				->set_items( array() ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_allowed_child_types() {
		return array( Item::ELEMENT_TYPE );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_base_styles(): array {
		return array(
			static::BASE_STYLE_KEY => Style_Definition::make()
				->add_variant(
					Style_Variant::make()
						->set_breakpoint( Breakpoints_Manager::BREAKPOINT_KEY_DESKTOP )
						->add_prop( 'display', String_Prop_Type::generate( 'grid' ) )
						->add_prop( 'grid-template-columns', String_Prop_Type::generate( 'repeat(3, 1fr)' ) )
						->add_prop(
							'grid-auto-rows',
							Size_Prop_Type::generate(
								array(
									'size' => 1,
									'unit' => 'fr',
								)
							)
						)
						->add_prop( 'gap', self::px( 20 ) )
				),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_template_context(): array {
		return array_merge( $this->build_base_template_context(), array( 'loop_context' => self::loop_context() ) );
	}

	/**
	 * Outside a loop the children render once; inside, once per item.
	 *
	 * @return string
	 */
	protected function render_children_to_html(): string {
		$context = self::loop_context();
		if ( empty( $context ) ) {
			return parent::render_children_to_html();
		}
		if ( empty( $context['has_items'] ) ) {
			return '';
		}
		$selector = Alternate_Selector::for_items( $this->get_children() );
		$items    = isset( $context['items'] ) ? $context['items'] : null;
		if ( ! $selector || ! $items instanceof Items ) {
			return '';
		}

		$loop_id  = isset( $context['loop_id'] ) ? (string) $context['loop_id'] : '';
		$slot     = max( 0, (int) ( isset( $context['start_slot'] ) ? $context['start_slot'] : 0 ) );
		$budget   = isset( $context['slot_budget'] ) ? max( 0, (int) $context['slot_budget'] ) : max( $items->count(), $items->per_page() );
		$end_slot = $slot + $budget;
		$html     = '';
		$raw      = array();
		$unique   = class_exists( self::FORMAT_IDS );

		$items->each(
			function ( $item_id ) use ( $selector, $loop_id, &$slot, $end_slot, $unique, &$raw, &$html ) {
				if ( $slot >= $end_slot ) {
					return false;
				}
				foreach ( $selector->item_slots( $slot ) as $pick ) {
					if ( $slot >= $end_slot ) {
						break;
					}
					$html .= $unique ? $this->render_copy( $pick['element'], $loop_id, $item_id, $slot, $raw ) : $this->render_again( $pick['element'] );
					++$slot;
				}
				return $slot < $end_slot;
			}
		);

		return $html;
	}

	/**
	 * Renders a copy of an item with ids unique to the slot.
	 *
	 * @param \Elementor\Element_Base $element Item template.
	 * @param string                  $loop_id Loop id.
	 * @param string                  $item_id Post or term id.
	 * @param int                     $slot    Slot.
	 * @param array                   $raw     Raw data cache.
	 * @return string
	 */
	private function render_copy( $element, $loop_id, $item_id, $slot, array &$raw ) {
		$id = $element->get_id();
		if ( ! isset( $raw[ $id ] ) ) {
			$raw[ $id ] = $element->get_raw_data();
		}
		$data     = $raw[ $id ];
		$format   = self::FORMAT_IDS;
		$children = $format::format( isset( $data['elements'] ) ? $data['elements'] : array(), array( $loop_id, $item_id, (string) $slot ) );
		$copy     = Plugin::$instance->elements_manager->create_element_instance( array_merge( $data, array( 'elements' => $children ) ) );
		if ( ! $copy ) {
			return '';
		}
		ob_start();
		$copy->print_element();
		return (string) ob_get_clean();
	}

	/**
	 * Renders the same item again (older Elementor).
	 *
	 * @param \Elementor\Element_Base $element Item template.
	 * @return string
	 */
	private function render_again( $element ) {
		if ( method_exists( $element, 'reset_descendant_render_state' ) ) {
			$element->reset_descendant_render_state();
		}
		ob_start();
		$element->print_element();
		return (string) ob_get_clean();
	}
}
