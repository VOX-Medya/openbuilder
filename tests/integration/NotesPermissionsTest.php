<?php
/**
 * Notes REST API and permissions: who may read, create, edit, resolve, mark as read and delete which note.
 *
 * Runs the real routes (`elementor/v1/notes`) on the site's Notes tables with notes and
 * users it makes itself; every row, post and user is removed again. The premium add-on is
 * not needed: Notes stands down only when it is active.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Note_Capabilities;
use OpenBuilder\Widgets\Notes\Module;
use OpenBuilder\Widgets\Notes\User\Capabilities;
use PHPUnit\Framework\TestCase;

/**
 * Permissions of the Notes API.
 */
class NotesPermissionsTest extends TestCase {

	const BASE = '/elementor/v1/notes';

	/**
	 * Post IDs made by a test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * User IDs made by a test.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Note IDs made by a test.
	 *
	 * @var int[]
	 */
	private $notes = array();

	/**
	 * Readable page by everyone, written by editor one.
	 *
	 * @var int
	 */
	private $page;

	/**
	 * Draft page of editor one: contributors cannot read it.
	 *
	 * @var int
	 */
	private $draft_page;

	/**
	 * Private page of the administrator: editors may read it, contributors not.
	 *
	 * @var int
	 */
	private $private_page;

	/**
	 * Users.
	 *
	 * @var int
	 */
	private $editor1;
	private $editor2;
	private $contributor;
	private $subscriber;
	private $moderator;
	private $admin;

	protected function setUp(): void {
		$this->admin = $this->make_user( 'administrator', false );
		$this->editor1     = $this->make_user( 'editor' );
		$this->editor2     = $this->make_user( 'editor' );
		$this->contributor = $this->make_user( 'contributor' );
		$this->subscriber  = $this->make_user( 'subscriber', false );
		// May edit and delete notes of others, but not read their private notes.
		$this->moderator = $this->make_user( 'editor' );
		$moderator       = new WP_User( $this->moderator );
		$moderator->add_cap( Capabilities::EDIT_OTHERS_NOTES );
		$moderator->add_cap( Capabilities::DELETE_OTHERS_NOTES );

		$this->page         = $this->make_post( 'publish', $this->editor1 );
		$this->draft_page   = $this->make_post( 'draft', $this->editor1 );
		$this->private_page = $this->make_post( 'private', $this->admin );
	}

	protected function tearDown(): void {
		wp_set_current_user( 0 );

		if ( $this->notes || $this->posts ) {
			$notes = array_merge( $this->notes, array( 0 ) );
			$posts = array_merge( $this->posts, array( 0 ) );
			$query = Note::query()->with_trashed();
			$query->where(
				static function ( $q ) use ( $notes, $posts ) {
					$q->where_in( 'id', $notes )->or_where_in( 'post_id', $posts );
				}
			)->delete( true );
		}

		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}

		// Give back the numbers the test used.
		global $wpdb;
		$wpdb->query( 'ALTER TABLE ' . Module::table_name( Module::TABLE_NOTES ) . ' AUTO_INCREMENT = 1' ); // phpcs:ignore

		$this->posts = array();
		$this->users = array();
		$this->notes = array();
	}

	// ---------------------------------------------------------------- helpers.

	private function make_user( $role, $with_notes = true ) {
		$id = wp_insert_user(
			array(
				'user_login'   => 'obn02-' . wp_generate_uuid4(),
				'user_nicename' => 'n02-' . wp_generate_password( 10, false ),
				'user_pass'    => wp_generate_password(),
				'user_email'   => 'obn02-' . wp_generate_uuid4() . '@example.invalid',
				'role'         => $role,
				'display_name' => 'N02 ' . $role . ' ' . wp_rand( 1000, 9999 ),
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;

		if ( $with_notes ) {
			$user = new WP_User( $id );
			foreach ( Capabilities::basic() as $cap ) {
				$user->add_cap( $cap );
			}
		}

		return $id;
	}

	private function make_post( $status, $author, $type = 'page' ) {
		$id = wp_insert_post(
			array(
				'post_type'   => $type,
				'post_status' => $status,
				'post_title'  => 'N02 ' . $status,
				'post_author' => $author,
			)
		);
		$this->assertIsInt( $id );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		$this->posts[] = $id;
		return $id;
	}

	/**
	 * Runs a request as a user (0 = anonymous). Returns array( status, decoded data ).
	 */
	private function call( $user, $method, $path = '', $params = array() ) {
		wp_set_current_user( $user );
		$request = new WP_REST_Request( $method, self::BASE . $path );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		if ( 'GET' !== $method && 'DELETE' !== $method ) {
			$request->set_body_params( $params );
		}
		$response = rest_do_request( $request );
		$data     = json_decode( wp_json_encode( $response->get_data() ), true );

		return array( $response->get_status(), $data );
	}

	/**
	 * Creates a note through the API and remembers it.
	 */
	private function note( $user, $post, $extra = array() ) {
		list( $status, $data ) = $this->call(
			$user,
			'POST',
			'',
			array_merge(
				array(
					'post_id'    => $post,
					'element_id' => 'abc1234',
					'content'    => 'N02T note',
					'position'   => array(
						'x' => 10,
						'y' => 20,
					),
				),
				$extra
			)
		);
		$this->assertLessThan( 300, $status, wp_json_encode( $data ) );
		$this->notes[] = (int) $data['data']['id'];
		return $data['data'];
	}

	private function reply( $user, $parent, $extra = array() ) {
		list( $status, $data ) = $this->call(
			$user,
			'POST',
			'',
			array_merge(
				array(
					'parent_id'  => $parent,
					'post_id'    => $this->page,
					'element_id' => 'abc1234',
					'content'    => 'N02T reply',
					'position'   => array(
						'x' => 1,
						'y' => 1,
					),
				),
				$extra
			)
		);
		$this->assertLessThan( 300, $status, wp_json_encode( $data ) );
		$this->notes[] = (int) $data['data']['id'];
		return $data['data'];
	}

	private function listed_ids( $user, $params = array() ) {
		list( $status, $data ) = $this->call( $user, 'GET', '', $params );
		$this->assertSame( 200, $status );
		return array_map( 'intval', wp_list_pluck( $data['data'], 'id' ) );
	}

	// ---------------------------------------------------------------- tests.

	public function test_anonymous_gets_nothing_anywhere() {
		$note = $this->note( $this->editor1, $this->page );

		$calls = array(
			array( 'GET', '' ),
			array( 'GET', '/' . $note['id'] ),
			array( 'POST', '' ),
			array( 'PATCH', '/' . $note['id'] ),
			array( 'DELETE', '/' . $note['id'] ),
			array( 'GET', '/summary' ),
			array( 'GET', '/users' ),
			array( 'POST', '/read-status' ),
			array( 'DELETE', '/read-status' ),
		);

		foreach ( $calls as $call ) {
			list( $status ) = $this->call( 0, $call[0], $call[1], array( 'ids' => array( (int) $note['id'] ) ) );
			$this->assertContains( $status, array( 400, 401, 403 ), $call[0] . ' ' . $call[1] );
			$this->assertNotSame( 200, $status, $call[0] . ' ' . $call[1] );
		}

		// And nothing was changed.
		$this->assertNotNull( Note::query()->find( $note['id'] ) );
	}

	public function test_a_user_without_the_notes_capabilities_is_refused() {
		$note = $this->note( $this->editor1, $this->page );

		foreach ( array( $this->subscriber, $this->admin_without_caps() ) as $user ) {
			foreach ( array( array( 'GET', '' ), array( 'GET', '/' . $note['id'] ), array( 'GET', '/summary' ), array( 'GET', '/users' ), array( 'DELETE', '/' . $note['id'] ), array( 'PATCH', '/' . $note['id'] ) ) as $call ) {
				list( $status ) = $this->call( $user, $call[0], $call[1], array( 'content' => 'N02T x' ) );
				$this->assertSame( 403, $status, $call[0] . ' ' . $call[1] );
			}
		}
	}

	/**
	 * An editor who was never given the capabilities.
	 */
	private function admin_without_caps() {
		return $this->make_user( 'editor', false );
	}

	public function test_create_stores_a_clean_note_and_hides_private_user_data() {
		$editor1 = new WP_User( $this->editor1 );
		$note    = $this->note(
			$this->editor1,
			$this->page,
			array(
				'content'  => "  \n<b>N02T hi</b> <script>alert(1)</script>\n ",
				'position' => array(
					'x'     => 12.5,
					'y'     => 40,
					'extra' => 'ignored',
				),
			)
		);

		$row = Note::query()->find( $note['id'] );
		$this->assertSame( '&lt;b&gt;N02T hi&lt;/b&gt; &lt;script&gt;alert(1)&lt;/script&gt;', $row->content );
		$this->assertSame( array( 'x' => 12.5, 'y' => 40.0 ), array_map( 'floatval', $row->position ) );
		$this->assertSame( $this->editor1, (int) $row->author_id );
		$this->assertTrue( (bool) $row->is_public );

		// Nothing private about any user in the answers.
		list( , $one ) = $this->call( $this->editor2, 'GET', '/' . $note['id'] );
		list( , $all ) = $this->call( $this->editor2, 'GET', '' );
		list( , $created ) = $this->call( $this->editor1, 'GET', '/' . $note['id'] );
		$body = wp_json_encode( array( $note, $one, $all, $created ) );
		$this->assertStringNotContainsString( $editor1->user_email, $body );
		$this->assertStringNotContainsString( $editor1->user_login, $body );
		$this->assertStringNotContainsString( 'user_pass', $body );
		$this->assertStringNotContainsString( 'user_email', $body );
		$this->assertSame( $this->editor1, $one['data']['author']['id'] );
		$this->assertSame( array( 'id', 'name', 'url', 'slug', 'avatar_urls', 'capabilities' ), array_keys( $one['data']['author'] ) );
		// The author has read it.
		$this->assertSame( array( $this->editor1 ), array_map( 'intval', wp_list_pluck( $one['data']['readers'], 'id' ) ) );
	}

	public function test_create_validates_the_request() {
		$base = array(
			'post_id'    => $this->page,
			'element_id' => 'abc1234',
			'content'    => 'N02T x',
			'position'   => array(
				'x' => 1,
				'y' => 1,
			),
		);

		$bad = array(
			array( 'content' => "  \n " ),
			array( 'content' => '0' ),
			array( 'element_id' => 'x' ),
			array( 'element_id' => 'ABCDEFG' ),
			array( 'post_id' => 999999999 ),
			array( 'post_id' => 'abc' ),
			array( 'position' => array( 'x' => 1 ) ),
			array( 'status' => 'trash' ),
			array( 'route_post_id' => 999999999 ),
			array( 'route_url' => 'not a url %%' ),
		);

		foreach ( $bad as $change ) {
			list( $status ) = $this->call( $this->editor1, 'POST', '', array_merge( $base, $change ) );
			$this->assertSame( 400, $status, wp_json_encode( $change ) );
		}

		$this->assertSame( 0, Note::query()->where( 'post_id', '=', $this->page )->count() );
	}

	public function test_a_long_note_is_cut_to_the_limit() {
		$note = $this->note( $this->editor1, $this->page, array( 'content' => 'N02T' . str_repeat( 'N', 25000 ) ) );
		$this->assertSame( 20000, strlen( Note::query()->find( $note['id'] )->content ) );
	}

	public function test_notes_can_only_be_put_on_pages_the_user_may_read() {
		$params = array(
			'element_id' => 'abc1234',
			'content'    => 'N02T x',
			'position'   => array(
				'x' => 1,
				'y' => 1,
			),
		);

		// A contributor cannot read someone else's draft or a private page.
		foreach ( array( $this->draft_page, $this->private_page ) as $post ) {
			list( $status ) = $this->call( $this->contributor, 'POST', '', array_merge( $params, array( 'post_id' => $post ) ) );
			$this->assertSame( 403, $status );
		}

		// A readable page as the document, an unreadable one as the route.
		list( $status ) = $this->call( $this->contributor, 'POST', '', array_merge( $params, array( 'post_id' => $this->page, 'route_post_id' => $this->draft_page ) ) );
		$this->assertSame( 403, $status );

		// Editors may read both; the contributor the public page.
		$this->note( $this->editor2, $this->draft_page );
		$this->note( $this->editor2, $this->private_page );
		$this->note( $this->contributor, $this->page );

		$this->assertSame( 0, Note::query()->where( 'author_id', '=', $this->contributor )->where( 'post_id', '!=', $this->page )->count() );
	}

	public function test_notes_of_an_unreadable_document_stay_closed() {
		$note  = $this->note( $this->editor1, $this->draft_page );
		$reply = $this->reply( $this->editor1, $note['id'], array( 'post_id' => $this->draft_page ) );

		// Contributor: no read, no list, no summary, no reply, no read mark, no change.
		list( $status ) = $this->call( $this->contributor, 'GET', '/' . $note['id'] );
		$this->assertSame( 403, $status );
		$this->assertNotContains( (int) $note['id'], $this->listed_ids( $this->contributor ) );
		$this->assertNotContains( (int) $note['id'], $this->listed_ids( $this->contributor, array( 'post_id' => $this->draft_page ) ) );

		list( $status, $summary ) = $this->call( $this->contributor, 'GET', '/summary' );
		$this->assertSame( 200, $status );
		$this->assertStringNotContainsString( '"post_id":' . $this->draft_page, wp_json_encode( $summary ) );

		list( $status ) = $this->call( $this->contributor, 'POST', '', array( 'parent_id' => $note['id'], 'content' => 'N02T r', 'post_id' => $this->page, 'element_id' => 'abc1234', 'position' => array( 'x' => 1, 'y' => 1 ) ) );
		$this->assertSame( 403, $status );
		list( $status ) = $this->call( $this->contributor, 'POST', '/read-status', array( 'ids' => array( (int) $note['id'] ) ) );
		$this->assertSame( 403, $status );
		list( $status ) = $this->call( $this->contributor, 'PATCH', '/' . $note['id'], array( 'content' => 'N02T hack' ) );
		$this->assertSame( 403, $status );
		list( $status ) = $this->call( $this->contributor, 'DELETE', '/' . $reply['id'], array( 'force' => true ) );
		$this->assertSame( 403, $status );

		// Even if the contributor has been given every notes capability.
		$contributor = new WP_User( $this->contributor );
		foreach ( Capabilities::all() as $cap ) {
			$contributor->add_cap( $cap );
		}
		list( $status ) = $this->call( $this->contributor, 'GET', '/' . $note['id'] );
		$this->assertSame( 403, $status );
		list( $status ) = $this->call( $this->contributor, 'DELETE', '/' . $note['id'], array( 'force' => true ) );
		$this->assertSame( 403, $status );

		$this->assertNotNull( Note::query()->find( $note['id'] ) );
		$this->assertNotNull( Note::query()->find( $reply['id'] ) );
		$this->assertSame( 'N02T note', Note::query()->find( $note['id'] )->content );
	}

	public function test_private_notes_are_for_their_author_and_privileged_readers() {
		$private = $this->note( $this->editor1, $this->page, array( 'is_public' => false, 'mentioned_usernames' => array( get_userdata( $this->editor2 )->user_nicename ) ) );
		$public  = $this->note( $this->editor1, $this->page );

		$this->assertFalse( $private['is_public'] );

		// A mention does not open a private note to a user who may not read it.
		$this->assertSame( array(), Note::query()->find( $private['id'] )->sync_mentions( array(), 'ID' ) );
		$this->assertSame( 0, $this->count_relations( $private['id'], Note::USER_RELATION_MENTION ) );

		// Author and administrator.
		foreach ( array( $this->editor1, $this->admin ) as $user ) {
			list( $status ) = $this->call( $user, 'GET', '/' . $private['id'] );
			$this->assertSame( 200, $status );
			$this->assertContains( (int) $private['id'], $this->listed_ids( $user ) );
		}

		// Other editor, moderator (edit/delete others, no private), contributor.
		foreach ( array( $this->editor2, $this->moderator, $this->contributor ) as $user ) {
			foreach ( array( 'GET', 'PATCH', 'DELETE' ) as $method ) {
				list( $status ) = $this->call( $user, $method, '/' . $private['id'], array( 'content' => 'N02T no' ) );
				$this->assertSame( 403, $status, $method . ' as ' . $user );
			}
			$ids = $this->listed_ids( $user );
			$this->assertNotContains( (int) $private['id'], $ids );
			$this->assertContains( (int) $public['id'], $ids );

			list( $status ) = $this->call( $user, 'POST', '/read-status', array( 'ids' => array( (int) $private['id'] ) ) );
			$this->assertSame( 403, $status );
			list( $status ) = $this->call( $user, 'POST', '', array( 'parent_id' => $private['id'], 'content' => 'N02T r', 'post_id' => $this->page, 'element_id' => 'abc1234', 'position' => array( 'x' => 1, 'y' => 1 ) ) );
			$this->assertSame( 403, $status );
		}

		// Summary counts for the other editor only the public one.
		$total = function ( $user ) {
			list( $status, $summary ) = $this->call( $user, 'GET', '/summary', array( 'post_id' => $this->page ) );
			$this->assertSame( 200, $status );
			return array_sum( array_map( 'intval', wp_list_pluck( $summary['data'], 'notes_count' ) ) );
		};
		$this->assertSame( 1, $total( $this->editor2 ) );
		$this->assertSame( 2, $total( $this->editor1 ) );
		$this->assertSame( 2, $total( $this->admin ) );

		$this->assertSame( 'N02T note', Note::query()->find( $private['id'] )->content );
	}

	public function test_the_other_editor_can_read_and_answer_public_notes() {
		$note  = $this->note( $this->editor1, $this->page );
		$reply = $this->reply( $this->editor2, $note['id'] );

		// The reply took everything from its thread, not from the request.
		$row = Note::query()->find( $reply['id'] );
		$this->assertSame( $this->page, (int) $row->post_id );
		$this->assertSame( $note['id'], (int) $row->parent_id );
		$this->assertSame( array( 'x' => 10.0, 'y' => 20.0 ), array_map( 'floatval', $row->position ) );

		list( $status, $data ) = $this->call( $this->editor1, 'GET', '/' . $note['id'] );
		$this->assertSame( 200, $status );
		$this->assertCount( 1, $data['data']['replies'] );
		$this->assertSame( $this->editor2, $data['data']['replies'][0]['author']['id'] );
	}

	public function test_a_reply_cannot_move_to_another_page_or_be_nested_or_made_private() {
		$note = $this->note( $this->editor1, $this->page );

		// The page named by the request does not matter: even an unreadable one is not used.
		$reply = $this->reply( $this->editor2, $note['id'], array( 'post_id' => $this->private_page, 'element_id' => 'zzzzzzz' ) );
		$row   = Note::query()->find( $reply['id'] );
		$this->assertSame( $this->page, (int) $row->post_id );
		$this->assertSame( 'abc1234', $row->element_id );

		list( $status ) = $this->call( $this->editor2, 'POST', '', array( 'parent_id' => $reply['id'], 'content' => 'N02T r', 'post_id' => $this->page, 'element_id' => 'abc1234', 'position' => array( 'x' => 1, 'y' => 1 ) ) );
		$this->assertSame( 400, $status );

		list( $status ) = $this->call( $this->editor2, 'POST', '', array( 'parent_id' => $note['id'], 'is_public' => false, 'content' => 'N02T r', 'post_id' => $this->page, 'element_id' => 'abc1234', 'position' => array( 'x' => 1, 'y' => 1 ) ) );
		$this->assertSame( 400, $status );

		list( $status ) = $this->call( $this->editor2, 'POST', '', array( 'parent_id' => 99999999, 'content' => 'N02T r', 'post_id' => $this->page, 'element_id' => 'abc1234', 'position' => array( 'x' => 1, 'y' => 1 ) ) );
		$this->assertSame( 403, $status );
	}

	public function test_replies_of_a_private_thread_are_private_too() {
		$private = $this->note( $this->editor1, $this->page, array( 'is_public' => false ) );

		// The administrator may reply; the reply is private like the thread.
		$reply = $this->reply( $this->admin, $private['id'] );
		$this->assertSame( 0, (int) Note::query()->find( $reply['id'] )->is_public );

		// A reply of the premium add-on has `is_public = 1` even in a private thread: the thread decides.
		$legacy = Note::query()->insert(
			array(
				'post_id'          => $this->page,
				'element_id'       => 'abc1234',
				'parent_id'        => (int) $private['id'],
				'author_id'        => $this->editor1,
				'status'           => 'publish',
				'content'          => 'N02T legacy',
				'is_public'        => 1,
				'position'         => '{"x":1,"y":1}',
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
				'updated_at'       => gmdate( 'Y-m-d H:i:s' ),
				'last_activity_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		$this->notes[] = $legacy;

		list( $status ) = $this->call( $this->editor2, 'GET', '/' . $legacy );
		$this->assertSame( 403, $status );
		$this->assertNotContains( $legacy, $this->listed_ids( $this->editor2, array( 'parent_id' => (int) $private['id'] ) ) );
		$this->assertContains( $legacy, $this->listed_ids( $this->editor1, array( 'parent_id' => (int) $private['id'] ) ) );

		// Making the thread public opens its replies; making it private again closes them.
		list( $status ) = $this->call( $this->editor1, 'PATCH', '/' . $private['id'], array( 'is_public' => true ) );
		$this->assertSame( 200, $status );
		list( $status ) = $this->call( $this->editor2, 'GET', '/' . $reply['id'] );
		$this->assertSame( 200, $status );
		list( $status ) = $this->call( $this->editor1, 'PATCH', '/' . $private['id'], array( 'is_public' => false ) );
		$this->assertSame( 200, $status );
		list( $status ) = $this->call( $this->editor2, 'GET', '/' . $reply['id'] );
		$this->assertSame( 403, $status );
	}

	public function test_a_draft_is_only_for_its_author() {
		$draft = $this->note( $this->editor1, $this->page, array( 'status' => 'draft' ) );

		list( $status ) = $this->call( $this->editor2, 'GET', '/' . $draft['id'] );
		$this->assertSame( 403, $status );
		$this->assertNotContains( (int) $draft['id'], $this->listed_ids( $this->editor2 ) );
		$this->assertContains( (int) $draft['id'], $this->listed_ids( $this->editor1 ) );
	}

	public function test_a_draft_reply_is_only_for_its_own_author() {
		$note  = $this->note( $this->editor1, $this->page );
		$draft = $this->reply( $this->editor2, $note['id'], array( 'status' => 'draft' ) );

		// Its author can read and edit it, though it sits on someone else's thread.
		list( $status ) = $this->call( $this->editor2, 'GET', '/' . $draft['id'] );
		$this->assertSame( 200, $status );
		list( $status ) = $this->call( $this->editor2, 'PATCH', '/' . $draft['id'], array( 'content' => 'N02T draft v2' ) );
		$this->assertSame( 200, $status );

		// The thread's author cannot.
		list( $status ) = $this->call( $this->editor1, 'GET', '/' . $draft['id'] );
		$this->assertSame( 403, $status );
		list( , $thread ) = $this->call( $this->editor1, 'GET', '/' . $note['id'] );
		$this->assertSame( array(), $thread['data']['replies'] );
		list( , $thread ) = $this->call( $this->editor2, 'GET', '/' . $note['id'] );
		$this->assertCount( 1, $thread['data']['replies'] );

		// Not in the summary of the other user either.
		$count = function ( $user ) {
			list( , $summary ) = $this->call( $user, 'GET', '/summary', array( 'post_id' => $this->page ) );
			return array_sum( array_map( 'intval', wp_list_pluck( $summary['data'], 'notes_count' ) ) );
		};
		$this->assertSame( 1, $count( $this->editor1 ) );
		$this->assertSame( 2, $count( $this->editor2 ) );

		// A mention in the draft reaches only users who may read it.
		list( $status ) = $this->call( $this->editor2, 'PATCH', '/' . $draft['id'], array( 'mentioned_usernames' => array( get_userdata( $this->editor1 )->user_nicename ) ) );
		$this->assertSame( 200, $status );
		$this->assertSame( array(), $this->mentions( $draft['id'] ) );
	}

	public function test_the_summary_hides_what_the_capability_rules_hide() {
		$private = $this->note( $this->editor1, $this->page, array( 'is_public' => false, 'route_url' => '/private-route', 'route_title' => 'N02 private' ) );
		$public  = $this->note( $this->editor1, $this->page, array( 'route_url' => '/public-route', 'route_title' => 'N02 public' ) );

		// Rows as the premium add-on writes them: a reply is public whatever its thread is.
		$legacy = Note::query()->insert(
			array(
				'post_id'          => $this->page,
				'element_id'       => 'abc1234',
				'parent_id'        => (int) $private['id'],
				'author_id'        => $this->editor1,
				'content'          => 'N02T legacy',
				'is_public'        => 1,
				'route_url'        => '/private-route',
				'position'         => '{"x":1,"y":1}',
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
				'updated_at'       => gmdate( 'Y-m-d H:i:s' ),
				'last_activity_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		$this->notes[] = $legacy;

		$summary = function ( $user ) {
			list( $status, $data ) = $this->call( $user, 'GET', '/summary', array( 'post_id' => $this->page ) );
			$this->assertSame( 200, $status );
			$urls = array();
			foreach ( $data['data'] as $row ) {
				$urls[ $row['url'] ] = (int) $row['notes_count'];
			}
			return $urls;
		};

		$this->assertSame( array( '/public-route' => 1 ), $summary( $this->editor2 ) );
		$this->assertSame( array( '/private-route' => 2, '/public-route' => 1 ), $summary( $this->editor1 ) );
		$this->assertSame( array( '/private-route' => 2, '/public-route' => 1 ), $summary( $this->admin ) );

		$this->assertSame( (int) $public['id'] > 0, true );
	}

	public function test_with_the_default_slug_the_login_is_what_other_users_see() {
		// WordPress makes the slug from the login, and the slug is public in WordPress itself
		// (author pages, the users REST route). Notes shows the slug and nothing else of it.
		$id   = wp_insert_user(
			array(
				'user_login' => 'obn02-default-slug',
				'user_pass'  => wp_generate_password(),
				'user_email' => 'obn02-default-slug@example.invalid',
				'role'       => 'editor',
			)
		);
		$this->users[] = $id;
		( new WP_User( $id ) )->add_cap( Capabilities::READ_NOTES );

		list( , $found ) = $this->call( $this->editor1, 'GET', '/users', array( 'search' => 'obn02-default' ) );
		$this->assertSame( array( 'obn02-default-slug' ), wp_list_pluck( $found['data'], 'slug' ) );
		$this->assertStringNotContainsString( 'default-slug@example.invalid', wp_json_encode( $found ) );
	}

	public function test_reply_editing() {
		$note  = $this->note( $this->editor1, $this->page );
		$reply = $this->reply( $this->editor2, $note['id'] );

		// The thread's author may not rewrite someone else's reply, the other editor not either.
		foreach ( array( $this->editor1 ) as $user ) {
			list( $status ) = $this->call( $user, 'PATCH', '/' . $reply['id'], array( 'content' => 'N02T edited' ) );
			$this->assertSame( 403, $status );
		}
		$this->assertSame( 'N02T reply', Note::query()->find( $reply['id'] )->content );

		// Its author may; the moderator (edit others) may.
		list( $status ) = $this->call( $this->editor2, 'PATCH', '/' . $reply['id'], array( 'content' => 'N02T edited' ) );
		$this->assertSame( 200, $status );
		list( $status ) = $this->call( $this->moderator, 'PATCH', '/' . $reply['id'], array( 'content' => 'N02T moderated' ) );
		$this->assertSame( 200, $status );
		$this->assertSame( 'N02T moderated', Note::query()->find( $reply['id'] )->content );

		// A reply has no visibility or resolution of its own.
		foreach ( array( 'is_resolved' => true, 'is_public' => false ) as $field => $value ) {
			list( $status ) = $this->call( $this->editor2, 'PATCH', '/' . $reply['id'], array( $field => $value ) );
			$this->assertSame( 400, $status, $field );
		}

		// A forged status is refused.
		list( $status ) = $this->call( $this->editor2, 'PATCH', '/' . $reply['id'], array( 'status' => 'trash' ) );
		$this->assertSame( 400, $status );
	}

	public function test_post_to_a_note_is_an_update_and_needs_the_edit_rights() {
		$private = $this->note( $this->editor1, $this->page, array( 'is_public' => false ) );
		$public  = $this->note( $this->editor1, $this->page );

		// The item route answers POST as well as PUT and PATCH.
		foreach ( array( $private, $public ) as $note ) {
			foreach ( array( array( 'content' => 'N02T hijack' ), array( 'is_resolved' => true ), array( 'is_public' => true ) ) as $change ) {
				list( $status, $data ) = $this->call( $this->editor2, 'POST', '/' . $note['id'], $change );
				$this->assertSame( 403, $status, wp_json_encode( $change ) );
				$this->assertStringNotContainsString( 'N02T note', wp_json_encode( $data ) );
			}
		}
		$row = Note::query()->find( $private['id'] );
		$this->assertSame( 'N02T note', $row->content );
		$this->assertFalse( (bool) $row->is_public );
		$this->assertFalse( (bool) Note::query()->find( $public['id'] )->is_resolved );

		list( $status ) = $this->call( $this->editor1, 'POST', '/' . $public['id'], array( 'content' => 'N02T own edit' ) );
		$this->assertSame( 200, $status );
		$this->assertSame( 'N02T own edit', Note::query()->find( $public['id'] )->content );
	}

	public function test_the_summary_hides_routes_of_pages_the_user_cannot_read() {
		$draft = $this->make_post( 'draft', $this->admin, 'post' );
		$id    = Note::query()->insert(
			array(
				'post_id'          => $draft,
				'route_post_id'    => $draft,
				'element_id'       => 'abc1234',
				'author_id'        => $this->admin,
				'content'          => 'N02T on a draft',
				'is_public'        => 1,
				'route_url'        => '/?p=' . $draft,
				'route_title'      => 'N02 secret draft title',
				'position'         => '{"x":1,"y":1}',
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
				'updated_at'       => gmdate( 'Y-m-d H:i:s' ),
				'last_activity_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		$this->notes[] = $id;

		list( $status, $data ) = $this->call( $this->contributor, 'GET', '/summary' );
		$this->assertSame( 200, $status );
		$this->assertStringNotContainsString( 'N02 secret draft title', wp_json_encode( $data ) );

		list( , $data ) = $this->call( $this->admin, 'GET', '/summary' );
		$this->assertStringContainsString( 'N02 secret draft title', wp_json_encode( $data ) );
	}

	public function test_resolution() {
		$note = $this->note( $this->editor1, $this->page );

		// Someone who may not edit the note may not resolve it.
		list( $status ) = $this->call( $this->editor2, 'PATCH', '/' . $note['id'], array( 'is_resolved' => true ) );
		$this->assertSame( 403, $status );
		$this->assertFalse( (bool) Note::query()->find( $note['id'] )->is_resolved );

		list( $status, $data ) = $this->call( $this->editor1, 'PATCH', '/' . $note['id'], array( 'is_resolved' => true ) );
		$this->assertSame( 200, $status );
		$this->assertTrue( $data['data']['is_resolved'] );

		// Resolving twice is refused, so no second notification can be made.
		list( $status ) = $this->call( $this->editor1, 'PATCH', '/' . $note['id'], array( 'is_resolved' => true ) );
		$this->assertSame( 400, $status );

		$this->assertContains( (int) $note['id'], $this->listed_ids( $this->editor2, array( 'is_resolved' => true ) ) );
		$this->assertNotContains( (int) $note['id'], $this->listed_ids( $this->editor2, array( 'is_resolved' => false ) ) );

		list( $status ) = $this->call( $this->moderator, 'PATCH', '/' . $note['id'], array( 'is_resolved' => false ) );
		$this->assertSame( 200, $status );
	}

	public function test_deletion_permissions() {
		$note   = $this->note( $this->editor1, $this->page );
		$reply  = $this->reply( $this->editor2, $note['id'] );
		$second = $this->note( $this->editor1, $this->page );

		// Not the author, no delete-others capability.
		list( $status ) = $this->call( $this->editor2, 'DELETE', '/' . $note['id'], array( 'force' => true ) );
		$this->assertSame( 403, $status );
		list( $status ) = $this->call( $this->contributor, 'DELETE', '/' . $second['id'] );
		$this->assertSame( 403, $status );
		// The author of the thread may not delete someone else's reply on it either.
		list( $status ) = $this->call( $this->editor1, 'DELETE', '/' . $reply['id'] );
		$this->assertSame( 403, $status );
		$this->assertNotNull( Note::query()->find( $note['id'] ) );

		// Trash: the note stays in the table but nobody reads it any more.
		list( $status ) = $this->call( $this->editor1, 'DELETE', '/' . $note['id'] );
		$this->assertSame( 200, $status );
		$this->assertNull( Note::query()->find( $note['id'] ) );
		$this->assertSame( 'trash', Note::query()->with_trashed()->find( $note['id'] )->status );
		$this->assertSame( 'trash', Note::query()->with_trashed()->find( $reply['id'] )->status );
		list( $status ) = $this->call( $this->editor1, 'GET', '/' . $note['id'] );
		$this->assertSame( 403, $status );
		list( $status ) = $this->call( $this->admin, 'PATCH', '/' . $note['id'], array( 'content' => 'N02T back' ) );
		$this->assertSame( 403, $status );

		// The moderator may delete the notes of others, permanently.
		list( $status ) = $this->call( $this->moderator, 'DELETE', '/' . $second['id'], array( 'force' => true ) );
		$this->assertSame( 200, $status );
		$this->assertNull( Note::query()->with_trashed()->find( $second['id'] ) );

		// Unknown notes answer like forbidden ones.
		list( $status ) = $this->call( $this->editor1, 'DELETE', '/99999999' );
		$this->assertSame( 403, $status );
		list( $status ) = $this->call( $this->editor1, 'GET', '/0' );
		$this->assertSame( 403, $status );
	}

	public function test_read_status() {
		$note    = $this->note( $this->editor1, $this->page );
		$private = $this->note( $this->editor1, $this->page, array( 'is_public' => false ) );
		$id      = (int) $note['id'];

		$readers = function () use ( $id ) {
			return $this->count_relations( $id, Note::USER_RELATION_READ );
		};
		$this->assertSame( 1, $readers() );

		list( $status ) = $this->call( $this->editor2, 'POST', '/read-status', array( 'ids' => array( $id ) ) );
		$this->assertSame( 201, $status );
		$this->assertSame( 2, $readers() );

		// Twice makes no second mark.
		$this->call( $this->editor2, 'POST', '/read-status', array( 'ids' => array( $id ) ) );
		$this->assertSame( 2, $readers() );

		list( , $data ) = $this->call( $this->editor2, 'GET', '/' . $id );
		$this->assertTrue( $data['data']['is_read'] );

		list( $status ) = $this->call( $this->editor2, 'DELETE', '/read-status', array( 'ids' => array( $id ) ) );
		$this->assertSame( 200, $status );
		$this->assertSame( 1, $readers() );
		$this->assertContains( $id, $this->listed_ids( $this->editor2, array( 'only_unread' => true ) ) );

		// One unreadable id refuses the whole request.
		list( $status ) = $this->call( $this->editor2, 'POST', '/read-status', array( 'ids' => array( $id, (int) $private['id'] ) ) );
		$this->assertSame( 403, $status );
		$this->assertSame( 1, $readers() );
		list( $status ) = $this->call( $this->editor2, 'POST', '/read-status', array( 'ids' => array( $id, 99999999 ) ) );
		$this->assertSame( 403, $status );

		// Empty and huge lists.
		list( $status ) = $this->call( $this->editor2, 'POST', '/read-status', array( 'ids' => array() ) );
		$this->assertContains( $status, array( 400, 403 ) );
		list( $status ) = $this->call( $this->editor2, 'POST', '/read-status', array( 'ids' => range( 1, 201 ) ) );
		$this->assertContains( $status, array( 400, 403 ) );
		list( $status ) = $this->call( $this->editor2, 'POST', '/read-status', array( 'ids' => array( 'x' ) ) );
		$this->assertSame( 400, $status );

		// Only the user's own mark changes.
		$this->assertSame( 1, $this->count_relations( $id, Note::USER_RELATION_READ, $this->editor1 ) );
	}

	public function test_user_lookup_is_restricted() {
		$editor2 = new WP_User( $this->editor2 );

		list( $status, $data ) = $this->call( $this->editor1, 'GET', '/users', array( 'search' => 'N02' ) );
		$this->assertSame( 200, $status );
		$ids = array_map( 'intval', wp_list_pluck( $data['data'], 'id' ) );

		// Users who can use Notes, and nobody else.
		$this->assertContains( $this->editor2, $ids );
		$this->assertContains( $this->moderator, $ids );
		$this->assertNotContains( $this->subscriber, $ids );
		foreach ( $ids as $id ) {
			$this->assertTrue( user_can( $id, Capabilities::READ_NOTES ) );
		}

		// Only the public shape.
		$body = wp_json_encode( $data );
		$this->assertStringNotContainsString( $editor2->user_email, $body );
		$this->assertStringNotContainsString( $editor2->user_login, $body );
		foreach ( $data['data'] as $user ) {
			$this->assertSame( array( 'id', 'name', 'url', 'slug', 'avatar_urls', 'capabilities' ), array_keys( $user ) );
		}

		// E-mail and login are not searchable: they would give them away.
		foreach ( array( $editor2->user_email, $editor2->user_login, '@example.invalid', 'obn02-' ) as $term ) {
			list( , $found ) = $this->call( $this->editor1, 'GET', '/users', array( 'search' => $term ) );
			$this->assertSame( array(), $found['data'], $term );
		}

		// Wildcards are plain characters.
		list( , $found ) = $this->call( $this->editor1, 'GET', '/users', array( 'search' => '%' ) );
		$this->assertSame( array(), $found['data'] );

		// Capped page size, no unbounded dump.
		list( $status ) = $this->call( $this->editor1, 'GET', '/users', array( 'limit' => 100000 ) );
		$this->assertSame( 400, $status );
		list( $status, $found ) = $this->call( $this->editor1, 'GET', '/users', array( 'limit' => 1 ) );
		$this->assertSame( 200, $status );
		$this->assertCount( 1, $found['data'] );

		// Without the capability to write notes: nothing.
		list( $status ) = $this->call( $this->subscriber, 'GET', '/users' );
		$this->assertSame( 403, $status );

		// With a document: only users who can read it, and an unreadable document is refused.
		list( $status ) = $this->call( $this->contributor, 'GET', '/users', array( 'post_id' => $this->draft_page ) );
		$this->assertSame( 403, $status );
		list( , $found ) = $this->call( $this->editor1, 'GET', '/users', array( 'post_id' => $this->draft_page, 'search' => 'N02' ) );
		$ids = array_map( 'intval', wp_list_pluck( $found['data'], 'id' ) );
		$this->assertContains( $this->editor2, $ids );
		$this->assertNotContains( $this->contributor, $ids );
		$this->assertTrue( $found['data'][0]['capabilities']['post']['can_edit'] );
	}

	public function test_mentions_only_reach_users_who_may_read_the_note() {
		$note = $this->note(
			$this->editor1,
			$this->draft_page,
			array(
				'mentioned_usernames' => array(
					get_userdata( $this->editor2 )->user_nicename,
					get_userdata( $this->contributor )->user_nicename, // Cannot read the draft page.
					get_userdata( $this->subscriber )->user_nicename,  // No notes capabilities.
					'no-such-user',
				),
			)
		);

		$this->assertSame( array( get_userdata( $this->editor2 )->user_nicename ), wp_list_pluck( $this->mentions( $note['id'] ), 'user_nicename' ) );

		// Changing the mentions follows the same rule.
		list( $status ) = $this->call( $this->editor1, 'PATCH', '/' . $note['id'], array( 'mentioned_usernames' => array( get_userdata( $this->contributor )->user_nicename ) ) );
		$this->assertSame( 200, $status );
		$this->assertSame( array(), $this->mentions( $note['id'] ) );
	}

	private function mentions( $note_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT u.user_nicename FROM %i r JOIN %i u ON u.ID = r.user_id WHERE r.note_id = %d AND r.type = %s', Module::table_name( Module::TABLE_NOTES_USERS_RELATIONS ), $wpdb->users, $note_id, Note::USER_RELATION_MENTION ), ARRAY_A ); // phpcs:ignore
		return $rows;
	}

	private function count_relations( $note_id, $type, $user_id = null ) {
		global $wpdb;
		$sql = $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE note_id = %d AND type = %s', Module::table_name( Module::TABLE_NOTES_USERS_RELATIONS ), $note_id, $type ); // phpcs:ignore
		if ( $user_id ) {
			$sql .= $wpdb->prepare( ' AND user_id = %d', $user_id ); // phpcs:ignore
		}
		return (int) $wpdb->get_var( $sql ); // phpcs:ignore
	}

	public function test_capability_mapping_rules() {
		$note    = Note::query()->find( $this->note( $this->editor1, $this->page )['id'] );
		$own_ro  = array( Capabilities::EDIT_NOTES, Capabilities::DELETE_NOTES, Capabilities::READ_NOTES );

		// The author needs only the basic capabilities.
		foreach ( $own_ro as $cap ) {
			$this->assertTrue( user_can( $this->editor1, $cap, $note ), $cap );
			$this->assertTrue( user_can( $this->editor1, $cap, (int) $note->id ), $cap );
		}

		// Another editor: read and write replies, not edit or delete.
		$this->assertTrue( user_can( $this->editor2, Capabilities::READ_NOTES, $note ) );
		$this->assertTrue( user_can( $this->editor2, Capabilities::CREATE_NOTES, $note ) );
		$this->assertFalse( user_can( $this->editor2, Capabilities::EDIT_NOTES, $note ) );
		$this->assertFalse( user_can( $this->editor2, Capabilities::DELETE_NOTES, $note ) );

		// A note that is not there, or a trashed one.
		$this->assertFalse( user_can( $this->admin, Capabilities::READ_NOTES, 99999999 ) );
		$this->assertFalse( user_can( $this->admin, Capabilities::READ_NOTES, 'abc' ) );
		$trashed         = clone $note;
		$trashed->status = Note::STATUS_TRASH;
		$this->assertFalse( user_can( $this->admin, Capabilities::READ_NOTES, $trashed ) );

		// Without a note it is the plain role check.
		$this->assertTrue( user_can( $this->editor2, Capabilities::READ_NOTES ) );
		$this->assertFalse( user_can( $this->subscriber, Capabilities::READ_NOTES ) );

		// Not a notes capability: untouched.
		$this->assertTrue( user_can( $this->editor1, 'edit_posts', $note ) );

		// The administrator holds every capability on a readable page.
		foreach ( Capabilities::all() as $cap ) {
			$this->assertTrue( user_can( $this->admin, $cap ), $cap );
		}
	}

	public function test_attached_user_capabilities_follow_the_rules() {
		$note = $this->note( $this->editor1, $this->page );
		$this->reply( $this->editor2, $note['id'] );

		list( , $mine ) = $this->call( $this->editor1, 'GET', '/' . $note['id'] );
		$this->assertSame( array( 'edit' => true, 'delete' => true ), $mine['data']['user_can'] );
		$this->assertSame( array( 'edit' => false, 'delete' => false ), $mine['data']['replies'][0]['user_can'] );

		list( , $theirs ) = $this->call( $this->editor2, 'GET', '/' . $note['id'] );
		$this->assertSame( array( 'edit' => false, 'delete' => false ), $theirs['data']['user_can'] );
		$this->assertSame( array( 'edit' => true, 'delete' => true ), $theirs['data']['replies'][0]['user_can'] );
	}

	public function test_the_profile_checkbox_changes_the_capabilities_of_other_users_only() {
		$target = $this->make_user( 'editor', false );
		$other  = $this->make_user( 'editor', false );

		// The administrator ticks the box for $target: the nonce of that profile is needed.
		wp_set_current_user( $this->admin );
		$_POST = array(
			'_wpnonce'                                => wp_create_nonce( 'update-user_' . $target ),
			Capabilities::ENABLE_PERMISSIONS_OPTION => 'true',
		);
		( new Capabilities() )->update_user_capabilities( $target );
		$this->assertTrue( Capabilities::has_all_basic_capabilities( new WP_User( $target ) ) );

		// A nonce made for another profile does nothing.
		$_POST['_wpnonce'] = wp_create_nonce( 'update-user_' . $target );
		( new Capabilities() )->update_user_capabilities( $other );
		$this->assertFalse( user_can( $other, Capabilities::READ_NOTES ) );

		// An editor cannot change anyone's capabilities, not even with a valid nonce.
		wp_set_current_user( $this->editor1 );
		$_POST = array(
			'_wpnonce'                                => wp_create_nonce( 'update-user_' . $other ),
			Capabilities::ENABLE_PERMISSIONS_OPTION => 'true',
		);
		( new Capabilities() )->update_user_capabilities( $other );
		$this->assertFalse( user_can( $other, Capabilities::READ_NOTES ) );

		// Unticking takes the basic capabilities away again.
		wp_set_current_user( $this->admin );
		$_POST = array( '_wpnonce' => wp_create_nonce( 'update-user_' . $target ) );
		( new Capabilities() )->update_user_capabilities( $target );
		$this->assertFalse( user_can( $target, Capabilities::READ_NOTES ) );

		// An administrator's capabilities cannot be changed this way.
		$_POST = array( '_wpnonce' => wp_create_nonce( 'update-user_' . $this->admin ) );
		( new Capabilities() )->update_user_capabilities( $this->admin );
		$this->assertTrue( user_can( $this->admin, Capabilities::READ_NOTES ) );

		$_POST = array();
	}

	public function test_the_module_stands_down_when_the_premium_add_on_is_active() {
		global $wp_filter;
		$count = static function () use ( &$wp_filter ) {
			return isset( $wp_filter['map_meta_cap'] ) ? count( $wp_filter['map_meta_cap']->callbacks[10] ) : 0;
		};

		$before = $count();
		$this->assertGreaterThan( 0, $before, 'The module registers its capability rules.' );

		$on = static function () {
			return true;
		};
		add_filter( 'openbuilder/notes/stand_down', $on );
		( new Module() )->register();
		remove_filter( 'openbuilder/notes/stand_down', $on );

		$this->assertSame( $before, $count() );
	}

	public function test_the_controller_is_registered_once() {
		$manager = \Elementor\Plugin::$instance->data_manager_v2;
		$this->assertArrayHasKey( 'notes', $manager->get_controllers() );

		( new Module() )->register_data_controller();
		( new Module() )->register_data_controller();

		$this->assertInstanceOf( \OpenBuilder\Widgets\Notes\Data\Controller::class, $manager->get_controllers()['notes'] );
		$routes = array_keys( rest_get_server()->get_routes( 'elementor/v1' ) );
		$this->assertContains( '/elementor/v1/notes', $routes );
		$this->assertContains( '/elementor/v1/notes/users', $routes );
		$this->assertContains( '/elementor/v1/notes/summary', $routes );
		$this->assertContains( '/elementor/v1/notes/read-status', $routes );
	}

	public function test_note_capability_names_are_the_premium_ones() {
		$this->assertSame( Note_Capabilities::all(), Capabilities::all() );
		$this->assertSame( 'read_others_private_notes_elementor-pro', Capabilities::READ_OTHERS_PRIVATE_NOTES );
	}
}
