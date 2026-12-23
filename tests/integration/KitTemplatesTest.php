<?php
/**
 * Kit export, import and revert of theme templates.
 *
 * @package OpenBuilder
 */

use Elementor\Plugin;
use OpenBuilder\ThemeBuilder\Documents\Header;
use OpenBuilder\ThemeBuilder\Kit\Condition_Refs;
use OpenBuilder\ThemeBuilder\Kit\Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Import_Runner;
use OpenBuilder\ThemeBuilder\Kit\Legacy_Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Legacy_Import_Runner;
use OpenBuilder\ThemeBuilder\Kit\Legacy_Revert_Runner;
use OpenBuilder\ThemeBuilder\Kit\Module as KitModule;
use OpenBuilder\ThemeBuilder\Kit\Revert_Runner;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;
use PHPUnit\Framework\TestCase;

/**
 * Theme templates travel in a kit when the premium add-on is absent.
 */
class KitTemplatesTest extends TestCase {

	/**
	 * Conditions manager.
	 *
	 * @var \OpenBuilder\ThemeBuilder\Conditions\ConditionsManager
	 */
	private $manager;

	/**
	 * Posts to delete.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Terms to delete: taxonomy => IDs.
	 *
	 * @var array
	 */
	private $terms = array();

	/**
	 * Users to delete.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Import session IDs used.
	 *
	 * @var string[]
	 */
	private $sessions = array();

	/**
	 * Temp directories to remove.
	 *
	 * @var string[]
	 */
	private $dirs = array();

	protected function setUp(): void {
		if ( ! class_exists( ThemeBuilder::class ) || ! did_action( 'elementor/init' ) || ! class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Module' ) ) {
			$this->markTestSkipped( 'Theme builder or the kit module is not running.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'The premium add-on is active.' );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_set_current_user( 1 );
		$this->manager = ThemeBuilder::instance()->get_conditions_manager();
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
		foreach ( $this->terms as $taxonomy => $ids ) {
			foreach ( $ids as $id ) {
				wp_delete_term( $id, $taxonomy );
			}
		}
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
		$this->manager->get_cache()->regenerate();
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
			is_dir( $path ) ? $this->remove_dir( $path ) : unlink( $path );
		}
		rmdir( $dir );
	}

	private function page( $slug, $unique = true ) {
		$slug = $unique ? $slug . '-' . strtolower( wp_generate_password( 6, false, false ) ) : $slug;
		$id   = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OB kit ' . $slug,
				'post_name'   => $slug,
			)
		);
		$this->assertIsInt( $id );
		$this->posts[] = $id;
		return $id;
	}

	private function template( $type, $title, array $conditions = array() ) {
		$document = Plugin::$instance->documents->create(
			$type,
			array(
				'post_title'  => $title,
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
			)
		);
		$this->assertFalse( is_wp_error( $document ) );
		$id            = $document->get_main_id();
		$this->posts[] = $id;
		if ( $conditions ) {
			$this->manager->save_conditions( $id, $conditions );
		}
		return $id;
	}

	private function conditions_of( $id ) {
		$saved = get_post_meta( $id, '_elementor_conditions', true );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Writes an export result to a temp directory the way a kit is laid out.
	 *
	 * @param array $export Result of Export_Runner.
	 * @return array Import runner data.
	 */
	private function unpack( array $export, $session, array $customization = array() ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-test-' . wp_generate_uuid4();
		mkdir( $dir . '/templates', 0777, true );
		$this->dirs[]     = $dir;
		$this->sessions[] = $session;
		foreach ( $export['files'] as $file ) {
			file_put_contents( $dir . '/' . $file['path'] . '.json', wp_json_encode( $file['data'] ) );
		}
		return array(
			'session_id'               => $session,
			'include'                  => array( 'templates' ),
			'manifest'                 => array( 'templates' => $export['manifest'][0]['templates'] ),
			'extracted_directory_path' => $dir . '/',
			'customization'            => $customization ? $customization : null,
		);
	}

	public function test_runners_are_registered_only_without_the_premium_add_on() {
		$hooks = array(
			'elementor/import-export-customization/export-kit',
			'elementor/import-export-customization/import-kit',
			'elementor/import-export-customization/revert-kit',
		);

		$premium = new KitModule( true );
		$this->assertFalse( $premium->register() );
		foreach ( $hooks as $hook ) {
			$this->assertFalse( has_action( $hook, array( $premium, 'register_import_runner' ) ) );
			$this->assertFalse( has_action( $hook, array( $premium, 'register_export_runner' ) ) );
			$this->assertFalse( has_action( $hook, array( $premium, 'register_revert_runner' ) ) );
		}

		$free = new KitModule( false );
		$this->assertTrue( $free->register() );
		$this->assertSame( 10, has_action( $hooks[0], array( $free, 'register_export_runner' ) ) );
		$this->assertSame( 10, has_action( $hooks[1], array( $free, 'register_import_runner' ) ) );
		$this->assertSame( 10, has_action( $hooks[2], array( $free, 'register_revert_runner' ) ) );
		remove_action( $hooks[0], array( $free, 'register_export_runner' ) );
		remove_action( $hooks[1], array( $free, 'register_import_runner' ) );
		remove_action( $hooks[2], array( $free, 'register_revert_runner' ) );
		foreach ( array( 'export-kit' => 'register_export_runner', 'import-kit' => 'register_import_runner', 'revert-kit' => 'register_revert_runner' ) as $hook => $method ) {
			$this->assertSame( 10, has_action( 'elementor/import-export/' . $hook, array( $free, $method ) ), 'The legacy module too.' );
			remove_action( 'elementor/import-export/' . $hook, array( $free, $method ) );
		}
		remove_filter( 'elementor/import/get_default_settings_conflicts', array( $free, 'add_location_conflicts' ), 10 );

		// This site has no premium add-on, so the theme builder registered its own.
		foreach ( $hooks as $hook ) {
			$this->assertNotFalse( has_action( $hook ), $hook );
		}
	}

	/**
	 * Stand-in for an Elementor export or import process.
	 *
	 * @param array      $include       Included parts.
	 * @param array      $manifest      Manifest.
	 * @param array|null $customization Customization.
	 * @return object
	 */
	private function process( array $include, array $manifest = array(), $customization = null ) {
		return new class( $include, $manifest, $customization ) {
			public $calls = array();
			public $include;
			private $manifest;
			private $customization;
			public function __construct( $include, $manifest, $customization ) {
				$this->include       = $include;
				$this->manifest      = $manifest;
				$this->customization = $customization;
			}
			public function register( $runner, $priority = 0 ) {
				$this->calls[ get_class( $runner ) ] = array( $runner::get_name(), $priority );
			}
			public function get_settings_include() {
				return $this->include;
			}
			public function settings_include( $include ) {
				$this->include = $include;
			}
			public function get_manifest() {
				return $this->manifest;
			}
			public function get_settings_customization() {
				return $this->customization;
			}
		};
	}

	public function test_runners_register_with_elementors_processes() {
		$module = new KitModule( false );
		$spy    = $this->process( array( 'templates' ) );
		$module->register_export_runner( $spy );
		$module->register_import_runner( $spy );
		$module->register_revert_runner( $spy );

		$this->assertSame( array( KitModule::RUNNER_NAME, 10 ), $spy->calls[ Export_Runner::class ] );
		$this->assertSame( array( KitModule::RUNNER_NAME, 10 ), $spy->calls[ Import_Runner::class ] );
		$this->assertSame( array( KitModule::RUNNER_NAME, 0 ), $spy->calls[ Revert_Runner::class ] );
		$this->assertSame( array( 'templates' ), $spy->include );
	}

	public function test_legacy_runners_share_the_logic_and_name() {
		foreach ( array( Legacy_Export_Runner::class, Legacy_Import_Runner::class, Legacy_Revert_Runner::class ) as $class ) {
			$this->assertSame( KitModule::RUNNER_NAME, $class::get_name() );
		}
		$this->assertInstanceOf( \Elementor\App\Modules\ImportExport\Runners\Export\Export_Runner_Base::class, new Legacy_Export_Runner() );
		$this->assertTrue( method_exists( Legacy_Import_Runner::class, 'with_override_ids' ) );
		$this->assertNotFalse( has_action( 'elementor/import-export/import-kit' ) );
		$this->assertNotFalse( has_action( 'elementor/import-export/export-kit' ) );
		$this->assertNotFalse( has_action( 'elementor/import-export/revert-kit' ) );
	}

	public function test_screens_that_leave_templates_out_get_them_added() {
		$this->template( 'header', 'OB kit auto header' );
		$module = new KitModule( false );

		$export = $this->process( array( 'content', 'settings' ) );
		$module->register_export_runner( $export );
		$this->assertSame( array( 'content', 'settings', 'templates' ), $export->include );

		$kept = $this->process( array( 'content' ) );
		add_filter( 'openbuilder/kit/include_templates', '__return_false' );
		$module->register_export_runner( $kept );
		remove_filter( 'openbuilder/kit/include_templates', '__return_false' );
		$this->assertSame( array( 'content' ), $kept->include, 'The filter turns it off.' );

		$off = $this->process( array( 'content' ), array(), array( 'templates' => array( 'themeBuilder' => array( 'enabled' => false ) ) ) );
		$module->register_export_runner( $off );
		$this->assertSame( array( 'content' ), $off->include, 'An explicit choice wins.' );

		$manifest = array( 'templates' => array( 5 => array( 'doc_type' => 'header' ) ) );
		$import   = $this->process( array( 'content' ), $manifest );
		$module->register_import_runner( $import );
		$this->assertSame( array( 'content', 'templates' ), $import->include );

		$other = $this->process( array( 'content' ), array( 'templates' => array( 5 => array( 'doc_type' => 'page' ) ) ) );
		$module->register_import_runner( $other );
		$this->assertSame( array( 'content' ), $other->include, 'Templates of other types are not ours.' );

		$none = $this->process( array( 'content' ), array() );
		$module->register_import_runner( $none );
		$this->assertSame( array( 'content' ), $none->include );
	}

	public function test_import_screen_lists_taken_locations() {
		$page  = $this->page( 'ob-kit-listed' );
		$owner = $this->template( 'header', 'OB kit listed owner', array( 'include/singular/page/' . $page ) );
		$free  = $this->page( 'ob-kit-free' );

		$kit = array(
			7 => array( 'doc_type' => 'header', 'location' => 'header', 'conditions' => array(), 'ob_conditions' => array( array( 'type' => 'include', 'name' => 'singular', 'sub_name' => 'page', 'sub_id' => (string) $page, 'ref' => array( 'object' => 'post', 'type' => 'page', 'slug' => get_post_field( 'post_name', $page ) ) ) ) ),
			8 => array( 'doc_type' => 'header', 'location' => 'header', 'conditions' => array(), 'ob_conditions' => array( array( 'type' => 'include', 'name' => 'singular', 'sub_name' => 'page', 'sub_id' => (string) $free, 'ref' => array( 'object' => 'post', 'type' => 'page', 'slug' => 'does-not-exist-here' ) ) ) ),
			9 => array( 'doc_type' => 'popup', 'location' => 'popup', 'ob_conditions' => array( array( 'type' => 'include', 'name' => 'general', 'sub_name' => '', 'sub_id' => '' ) ) ),
		);
		$conflicts = ( new KitModule( false ) )->add_location_conflicts( array(), $kit );
		$this->assertSame( array( 7 ), array_keys( $conflicts ) );
		$this->assertSame( $owner, $conflicts[7][0]['template_id'] );
		$this->assertSame( 'OB kit listed owner', $conflicts[7][0]['template_title'] );
		$this->assertSame( array( 'x' => 1 ), ( new KitModule( false ) )->add_location_conflicts( array( 'x' => 1 ), array() ) );
	}

	public function test_theme_templates_have_their_own_export_group() {
		$this->assertSame( 'theme-builder', Header::EXPORT_GROUP );
		$this->assertSame( 'theme-builder', Header::get_properties()['export_group'] );
		$types = KitModule::document_types();
		foreach ( array( 'header', 'footer', 'single-post', 'archive', 'popup', 'loop-item', 'section' ) as $type ) {
			$this->assertContains( $type, $types );
		}
		$this->assertNotContains( 'code_snippet', $types, 'Custom code lives in its own post type.' );
		$this->assertNotContains( 'page', $types );
		$this->assertNotContains( 'kit', $types );
	}

	public function test_templates_are_wanted_unless_switched_off() {
		$this->assertTrue( KitModule::wants_templates( array( 'include' => array( 'templates', 'content' ) ) ) );
		$this->assertFalse( KitModule::wants_templates( array( 'include' => array( 'content' ) ) ) );
		$this->assertFalse( KitModule::wants_templates( array() ) );
		$this->assertFalse( KitModule::wants_templates( array( 'include' => array( 'templates' ), 'customization' => array( 'templates' => array( 'themeBuilder' => array( 'enabled' => false ) ) ) ) ) );
		$this->assertTrue( KitModule::wants_templates( array( 'include' => array( 'templates' ), 'customization' => array( 'templates' => array( 'themeBuilder' => array( 'enabled' => true ) ) ) ) ) );
		$this->assertTrue( KitModule::wants_templates( array( 'include' => array( 'templates' ), 'customization' => array( 'templates' => null ) ) ) );
	}

	public function test_manifest_shape() {
		$page   = $this->page( 'ob-kit-shape' );
		$header = $this->template( 'header', 'OB kit header', array( 'include/general', 'exclude/singular/not_found404', 'include/singular/page/' . $page ) );
		$loop   = $this->template( 'loop-item', 'OB kit loop item' );
		$post   = $this->template( 'single-post', 'OB kit single', array( 'include/singular/post' ) );
		$draft  = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'draft',
				'post_title'  => 'OB kit draft',
				'meta_input'  => array( '_elementor_template_type' => 'header' ),
			)
		);
		$this->posts[] = $draft;

		$export = ( new Export_Runner() )->export_templates( array( $header, $loop, $post ) );

		$this->assertSame( array( $header, $loop, $post ), array_keys( $export['manifest'][0]['templates'] ) );
		$this->assertSame( array( 'templates/' . $header, 'templates/' . $loop, 'templates/' . $post ), wp_list_pluck( $export['files'], 'path' ) );
		foreach ( $export['files'] as $file ) {
			$this->assertArrayHasKey( 'content', $file['data'] );
			$this->assertArrayHasKey( 'settings', $file['data'] );
		}

		$entry = $export['manifest'][0]['templates'][ $header ];
		$this->assertSame( 'OB kit header', $entry['title'] );
		$this->assertSame( 'header', $entry['doc_type'] );
		$this->assertArrayHasKey( 'thumbnail', $entry );
		$this->assertSame( 'header', $entry['location'] );

		// Every condition is kept, with a slug beside the page ID.
		$this->assertCount( 3, $entry['ob_conditions'] );
		$this->assertSame( array( 'type' => 'include', 'name' => 'general', 'sub_name' => '', 'sub_id' => '' ), $entry['ob_conditions'][0] );
		$this->assertSame( 'exclude', $entry['ob_conditions'][1]['type'] );
		$this->assertSame( (string) $page, $entry['ob_conditions'][2]['sub_id'] );
		$this->assertSame( array( 'object' => 'post', 'type' => 'page', 'slug' => get_post_field( 'post_name', $page ), 'path' => get_page_uri( $page ) ), $entry['ob_conditions'][2]['ref'] );

		// The premium add-on reads only the first plain include condition.
		$this->assertSame( array( array( 'type' => 'include', 'name' => 'general', 'sub_name' => '', 'sub_id' => '' ) ), $entry['conditions'] );

		$this->assertSame( array(), $export['manifest'][0]['templates'][ $loop ]['ob_conditions'], 'Loop items have no conditions.' );

		// The export of the whole site lists published theme templates only.
		$ids = ( new Export_Runner() )->find_template_ids();
		$this->assertContains( $header, $ids );
		$this->assertNotContains( $draft, $ids );
		foreach ( $ids as $id ) {
			$this->assertContains( get_post_meta( $id, '_elementor_template_type', true ), KitModule::document_types() );
		}
	}

	public function test_taxonomy_and_author_conditions_get_slugs() {
		$term = wp_insert_term( 'OB kit term', 'category', array( 'slug' => 'ob-kit-term' ) ); // Terms keep their slug: a leftover would make this fail, which is the right alarm.
		$this->assertFalse( is_wp_error( $term ) );
		$this->terms['category'][] = $term['term_id'];
		$user                      = wp_insert_user(
			array(
				'user_login'    => 'ob-kit-author-' . strtolower( wp_generate_password( 6, false, false ) ),
				'user_nicename' => 'ob-kit-author-' . strtolower( wp_generate_password( 6, false, false ) ),
				'user_pass'     => wp_generate_password(),
				'user_email'    => wp_generate_uuid4() . '@example.invalid',
			)
		);
		$this->assertFalse( is_wp_error( $user ) );
		$this->users[] = $user;

		$refs    = new Condition_Refs( $this->manager );
		$term_id = $term['term_id'];

		$entry = $refs->describe( 'include/archive/category/' . $term_id );
		$this->assertSame( array( 'object' => 'term', 'type' => 'category', 'slug' => 'ob-kit-term' ), $entry['ref'] );

		$entry = $refs->describe( 'include/archive/author/' . $user );
		$this->assertSame( array( 'object' => 'author', 'slug' => get_userdata( $user )->user_nicename ), $entry['ref'] );

		$this->assertArrayNotHasKey( 'ref', $refs->describe( 'include/archive/category' ) );
		$this->assertArrayNotHasKey( 'ref', $refs->describe( 'include/singular/page/987654321' ), 'A missing object has no reference.' );
	}

	public function test_conditions_follow_imported_content_then_slugs_and_unresolved_ones_are_dropped() {
		$old_page = $this->page( 'ob-kit-remap' );
		$term     = wp_insert_term( 'OB kit remap', 'category', array( 'slug' => 'ob-kit-remap' ) );
		$this->terms['category'][] = $term['term_id'];
		$old_term                  = $term['term_id'];

		$refs    = new Condition_Refs( $this->manager );
		$entries = $refs->describe_all(
			array(
				'include/singular/page/' . $old_page,
				'include/archive/category/' . $old_term,
				'exclude/singular/page/987654321',
				'include/singular/not_found404',
				'include/general',
			)
		);
		// A page that was never on this site: the entry carries an ID and no slug.
		$entries[] = $refs->describe( 'include/singular/page/987654322' );

		// 1. Same IDs, nothing imported: found again by slug.
		$same = $refs->resolve_all( $entries );
		$this->assertSame(
			array( 'include/singular/page/' . $old_page, 'include/archive/category/' . $old_term, 'include/singular/not_found404', 'include/general' ),
			$same['conditions']
		);
		$this->assertCount( 2, $same['unresolved'] );
		$this->assertSame( 'exclude/singular/page/987654321', $same['unresolved'][0]['condition'] );

		// 2. The kit brought its own copies: the imported IDs win over a slug match.
		$new_page = $this->page( 'ob-kit-remap-imported' );
		$new_term = wp_insert_term( 'OB kit remap imported', 'category', array( 'slug' => 'ob-kit-remap-imported' ) );
		$this->terms['category'][] = $new_term['term_id'];
		$mapped = $refs->resolve_all( $entries, array( $old_page => $new_page ), array( $old_term => $new_term['term_id'] ) );
		$this->assertContains( 'include/singular/page/' . $new_page, $mapped['conditions'] );
		$this->assertContains( 'include/archive/category/' . $new_term['term_id'], $mapped['conditions'] );
		$this->assertNotContains( 'include/singular/page/' . $old_page, $mapped['conditions'] );

		// 3. The object has a new ID on this site: only the slug is left.
		$old_slug = get_post_field( 'post_name', $old_page );
		wp_delete_post( $old_page, true );
		$moved = $this->page( $old_slug, false );
		$found = $refs->resolve_all( $entries );
		$this->assertContains( 'include/singular/page/' . $moved, $found['conditions'] );
		$this->assertNotContains( 'include/singular/page/' . $old_page, $found['conditions'] );

		// 4. Once the slug is gone as well, the condition is dropped and reported.
		wp_delete_post( $moved, true );
		$lost = $refs->resolve_all( $entries );
		$this->assertCount( 3, $lost['unresolved'] );
		$this->assertSame( $old_slug, $lost['unresolved'][0]['ref']['slug'] );
	}

	public function test_kits_written_by_the_premium_add_on_are_read() {
		$refs    = new Condition_Refs( $this->manager );
		$entries = $refs->entries_from_manifest(
			array(
				'conditions' => array(
					array(
						'type'     => 'include',
						'name'     => 'general',
						'sub_name' => '',
						'sub_id'   => '',
					),
				),
			)
		);
		$this->assertSame( array( 'include/general' ), $refs->resolve_all( $entries )['conditions'] );
		$this->assertSame( array(), $refs->entries_from_manifest( array() ) );

		$parts = $refs->entries_from_manifest( array( 'conditions' => array( array( 'include', 'archive', 'search', '' ) ) ) );
		$this->assertSame( array( 'include/archive/search' ), $refs->resolve_all( $parts )['conditions'] );
	}

	public function test_import_keeps_occupied_locations_unless_overridden_and_revert_restores_them() {
		$page  = $this->page( 'ob-kit-conflict' );
		$owner = $this->template( 'header', 'OB kit owner', array( 'include/singular/page/' . $page ) );
		$other = $this->template( 'footer', 'OB kit footer owner', array( 'include/singular/page/' . $page, 'exclude/singular/page/1' ) );
		$kit   = $this->template( 'header', 'OB kit imported header', array( 'include/singular/page/' . $page ) );
		$popup = $this->template( 'popup', 'OB kit imported popup', array( 'include/singular/page/' . $page ) );

		$exporter = new Export_Runner();
		$export   = $exporter->export_templates( array( $kit, $popup ) );
		wp_delete_post( $kit, true );
		wp_delete_post( $popup, true );

		// 1. No override: the header is created, but the occupied place stays with its owner.
		$importer = new Import_Runner();
		$data     = $this->unpack( $export, 'obkit-s1' );
		$this->assertTrue( $importer->should_import( $data ) );
		$result = $importer->import( $data, array() );

		$this->assertSame( array(), $result['templates']['failed'] );
		$this->assertCount( 2, $result['templates']['succeed'] );
		$this->assertSame( array( 'header' => 1, 'popup' => 1 ), $result['templates']['succeed_summary'] );
		$new_header = $result['templates']['succeed'][ $kit ];
		$new_popup  = $result['templates']['succeed'][ $popup ];
		$this->assertSame( 'OB kit imported header', get_the_title( $new_header ) );
		$this->assertSame( 'header', get_post_meta( $new_header, '_elementor_template_type', true ) );
		$this->assertSame( 'obkit-s1', get_post_meta( $new_header, '_elementor_import_session_id', true ) );
		$this->assertSame( array(), $this->conditions_of( $new_header ), 'An occupied place is not taken.' );
		$this->assertSame( array( 'include/singular/page/' . $page ), $this->conditions_of( $owner ) );
		$this->assertSame( array( 'include/singular/page/' . $page ), $this->conditions_of( $new_popup ), 'Popups can share a place.' );

		$report = $result[ KitModule::RUNNER_NAME ];
		$this->assertSame( array( $owner ), $report['skipped'][0]['held_by'], 'The REST response shows what was skipped.' );
		$this->assertCount( 2, $report['created'] );

		$notes = $importer->get_import_session_metadata();
		$this->assertSame( array(), $notes['removed_conditions'] );
		$this->assertCount( 1, $notes['skipped'] );
		$this->assertSame( $new_header, $notes['skipped'][0]['template'] );
		$this->assertSame( array( $owner ), $notes['skipped'][0]['held_by'] );

		// 2. Override: the condition moves to the new header; the old owner's list is kept for the revert.
		$importer = new Import_Runner();
		$data     = $this->unpack( $export, 'obkit-s2', array( 'templates' => array( 'themeBuilder' => array( 'overrideConditions' => array( (string) $kit ) ) ) ) );
		$result   = $importer->import( $data, array() );
		$moved    = $result['templates']['succeed'][ $kit ];
		$this->assertSame( array( 'include/singular/page/' . $page ), $this->conditions_of( $moved ) );
		$this->assertSame( array(), $this->conditions_of( $owner ) );
		$this->assertSame( array( 'include/singular/page/' . $page, 'exclude/singular/page/1' ), $this->conditions_of( $other ), 'A footer is another location.' );

		$notes = $importer->get_import_session_metadata();
		$this->assertSame( array( $owner => array( 'include/singular/page/' . $page ) ), $notes['removed_conditions'] );
		$this->assertSame( array(), $notes['skipped'] );
		$this->assertArrayHasKey( $moved, $this->manager->get_cache()->get_by_location( 'header' ) );

		// 3. Revert of that session.
		$session = array(
			'session_id' => 'obkit-s2',
			'runners'    => array( KitModule::RUNNER_NAME => $notes ),
		);
		$revert = new Revert_Runner();
		$this->assertTrue( $revert->should_revert( $session ) );
		$this->assertFalse( $revert->should_revert( array( 'session_id' => 'obkit-s2', 'runners' => array( 'templates' => array() ) ) ) );
		$revert->revert( $session );

		$this->assertNull( get_post( $moved ) );
		$this->assertNull( get_post( $result['templates']['succeed'][ $popup ] ) );
		$this->assertSame( array( 'include/singular/page/' . $page ), $this->conditions_of( $owner ), 'The old owner has its place back.' );
		$this->assertNotNull( get_post( $new_header ), 'Another import session is left alone.' );
		$this->assertArrayNotHasKey( $moved, $this->manager->get_cache()->get_by_location( 'header' ) );
		$this->assertArrayHasKey( $owner, $this->manager->get_cache()->get_by_location( 'header' ) );
	}

	/**
	 * Imports one header and returns the pieces the review tests need.
	 *
	 * @param string $session Session ID.
	 * @param array  $custom  Customization.
	 * @return array
	 */
	private function import_one_header( $session, array $custom = array(), array $conditions = array() ) {
		$kit    = $this->template( 'header', 'OB kit one header ' . $session, $conditions );
		$export = ( new Export_Runner() )->export_templates( array( $kit ) );
		wp_delete_post( $kit, true );
		$data     = $this->unpack( $export, $session, $custom );
		$importer = new Import_Runner();
		return array( $kit, $data, $importer, $importer->import( $data, array() ) );
	}

	public function test_revert_deletes_only_what_the_import_recorded() {
		list( $kit, $data, $importer, $result ) = $this->import_one_header( 'obkit-rv1' );
		$new   = $result['templates']['succeed'][ $kit ];
		$notes = $importer->get_import_session_metadata();
		$this->assertSame( array( $new ), $notes['created'] );

		// A later duplicate inherits the session marker but is not part of the import.
		$copy = $this->template( 'header', 'OB kit later duplicate' );
		update_post_meta( $copy, '_elementor_import_session_id', 'obkit-rv1' );

		$session = array( 'session_id' => 'obkit-rv1', 'runners' => array( KitModule::RUNNER_NAME => $notes ) );
		( new Revert_Runner() )->revert( $session );
		$this->assertNull( get_post( $new ) );
		$this->assertNotNull( get_post( $copy ), 'A duplicate is not deleted.' );

		// An empty ledger deletes nothing, even for tagged posts.
		( new Revert_Runner() )->revert( array( 'session_id' => 'obkit-rv1', 'runners' => array( KitModule::RUNNER_NAME => array() ) ) );
		$this->assertNotNull( get_post( $copy ) );

		// A recorded post that lost the marker is also left alone.
		delete_post_meta( $copy, '_elementor_import_session_id' );
		( new Revert_Runner() )->revert( array( 'session_id' => 'obkit-rv1', 'runners' => array( KitModule::RUNNER_NAME => array( 'created' => array( $copy ) ) ) ) );
		$this->assertNotNull( get_post( $copy ) );
	}

	public function test_a_failing_template_import_leaves_no_orphan_and_no_callback() {
		$kit    = $this->template( 'header', 'OB kit failing header' );
		$ok     = $this->template( 'footer', 'OB kit surviving footer' );
		$export = ( new Export_Runner() )->export_templates( array( $kit, $ok ) );
		wp_delete_post( $kit, true );
		wp_delete_post( $ok, true );
		$data = $this->unpack( $export, 'obkit-fail' );

		$thrower = function ( $document ) {
			if ( 'header' === $document->get_name() ) {
				throw new \Error( 'widget import exploded' );
			}
		};
		add_action( 'elementor/document/after_save', $thrower );
		$importer = new Import_Runner();
		$result   = $importer->import( $data, array() );
		remove_action( 'elementor/document/after_save', $thrower );

		$this->assertArrayHasKey( $kit, $result['templates']['failed'] );
		$this->assertArrayHasKey( $ok, $result['templates']['succeed'] );
		$this->assertFalse( has_filter( 'elementor/template_library/import_images/new_attachment' ) );
		$orphans = get_posts( array( 'post_type' => 'elementor_library', 'title' => 'OB kit failing header', 'post_status' => 'any', 'fields' => 'ids' ) );
		$this->assertSame( array(), $orphans, 'The half-made template is removed.' );
		$notes = $importer->get_import_session_metadata();
		$this->assertSame( array( $result['templates']['succeed'][ $ok ] ), $notes['created'], 'Finished templates stay revertable.' );
	}

	public function test_malformed_template_files_fail_one_template_only() {
		$kit    = $this->template( 'header', 'OB kit broken file' );
		$ok     = $this->template( 'footer', 'OB kit fine file' );
		$export = ( new Export_Runner() )->export_templates( array( $kit, $ok ) );
		wp_delete_post( $kit, true );
		wp_delete_post( $ok, true );
		$data = $this->unpack( $export, 'obkit-bad' );
		file_put_contents( $data['extracted_directory_path'] . 'templates/' . $kit . '.json', '{not json' );

		$importer = new Import_Runner();
		$result   = $importer->import( $data, array() );
		$this->assertArrayHasKey( $kit, $result['templates']['failed'] );
		$this->assertArrayHasKey( $ok, $result['templates']['succeed'] );
		$this->assertCount( 1, $importer->get_import_session_metadata()['created'] );
	}

	public function test_a_failed_override_write_restores_the_owner_and_reports_it() {
		$page  = $this->page( 'ob-kit-failwrite' );
		$owner = $this->template( 'header', 'OB kit failwrite owner', array( 'include/singular/page/' . $page ) );
		$block = function ( $check, $object_id, $key ) use ( $owner ) {
			return ( '_elementor_conditions' === $key && (int) $object_id !== $owner ) ? false : $check;
		};
		$kit    = $this->template( 'header', 'OB kit failwrite kit', array( 'include/singular/page/' . $page ) );
		$export = ( new Export_Runner() )->export_templates( array( $kit ) );
		wp_delete_post( $kit, true );
		$data = $this->unpack( $export, 'obkit-fw', array( 'templates' => array( 'themeBuilder' => array( 'overrideConditions' => array( (string) $kit ) ) ) ) );

		add_filter( 'update_post_metadata', $block, 10, 3 );
		$importer = new Import_Runner();
		$result   = $importer->import( $data, array() );
		remove_filter( 'update_post_metadata', $block, 10 );

		$this->assertSame( array( 'include/singular/page/' . $page ), $this->conditions_of( $owner ), 'The owner keeps its place.' );
		$this->assertArrayHasKey( $kit, $result['templates']['failed'] );
		$this->assertSame( array(), $importer->get_import_session_metadata()['removed_conditions'] );
		$this->assertSame( array(), $this->conditions_of( $result['templates']['succeed'][ $kit ] ) );
	}

	public function test_conditions_and_location_in_kit_meta_are_ignored() {
		$kit    = $this->template( 'popup', 'OB kit meta popup' );
		$export = ( new Export_Runner() )->export_templates( array( $kit ) );
		wp_delete_post( $kit, true );
		$export['files'][0]['data']['metadata']['_elementor_conditions'] = array( 'include/general' );
		$export['files'][0]['data']['metadata']['_elementor_location']   = 'bogus';
		$data   = $this->unpack( $export, 'obkit-meta' );
		$result = ( new Import_Runner() )->import( $data, array() );
		$new    = $result['templates']['succeed'][ $kit ];
		$this->assertSame( array(), $this->conditions_of( $new ), 'Conditions only come from the validated manifest.' );
		$this->assertNotSame( 'bogus', get_post_meta( $new, '_elementor_location', true ) );
	}

	public function test_revert_keeps_conditions_an_admin_added_after_the_import() {
		$page  = $this->page( 'ob-kit-keepedit' );
		$owner = $this->template( 'header', 'OB kit keepedit owner', array( 'include/singular/page/' . $page ) );
		list( $kit, , $importer, $result ) = $this->import_one_header( 'obkit-ke', array( 'templates' => array( 'themeBuilder' => array( 'overrideConditions' => array() ) ) ), array( 'include/singular/page/' . $page ) );
		// The helper exports its own template; override it by id after the fact.
		$importer = new Import_Runner();
		$export   = ( new Export_Runner() )->export_templates( array( $owner ) );
		$data     = $this->unpack( $export, 'obkit-ke2', array( 'templates' => array( 'themeBuilder' => array( 'overrideConditions' => array( (string) $owner ) ) ) ) );
		$this->manager->save_conditions( $owner, array( 'include/singular/page/' . $page ) );
		$result = $importer->import( $data, array() );
		$this->assertSame( array(), $this->conditions_of( $owner ), 'The import moved the place.' );

		// An admin gives the old owner another condition afterwards.
		$this->manager->save_conditions( $owner, array( 'exclude/singular/page/1' ) );
		( new Revert_Runner() )->revert( array( 'session_id' => 'obkit-ke2', 'runners' => array( KitModule::RUNNER_NAME => $importer->get_import_session_metadata() ) ) );

		$this->assertEqualsCanonicalizing( array( 'exclude/singular/page/1', 'include/singular/page/' . $page ), $this->conditions_of( $owner ) );
	}

	public function test_pages_with_the_same_slug_resolve_by_full_path() {
		$parent_a = $this->page( 'ob-kit-pa' );
		$parent_b = $this->page( 'ob-kit-pb' );
		$slug     = 'ob-kit-contact-' . strtolower( wp_generate_password( 5, false, false ) );
		$child    = function ( $parent ) use ( $slug ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'OB kit child', 'post_name' => $slug, 'post_parent' => $parent ) );
			$this->posts[] = $id;
			return $id;
		};
		$a    = $child( $parent_a );
		$b    = $child( $parent_b );
		$refs = new \OpenBuilder\ThemeBuilder\Kit\Condition_Refs( $this->manager );

		$entries = $refs->describe_all( array( 'include/singular/page/' . $b ) );
		$this->assertStringContainsString( '/' . $slug, $entries[0]['ref']['path'] );
		$found = $refs->resolve_all( $entries );
		$this->assertSame( array( 'include/singular/page/' . $b ), $found['conditions'], 'The second page, not the first.' );

		// A Pro-written kit only has the slug: two matches are ambiguous and reported, not guessed.
		unset( $entries[0]['ref']['path'] );
		$ambiguous = $refs->resolve_all( $entries );
		$this->assertSame( array(), $ambiguous['conditions'] );
		$this->assertCount( 1, $ambiguous['unresolved'] );
		$this->assertNotSame( $a, $b );
	}

	public function test_conditions_are_remapped_when_the_import_runs() {
		$old_page = $this->page( 'ob-kit-run-remap' );
		$header   = $this->template( 'popup', 'OB kit remapped popup', array( 'include/singular/post', 'exclude/singular/page/' . $old_page, 'include/singular/page/987654323' ) );
		$export   = ( new Export_Runner() )->export_templates( array( $header ) );
		wp_delete_post( $header, true );

		// The page of the kit arrives with another ID.
		$new_page = $this->page( 'ob-kit-run-remap-copy' );
		$importer = new Import_Runner();
		$data     = $this->unpack( $export, 'obkit-s3' );
		$result   = $importer->import( $data, array( 'content' => array( 'page' => array( 'succeed' => array( $old_page => $new_page ) ) ) ) );
		$new      = $result['templates']['succeed'][ $header ];

		$this->assertNotContains( 'exclude/singular/page/' . $old_page, $this->conditions_of( $new ) );
		$this->assertSame( array( 'include/singular/post', 'exclude/singular/page/' . $new_page ), $this->conditions_of( $new ) );

		$this->assertSame( 'include/singular/page/987654323', $result[ KitModule::RUNNER_NAME ]['unresolved'][0]['condition'] );
		$notes = $importer->get_import_session_metadata();
		$this->assertCount( 1, $notes['unresolved'] );
		$this->assertSame( 'include/singular/page/987654323', $notes['unresolved'][0]['condition'] );
		$this->assertSame( $new, $notes['unresolved'][0]['template'] );
		$this->assertSame( array( $new ), $notes['created'] );
	}

	public function test_section_keeps_its_location() {
		$locations = ThemeBuilder::instance()->get_locations_manager();
		$locations->get_locations(); // Runs the one-time registration first.
		$locations->register_location( 'ob_test_section', array( 'multiple' => true, 'public' => false ) );
		$page    = $this->page( 'ob-kit-section' );
		$section = $this->template( 'section', 'OB kit section', array( 'include/singular/page/' . $page ) );
		update_post_meta( $section, '_elementor_location', 'ob_test_section' );
		$this->manager->get_cache()->regenerate();
		$this->assertSame( 'ob_test_section', Plugin::$instance->documents->get( $section )->get_location() );

		$export = ( new Export_Runner() )->export_templates( array( $section ) );
		$this->assertSame( 'ob_test_section', $export['manifest'][0]['templates'][ $section ]['location'] );
		wp_delete_post( $section, true );

		$importer = new Import_Runner();
		$result   = $importer->import( $this->unpack( $export, 'obkit-s4' ), array() );
		$new      = $result['templates']['succeed'][ $section ];

		$this->assertSame( 'ob_test_section', get_post_meta( $new, '_elementor_location', true ) );
		$this->assertSame( 'ob_test_section', Plugin::$instance->documents->get( $new )->get_location() );
		$this->assertSame( array( 'include/singular/page/' . $page ), $this->conditions_of( $new ) );
		$this->assertArrayHasKey( $new, $this->manager->get_cache()->get_by_location( 'ob_test_section' ) );
	}

	public function test_popup_display_settings_travel_with_the_template() {
		$popup = $this->template( 'popup', 'OB kit popup' );
		$this->assertSame( 'popup', get_post_meta( $popup, '_elementor_template_type', true ) );

		$export = ( new Export_Runner() )->export_templates( array( $popup ) );
		$this->assertArrayHasKey( 'display_settings', $export['files'][0]['data'] );
		$this->assertArrayHasKey( 'triggers', $export['files'][0]['data']['display_settings'] );
		$this->assertArrayHasKey( 'timing', $export['files'][0]['data']['display_settings'] );
	}

	public function test_nothing_is_imported_without_templates_in_the_kit_or_the_choice() {
		$importer = new Import_Runner();
		$this->assertFalse( $importer->should_import( array( 'include' => array( 'templates' ), 'extracted_directory_path' => '/tmp/x/', 'manifest' => array() ) ) );
		$this->assertFalse( $importer->should_import( array( 'include' => array( 'content' ), 'extracted_directory_path' => '/tmp/x/', 'manifest' => array( 'templates' => array( 1 => array() ) ) ) ) );
		$this->assertTrue( $importer->should_import( array( 'include' => array( 'templates' ), 'extracted_directory_path' => '/tmp/x/', 'manifest' => array( 'templates' => array( 1 => array() ) ) ) ) );
		$this->assertFalse( ( new Export_Runner() )->should_export( array( 'include' => array( 'content' ) ) ) );
		$this->assertTrue( ( new Export_Runner() )->should_export( array( 'include' => array( 'templates' ) ) ) );
	}
}
