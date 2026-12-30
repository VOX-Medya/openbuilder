<?php
/**
 * Filtering of loop grids by taxonomy terms.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the filter parameters of the page URL and narrows the query of the
 * loop grid they name.
 *
 * URL format (kept for existing links): `e-filter-{widget id}-{taxonomy}=`
 * followed by term slugs joined with `+` (all terms), `~` (any term) or
 * `!` (none of the terms).
 */
class Loop_Filter {

	/**
	 * Join types: URL separator (as PHP receives it), operator, relation.
	 */
	const JOINS = array(
		'AND'      => array(
			'separator' => ' ',
			'operator'  => 'AND',
			'relation'  => 'AND',
		),
		'OR'       => array(
			'separator' => '~',
			'operator'  => 'IN',
			'relation'  => 'OR',
		),
		'NOT'      => array(
			'separator' => '!',
			'operator'  => 'NOT IN',
			'relation'  => 'AND',
		),
		'DISABLED' => array(
			'separator' => '',
			'operator'  => 'AND',
			'relation'  => 'AND',
		),
	);

	/**
	 * Running instance.
	 *
	 * @var Loop_Filter|null
	 */
	private static $instance = null;

	/**
	 * Filters by widget id: array( 'taxonomy' => array( tax => array( terms, logicalJoin ) ) ).
	 *
	 * @var array
	 */
	private $filters = array();

	/**
	 * Running instance.
	 *
	 * @return Loop_Filter
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	public function register() {
		self::$instance = $this;

		$this->read_params( self::url_params() );

		add_filter( 'elementor/query/query_args', array( $this, 'filter_loop_query' ), 10, 2 );
		add_filter( 'paginate_links', array( $this, 'remove_rest_route' ) );
	}

	/**
	 * Filters of the current request.
	 *
	 * @return array
	 */
	public function get_query_string_filters() {
		return $this->filters;
	}

	/**
	 * Adds filters for a widget.
	 *
	 * @param string $widget_id Widget id.
	 * @param array  $data      Filters by type.
	 */
	public function register_widget_filter( $widget_id, $data ) {
		if ( empty( $this->filters[ $widget_id ] ) ) {
			$this->filters[ $widget_id ] = $data;
			return;
		}
		foreach ( $data as $type => $filter ) {
			$this->filters[ $widget_id ][ $type ] = empty( $this->filters[ $widget_id ][ $type ] )
				? $filter
				: array_merge( $this->filters[ $widget_id ][ $type ], $filter );
		}
	}

	/**
	 * Parameters of the current address, decoded and sanitized.
	 *
	 * @return array
	 */
	public static function url_params() {
		$params = array();
		foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: narrows a public listing.
			// Addresses copied from HTML may still carry `&amp;`.
			$params[ sanitize_text_field( preg_replace( '/^amp;/', '', (string) $key ) ) ] = $value;
		}
		return $params;
	}

	/**
	 * Reads `e-filter-*` parameters.
	 *
	 * @param array $params Parameters from url_params().
	 */
	private function read_params( array $params ) {
		foreach ( $params as $key => $value ) {
			if ( ! is_string( $value ) || ! preg_match( '/^e-filter-([a-z0-9]{7})-([a-z0-9_\-]+)$/', $key, $match ) ) {
				continue;
			}

			list( $terms, $join ) = $this->split_terms( $value );
			if ( empty( $terms ) ) {
				continue;
			}

			$this->register_widget_filter(
				$match[1],
				array(
					'taxonomy' => array(
						$match[2] => array(
							'terms'       => $terms,
							'logicalJoin' => $join,
						),
					),
				)
			);
		}
	}

	/**
	 * Splits a parameter value into terms and the join type.
	 *
	 * @param string $value Value.
	 * @return array Terms and join.
	 */
	private function split_terms( $value ) {
		$separator = self::JOINS['AND']['separator'];
		if ( false !== strpos( $value, self::JOINS['OR']['separator'] ) ) {
			$separator = self::JOINS['OR']['separator'];
		}

		$join = 'AND';
		foreach ( self::JOINS as $name => $data ) {
			if ( $data['separator'] === $separator ) {
				$join = $name;
				break;
			}
		}

		// Cleaned one by one: the separators would not survive. Decoded slugs, like the ones the filter widget compares with.
		$terms = array();
		foreach ( explode( $separator, $value ) as $term ) {
			$term = urldecode( sanitize_title( $term ) );
			if ( '' !== $term ) {
				$terms[] = $term;
			}
		}
		return array( $terms, $join );
	}

	/**
	 * `elementor/query/query_args`: adds the term conditions of the widget's filters.
	 *
	 * @param array                  $args   Query arguments.
	 * @param \Elementor\Widget_Base $widget Widget.
	 * @return array
	 */
	public function filter_loop_query( $args, $widget ) {
		$id = $widget->get_id();
		if ( empty( $this->filters[ $id ] ) ) {
			return $args;
		}

		if ( ! isset( $args['tax_query'] ) || ! is_array( $args['tax_query'] ) ) {
			$args['tax_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_tax_query
		}
		$args['tax_query']['relation'] = self::JOINS['AND']['relation'];

		$tax_query = array();
		foreach ( $this->filters[ $id ] as $filters ) {
			$tax_query = array();
			foreach ( $filters as $taxonomy => $filter ) {
				if ( 'logicalJoin' === $taxonomy || ! isset( $filter['terms'][0] ) || '' === $filter['terms'][0] ) {
					continue;
				}
				( new Filter_Query_Builder() )->add( $tax_query, sanitize_key( $taxonomy ), $filter );
			}
		}

		$args['tax_query'] = array_merge( $args['tax_query'], $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_tax_query

		return $args;
	}

	/**
	 * `paginate_links`: REST renders must not leak `rest_route` into page links.
	 *
	 * @param string $link Link.
	 * @return string
	 */
	public function remove_rest_route( $link ) {
		return remove_query_arg( 'rest_route', $link );
	}

	/**
	 * Whether the grid's own include/exclude settings leave a term out of the filter bar.
	 *
	 * @param array    $settings Grid settings.
	 * @param \WP_Term $term     Term.
	 * @param string   $taxonomy Filter taxonomy.
	 * @param string   $skin     Grid skin.
	 * @return bool
	 */
	public function is_term_excluded( array $settings, $term, $taxonomy, $skin ) {
		$include     = isset( $settings[ $skin . '_query_include' ] ) ? (array) $settings[ $skin . '_query_include' ] : array();
		$exclude     = isset( $settings[ $skin . '_query_exclude' ] ) ? (array) $settings[ $skin . '_query_exclude' ] : array();
		$include_ids = isset( $settings[ $skin . '_query_include_term_ids' ] ) ? (array) $settings[ $skin . '_query_include_term_ids' ] : array();
		$exclude_ids = isset( $settings[ $skin . '_query_exclude_term_ids' ] ) ? (array) $settings[ $skin . '_query_exclude_term_ids' ] : array();

		// Terms of the same taxonomy that the grid does not include.
		if ( $this->grid_terms_share_taxonomy( array_merge( $include_ids, $exclude_ids ), $term )
			&& in_array( 'terms', $include, false ) // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse -- Saved values may be strings or numbers.
			&& isset( $settings[ $skin . '_query_include_term_ids' ] )
			&& ! in_array( $term->term_id, $include_ids, false ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse
			return true;
		}

		// Terms the grid excludes.
		if ( in_array( 'terms', $exclude, false ) // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse
			&& isset( $settings[ $skin . '_query_exclude_term_ids' ] )
			&& in_array( $term->term_id, $exclude_ids, false ) ) { // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse
			return true;
		}

		// Terms whose every post the grid excludes by hand.
		$excluded_posts = isset( $settings[ $skin . '_query_exclude_ids' ] ) ? (array) $settings[ $skin . '_query_exclude_ids' ] : array();
		if ( in_array( 'manual_selection', $exclude, false ) && $excluded_posts ) { // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse
			return in_array( $term->term_id, $this->terms_fully_excluded( $excluded_posts, $taxonomy ), false ); // phpcs:ignore WordPress.PHP.StrictInArray.FoundNonStrictFalse
		}

		return false;
	}

	/**
	 * Whether any of the grid's term ids belongs to the term's taxonomy.
	 *
	 * @param array    $ids  Term taxonomy ids.
	 * @param \WP_Term $term Term.
	 * @return bool
	 */
	private function grid_terms_share_taxonomy( array $ids, $term ) {
		foreach ( $ids as $id ) {
			$found = get_term_by( 'term_taxonomy_id', $id );
			if ( $found && $found->taxonomy === $term->taxonomy ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Terms all of whose posts are among the excluded posts.
	 *
	 * @param array  $post_ids Excluded posts.
	 * @param string $taxonomy Taxonomy.
	 * @return int[]
	 */
	private function terms_fully_excluded( array $post_ids, $taxonomy ) {
		$selected = array();
		$counts   = array();
		foreach ( $post_ids as $post_id ) {
			$terms = wp_get_post_terms( $post_id, $taxonomy );
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				$selected[ $term->term_id ] = ( isset( $selected[ $term->term_id ] ) ? $selected[ $term->term_id ] : 0 ) + 1;
				$counts[ $term->term_id ]   = (int) $term->count;
			}
		}
		$out = array();
		foreach ( $selected as $term_id => $count ) {
			if ( $count >= $counts[ $term_id ] ) {
				$out[] = $term_id;
			}
		}
		return $out;
	}
}
