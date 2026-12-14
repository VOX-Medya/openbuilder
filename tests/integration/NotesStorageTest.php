<?php
/**
 * Notes storage: tables, migrations and models stay compatible with the premium add-on's Notes data.
 *
 * Nothing here touches the site's own Notes tables or its version option. Every test works on
 * tables with a private prefix (`wp_obn01_`) through a copy of the database connection, and on
 * a private version option. Data the premium add-on would have made is created by replaying
 * the SQL its own migrations run, in its order.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Notes\Database\Migrations\Initial;
use OpenBuilder\Widgets\Notes\Database\Models\Note;
use OpenBuilder\Widgets\Notes\Database\Models\Note_Summary;
use OpenBuilder\Widgets\Notes\Database\Note_Capabilities;
use OpenBuilder\Widgets\Notes\Database\Notes_Database_Updater;
use OpenBuilder\Widgets\Notes\Module;
use OpenBuilder\Widgets\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Storage of Notes.
 */
class NotesStorageTest extends TestCase {

	const PREFIX = 'wp_obn01_';
	const OPTION = 'obn01_test_notes_db_version';

	/**
	 * Connection with the private prefix.
	 *
	 * @var \wpdb
	 */
	private $db;

	/**
	 * Notes capabilities of the administrator role before the test.
	 *
	 * @var array
	 */
	private $admin_caps = array();

	/**
	 * Users made by a test.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Modules the simulated site has switched off.
	 *
	 * @var string[]
	 */
	private $disabled = array();

	protected function setUp(): void {
		global $wpdb;

		// Its own connection: a clone would share the result handle of the global one.
		$this->db = new \wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
		$this->db->set_prefix( $wpdb->base_prefix );
		$this->db->prefix = self::PREFIX;
		$this->drop_test_tables();
		delete_option( self::OPTION );

		$admin = get_role( 'administrator' );
		foreach ( Note_Capabilities::all() as $cap ) {
			$this->admin_caps[ $cap ] = $admin && isset( $admin->capabilities[ $cap ] ) ? $admin->capabilities[ $cap ] : null;
		}
	}

	protected function tearDown(): void {
		remove_all_filters( 'pre_option_' . \OpenBuilder\Modules::OPTION );
		remove_all_filters( 'openbuilder/notes/stand_down' );
		$this->disabled = array();
		Registry::reset();

		$this->drop_test_tables();
		delete_option( self::OPTION );
		delete_option( self::OPTION . '_lock' );

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( $this->admin_caps as $cap => $had ) {
				if ( null === $had ) {
					$admin->remove_cap( $cap );
				} elseif ( empty( $admin->capabilities[ $cap ] ) ) {
					$admin->add_cap( $cap, (bool) $had );
				}
			}
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		$this->users = array();
	}

	public function disabled_modules() {
		return $this->disabled;
	}

	/**
	 * Drops the tables with the private prefix, and only those.
	 */
	private function drop_test_tables() {
		global $wpdb;
		$like = $wpdb->esc_like( self::PREFIX ) . '%';
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) ) as $table ) {
			if ( 0 === strpos( $table, self::PREFIX ) ) {
				$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore
			}
		}
	}

	private function updater( $db = null ) {
		return new Notes_Database_Updater( $db ? $db : $this->db, self::OPTION );
	}

	/**
	 * Replays the SQL of the premium add-on's migrations 1 to $version on the private prefix.
	 *
	 * @param int $version Highest migration to replay (1 to 5). Migration 2 only changes roles.
	 */
	private function replay_pro( $version = 5, $prefix = self::PREFIX ) {
		global $wpdb;
		$notes     = $prefix . 'e_notes';
		$relations = $prefix . 'e_notes_users_relations';
		$collate   = $wpdb->get_charset_collate();

		$statements = array(
			"CREATE TABLE `{$notes}` (`id` bigint(20) unsigned auto_increment primary key, `route_url` text null comment \"Clean url where the note was created.\", `route_title` varchar(255) null, `post_id` bigint(20) unsigned null, `element_id` varchar(60) null comment \"The Elementor element ID the note is attached to.\", `parent_id` bigint(20) unsigned default 0 not null, `author_id` bigint(20) unsigned null, `status` varchar(20) default \"publish\" not null, `content` longtext null, `is_resolved` tinyint(1) default 0 not null, `is_public` tinyint(1) default 1 not null, `last_activity_at` datetime null, `created_at` datetime not null, `updated_at` datetime not null) {$collate};",
			"ALTER TABLE `{$notes}` ADD INDEX `route_url_index` (`route_url` (191)), ADD INDEX `post_id_index` (`post_id`), ADD INDEX `element_id_index` (`element_id`), ADD INDEX `parent_id_index` (`parent_id`), ADD INDEX `author_id_index` (`author_id`), ADD INDEX `status_index` (`status`), ADD INDEX `is_resolved_index` (`is_resolved`), ADD INDEX `is_public_index` (`is_public`), ADD INDEX `created_at_index` (`created_at`), ADD INDEX `updated_at_index` (`updated_at`), ADD INDEX `last_activity_at_index` (`last_activity_at`);",
			"CREATE TABLE `{$relations}` (`id` bigint(20) unsigned auto_increment primary key, `type` varchar(60) not null comment \"The relation type between user and note (e.g mention, watch, read).\", `note_id` bigint(20) unsigned not null, `user_id` bigint(20) unsigned not null, `created_at` datetime not null, `updated_at` datetime not null) {$collate};",
			"ALTER TABLE `{$relations}` ADD INDEX `type_index` (`type`), ADD INDEX `note_id_index` (`note_id`), ADD INDEX `user_id_index` (`user_id`);",
		);
		if ( $version >= 3 ) {
			$statements[] = "ALTER TABLE `{$notes}` ADD COLUMN `author_display_name` varchar(250) null comment \"Save the author name when the author was deleted.\" AFTER `author_id`;";
		}
		if ( $version >= 4 ) {
			$statements[] = "ALTER TABLE `{$notes}` ADD COLUMN `route_post_id` bigint(20) unsigned null comment \"The post id of the route that the note was created on.\" AFTER `route_title`;";
		}
		if ( $version >= 5 ) {
			$statements[] = "ALTER TABLE `{$notes}` ADD COLUMN `position` text null comment \"A JSON string that represents the position of the note inside the element in percentages. e.g. {x:10, y:15}\" AFTER `status`;";
		}

		foreach ( $statements as $sql ) {
			$this->assertNotFalse( $wpdb->query( $sql ), $wpdb->last_error ); // phpcs:ignore
		}
	}

	/**
	 * Makes rows like the premium add-on does: a thread with a reply, mentions and read marks.
	 * IDs are not consecutive and the position, route post and author name are filled.
	 */
	private function seed_pro_rows( $version = 5 ) {
		global $wpdb;
		$notes     = self::PREFIX . 'e_notes';
		$relations = self::PREFIX . 'e_notes_users_relations';

		$thread = array(
			'id'               => 41,
			'route_url'        => '/pricing?plan=pro',
			'route_title'      => 'Pricing',
			'post_id'          => 912001,
			'element_id'       => 'a1b2c3d',
			'parent_id'        => 0,
			'author_id'        => 7,
			'status'           => 'publish',
			'content'          => 'Move this <b>button</b> up',
			'is_resolved'      => 0,
			'is_public'        => 1,
			'last_activity_at' => '2026-03-02 10:05:00',
			'created_at'       => '2026-03-02 10:00:00',
			'updated_at'       => '2026-03-02 10:05:00',
		);
		$reply  = array(
			'id'               => 57,
			'route_url'        => '/pricing?plan=pro',
			'route_title'      => 'Pricing',
			'post_id'          => 912001,
			'element_id'       => 'a1b2c3d',
			'parent_id'        => 41,
			'author_id'        => 8,
			'status'           => 'publish',
			'content'          => 'Done',
			'is_resolved'      => 0,
			'is_public'        => 1,
			'last_activity_at' => '2026-03-02 10:05:00',
			'created_at'       => '2026-03-02 10:05:00',
			'updated_at'       => '2026-03-02 10:05:00',
		);
		$private = array(
			'id'               => 90,
			'route_url'        => '/about',
			'route_title'      => 'About',
			'post_id'          => 912002,
			'element_id'       => null,
			'parent_id'        => 0,
			'author_id'        => 7,
			'status'           => 'publish',
			'content'          => 'Private thought',
			'is_resolved'      => 1,
			'is_public'        => 0,
			'last_activity_at' => '2026-03-03 08:00:00',
			'created_at'       => '2026-03-03 08:00:00',
			'updated_at'       => '2026-03-03 08:00:00',
		);

		if ( $version >= 3 ) {
			$thread['author_display_name'] = 'Deleted Author';
		}
		if ( $version >= 4 ) {
			$thread['route_post_id'] = 912001;
			$reply['route_post_id']  = 912001;
		}
		if ( $version >= 5 ) {
			$thread['position'] = '{"x":10,"y":15}';
		}

		foreach ( array( $thread, $reply, $private ) as $row ) {
			$this->assertNotFalse( $wpdb->insert( $notes, $row ), $wpdb->last_error );
		}

		$relation_rows = array(
			array( 5, 'read', 41, 7 ),
			array( 9, 'mention', 41, 8 ),
			array( 23, 'read', 57, 8 ),
			array( 24, 'mention', 57, 7 ),
		);
		foreach ( $relation_rows as $row ) {
			$this->assertNotFalse(
				$wpdb->insert(
					$relations,
					array(
						'id'         => $row[0],
						'type'       => $row[1],
						'note_id'    => $row[2],
						'user_id'    => $row[3],
						'created_at' => '2026-03-02 10:00:00',
						'updated_at' => '2026-03-02 10:00:00',
					)
				),
				$wpdb->last_error
			);
		}
	}

	/**
	 * Everything stored in the two tables, in a form that can be compared.
	 */
	private function dump( $prefix = self::PREFIX ) {
		global $wpdb;
		return array(
			'notes'     => $wpdb->get_results( "SELECT * FROM `{$prefix}e_notes` ORDER BY id", ARRAY_A ), // phpcs:ignore
			'relations' => $wpdb->get_results( "SELECT * FROM `{$prefix}e_notes_users_relations` ORDER BY id", ARRAY_A ), // phpcs:ignore
		);
	}

	/**
	 * Columns and indexes of both tables, in order, with the prefix removed from the names.
	 */
	private function schema( $prefix ) {
		global $wpdb;
		$out = array();
		foreach ( array( 'e_notes', 'e_notes_users_relations' ) as $table ) {
			$out[ $table ] = array(
				'columns' => $wpdb->get_results( "SHOW FULL COLUMNS FROM `{$prefix}{$table}`", ARRAY_A ), // phpcs:ignore
				'indexes' => array_map(
					static function ( $row ) {
						return array( $row['Key_name'], $row['Seq_in_index'], $row['Column_name'], $row['Sub_part'], $row['Non_unique'] );
					},
					$wpdb->get_results( "SHOW INDEX FROM `{$prefix}{$table}`", ARRAY_A ) // phpcs:ignore
				),
			);
		}
		return $out;
	}

	private function auto_increment( $table ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
	}

	public function test_fresh_install_has_the_premium_add_ons_schema() {
		global $wpdb;
		// A table whose name only matches the real one when "_" is read as a wildcard must not count as the real table.
		$wpdb->query( 'CREATE TABLE `wp_obn01_eXnotes` (id int)' ); // phpcs:ignore

		$updater = $this->updater();
		$this->assertTrue( $updater->up() );
		$this->assertSame( '', $updater->get_last_error() );
		$this->assertSame( 5, (int) get_option( self::OPTION ) );
		$this->assertSame( '', $wpdb->last_error );

		// The reference: what the premium add-on's own statements build under another prefix.
		$this->replay_pro( 5, 'wp_obn01_pro_' );
		$this->assertSame( $this->schema( 'wp_obn01_pro_' ), $this->schema( self::PREFIX ) );

		$admin = get_role( 'administrator' );
		foreach ( Note_Capabilities::all() as $cap ) {
			$this->assertNotEmpty( $admin->capabilities[ $cap ], $cap );
		}
	}

	public function test_up_to_date_premium_data_is_left_alone() {
		$this->replay_pro();
		$this->seed_pro_rows();
		update_option( self::OPTION, 5 );

		$before = $this->dump();
		$schema = $this->schema( self::PREFIX );
		$auto   = $this->auto_increment( self::PREFIX . 'e_notes' );

		$this->assertTrue( $this->updater()->up() );

		$this->assertSame( $before, $this->dump() );
		$this->assertSame( $schema, $this->schema( self::PREFIX ) );
		$this->assertGreaterThanOrEqual( $auto, $this->auto_increment( self::PREFIX . 'e_notes' ) );
		$this->assertSame( 5, (int) get_option( self::OPTION ) );
	}

	public function test_missing_version_option_with_existing_tables_keeps_every_row() {
		global $wpdb;
		$this->replay_pro();
		$this->seed_pro_rows();
		$this->assertFalse( get_option( self::OPTION ) );

		$before = $this->dump();
		$schema = $this->schema( self::PREFIX );

		$updater = $this->updater();
		$this->assertTrue( $updater->up() );

		$this->assertSame( '', $updater->get_last_error() );
		$this->assertSame( '', $wpdb->last_error );
		$this->assertSame( $before, $this->dump() );
		$this->assertSame( $schema, $this->schema( self::PREFIX ) );
		$this->assertSame( 5, (int) get_option( self::OPTION ) );
	}

	/**
	 * @dataProvider older_versions
	 */
	public function test_older_premium_tables_are_brought_forward( $version ) {
		$this->replay_pro( $version );
		$this->seed_pro_rows( $version );
		update_option( self::OPTION, $version );

		$before = $this->dump();

		$this->assertTrue( $this->updater()->up() );

		$this->replay_pro( 5, 'wp_obn01_pro_' );
		$this->assertSame( $this->schema( 'wp_obn01_pro_' ), $this->schema( self::PREFIX ) );
		$this->assertSame( 5, (int) get_option( self::OPTION ) );

		// Every old value is still there; new columns are empty.
		$after = $this->dump();
		$this->assertSame( $before['relations'], $after['relations'] );
		foreach ( $before['notes'] as $index => $old ) {
			foreach ( $old as $column => $value ) {
				$this->assertSame( $value, $after['notes'][ $index ][ $column ], "{$column} of note {$old['id']}" );
			}
		}
		foreach ( array( 'author_display_name', 'route_post_id', 'position' ) as $column ) {
			if ( ! array_key_exists( $column, $before['notes'][0] ) ) {
				$this->assertNull( $after['notes'][0][ $column ] );
			}
		}
	}

	public function older_versions() {
		return array(
			'premium version 1' => array( 1 ),
			'premium version 3' => array( 3 ),
			'premium version 4' => array( 4 ),
		);
	}

	public function test_running_the_migrations_twice_changes_nothing() {
		global $wpdb;
		$updater = $this->updater();
		$this->assertTrue( $updater->up() );
		$this->seed_pro_rows();

		$before = $this->dump();
		$schema = $this->schema( self::PREFIX );

		$this->assertTrue( $updater->up() );
		$this->assertTrue( $updater->up( true ) );
		$this->assertTrue( $this->updater()->up( true ) );

		$this->assertSame( '', $wpdb->last_error );
		$this->assertSame( $before, $this->dump() );
		$this->assertSame( $schema, $this->schema( self::PREFIX ) );
		$this->assertSame( 5, (int) get_option( self::OPTION ) );
	}

	public function test_a_newer_saved_version_is_never_lowered() {
		$this->replay_pro();
		update_option( self::OPTION, 9 );
		$before = $this->dump();

		$this->assertTrue( $this->updater()->up() );
		$this->assertTrue( $this->updater()->up( true ) );

		$this->assertSame( 9, (int) get_option( self::OPTION ) );
		$this->assertSame( $before, $this->dump() );
	}

	public function test_a_failed_step_keeps_the_version_of_the_last_good_step() {
		$failing = new class( $this->db, self::OPTION ) extends Notes_Database_Updater {
			public $fail = true;

			protected function get_migrations() {
				$migrations = parent::get_migrations();
				if ( $this->fail ) {
					$migrations[3] = new class( $this->wpdb ) extends \OpenBuilder\Widgets\Notes\Database\Base_Migration {
						public function up() {
							$this->run( 'ALTER TABLE `wp_obn01_no_such_table` ADD COLUMN `x` int' );
						}
					};
				}
				return $migrations;
			}
		};

		$this->assertFalse( $failing->up() );
		$this->assertNotSame( '', $failing->get_last_error() );
		$this->assertSame( 2, (int) get_option( self::OPTION ) );
		$this->assertSame( array(), array_values( array_filter( wp_list_pluck( $this->db->get_results( 'SHOW COLUMNS FROM `wp_obn01_e_notes`', ARRAY_A ), 'Field' ), static function ( $f ) {
			return in_array( $f, array( 'author_display_name', 'route_post_id', 'position' ), true );
		} ) ) );

		$failing->fail = false;
		$this->assertTrue( $failing->up() );
		$this->assertSame( 5, (int) get_option( self::OPTION ) );
	}

	public function test_only_one_request_runs_the_migrations() {
		$updater = $this->updater();
		add_option( self::OPTION . '_lock', time(), '', false );

		$updater->maybe_up();
		$this->assertFalse( get_option( self::OPTION ), 'A fresh lock means another request is migrating.' );

		update_option( self::OPTION . '_lock', time() - 3 * MINUTE_IN_SECONDS );
		$updater->maybe_up();
		$this->assertSame( 5, (int) get_option( self::OPTION ) );
		$this->assertFalse( get_option( self::OPTION . '_lock' ), 'The lock is released.' );
	}

	public function test_nothing_in_the_module_can_drop_or_empty_a_table() {
		$sources = '';
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( OPENBUILDER_PATH . 'src/Widgets/Notes', FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'php' === $file->getExtension() ) {
				$sources .= file_get_contents( $file->getPathname() );
			}
		}
		$this->assertDoesNotMatchRegularExpression( '/\b(DROP\s+(TABLE|COLUMN|INDEX)|TRUNCATE|DROP_TABLE|drop_table)\b/i', $sources );
		$this->assertStringNotContainsString( 'register_uninstall_hook', $sources );
		$this->assertStringNotContainsString( 'public function down', $sources );
	}

	public function test_module_switch_and_stand_down() {
		global $wpdb, $wp_filter;

		add_filter( 'pre_option_' . \OpenBuilder\Modules::OPTION, array( $this, 'disabled_modules' ) );

		Registry::reset();
		$this->assertArrayHasKey( 'Notes', Registry::families(), 'On by default.' );
		$this->assertContains( Module::class, Registry::families()['Notes']['boot'] );

		$this->disabled = array( 'notes' );
		Registry::reset();
		$this->assertArrayNotHasKey( 'Notes', Registry::families(), 'Off: the family does not load, so nothing registers.' );

		$this->disabled = array();
		Registry::reset();
		$this->assertArrayHasKey( 'Notes', Registry::families(), 'On again.' );

		// While the premium add-on runs, the module registers nothing and defines no tables.
		$count = isset( $wp_filter['init'] ) && isset( $wp_filter['init']->callbacks[5] ) ? count( $wp_filter['init']->callbacks[5] ) : 0;
		add_filter( 'openbuilder/notes/stand_down', '__return_true' );
		( new Module() )->register();
		$after = isset( $wp_filter['init'] ) && isset( $wp_filter['init']->callbacks[5] ) ? count( $wp_filter['init']->callbacks[5] ) : 0;
		$this->assertSame( $count, $after );
		remove_all_filters( 'openbuilder/notes/stand_down' );

		// Defining the tables again never repeats a name.
		$module = new Module();
		$module->define_tables();
		$module->define_tables();
		$this->assertSame( array(), array_diff_key( array_count_values( $wpdb->tables ), array_filter( array_count_values( $wpdb->tables ), static function ( $n ) {
			return 1 === $n;
		} ) ) );
		$this->assertSame( $wpdb->prefix . 'e_notes', $wpdb->e_notes );
	}

	public function test_switching_the_module_off_leaves_data_and_version_alone() {
		$this->replay_pro();
		$this->seed_pro_rows();
		update_option( self::OPTION, 5 );
		$before = $this->dump();

		add_filter( 'pre_option_' . \OpenBuilder\Modules::OPTION, array( $this, 'disabled_modules' ) );
		$this->disabled = array( 'notes' );
		Registry::reset();
		$this->assertFalse( ( new \OpenBuilder\Modules() )->is_active( 'notes' ) );
		$this->assertSame( $before, $this->dump() );
		$this->assertSame( 5, (int) get_option( self::OPTION ) );

		$this->disabled = array();
		Registry::reset();
		$this->assertTrue( ( new \OpenBuilder\Modules() )->is_active( 'notes' ) );
		$this->assertTrue( $this->updater()->up() );
		$this->assertSame( $before, $this->dump() );
	}

	public function test_model_reads_premium_rows() {
		$this->replay_pro();
		$this->seed_pro_rows();

		$note = Note::query( $this->db )->find( 41 );
		$this->assertInstanceOf( Note::class, $note );
		$this->assertSame( 41, $note->id );
		$this->assertSame( array( 'x' => 10, 'y' => 15 ), $note->position );
		$this->assertTrue( $note->is_public );
		$this->assertFalse( $note->is_resolved );
		$this->assertSame( 912001, $note->route_post_id );
		$this->assertSame( 'Deleted Author', $note->author_display_name );
		$this->assertSame( '2026-03-02T10:00:00+00:00', $note->created_at->format( 'c' ) );
		$this->assertTrue( $note->is_thread() );

		$json = $note->jsonSerialize();
		$this->assertSame( '2026-03-02T10:05:00+00:00', $json['last_activity_at'] );
		$this->assertSame( array(), $json['replies'] );
		$this->assertArrayNotHasKey( 'connection', $json );

		$summary = Note_Summary::query( $this->db )->get();
		$this->assertCount( 2, $summary );
	}

	public function test_replies_readers_and_read_state() {
		$this->replay_pro();
		$this->seed_pro_rows();
		$user = $this->make_user( 'subscriber' );

		// A user row for the readers: reuse IDs 7 and 8 only through relations, so make real readers.
		$notes = Note::query( $this->db )
			->only_threads()
			->with_replies()
			->with_replies_count()
			->with_is_read( 7 )
			->with_unread_replies_count( 7 )
			->order_by( 'id' )
			->get();

		$this->assertSame( array( 41, 90 ), wp_list_pluck( $notes, 'id' ) );
		$this->assertSame( 1, $notes[0]->replies_count );
		$this->assertCount( 1, $notes[0]->replies );
		$this->assertSame( 57, $notes[0]->replies[0]->id );
		$this->assertTrue( $notes[0]->is_read, 'User 7 read thread 41.' );
		$this->assertFalse( $notes[1]->is_read );
		$this->assertSame( 1, $notes[0]->unread_replies_count, 'User 7 did not read reply 57.' );

		$unread = Note::query( $this->db )->only_threads()->only_unread( 8 )->order_by( 'id' )->get();
		$this->assertSame( array( 41, 90 ), wp_list_pluck( $unread, 'id' ), 'User 8 read neither thread; reply 57 was read.' );

		$this->assertNotNull( $user );
	}

	public function test_visibility_trash_restore_and_delete_with_relations() {
		$this->replay_pro();
		$this->seed_pro_rows();

		$subscriber = $this->make_user( 'subscriber' );

		$visible = Note::query( $this->db )->only_threads()->only_visible( $subscriber )->get();
		$this->assertSame( array( 41 ), wp_list_pluck( $visible, 'id' ), 'A private note is only for its author or users who may read private notes.' );

		$admin   = get_user_by( 'login', 'admin' );
		$admin   = $admin ? $admin->ID : 1;
		$all     = Note::query( $this->db )->only_threads()->only_visible( $admin )->order_by( 'id' )->get();
		$allowed = user_can( $admin, Note_Capabilities::READ_OTHERS_PRIVATE_NOTES );
		$this->assertSame( $allowed ? array( 41, 90 ) : array( 41 ), wp_list_pluck( $all, 'id' ) );

		$this->assertSame( 1, Note::query( $this->db )->where( 'id', '=', 57 )->trash() );
		$this->assertNull( Note::query( $this->db )->find( 57 ), 'Trashed notes are excluded.' );
		$this->assertSame( 0, Note::query( $this->db )->with_replies_count()->find( 41 )->replies_count );
		$this->assertSame( 1, Note::query( $this->db )->with_trashed()->find( 57 ) ? 1 : 0 );
		$this->assertCount( 1, Note::query( $this->db )->only_trashed()->get() );

		$this->assertSame( 1, Note::query( $this->db )->where( 'id', '=', 57 )->restore() );
		$this->assertNotNull( Note::query( $this->db )->find( 57 ) );

		$before_other = Note::query( $this->db )->find( 90 );
		$this->assertSame( 3, Note::query( $this->db )->where( 'id', '=', 41 )->delete( true ) + 1, 'Thread and reply go.' );
		$dump = $this->dump();
		$this->assertSame( array( 90 ), array_map( 'intval', wp_list_pluck( $dump['notes'], 'id' ) ) );
		$this->assertSame( array(), $dump['relations'], 'Their user relations go too.' );
		$this->assertEquals( $before_other, Note::query( $this->db )->find( 90 ) );

		// A delete without any condition never empties the table.
		$this->assertSame( 0, Note::query( $this->db )->with_trashed()->delete() );
		$this->assertCount( 1, $this->dump()['notes'] );
	}

	public function test_mentions_are_synced_through_the_model_connection() {
		global $wpdb;
		$this->replay_pro();
		$this->seed_pro_rows();
		$one = $this->make_user( 'editor' );
		$two = $this->make_user( 'editor' );
		$one_nicename = get_userdata( $one )->user_nicename;

		$real_before = $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}e_notes_users_relations`" ); // phpcs:ignore

		$note  = Note::query( $this->db )->find( 41 );
		$added = $note->sync_mentions( array( $one_nicename ), 'user_nicename' );
		$this->assertSame( array( $one ), wp_list_pluck( $added, 'ID' ) );

		// The mention of user 8 (not a real user here) is removed, the new one is stored.
		$rows = $this->dump()['relations'];
		$ids  = array();
		foreach ( $rows as $row ) {
			if ( '41' === $row['note_id'] && 'mention' === $row['type'] ) {
				$ids[] = (int) $row['user_id'];
			}
		}
		$this->assertSame( array( $one ), $ids );

		// Same list again: nobody is new.
		$this->assertSame( array(), $note->sync_mentions( array( $one_nicename ), 'user_nicename' ) );

		// A column name from outside cannot be used as the key.
		$note->sync_mentions( array( 'x' ), 'user_pass' );

		$note->add_readers( array( $two ) );
		$readers = Note::query( $this->db )->with_readers()->find( 41 )->readers;
		$this->assertContains( $two, wp_list_pluck( $readers, 'ID' ) );
		foreach ( $readers as $reader ) {
			$this->assertSame( array( 'ID', 'user_nicename', 'user_url', 'display_name' ), array_keys( $reader->jsonSerialize() ), 'No e-mail or login in the JSON form.' );
		}

		$this->assertSame( $real_before, $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}e_notes_users_relations`" ), 'The real table is untouched.' ); // phpcs:ignore
	}

	public function test_relevance_and_post_visibility_filters() {
		global $wpdb;
		$this->replay_pro();
		$this->seed_pro_rows();
		$notes = self::PREFIX . 'e_notes';
		$rel   = self::PREFIX . 'e_notes_users_relations';

		// User 99 is only mentioned in the reply.
		$wpdb->insert( $rel, array( 'type' => 'mention', 'note_id' => 57, 'user_id' => 99, 'created_at' => '2026-03-02 10:05:00', 'updated_at' => '2026-03-02 10:05:00' ) );

		$ids = static function ( $user ) {
			return array_map( 'intval', wp_list_pluck( Note::query( $GLOBALS['obn01_db'] )->only_threads()->only_relevant( $user )->order_by( 'id' )->get(), 'id' ) );
		};
		$GLOBALS['obn01_db'] = $this->db;
		$this->assertSame( array( 41, 90 ), $ids( 7 ), 'Author of both threads.' );
		$this->assertSame( array( 41 ), $ids( 8 ), 'Replied and was mentioned in the thread.' );
		$this->assertSame( array( 41 ), $ids( 99 ), 'Mentioned in a reply.' );
		$this->assertSame( array(), $ids( 12345 ) );
		$this->assertSame( '', $this->db->last_error );
		unset( $GLOBALS['obn01_db'] );

		$post = wp_insert_post( array( 'post_title' => 'obn01 private', 'post_status' => 'private', 'post_author' => 1 ) );
		$this->assertGreaterThan( 0, $post );
		try {
			$wpdb->insert( $notes, array( 'id' => 100, 'post_id' => $post, 'route_post_id' => null, 'parent_id' => 0, 'author_id' => 1, 'status' => 'publish', 'is_public' => 1, 'created_at' => '2026-03-04 00:00:00', 'updated_at' => '2026-03-04 00:00:00' ) );

			$subscriber = $this->make_user( 'subscriber' );
			$seen       = Note::query( $this->db )->only_threads()->only_visible_posts( $subscriber )->order_by( 'id' )->get();
			$this->assertSame( array( 41, 90 ), array_map( 'intval', wp_list_pluck( $seen, 'id' ) ), 'A note on a private post of someone else stays hidden; notes of posts that do not exist are not filtered.' );

			$editor = $this->make_user( 'administrator' );
			$seen   = Note::query( $this->db )->only_threads()->only_visible_posts( $editor )->order_by( 'id' )->get();
			$this->assertSame( array( 41, 90, 100 ), array_map( 'intval', wp_list_pluck( $seen, 'id' ) ) );
			$this->assertSame( 3, Note::query( $this->db )->only_threads()->only_visible_posts( $editor )->count() );
			$this->assertSame( '', $this->db->last_error );
		} finally {
			wp_delete_post( $post, true );
		}
	}

	public function test_url_cleaning() {
		// Same rule as the premium add-on, so a page keeps the route its old notes were saved with.
		$this->assertSame( '/pricing/?plan=pro', Note::clean_url( 'https://example.com/pricing/?plan=pro&utm_source=x&fbclid=1&_wpnonce=2&elementor-preview=3' ) );
		$this->assertSame( '/pricing', Note::clean_url( 'https://example.com/pricing/?ver=3' ) );
		$this->assertSame( '', Note::clean_url( 'https://example.com/' ) );
		$this->assertStringContainsString( 'note-id=5', Note::generate_url( 5 ) );
		$this->assertStringContainsString( '{{NOTE_ID}}', Note::generate_url() );
	}

	public function test_initial_migration_accepts_any_connection_prefix() {
		( new Initial( $this->db ) )->up();
		( new Initial( $this->db ) )->up();
		$this->assertSame( '', $this->db->last_error );
		$this->assertContains( self::PREFIX . 'e_notes', $this->db->get_col( 'SHOW TABLES' ) );
	}

	private function make_user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'obn01_' . wp_generate_password( 8, false ),
				'user_pass'  => wp_generate_password( 20 ),
				'user_email' => 'obn01_' . wp_generate_password( 6, false ) . '@example.invalid',
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}
}
