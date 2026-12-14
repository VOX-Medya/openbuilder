<?php
/**
 * `notes/users`: users a note can mention.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Data\Endpoints;

use Elementor\Data\V2\Base\Endpoint;
use Elementor\Data\V2\Base\Exceptions\Data_Exception;
use OpenBuilder\Widgets\Notes\Data\User_Transformer;
use OpenBuilder\Widgets\Notes\Database\Models\User;
use OpenBuilder\Widgets\Notes\Database\Query\Query_Builder;
use OpenBuilder\Widgets\Notes\User\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lookup of users to mention. It is the only place Notes lists users, so it is strict:
 * - it needs the capability to write notes;
 * - it finds users by display name or slug only, never by e-mail or login;
 * - it returns only users who can use Notes (and who can read the document, when one is given);
 * - the page size is capped.
 */
class Users_Endpoint extends Endpoint {

	const DEFAULT_LIMIT = 20;
	const MAX_LIMIT     = 100;

	/**
	 * Most users looked at to fill one page. It stops a request from walking the whole table.
	 */
	const MAX_SCANNED = 1000;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'users';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_format() {
		return 'notes/users';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register() {
		$this->register_items_route(
			\WP_REST_Server::READABLE,
			array(
				'limit'    => array(
					'type'        => 'integer',
					'description' => 'Limit the results.',
					'required'    => false,
					'minimum'     => 1,
					'maximum'     => self::MAX_LIMIT,
					'default'     => self::DEFAULT_LIMIT,
				),
				'order_by' => array(
					'type'        => 'string',
					'description' => 'A column to order the results by.',
					'required'    => false,
					'default'     => 'display_name',
					'enum'        => array(
						'user_nicename',
						'display_name',
					),
				),
				'order'    => array(
					'type'        => 'string',
					'description' => 'Results order direction.',
					'required'    => false,
					'default'     => 'asc',
					'enum'        => array(
						'asc',
						'desc',
					),
				),
				'search'   => array(
					'type'              => 'string',
					'description'       => 'Filter users by a search term.',
					'required'          => false,
					'sanitize_callback' => static function ( $value ) {
						return wp_strip_all_tags( (string) $value, true );
					},
				),
				'post_id'  => array(
					'type'        => 'integer',
					'description' => 'The document the note is on: only users who can read it are returned.',
					'required'    => false,
				),
			)
		);
	}

	/**
	 * Users.
	 *
	 * GET `/notes/users`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 * @throws Data_Exception When the document is not readable.
	 */
	protected function get_items( $request ) {
		global $wpdb;

		$user_id = get_current_user_id();
		$post_id = (int) $request->get_param( 'post_id' );
		$limit   = min( self::MAX_LIMIT, max( 1, (int) $request->get_param( 'limit' ) ) );
		$search  = (string) $request->get_param( 'search' );

		if ( $post_id && ! Capabilities::can_read_post( $user_id, $post_id ) ) {
			throw new Data_Exception( 'Sorry, you are not allowed to see this document.', 'rest_forbidden', array( 'status' => 403 ) );
		}

		$transformer  = new User_Transformer();
		$dependencies = $post_id ? array( 'post_id' => $post_id ) : array();
		$found        = array();
		$offset       = 0;
		$batch        = 100;

		while ( $offset < self::MAX_SCANNED ) {
			$query = User::query()
				->order_by( $request->get_param( 'order_by' ), $request->get_param( 'order' ) )
				->order_by( 'ID', 'asc' )
				->limit( $batch )
				->offset( $offset );

			if ( '' !== $search ) {
				$like = '%' . $wpdb->esc_like( $search ) . '%';
				$query->where(
					static function ( Query_Builder $q ) use ( $like ) {
						$q->where( 'user_nicename', 'LIKE', $like )->or_where( 'display_name', 'LIKE', $like );
					}
				);
			}

			$users = $query->get();

			// One query for the capabilities and meta of the whole batch.
			cache_users( wp_list_pluck( $users, 'ID' ) );

			foreach ( $users as $user ) {
				if ( ! Capabilities::can_read_notes( $user->ID ) ) {
					continue;
				}
				if ( $post_id && ! Capabilities::can_read_post( $user->ID, $post_id ) ) {
					continue;
				}

				$found[] = $transformer->transform( $user, $dependencies );

				if ( count( $found ) >= $limit ) {
					break 2;
				}
			}

			if ( count( $users ) < $batch ) {
				break;
			}

			$offset += $batch;
		}

		return array(
			'data' => $found,
			'meta' => array(),
		);
	}

	/**
	 * Whoever may write notes may look users up to mention.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function get_permission_callback( $request ) {
		return current_user_can( Capabilities::CREATE_NOTES );
	}
}
