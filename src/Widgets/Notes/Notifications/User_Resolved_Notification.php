<?php
/**
 * Notification: a thread was resolved.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells the people of a thread that it was resolved.
 */
class User_Resolved_Notification extends Base_Notes_Notification {

	/**
	 * {@inheritdoc}
	 */
	protected function get_subject_format() {
		/* translators: 1: Note ID, 2: Site name, 3: Page name. */
		return __( 'Note #%1$s resolved on %2$s - %3$s', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_heading_format() {
		/* translators: 1: User display name, 2: Page name, 3: Site name. */
		return __( '%1$s resolved a note on %2$s at %3$s', 'openbuilder' );
	}
}
