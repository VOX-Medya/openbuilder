<?php
/**
 * REST controller of Notes: `/wp-json/elementor/v1/notes`.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Data;

use Elementor\Data\V2\Base\Controller as Base_Controller;
use Elementor\Data\V2\Base\Exceptions\Data_Exception;
use Elementor\Data\V2\Base\Exceptions\Error_404;
use OpenBuilder\Widgets\Notes\Data\Endpoints\Read_Status_Endpoint;
use OpenBuilder\Widgets\Notes\Data\Endpoints\Summary_Endpoint;
use OpenBuilder\Widgets\Notes\Data\Endpoints\Users_Endpoint;
use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Models\User;
use OpenBuilder\Widgets\Notes\Database\Query\Note_Query_Builder;
use OpenBuilder\Widgets\Notes\Module;
use OpenBuilder\Widgets\Notes\User\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notes API. Same routes, parameters and response shape as the premium add-on's, so the
 * Notes interface works against either.
 *
 * Every route checks the capability through {@see Capabilities::map_meta_cap()}, which looks at
 * the note, its thread and the pages it is on. On top of what the add-on does:
 * - a new note may only be put on a page the user can read;
 * - a reply takes its page, element, position and visibility from its thread, never from the request;
 * - mentions are limited to users who may read the note, so a mention never opens a private note;
 * - only the fields the request names are stored (no `status` of `trash` through a create).
 */
class Controller extends Base_Controller {

	/**
	 * Longest note, in characters.
	 */
	const MAX_CONTENT_LENGTH = 20000;

	/**
	 * Most users one note may mention.
	 */
	const MAX_MENTIONS = 50;

	/**
	 * Hides the author, readers and replies' users behind the public shape.
	 *
	 * @var User_Transformer
	 */
	private $user_transformer;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'notes';
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct();

		$this->user_transformer = new User_Transformer();
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_endpoints() {
		$this->register_endpoint( new Read_Status_Endpoint( $this ) );
		$this->register_endpoint( new Summary_Endpoint( $this ) );
		$this->register_endpoint( new Users_Endpoint( $this ) );

		$this->index_endpoint->register_item_route(
			\WP_REST_Server::READABLE,
			array(
				'id' => array(
					'type'        => 'integer',
					'description' => 'Note ID to find.',
					'required'    => true,
				),
			)
		);

		$this->index_endpoint->register_items_route(
			\WP_REST_Server::CREATABLE,
			array(
				'post_id'             => array(
					'type'              => 'integer',
					'description'       => 'The id of the post where the note was created at (can be template, post, page, etc.).',
					'required'          => true,
					'validate_callback' => array( $this, 'validate_document' ),
				),
				'element_id'          => array(
					'type'              => 'string',
					'description'       => 'Each note must be attached to an elementor element.',
					'required'          => true,
					'sanitize_callback' => static function ( $value ) {
						return trim( (string) $value );
					},
					'validate_callback' => static function ( $value ) {
						return (bool) preg_match( '/^[a-z0-9]{7,9}$/', (string) $value );
					},
				),
				'content'             => array(
					'type'              => 'string',
					'description'       => 'The content of the note.',
					'required'          => true,
					'sanitize_callback' => array( $this, 'sanitize_content' ),
					'validate_callback' => array( $this, 'validate_content' ),
				),
				'position'            => array(
					'type'        => 'object',
					'properties'  => array(
						'x' => array(
							'required' => true,
							'type'     => 'number',
						),
						'y' => array(
							'required' => true,
							'type'     => 'number',
						),
					),
					'required'    => true,
					'description' => 'The position of the note.',
				),
				'mentioned_usernames' => array(
					'type'        => 'array',
					'description' => 'List of user names that have been mentioned in the note\'s content.',
					'default'     => array(),
					'items'       => array(
						'type'              => 'string',
						'sanitize_callback' => static function ( $value ) {
							return wp_strip_all_tags( (string) $value, true );
						},
					),
					'required'    => false,
				),
				'route_post_id'       => array(
					'description'       => 'The ID of the post that\'s associated with the route (doesn\'t always exist, e.g: home page, archive)',
					'required'          => false,
					'validate_callback' => array( $this, 'validate_optional_document' ),
					'sanitize_callback' => static function ( $value ) {
						return $value ? (int) $value : null;
					},
				),
				'route_url'           => array(
					'type'              => 'string',
					'description'       => 'The URL of the route where the note was created at.',
					'required'          => false,
					'validate_callback' => array( Utils::class, 'validate_url_or_relative_url' ),
					'sanitize_callback' => array( Note::class, 'clean_url' ),
				),
				'route_title'         => array(
					'type'              => 'string',
					'description'       => 'The title of the route where the note was created at.',
					'required'          => false,
					'sanitize_callback' => static function ( $value ) {
						return wp_strip_all_tags( (string) $value, true );
					},
				),
				'parent_id'           => array(
					'type'        => 'integer',
					'description' => 'If the new note is a reply to another note, the parent_id should be the thread\'s id.',
					'required'    => false,
					'default'     => 0,
				),
				'is_public'           => array(
					'type'        => 'boolean',
					'description' => 'Should this note be visible for everyone or just for its author.',
					'required'    => false,
				),
				'status'              => array(
					'type'        => 'string',
					'description' => 'Note status can be draft or publish.',
					'required'    => false,
					'enum'        => array(
						Note::STATUS_PUBLISH,
						Note::STATUS_DRAFT,
					),
				),
			)
		);

		$this->index_endpoint->register_item_route(
			\WP_REST_Server::EDITABLE,
			array(
				'id'                  => array(
					'type'        => 'integer',
					'description' => 'The id the note.',
					'required'    => true,
				),
				'content'             => array(
					'type'              => 'string',
					'description'       => 'The content of the note.',
					'required'          => false,
					'sanitize_callback' => array( $this, 'sanitize_content' ),
					'validate_callback' => array( $this, 'validate_content' ),
				),
				'mentioned_usernames' => array(
					'type'        => 'array',
					'description' => 'List of user names that have been mentioned in the note\'s content.',
					'items'       => array(
						'type'              => 'string',
						'sanitize_callback' => static function ( $value ) {
							return wp_strip_all_tags( (string) $value, true );
						},
					),
					'required'    => false,
				),
				'status'              => array(
					'type'        => 'string',
					'description' => 'Note status can be draft or publish.',
					'required'    => false,
					'enum'        => array(
						Note::STATUS_PUBLISH,
						Note::STATUS_DRAFT,
					),
				),
				'is_public'           => array(
					'type'        => 'boolean',
					'description' => 'Should this note be visible for everyone or just for its author.',
					'required'    => false,
				),
				'is_resolved'         => array(
					'type'        => 'boolean',
					'description' => 'Is this note resolved and should be hidden.',
					'required'    => false,
				),
			)
		);

		$this->index_endpoint->register_item_route(
			\WP_REST_Server::DELETABLE,
			array(
				'id'    => array(
					'type'        => 'integer',
					'description' => 'The id of the note.',
					'required'    => true,
				),
				'force' => array(
					'type'        => 'boolean',
					'description' => 'Determine if it should be deleted permanently or change the status to trash.',
					'default'     => false,
					'required'    => false,
				),
			)
		);
	}

	/**
	 * Notes index route params.
	 *
	 * @return array[]
	 */
	public function get_collection_params() {
		return array(
			'route_url'     => array(
				'type'              => 'string',
				'description'       => 'The URL of the route where the note was created at.',
				'required'          => false,
				'validate_callback' => array( Utils::class, 'validate_url_or_relative_url' ),
				'sanitize_callback' => array( Note::class, 'clean_url' ),
			),
			'status'        => array(
				'type'        => 'string',
				'description' => 'The note status (e.g. "publish", "draft").',
				'required'    => false,
				'enum'        => array(
					Note::STATUS_PUBLISH,
					Note::STATUS_DRAFT,
				),
				'default'     => Note::STATUS_PUBLISH,
			),
			'is_resolved'   => array(
				'type'        => 'boolean',
				'description' => 'Whether the note is resolved or not.',
				'required'    => false,
			),
			'parent_id'     => array(
				'type'        => 'integer',
				'description' => 'The note\'s parent id (use 0 for top-level).',
				'required'    => false,
			),
			'post_id'       => array(
				'type'              => 'integer',
				'description'       => 'The ID of the post that the note is attached to.',
				'required'          => false,
				'validate_callback' => array( $this, 'validate_document' ),
			),
			'only_unread'   => array(
				'type'        => 'boolean',
				'description' => 'Show only unread notes (represents an unread thread if one of its replies is unread).',
				'required'    => false,
			),
			'only_relevant' => array(
				'type'        => 'boolean',
				'description' => 'Show only notes that are relevant to the current user.',
				'required'    => false,
			),
			'order_by'      => array(
				'type'        => 'string',
				'description' => 'A column to order the results by.',
				'required'    => false,
				'default'     => 'last_activity_at',
				'enum'        => array(
					'last_activity_at',
					'created_at',
				),
			),
			'order'         => array(
				'type'        => 'string',
				'description' => 'Results order direction.',
				'required'    => false,
				'default'     => 'desc',
				'enum'        => array(
					'asc',
					'desc',
				),
			),
		);
	}

	/**
	 * Whether a value is the ID of an existing document.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function validate_document( $value ) {
		return is_numeric( $value ) && (int) $value > 0 && (bool) \Elementor\Plugin::$instance->documents->get( (int) $value );
	}

	/**
	 * Same, but an empty value is fine.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function validate_optional_document( $value ) {
		return ! $value || $this->validate_document( $value );
	}

	/**
	 * Whether a note has text. Too long a text is cut by the sanitizer.
	 *
	 * @param mixed $value Content as sent.
	 * @return bool
	 */
	public function validate_content( $value ) {
		return is_string( $value ) && '' !== trim( $value ) && '0' !== trim( $value );
	}

	/**
	 * Trims empty lines and spaces from both ends and encodes HTML entities.
	 *
	 * @param mixed $raw_content Content.
	 * @return string
	 */
	public function sanitize_content( $raw_content ) {
		$content = preg_replace( '/(^[\n\s]+|[\n\s]+$)/', '', (string) $raw_content );

		// Cut before encoding, so a long text can never be stored past the limit.
		if ( function_exists( 'mb_substr' ) ) {
			$content = mb_substr( $content, 0, self::MAX_CONTENT_LENGTH );
		} else {
			$content = substr( $content, 0, self::MAX_CONTENT_LENGTH );
		}

		return htmlentities( $content );
	}

	/**
	 * Notes by the filters of the request.
	 *
	 * GET `/notes`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function get_items( $request ) {
		$user_id = get_current_user_id();

		$query = Note::query()
			->with_replies_count()
			->with_unread_replies_count( $user_id )
			->with_is_read( $user_id )
			->with_author()
			->only_visible( $user_id )
			->order_by( $request->get_param( 'order_by' ), $request->get_param( 'order' ) );

		foreach ( $this->get_filters( $request ) as $param => $callback ) {
			if ( $request->has_param( $param ) ) {
				call_user_func( $callback, $query, $request->get_param( $param ) );
			}
		}

		$notes = array();
		foreach ( $query->get() as $note ) {
			// The query is a first cut; the capability check also looks at the pages and the threads.
			if ( current_user_can( Capabilities::READ_NOTES, $note ) ) {
				$notes[] = $this->transform_users( $note );
			}
		}

		return array(
			'data' => $notes,
			'meta' => array(),
		);
	}

	/**
	 * A note with its replies.
	 *
	 * GET `/notes/{id}`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 * @throws Error_404 When there is no such note.
	 */
	public function get_item( $request ) {
		$user_id = get_current_user_id();

		$note = Note::query()
			->where( 'id', '=', (int) $request->get_param( 'id' ) )
			->with_replies(
				static function ( Note_Query_Builder $q ) use ( $user_id ) {
					$q->with_author()->with_is_read( $user_id )->with_readers();
				}
			)
			->with_replies_count()
			->with_unread_replies_count( $user_id )
			->with_is_read( $user_id )
			->with_author()
			->with_readers()
			->with_document()
			->first();

		if ( ! $note ) {
			throw new Error_404();
		}

		// A reply the user may not read (a draft of someone else) is left out.
		$note->replies = array_values(
			array_filter(
				$note->replies,
				static function ( Note $reply ) {
					return current_user_can( Capabilities::READ_NOTES, $reply );
				}
			)
		);

		$note = $this->transform_users( $note );
		$note->attach_user_capabilities( $user_id );

		return array(
			'data' => $note,
			'meta' => array(),
		);
	}

	/**
	 * Replaces the users of a note (author, readers, and of its replies) with their public shape.
	 *
	 * @param Note $note Note.
	 * @return Note
	 */
	protected function transform_users( Note $note ) {
		if ( $note->author instanceof User ) {
			$note->author = $this->user_transformer->transform( $note->author );
		}

		$note->readers = array_map(
			function ( $user ) {
				return $user instanceof User ? $this->user_transformer->transform( $user ) : $user;
			},
			(array) $note->readers
		);

		$note->replies = array_map(
			function ( Note $reply ) {
				return $this->transform_users( $reply );
			},
			(array) $note->replies
		);

		// A mention is only a name tag: no more than the public shape either.
		$note->mentions = array_map(
			function ( $user ) {
				return $user instanceof User ? $this->user_transformer->transform( $user ) : $user;
			},
			(array) $note->mentions
		);

		return $note;
	}

	/**
	 * Creates a note or a reply.
	 *
	 * POST `/notes`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 * @throws Data_Exception When the request is not valid for a reply, or the note cannot be saved.
	 */
	public function create_items( $request ) {
		$parent = $this->get_parent_for_create( $request );
		$now    = gmdate( 'Y-m-d H:i:s' );

		if ( $parent ) {
			// A reply lives where its thread lives and is as private as its thread.
			$values = array(
				'post_id'       => $parent->post_id,
				'element_id'    => $parent->element_id,
				'route_post_id' => $parent->route_post_id,
				'route_url'     => $parent->route_url,
				'route_title'   => $parent->route_title,
				'parent_id'     => $parent->id,
				'is_public'     => $parent->is_public ? 1 : 0,
				'position'      => wp_json_encode( $parent->position ),
			);
		} else {
			$values = array(
				'post_id'       => (int) $request->get_param( 'post_id' ),
				'element_id'    => $request->get_param( 'element_id' ),
				'route_post_id' => $request->get_param( 'route_post_id' ),
				'route_url'     => $request->get_param( 'route_url' ),
				'route_title'   => $request->get_param( 'route_title' ),
				'parent_id'     => 0,
				'position'      => wp_json_encode( $this->clean_position( $request->get_param( 'position' ) ) ),
			);

			if ( $request->has_param( 'is_public' ) ) {
				$values['is_public'] = $request->get_param( 'is_public' ) ? 1 : 0;
			}
		}

		if ( $request->has_param( 'status' ) ) {
			$values['status'] = $request->get_param( 'status' );
		}

		$values = array_merge(
			$values,
			array(
				'content'          => $request->get_param( 'content' ),
				'author_id'        => get_current_user_id(),
				'created_at'       => $now,
				'updated_at'       => $now,
				'last_activity_at' => $now,
			)
		);

		// Columns without a value keep the table's default.
		$values = array_filter(
			$values,
			static function ( $value ) {
				return null !== $value;
			}
		);

		$id = Note::query()->insert( $values );

		$note = $id ? Note::query()->with_author()->find( $id ) : null;
		if ( ! $note ) {
			throw new Data_Exception( 'The note could not be saved.', 'rest_cannot_create', array( 'status' => 500 ) );
		}

		$mentioned = $note->sync_mentions(
			$this->filter_mentionable( $request->get_param( 'mentioned_usernames' ), $note ),
			'user_nicename'
		);

		// The author has read it.
		$note->add_readers( array( get_current_user_id() ) );

		// A reply is activity of its thread.
		if ( $note->is_reply() ) {
			Note::query()
				->where( 'id', '=', $note->parent_id )
				->update( array( 'last_activity_at' => $now ) );
		}

		$this->on_note_created( $note, $mentioned );

		$note = $this->transform_users( $note );
		$note->attach_user_capabilities( get_current_user_id(), false );

		return array(
			'data' => $note,
			'meta' => array(),
		);
	}

	/**
	 * Updates a note: text, mentions, status, visibility, resolution.
	 *
	 * PATCH `/notes/{id}`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function update_item( $request ) {
		$current = $this->validate_update_items( $request );
		$now     = gmdate( 'Y-m-d H:i:s' );
		$values  = array();

		foreach ( array( 'content', 'status' ) as $field ) {
			if ( $request->has_param( $field ) ) {
				$values[ $field ] = $request->get_param( $field );
			}
		}
		foreach ( array( 'is_public', 'is_resolved' ) as $field ) {
			if ( $request->has_param( $field ) ) {
				$values[ $field ] = $request->get_param( $field ) ? 1 : 0;
			}
		}

		$values['updated_at'] = $now;
		if ( $request->has_param( 'is_resolved' ) ) {
			$values['last_activity_at'] = $now;
		}

		Note::query()->where( 'id', '=', $current->id )->update( $values );

		// Replies are as public as their thread: keep them in step when the thread changes.
		if ( array_key_exists( 'is_public', $values ) ) {
			Note::query()->where( 'parent_id', '=', $current->id )->update( array( 'is_public' => $values['is_public'] ) );
		}

		$note = Note::query()->with_author()->find( $current->id );

		$mentioned = null;
		if ( $request->has_param( 'mentioned_usernames' ) ) {
			$mentioned = $note->sync_mentions(
				$this->filter_mentionable( $request->get_param( 'mentioned_usernames' ), $note ),
				'user_nicename'
			);
		}

		$this->on_note_updated( $note, $mentioned, (bool) $request->get_param( 'is_resolved' ) );

		$note = $this->transform_users( $note );
		$note->attach_user_capabilities( get_current_user_id(), false );

		return array(
			'data' => $note,
			'meta' => array(),
		);
	}

	/**
	 * Moves a note to the trash, or removes it for good.
	 *
	 * DELETE `/notes/{id}`
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 * @throws Error_404 When there is no such note.
	 */
	public function delete_item( $request ) {
		$note = Note::query()->find( (int) $request->get_param( 'id' ) );

		if ( ! $note ) {
			throw new Error_404();
		}

		$query = Note::query()->where( 'id', '=', $note->id );

		if ( $request->get_param( 'force' ) ) {
			$query->delete( true );
		} else {
			$query->trash();
			// The replies of a trashed thread go with it.
			Note::query()->where( 'parent_id', '=', $note->id )->trash();
		}

		return new \WP_REST_Response( array(), 200 );
	}

	/**
	 * Capability for each method. Create is checked against the thread when it is a reply,
	 * and against the pages of the new note when it is a thread.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool
	 */
	public function get_permission_callback( $request ) {
		$method = $request->get_method();
		$id     = $request->get_param( 'id' );

		// Routes with an `id` need a real one.
		if ( null !== $id && (int) $id < 1 ) {
			return false;
		}
		$id = null === $id ? null : (int) $id;

		switch ( $method ) {
			case 'GET':
				return current_user_can( Capabilities::READ_NOTES, $id );

			case 'POST':
				// The item route answers POST too (WP_REST_Server::EDITABLE): that is an update.
				if ( null !== $id ) {
					return current_user_can( Capabilities::EDIT_NOTES, $id );
				}

				$parent_id = (int) $request->get_param( 'parent_id' );

				if ( $parent_id ) {
					// Whoever may read the thread may reply to it.
					return current_user_can( Capabilities::CREATE_NOTES, $parent_id );
				}

				if ( ! current_user_can( Capabilities::CREATE_NOTES ) ) {
					return false;
				}

				// A thread goes on pages the user can read.
				foreach ( array( 'post_id', 'route_post_id' ) as $param ) {
					$post_id = (int) $request->get_param( $param );
					if ( $post_id && ! Capabilities::can_read_post( get_current_user_id(), $post_id ) ) {
						return false;
					}
				}

				return true;

			case 'PUT':
			case 'PATCH':
				return current_user_can( Capabilities::EDIT_NOTES, $id );

			case 'DELETE':
				return current_user_can( Capabilities::DELETE_NOTES, $id );
		}

		return false;
	}

	/**
	 * Hides from a notes query what the capability rules hide: drafts of other users and the
	 * replies of a thread the user may not read. Rows the premium add-on made can need it,
	 * as it gives every reply `is_public = 1`, also in a private thread.
	 *
	 * @param Note_Query_Builder $query   Query on the notes table.
	 * @param int                $user_id User ID.
	 * @return Note_Query_Builder
	 */
	public function only_readable_threads( $query, $user_id ) {
		$user_id = (int) $user_id;

		// Whoever may read private notes may read these too, as the capability rules say.
		if ( $user_id && user_can( $user_id, Capabilities::READ_OTHERS_PRIVATE_NOTES ) ) {
			return $query;
		}

		$notes = Module::TABLE_NOTES;

		return $query
			->where(
				static function ( $q ) use ( $user_id ) {
					$q->where( 'status', '!=', Note::STATUS_DRAFT )->or_where( 'author_id', '=', $user_id );
				}
			)
			->where(
				static function ( $q ) use ( $user_id, $notes ) {
					$q->where( 'parent_id', '=', 0 )->or_where_exists(
						static function ( $thread ) use ( $user_id, $notes ) {
							$thread->select_raw( '1' )
								->from( $notes, 'e_notes_thread' )
								->where_column( 'e_notes_thread.id', '=', $notes . '.parent_id' )
								->where(
									static function ( $t ) use ( $user_id ) {
										$t->where( 'e_notes_thread.author_id', '=', $user_id )
											->or_where(
												static function ( $public ) {
													$public->where( 'e_notes_thread.is_public', '=', 1 )->where( 'e_notes_thread.status', '!=', Note::STATUS_DRAFT );
												}
											);
									}
								);
						}
					);
				}
			);
	}

	/**
	 * Filters of the notes list and of the summary, by request parameter.
	 *
	 * @param \WP_REST_Request|null $request Request, to tell which parameters were really sent.
	 * @return callable[]
	 */
	public function get_filters( $request = null ) {
		$filters = array(
			'route_url'     => static function ( $q, $url ) {
				$q->where( 'route_url', '=', $url );
			},
			'is_resolved'   => static function ( $q, $is_resolved ) {
				$q->where( 'is_resolved', '=', $is_resolved ? 1 : 0 );
			},
			'parent_id'     => static function ( $q, $parent_id ) {
				$q->where( 'parent_id', '=', (int) $parent_id );
			},
			'post_id'       => static function ( $q, $post_id ) {
				$q->where( 'post_id', '=', (int) $post_id );
			},
			'only_unread'   => static function ( $q, $value ) {
				if ( $value ) {
					$q->only_unread( get_current_user_id() );
				}
			},
			'only_relevant' => static function ( $q, $value ) {
				if ( $value ) {
					$q->only_relevant( get_current_user_id() );
				}
			},
		);

		// The status has a default, so it filters only when it was sent.
		if ( $request && array_key_exists( 'status', $request->get_query_params() ) ) {
			$filters['status'] = static function ( $q, $status ) {
				$q->where( 'status', '=', $status );
			};
		}

		return $filters;
	}

	/**
	 * Checks a create request and returns the thread it replies to.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return Note|null The thread, or null for a new thread.
	 * @throws Data_Exception When the request cannot be a reply.
	 * @throws Error_404 When the thread does not exist.
	 */
	private function get_parent_for_create( $request ) {
		$parent_id = (int) $request->get_param( 'parent_id' );

		if ( ! $parent_id ) {
			return null;
		}

		$parent = Note::query()->find( $parent_id );

		if ( ! $parent ) {
			throw new Error_404();
		}

		if ( $parent->is_reply() ) {
			throw new Data_Exception( 'Cannot create reply on reply.', 'rest_invalid_param', array( 'status' => 400 ) );
		}

		if ( $request->has_param( 'is_public' ) ) {
			throw new Data_Exception( "Cannot update 'is_public' on reply.", 'rest_invalid_param', array( 'status' => 400 ) );
		}

		return $parent;
	}

	/**
	 * Checks an update request and returns the note.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return Note
	 * @throws Data_Exception When the request is not valid for this note.
	 * @throws Error_404 When there is no such note.
	 */
	private function validate_update_items( $request ) {
		$note = Note::query()->find( (int) $request->get_param( 'id' ) );

		if ( ! $note ) {
			throw new Error_404();
		}

		if ( $note->is_reply() && ( $request->has_param( 'is_resolved' ) || $request->has_param( 'is_public' ) ) ) {
			throw new Data_Exception( "Cannot update 'is_resolved' or 'is_public' on reply.", 'rest_invalid_param', array( 'status' => 400 ) );
		}

		// No change means no new notification either.
		if ( $request->has_param( 'is_resolved' ) && (bool) $note->is_resolved === (bool) $request->get_param( 'is_resolved' ) ) {
			throw new Data_Exception( "'is_resolved' is already set to that value.", 'rest_invalid_param', array( 'status' => 400 ) );
		}

		return $note;
	}

	/**
	 * Keeps only the user names that may be mentioned in a note: users who can read
	 * the note (so a mention never opens a private note, a page or the feature to them).
	 *
	 * @param mixed $usernames User slugs from the request.
	 * @param Note  $note      The note.
	 * @return string[]
	 */
	protected function filter_mentionable( $usernames, Note $note ) {
		$allowed = array();

		if ( ! is_array( $usernames ) ) {
			return $allowed;
		}

		$thread            = $note->is_reply() ? Note::query()->find( $note->parent_id ) : $note;
		$is_private_thread = ! $thread || ! $thread->is_public || Note::STATUS_DRAFT === $thread->status;
		$is_draft          = Note::STATUS_DRAFT === $note->status;

		foreach ( array_slice( array_unique( array_filter( array_map( 'strval', $usernames ) ) ), 0, self::MAX_MENTIONS ) as $slug ) {
			$user = get_user_by( 'slug', $slug );

			if ( ! $user || ! user_can( $user, Capabilities::READ_NOTES ) ) {
				continue;
			}

			$may_read_private = user_can( $user, Capabilities::READ_OTHERS_PRIVATE_NOTES );

			if ( $is_private_thread && ! $may_read_private && ( ! $thread || (int) $thread->author_id !== (int) $user->ID ) ) {
				continue;
			}

			if ( $is_draft && ! $may_read_private && (int) $note->author_id !== (int) $user->ID ) {
				continue;
			}

			foreach ( array_unique( array_filter( array( (int) $note->post_id, (int) $note->route_post_id ) ) ) as $post_id ) {
				if ( ! Capabilities::can_read_post( $user->ID, $post_id ) ) {
					continue 2;
				}
			}

			$allowed[] = $user->user_nicename;
		}

		return $allowed;
	}

	/**
	 * Only numbers x and y, as numbers.
	 *
	 * @param mixed $position Position from the request.
	 * @return array{x: float, y: float}
	 */
	private function clean_position( $position ) {
		$position = (array) $position;

		return array(
			'x' => isset( $position['x'] ) ? (float) $position['x'] : 0.0,
			'y' => isset( $position['y'] ) ? (float) $position['y'] : 0.0,
		);
	}

	/**
	 * A note was created. Notifications listen here.
	 *
	 * @param Note   $note      The note.
	 * @param User[] $mentioned Users mentioned for the first time.
	 */
	protected function on_note_created( Note $note, array $mentioned ) {
		/**
		 * Fires after a note or a reply was created.
		 *
		 * @param Note   $note      The note.
		 * @param User[] $mentioned Users mentioned.
		 * @param User   $actor     Who made it.
		 */
		do_action( 'openbuilder/notes/created', $note, $mentioned, User::from_wp_user( wp_get_current_user() ) );
	}

	/**
	 * A note was changed. Notifications listen here.
	 *
	 * @param Note        $note      The note.
	 * @param User[]|null $mentioned Users newly mentioned, or null when the mentions were not sent.
	 * @param bool        $resolved  Whether the thread was just resolved.
	 */
	protected function on_note_updated( Note $note, $mentioned, $resolved ) {
		/**
		 * Fires after a note was updated.
		 *
		 * @param Note        $note      The note.
		 * @param User[]|null $mentioned Users newly mentioned.
		 * @param bool        $resolved  Whether it was just resolved.
		 * @param User        $actor     Who changed it.
		 */
		do_action( 'openbuilder/notes/updated', $note, $mentioned, $resolved, User::from_wp_user( wp_get_current_user() ) );
	}
}
