<?php
/**
 * Listing query that does not count as shown posts.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use OpenBuilder\Widgets\Site\Query\Post_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs a grid's query to learn which posts it can show (the taxonomy filter
 * hides terms without posts) without adding them to the posts that "avoid
 * duplicates" skips.
 */
class Unlisted_Post_Query extends Post_Query {

	/**
	 * {@inheritdoc}
	 */
	public function get_query() {
		$this->build_args();

		$query_id = $this->setting( 'query_id' );
		$offset   = (int) $this->setting( 'offset' );

		if ( ! empty( $query_id ) ) {
			add_action( 'pre_get_posts', array( $this, 'run_query_id_action' ) );
		}
		if ( ! $this->is_manual() && 0 < $offset ) {
			add_action( 'pre_get_posts', array( $this, 'apply_offset' ), 1 );
			add_filter( 'found_posts', array( $this, 'adjust_found_posts' ), 1, 2 );
		}

		$query = new \WP_Query( $this->args );

		remove_action( 'pre_get_posts', array( $this, 'run_query_id_action' ) );
		remove_action( 'pre_get_posts', array( $this, 'apply_offset' ), 1 );
		remove_filter( 'found_posts', array( $this, 'adjust_found_posts' ), 1 );

		/** This action is documented in Post_Query::get_query(). */
		do_action( 'elementor/query/query_results', $query, $this->widget );

		return $query;
	}
}
