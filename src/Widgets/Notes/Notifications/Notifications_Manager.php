<?php
/**
 * Sends Notes notifications.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Notifications;

use OpenBuilder\Widgets\Notes\Database\Models\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hands the messages of a notification to `wp_mail`, so the site's own mail setup (and tests, through
 * `pre_wp_mail`) decide how they go out. A failed message never breaks saving a note.
 */
class Notifications_Manager {

	/**
	 * Sends a notification to one user.
	 *
	 * @param Base_Notes_Notification $notification The notification.
	 * @param User                    $notifiable   The user.
	 * @return int Messages handed to the mailer.
	 */
	public function send( Base_Notes_Notification $notification, $notifiable ) {
		$sent = 0;

		foreach ( $notification->get_payloads( $notifiable ) as $message ) {
			$headers = array(
				'Content-Type: text/html; charset=UTF-8',
				sprintf( 'From: %s <%s>', $message['from_name'], sanitize_email( get_bloginfo( 'admin_email' ) ) ),
			);

			if ( wp_mail( $message['to'], $message['subject'], $message['html'], $headers ) ) {
				++$sent;
			}
		}

		return $sent;
	}
}
