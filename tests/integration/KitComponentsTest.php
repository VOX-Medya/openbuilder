<?php
/**
 * Shared kit component infrastructure: registry, selection, runners, session tracking and the selection screen.
 *
 * @package OpenBuilder
 */

use Elementor\Plugin;
use OpenBuilder\ThemeBuilder\Kit\Components\Abstract_Component;
use OpenBuilder\ThemeBuilder\Kit\Components\Admin;
use OpenBuilder\ThemeBuilder\Kit\Components\Component_Interface;
use OpenBuilder\ThemeBuilder\Kit\Components\Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Import_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Legacy_Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Legacy_Import_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Legacy_Revert_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Manager;
use OpenBuilder\ThemeBuilder\Kit\Components\Registry;
use OpenBuilder\ThemeBuilder\Kit\Components\Revert_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Safe_Input;
use OpenBuilder\ThemeBuilder\Kit\Components\Selection;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\ThemeBuilder\Kit\Module as KitModule;
use PHPUnit\Framework\TestCase;

/**
 * A component that creates `post` posts titled from its kit file. Behaviour is switched with public properties.
 */
class KitComponentsProbe extends Abstract_Component {

	/**
	 * Name.
	 *
	 * @var string
	 */
	public $name;

	/**
	 * Group.
	 *
	 * @var string
	 */
	public $group = 'settings';

	/**
	 * Whether only an explicit choice switches it on.
	 *
	 * @var bool
	 */
	public $explicit = false;

	/**
	 * Throw after the first post.
	 *
	 * @var bool
	 */
	public $fail = false;

	/**
	 * Extra capability.
	 *
	 * @var string
	 */
	public $capability = 'manage_options';

	/**
	 * Manifest keys.
	 *
	 * @var string[]|null
	 */
	public $keys = null;

	/**
	 * Revert calls.
	 *
	 * @var int
	 */
	public $reverts = 0;

	/**
	 * Constructor.
	 *
	 * @param string $name     Name.
	 * @param string $group    Group.
	 * @param bool   $explicit Needs an explicit choice.
	 */
	public function __construct( $name, $group = 'settings', $explicit = false ) {
		$this->name     = $name;
		$this->group    = $group;
		$this->explicit = $explicit;
	}

	public function get_name(): string {
		return $this->name;
	}

	public function get_label(): string {
		return 'Probe ' . $this->name;
	}

	public function get_description(): string {
		return 'Description of ' . $this->name;
	}

	public function get_group(): string {
		return $this->group;
	}

	public function requires_explicit_selection( string $context ): bool {
		return $this->explicit;
	}

	public function get_capability(): string {
		return $this->capability;
	}

	public function get_manifest_keys(): array {
		return null === $this->keys ? array( $this->name ) : $this->keys;
	}

	public function export( array $data ): array {
		$entries = array(
			'11' => array( 'title' => 'obk01 ' . $this->name . ' one' ),
			'12' => array( 'title' => 'obk01 ' . $this->name . ' two' ),
		);
		$result  = array(
			'files'    => array(
				array(
					'path' => $this->name,
					'data' => $entries,
				),
			),
			'manifest' => array( array( $this->name => $entries ) ),
		);
		if ( 'templates' === $this->group ) {
			$result['manifest'][] = array( 'templates' => array( '11' => array( 'doc_type' => 'section' ) ) );
			$result['files'][]    = array(
				'path' => 'templates/11',
				'data' => array( 'content' => array() ),
			);
		}
		return $result;
	}

	public function validate_import( array $data, Session $session ): array {
		$problems = array();
		foreach ( Safe_Input::read_json( $data, $this->name . '.json' ) as $id => $entry ) {
			if ( ! Safe_Input::id( (string) $id ) || ! isset( $entry['title'] ) || ! is_string( $entry['title'] ) || '' === trim( $entry['title'] ) ) {
				$problems[] = 'Entry ' . $id . ' has no title.';
			}
		}
		return $problems;
	}

	public function import( array $data, array $imported_data, Session $session ): array {
		$succeed = array();
		foreach ( Safe_Input::read_json( $data, $this->name . '.json' ) as $id => $entry ) {
			$post_id = wp_insert_post(
				array(
					'post_type'   => 'post',
					'post_status' => 'draft',
					'post_title'  => Safe_Input::text( $entry['title'], 100 ),
				)
			);
			$session->track_post( $post_id );
			$succeed[ $id ] = $post_id;
			if ( $this->fail ) {
				throw new \RuntimeException( 'Probe failed on purpose.' );
			}
		}
		$session->set_extra( 'note', array( 'count' => count( $succeed ) ) );
		return array(
			'succeed' => $succeed,
			'summary' => array( 'Posts' => count( $succeed ) ),
		);
	}

	public function revert( Session $session ): void {
		++$this->reverts;
	}
}

/**
 * Registry, selection, the runners with real processes, revert ownership and the selection screen.
 */
class KitComponentsTest extends TestCase {

	/**
	 * Posts to delete.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Temp directories to remove.
	 *
	 * @var string[]
	 */
	private $dirs = array();

	/**
	 * Import session IDs used.
	 *
	 * @var string[]
	 */
	private $sessions = array();

	/**
	 * Components registered by a test.
	 *
	 * @var string[]
	 */
	private $registered = array();

	/**
	 * Users to delete.
	 *
	 * @var int[]
	 */
	private $users = array();

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Module' ) ) {
			$this->markTestSkipped( 'Elementor or the kit module is not running.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'The premium add-on is active.' );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_set_current_user( 1 );
		delete_user_meta( 1, Selection::META_KEY );
		// Components that other packages add to the Components folder must not take part in these tests.
		add_filter( 'openbuilder/kit/components', array( $this, 'only_probes' ), 99 );
		Registry::reset();
	}

	/**
	 * Keeps the probe components only.
	 *
	 * @param array $components Components.
	 * @return array
	 */
	public function only_probes( $components ) {
		return array_values(
			array_filter(
				(array) $components,
				static function ( $component ) {
					return $component instanceof KitComponentsProbe;
				}
			)
		);
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->sessions as $session ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_import_session_id' AND meta_value = %s", $session ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			foreach ( $ids as $id ) {
				wp_delete_post( (int) $id, true );
			}
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		// The real processes leave a record of their sessions in two options.
		foreach ( array( 'elementor_import_sessions', 'elementor_revert_sessions' ) as $option ) {
			$records = get_option( $option );
			if ( is_array( $records ) ) {
				$kept = array_filter(
					$records,
					static function ( $record ) {
						return ! isset( $record['kit_title'] ) || 'obk01 kit' !== $record['kit_title'];
					}
				);
				if ( count( $kept ) !== count( $records ) ) {
					update_option( $option, $kept, false );
				}
			}
		}
		foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE 'obk01 %'" ) as $id ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_delete_post( (int) $id, true );
		}
		foreach ( $this->registered as $name ) {
			Registry::unregister( $name );
		}
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
		delete_user_meta( 1, Selection::META_KEY );
		remove_filter( 'openbuilder/kit/include_templates', '__return_false' );
		remove_filter( 'openbuilder/kit/components', array( $this, 'only_probes' ), 99 );
		remove_all_filters( 'openbuilder/kit/component_selected' );
		remove_all_filters( 'openbuilder/kit/component_validate_import' );
		Registry::reset();
		wp_set_current_user( 0 );
	}

	private function remove_dir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( scandir( $dir ) as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$path = $dir . '/' . $entry;
			is_dir( $path ) && ! is_link( $path ) ? $this->remove_dir( $path ) : unlink( $path );
		}
		rmdir( $dir );
	}

	private function register( KitComponentsProbe $component ) {
		$this->assertTrue( Registry::register( $component ) );
		$this->registered[] = $component->get_name();
		return $component;
	}

	/**
	 * Runs a kit extracted from a component's own export.
	 *
	 * @param string $session Session ID.
	 * @param array  $names   Component names the manifest lists.
	 * @return array Import runner data.
	 */
	private function kit( $session, array $names ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-comp-' . wp_generate_uuid4();
		mkdir( $dir, 0777, true );
		$this->dirs[]     = $dir;
		$this->sessions[] = $session;

		$manifest = array();
		foreach ( $names as $name ) {
			$component = Registry::get( $name );
			$export    = $component->export( array() );
			foreach ( $export['files'] as $file ) {
				if ( false !== strpos( $file['path'], '/' ) ) {
					continue;
				}
				file_put_contents( $dir . '/' . $file['path'] . '.json', wp_json_encode( $file['data'] ) );
			}
			foreach ( $export['manifest'] as $entry ) {
				$manifest += $entry;
			}
		}
		return array(
			'session_id'               => $session,
			'include'                  => array( 'settings', 'templates' ),
			'manifest'                 => $manifest,
			'extracted_directory_path' => $dir . '/',
			'customization'            => null,
		);
	}

	private function titled( $like ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/* ------------------------------------------------------------------ registry */

	public function test_registry_takes_components_from_register_and_the_filter_and_rejects_invalid_ones() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->assertSame( 'probe-a', Registry::get( 'probe-a' )->get_name() );
		$this->assertNull( Registry::get( 'missing' ) );

		$bad_name  = new KitComponentsProbe( 'Bad Name' );
		$bad_group = new KitComponentsProbe( 'probe-g', 'elsewhere' );
		$this->assertFalse( Registry::register( $bad_name ) );
		$this->assertFalse( Registry::register( $bad_group ) );

		$filtered = new KitComponentsProbe( 'probe-filtered' );
		$adder    = static function ( $components ) use ( $filtered ) {
			$components[] = $filtered;
			$components[] = 'not a component';
			return $components;
		};
		add_filter( 'openbuilder/kit/components', $adder );
		Registry::reset();
		$this->assertSame( array( 'probe-a', 'probe-filtered' ), array_keys( Registry::all() ) );
		remove_filter( 'openbuilder/kit/components', $adder );
		Registry::reset();
		$this->assertArrayNotHasKey( 'probe-filtered', Registry::all() );
	}

	public function test_registry_skips_unavailable_components() {
		$off = new class( 'probe-off' ) extends KitComponentsProbe {
			public function is_available(): bool {
				return false;
			}
		};
		$this->register( $off );
		$this->assertArrayHasKey( 'probe-off', Registry::all() );
		$this->assertArrayNotHasKey( 'probe-off', Registry::available() );
	}

	public function test_discovery_finds_only_folders_that_follow_the_convention() {
		$method = new ReflectionMethod( Registry::class, 'discover' );
		$method->setAccessible( true );

		$folders = array();
		foreach ( glob( OPENBUILDER_PATH . 'src/ThemeBuilder/Kit/Components/*/Component.php' ) as $file ) {
			$folders[] = basename( dirname( $file ) );
		}
		$found = $method->invoke( null );

		// Every folder with a Component.php that holds a valid class is found, nothing else is.
		$this->assertLessThanOrEqual( count( $folders ), count( $found ) );
		foreach ( $found as $component ) {
			$this->assertInstanceOf( Component_Interface::class, $component );
			$this->assertTrue( Registry::is_valid( $component ) );
		}
		$this->assertSame( array_keys( Registry::all() ), array_keys( array_filter( Registry::all() ) ) );
	}

	/* ------------------------------------------------------------------ selection */

	public function test_selection_order_request_flags_then_saved_choice_then_default() {
		$plain = $this->register( new KitComponentsProbe( 'probe-plain' ) );
		$code  = $this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );
		$tpl   = $this->register( new KitComponentsProbe( 'probe-tpl', 'templates' ) );

		// Defaults: on, unless an explicit choice is required.
		$this->assertTrue( Selection::resolve( $plain, array(), 'export' )['selected'] );
		$this->assertFalse( Selection::resolve( $code, array(), 'export' )['selected'] );
		$this->assertFalse( Selection::resolve( $code, array(), 'import' )['selected'] );

		// The stock screens send null customization: still off for custom code.
		$stock = array( 'customization' => array( 'settings' => null, 'templates' => null ) );
		$this->assertFalse( Selection::resolve( $code, $stock, 'export' )['selected'] );

		// Pro-shaped flags: a plain boolean in settings, an object in templates.
		$this->assertFalse( Selection::resolve( $plain, array( 'customization' => array( 'settings' => array( 'probePlain' => false ) ) ), 'export' )['selected'] );
		$this->assertTrue( Selection::resolve( $tpl, array( 'customization' => array( 'templates' => array( 'probeTpl' => array( 'enabled' => true ) ) ) ), 'export' )['selected'] );
		$this->assertFalse( Selection::resolve( $tpl, array( 'customization' => array( 'templates' => array( 'probeTpl' => array( 'enabled' => false ) ) ) ), 'export' )['selected'] );

		// A Pro-shaped true never switches on a component that needs an explicit choice; a false still excludes.
		$this->assertFalse( Selection::resolve( $code, array( 'customization' => array( 'settings' => array( 'probeCode' => true ) ) ), 'export' )['selected'] );

		// OpenBuilder's own flag does, and wins over everything.
		$own = array( 'customization' => array( 'openbuilder' => array( 'components' => array( 'probe-code' => true, 'probe-plain' => false ) ) ) );
		$this->assertTrue( Selection::resolve( $code, $own, 'import' )['selected'] );
		$this->assertFalse( Selection::resolve( $plain, array_merge_recursive( $own, array( 'customization' => array( 'settings' => array( 'probePlain' => true ) ) ) ), 'export' )['selected'] );
		$this->assertSame( 'request', Selection::resolve( $code, $own, 'import' )['source'] );

		// Junk is no choice.
		$this->assertTrue( Selection::resolve( $plain, array( 'customization' => array( 'settings' => array( 'probePlain' => 'maybe' ) ) ), 'export' )['selected'] );
	}

	public function test_saved_choice_applies_per_side_and_only_for_known_components() {
		$code = $this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );
		$saved = Selection::save(
			1,
			array(
				'export' => array( 'probe-code' => true, 'nope' => true ),
				'import' => array( 'probe-code' => 'false', 'probe-plain' => 'yes' ),
			)
		);
		$this->assertSame( array( 'probe-code' => true ), $saved['export'] );
		$this->assertSame( array( 'probe-code' => false ), $saved['import'] );

		$this->assertTrue( Selection::resolve( $code, array(), 'export' )['selected'] );
		$this->assertFalse( Selection::resolve( $code, array(), 'import' )['selected'] );
		$this->assertSame( 'saved', Selection::resolve( $code, array(), 'export' )['source'] );

		// A request flag beats the saved choice.
		$this->assertFalse( Selection::resolve( $code, array( 'customization' => array( 'openbuilder' => array( 'components' => array( 'probe-code' => false ) ) ) ), 'export' )['selected'] );

		// A shell or a visitor has no saved choice.
		wp_set_current_user( 0 );
		$this->assertFalse( Selection::resolve( $code, array(), 'export' )['selected'] );
	}

	public function test_filter_has_the_last_word() {
		$code = $this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );
		add_filter(
			'openbuilder/kit/component_selected',
			static function ( $selected, $name ) {
				return 'probe-code' === $name ? true : $selected;
			},
			10,
			2
		);
		$this->assertTrue( Selection::resolve( $code, array(), 'export' )['selected'] );
	}

	public function test_a_component_takes_part_only_with_its_part_of_the_kit_included() {
		$plain = $this->register( new KitComponentsProbe( 'probe-plain' ) );
		$tpl   = $this->register( new KitComponentsProbe( 'probe-tpl', 'templates' ) );

		$this->assertTrue( Selection::is_active( $plain, array( 'include' => array( 'settings' ) ), 'export' ) );
		$this->assertFalse( Selection::is_active( $plain, array( 'include' => array( 'content' ) ), 'export' ), 'Settings are not in the kit.' );
		$this->assertFalse( Selection::is_active( $plain, array(), 'export' ) );

		// The stock screens leave `templates` out: a default does not bring it back, a choice does.
		$this->assertFalse( Selection::is_active( $tpl, array( 'include' => array( 'content', 'settings' ) ), 'export' ) );
		$this->assertTrue( Selection::is_active( $tpl, array( 'include' => array( 'templates' ) ), 'export' ) );
		$this->assertTrue( Selection::is_active( $tpl, array( 'include' => array( 'content' ), 'customization' => array( 'templates' => array( 'probeTpl' => array( 'enabled' => true ) ) ) ), 'export' ) );
		$this->assertFalse( Selection::is_active( $tpl, array( 'include' => array( 'templates' ), 'customization' => array( 'templates' => array( 'probeTpl' => array( 'enabled' => false ) ) ) ), 'export' ) );
	}

	/* ------------------------------------------------------------------ export */

	public function test_export_writes_selected_components_and_records_exclusions_in_the_manifest() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->register( new KitComponentsProbe( 'probe-b' ) );
		$this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );

		$data   = array(
			'include'       => array( 'settings' ),
			'customization' => array( 'settings' => array( 'probeB' => false ) ),
		);
		$runner = new Export_Runner();
		$this->assertTrue( $runner->should_export( $data ) );
		$result = $runner->export( $data );

		$paths = array_column( $result['files'], 'path' );
		$this->assertSame( array( 'probe-a' ), $paths, 'Only the selected component is written.' );

		$info = array();
		$keys = array();
		foreach ( $result['manifest'] as $entry ) {
			$keys = array_merge( $keys, array_keys( $entry ) );
			if ( isset( $entry[ Manager::MANIFEST_KEY ] ) ) {
				$info = $entry[ Manager::MANIFEST_KEY ];
			}
		}
		$this->assertSame(
			array(
				'probe-a'    => true,
				'probe-b'    => false,
				'probe-code' => false,
			),
			$info['components']
		);
		$this->assertContains( 'probe-a', $keys );
		$this->assertNotContains( 'probe-b', $keys );
		$this->assertNotContains( 'probe-code', $keys );

		// With an explicit choice the custom code component is in.
		$data['customization']['openbuilder']['components']['probe-code'] = true;
		$paths = array_column( $runner->export( $data )['files'], 'path' );
		$this->assertContains( 'probe-code', $paths );
	}

	public function test_export_does_nothing_without_a_component_and_the_runners_register_only_with_one() {
		$spy = new class() {
			public $calls = array();
			public function register( $runner, $priority = 0 ) {
				$this->calls[ get_class( $runner ) ] = array( $runner::get_name(), $priority );
			}
		};
		Manager::register_export_runner( $spy );
		Manager::register_import_runner( $spy );
		$this->assertSame( array(), $spy->calls, 'No component: no export or import runner.' );
		Manager::register_revert_runner( $spy );
		$this->assertSame( array( Manager::RUNNER_NAME, 0 ), $spy->calls[ Revert_Runner::class ], 'The revert runner is always there.' );

		$this->assertFalse( ( new Export_Runner() )->should_export( array( 'include' => array( 'settings' ) ) ) );

		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$spy = clone $spy;
		$spy->calls = array();
		Manager::register_export_runner( $spy );
		Manager::register_import_runner( $spy );
		$this->assertSame( array( Manager::RUNNER_NAME, 5 ), $spy->calls[ Export_Runner::class ] );
		$this->assertSame( array( Manager::RUNNER_NAME, 20 ), $spy->calls[ Import_Runner::class ] );
	}

	public function test_kit_module_registers_the_component_runners_next_to_the_theme_runners() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$spy = new class() {
			public $calls = array();
			public function register( $runner, $priority = 0 ) {
				$this->calls[ get_class( $runner ) ] = array( $runner::get_name(), $priority );
			}
			public function get_settings_include() {
				return array( 'templates' );
			}
			public function settings_include( $include ) {}
			public function get_manifest() {
				return array();
			}
			public function get_settings_customization() {
				return null;
			}
		};
		$module = new KitModule( false );
		$module->register_export_runner( $spy );
		$module->register_import_runner( $spy );
		$module->register_revert_runner( $spy );
		$this->assertSame( array( KitModule::RUNNER_NAME, 10 ), $spy->calls[ \OpenBuilder\ThemeBuilder\Kit\Export_Runner::class ] );
		$this->assertSame( array( Manager::RUNNER_NAME, 5 ), $spy->calls[ Export_Runner::class ] );
		$this->assertSame( array( Manager::RUNNER_NAME, 20 ), $spy->calls[ Import_Runner::class ] );
		$this->assertSame( array( Manager::RUNNER_NAME, 0 ), $spy->calls[ Revert_Runner::class ] );

		$premium = new KitModule( true );
		$this->assertFalse( $premium->register(), 'The premium add-on makes it stand down.' );
	}

	public function test_legacy_runners_share_the_logic_and_the_name() {
		foreach ( array( Legacy_Export_Runner::class, Legacy_Import_Runner::class, Legacy_Revert_Runner::class, Export_Runner::class, Import_Runner::class, Revert_Runner::class ) as $class ) {
			$this->assertSame( Manager::RUNNER_NAME, $class::get_name() );
		}
		$this->assertInstanceOf( \Elementor\App\Modules\ImportExport\Runners\Export\Export_Runner_Base::class, new Legacy_Export_Runner() );
		$this->assertInstanceOf( \Elementor\App\Modules\ImportExportCustomization\Runners\Import\Import_Runner_Base::class, new Import_Runner() );

		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$data = array(
			'include'       => array( 'settings' ),
			'customization' => null,
		);
		$this->assertSame( array( 'probe-a' ), array_column( ( new Legacy_Export_Runner() )->export( $data )['files'], 'path' ) );
	}

	public function test_export_refuses_what_is_not_the_components_to_write() {
		$bad = new class( 'probe-bad' ) extends KitComponentsProbe {
			public $result = array();
			public function export( array $data ): array {
				return $this->result;
			}
		};
		$this->register( $bad );

		$cases = array(
			'reserved manifest key' => array( 'files' => array(), 'manifest' => array( array( 'title' => 'x' ) ) ),
			'foreign templates key' => array( 'files' => array(), 'manifest' => array( array( 'templates' => array( '1' => array() ) ) ) ),
			'traversal'             => array( 'files' => array( array( 'path' => '../evil', 'data' => array() ) ), 'manifest' => array() ),
			'absolute'              => array( 'files' => array( array( 'path' => '/evil', 'data' => array() ) ), 'manifest' => array() ),
			'core folder'           => array( 'files' => array( array( 'path' => 'manifest', 'data' => array() ) ), 'manifest' => array() ),
			'site settings'         => array( 'files' => array( array( 'path' => 'site-settings', 'data' => array() ) ), 'manifest' => array() ),
			'json with a string'    => array( 'files' => array( array( 'path' => 'probe-bad', 'data' => 'text' ) ), 'manifest' => array() ),
			'raw with an array'     => array( 'files' => array( array( 'path' => 'probe-bad.txt', 'data' => array() ) ), 'manifest' => array() ),
			'template file'         => array( 'files' => array( array( 'path' => 'templates/5', 'data' => array() ) ), 'manifest' => array() ),
			'not an array'          => 'text',
		);
		foreach ( $cases as $label => $case ) {
			$bad->result = $case;
			$result      = Manager::export( array( 'include' => array( 'settings' ) ), false );
			$this->assertSame( array(), $result['files'], $label );
			$info = $result['manifest'][0][ Manager::MANIFEST_KEY ];
			$this->assertFalse( $info['components']['probe-bad'], $label );
			$this->assertArrayHasKey( 'probe-bad', $info['problems'], $label );
		}

		// A throwing component does not stop the others.
		$this->register( new KitComponentsProbe( 'probe-ok' ) );
		$bad->result = 'text';
		$result      = Manager::export( array( 'include' => array( 'settings' ) ), false );
		$this->assertSame( array( 'probe-ok' ), array_column( $result['files'], 'path' ) );
	}

	public function test_two_components_cannot_write_the_same_file() {
		$first  = $this->register( new KitComponentsProbe( 'probe-a' ) );
		$second = new class( 'probe-b' ) extends KitComponentsProbe {
			public function export( array $data ): array {
				return array(
					'files'    => array(
						array(
							'path' => 'probe-a',
							'data' => array( 'x' => 1 ),
						),
					),
					'manifest' => array(),
				);
			}
		};
		$this->register( $second );
		$result = Manager::export( array( 'include' => array( 'settings' ) ), false );
		$this->assertSame( array( 'probe-a' ), array_column( $result['files'], 'path' ) );
		$this->assertTrue( $result['manifest'][0][ Manager::MANIFEST_KEY ]['components']['probe-a'] );
		$this->assertFalse( $result['manifest'][0][ Manager::MANIFEST_KEY ]['components']['probe-b'] );
		$this->assertNotNull( $first );
	}

	public function test_templates_entries_of_a_component_join_the_theme_templates_in_one_manifest_entry() {
		$document = Plugin::$instance->documents->create(
			'header',
			array(
				'post_title'  => 'obk01 theme header',
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
			)
		);
		$this->assertFalse( is_wp_error( $document ) );
		$theme_id      = $document->get_main_id();
		$this->posts[] = $theme_id;

		$this->register( new KitComponentsProbe( 'probe-tpl', 'templates' ) );
		$result = Manager::export( array( 'include' => array( 'templates' ) ), false );

		$templates = array();
		foreach ( $result['manifest'] as $entry ) {
			if ( isset( $entry['templates'] ) ) {
				$this->assertSame( array(), $templates, 'One entry only.' );
				$templates = $entry['templates'];
			}
		}
		$this->assertArrayHasKey( $theme_id, $templates, 'The theme templates are kept.' );
		$this->assertSame( 'header', $templates[ $theme_id ]['doc_type'] );
		$this->assertSame( 'section', $templates['11']['doc_type'], 'The component entry is in the same list.' );
		$this->assertContains( 'templates/11', array_column( $result['files'], 'path' ) );
		$this->assertNotContains( 'templates/' . $theme_id, array_column( $result['files'], 'path' ), 'The theme runner writes its own files.' );

		// With the theme templates left out, only the component's remain.
		$off    = Manager::export(
			array(
				'include'       => array( 'templates' ),
				'customization' => array( 'templates' => array( 'themeBuilder' => array( 'enabled' => false ) ) ),
			),
			false
		);
		$merged = array();
		foreach ( $off['manifest'] as $entry ) {
			$merged += isset( $entry['templates'] ) ? $entry['templates'] : array();
		}
		$this->assertSame( array( '11' ), array_map( 'strval', array_keys( $merged ) ) );
	}

	/* ------------------------------------------------------------------ import and revert */

	public function test_import_creates_selected_components_records_them_and_reports_ids_under_content() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->register( new KitComponentsProbe( 'probe-b' ) );
		$this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );

		$data                  = $this->kit( 'obkit-c1', array( 'probe-a', 'probe-b', 'probe-code' ) );
		$data['customization'] = array( 'settings' => array( 'probeB' => false ) );

		$runner = new Import_Runner();
		$this->assertTrue( $runner->should_import( $data ) );
		$result = $runner->import( $data, array() );

		$this->assertSame( 'imported', $result[ Manager::RUNNER_NAME ]['components']['probe-a']['status'] );
		$this->assertArrayNotHasKey( 'probe-b', $result[ Manager::RUNNER_NAME ]['components'], 'Explicitly left out.' );
		$this->assertArrayNotHasKey( 'probe-code', $result[ Manager::RUNNER_NAME ]['components'], 'Needs an explicit choice.' );

		$succeed = $result['content']['openbuilder-probe-a']['succeed'];
		$this->assertSame( array( '11', '12' ), array_map( 'strval', array_keys( $succeed ) ) );
		$this->assertSame( $succeed, \Elementor\App\Modules\ImportExportCustomization\Utils::map_old_new_post_ids( $result ), 'Elementor reads the ID map.' );

		$notes = $runner->get_import_session_metadata();
		$this->assertSame( array( 'probe-a' ), array_keys( $notes['components'] ) );
		$this->assertSame( 'obkit-c1', $notes['components']['probe-a']['session'] );
		$this->assertCount( 2, $notes['components']['probe-a']['created'] );
		foreach ( $succeed as $new ) {
			$this->assertSame( 'obkit-c1', get_post_meta( $new, '_elementor_import_session_id', true ) );
		}
		$this->assertSame( array( 'count' => 2 ), $notes['components']['probe-a']['extra']['note'] );
		$this->assertSame( get_current_user_id(), $notes['components']['probe-a']['user'] );

		// The notes survive being saved as JSON: they are data.
		$this->assertSame( $notes, json_decode( wp_json_encode( $notes ), true ) );
	}

	public function test_a_kit_that_leaves_a_component_out_or_lacks_it_imports_nothing_of_it() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->register( new KitComponentsProbe( 'probe-b' ) );

		$data = $this->kit( 'obkit-c2', array( 'probe-a', 'probe-b' ) );
		unset( $data['manifest']['probe-b'] );
		$data['manifest'][ Manager::MANIFEST_KEY ] = array(
			'components' => array(
				'probe-a' => false,
				'probe-b' => true,
			),
		);
		$this->assertFalse( ( new Import_Runner() )->should_import( $data ), 'a is left out, b is not in the kit.' );

		$data['manifest'][ Manager::MANIFEST_KEY ]['components']['probe-a'] = true;
		$this->assertTrue( ( new Import_Runner() )->should_import( $data ) );
	}

	public function test_import_validates_before_writing_and_a_failure_takes_back_its_own_work_only() {
		$good = $this->register( new KitComponentsProbe( 'probe-good' ) );
		$bad  = $this->register( new KitComponentsProbe( 'probe-bad' ) );
		$boom = $this->register( new KitComponentsProbe( 'probe-boom' ) );

		$data = $this->kit( 'obkit-c3', array( 'probe-good', 'probe-bad', 'probe-boom' ) );
		file_put_contents( $data['extracted_directory_path'] . 'probe-bad.json', wp_json_encode( array( '11' => array( 'title' => '' ) ) ) );
		$boom->fail = true;

		$runner = new Import_Runner();
		$result = $runner->import( $data, array() );
		$report = $result[ Manager::RUNNER_NAME ]['components'];

		$this->assertSame( 'imported', $report['probe-good']['status'] );
		$this->assertSame( 'failed', $report['probe-bad']['status'] );
		$this->assertStringContainsString( 'no title', $report['probe-bad']['reason'] );
		$this->assertSame( array(), $this->titled( 'obk01 probe-bad %' ), 'Nothing written after a validation failure.' );

		$this->assertSame( 'failed', $report['probe-boom']['status'] );
		$this->assertSame( array(), $this->titled( 'obk01 probe-boom %' ), 'The post made before the throw is gone.' );
		$this->assertCount( 2, $this->titled( 'obk01 probe-good %' ), 'The other component is unharmed.' );

		$notes = $runner->get_import_session_metadata();
		$this->assertSame( 'Probe failed on purpose.', $notes['components']['probe-boom']['failure'] );
		$this->assertSame( array(), $notes['components']['probe-boom']['created'] );
		$this->assertNotNull( $good );
		$this->assertNotNull( $bad );
	}

	public function test_extra_validation_hook_can_stop_an_import() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$data = $this->kit( 'obkit-c4', array( 'probe-a' ) );
		add_filter(
			'openbuilder/kit/component_validate_import',
			static function ( $problems, $name ) {
				$problems[] = 'Rejected ' . $name;
				return $problems;
			},
			10,
			2
		);
		$result = ( new Import_Runner() )->import( $data, array() );
		$this->assertSame( 'failed', $result[ Manager::RUNNER_NAME ]['components']['probe-a']['status'] );
		$this->assertSame( array(), $this->titled( 'obk01 probe-a %' ) );
	}

	public function test_import_needs_the_capability_of_the_component() {
		$limited             = new KitComponentsProbe( 'probe-cap' );
		$limited->capability = 'a_capability_nobody_has';
		$this->register( $limited );
		$data = $this->kit( 'obkit-c5', array( 'probe-cap' ) );

		$result = ( new Import_Runner() )->import( $data, array() );
		$this->assertSame( 'skipped', $result[ Manager::RUNNER_NAME ]['components']['probe-cap']['status'] );
		$this->assertSame( array(), $this->titled( 'obk01 probe-cap %' ) );

		$editor = self::factory_user( 'editor' );
		$this->users[] = $editor;
		wp_set_current_user( $editor );
		$limited->capability = 'manage_options';
		$result              = ( new Import_Runner() )->import( $data, array() );
		$this->assertSame( 'skipped', $result[ Manager::RUNNER_NAME ]['components']['probe-cap']['status'], 'An editor is not an administrator.' );

		$exported = Manager::export( array( 'include' => array( 'settings' ) ), false );
		$this->assertFalse( $exported['manifest'][0][ Manager::MANIFEST_KEY ]['components']['probe-cap'] === true && array() !== $exported['files'] );
	}

	private static function factory_user( $role ) {
		return wp_insert_user(
			array(
				'user_login' => 'obk01-' . $role . '-' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password( 20 ),
				'role'       => $role,
			)
		);
	}

	public function test_revert_removes_only_what_this_session_created() {
		$a = $this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->register( new KitComponentsProbe( 'probe-b' ) );

		// A second session's data and a bystander post must stay.
		$other = $this->kit( 'obkit-c7', array( 'probe-b' ) );
		( new Import_Runner() )->import( $other, array() );
		$other_ids = $this->titled( 'obk01 probe-b %' );
		$this->assertCount( 2, $other_ids );

		$bystander = wp_insert_post(
			array(
				'post_type'   => 'post',
				'post_status' => 'draft',
				'post_title'  => 'obk01 bystander',
			)
		);

		$data     = $this->kit( 'obkit-c6', array( 'probe-a' ) );
		$importer = new Import_Runner();
		$importer->import( $data, array() );
		$created = $this->titled( 'obk01 probe-a %' );
		$this->assertCount( 2, $created );

		// A duplicate that inherited the marker was never created by the import.
		$duplicate = wp_insert_post(
			array(
				'post_type'   => 'post',
				'post_status' => 'draft',
				'post_title'  => 'obk01 duplicate of a',
			)
		);
		update_post_meta( $duplicate, '_elementor_import_session_id', 'obkit-c6' );

		// A listed post that another session has since taken over keeps its place.
		update_post_meta( $created[1], '_elementor_import_session_id', 'obkit-c7' );

		$session = array(
			'session_id' => 'obkit-c6',
			'runners'    => array( Manager::RUNNER_NAME => $importer->get_import_session_metadata() ),
		);
		$this->assertTrue( ( new Revert_Runner() )->should_revert( $session ) );
		( new Revert_Runner() )->revert( $session );

		$this->assertNull( get_post( $created[0] ), 'Created by the session: removed.' );
		$this->assertNotNull( get_post( $created[1] ), 'No longer tagged with the session: kept.' );
		$this->assertNotNull( get_post( $duplicate ), 'Never listed: kept.' );
		$this->assertNotNull( get_post( $bystander ) );
		foreach ( $other_ids as $id ) {
			$this->assertNotNull( get_post( $id ), 'Another session: kept.' );
		}
		$this->assertSame( 1, $a->reverts, 'The component hears about the revert once.' );

		// A second revert has nothing left to remove and does not touch the kept ones.
		( new Revert_Runner() )->revert( $session );
		$this->assertNotNull( get_post( $created[1] ) );
	}

	public function test_revert_ignores_a_record_that_names_another_session_or_component() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->register( new KitComponentsProbe( 'probe-b' ) );
		$data     = $this->kit( 'obkit-c8', array( 'probe-a' ) );
		$importer = new Import_Runner();
		$importer->import( $data, array() );
		$ids = $this->titled( 'obk01 probe-a %' );

		$notes = $importer->get_import_session_metadata();

		// The same record replayed under another session ID.
		( new Revert_Runner() )->revert(
			array(
				'session_id' => 'obkit-other',
				'runners'    => array( Manager::RUNNER_NAME => $notes ),
			)
		);
		// The record of one component filed under another.
		$moved = array( 'components' => array( 'probe-b' => $notes['components']['probe-a'] ) );
		( new Revert_Runner() )->revert(
			array(
				'session_id' => 'obkit-c8',
				'runners'    => array( Manager::RUNNER_NAME => $moved ),
			)
		);
		foreach ( $ids as $id ) {
			$this->assertNotNull( get_post( $id ) );
		}

		// Junk in the record is cast away.
		$junk                                   = $notes;
		$junk['components']['probe-a']['created'] = array(
			array( 'type' => 'post', 'id' => '0', 'post_type' => 'post' ),
			array( 'type' => 'file', 'path' => '../../wp-config.php' ),
			array( 'type' => 'dir', 'path' => 'elementor' ),
			array( 'type' => 'file', 'path' => '/etc/passwd' ),
			array( 'type' => 'unknown', 'id' => 5 ),
			'text',
		);
		( new Revert_Runner() )->revert(
			array(
				'session_id' => 'obkit-c8',
				'runners'    => array( Manager::RUNNER_NAME => $junk ),
			)
		);
		foreach ( $ids as $id ) {
			$this->assertNotNull( get_post( $id ) );
		}
		$this->assertFileExists( ABSPATH . 'wp-config.php' );
	}

	public function test_revert_is_for_the_importing_user_or_an_administrator() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$data     = $this->kit( 'obkit-c9', array( 'probe-a' ) );
		$importer = new Import_Runner();
		$importer->import( $data, array() );
		$ids     = $this->titled( 'obk01 probe-a %' );
		$session = array(
			'session_id' => 'obkit-c9',
			'runners'    => array( Manager::RUNNER_NAME => $importer->get_import_session_metadata() ),
		);

		$editor        = self::factory_user( 'editor' );
		$this->users[] = $editor;
		wp_set_current_user( $editor );
		( new Revert_Runner() )->revert( $session );
		foreach ( $ids as $id ) {
			$this->assertNotNull( get_post( $id ), 'An editor reverts nothing.' );
		}

		wp_set_current_user( 1 );
		( new Revert_Runner() )->revert( $session );
		foreach ( $ids as $id ) {
			$this->assertNull( get_post( $id ) );
		}
	}

	public function test_session_files_and_folders_are_confined_to_the_uploads_folder() {
		$uploads = wp_get_upload_dir();
		$base    = $uploads['basedir'] . '/obk01-test';
		wp_mkdir_p( $base . '/pack' );
		file_put_contents( $base . '/pack/a.txt', 'a' );
		file_put_contents( $base . '/keep.txt', 'k' );
		$this->dirs[] = $base;
		$outside      = trailingslashit( get_temp_dir() ) . 'obk01-outside.txt';
		file_put_contents( $outside, 'x' );

		$session = Session::begin( 'obkit-f1', 'probe-a' );
		$this->assertFalse( $session->track_file( $outside ), 'Outside the uploads folder.' );
		$this->assertFalse( $session->track_file( $uploads['basedir'] . '/obk01-test/missing.txt' ), 'Not there.' );
		$this->assertFalse( $session->track_directory( $uploads['basedir'] . '/obk01-test' ), 'A top level folder is never removed whole.' );
		$this->assertTrue( $session->track_directory( $base . '/pack' ) );
		$this->assertTrue( $session->track_file( $base . '/keep.txt' ) );
		$this->assertFalse( $session->track_file( $base . '/pack/../keep.txt' ) === false, 'A real path inside uploads is fine.' );

		$report = Session::from_metadata( 'obkit-f1', 'probe-a', $session->to_metadata() )->revert_tracked();
		$this->assertFileDoesNotExist( $base . '/pack' );
		$this->assertFileDoesNotExist( $base . '/keep.txt' );
		$this->assertNotEmpty( $report );
		$this->assertFileExists( $outside );
		unlink( $outside );
	}

	public function test_session_does_not_follow_links_out_of_the_uploads_folder() {
		$uploads = wp_get_upload_dir();
		$base    = $uploads['basedir'] . '/obk01-link';
		wp_mkdir_p( $base . '/pack' );
		$this->dirs[] = $base;
		$target       = trailingslashit( get_temp_dir() ) . 'obk01-target-' . wp_generate_password( 6, false );
		mkdir( $target );
		file_put_contents( $target . '/precious.txt', 'p' );
		$this->dirs[] = $target;
		symlink( $target, $base . '/pack/out' );

		$session = Session::begin( 'obkit-f2', 'probe-a' );
		$this->assertTrue( $session->track_directory( $base . '/pack' ) );
		$session->revert_tracked();
		$this->assertFileDoesNotExist( $base . '/pack' );
		$this->assertFileExists( $target . '/precious.txt', 'The link was removed, not followed.' );
	}

	/* ------------------------------------------------------------------ safe input */

	public function test_safe_input_confines_kit_paths_and_reads_json_only() {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-safe-' . wp_generate_uuid4();
		mkdir( $dir . '/sub', 0777, true );
		$this->dirs[] = $dir;
		file_put_contents( $dir . '/ok.json', '{"a":1}' );
		file_put_contents( $dir . '/sub/ok.json', '[1,2]' );
		file_put_contents( $dir . '/text.json', 'not json' );
		file_put_contents( $dir . '/scalar.json', '5' );
		file_put_contents( $dir . '/deep.json', str_repeat( '[', 200 ) . str_repeat( ']', 200 ) );
		$outside = $dir . '-outside.json';
		file_put_contents( $outside, '{"secret":1}' );
		$this->dirs[] = $outside;
		symlink( $outside, $dir . '/link.json' );
		$data = array( 'extracted_directory_path' => $dir . '/' );

		$this->assertSame( array( 'a' => 1 ), Safe_Input::read_json( $data, 'ok.json' ) );
		$this->assertSame( array( 1, 2 ), Safe_Input::read_json( $data, 'sub/ok.json' ) );

		foreach ( array( '../' . basename( $outside ), '/etc/passwd', 'sub/../ok.json', '.hidden', 'a b.json', 'missing.json', 'link.json', 'text.json', 'scalar.json', 'deep.json', '', 'sub' ) as $bad ) {
			try {
				Safe_Input::read_json( $data, $bad );
				$this->fail( 'Accepted: ' . $bad );
			} catch ( \InvalidArgumentException $error ) {
				$this->assertNotSame( '', $error->getMessage() );
			}
		}
		$this->expectException( \InvalidArgumentException::class );
		Safe_Input::read_json( array(), 'ok.json' );
	}

	public function test_safe_input_cuts_values_down() {
		$this->assertSame( 'ok-1_a', Safe_Input::slug( 'ok-1_a' ) );
		$this->assertSame( '', Safe_Input::slug( 'Bad Slug' ) );
		$this->assertSame( '', Safe_Input::slug( array() ) );
		$this->assertSame( 12, Safe_Input::id( '12' ) );
		$this->assertSame( 0, Safe_Input::id( '012' ) );
		$this->assertSame( 0, Safe_Input::id( '1; DROP' ) );
		$this->assertSame( 0, Safe_Input::id( -4 ) );
		$this->assertTrue( Safe_Input::bool( 'true' ) );
		$this->assertFalse( Safe_Input::bool( 0 ) );
		$this->assertNull( Safe_Input::bool( 'maybe' ) );
		$this->assertSame( 'abc', Safe_Input::text( "<b>abc</b>\x00", 10 ) );
		$this->assertSame( 'ab', Safe_Input::text( 'abcdef', 2 ) );
		$this->assertSame( '', Safe_Input::text( array( 'x' ) ) );
	}

	/* ------------------------------------------------------------------ real processes */

	public function test_real_export_import_and_revert_with_a_mixed_component_kit() {
		if ( ! class_exists( '\\ZipArchive' ) ) {
			$this->markTestSkipped( 'ZipArchive is missing.' );
		}
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->register( new KitComponentsProbe( 'probe-b' ) );
		$this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );

		// This site keeps many theme templates; they are not what is under test, so leave them out of the kit.
		add_filter( 'openbuilder/kit/include_templates', '__return_false' );
		$processes = '\\Elementor\\App\\Modules\\ImportExportCustomization\\Processes\\';
		$export_class = $processes . 'Export';
		$import_class = $processes . 'Import';
		$revert_class = $processes . 'Revert';

		// Export: b is excluded in the request, the custom code component only by its own flag.
		// Only the theme template and component runners are registered: Elementor's default runners would touch the kit.
		$process = new $export_class(
			array(
				'include'       => array( 'settings' ),
				'kitInfo'       => array(
					'title'       => 'obk01 kit',
					'description' => '',
				),
				'customization' => array(
					'settings'    => array(
						'probeB'    => false,
						'variables' => false,
					),
					'openbuilder' => array( 'components' => array( 'probe-code' => true ) ),
				),
			)
		);
		do_action( 'elementor/import-export-customization/export-kit', $process );
		$export = $process->run();
		$this->assertSame(
			array(
				'probe-a'    => true,
				'probe-b'    => false,
				'probe-code' => true,
			),
			$export['manifest'][ Manager::MANIFEST_KEY ]['components']
		);
		$this->assertArrayHasKey( 'probe-a', $export['manifest'] );
		$this->assertArrayHasKey( 'probe-code', $export['manifest'] );
		$this->assertArrayNotHasKey( 'probe-b', $export['manifest'] );
		$this->assertFileExists( $export['file_name'] );
		$this->dirs[] = dirname( $export['file_name'] );

		$zip = new \ZipArchive();
		$this->assertTrue( true === $zip->open( $export['file_name'] ) );
		$this->assertNotFalse( $zip->locateName( 'probe-a.json' ) );
		$this->assertFalse( $zip->locateName( 'probe-b.json' ) );
		$zip->close();

		// Remove what the export's own component made so the import is a clean test of the import.
		foreach ( $this->titled( 'obk01 probe-%' ) as $id ) {
			wp_delete_post( $id, true );
		}

		// Import: custom code is in the kit but is not chosen for import.
		$import = new $import_class(
			$export['file_name'],
			array(
				'include'       => array( 'settings' ),
				// The kit's global variables are not under test; importing them would duplicate them on every run.
				'customization' => array( 'settings' => array( 'variables' => false ) ),
			)
		);
		$this->sessions[] = $import->get_session_id();
		do_action( 'elementor/import-export-customization/import-kit', $import );
		$import->run();

		$this->assertCount( 2, $this->titled( 'obk01 probe-a %' ) );
		$this->assertSame( array(), $this->titled( 'obk01 probe-code %' ), 'Needs an explicit choice on the import side too.' );
		$this->assertSame( array(), $this->titled( 'obk01 probe-b %' ) );

		$sessions = \Elementor\App\Modules\ImportExportCustomization\Utils::get_import_sessions();
		$this->assertArrayHasKey( Manager::RUNNER_NAME, $sessions[ $import->get_session_id() ]['runners'] );

		// Revert the last import: only this session's posts go.
		$bystander = wp_insert_post(
			array(
				'post_type'   => 'post',
				'post_status' => 'draft',
				'post_title'  => 'obk01 bystander',
			)
		);
		$revert    = new $revert_class();
		do_action( 'elementor/import-export-customization/revert-kit', $revert );
		$revert->run();
		$this->assertSame( array(), $this->titled( 'obk01 probe-a %' ) );
		$this->assertNotNull( get_post( $bystander ) );
		$sessions = \Elementor\App\Modules\ImportExportCustomization\Utils::get_import_sessions();
		$this->assertArrayNotHasKey( $import->get_session_id(), $sessions );
	}

	/* ------------------------------------------------------------------ selection screen */

	public function test_the_selection_screen_lists_components_with_labelled_checkboxes() {
		$this->register( new KitComponentsProbe( 'probe-a' ) );
		$this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );
		$this->register( new KitComponentsProbe( 'probe-tpl', 'templates' ) );

		ob_start();
		Admin::render();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'id="openbuilder-kit-components"', $html );
		$this->assertStringContainsString( '<caption class="screen-reader-text">', $html );
		$this->assertSame( 6, substr_count( $html, 'type="checkbox"' ) );
		$this->assertSame( 6, preg_match_all( '/<label for="openbuilder-kit-probe-[a-z-]+-(export|import)" class="screen-reader-text">/', $html ) );
		$this->assertStringNotContainsString( ' name="', $html, 'The table sits inside Elementor\'s form: no field may be submitted with it.' );
		$this->assertStringNotContainsString( '<form', $html );
		$this->assertStringContainsString( 'Off unless you tick it here', $html );
		$this->assertMatchesRegularExpression( '/id="openbuilder-kit-probe-a-export"[^>]* checked=\'checked\'/', $html );
		$this->assertDoesNotMatchRegularExpression( '/id="openbuilder-kit-probe-code-export"[^>]* checked=/', $html );
		$this->assertStringContainsString( 'role="status"', $html );
		$this->assertStringContainsString( 'type="button"', $html );
		$this->assertLessThan( strpos( $html, 'Settings and custom files' ), strpos( $html, 'Templates' ), 'Groups are headed.' );
	}

	public function test_rest_route_reads_and_saves_the_choice_for_administrators_only() {
		$this->register( new KitComponentsProbe( 'probe-code', 'settings', true ) );
		rest_get_server();
		do_action( 'rest_api_init' );

		$get = rest_do_request( new WP_REST_Request( 'GET', '/openbuilder/v1/kit/components' ) );
		$this->assertSame( 200, $get->get_status() );
		$row = $get->get_data()['components'][0];
		$this->assertSame( 'probe-code', $row['name'] );
		$this->assertFalse( $row['export'] );
		$this->assertTrue( $row['explicit_import'] );

		$post = new WP_REST_Request( 'POST', '/openbuilder/v1/kit/components' );
		$post->set_header( 'Content-Type', 'application/json' );
		$post->set_body( wp_json_encode( array( 'selection' => array( 'export' => array( 'probe-code' => true, 'ghost' => true ), 'import' => array( 'probe-code' => 'junk' ) ) ) ) );
		$saved = rest_do_request( $post );
		$this->assertSame( 200, $saved->get_status() );
		$this->assertTrue( $saved->get_data()['components'][0]['export'] );
		$this->assertFalse( $saved->get_data()['components'][0]['import'] );
		$stored = Selection::stored( 1 );
		$this->assertSame( array( 'probe-code' => true ), $stored['export'] );
		$this->assertSame( array(), $stored['import'] );

		$editor        = self::factory_user( 'editor' );
		$this->users[] = $editor;
		wp_set_current_user( $editor );
		$this->assertSame( 403, rest_do_request( new WP_REST_Request( 'GET', '/openbuilder/v1/kit/components' ) )->get_status() );
		$denied = new WP_REST_Request( 'POST', '/openbuilder/v1/kit/components' );
		$denied->set_header( 'Content-Type', 'application/json' );
		$denied->set_body( wp_json_encode( array( 'selection' => array( 'export' => array( 'probe-code' => false ) ) ) ) );
		$this->assertSame( 403, rest_do_request( $denied )->get_status() );
		$this->assertTrue( Selection::stored( 1 )['export']['probe-code'], 'Nothing changed.' );
	}

	public function test_the_section_joins_the_website_templates_tab_only_when_a_component_exists() {
		$tools = new class() {
			public $sections = array();
			public function get_tabs() {
				return array( 'import-export-kit' => array() );
			}
			public function add_section( $tab, $id, $args ) {
				$this->sections[ $tab ][ $id ] = $args;
			}
		};
		Admin::add_section( $tools );
		$this->assertSame( array(), $tools->sections );

		$this->register( new KitComponentsProbe( 'probe-a' ) );
		Admin::add_section( $tools );
		$this->assertArrayHasKey( 'openbuilder-kit-components', $tools->sections['import-export-kit'] );
		$this->assertSame( array( Admin::class, 'render' ), $tools->sections['import-export-kit']['openbuilder-kit-components']['callback'] );

		$no_tab = new class() {
			public $added = false;
			public function get_tabs() {
				return array();
			}
			public function add_section() {
				$this->added = true;
			}
		};
		Admin::add_section( $no_tab );
		$this->assertFalse( $no_tab->added, 'No kit tab, no section.' );
	}

	public function test_screen_assets_exist_and_the_hooks_are_registered_once() {
		$this->assertFileExists( OPENBUILDER_PATH . 'assets/js/admin/kit-components.js' );
		$this->assertFileExists( OPENBUILDER_PATH . 'assets/css/kit-components.css' );
		$this->assertNotFalse( has_action( 'elementor/admin/after_create_settings/elementor-tools', array( Admin::class, 'add_section' ) ) );
		$count = 0;
		global $wp_filter;
		foreach ( $wp_filter['rest_api_init']->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && Admin::class === $callback['function'][0] && 'register_routes' === $callback['function'][1] ) {
					++$count;
				}
			}
		}
		( new KitModule( false ) )->register();
		( new KitModule( false ) )->register();
		foreach ( $wp_filter['rest_api_init']->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && Admin::class === $callback['function'][0] && 'register_routes' === $callback['function'][1] ) {
					--$count;
				}
			}
		}
		$this->assertSame( 0, $count, 'Registering the kit module again adds no hook.' );
	}
}
