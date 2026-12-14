<?php
/**
 * Kit component for global widgets.
 *
 * @package OpenBuilder
 */

use Elementor\Plugin;
use OpenBuilder\ThemeBuilder\Kit\Components\Component_Interface;
use OpenBuilder\ThemeBuilder\Kit\Components\GlobalWidgets\Component;
use OpenBuilder\ThemeBuilder\Kit\Components\GlobalWidgets\Reference_Map;
use OpenBuilder\ThemeBuilder\Kit\Components\Manager;
use OpenBuilder\ThemeBuilder\Kit\Components\Registry;
use OpenBuilder\ThemeBuilder\Kit\Components\Selection;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\ThemeBuilder\Kit\Components\SiteTemplates\Component as Site_Templates;
use OpenBuilder\Widgets\Forms\Global_Widgets;
use PHPUnit\Framework\TestCase;

/**
 * Global widgets travel in a kit with the pages that share them, and come back out with a revert.
 */
class KitGlobalWidgetsTest extends TestCase {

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

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Module' ) ) {
			$this->markTestSkipped( 'Elementor or the kit module is not running.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'The premium add-on is active.' );
		}
		wp_set_current_user( 1 );
		delete_user_meta( 1, Selection::META_KEY );
		add_filter( 'openbuilder/kit/components', array( $this, 'only_these' ), 99 );
		Registry::reset();
	}

	/**
	 * Keeps the global widgets and site templates components only.
	 *
	 * @param array $components Components.
	 * @return array
	 */
	public function only_these( $components ) {
		return array_values(
			array_filter(
				(array) $components,
				static function ( $component ) {
					return $component instanceof Component || $component instanceof Site_Templates;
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
			Reference_Map::forget( $session );
		}
		foreach ( $wpdb->get_results( "SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE 'obk03%'" ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_delete_post( (int) $row->ID, true );
		}
		foreach ( array( 'elementor_import_sessions', 'elementor_revert_sessions' ) as $option ) {
			$records = get_option( $option );
			if ( is_array( $records ) ) {
				$kept = array_filter(
					$records,
					static function ( $record ) {
						return ! isset( $record['kit_title'] ) || 'obk03 kit' !== $record['kit_title'];
					}
				);
				if ( count( $kept ) !== count( $records ) ) {
					update_option( $option, $kept, false );
				}
			}
		}
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
		Reference_Map::keep_references( false );
		delete_user_meta( 1, Selection::META_KEY );
		remove_filter( 'openbuilder/kit/include_templates', '__return_false' );
		remove_filter( 'openbuilder/kit/components', array( $this, 'only_these' ), 99 );
		remove_all_filters( 'openbuilder/kit/global_widgets/export_ids' );
		remove_all_filters( 'openbuilder/kit/global_widgets/import_ids' );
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

	/**
	 * Creates a published global widget template.
	 *
	 * @param string $title  Post title (and heading text).
	 * @param string $status Post status.
	 * @return int
	 */
	private function widget( $title, $status = 'publish' ) {
		$document = Plugin::$instance->documents->create(
			'widget',
			array(
				'post_title'  => $title,
				'post_type'   => \Elementor\TemplateLibrary\Source_Local::CPT,
				'post_status' => $status,
			)
		);
		$this->assertFalse( is_wp_error( $document ) );
		$id = (int) $document->get_main_id();
		update_post_meta( $id, Global_Widgets::WIDGET_TYPE_META_KEY, 'heading' );
		$document = Plugin::$instance->documents->get( $id, false );
		$document->save(
			array(
				'elements' => array(
					array(
						'id'         => 'wd' . wp_rand( 100000, 999999 ),
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array( 'title' => $title . ' text' ),
						'elements'   => array(),
					),
				),
				'settings' => array(),
			)
		);
		if ( 'publish' !== $status ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => $status,
				)
			);
		}
		return $id;
	}

	/**
	 * Creates a published page template whose container holds an instance of a global widget.
	 *
	 * @param string $title     Title.
	 * @param int    $widget_id Widget template ID the instance points at.
	 * @return int
	 */
	private function page( $title, $widget_id ) {
		$document = Plugin::$instance->documents->create(
			'page',
			array(
				'post_title'  => $title,
				'post_type'   => \Elementor\TemplateLibrary\Source_Local::CPT,
				'post_status' => 'publish',
			)
		);
		$this->assertFalse( is_wp_error( $document ) );
		$document->save(
			array(
				'elements' => array(
					array(
						'id'       => 'pc' . wp_rand( 100000, 999999 ),
						'elType'   => 'container',
						'settings' => array(),
						'elements' => array(
							array(
								'id'         => 'pw' . wp_rand( 100000, 999999 ),
								'elType'     => 'widget',
								'widgetType' => 'heading',
								'templateID' => $widget_id,
								'settings'   => array( 'title' => $title . ' snapshot' ),
								'elements'   => array(),
							),
						),
					),
				),
				'settings' => array(),
			)
		);
		wp_update_post(
			array(
				'ID'          => $document->get_main_id(),
				'post_status' => 'publish',
			)
		);
		return (int) $document->get_main_id();
	}

	/**
	 * The instance element of a page, as stored.
	 *
	 * @param int $page_id Page.
	 * @return array
	 */
	private function instance( $page_id ) {
		$data = json_decode( (string) get_post_meta( $page_id, '_elementor_data', true ), true );
		$this->assertIsArray( $data );
		return $data[0]['elements'][0];
	}

	/**
	 * Fake kit directory and runner data from component exports.
	 *
	 * @param string $session Session ID.
	 * @param array  $results Results of the components' export().
	 * @return array
	 */
	private function kit_from( $session, array $results ) {
		$manifest = array();
		$files    = array();
		foreach ( $results as $result ) {
			foreach ( $result['manifest'] as $entry ) {
				$manifest += $entry['templates'];
			}
			foreach ( $result['files'] as $file ) {
				$files[ substr( $file['path'], strlen( 'templates/' ) ) ] = $file['data'];
			}
		}
		return $this->kit( $session, $manifest, $files );
	}

	private function kit( $session, array $manifest, array $files ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-gw-' . wp_generate_uuid4();
		mkdir( $dir . '/templates', 0777, true );
		$this->dirs[]     = $dir;
		$this->sessions[] = $session;
		foreach ( $files as $id => $content ) {
			file_put_contents( $dir . '/templates/' . $id . '.json', is_string( $content ) ? $content : wp_json_encode( $content ) );
		}
		return array(
			'session_id'               => $session,
			'include'                  => array( 'templates' ),
			'manifest'                 => array( 'templates' => $manifest ),
			'extracted_directory_path' => $dir . '/',
			'customization'            => null,
		);
	}

	private function state( $post_id ) {
		$post = get_post( $post_id );
		return array(
			'modified' => $post->post_modified_gmt,
			'title'    => $post->post_title,
			'data'     => md5( (string) get_post_meta( $post_id, '_elementor_data', true ) ),
			'type'     => get_post_meta( $post_id, '_elementor_template_type', true ),
			'included' => get_post_meta( $post_id, Global_Widgets::INCLUDED_POSTS_META_KEY, true ),
		);
	}

	private function titled( $like ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'elementor_library' AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Imports a kit made from the two pages and the widget they share.
	 *
	 * @param string $session Session.
	 * @param array  $exports Exports.
	 * @return array Manager::import() result.
	 */
	private function import_exports( $session, array $exports ) {
		return Manager::import( $this->kit_from( $session, $exports ), array() );
	}

	/**
	 * Title the page shows for its global widget: read from the rendered element the page stores for display.
	 *
	 * @param int $page_id   Page.
	 * @param int $widget_id Widget the page must point at.
	 * @return string
	 */
	private function rendered_title( $page_id, $widget_id ) {
		ob_start();
		$html = Plugin::$instance->frontend->get_builder_content( $page_id, true );
		ob_end_clean();
		$this->assertSame( 1, preg_match( '/data="([A-Za-z0-9+\/=]+)"/', $html, $found ), 'The page renders its widget.' );
		$element = json_decode( base64_decode( $found[1] ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$this->assertSame( $widget_id, (int) $element['templateID'] );
		return (string) $element['settings']['title'];
	}

	/* ------------------------------------------------------------------ identity */

	public function test_the_component_follows_pros_names() {
		$component = new Component();
		$this->assertSame( 'global-widgets', $component->get_name() );
		$this->assertSame( 'templates', $component->get_group() );
		$this->assertSame( 'globalWidgets', $component->get_flag() );
		$this->assertSame( array( 'templates' ), $component->get_manifest_keys() );
		$this->assertTrue( $component->is_available() );
		$this->assertTrue( Registry::is_valid( $component ) );
		$this->assertSame( array( 'global-widgets', 'site-templates' ), array_keys( Registry::available() ) );
		$this->assertSame( 'global-widget', \OpenBuilder\Widgets\Forms\Widget_Document::EXPORT_GROUP );
	}

	/* ------------------------------------------------------------------ export */

	public function test_export_writes_published_global_widgets_only() {
		$widget = $this->widget( 'obk03 shared' );
		$draft  = $this->widget( 'obk03 draft', 'draft' );
		$page   = $this->page( 'obk03 page', $widget );

		$result = ( new Component() )->export( array() );
		$this->assertCount( 1, $result['manifest'] );
		$manifest = $result['manifest'][0]['templates'];

		$this->assertArrayHasKey( $widget, $manifest );
		$this->assertArrayNotHasKey( $draft, $manifest, 'A draft widget is not exported.' );
		$this->assertArrayNotHasKey( $page, $manifest, 'Pages belong to the site templates component.' );
		$this->assertSame( 'widget', $manifest[ $widget ]['doc_type'] );
		$this->assertSame( 'obk03 shared', $manifest[ $widget ]['title'] );

		$paths = array_column( $result['files'], 'path' );
		$this->assertContains( 'templates/' . $widget, $paths );
		foreach ( $result['files'] as $file ) {
			if ( 'templates/' . $widget === $file['path'] ) {
				$this->assertCount( 1, $file['data']['content'] );
				$this->assertSame( 'heading', $file['data']['content'][0]['widgetType'] );
				$this->assertSame( 'obk03 shared text', $file['data']['content'][0]['settings']['title'] );
			}
		}

		// The page export names the widget, and keeps the instance a global one.
		$page_export = ( new Site_Templates() )->export( array() );
		$this->assertArrayHasKey( $page, $page_export['manifest'][0]['templates'] );
		$this->assertArrayNotHasKey( $widget, $page_export['manifest'][0]['templates'] );
	}

	public function test_export_filter_leaves_single_widgets_out() {
		$keep = $this->widget( 'obk03 keep' );
		$skip = $this->widget( 'obk03 skip' );
		add_filter(
			'openbuilder/kit/global_widgets/export_ids',
			static function ( $ids ) use ( $skip ) {
				return array_diff( $ids, array( $skip ) );
			}
		);
		$manifest = ( new Component() )->export( array() )['manifest'][0]['templates'];
		$this->assertArrayHasKey( $keep, $manifest );
		$this->assertArrayNotHasKey( $skip, $manifest );
	}

	/* ------------------------------------------------------------------ import */

	public function test_two_pages_sharing_a_widget_still_share_one_imported_widget_and_edits_reach_both() {
		$widget = $this->widget( 'obk03 shared' );
		$other  = $this->widget( 'obk03 bystander' );
		$page_a = $this->page( 'obk03 page a', $widget );
		$page_b = $this->page( 'obk03 page b', $widget );
		$this->assertSame( 'global', $this->instance( $page_a )['widgetType'] );

		$before = array(
			$widget => $this->state( $widget ),
			$other  => $this->state( $other ),
			$page_a => $this->state( $page_a ),
			$page_b => $this->state( $page_b ),
		);
		$exports = array( ( new Component() )->export( array() ), ( new Site_Templates() )->export( array() ) );
		$count   = count( $this->titled( 'obk03%' ) );

		$session = 'obk03-s-' . wp_generate_password( 8, false );
		$done    = $this->import_exports( $session, $exports );
		$this->assertSame( 'imported', $done['result'][ Manager::RUNNER_NAME ]['components']['global-widgets']['status'] );
		$this->assertSame( 'imported', $done['result'][ Manager::RUNNER_NAME ]['components']['site-templates']['status'] );

		$widgets = $done['result']['content']['openbuilder-global-widgets'];
		$this->assertSame( array(), $widgets['failed'] );
		$this->assertGreaterThanOrEqual( 2, $widgets['succeed_summary']['widget'] );
		$this->assertArrayHasKey( (string) $other, $widgets['succeed'] );
		$new_widget = (int) $widgets['succeed'][ (string) $widget ];
		$this->assertNotSame( $widget, $new_widget );
		$this->assertSame( 'widget', get_post_meta( $new_widget, '_elementor_template_type', true ) );
		$this->assertSame( 'heading', get_post_meta( $new_widget, Global_Widgets::WIDGET_TYPE_META_KEY, true ) );
		$this->assertSame( $session, get_post_meta( $new_widget, Session::MARKER_META, true ) );
		$this->assertSame( $count + 2 + 2, count( $this->titled( 'obk03%' ) ), 'Two widgets, two pages, and nothing reused.' );

		$pages = $done['result']['content']['openbuilder-site-templates']['succeed'];
		$new_a = (int) $pages[ (string) $page_a ];
		$new_b = (int) $pages[ (string) $page_b ];
		foreach ( array( $new_a, $new_b ) as $new_page ) {
			$instance = $this->instance( $new_page );
			$this->assertSame( $new_widget, (int) $instance['templateID'], 'Both pages point at the one imported widget, not at the source widget.' );
			$this->assertSame( 'global', $instance['widgetType'] );
		}
		$this->assertSame(
			array(
				$new_a => true,
				$new_b => true,
			),
			get_post_meta( $new_widget, Global_Widgets::INCLUDED_POSTS_META_KEY, true )
		);

		// Edit the imported widget once: both imported pages show it, the source pages do not.
		$document = Plugin::$instance->documents->get( $new_widget, false );
		$document->save(
			array(
				'elements' => array(
					array(
						'id'         => 'wdnew01',
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array( 'title' => 'obk03 edited once' ),
						'elements'   => array(),
					),
				),
				'settings' => array(),
			)
		);
		foreach ( array( $new_a, $new_b ) as $new_page ) {
			$this->assertSame( 'obk03 edited once', $this->rendered_title( $new_page, $new_widget ) );
		}
		$this->assertNotSame( 'obk03 edited once', $this->rendered_title( $page_a, $widget ) );

		// Nothing that was there before changed.
		foreach ( $before as $id => $state ) {
			$this->assertSame( $state, $this->state( $id ) );
		}

		$reverted = Manager::revert(
			array(
				'session_id' => $session,
				'runners'    => array( Manager::RUNNER_NAME => $done['metadata'] ),
			)
		);
		$this->assertSame( 'reverted', $reverted['global-widgets']['status'] );
		$this->assertGreaterThanOrEqual( 2, $reverted['global-widgets']['removed'] );
		$this->assertNull( get_post( $new_widget ) );
		$this->assertNull( get_post( $new_a ) );
		$this->assertSame( $count, count( $this->titled( 'obk03%' ) ) );
		foreach ( $before as $id => $state ) {
			$this->assertSame( $state, $this->state( $id ), 'Pre-existing widgets and pages survive the revert.' );
		}
		$this->assertArrayNotHasKey( $session, (array) get_option( Reference_Map::OPTION, array() ) );
	}

	public function test_pages_imported_before_the_widgets_are_remapped_when_elementor_saves_them_at_the_end() {
		$widget  = $this->widget( 'obk03 shared' );
		$page    = $this->page( 'obk03 page', $widget );
		$exports = array( ( new Component() )->export( array() ), ( new Site_Templates() )->export( array() ) );

		// Elementor's import process keeps the elements of every page it creates and saves them again at the end.
		$kept = array();
		$keep = static function ( $data, $document ) use ( &$kept ) {
			if ( isset( $data['elements'] ) && 'widget' !== $document->get_name() ) {
				$kept[ $document->get_main_id() ] = $data['elements'];
				$data['elements']                 = array();
			}
			return $data;
		};
		add_filter( 'elementor/document/save/data', $keep, 10, 2 );

		$session = 'obk03-o-' . wp_generate_password( 8, false );
		$data    = $this->kit_from( $session, $exports );
		$pages   = ( new Site_Templates() )->import( $data, array(), Session::begin( $session, 'site-templates' ) );
		$new     = (int) $pages['succeed'][ (string) $page ];
		$result  = ( new Component() )->import( $data, array(), Session::begin( $session, 'global-widgets' ) );
		remove_filter( 'elementor/document/save/data', $keep, 10 );

		$this->assertNotEmpty( $kept[ $new ] );
		Plugin::$instance->documents->get( $new, false )->save( array( 'elements' => $kept[ $new ] ) );
		$this->assertSame( (int) $result['succeed'][ (string) $widget ], (int) $this->instance( $new )['templateID'] );
	}

	public function test_a_reference_to_a_widget_the_kit_does_not_carry_becomes_an_ordinary_widget() {
		$widget = $this->widget( 'obk03 shared' );
		$gone   = $this->widget( 'obk03 not exported' );
		$page   = $this->page( 'obk03 page', $gone );
		$exports = array( ( new Component() )->export( array() ), ( new Site_Templates() )->export( array() ) );
		// The widget the page uses is left out of the kit, and another one of the destination has its ID.
		$exports[0]['manifest'][0]['templates'] = array_diff_key( $exports[0]['manifest'][0]['templates'], array( $gone => 1 ) );
		$exports[0]['files']                    = array_values(
			array_filter(
				$exports[0]['files'],
				static function ( $file ) use ( $gone ) {
					return 'templates/' . $gone !== $file['path'];
				}
			)
		);

		$session = 'obk03-u-' . wp_generate_password( 8, false );
		$done    = $this->import_exports( $session, $exports );
		$new     = (int) $done['result']['content']['openbuilder-site-templates']['succeed'][ (string) $page ];
		$stored  = $this->instance( $new );

		$this->assertArrayNotHasKey( 'templateID', $stored, 'No link to a widget that only happens to have that ID here.' );
		$this->assertSame( 'heading', $stored['widgetType'] );
		$this->assertSame( 'obk03 not exported text', $stored['settings']['title'], 'The settings the page stored stay.' );
		$this->assertNotNull( get_post( $widget ) );
		$this->assertArrayNotHasKey( $new, (array) get_post_meta( $gone, Global_Widgets::INCLUDED_POSTS_META_KEY, true ) );
	}

	public function test_a_widget_file_that_is_not_a_single_registered_widget_is_refused() {
		$one = array(
			'id'         => 'x1',
			'elType'     => 'widget',
			'widgetType' => 'heading',
			'settings'   => array( 'title' => 'obk03 ok' ),
			'elements'   => array(),
		);
		$entry = static function ( $title ) {
			return array(
				'title'     => $title,
				'doc_type'  => 'widget',
				'thumbnail' => '',
			);
		};
		$files = array(
			'8001' => array( 'content' => array( $one, $one ) ),
			'8002' => array( 'content' => array( array_merge( $one, array( 'widgetType' => 'global' ) ) ) ),
			'8003' => array( 'content' => array( array_merge( $one, array( 'widgetType' => 'obk03-missing-widget' ) ) ) ),
			'8004' => array( 'content' => array( array_merge( $one, array( 'elType' => 'container' ) ) ) ),
			'8005' => '{ not json',
			'8006' => array( 'content' => array( array_merge( $one, array( 'elements' => array( $one ) ) ) ) ),
		);
		$manifest = array();
		foreach ( array_keys( $files ) as $id ) {
			$manifest[ $id ] = $entry( 'obk03 file ' . $id );
		}
		$manifest['8007'] = array_merge( $entry( 'obk03 not a widget' ), array( 'doc_type' => 'page' ) );
		$manifest['bad/id'] = $entry( 'obk03 path' );

		$count   = count( $this->titled( 'obk03%' ) );
		$session = 'obk03-b-' . wp_generate_password( 8, false );
		$done    = Manager::import( $this->kit( $session, $manifest, $files ), array() );
		$result  = $done['result']['content']['openbuilder-global-widgets'];

		$this->assertSame( array( '8006' ), array_map( 'strval', array_keys( $result['succeed'] ) ), 'Nested elements are dropped, the widget stays.' );
		$this->assertSame( array( '8001', '8002', '8003', '8004', '8005', 'bad/id' ), array_map( 'strval', array_keys( $result['failed'] ) ) );
		$this->assertSame( $count + 1, count( $this->titled( 'obk03%' ) ), 'Refused widgets leave no post behind.' );
		$new = (int) $result['succeed']['8006'];
		$this->assertSame( array(), json_decode( get_post_meta( $new, '_elementor_data', true ), true )[0]['elements'] );
	}

	public function test_a_widget_import_cannot_set_post_meta_or_a_foreign_widget_type() {
		$one = array(
			'id'         => 'x1',
			'elType'     => 'widget',
			'widgetType' => 'heading',
			'settings'   => array( 'title' => 'obk03 meta' ),
			'elements'   => array(),
		);
		$entry = array(
			'title'    => 'obk03 meta widget',
			'doc_type' => 'widget',
		);
		$file  = array(
			'content'  => array( $one ),
			'metadata' => array(
				'_wp_page_template'                           => 'evil.php',
				Global_Widgets::INCLUDED_POSTS_META_KEY       => array( 1 => true ),
				'obk03_plain'                                 => 'x',
			),
		);

		$session = 'obk03-m-' . wp_generate_password( 8, false );
		$done    = Manager::import( $this->kit( $session, array( '8101' => $entry ), array( '8101' => $file ) ), array() );
		$new     = (int) $done['result']['content']['openbuilder-global-widgets']['succeed']['8101'];

		$this->assertNotSame( 'evil.php', (string) get_post_meta( $new, '_wp_page_template', true ) );
		$this->assertSame( '', (string) get_post_meta( $new, 'obk03_plain', true ) );
		$this->assertSame( '', (string) get_post_meta( $new, Global_Widgets::INCLUDED_POSTS_META_KEY, true ) );
	}

	public function test_the_import_filter_leaves_widgets_out() {
		$widget = $this->widget( 'obk03 shared' );
		$a      = ( new Component() )->export( array() );
		add_filter( 'openbuilder/kit/global_widgets/import_ids', '__return_empty_array' );
		$done = $this->import_exports( 'obk03-f-' . wp_generate_password( 8, false ), array( $a ) );
		$this->assertSame( array(), $done['result']['content']['openbuilder-global-widgets']['succeed'] );
		$this->assertNotNull( get_post( $widget ) );
	}

	public function test_the_remap_runs_once_per_document() {
		$session = 'obk03-d-' . wp_generate_password( 8, false );
		$widget  = $this->widget( 'obk03 shared' );
		$page    = $this->page( 'obk03 once', $widget );
		$this->sessions[] = $session;
		update_post_meta( $page, Session::MARKER_META, $session );
		Reference_Map::store( $session, array( (string) $widget => 4242 ) );

		$document = Plugin::$instance->documents->get( $page, false );
		$elements = $document->get_elements_data();
		$first    = Reference_Map::filter_save_data( array( 'elements' => $elements ), $document );
		$this->assertSame( 4242, $first['elements'][0]['elements'][0]['templateID'] );
		$this->assertSame( $session, get_post_meta( $page, Reference_Map::DONE_META, true ) );

		// The saved result goes through the filter again (Elementor saves imported pages twice): untouched.
		$second = Reference_Map::filter_save_data( $first, $document );
		$this->assertSame( 4242, $second['elements'][0]['elements'][0]['templateID'] );
	}

	/* ------------------------------------------------------------------ real processes */

	public function test_real_export_import_and_revert_with_pages_and_a_shared_widget() {
		if ( ! class_exists( '\\ZipArchive' ) ) {
			$this->markTestSkipped( 'ZipArchive is missing.' );
		}
		$widget = $this->widget( 'obk03 real shared' );
		$page_a = $this->page( 'obk03 real page a', $widget );
		$page_b = $this->page( 'obk03 real page b', $widget );
		$before = array(
			$widget => $this->state( $widget ),
			$page_a => $this->state( $page_a ),
			$page_b => $this->state( $page_b ),
		);

		add_filter( 'openbuilder/kit/include_templates', '__return_false' );
		$processes    = '\\Elementor\\App\\Modules\\ImportExportCustomization\\Processes\\';
		$export_class = $processes . 'Export';
		$import_class = $processes . 'Import';
		$revert_class = $processes . 'Revert';

		$customization = array(
			'settings'    => array( 'variables' => false ),
			'openbuilder' => array(
				'components' => array(
					'site-templates' => true,
					'global-widgets' => true,
				),
			),
		);
		$process       = new $export_class(
			array(
				'include'       => array( 'settings' ),
				'kitInfo'       => array(
					'title'       => 'obk03 kit',
					'description' => '',
				),
				'customization' => $customization,
			)
		);
		do_action( 'elementor/import-export-customization/export-kit', $process );
		$export       = $process->run();
		$this->dirs[] = dirname( $export['file_name'] );

		$this->assertTrue( $export['manifest'][ Manager::MANIFEST_KEY ]['components']['global-widgets'] );
		$this->assertSame( 'widget', $export['manifest']['templates'][ $widget ]['doc_type'] );
		$this->assertArrayHasKey( $page_a, $export['manifest']['templates'] );

		$count  = count( $this->titled( 'obk03%' ) );
		$import = new $import_class(
			$export['file_name'],
			array(
				'include'       => array( 'settings' ),
				'customization' => $customization,
			)
		);
		$this->sessions[] = $import->get_session_id();
		do_action( 'elementor/import-export-customization/import-kit', $import );
		$import->run();
		$session_id = $import->get_session_id();

		$mine = array();
		foreach ( $this->titled( 'obk03 real%' ) as $id ) {
			if ( (string) get_post_meta( $id, Session::MARKER_META, true ) === $session_id ) {
				$mine[ $id ] = get_post_meta( $id, '_elementor_template_type', true );
			}
		}
		$new_widgets = array_keys( array_filter( $mine, static function ( $type ) { return 'widget' === $type; } ) );
		$new_pages   = array_keys( array_filter( $mine, static function ( $type ) { return 'page' === $type; } ) );
		$this->assertCount( 1, $new_widgets, 'One imported widget.' );
		$this->assertCount( 2, $new_pages );
		$this->assertSame( $count + 3, count( $this->titled( 'obk03%' ) ) );

		foreach ( $new_pages as $new_page ) {
			$instance = $this->instance( $new_page );
			$this->assertSame( $new_widgets[0], (int) $instance['templateID'], 'Every imported page resolves the one imported widget.' );
			$this->assertSame( 'global', $instance['widgetType'] );
		}
		$included = get_post_meta( $new_widgets[0], Global_Widgets::INCLUDED_POSTS_META_KEY, true );
		$this->assertSame( $new_pages, array_map( 'intval', array_keys( $included ) ) );

		$revert = new $revert_class();
		do_action( 'elementor/import-export-customization/revert-kit', $revert );
		$revert->run();

		$this->assertSame( $count, count( $this->titled( 'obk03%' ) ) );
		foreach ( $mine as $id => $type ) {
			$this->assertNull( get_post( $id ) );
		}
		foreach ( $before as $id => $state ) {
			$this->assertSame( $state, $this->state( $id ), 'What was there before is untouched.' );
		}
		$this->assertArrayNotHasKey( $session_id, (array) get_option( Reference_Map::OPTION, array() ) );
	}
}
