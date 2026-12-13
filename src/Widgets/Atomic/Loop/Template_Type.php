<?php
/**
 * Base for what a loop can list (posts, terms).
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A template type adds its settings to the loop query and builds the items.
 */
abstract class Template_Type {

	/**
	 * Saved id.
	 *
	 * @return string
	 */
	abstract public function get_id();

	/**
	 * Label.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Props this type adds to the loop query.
	 *
	 * @return array
	 */
	abstract public function get_schema_fragment();

	/**
	 * Builds the items.
	 *
	 * @param array                        $settings Query settings.
	 * @param \Elementor\Element_Base|null $element  Loop element.
	 * @return Items
	 */
	abstract public function build_items( array $settings, $element = null );

	/**
	 * Whether pages are supported.
	 *
	 * @return bool
	 */
	public function supports_pagination() {
		return true;
	}

	/**
	 * A setting or null.
	 *
	 * @param array  $settings Settings.
	 * @param string $key      Key.
	 * @return mixed
	 */
	protected function setting( array $settings, $key ) {
		return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
	}

	/**
	 * Numeric ids of a selection.
	 *
	 * @param mixed $selection Selection.
	 * @return int[]
	 */
	protected function ids( $selection ) {
		if ( ! is_array( $selection ) ) {
			return array();
		}
		return array_values(
			array_filter(
				array_map(
					function ( $item ) {
						return is_numeric( $item ) ? (int) $item : 0;
					},
					$selection
				)
			)
		);
	}

	/**
	 * Clean filter list.
	 *
	 * @param mixed $filters Saved filters.
	 * @return array
	 */
	protected function filters( $filters ) {
		if ( ! is_array( $filters ) ) {
			return array();
		}
		$out = array();
		foreach ( $filters as $filter ) {
			if ( ! is_array( $filter ) || ! isset( $filter['key'] ) ) {
				continue;
			}
			$out[] = array(
				'key'    => (string) $filter['key'],
				'values' => $this->ids( isset( $filter['values'] ) ? $filter['values'] : array() ),
			);
		}
		return $out;
	}

	/**
	 * Runs a query, letting `elementor/query/{id}` hooks change it.
	 *
	 * @param array                        $args     Args.
	 * @param string                       $query_id Query id.
	 * @param \Elementor\Element_Base|null $element  Element.
	 * @return \WP_Query
	 */
	protected function run_query( array $args, $query_id, $element ) {
		if ( '' === $query_id ) {
			return new \WP_Query( $args );
		}
		$listener = function ( $wp_query ) use ( $query_id, $element ) {
			/** Custom query hook, same name the classic post widgets use. */
			do_action( "elementor/query/{$query_id}", $wp_query, $element );
		};
		add_action( 'pre_get_posts', $listener );
		$query = new \WP_Query( $args );
		remove_action( 'pre_get_posts', $listener );
		return $query;
	}
}
