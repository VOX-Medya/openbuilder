<?php
/**
 * Base of the Notes notifications.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Notifications;

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Models\User;
use OpenBuilder\Widgets\Notes\User\Capabilities;
use OpenBuilder\Widgets\Notes\User\Preferences;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One event told to one user. A message is produced only for a user who is not the actor, is
 * not excluded, may read the note, has notifications on and has a usable address.
 */
abstract class Base_Notes_Notification {

	/**
	 * The note the event is about.
	 *
	 * @var Note
	 */
	public $note;

	/**
	 * Who caused the event.
	 *
	 * @var User
	 */
	public $actor;

	/**
	 * IDs of users who must not get this one, for example because they got another e-mail.
	 *
	 * @var int[]
	 */
	public $exclude;

	/**
	 * Constructor.
	 *
	 * @param Note  $note    The note.
	 * @param User  $actor   Who caused the event.
	 * @param int[] $exclude User IDs to skip.
	 */
	public function __construct( Note $note, User $actor, array $exclude = array() ) {
		$this->note    = $note;
		$this->actor   = $actor;
		$this->exclude = $exclude;
	}

	/**
	 * Messages for a user: none or one.
	 *
	 * @param User $notifiable The user to tell.
	 * @return array[] Each: to, subject, from_name, html.
	 */
	public function get_payloads( $notifiable ) {
		$exclude   = array_map( 'intval', $this->exclude );
		$exclude[] = (int) $this->actor->ID;

		if ( in_array( (int) $notifiable->ID, $exclude, true ) ) {
			return array();
		}

		if ( ! is_email( $notifiable->user_email ) ) {
			return array();
		}

		// A note is only ever mailed to someone who could open it.
		if ( ! user_can( (int) $notifiable->ID, Capabilities::READ_NOTES, $this->note ) ) {
			return array();
		}

		if ( ! Preferences::are_notifications_enabled( $notifiable->ID ) ) {
			return array();
		}

		return array( $this->create_message( $notifiable ) );
	}

	/**
	 * Builds the message.
	 *
	 * @param User $notifiable The user to tell.
	 * @return array
	 */
	protected function create_message( $notifiable ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$page = (string) $this->note->route_title;

		$subject = sprintf( $this->get_subject_format(), $this->note->get_thread_id(), $site, $page );

		return array(
			'to'        => $notifiable->user_email,
			'subject'   => self::single_line( $subject ),
			'from_name' => self::single_line( $this->actor->display_name . ' ' . __( '(via OpenBuilder)', 'openbuilder' ) ),
			'html'      => Email_Template::render(
				array(
					'actor'        => $this->actor->display_name,
					'heading'      => $this->get_heading_format(),
					'page'         => $page,
					'site_name'    => $site,
					'note_content' => $this->note->content,
					'note_url'     => $this->note->get_url(),
				)
			),
		);
	}

	/**
	 * Removes line breaks and header-significant characters from a header value.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	protected static function single_line( $value ) {
		$value = wp_strip_all_tags( (string) $value );
		$value = preg_replace( '/[\r\n\t"<>]+/', ' ', $value );

		return trim( preg_replace( '/\s+/', ' ', $value ) );
	}

	/**
	 * Subject format. Placeholders: %1$s thread ID, %2$s site name, %3$s page title.
	 *
	 * @return string
	 */
	abstract protected function get_subject_format();

	/**
	 * Heading format. Placeholders: %1$s actor, %2$s page title, %3$s site name.
	 *
	 * @return string
	 */
	abstract protected function get_heading_format();
}
