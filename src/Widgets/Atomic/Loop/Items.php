<?php
/**
 * Items a loop iterates over.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Loop;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts from a WP_Query, or a list of terms.
 */
class Items {

	/**
	 * Query, for posts.
	 *
	 * @var \WP_Query|null
	 */
	private $query;

	/**
	 * Terms, for taxonomies.
	 *
	 * @var \WP_Term[]|null
	 */
	private $terms;

	/**
	 * Constructor.
	 *
	 * @param \WP_Query|null  $query Query.
	 * @param \WP_Term[]|null $terms Terms.
	 */
	private function __construct( $query, $terms ) {
		$this->query = $query;
		$this->terms = $terms;
	}

	/**
	 * Posts of a query.
	 *
	 * @param \WP_Query $query Query.
	 * @return self
	 */
	public static function posts( \WP_Query $query ) {
		return new self( $query, null );
	}

	/**
	 * Terms.
	 *
	 * @param array $terms Terms.
	 * @return self
	 */
	public static function terms( array $terms ) {
		return new self(
			null,
			array_values(
				array_filter(
					$terms,
					function ( $term ) {
						return $term instanceof \WP_Term;
					}
				)
			)
		);
	}

	/**
	 * Whether there is anything to show.
	 *
	 * @return bool
	 */
	public function has_items() {
		return null !== $this->query ? $this->query->have_posts() : ! empty( $this->terms );
	}

	/**
	 * Items on this page.
	 *
	 * @return int
	 */
	public function count() {
		return null !== $this->query ? (int) $this->query->post_count : count( $this->terms );
	}

	/**
	 * Query, for posts.
	 *
	 * @return \WP_Query|null
	 */
	public function query() {
		return $this->query;
	}

	/**
	 * Pages.
	 *
	 * @return int
	 */
	public function max_num_pages() {
		return null !== $this->query ? (int) $this->query->max_num_pages : 1;
	}

	/**
	 * Total items found (all pages).
	 *
	 * @return int
	 */
	public function found() {
		$found = null !== $this->query ? (int) $this->query->found_posts : 0;
		return max( $found, $this->count() );
	}

	/**
	 * Items per page of the query.
	 *
	 * @return int
	 */
	public function per_page() {
		return null !== $this->query ? (int) $this->query->get( 'posts_per_page' ) : 0;
	}

	/**
	 * Calls back for each item with the item set up as the current post or
	 * loop term. Stops when the callback returns false.
	 *
	 * @param callable $callback Receives the item id.
	 */
	public function each( callable $callback ) {
		if ( null !== $this->query ) {
			try {
				while ( $this->query->have_posts() ) {
					$this->query->the_post();
					if ( false === $callback( (string) get_the_ID() ) ) {
						break;
					}
				}
			} finally {
				wp_reset_postdata();
			}
			return;
		}

		global $wp_query;
		if ( ! $wp_query instanceof \WP_Query ) {
			foreach ( $this->terms as $term ) {
				if ( false === $callback( (string) $term->term_id ) ) {
					break;
				}
			}
			return;
		}

		$had_term = isset( $wp_query->loop_term );
		$old_term = $had_term ? $wp_query->loop_term : null;
		$had_flag = isset( $wp_query->is_loop_taxonomy );
		$old_flag = $had_flag ? $wp_query->is_loop_taxonomy : null;

		$wp_query->is_loop_taxonomy = true;
		try {
			foreach ( $this->terms as $term ) {
				$wp_query->loop_term = $term;
				if ( false === $callback( (string) $term->term_id ) ) {
					break;
				}
			}
		} finally {
			if ( $had_term ) {
				$wp_query->loop_term = $old_term;
			} else {
				unset( $wp_query->loop_term );
			}
			if ( $had_flag ) {
				$wp_query->is_loop_taxonomy = $old_flag;
			} else {
				unset( $wp_query->is_loop_taxonomy );
			}
		}
	}
}
