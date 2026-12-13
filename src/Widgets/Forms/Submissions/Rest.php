<?php
/**
 * REST routes for form submissions.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Submissions;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets other tools read and manage the stored submissions:
 *
 * GET    openbuilder/v1/submissions          list (status, search, form, after, before, page, per_page)
 * GET    openbuilder/v1/submissions/forms    the forms that have submissions
 * GET    openbuilder/v1/submissions/<id>     one submission with its values and action log
 * POST   openbuilder/v1/submissions/<id>     change status (new, trash) or is_read
 * DELETE openbuilder/v1/submissions/<id>     move to the trash, or delete for good with force=true
 *
 * Only users who may open the submissions screen may use them.
 */
class Rest {

	const NAMESPACE_V1 = 'openbuilder/v1';
	const MAX_PER_PAGE = 100;

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers the routes.
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/submissions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'status'   => array(
						'type'    => 'string',
						'enum'    => array( 'all', 'trash' ),
						'default' => 'all',
					),
					'search'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'form'     => array(
						'type'    => 'string',
						'default' => '',
						'pattern' => '^(\d+:[A-Za-z0-9_-]+)?$',
					),
					'after'    => array(
						'type'              => 'string',
						'default'           => '',
						'validate_callback' => array( $this, 'is_date_or_empty' ),
					),
					'before'   => array(
						'type'              => 'string',
						'default'           => '',
						'validate_callback' => array( $this, 'is_date_or_empty' ),
					),
					'page'     => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'default' => 20,
						'minimum' => 1,
						'maximum' => self::MAX_PER_PAGE,
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/submissions/forms',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_forms' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/submissions/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'status'  => array(
							'type' => 'string',
							'enum' => array( Query::STATUS_NEW, Query::STATUS_TRASH ),
						),
						'is_read' => array(
							'type' => 'boolean',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'force' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				),
			)
		);
	}

	/**
	 * Same right as the submissions screen.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( Admin_Page::CAPABILITY );
	}

	/**
	 * Accepts an empty value or a Y-m-d date.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_date_or_empty( $value ) {
		return '' === $value || Query::is_date( $value );
	}

	/**
	 * A page of submissions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_items( WP_REST_Request $request ) {
		$per_page = min( self::MAX_PER_PAGE, max( 1, (int) $request['per_page'] ) );
		$result   = array(
			'rows'  => array(),
			'total' => 0,
		);
		if ( Query::tables_exist() ) {
			$result = Query::get_submissions(
				array(
					'status'   => $request['status'],
					'search'   => (string) $request['search'],
					'form'     => (string) $request['form'],
					'after'    => (string) $request['after'],
					'before'   => (string) $request['before'],
					'page'     => (int) $request['page'],
					'per_page' => $per_page,
				)
			);
		}
		$values = Query::get_values( wp_list_pluck( $result['rows'], 'id' ) );
		$items  = array();
		foreach ( $result['rows'] as $row ) {
			$items[] = $this->prepare( $row, isset( $values[ (int) $row['id'] ] ) ? $values[ (int) $row['id'] ] : array() );
		}
		$pages    = (int) ceil( $result['total'] / $per_page );
		$response = rest_ensure_response(
			array(
				'items' => $items,
				'total' => (int) $result['total'],
				'pages' => $pages,
			)
		);
		$response->header( 'X-WP-Total', (int) $result['total'] );
		$response->header( 'X-WP-TotalPages', $pages );
		return $response;
	}

	/**
	 * The forms that have submissions.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_forms() {
		return rest_ensure_response( Query::tables_exist() ? Query::get_forms() : array() );
	}

	/**
	 * One submission.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function get_item( WP_REST_Request $request ) {
		$row = $this->find( (int) $request['id'] );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		$item               = $this->prepare( $row, $row['values'] );
		$item['user_id']    = (int) $row['user_id'];
		$item['user_ip']    = (string) $row['user_ip'];
		$item['user_agent'] = (string) $row['user_agent'];
		$item['log']        = array();
		foreach ( (array) $row['log'] as $entry ) {
			$item['log'][] = array(
				'action'  => (string) $entry['action_name'],
				'label'   => (string) $entry['action_label'],
				'status'  => (string) $entry['status'],
				'message' => (string) $entry['log'],
			);
		}
		return rest_ensure_response( $item );
	}

	/**
	 * Changes the status or the read mark.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update_item( WP_REST_Request $request ) {
		$id  = (int) $request['id'];
		$row = $this->find( $id );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		if ( null !== $request['status'] ) {
			Query::set_trash( $id, Query::STATUS_TRASH === $request['status'] );
		}
		if ( null !== $request['is_read'] ) {
			Query::mark_read( $id, (bool) $request['is_read'] );
		}
		return $this->get_item( $request );
	}

	/**
	 * Moves a submission to the trash, or deletes it for good.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete_item( WP_REST_Request $request ) {
		$id  = (int) $request['id'];
		$row = $this->find( $id );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		if ( $request['force'] ) {
			Query::delete_submission( $id );
			return rest_ensure_response(
				array(
					'deleted' => true,
					'id'      => $id,
				)
			);
		}
		Query::set_trash( $id, true );
		return $this->get_item( $request );
	}

	/**
	 * Loads a submission or answers 404.
	 *
	 * @param int $id Submission ID.
	 * @return array|WP_Error
	 */
	private function find( $id ) {
		$row = Query::tables_exist() ? Query::get_submission( $id ) : null;
		if ( ! $row ) {
			return new WP_Error( 'openbuilder_submission_not_found', __( 'Submission not found', 'openbuilder' ), array( 'status' => 404 ) );
		}
		return $row;
	}

	/**
	 * The public shape of a submission.
	 *
	 * @param array $row    Table row.
	 * @param array $values Its key and value pairs.
	 * @return array
	 */
	private function prepare( array $row, $values ) {
		$fields = array();
		foreach ( (array) $values as $pair ) {
			$key            = (string) $pair['key'];
			$fields[ $key ] = isset( $fields[ $key ] ) ? $fields[ $key ] . ', ' . $pair['value'] : (string) $pair['value'];
		}
		return array(
			'id'             => (int) $row['id'],
			'form'           => (int) $row['post_id'] . ':' . $row['element_id'],
			'form_name'      => (string) $row['form_name'],
			'status'         => (string) $row['status'],
			'is_read'        => ! empty( $row['is_read'] ),
			'page_title'     => (string) $row['referer_title'],
			'page_url'       => (string) $row['referer'],
			'created_at'     => (string) $row['created_at'],
			'created_at_gmt' => (string) $row['created_at_gmt'],
			'values'         => (object) $fields,
		);
	}
}
