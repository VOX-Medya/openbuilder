<?php
/**
 * Note queries.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Query;

use OpenBuilder\Widgets\Notes\Database\Models\Document;
use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Models\User;
use OpenBuilder\Widgets\Notes\Database\Note_Capabilities;
use OpenBuilder\Widgets\Notes\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query builder of the notes table. Trashed notes stay out unless asked for.
 *
 * @method Note|null first()
 * @method Note|null find( $id, $field = 'id' )
 */
class Note_Query_Builder extends Model_Query_Builder {

	/**
	 * Whether trashed notes are included.
	 *
	 * @var bool
	 */
	private $with_trashed = false;

	/**
	 * Callbacks that add related data to the models after the query ran.
	 *
	 * @var callable[]
	 */
	private $eager_loaders = array();

	/**
	 * Constructor.
	 *
	 * @param \wpdb|null $connection Connection.
	 */
	public function __construct( ?\wpdb $connection = null ) {
		parent::__construct( Note::class, $connection );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function scoped_wheres() {
		$wheres = $this->wheres;

		if ( ! $this->with_trashed ) {
			$wheres[] = array( 'AND', $this->wrap( 'status' ) . ' != %s', array( Note::STATUS_TRASH ) );
		}

		return $wheres;
	}

	/**
	 * Includes trashed notes.
	 *
	 * @return $this
	 */
	public function with_trashed() {
		$this->with_trashed = true;
		return $this;
	}

	/**
	 * Runs the query and loads what was asked for.
	 *
	 * @return array
	 */
	public function get() {
		$items = parent::get();

		if ( ! $this->return_as_model || ! $items ) {
			return $items;
		}

		foreach ( $this->eager_loaders as $loader ) {
			$items = call_user_func( $loader, $items );
		}

		return $items;
	}

	/**
	 * Adds a related-data loader.
	 *
	 * @param callable $resolver Gets the notes and returns them.
	 * @return $this
	 */
	protected function add_with( callable $resolver ) {
		$this->eager_loaders[] = $resolver;
		return $this;
	}

	/**
	 * Loads the replies of each note.
	 *
	 * @param callable|null $callback Gets the replies' Note_Query_Builder, to add conditions or relations.
	 * @return $this
	 */
	public function with_replies( ?callable $callback = null ) {
		$db = $this->db;

		return $this->add_with(
			static function ( array $notes ) use ( $callback, $db ) {
				$query = Note::query( $db )->where_in( 'parent_id', wp_list_pluck( $notes, 'id' ) );

				if ( $callback ) {
					call_user_func( $callback, $query );
				}

				$grouped = array();
				foreach ( $query->get() as $reply ) {
					$grouped[ $reply->parent_id ][] = $reply;
				}

				foreach ( $notes as $note ) {
					$note->replies = isset( $grouped[ $note->id ] ) ? $grouped[ $note->id ] : array();
				}

				return $notes;
			}
		);
	}

	/**
	 * Adds the number of replies of each note. Trashed replies are not counted.
	 *
	 * @return $this
	 */
	public function with_replies_count() {
		return $this->add_sub_select(
			static function ( Query_Builder $q ) {
				$q->from( Module::TABLE_NOTES, 'replies' )
					->select( array( 'replies.id' ), Query_Builder::COLUMN_COUNT )
					->where_column( 'replies.parent_id', '=', Module::TABLE_NOTES . '.id' )
					->where( 'replies.status', '!=', Note::STATUS_TRASH );
			},
			'replies_count'
		);
	}

	/**
	 * Loads the users who read each note.
	 *
	 * @return $this
	 */
	public function with_readers() {
		$db = $this->db;

		return $this->add_with(
			static function ( array $notes ) use ( $db ) {
				$pivot = ( new Query_Builder( $db ) )
					->from( Module::TABLE_NOTES_USERS_RELATIONS )
					->select( array( 'note_id', 'user_id' ) )
					->where( 'type', '=', Note::USER_RELATION_READ )
					->where_in( 'note_id', wp_list_pluck( $notes, 'id' ) )
					->get();

				$user_ids = array_unique( array_map( 'intval', wp_list_pluck( $pivot, 'user_id' ) ) );

				if ( ! $user_ids ) {
					return $notes;
				}

				$readers = array();
				foreach ( User::query( $db )->where_in( 'ID', $user_ids )->get() as $user ) {
					$readers[ $user->ID ] = $user;
				}

				$by_note = array();
				foreach ( $pivot as $row ) {
					// A relation of a deleted user is skipped.
					if ( isset( $readers[ (int) $row['user_id'] ] ) ) {
						$by_note[ (int) $row['note_id'] ][ (int) $row['user_id'] ] = $readers[ (int) $row['user_id'] ];
					}
				}

				foreach ( $notes as $note ) {
					$note->readers = isset( $by_note[ $note->id ] ) ? array_values( $by_note[ $note->id ] ) : array();
				}

				return $notes;
			}
		);
	}

	/**
	 * Loads the author of each note.
	 *
	 * @return $this
	 */
	public function with_author() {
		$db = $this->db;

		return $this->add_with(
			static function ( array $notes ) use ( $db ) {
				$ids = array_values( array_unique( array_filter( array_map( 'intval', wp_list_pluck( $notes, 'author_id' ) ) ) ) );

				$authors = array();
				foreach ( User::query( $db )->where_in( 'ID', $ids )->get() as $user ) {
					$authors[ $user->ID ] = $user;
				}

				foreach ( $notes as $note ) {
					$note->author = isset( $authors[ $note->author_id ] ) ? $authors[ $note->author_id ] : null;
				}

				return $notes;
			}
		);
	}

	/**
	 * Loads the document each note belongs to.
	 *
	 * @return $this
	 */
	public function with_document() {
		$db = $this->db;

		return $this->add_with(
			static function ( array $notes ) use ( $db ) {
				$ids = array_values( array_unique( array_filter( array_map( 'intval', wp_list_pluck( $notes, 'post_id' ) ) ) ) );

				$documents = array();
				foreach ( Document::query( $db )->where_in( 'ID', $ids )->get() as $document ) {
					$documents[ $document->ID ] = $document;
				}

				foreach ( $notes as $note ) {
					$note->document = isset( $documents[ $note->post_id ] ) ? $documents[ $note->post_id ] : null;
				}

				return $notes;
			}
		);
	}

	/**
	 * Adds whether a user has read each note.
	 *
	 * @param int $user_id User ID.
	 * @return $this
	 */
	public function with_is_read( $user_id ) {
		if ( $this->is_column_selected( 'is_read' ) ) {
			return $this;
		}

		return $this->add_sub_select(
			static function ( Query_Builder $q ) use ( $user_id ) {
				$q->from( Module::TABLE_NOTES_USERS_RELATIONS, 'users_relations' )
					->select( array( 'users_relations.id' ), Query_Builder::COLUMN_COUNT )
					->where( 'type', '=', Note::USER_RELATION_READ )
					->where_column( Module::TABLE_NOTES . '.id', '=', 'users_relations.note_id' )
					->where( 'user_id', '=', (int) $user_id );
			},
			'is_read'
		);
	}

	/**
	 * Keeps out private notes the user may not read. Without a user the query matches only public notes.
	 *
	 * @param int $user_id User ID.
	 * @return $this
	 */
	public function only_visible( $user_id ) {
		if ( $user_id && user_can( $user_id, Note_Capabilities::READ_OTHERS_PRIVATE_NOTES ) ) {
			return $this;
		}

		return $this->where(
			static function ( Query_Builder $q ) use ( $user_id ) {
				$q->where( 'is_public', '=', 1 );
				if ( $user_id ) {
					$q->or_where( 'author_id', '=', (int) $user_id );
				}
			}
		);
	}

	/**
	 * Keeps only notes whose page and document the user may see.
	 *
	 * @param int $user_id User ID.
	 * @return $this
	 */
	public function only_visible_posts( $user_id ) {
		$can_read_unpublished = array();
		$can_read_private     = array();

		foreach ( get_post_types() as $post_type ) {
			$object = get_post_type_object( $post_type );

			if ( ! $object ) {
				continue;
			}
			if ( user_can( $user_id, $object->cap->edit_posts ) ) {
				$can_read_unpublished[] = $post_type;
			}
			if ( user_can( $user_id, $object->cap->read_private_posts ) ) {
				$can_read_private[] = $post_type;
			}
		}

		foreach ( array( 'route_post_id', 'post_id' ) as $column ) {
			$alias = "posts_{$column}_visible";

			$this->left_join( 'posts', $alias, $alias . '.ID', '=', $column )
				->where(
					static function ( Query_Builder $query ) use ( $can_read_unpublished, $alias ) {
						// No post, or published, or a type the user may edit.
						$query->where_null( "{$alias}.ID" )
							->or_where( "{$alias}.post_status", '=', 'publish' )
							->or_where_in( "{$alias}.post_type", $can_read_unpublished );
					}
				)
				->where(
					static function ( Query_Builder $query ) use ( $user_id, $can_read_private, $alias ) {
						// No post, or not private, or the user's own, or a type whose private posts the user may read.
						$query->where_null( "{$alias}.ID" )
							->or_where( "{$alias}.post_status", '!=', 'private' )
							->or_where( "{$alias}.post_author", '=', (int) $user_id )
							->or_where_in( "{$alias}.post_type", $can_read_private );
					}
				);
		}

		return $this;
	}

	/**
	 * Keeps the notes that matter to a user: their own threads, threads they replied to,
	 * and threads where they or a reply of the thread mentions them.
	 *
	 * @param int $user_id User ID.
	 * @return $this
	 */
	public function only_relevant( $user_id ) {
		$user_id = (int) $user_id;
		$notes   = Module::TABLE_NOTES;

		$replied = static function ( Query_Builder $q ) use ( $user_id, $notes ) {
			$q->select_raw( '1' )
				->from( $notes, 'e_notes_relevant_replies' )
				->where_column( 'e_notes_relevant_replies.parent_id', '=', $notes . '.id' )
				->where( 'e_notes_relevant_replies.author_id', '=', $user_id )
				->where( 'e_notes_relevant_replies.status', '!=', Note::STATUS_TRASH );
		};

		$mentioned = static function ( Query_Builder $q ) use ( $user_id, $notes ) {
			$q->select_raw( '1' )
				->from( Module::TABLE_NOTES_USERS_RELATIONS, 'e_notes_relevant_relation' )
				->where_column( 'e_notes_relevant_relation.note_id', '=', $notes . '.id' )
				->where( 'e_notes_relevant_relation.user_id', '=', $user_id )
				->where( 'e_notes_relevant_relation.type', '=', Note::USER_RELATION_MENTION );
		};

		$mentioned_in_reply = static function ( Query_Builder $q ) use ( $user_id, $notes ) {
			$q->select_raw( '1' )
				->from( Module::TABLE_NOTES_USERS_RELATIONS, 'e_notes_relevant_relation_replies' )
				->where( 'e_notes_relevant_relation_replies.user_id', '=', $user_id )
				->where( 'e_notes_relevant_relation_replies.type', '=', Note::USER_RELATION_MENTION )
				->where_exists(
					static function ( Query_Builder $r ) use ( $notes ) {
						$r->select_raw( '1' )
							->from( $notes, 'e_notes_relevant_replies_ids' )
							->where_column( 'e_notes_relevant_replies_ids.id', '=', 'e_notes_relevant_relation_replies.note_id' )
							->where_column( 'e_notes_relevant_replies_ids.parent_id', '=', $notes . '.id' )
							->where( 'e_notes_relevant_replies_ids.status', '!=', Note::STATUS_TRASH );
					}
				);
		};

		return $this->where(
			static function ( Query_Builder $q ) use ( $user_id, $replied, $mentioned, $mentioned_in_reply ) {
				$q->where( 'author_id', '=', $user_id )
					->or_where_exists( $replied )
					->or_where_exists( $mentioned )
					->or_where_exists( $mentioned_in_reply );
			}
		);
	}

	/**
	 * Keeps notes the user has not read, or whose replies the user has not read.
	 *
	 * @param int $user_id User ID.
	 * @return $this
	 */
	public function only_unread( $user_id ) {
		return $this->with_unread_replies_count( $user_id )
			->with_is_read( $user_id )
			->having_raw( '`unread_replies_count` > 0 OR `is_read` = 0' );
	}

	/**
	 * Keeps threads.
	 *
	 * @return $this
	 */
	public function only_threads() {
		return $this->where( 'parent_id', '=', 0 );
	}

	/**
	 * Keeps replies.
	 *
	 * @return $this
	 */
	public function only_replies() {
		return $this->where( 'parent_id', '!=', 0 );
	}

	/**
	 * Keeps trashed notes.
	 *
	 * @return $this
	 */
	public function only_trashed() {
		return $this->with_trashed()->where( 'status', '=', Note::STATUS_TRASH );
	}

	/**
	 * Adds the number of replies a user has not read.
	 *
	 * @param int $user_id User ID.
	 * @return $this
	 */
	public function with_unread_replies_count( $user_id ) {
		if ( $this->is_column_selected( 'unread_replies_count' ) ) {
			return $this;
		}

		return $this->add_sub_select(
			static function ( Query_Builder $q ) use ( $user_id ) {
				$q->from( Module::TABLE_NOTES, 'e_replies_count' )
					->select( array( 'e_replies_count.id' ), Query_Builder::COLUMN_COUNT )
					->left_join(
						Module::TABLE_NOTES_USERS_RELATIONS,
						'e_replies_count_user_relations',
						'e_replies_count_user_relations.note_id',
						'=',
						'e_replies_count.id',
						array(
							'type'    => Note::USER_RELATION_READ,
							'user_id' => (int) $user_id,
						)
					)
					->where_column( 'e_replies_count.parent_id', '=', Module::TABLE_NOTES . '.id' )
					->where( 'e_replies_count.status', '!=', Note::STATUS_TRASH )
					->where_null( 'e_replies_count_user_relations.id' );
			},
			'unread_replies_count'
		);
	}

	/**
	 * Deletes notes. With related entities it also deletes their replies and every
	 * user relation, which is what removing a thread means; without, only the rows selected.
	 *
	 * @param bool $include_related_entities Delete replies and relations too.
	 * @return int|false Rows deleted from the notes table.
	 */
	public function delete( $include_related_entities = false ) {
		if ( ! $include_related_entities ) {
			return parent::delete();
		}

		$db = $this->db;

		// IDs of the selected notes, trashed ones included.
		$selected = clone $this;
		$ids      = array_map(
			'intval',
			$selected->select( array( 'id' ) )->with_trashed()->disable_model_initiation()->pluck( 'id' )
		);

		if ( ! $ids ) {
			return 0;
		}

		$replies = Note::query( $db )->with_trashed()->where_in( 'parent_id', $ids )->select( array( 'id' ) )->disable_model_initiation()->pluck( 'id' );
		$all     = array_values( array_unique( array_merge( $ids, array_map( 'intval', $replies ) ) ) );

		( new Query_Builder( $db ) )
			->from( Module::TABLE_NOTES_USERS_RELATIONS )
			->where_in( 'note_id', $all )
			->delete();

		return Note::query( $db )->with_trashed()->where_in( 'id', $all )->delete();
	}

	/**
	 * Moves the selected notes to the trash.
	 *
	 * @return int|false Rows changed.
	 */
	public function trash() {
		return $this->update(
			array(
				'status'     => Note::STATUS_TRASH,
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
	}

	/**
	 * Restores the selected trashed notes.
	 *
	 * @return int|false Rows changed.
	 */
	public function restore() {
		return $this->with_trashed()
			->where( 'status', '=', Note::STATUS_TRASH )
			->update(
				array(
					'status'     => Note::STATUS_PUBLISH,
					'updated_at' => gmdate( 'Y-m-d H:i:s' ),
				)
			);
	}
}
