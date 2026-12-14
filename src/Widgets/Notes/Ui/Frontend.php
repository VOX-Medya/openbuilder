<?php
/**
 * Loads the Notes interface on pages and in the editor preview, for users who may use Notes.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Ui;

use OpenBuilder\Support\Assets;
use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Models\User;
use OpenBuilder\Widgets\Notes\User\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Script, style and configuration of the Notes interface. Nothing is loaded, and nothing
 * about Notes is printed, for visitors and for users without the capability to read notes.
 * The configuration holds no note: the script asks the REST API, which checks every note.
 */
class Frontend {

	const HANDLE = 'openbuilder-notes';

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 200 );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor' ) );
	}

	/**
	 * Puts the Notes entry in the editor's main menu, so the preview needs no floating button.
	 */
	public function enqueue_editor() {
		/** This filter is documented in src/Widgets/Notes/Ui/Frontend.php */
		if ( ! is_user_logged_in() || ! current_user_can( Capabilities::READ_NOTES ) || ! apply_filters( 'openbuilder/notes/load_interface', true ) ) {
			return;
		}

		wp_enqueue_script( 'openbuilder-notes-menu', Assets::src( 'assets/js/editor/notes-menu.js' ), array( 'elementor-v2-editor-app-bar', 'elementor-v2-icons', 'react', 'wp-i18n' ), OPENBUILDER_VERSION, true );
	}

	/**
	 * Whether this request gets the interface.
	 *
	 * @return bool
	 */
	public function should_load() {
		$load = is_user_logged_in()
			&& ! is_admin()
			&& ! is_feed()
			&& ! is_embed()
			&& ! is_customize_preview()
			&& current_user_can( Capabilities::READ_NOTES );

		/**
		 * Filters whether the Notes interface loads on this request.
		 *
		 * @param bool $load Default decision.
		 */
		return (bool) apply_filters( 'openbuilder/notes/load_interface', $load );
	}

	/**
	 * Enqueues the script and the style.
	 */
	public function enqueue() {
		if ( ! $this->should_load() ) {
			return;
		}

		wp_enqueue_style( self::HANDLE, Assets::src( 'assets/css/notes.css' ), array(), OPENBUILDER_VERSION );
		wp_enqueue_script( self::HANDLE, Assets::src( 'assets/js/notes/notes.js' ), array(), OPENBUILDER_VERSION, true );
		wp_add_inline_script( self::HANDLE, 'window.openbuilderNotes = ' . wp_json_encode( $this->get_config() ) . ';', 'before' );
	}

	/**
	 * Adds the "Notes" item to the admin bar. The script handles the click.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
	 */
	public function add_admin_bar_node( $wp_admin_bar ) {
		if ( ! $this->should_load() ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'openbuilder_notes',
				'title' => esc_html__( 'Notes', 'openbuilder' ),
				'href'  => '#',
			)
		);
	}

	/**
	 * What the script needs to know. No note, no other user.
	 *
	 * @return array
	 */
	public function get_config() {
		$queried = get_queried_object();
		$route   = array(
			'title'   => $this->get_title(),
			'url'     => Note::clean_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			'post_id' => null,
		);

		if ( $queried instanceof \WP_Post ) {
			$route['url']     = Note::clean_url( home_url( '?p=' . $queried->ID ) );
			$route['post_id'] = $queried->ID;
		}

		return array(
			'restUrl'   => esc_url_raw( rest_url( 'elementor/v1/notes' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'route'     => $route,
			'rtl'       => is_rtl(),
			'userId'    => get_current_user_id(),
			'canCreate' => current_user_can( Capabilities::CREATE_NOTES ),
			'pattern'   => Note::generate_url(),
			'i18n'      => $this->get_strings(),
		);
	}

	/**
	 * Clean title of the page.
	 *
	 * @return string
	 */
	private function get_title() {
		if ( is_front_page() || is_home() ) {
			return __( 'Home page', 'openbuilder' );
		}

		return trim( html_entity_decode( wp_strip_all_tags( wp_get_document_title() ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Texts of the interface.
	 *
	 * @return array
	 */
	private function get_strings() {
		return array(
			'notes'         => __( 'Notes', 'openbuilder' ),
			'toolbar'       => __( 'Notes toolbar', 'openbuilder' ),
			'addNote'       => __( 'Add a note', 'openbuilder' ),
			'showResolved'  => __( 'Show resolved', 'openbuilder' ),
			'allNotes'      => __( 'All notes', 'openbuilder' ),
			'close'         => __( 'Close', 'openbuilder' ),
			'turnOff'       => __( 'Turn off notes', 'openbuilder' ),
			'thisPage'      => __( 'This page', 'openbuilder' ),
			'otherPages'    => __( 'Other pages', 'openbuilder' ),
			'noNotes'       => __( 'No notes on this page yet.', 'openbuilder' ),
			'noOther'       => __( 'No notes on other pages.', 'openbuilder' ),
			'newNote'       => __( 'New note', 'openbuilder' ),
			'noteLabel'     => __( 'Note', 'openbuilder' ),
			'writeNote'     => __( 'Write a note. Use @name to mention someone.', 'openbuilder' ),
			'writeReply'    => __( 'Write a reply', 'openbuilder' ),
			'onlyMe'        => __( 'Only visible to me', 'openbuilder' ),
			'save'          => __( 'Save', 'openbuilder' ),
			'cancel'        => __( 'Cancel', 'openbuilder' ),
			'reply'         => __( 'Reply', 'openbuilder' ),
			'resolve'       => __( 'Resolve', 'openbuilder' ),
			'reopen'        => __( 'Reopen', 'openbuilder' ),
			'resolved'      => __( 'Resolved', 'openbuilder' ),
			'private'       => __( 'Private', 'openbuilder' ),
			'delete'        => __( 'Delete', 'openbuilder' ),
			'confirmDelete' => __( 'Confirm delete', 'openbuilder' ),
			'unread'        => __( 'unread', 'openbuilder' ),
			'replies'       => __( 'replies', 'openbuilder' ),
			'loadError'     => __( 'The notes could not be loaded.', 'openbuilder' ),
			'saveError'     => __( 'The change could not be saved.', 'openbuilder' ),
			'noElement'     => __( 'Notes can only be placed on Elementor content.', 'openbuilder' ),
			'saved'         => __( 'Note saved.', 'openbuilder' ),
			'deleted'       => __( 'Note deleted.', 'openbuilder' ),
			'hidden'        => __( 'The element of this note is not on the page.', 'openbuilder' ),
			'notesOn'       => __( 'Notes are on. Click the page to add a note.', 'openbuilder' ),
			'notesOff'      => __( 'Notes are off.', 'openbuilder' ),
			'openPage'      => __( 'Open page', 'openbuilder' ),
			'pageNotes'     => __( 'notes', 'openbuilder' ),
		);
	}
}
