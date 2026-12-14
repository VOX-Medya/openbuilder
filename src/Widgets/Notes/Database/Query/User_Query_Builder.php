<?php
/**
 * User queries for Notes.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Query;

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Models\User;
use OpenBuilder\Widgets\Notes\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query builder of the users table.
 *
 * @method User|null first()
 * @method User|null find( $id, $field = 'ID' )
 */
class User_Query_Builder extends Model_Query_Builder {

	/**
	 * Constructor.
	 *
	 * @param \wpdb|null $connection Connection.
	 */
	public function __construct( ?\wpdb $connection = null ) {
		parent::__construct( User::class, $connection );
	}

	/**
	 * Only the users who took part in the note's thread: the ones mentioned in it or in a
	 * reply, and the authors of the thread and of its replies.
	 *
	 * @param Note $note Note, a thread or a reply.
	 * @return $this
	 */
	public function only_relevant_to_note( Note $note ) {
		$notes_query = Note::query( $this->db )->select( array( 'id', 'author_id' ) );

		$notes_query->where(
			static function ( $q ) use ( $note ) {
				$q->where( 'id', '=', (int) $note->id );

				if ( $note->is_thread() ) {
					$q->or_where( 'parent_id', '=', (int) $note->id );
				} else {
					$q->or_where( 'parent_id', '=', (int) $note->parent_id )
						->or_where( 'id', '=', (int) $note->parent_id );
				}
			}
		);

		$notes      = $notes_query->disable_model_initiation()->get();
		$note_ids   = array_map( 'intval', wp_list_pluck( $notes, 'id' ) );
		$author_ids = array_filter( array_map( 'intval', wp_list_pluck( $notes, 'author_id' ) ) );

		return $this->where(
			static function ( $q ) use ( $note_ids, $author_ids ) {
				$q->where_exists(
					static function ( $sub ) use ( $note_ids ) {
						$sub->from( Module::TABLE_NOTES_USERS_RELATIONS, 'relations' )
							->select_raw( '1' )
							->where_in( 'relations.note_id', $note_ids )
							->where_column( 'relations.user_id', '=', 'users.ID' )
							->where( 'relations.type', '=', Note::USER_RELATION_MENTION );
					}
				)->or_where_in( 'users.ID', $author_ids );
			}
		);
	}
}
