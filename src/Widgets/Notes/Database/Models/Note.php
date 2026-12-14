<?php
/**
 * Note model.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Models;

use OpenBuilder\Widgets\Notes\Database\Note_Capabilities;
use OpenBuilder\Widgets\Notes\Database\Query\Note_Query_Builder;
use OpenBuilder\Widgets\Notes\Database\Query\Query_Builder;
use OpenBuilder\Widgets\Notes\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A note: a thread when `parent_id` is 0, otherwise a reply to that thread.
 *
 * The properties, constants and JSON shape are the premium add-on's, because the
 * Notes interface reads them.
 */
class Note extends Model_Base {

	// Note statuses.
	const STATUS_PUBLISH = 'publish';
	const STATUS_DRAFT   = 'draft';
	const STATUS_TRASH   = 'trash';

	// Relations between a note and a user.
	const USER_RELATION_READ    = 'read';
	const USER_RELATION_MENTION = 'mention';

	/**
	 * Note ID.
	 *
	 * @var int
	 */
	public $id;

	/**
	 * ID of the post the note's element lives in.
	 *
	 * @var int|null
	 */
	public $post_id = null;

	/**
	 * ID of the Elementor element the note is attached to.
	 *
	 * @var string|null
	 */
	public $element_id = null;

	/**
	 * ID of the thread, 0 for a thread.
	 *
	 * @var int
	 */
	public $parent_id = 0;

	/**
	 * Author's user ID.
	 *
	 * @var int|null
	 */
	public $author_id = null;

	/**
	 * Author's name, kept when the user is deleted.
	 *
	 * @var string|null
	 */
	public $author_display_name = null;

	/**
	 * Post ID of the page the note was written on.
	 *
	 * @var int|null
	 */
	public $route_post_id = null;

	/**
	 * Clean URL of the page.
	 *
	 * @var string|null
	 */
	public $route_url = null;

	/**
	 * Title of the page.
	 *
	 * @var string|null
	 */
	public $route_title = null;

	/**
	 * Status.
	 *
	 * @var string
	 */
	public $status = self::STATUS_PUBLISH;

	/**
	 * Position of the pin inside the element, in percent.
	 *
	 * @var array{x: int, y: int}|null
	 */
	public $position = array(
		'x' => 0,
		'y' => 0,
	);

	/**
	 * Content.
	 *
	 * @var string|null
	 */
	public $content = null;

	/**
	 * Whether the thread is resolved.
	 *
	 * @var bool
	 */
	public $is_resolved = false;

	/**
	 * Whether other users may read it. A private note is for its author.
	 *
	 * @var bool
	 */
	public $is_public = true;

	/**
	 * Whether the user the query was made for has read it.
	 *
	 * @var bool
	 */
	public $is_read = false;

	/**
	 * Replies, when loaded.
	 *
	 * @var Note[]
	 */
	public $replies = array();

	/**
	 * Mentioned users, when loaded.
	 *
	 * @var User[]
	 */
	public $mentions = array();

	/**
	 * Author, when loaded. A User, or the transformed array.
	 *
	 * @var User|array|null
	 */
	public $author;

	/**
	 * Document, when loaded.
	 *
	 * @var Document|null
	 */
	public $document;

	/**
	 * Number of replies.
	 *
	 * @var int
	 */
	public $replies_count = 0;

	/**
	 * Number of replies the user has not read.
	 *
	 * @var int
	 */
	public $unread_replies_count = 0;

	/**
	 * Readers, when loaded.
	 *
	 * @var User[]
	 */
	public $readers = array();

	/**
	 * Creation time.
	 *
	 * @var \DateTime
	 */
	public $created_at;

	/**
	 * Last update time.
	 *
	 * @var \DateTime
	 */
	public $updated_at;

	/**
	 * Last activity time.
	 *
	 * @var \DateTime
	 */
	public $last_activity_at;

	/**
	 * What the user the note was prepared for may do: array( 'edit' => bool, 'delete' => bool ).
	 *
	 * @var array
	 */
	public $user_can = array();

	/**
	 * Casts.
	 *
	 * @var array
	 */
	protected static $casts = array(
		'id'                   => self::TYPE_INTEGER,
		'post_id'              => self::TYPE_INTEGER,
		'route_post_id'        => self::TYPE_INTEGER,
		'parent_id'            => self::TYPE_INTEGER,
		'author_id'            => self::TYPE_INTEGER,
		'position'             => self::TYPE_JSON,
		'is_resolved'          => self::TYPE_BOOLEAN,
		'is_public'            => self::TYPE_BOOLEAN,
		'is_read'              => self::TYPE_BOOLEAN,
		'replies'              => self::TYPE_COLLECTION,
		'mentions'             => self::TYPE_COLLECTION,
		'readers'              => self::TYPE_COLLECTION,
		'replies_count'        => self::TYPE_INTEGER,
		'unread_replies_count' => self::TYPE_INTEGER,
		'created_at'           => self::TYPE_DATETIME_GMT,
		'updated_at'           => self::TYPE_DATETIME_GMT,
		'last_activity_at'     => self::TYPE_DATETIME_GMT,
	);

	/**
	 * Query builder of the notes table.
	 *
	 * @param \wpdb|null $connection Connection.
	 * @return Note_Query_Builder
	 */
	public static function query( ?\wpdb $connection = null ) {
		return ( new Note_Query_Builder( $connection ) )->from( static::get_table() );
	}

	/**
	 * Table name without the prefix.
	 *
	 * @return string
	 */
	public static function get_table() {
		return Module::TABLE_NOTES;
	}

	/**
	 * Whether this is a thread.
	 *
	 * @return bool
	 */
	public function is_thread() {
		return 0 === $this->parent_id;
	}

	/**
	 * Whether this is a reply.
	 *
	 * @return bool
	 */
	public function is_reply() {
		return ! $this->is_thread();
	}

	/**
	 * ID of the thread this note belongs to.
	 *
	 * @return int
	 */
	public function get_thread_id() {
		return $this->is_thread() ? $this->id : $this->parent_id;
	}

	/**
	 * Link that opens the note.
	 *
	 * @param bool $force_auth Go through the admin page, which makes the user sign in. Default true.
	 * @return string
	 */
	public function get_url( $force_auth = true ) {
		return static::generate_url( $this->get_thread_id(), (string) $this->route_url, $force_auth );
	}

	/**
	 * Builds a link that opens a note.
	 *
	 * @param string|int|null $id         Note ID. Null leaves a `{{NOTE_ID}}` placeholder, for a URL pattern.
	 * @param string          $route_url  Page of the note. Needed when `$force_auth` is false.
	 * @param bool            $force_auth Go through the admin page.
	 * @return string
	 */
	public static function generate_url( $id = null, $route_url = '', $force_auth = true ) {
		$id = ( null === $id ) ? '{{NOTE_ID}}' : (int) $id;

		if ( $force_auth ) {
			return admin_url( sprintf( 'admin.php?page=%s&note-id=%s', Module::PAGE_ID, $id ) );
		}

		return get_site_url( null, static::clean_url( $route_url ) ) . sprintf( '#e:run:notes/open?{"id":%s}', $id );
	}

	/**
	 * Cuts a URL down to the path and the query that identify the page: no tracking
	 * parameters, nonces or preview arguments, no trailing slash.
	 *
	 * @param string $url URL or path.
	 * @return string
	 */
	public static function clean_url( $url ) {
		$parsed = wp_parse_url( (string) $url );
		$path   = isset( $parsed['path'] ) ? $parsed['path'] : '/';

		if ( ! empty( $parsed['query'] ) ) {
			$query = array();
			parse_str( $parsed['query'], $query );

			$drop = array( 'fbclid', 'elementor-preview', 'ver', 'preview_id', 'preview_nonce', 'preview', 'theme_template_id', 'nonce', '_wpnonce' );

			foreach ( array_keys( $query ) as $key ) {
				if ( 0 === strpos( $key, 'utm_' ) || preg_match( '/_nonce$/', $key ) || in_array( $key, $drop, true ) ) {
					unset( $query[ $key ] );
				}
			}

			if ( $query ) {
				$path .= '?' . build_query( $query );
			}
		}

		return esc_url_raw( rtrim( $path, '/' ) );
	}

	/**
	 * Marks the note as read by users.
	 *
	 * @param int[] $user_ids User IDs.
	 */
	public function add_readers( $user_ids = array() ) {
		$this->add_user_relation( static::USER_RELATION_READ, $user_ids );
	}

	/**
	 * Removes users from the readers.
	 *
	 * @param int[] $user_ids User IDs.
	 */
	public function remove_readers( $user_ids = array() ) {
		$this->remove_user_relation( static::USER_RELATION_READ, $user_ids );
	}

	/**
	 * Sets the mentioned users to exactly the ones given.
	 *
	 * @param array  $user_keys Values of `$key`.
	 * @param string $key       User column to match: ID or user_nicename.
	 * @return User[] Users who were not mentioned before.
	 */
	public function sync_mentions( $user_keys = array(), $key = 'ID' ) {
		return $this->sync_user_relation( static::USER_RELATION_MENTION, (array) $user_keys, $key );
	}

	/**
	 * Mentions users.
	 *
	 * @param int[] $user_ids User IDs.
	 */
	public function add_mentions( $user_ids = array() ) {
		$this->add_user_relation( static::USER_RELATION_MENTION, $user_ids );
	}

	/**
	 * Makes the users of one relation type match the list: removes the ones not in it, adds the new ones.
	 *
	 * @param string $type      Relation type.
	 * @param array  $user_keys Values of `$key`.
	 * @param string $key       User column to match: ID or user_nicename.
	 * @return User[] Users who got a new relation.
	 */
	public function sync_user_relation( $type, array $user_keys, $key = 'ID' ) {
		// Only these two columns identify a user; anything else would be a column name from outside.
		$key   = in_array( $key, array( 'ID', 'user_nicename' ), true ) ? $key : 'ID';
		$users = array();
		if ( $user_keys ) {
			$users = User::query( $this->connection )->where_in( $key, array_map( 'ID' === $key ? 'intval' : 'strval', $user_keys ) )->get();
		}

		$existing = array_map(
			'intval',
			( new Query_Builder( $this->connection ) )
				->from( Module::TABLE_NOTES_USERS_RELATIONS )
				->select( array( 'user_id' ) )
				->where( 'type', '=', $type )
				->where( 'note_id', '=', (int) $this->id )
				->pluck( 'user_id' )
		);

		$wanted = array_values( array_unique( array_map( 'intval', wp_list_pluck( $users, 'ID' ) ) ) );

		$to_remove = array_values( array_diff( $existing, $wanted ) );
		$to_add    = array_values( array_diff( $wanted, $existing ) );

		$this->remove_user_relation( $type, $to_remove );
		$this->add_user_relation( $type, $to_add );

		return array_values(
			array_filter(
				$users,
				static function ( User $user ) use ( $to_add ) {
					return in_array( $user->ID, $to_add, true );
				}
			)
		);
	}

	/**
	 * Removes relations of one type.
	 *
	 * @param string $type     Relation type.
	 * @param int[]  $user_ids User IDs.
	 */
	public function remove_user_relation( $type, array $user_ids ) {
		if ( ! $user_ids ) {
			return;
		}

		( new Query_Builder( $this->connection ) )
			->table( Module::TABLE_NOTES_USERS_RELATIONS )
			->where( 'note_id', '=', (int) $this->id )
			->where( 'type', '=', $type )
			->where_in( 'user_id', array_map( 'intval', $user_ids ) )
			->delete();
	}

	/**
	 * Adds relations of one type.
	 *
	 * @param string $type     Relation type.
	 * @param int[]  $user_ids User IDs.
	 */
	public function add_user_relation( $type, array $user_ids ) {
		$now = gmdate( 'Y-m-d H:i:s' );

		foreach ( array_unique( array_map( 'intval', $user_ids ) ) as $user_id ) {
			( new Query_Builder( $this->connection ) )
				->table( Module::TABLE_NOTES_USERS_RELATIONS )
				->insert(
					array(
						'note_id'    => (int) $this->id,
						'user_id'    => $user_id,
						'type'       => $type,
						'created_at' => $now,
						'updated_at' => $now,
					)
				);
		}
	}

	/**
	 * Adds what a user may do to the note and, optionally, its replies.
	 *
	 * @param int  $user_id   User ID.
	 * @param bool $recursive Also do it for the replies.
	 * @return $this
	 */
	public function attach_user_capabilities( $user_id, $recursive = true ) {
		$this->user_can = array(
			'edit'   => user_can( $user_id, Note_Capabilities::EDIT_NOTES, $this ),
			'delete' => user_can( $user_id, Note_Capabilities::DELETE_NOTES, $this ),
		);

		if ( $recursive ) {
			foreach ( $this->replies as $reply ) {
				$reply->user_can = array(
					'edit'   => user_can( $user_id, Note_Capabilities::EDIT_NOTES, $reply ),
					'delete' => user_can( $user_id, Note_Capabilities::DELETE_NOTES, $reply ),
				);
			}
		}

		return $this;
	}
}
