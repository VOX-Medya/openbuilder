<?php
/**
 * `notes/summary`: how many notes each page has.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Data\Endpoints;

use Elementor\Data\V2\Base\Endpoint;
use OpenBuilder\Widgets\Notes\Database\Models\Note_Summary;
use OpenBuilder\Widgets\Notes\User\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts of notes per route, only of the notes and pages the current user may see.
 */
class Summary_Endpoint extends Endpoint {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'summary';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_format() {
		return 'notes/summary';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register() {
		$this->register_items_route(
			\WP_REST_Server::READABLE,
			$this->get_controller()->get_collection_params()
		);
	}

	/**
	 * Summary of the notes.
	 *
	 * GET `/notes/summary`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	protected function get_items( $request ) {
		$user_id = get_current_user_id();

		$query = Note_Summary::query()
			->only_visible( $user_id )
			->only_visible_posts( $user_id );

		$this->get_controller()->only_readable_threads( $query, $user_id );

		foreach ( $this->get_controller()->get_filters( $request ) as $param => $callback ) {
			if ( $request->has_param( $param ) ) {
				call_user_func( $callback, $query, $request->get_param( $param ) );
			}
		}

		// The SQL filter goes by post type; the route's own post decides like every other note read,
		// so the title and URL of a draft or private page the user cannot read stay hidden.
		$rows = array_values(
			array_filter(
				(array) $query->get(),
				function ( $row ) use ( $user_id ) {
					$post_id = isset( $row->route_post_id ) ? (int) $row->route_post_id : 0;
					return ! $post_id || \OpenBuilder\Widgets\Notes\User\Capabilities::can_read_post( $user_id, $post_id );
				}
			)
		);

		return array(
			'data' => $rows,
			'meta' => array(),
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function get_permission_callback( $request ) {
		return current_user_can( Capabilities::READ_NOTES );
	}
}
