<?php
/**
 * Notes interface: who gets the script, what the page config holds, the note link page.
 *
 * The click-by-click behaviour (pins, anchoring, replies, resolve, editor preview) is
 * checked in a real browser; see the N03 findings.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Module;
use OpenBuilder\Widgets\Notes\Ui\Admin_Page;
use OpenBuilder\Widgets\Notes\Ui\Frontend;
use OpenBuilder\Widgets\Notes\User\Capabilities;
use PHPUnit\Framework\TestCase;

/**
 * Interface loading and the note link page.
 */
class NotesInterfaceTest extends TestCase {

	/**
	 * Users made by a test.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Notes made by a test.
	 *
	 * @var int[]
	 */
	private $notes = array();

	/**
	 * Posts made by a test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function tearDown(): void {
		wp_set_current_user( 0 );
		wp_dequeue_script( Frontend::HANDLE );
		wp_deregister_script( Frontend::HANDLE );
		wp_dequeue_style( Frontend::HANDLE );
		wp_deregister_style( Frontend::HANDLE );

		if ( $this->notes ) {
			Note::query()->with_trashed()->where_in( 'id', $this->notes )->delete( true );
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		global $wpdb;
		$wpdb->query( 'ALTER TABLE ' . Module::table_name( Module::TABLE_NOTES ) . ' AUTO_INCREMENT = 1' ); // phpcs:ignore

		$this->users = array();
		$this->notes = array();
		$this->posts = array();
	}

	private function user( $role, $notes = true ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'obn03-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'user_email' => 'obn03-' . wp_generate_uuid4() . '@example.invalid',
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		if ( $notes ) {
			$user = new WP_User( $id );
			foreach ( Capabilities::basic() as $cap ) {
				$user->add_cap( $cap );
			}
		}
		return $id;
	}

	private function loaded() {
		( new Frontend() )->enqueue();
		return wp_script_is( Frontend::HANDLE, 'enqueued' ) || wp_style_is( Frontend::HANDLE, 'enqueued' );
	}

	public function test_visitors_and_users_without_notes_access_get_nothing() {
		wp_set_current_user( 0 );
		$this->assertFalse( $this->loaded() );

		$bar = new class() {
			public $nodes = array();

			public function add_node( $node ) {
				$this->nodes[] = $node;
			}
		};
		( new Frontend() )->add_admin_bar_node( $bar );
		$this->assertSame( array(), $bar->nodes );

		wp_set_current_user( $this->user( 'subscriber', false ) );
		$this->assertFalse( $this->loaded() );
		wp_set_current_user( $this->user( 'editor', false ) );
		$this->assertFalse( $this->loaded() );
		( new Frontend() )->add_admin_bar_node( $bar );
		$this->assertSame( array(), $bar->nodes );
	}

	public function test_a_user_with_notes_access_gets_the_script_the_style_and_a_clean_config() {
		$id = $this->user( 'editor' );
		wp_set_current_user( $id );

		$this->assertTrue( $this->loaded() );
		$this->assertTrue( wp_script_is( Frontend::HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_style_is( Frontend::HANDLE, 'enqueued' ) );

		$before = wp_scripts()->get_data( Frontend::HANDLE, 'before' );
		$inline = implode( "\n", (array) $before );
		$this->assertStringContainsString( 'window.openbuilderNotes', $inline );
		$this->assertStringContainsString( 'elementor\/v1\/notes', $inline );
		$this->assertStringNotContainsString( wp_get_current_user()->user_email, $inline );
		$this->assertStringNotContainsString( wp_get_current_user()->user_login, $inline );

		$config = ( new Frontend() )->get_config();
		$this->assertSame( $id, $config['userId'] );
		$this->assertTrue( $config['canCreate'] );
		$this->assertSame( 1, wp_verify_nonce( $config['nonce'], 'wp_rest' ) );
		$this->assertArrayHasKey( 'url', $config['route'] );
		$this->assertArrayNotHasKey( 'notes', $config );

		$bar = new class() {
			public $nodes = array();

			public function add_node( $node ) {
				$this->nodes[] = $node;
			}
		};
		( new Frontend() )->add_admin_bar_node( $bar );
		$this->assertSame( 'openbuilder_notes', $bar->nodes[0]['id'] );
	}

	public function test_a_reader_without_the_create_capability_gets_a_read_only_interface() {
		$id   = $this->user( 'editor', false );
		$user = new WP_User( $id );
		$user->add_cap( Capabilities::READ_NOTES );
		wp_set_current_user( $id );

		$this->assertTrue( $this->loaded() );
		$this->assertFalse( ( new Frontend() )->get_config()['canCreate'] );
	}

	public function test_the_editor_gets_the_notes_menu_entry_only_for_notes_users() {
		$menu = static function () {
			wp_dequeue_script( 'openbuilder-notes-menu' );
			( new Frontend() )->enqueue_editor();
			return wp_script_is( 'openbuilder-notes-menu', 'enqueued' );
		};

		wp_set_current_user( $this->user( 'editor', false ) );
		$this->assertFalse( $menu() );

		wp_set_current_user( $this->user( 'editor' ) );
		$this->assertTrue( $menu() );
		$this->assertContains( 'elementor-v2-editor-app-bar', wp_scripts()->registered['openbuilder-notes-menu']->deps );
		wp_dequeue_script( 'openbuilder-notes-menu' );
	}

	public function test_the_load_filter_can_switch_the_interface_off() {
		wp_set_current_user( $this->user( 'editor' ) );
		$off = static function () {
			return false;
		};
		add_filter( 'openbuilder/notes/load_interface', $off );
		$this->assertFalse( $this->loaded() );
		remove_filter( 'openbuilder/notes/load_interface', $off );
	}

	public function test_the_module_stands_down_for_the_premium_add_on() {
		global $wp_filter;
		$count = static function () use ( &$wp_filter ) {
			return isset( $wp_filter['wp_enqueue_scripts'] ) ? count( $wp_filter['wp_enqueue_scripts']->callbacks[10] ) : 0;
		};
		$before = $count();

		$on = static function () {
			return true;
		};
		add_filter( 'openbuilder/notes/stand_down', $on );
		( new Module() )->register();
		remove_filter( 'openbuilder/notes/stand_down', $on );

		$this->assertSame( $before, $count() );
		$this->assertGreaterThan( 0, $before );
	}

	public function test_the_note_link_page_checks_the_note_before_it_redirects() {
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => 'N03 test page',
			)
		);
		$this->posts[] = $page;

		$author = $this->user( 'editor' );
		$other  = $this->user( 'editor' );
		$no_one = $this->user( 'editor', false );

		$private = Note::query()->insert(
			array(
				'post_id'          => $page,
				'element_id'       => 'abc1234',
				'author_id'        => $author,
				'content'          => 'N03 private',
				'is_public'        => 0,
				'route_url'        => '/?p=' . $page,
				'position'         => '{"x":1,"y":1}',
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
				'updated_at'       => gmdate( 'Y-m-d H:i:s' ),
				'last_activity_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		$this->notes[] = $private;

		$admin_page = new Admin_Page();

		$this->assertSame( 'site', $admin_page->resolve( '', $author )['status'] );
		$this->assertSame( 'site', $admin_page->resolve( 'abc', $author )['status'] );
		$this->assertSame( 'missing', $admin_page->resolve( 99999999, $author )['status'] );
		$this->assertSame( 'forbidden', $admin_page->resolve( $private, $other )['status'] );
		$this->assertSame( 'forbidden', $admin_page->resolve( $private, $no_one )['status'] );
		$this->assertSame( 'forbidden', $admin_page->resolve( $private, 0 )['status'] );

		$result = $admin_page->resolve( $private, $author );
		$this->assertSame( 'redirect', $result['status'] );
		$this->assertStringStartsWith( home_url( '/' ), $result['url'] );
		$this->assertStringContainsString( '#e:run:notes/open?{"id":' . $private . '}', $result['url'] );

		// A forbidden answer carries no detail of the note.
		$this->assertStringNotContainsString( 'N03 private', wp_json_encode( $admin_page->resolve( $private, $other ) ) );
	}

	public function test_the_script_never_writes_server_text_as_html() {
		$source = file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/notes/notes.js' );

		$this->assertNotFalse( $source );
		$this->assertSame( 1, substr_count( $source, 'innerHTML' ), 'innerHTML only decodes entities into a detached textarea.' );
		foreach ( array( 'insertAdjacentHTML', 'document.write', 'eval(', 'outerHTML', 'new Function' ) as $forbidden ) {
			$this->assertStringNotContainsString( $forbidden, $source );
		}
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/js/notes/notes.min.js' );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/css/notes.min.css' );
	}
}
