<?php
/**
 * Hidden admin page that opens a note: signs the user in if needed, checks the note and
 * redirects to the page it is on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Ui;

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Module;
use OpenBuilder\Widgets\Notes\User\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `admin.php?page=openbuilder-notes&note-id=N`, the link notifications and e-mails carry.
 * Going through the admin makes WordPress ask for a login before anything about the note is shown.
 */
class Admin_Page {

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 206 );
		add_action( 'admin_head', array( $this, 'hide_menu_item' ) );
	}

	/**
	 * Registers the page (under Tools, hidden from the menu).
	 */
	public function register_admin_menu() {
		$hook = add_submenu_page(
			'tools.php',
			esc_html__( 'Notes', 'openbuilder' ),
			esc_html__( 'Notes', 'openbuilder' ),
			'read',
			Module::PAGE_ID,
			'__return_null'
		);

		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'on_page_load' ) );
		}
	}

	/**
	 * Takes the page out of the menu.
	 */
	public function hide_menu_item() {
		remove_submenu_page( 'tools.php', Module::PAGE_ID );
	}

	/**
	 * Decides where a note link goes.
	 *
	 * @param mixed $note_id Value of `note-id`.
	 * @param int   $user_id User ID.
	 * @return array{status: string, url?: string, message?: string} `redirect`, `site`, `missing` or `forbidden`.
	 */
	public function resolve( $note_id, $user_id ) {
		if ( ! is_numeric( $note_id ) || (int) $note_id < 1 ) {
			return array(
				'status' => 'site',
				'url'    => get_site_url(),
			);
		}

		$note = Note::query()->find( (int) $note_id );

		if ( ! $note ) {
			return array(
				'status'  => 'missing',
				'message' => esc_html__( 'The note you are looking for was not found.', 'openbuilder' ),
			);
		}

		if ( ! user_can( $user_id, Capabilities::READ_NOTES, $note ) ) {
			return array(
				'status'  => 'forbidden',
				'message' => esc_html__( 'You are not allowed to see this note. Please contact the site administrator.', 'openbuilder' ),
			);
		}

		return array(
			'status' => 'redirect',
			'url'    => $note->get_url( false ),
		);
	}

	/**
	 * Runs when the page loads: redirects or shows a message.
	 */
	public function on_page_load() {
		$note_id = isset( $_GET['note-id'] ) ? sanitize_text_field( wp_unslash( $_GET['note-id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Not an action: the note is checked below.
		$result  = $this->resolve( $note_id, get_current_user_id() );

		if ( 'site' === $result['status'] ) {
			wp_safe_redirect( $result['url'] );
			exit;
		}

		if ( 'redirect' === $result['status'] ) {
			// The note URL is built from the cleaned route and an integer; `wp_safe_redirect()`
			// would strip the characters of the hash command.
			header( 'Location: ' . str_replace( array( "\r", "\n" ), '', $result['url'] ), true, 302 );
			exit;
		}

		wp_die( esc_html( $result['message'] ), '', array( 'response' => 'forbidden' === $result['status'] ? 403 : 404 ) );
	}
}
