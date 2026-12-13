<?php
/**
 * Picks which loop item template renders in each slot.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The first loop item is the template; up to five more are alternates that
 * take over every Nth slot, only the Nth slot, or sit in a slot of their own.
 */
class Alternate_Selector {

	/**
	 * Main template element.
	 *
	 * @var \Elementor\Element_Base
	 */
	private $template;

	/**
	 * Alternates, last added first.
	 *
	 * @var array[]
	 */
	private $alternates;

	/**
	 * Apply-once alternates already used.
	 *
	 * @var bool[]
	 */
	private $used = array();

	/**
	 * Constructor.
	 *
	 * @param \Elementor\Element_Base   $template   Template element.
	 * @param \Elementor\Element_Base[] $alternates Alternate elements.
	 */
	public function __construct( $template, array $alternates ) {
		$this->template   = $template;
		$this->alternates = array_reverse( array_map( array( $this, 'config' ), $alternates ) );
	}

	/**
	 * From the layout's children.
	 *
	 * @param \Elementor\Element_Base[] $items Loop items.
	 * @return self|null
	 */
	public static function for_items( array $items ) {
		$template = isset( $items[0] ) ? $items[0] : null;
		if ( ! $template ) {
			return null;
		}
		return new self( $template, array_slice( $items, 1, Item::MAX_ALTERNATES ) );
	}

	/**
	 * Whether an alternate takes a slot of its own.
	 *
	 * @return bool
	 */
	public function has_static_alternates() {
		foreach ( $this->alternates as $config ) {
			if ( $config['static'] && Item::REPEAT_DISABLED !== $config['every'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Picks for one item, starting at a slot: static alternates first, then
	 * the element that shows the item.
	 *
	 * @param int $start_slot First slot.
	 * @return array[] Each `{ element, is_static }`.
	 */
	public function item_slots( $start_slot ) {
		$picks    = array();
		$excluded = array();
		$slot     = $start_slot;
		while ( true ) {
			$config  = $this->find( $slot, $excluded );
			$picks[] = $this->pick( $config );
			if ( null === $config || ! $config['static'] ) {
				return $picks;
			}
			if ( ! $config['once'] && Item::REPEAT_ALL === $config['every'] ) {
				$excluded[ $config['element']->get_id() ] = true;
			}
			++$slot;
		}
	}

	/**
	 * Alternate matching a slot.
	 *
	 * @param int   $index    Slot.
	 * @param array $excluded Element ids to skip.
	 * @return array|null
	 */
	private function find( $index, array $excluded ) {
		foreach ( $this->alternates as $config ) {
			$id = $config['element']->get_id();
			if ( isset( $excluded[ $id ] ) || ( $config['once'] && isset( $this->used[ $id ] ) ) ) {
				continue;
			}
			if ( Item::REPEAT_DISABLED === $config['every'] ) {
				continue;
			}
			$position = $index + 1;
			$matches  = $config['once'] ? $position === $config['every'] : 0 === $position % $config['every'];
			if ( ! $matches ) {
				continue;
			}
			if ( $config['once'] ) {
				$this->used[ $id ] = true;
			}
			return $config;
		}
		return null;
	}

	/**
	 * Pick from a config.
	 *
	 * @param array|null $config Config.
	 * @return array
	 */
	private function pick( $config ) {
		if ( null === $config ) {
			return array(
				'element'   => $this->template,
				'is_static' => false,
			);
		}
		return array(
			'element'   => $config['element'],
			'is_static' => $config['static'],
		);
	}

	/**
	 * Reads an alternate's settings.
	 *
	 * @param \Elementor\Element_Base $element Loop item.
	 * @return array
	 */
	private function config( $element ) {
		return array(
			'element' => $element,
			'once'    => (bool) $element->get_atomic_setting( Item::APPLY_ONCE ),
			'every'   => abs( (int) $element->get_atomic_setting( Item::REPEAT_EVERY ) ),
			'static'  => (bool) $element->get_atomic_setting( Item::STATIC_POSITION ),
		);
	}

	/**
	 * Items placed before a slot.
	 *
	 * @param self $selector   Selector.
	 * @param int  $slot_count Slots.
	 * @return int
	 */
	public static function items_before_slot( self $selector, $slot_count ) {
		$items = 0;
		$slot  = 0;
		while ( $slot < $slot_count ) {
			foreach ( $selector->item_slots( $slot ) as $pick ) {
				if ( $slot >= $slot_count ) {
					return $items;
				}
				if ( ! $pick['is_static'] ) {
					++$items;
				}
				++$slot;
			}
		}
		return $items;
	}

	/**
	 * Slots needed for a number of items.
	 *
	 * @param self $selector    Selector.
	 * @param int  $total_items Items.
	 * @return int
	 */
	public static function total_slots( self $selector, $total_items ) {
		$items = 0;
		$slots = 0;
		while ( $items < $total_items ) {
			foreach ( $selector->item_slots( $slots ) as $pick ) {
				++$slots;
				if ( ! $pick['is_static'] ) {
					++$items;
				}
			}
		}
		return $slots;
	}
}
