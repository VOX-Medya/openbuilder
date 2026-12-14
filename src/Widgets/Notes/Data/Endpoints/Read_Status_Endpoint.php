<?php
/**
 * `notes/read-status`: mark notes as read or unread.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Data\Endpoints;

use Elementor\Data\V2\Base\Endpoint;
use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Query\Note_Query_Builder;
use OpenBuilder\Widgets\Notes\User\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read marks of the current user. A user may only mark notes they may read, and only for themselves.
 */
class Read_Status_Endpoint extends Endpoint {

	/**
	 * Most notes one request may change.
	 */
	const MAX_IDS = 200;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'read-status';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_format() {
		return 'notes/read-status';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register() {
		$args = array(
			'ids' => array(
				'type'        => 'array',
				'description' => 'The id\'s of the notes.',
				'items'       => array(
					'type' => 'integer',
				),
				'required'    => true,
			),
		);

		$this->register_items_route( \WP_REST_Server::CREATABLE, $args );
		$this->register_items_route( \WP_REST_Server::DELETABLE, $args );
	}

	/**
	 * Marks notes as read.
	 *
	 * POST `/notes/read-status`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	protected function create_items( $request ) {
		$user_id = get_current_user_id();

		foreach ( $this->get_notes( $request->get_param( 'ids' ), true ) as $note ) {
			$is_reader = false;
			foreach ( $note->readers as $reader ) {
				if ( (int) $reader->ID === $user_id ) {
					$is_reader = true;
					break;
				}
			}

			if ( ! $is_reader ) {
				$note->add_readers( array( $user_id ) );
			}
		}

		return new \WP_REST_Response( array(), 201 );
	}

	/**
	 * Marks notes as unread.
	 *
	 * DELETE `/notes/read-status`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	protected function delete_items( $request ) {
		$user_id = get_current_user_id();

		foreach ( $this->get_notes( $request->get_param( 'ids' ) ) as $note ) {
			$note->remove_readers( array( $user_id ) );
		}

		return new \WP_REST_Response( array(), 200 );
	}

	/**
	 * Every note must exist and be readable by the user, or the request is refused.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function get_permission_callback( $request ) {
		$ids = $this->clean_ids( $request->get_param( 'ids' ) );

		if ( ! $ids || count( $ids ) > self::MAX_IDS ) {
			return false;
		}

		$notes = $this->get_notes( $ids );

		// A missing, trashed or unknown id is a refusal too: nothing tells which ids exist.
		if ( count( $notes ) !== count( $ids ) ) {
			return false;
		}

		foreach ( $notes as $note ) {
			if ( ! current_user_can( Capabilities::READ_NOTES, $note ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Positive, unique IDs.
	 *
	 * @param mixed $ids Value of the parameter.
	 * @return int[]
	 */
	private function clean_ids( $ids ) {
		if ( ! is_array( $ids ) ) {
			return array();
		}

		$ids = array_map( 'intval', $ids );
		$ids = array_filter(
			$ids,
			static function ( $id ) {
				return $id > 0;
			}
		);

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Notes by ID.
	 *
	 * @param mixed $ids          IDs.
	 * @param bool  $with_readers Also load who has read them.
	 * @return Note[]
	 */
	private function get_notes( $ids, $with_readers = false ) {
		$ids = $this->clean_ids( $ids );

		if ( ! $ids ) {
			return array();
		}

		$query = Note::query()->where_in( 'id', $ids );

		if ( $with_readers ) {
			$query->with_readers();
		}

		return $query->get();
	}
}
