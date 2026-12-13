<?php
/**
 * Include/exclude filters of a post loop.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns saved filters (terms, authors, manual selection, current post) into query args.
 */
class Query_Filters {

	const TERMS            = 'terms';
	const AUTHORS          = 'authors';
	const MANUAL_SELECTION = 'manual_selection';
	const CURRENT_POST     = 'current_post';

	/**
	 * Applies filters.
	 *
	 * @param array $args    Query args.
	 * @param array $filters Normalized filters.
	 * @param bool  $exclude Exclude mode.
	 * @return array
	 */
	public static function apply( array $args, array $filters, $exclude ) {
		foreach ( $filters as $filter ) {
			$ids = isset( $filter['values'] ) && is_array( $filter['values'] ) ? $filter['values'] : array();
			switch ( isset( $filter['key'] ) ? $filter['key'] : '' ) {
				case self::TERMS:
					$args = self::terms( $args, $ids, $exclude );
					break;
				case self::AUTHORS:
					if ( ! $ids ) {
						break;
					}
					if ( $exclude ) {
						if ( empty( $args['author__in'] ) ) {
							$args['author__not_in'] = array_values( array_unique( array_merge( isset( $args['author__not_in'] ) ? $args['author__not_in'] : array(), $ids ) ) );
						}
					} else {
						$args['author__in'] = array_values( array_unique( array_merge( isset( $args['author__in'] ) ? $args['author__in'] : array(), $ids ) ) );
					}
					break;
				case self::MANUAL_SELECTION:
					if ( $exclude ) {
						$args = self::not_in( $args, $ids );
					}
					break;
				case self::CURRENT_POST:
					if ( $exclude && is_singular() && get_queried_object_id() ) {
						$args = self::not_in( $args, array( (int) get_queried_object_id() ) );
					}
					break;
			}
		}
		return $args;
	}

	/**
	 * Adds posts to post__not_in.
	 *
	 * @param array $args Query args.
	 * @param array $ids  Post ids.
	 * @return array
	 */
	public static function not_in( array $args, array $ids ) {
		if ( $ids ) {
			$args['post__not_in'] = array_values( array_unique( array_merge( isset( $args['post__not_in'] ) ? $args['post__not_in'] : array(), $ids ) ) );
		}
		return $args;
	}

	/**
	 * Term rules, one per taxonomy.
	 *
	 * @param array $args    Query args.
	 * @param array $ids     Term ids.
	 * @param bool  $exclude Exclude mode.
	 * @return array
	 */
	private static function terms( array $args, array $ids, $exclude ) {
		if ( ! $ids ) {
			return $args;
		}
		$terms = get_terms(
			array(
				'include'    => array_values( array_unique( array_map( 'intval', $ids ) ) ),
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return $args;
		}

		$by_taxonomy = array();
		foreach ( $terms as $term ) {
			$by_taxonomy[ $term->taxonomy ][] = (int) $term->term_id;
		}

		$rules = array();
		foreach ( $by_taxonomy as $taxonomy => $term_ids ) {
			$rule = array(
				'taxonomy' => $taxonomy,
				'field'    => 'term_id',
				'terms'    => $term_ids,
			);
			if ( $exclude ) {
				$rule['operator'] = 'NOT IN';
			}
			$rules[] = $rule;
		}

		if ( empty( $args['tax_query'] ) ) {
			$args['tax_query'] = $rules; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			return $args;
		}
		$args['tax_query']['relation'] = 'AND';
		foreach ( $rules as $rule ) {
			$args['tax_query'][] = $rule;
		}
		return $args;
	}
}
