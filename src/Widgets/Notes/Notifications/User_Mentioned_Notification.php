<?php
/**
 * Notification: a user was mentioned.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells a user that someone mentioned them in a note.
 */
class User_Mentioned_Notification extends Base_Notes_Notification {

	/**
	 * {@inheritdoc}
	 */
	protected function get_subject_format() {
		/* translators: 1: Note ID, 2: Site name, 3: Page name. */
		return __( 'New mention in Note #%1$s on %2$s - %3$s', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_heading_format() {
		/* translators: 1: User display name, 2: Page name, 3: Site name. */
		return __( '%1$s mentioned you on %2$s at %3$s', 'openbuilder' );
	}
}
