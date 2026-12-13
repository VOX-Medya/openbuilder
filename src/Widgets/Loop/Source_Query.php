<?php
/**
 * Opt-in loop sources; the normal query path is untouched.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use OpenBuilder\Widgets\Site\Query\Query_Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Builds a paginated source query with filters scoped to that query alone. */
class Source_Query {

	/**
	 * Build and execute the replacement query.
	 *
	 * @param Loop_Base $widget Widget.
	 * @param array     $overrides Paging overrides for alternate templates.
	 * @return \WP_Query
	 */
	public static function query( $widget, array $overrides = array() ) {
		$settings = $widget->get_settings_for_display();
		$source   = $settings['ob_source'];
		$prefix   = $widget->get_query_name() . '_';
		$public   = array_values( get_post_types( array( 'public' => true ) ) );
		$type     = isset( $settings[ $prefix . 'post_type' ] ) ? $settings[ $prefix . 'post_type' ] : 'post';
		$current  = get_the_ID();
		$offset   = max( 0, (int) ( isset( $settings[ $prefix . 'offset' ] ) ? $settings[ $prefix . 'offset' ] : 0 ) );
		$args     = array(
			'post_type'           => in_array( $type, $public, true ) ? $type : $public,
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'posts_per_page'      => $widget->get_posts_per_page_value(),
			'paged'               => max( 1, $widget->get_current_page() ),
			'orderby'             => isset( $settings[ $prefix . 'orderby' ] ) ? $settings[ $prefix . 'orderby' ] : 'date',
			'order'               => isset( $settings[ $prefix . 'order' ] ) ? $settings[ $prefix . 'order' ] : 'DESC',
		);
		$terms    = array();
		switch ( $source ) {
			case 'manual':
				$args['post_type'] = $public;
				$args['post__in']  = self::ids( isset( $settings['ob_manual_ids'] ) ? $settings['ob_manual_ids'] : array() );
				$args['orderby']   = 'post__in';
				break;
			case 'acf_relationship':
				$field             = isset( $settings['ob_acf_field'] ) ? trim( $settings['ob_acf_field'] ) : '';
				$value             = function_exists( 'get_field' ) && $current && '' !== $field ? get_field( $field, $current, false ) : array();
				$args['post_type'] = $public;
				$args['post__in']  = self::ids( $value );
				$args['orderby']   = 'post__in';
				break;
			case 'related':
				$taxonomy             = isset( $settings['ob_related_taxonomy'] ) ? sanitize_key( $settings['ob_related_taxonomy'] ) : '';
				$terms                = $current && taxonomy_exists( $taxonomy ) ? wp_get_object_terms( $current, $taxonomy, array( 'fields' => 'tt_ids' ) ) : array();
				$terms                = is_wp_error( $terms ) ? array() : array_map( 'absint', $terms );
				$args['post__not_in'] = array( $current );
				if ( $terms ) {
					$args['tax_query'] = array(
						array(
							'taxonomy' => $taxonomy,
							'field'    => 'term_taxonomy_id',
							'terms'    => $terms,
						),
					);
				} else {
					$args['post__in'] = array( 0 );
				}
				break;
			case 'children':
				$parent              = ! empty( $settings['ob_parent_id'] ) ? absint( $settings['ob_parent_id'] ) : $current;
				$args['post_parent'] = $parent;
				$args['post_type']   = $parent ? get_post_type( $parent ) : $public;
				if ( ! $parent || ! in_array( $args['post_type'], $public, true ) ) {
					$args['post__in'] = array( 0 );
				}
				break;
			case 'current_user_posts':
				$args['author'] = get_current_user_id();
				if ( ! $args['author'] ) {
					$args['post__in'] = array( 0 );
				}
				break;
			default:
				$args['post__in'] = array( 0 );
		}

		$args                   = array_merge( $args, $overrides );
		$args['posts_per_page'] = -1 === (int) $args['posts_per_page'] ? -1 : max( 1, (int) $args['posts_per_page'] );
		// WP_Query's offset supersedes paged; include the page displacement once.
		$args['offset'] = $offset + ( isset( $overrides['offset'] ) && false !== $overrides['offset']
			? max( 0, (int) $overrides['offset'] )
			: ( max( 1, (int) $args['paged'] ) - 1 ) * max( 0, $args['posts_per_page'] ) );
		$args           = apply_filters( 'elementor/query/query_args', $args, $widget );
		$query          = new \WP_Query();
		$found_filter   = static function ( $found, $candidate ) use ( $query, $offset ) {
			return $candidate === $query ? max( 0, $found - $offset ) : $found;
		};
		$order_filter   = static function ( $orderby, $candidate ) use ( $query, $terms ) {
			if ( $candidate !== $query || ! $terms ) {
				return $orderby;
			}
			global $wpdb;
			return '(SELECT COUNT(DISTINCT ob_related.term_taxonomy_id) FROM ' . $wpdb->term_relationships . ' ob_related WHERE ob_related.object_id = ' . $wpdb->posts . '.ID AND ob_related.term_taxonomy_id IN (' . implode( ',', $terms ) . ')) DESC, ' . $wpdb->posts . '.post_date DESC, ' . $wpdb->posts . '.ID DESC';
		};
		$query_action   = static function ( $candidate ) use ( $query, $widget, $settings, $prefix ) {
			if ( $candidate === $query && ! empty( $settings[ $prefix . 'query_id' ] ) ) {
				do_action( 'elementor/query/' . $settings[ $prefix . 'query_id' ], $query, $widget );
			}
		};
		add_filter( 'found_posts', $found_filter, 1, 2 );
		add_filter( 'posts_orderby', $order_filter, 10, 2 );
		add_action( 'pre_get_posts', $query_action );
		try {
			$query->query( $args );
		} finally {
			remove_filter( 'found_posts', $found_filter, 1 );
			remove_filter( 'posts_orderby', $order_filter );
			remove_action( 'pre_get_posts', $query_action );
		}
		Query_Module::remember_shown( wp_list_pluck( $query->posts, 'ID' ) );
		do_action( 'elementor/query/query_results', $query, $widget );
		return $query;
	}

	/**
	 * Normalize ACF objects, single IDs and ordered ID lists; never query all on empty input.
	 *
	 * @param mixed $value Selected posts.
	 * @return int[]
	 */
	private static function ids( $value ) {
		$ids = array();
		foreach ( is_array( $value ) ? $value : array( $value ) as $post ) {
			$id = is_object( $post ) && isset( $post->ID ) ? absint( $post->ID ) : ( is_scalar( $post ) ? absint( $post ) : 0 );
			if ( $id ) {
				$ids[] = $id;
			}
		}
		return $ids ? array_values( array_unique( $ids ) ) : array( 0 );
	}
}
