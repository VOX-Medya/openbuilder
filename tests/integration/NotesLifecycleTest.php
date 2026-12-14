<?php
/**
 * Notes notifications, preferences, privacy tools and document lifecycle.
 *
 * Real notes tables, real users and pages made by the test and removed again. No e-mail leaves the
 * machine: `pre_wp_mail` answers every `wp_mail` call and records it.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Module;
use OpenBuilder\Widgets\Notes\Notifications\User_Mentioned_Notification;
use OpenBuilder\Widgets\Notes\User\Capabilities;
use OpenBuilder\Widgets\Notes\User\Preferences;
use PHPUnit\Framework\TestCase;

/**
 * Lifecycle of Notes: mail, preferences, privacy, deleted users and documents.
 */
class NotesLifecycleTest extends TestCase {

	const BASE = '/elementor/v1/notes';

	private $posts = array();
	private $users = array();
	private $notes = array();
	private $mails = array();
	private $real_mail_attempts = 0;
	private $page;
	private $editor1;
	private $editor2;
	private $editor3;
	private $contributor;

	protected function setUp(): void {
		$this->editor1     = $this->make_user( 'editor' );
		$this->editor2     = $this->make_user( 'editor' );
		$this->editor3     = $this->make_user( 'editor' );
		$this->contributor = $this->make_user( 'contributor' );
		$this->page        = $this->make_post( 'publish', $this->editor1 );

		$this->mails              = array();
		$this->real_mail_attempts = 0;
		add_filter( 'pre_wp_mail', array( $this, 'catch_mail' ), 1, 2 );
		add_action( 'phpmailer_init', array( $this, 'count_real_mail' ) );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'catch_mail' ), 1 );
		remove_action( 'phpmailer_init', array( $this, 'count_real_mail' ) );
		wp_set_current_user( 0 );
		unset( $_POST['_wpnonce'], $_POST[ Preferences::ENABLE_NOTIFICATIONS ] );

		$notes = array_merge( $this->notes, array( 0 ) );
		$posts = array_merge( $this->posts, array( 0 ) );
		$query = Note::query()->with_trashed();
		$query->where(
			static function ( $q ) use ( $notes, $posts ) {
				$q->where_in( 'id', $notes )->or_where_in( 'post_id', $posts );
			}
		)->delete( true );

		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}

		global $wpdb;
		$wpdb->query( 'ALTER TABLE ' . Module::table_name( Module::TABLE_NOTES ) . ' AUTO_INCREMENT = 1' ); // phpcs:ignore

		$this->posts = array();
		$this->users = array();
		$this->notes = array();
	}

	/**
	 * Records a mail and pretends it was sent.
	 */
	public function catch_mail( $return, $atts ) {
		$this->mails[] = $atts;
		return true;
	}

	/**
	 * Counts mails that reached the mailer, which must never happen.
	 */
	public function count_real_mail() {
		++$this->real_mail_attempts;
	}

	// ---------------------------------------------------------------- helpers.

	private function make_user( $role, $with_notes = true ) {
		$id = wp_insert_user(
			array(
				'user_login'   => 'obn04-' . wp_generate_uuid4(),
				'user_nicename' => 'n04-' . wp_generate_password( 10, false ),
				'user_pass'    => wp_generate_password(),
				'user_email'   => 'obn04-' . wp_generate_uuid4() . '@example.invalid',
				'role'         => $role,
				'display_name' => 'N04 ' . $role . ' ' . wp_rand( 1000, 9999 ),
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
				'post_title'  => 'N04 ' . $status,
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
					'content'    => 'N04T note',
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
					'content'    => 'N04T reply',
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


	private function mails_to( $user_id ) {
		$email = get_userdata( $user_id )->user_email;
		return array_values(
			array_filter(
				$this->mails,
				static function ( $mail ) use ( $email ) {
					return in_array( $email, (array) $mail['to'], true );
				}
			)
		);
	}

	private function nicename( $user_id ) {
		return get_userdata( $user_id )->user_nicename;
	}

	private function set_elements( $post_id, array $ids ) {
		$data = array();
		foreach ( $ids as $id ) {
			$data[] = array(
				'id'       => $id,
				'elType'   => 'container',
				'settings' => array(),
				'elements' => array(),
			);
		}
		update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
	}

	private function relation_rows( $user_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', Module::table_name( Module::TABLE_NOTES_USERS_RELATIONS ), $user_id ) ); // phpcs:ignore
	}

	private function note_row( $id ) {
		return Note::query()->with_trashed()->find( $id );
	}

	// ---------------------------------------------------------------- tests.

	public function test_a_mention_sends_one_mail_to_the_mentioned_user_only() {
		$note = $this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );

		$this->assertCount( 1, $this->mails );
		$mail = $this->mails_to( $this->editor2 )[0];
		$this->assertStringContainsString( 'New mention in Note #' . $note['id'], $mail['subject'] );
		$this->assertStringContainsString( 'N04T note', $mail['message'] );
		$this->assertStringContainsString( 'note-id=' . $note['id'], $mail['message'] );
		$this->assertStringNotContainsString( "\n", $mail['subject'] );
		$this->assertSame( array(), $this->mails_to( $this->editor1 ), 'The author is not told about their own note.' );
		$this->assertSame( 0, $this->real_mail_attempts, 'Nothing reached the mailer.' );
		$this->assertStringContainsString( 'text/html', implode( ' ', (array) $mail['headers'] ) );
		$this->assertStringContainsString( 'From:', implode( ' ', (array) $mail['headers'] ) );
	}

	public function test_a_user_who_turned_notifications_off_gets_nothing() {
		update_user_option( $this->editor2, Preferences::ENABLE_NOTIFICATIONS, '0' );
		$this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$this->assertSame( array(), $this->mails );

		update_user_option( $this->editor2, Preferences::ENABLE_NOTIFICATIONS, '1' );
		$this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$this->assertCount( 1, $this->mails_to( $this->editor2 ) );
	}

	public function test_notifications_are_on_by_default() {
		$this->assertTrue( Preferences::are_notifications_enabled( $this->editor2 ) );
		update_user_option( $this->editor2, Preferences::ENABLE_NOTIFICATIONS, '0' );
		$this->assertFalse( Preferences::are_notifications_enabled( $this->editor2 ) );
	}

	public function test_replies_tell_the_people_of_the_thread_but_not_twice() {
		$thread = $this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$this->mails = array();

		// Editor two answers: the author is told, the actor is not.
		$reply = $this->reply( $this->editor2, $thread['id'] );
		$this->assertCount( 1, $this->mails );
		$this->assertStringContainsString( 'New reply in Note #' . $thread['id'], $this->mails_to( $this->editor1 )[0]['subject'] );
		$this->assertSame( array(), $this->mails_to( $this->editor2 ) );

		// Editor one answers and mentions editor three: editor three gets the mention, editor two the reply.
		$this->mails = array();
		$this->reply( $this->editor1, $thread['id'], array( 'mentioned_usernames' => array( $this->nicename( $this->editor3 ) ) ) );
		$this->assertCount( 2, $this->mails );
		$this->assertStringContainsString( 'New mention', $this->mails_to( $this->editor3 )[0]['subject'] );
		$this->assertStringContainsString( 'New reply', $this->mails_to( $this->editor2 )[0]['subject'] );

		// Mentioning a participant in a reply gives them the mention only.
		$this->mails = array();
		$this->reply( $this->editor1, $thread['id'], array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$this->assertCount( 1, $this->mails_to( $this->editor2 ) );
		$this->assertStringContainsString( 'New mention', $this->mails_to( $this->editor2 )[0]['subject'] );
		$this->assertSame( 0, $this->real_mail_attempts );
		unset( $reply );
	}

	public function test_resolving_tells_the_people_of_the_thread() {
		$thread = $this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$this->mails = array();

		list( $status ) = $this->call( $this->editor1, 'PATCH', '/' . $thread['id'], array( 'is_resolved' => true ) );
		$this->assertSame( 200, $status );
		$this->assertCount( 1, $this->mails );
		$this->assertStringContainsString( 'Note #' . $thread['id'] . ' resolved', $this->mails_to( $this->editor2 )[0]['subject'] );
		$this->assertSame( array(), $this->mails_to( $this->editor1 ), 'The one who resolved is not told.' );

		// Reopening does not mail anybody.
		$this->mails = array();
		list( $status ) = $this->call( $this->editor1, 'PATCH', '/' . $thread['id'], array( 'is_resolved' => false ) );
		$this->assertSame( 200, $status );
		$this->assertSame( array(), $this->mails );
	}

	public function test_nobody_gets_a_note_they_cannot_read() {
		// A participant who lost the notes capabilities hears nothing.
		$thread = $this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$user   = new WP_User( $this->editor2 );
		foreach ( Capabilities::basic() as $cap ) {
			$user->remove_cap( $cap );
		}
		$this->mails = array();
		$this->reply( $this->editor1, $thread['id'] );
		$this->assertSame( array(), $this->mails );

		// Private threads and drafts never leave their readers: ask the notification directly.
		$private = $this->note( $this->editor1, $this->page, array( 'is_public' => false ) );
		$model   = Note::query()->find( $private['id'] );
		$actor   = \OpenBuilder\Widgets\Notes\Database\Models\User::from_wp_user( new WP_User( $this->editor1 ) );
		$other   = \OpenBuilder\Widgets\Notes\Database\Models\User::from_wp_user( new WP_User( $this->editor3 ) );
		$notice  = new User_Mentioned_Notification( $model, $actor );
		$this->assertSame( array(), $notice->get_payloads( $other ) );

		// A user without an address is skipped.
		$no_mail = clone $other;
		$no_mail->user_email = '';
		$public  = Note::query()->find( $this->note( $this->editor1, $this->page )['id'] );
		$this->assertSame( array(), ( new User_Mentioned_Notification( $public, $actor ) )->get_payloads( $no_mail ) );
		$this->assertCount( 1, ( new User_Mentioned_Notification( $public, $actor ) )->get_payloads( $other ) );
	}

	public function test_a_user_who_can_no_longer_read_the_page_hears_nothing() {
		$thread = $this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->contributor ) ) ) );
		$this->assertCount( 1, $this->mails_to( $this->contributor ), 'Readable page: the mention arrives.' );

		// The page goes back to draft: a contributor cannot read other people's drafts.
		wp_update_post(
			array(
				'ID'          => $this->page,
				'post_status' => 'draft',
			)
		);
		$this->mails = array();
		$this->reply( $this->editor1, $thread['id'] );
		$this->call( $this->editor1, 'PATCH', '/' . $thread['id'], array( 'is_resolved' => true ) );
		$this->assertSame( array(), $this->mails_to( $this->contributor ) );
	}

	public function test_header_values_cannot_carry_line_breaks() {
		$evil = wp_insert_user(
			array(
				'user_login'    => 'obn04-' . wp_generate_uuid4(),
				'user_nicename' => 'n04-' . wp_generate_password( 10, false ),
				'user_pass'     => wp_generate_password(),
				'user_email'    => 'obn04-' . wp_generate_uuid4() . '@example.invalid',
				'role'          => 'editor',
				'display_name'  => "N04 Evil\r\nBcc: x@example.invalid <b>",
			)
		);
		$this->users[] = $evil;
		( new WP_User( $evil ) )->add_cap( Capabilities::READ_NOTES );
		foreach ( Capabilities::basic() as $cap ) {
			( new WP_User( $evil ) )->add_cap( $cap );
		}

		$this->note( $evil, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$mail = $this->mails_to( $this->editor2 )[0];
		foreach ( (array) $mail['headers'] as $header ) {
			$this->assertDoesNotMatchRegularExpression( '/[\r\n]/', $header );
		}
		$this->assertCount( 2, (array) $mail['headers'], 'Content type and sender only.' );
		$this->assertDoesNotMatchRegularExpression( '/[\r\n]/', $mail['subject'] );
	}

	public function test_the_profile_checkbox_saves_with_a_nonce_and_the_right_permissions() {
		$prefs = new Preferences();
		$_POST['_wpnonce'] = 'bad';
		wp_set_current_user( $this->editor1 );
		$prefs->update_personal_options_settings( $this->editor1 );
		$this->assertTrue( Preferences::are_notifications_enabled( $this->editor1 ), 'A bad nonce changes nothing.' );

		// Unticked: the field is absent.
		$_POST['_wpnonce'] = wp_create_nonce( 'update-user_' . $this->editor1 );
		$prefs->update_personal_options_settings( $this->editor1 );
		$this->assertFalse( Preferences::are_notifications_enabled( $this->editor1 ) );

		$_POST[ Preferences::ENABLE_NOTIFICATIONS ] = '1';
		$prefs->update_personal_options_settings( $this->editor1 );
		$this->assertTrue( Preferences::are_notifications_enabled( $this->editor1 ) );

		// An editor cannot change someone else's preference.
		unset( $_POST[ Preferences::ENABLE_NOTIFICATIONS ] );
		$_POST['_wpnonce'] = wp_create_nonce( 'update-user_' . $this->editor2 );
		$prefs->update_personal_options_settings( $this->editor2 );
		$this->assertTrue( Preferences::are_notifications_enabled( $this->editor2 ) );

		// Nor a user without the notes capability, even for themselves.
		$plain = $this->make_user( 'subscriber', false );
		wp_set_current_user( $plain );
		$_POST['_wpnonce'] = wp_create_nonce( 'update-user_' . $plain );
		$prefs->update_personal_options_settings( $plain );
		$this->assertTrue( Preferences::are_notifications_enabled( $plain ) );

		// The checkbox shows on the profile of someone who may use Notes.
		wp_set_current_user( $this->editor1 );
		ob_start();
		do_action( 'profile_personal_options', new WP_User( $this->editor1 ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'name="' . Preferences::ENABLE_NOTIFICATIONS . '"', $html );
	}

	public function test_personal_data_export_lists_every_note_of_the_person() {
		$thread = $this->note( $this->editor1, $this->page, array( 'content' => 'N04T <b>mine</b> & yours' ) );
		$this->reply( $this->editor2, $thread['id'] );
		$trashed = $this->note( $this->editor1, $this->page );
		Note::query()->where( 'id', '=', (int) $trashed['id'] )->trash();

		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$this->assertArrayHasKey( 'elementor-notes', $exporters );

		$result = call_user_func( $exporters['elementor-notes']['callback'], get_userdata( $this->editor1 )->user_email, 1 );
		$this->assertTrue( $result['done'] );
		$this->assertCount( 2, $result['data'], 'Trashed notes are exported, replies of other people are not.' );
		$this->assertSame( 'elementor-notes-' . $thread['id'], $result['data'][0]['item_id'] );
		$values = wp_list_pluck( $result['data'][0]['data'], 'value', 'name' );
		$this->assertSame( 'N04T <b>mine</b> & yours', $values['Content'] );

		$none = call_user_func( $exporters['elementor-notes']['callback'], 'nobody-' . wp_generate_uuid4() . '@example.invalid', 1 );
		$this->assertSame( array( 'data' => array(), 'done' => true ), $none );
	}

	public function test_personal_data_eraser_anonymises_the_person_and_keeps_the_thread() {
		$thread = $this->note( $this->editor1, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$reply  = $this->reply( $this->editor2, $thread['id'] );
		$mine   = $this->note( $this->editor2, $this->page );
		$this->call( $this->editor2, 'POST', '/read-status', array( 'note_ids' => array( (int) $thread['id'] ), 'is_read' => true ) );

		$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );
		$this->assertArrayHasKey( 'elementor-notes', $erasers );

		$result = call_user_func( $erasers['elementor-notes']['callback'], get_userdata( $this->editor2 )->user_email, 1 );
		$this->assertTrue( $result['items_removed'] );
		$this->assertTrue( $result['done'] );

		foreach ( array( $reply['id'], $mine['id'] ) as $id ) {
			$row = $this->note_row( $id );
			$this->assertNull( $row->author_id );
			$this->assertStringNotContainsString( 'N04T', $row->content );
			$this->assertStringNotContainsString( 'N04', (string) $row->author_display_name );
		}
		$this->assertSame( 0, $this->relation_rows( $this->editor2 ), 'Read marks and mentions of the person are gone.' );

		// The other person's thread is untouched and still opens for everybody.
		$this->assertSame( 'N04T note', $this->note_row( $thread['id'] )->content );
		$this->assertContains( (int) $thread['id'], $this->listed_ids( $this->editor1 ) );
		$this->assertContains( (int) $reply['id'], $this->listed_ids( $this->editor1 ) );

		// Running it again, or for an unknown address, changes nothing.
		$again = call_user_func( $erasers['elementor-notes']['callback'], get_userdata( $this->editor2 )->user_email, 1 );
		$this->assertFalse( $again['items_removed'] );
		$unknown = call_user_func( $erasers['elementor-notes']['callback'], 'nobody-' . wp_generate_uuid4() . '@example.invalid', 1 );
		$this->assertFalse( $unknown['items_removed'] );
	}

	public function test_deleting_a_user_keeps_the_notes_with_the_name() {
		$thread = $this->note( $this->editor3, $this->page, array( 'mentioned_usernames' => array( $this->nicename( $this->editor2 ) ) ) );
		$reply  = $this->reply( $this->editor2, $thread['id'] );
		$name   = get_userdata( $this->editor2 )->display_name;

		wp_set_current_user( $this->editor1 );
		ob_start();
		do_action( 'delete_user_form', wp_get_current_user(), array( $this->editor2 ) );
		$form = ob_get_clean();
		$this->assertStringContainsString( 'has notes/replies', $form );

		ob_start();
		do_action( 'delete_user_form', wp_get_current_user(), array( $this->contributor ) );
		$this->assertSame( '', ob_get_clean(), 'No notice for someone without notes.' );

		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->editor2 );
		$this->users = array_diff( $this->users, array( $this->editor2 ) );

		$row = $this->note_row( $reply['id'] );
		$this->assertNotNull( $row, 'The reply stays.' );
		$this->assertSame( $name, $row->author_display_name );
		$this->assertSame( 'N04T reply', $row->content );
		$this->assertSame( 0, $this->relation_rows( $this->editor2 ) );
		$this->assertNotNull( $this->note_row( $thread['id'] ) );

		// A reply by the deleted user is still listed, as a deleted author.
		$this->assertContains( (int) $reply['id'], $this->listed_ids( $this->editor3 ) );
	}

	public function test_removing_an_element_trashes_its_notes_and_replies() {
		$this->set_elements( $this->page, array( 'abc1234', 'zzz9999' ) );
		$keep   = $this->note( $this->editor1, $this->page, array( 'element_id' => 'abc1234' ) );
		$gone   = $this->note( $this->editor1, $this->page, array( 'element_id' => 'zzz9999' ) );
		$answer = $this->reply( $this->editor2, $gone['id'], array( 'element_id' => 'zzz9999' ) );
		$other  = $this->make_post( 'publish', $this->editor1 );
		$other_note = $this->note( $this->editor1, $other, array( 'element_id' => 'zzz9999' ) );

		$this->set_elements( $this->page, array( 'abc1234' ) );

		$this->assertSame( Note::STATUS_PUBLISH, $this->note_row( $keep['id'] )->status );
		$this->assertSame( Note::STATUS_TRASH, $this->note_row( $gone['id'] )->status );
		$this->assertSame( Note::STATUS_TRASH, $this->note_row( $answer['id'] )->status );
		$this->assertSame( Note::STATUS_PUBLISH, $this->note_row( $other_note['id'] )->status, 'Other pages are untouched.' );
	}

	public function test_empty_or_deleted_page_data_keeps_every_note() {
		$this->set_elements( $this->page, array( 'abc1234' ) );
		$note = $this->note( $this->editor1, $this->page, array( 'element_id' => 'abc1234' ) );

		update_post_meta( $this->page, '_elementor_data', '[]' );
		$this->assertSame( Note::STATUS_PUBLISH, $this->note_row( $note['id'] )->status );

		delete_post_meta( $this->page, '_elementor_data' );
		$this->assertSame( Note::STATUS_PUBLISH, $this->note_row( $note['id'] )->status );
	}

	public function test_a_revision_or_an_unrelated_meta_never_deletes_notes() {
		$this->set_elements( $this->page, array( 'abc1234' ) );
		$note = $this->note( $this->editor1, $this->page, array( 'element_id' => 'abc1234' ) );

		$revision = wp_insert_post(
			array(
				'post_type'   => 'revision',
				'post_status' => 'inherit',
				'post_parent' => $this->page,
				'post_name'   => $this->page . '-revision-v1',
				'post_title'  => 'N04 revision',
			)
		);
		$this->posts[] = $revision;
		// `update_post_meta` would redirect a revision to its parent, so write the revision's own meta.
		update_metadata( 'post', $revision, '_elementor_data', '[]' );
		update_metadata( 'post', $revision, '_elementor_data', '[1]' );
		update_post_meta( $this->page, '_elementor_page_settings', array( 'x' => 1 ) );

		$this->assertNotNull( $this->note_row( $note['id'] ) );
	}

	public function test_trashing_restoring_and_deleting_a_page_moves_its_notes() {
		$thread = $this->note( $this->editor1, $this->page );
		$reply  = $this->reply( $this->editor2, $thread['id'] );

		wp_trash_post( $this->page );
		$this->assertSame( Note::STATUS_TRASH, $this->note_row( $thread['id'] )->status );
		$this->assertSame( Note::STATUS_TRASH, $this->note_row( $reply['id'] )->status );
		$this->assertNotContains( (int) $thread['id'], $this->listed_ids( $this->editor1 ) );

		wp_untrash_post( $this->page );
		$this->assertSame( Note::STATUS_PUBLISH, $this->note_row( $thread['id'] )->status );
		$this->assertSame( Note::STATUS_PUBLISH, $this->note_row( $reply['id'] )->status );

		wp_delete_post( $this->page, true );
		$this->assertNull( $this->note_row( $thread['id'] ) );
		$this->assertNull( $this->note_row( $reply['id'] ) );
		$this->assertSame( 0, $this->count_relations_of( array( $thread['id'], $reply['id'] ) ) );
	}

	private function count_relations_of( array $note_ids ) {
		global $wpdb;
		$ids = implode( ',', array_map( 'intval', $note_ids ) );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE note_id IN (' . $ids . ')', Module::table_name( Module::TABLE_NOTES_USERS_RELATIONS ) ) ); // phpcs:ignore
	}

	public function test_the_hooks_are_registered_once() {
		$own = static function ( $hook, $class ) {
			$found = 0;
			foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks as $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof $class ) {
						++$found;
					}
				}
			}
			return $found;
		};

		$this->assertSame( 1, $own( 'openbuilder/notes/created', \OpenBuilder\Widgets\Notes\Notifications\Listener::class ) );
		$this->assertSame( 1, $own( 'openbuilder/notes/updated', \OpenBuilder\Widgets\Notes\Notifications\Listener::class ) );
		$this->assertSame( 1, $own( 'wp_privacy_personal_data_erasers', \OpenBuilder\Widgets\Notes\User\Personal_Data::class ) );
		$this->assertSame( 1, $own( 'updated_post_meta', \OpenBuilder\Widgets\Notes\Document_Events::class ) );
	}
}
