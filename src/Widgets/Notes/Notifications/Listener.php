<?php
/**
 * Turns note events into notifications.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Notifications;

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Models\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listens to the actions the Notes REST controller fires.
 *
 * - Created or edited note: every newly mentioned user gets a "mentioned" e-mail.
 * - New reply: the other people of the thread get a "replied" e-mail (not the ones just mentioned).
 * - Thread resolved: the people of the thread get a "resolved" e-mail.
 */
class Listener {

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'openbuilder/notes/created', array( $this, 'on_created' ), 10, 3 );
		add_action( 'openbuilder/notes/updated', array( $this, 'on_updated' ), 10, 4 );
	}

	/**
	 * A note or reply was created.
	 *
	 * @param Note   $note      The note.
	 * @param User[] $mentioned Users mentioned for the first time.
	 * @param User   $actor     Who wrote it.
	 */
	public function on_created( $note, $mentioned, $actor ) {
		$mentioned = is_array( $mentioned ) ? $mentioned : array();
		$manager   = new Notifications_Manager();

		foreach ( $mentioned as $user ) {
			$manager->send( new User_Mentioned_Notification( $note, $actor ), $user );
		}

		if ( ! $note->is_reply() ) {
			return;
		}

		$already = array_map(
			static function ( $user ) {
				return (int) $user->ID;
			},
			$mentioned
		);

		foreach ( User::query()->only_relevant_to_note( $note )->get() as $user ) {
			$manager->send( new User_Replied_Notification( $note, $actor, $already ), $user );
		}
	}

	/**
	 * A note was changed.
	 *
	 * @param Note        $note      The note.
	 * @param User[]|null $mentioned Users newly mentioned.
	 * @param bool        $resolved  Whether the thread was just resolved.
	 * @param User        $actor     Who changed it.
	 */
	public function on_updated( $note, $mentioned, $resolved, $actor ) {
		$manager = new Notifications_Manager();

		if ( ! empty( $mentioned ) ) {
			foreach ( $mentioned as $user ) {
				$manager->send( new User_Mentioned_Notification( $note, $actor ), $user );
			}
		}

		if ( $resolved ) {
			foreach ( User::query()->only_relevant_to_note( $note )->get() as $user ) {
				$manager->send( new User_Resolved_Notification( $note, $actor ), $user );
			}
		}
	}
}
