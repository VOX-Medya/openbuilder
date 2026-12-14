<?php
/**
 * Kit component for ordinary saved templates of the local library.
 *
 * @package OpenBuilder
 */

use Elementor\Plugin;
use OpenBuilder\ThemeBuilder\Kit\Components\Component_Interface;
use OpenBuilder\ThemeBuilder\Kit\Components\Manager;
use OpenBuilder\ThemeBuilder\Kit\Components\Registry;
use OpenBuilder\ThemeBuilder\Kit\Components\Selection;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\ThemeBuilder\Kit\Components\SiteTemplates\Component;
use PHPUnit\Framework\TestCase;

/**
 * Pages, containers and other non-theme templates travel in a kit and come back out with a revert.
 */
class KitSiteTemplatesTest extends TestCase {

	/**
	 * Smallest valid PNG, base64.
	 */
	const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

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
	 * URLs the HTTP double was asked for.
	 *
	 * @var string[]
	 */
	private $requested = array();

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Module' ) ) {
			$this->markTestSkipped( 'Elementor or the kit module is not running.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'The premium add-on is active.' );
		}
		wp_set_current_user( 1 );
		delete_user_meta( 1, Selection::META_KEY );
		// Components other packages add to the Components folder must not take part here.
		add_filter( 'openbuilder/kit/components', array( $this, 'only_site_templates' ), 99 );
		add_filter( 'pre_http_request', array( $this, 'http_double' ), 10, 3 );
		Registry::reset();
	}

	/**
	 * Keeps the site templates component only.
	 *
	 * @param array $components Components.
	 * @return array
	 */
	public function only_site_templates( $components ) {
		return array_values(
			array_filter(
				(array) $components,
				static function ( $component ) {
					return $component instanceof Component;
				}
			)
		);
	}

	/**
	 * Serves a PNG for the test images and refuses every other request: nothing here reaches the network.
	 *
	 * @param mixed  $preempt Short-circuit value.
	 * @param array  $args    Request arguments.
	 * @param string $url     URL.
	 * @return mixed
	 */
	public function http_double( $preempt, $args, $url ) {
		unset( $args );
		$this->requested[] = $url;
		if ( false === strpos( $url, 'obk02-img' ) ) {
			return new \WP_Error( 'obk02_blocked', 'No network in this test.' );
		}
		return array(
			'headers'  => array(),
			'body'     => base64_decode( self::PNG ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Test image.
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->sessions as $session ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_import_session_id' AND meta_value = %s", $session ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			foreach ( $ids as $id ) {
				'attachment' === get_post_type( (int) $id ) ? wp_delete_attachment( (int) $id, true ) : wp_delete_post( (int) $id, true );
			}
		}
		foreach ( $wpdb->get_results( "SELECT ID, post_type FROM {$wpdb->posts} WHERE post_title LIKE 'obk02%'" ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'attachment' === $row->post_type ? wp_delete_attachment( (int) $row->ID, true ) : wp_delete_post( (int) $row->ID, true );
		}
		foreach ( array( 'elementor_import_sessions', 'elementor_revert_sessions' ) as $option ) {
			$records = get_option( $option );
			if ( is_array( $records ) ) {
				$kept = array_filter(
					$records,
					static function ( $record ) {
						return ! isset( $record['kit_title'] ) || 'obk02 kit' !== $record['kit_title'];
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
		delete_user_meta( 1, Selection::META_KEY );
		remove_filter( 'openbuilder/kit/include_templates', '__return_false' );
		remove_filter( 'openbuilder/kit/components', array( $this, 'only_site_templates' ), 99 );
		remove_filter( 'pre_http_request', array( $this, 'http_double' ), 10 );
		remove_all_filters( 'openbuilder/kit/site_templates/export_ids' );
		remove_all_filters( 'openbuilder/kit/site_templates/import_ids' );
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
	 * Saves a library template with a heading, and an image when given a URL.
	 *
	 * @param string $type   Document type.
	 * @param string $title  Title (prefixed obk02 by the caller).
	 * @param string $status Post status.
	 * @param string $image  Image URL, or empty.
	 * @param int    $image_id Source attachment ID in the kit.
	 * @return int Post ID.
	 */
	private function template( $type, $title, $status = 'publish', $image = '', $image_id = 0 ) {
		$document = Plugin::$instance->documents->create(
			$type,
			array(
				'post_title'  => $title,
				'post_type'   => \Elementor\TemplateLibrary\Source_Local::CPT,
				'post_status' => $status,
			)
		);
		$this->assertFalse( is_wp_error( $document ) );

		$widgets = array(
			array(
				'id'         => 'aaaa' . wp_rand( 1000, 9999 ),
				'elType'     => 'widget',
				'widgetType' => 'heading',
				'settings'   => array( 'title' => $title . ' heading' ),
				'elements'   => array(),
			),
		);
		if ( '' !== $image ) {
			$widgets[] = array(
				'id'         => 'bbbb' . wp_rand( 1000, 9999 ),
				'elType'     => 'widget',
				'widgetType' => 'image',
				'settings'   => array(
					'image' => array(
						'url' => $image,
						'id'  => $image_id,
					),
				),
				'elements'   => array(),
			);
		}
		$document->save(
			array(
				'elements' => array(
					array(
						'id'       => 'cccc' . wp_rand( 1000, 9999 ),
						'elType'   => 'container',
						'settings' => array(),
						'elements' => $widgets,
					),
				),
				'settings' => array(),
			)
		);
		wp_update_post(
			array(
				'ID'          => $document->get_main_id(),
				'post_status' => $status,
			)
		);
		return (int) $document->get_main_id();
	}

	/**
	 * Writes a fake extracted kit and returns runner data for it.
	 *
	 * @param string $session   Session ID.
	 * @param array  $manifest  `templates` manifest entries by kit ID.
	 * @param array  $files     Template files by kit ID (arrays are encoded, strings written as they are).
	 * @return array
	 */
	private function kit( $session, array $manifest, array $files ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-site-' . wp_generate_uuid4();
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

	/**
	 * Export of one template as kit data: the manifest entry and the file.
	 *
	 * @param int $post_id Template.
	 * @return array{0:array,1:array}
	 */
	private function exported( $post_id ) {
		$result = ( new Component() )->export( array() );
		$this->assertArrayHasKey( $post_id, $result['manifest'][0]['templates'] );
		foreach ( $result['files'] as $file ) {
			if ( 'templates/' . $post_id === $file['path'] ) {
				return array( $result['manifest'][0]['templates'][ $post_id ], $file['data'] );
			}
		}
		$this->fail( 'No file for the template.' );
	}

	private function state( $post_id ) {
		$post = get_post( $post_id );
		return array(
			'modified' => $post->post_modified_gmt,
			'title'    => $post->post_title,
			'data'     => md5( (string) get_post_meta( $post_id, '_elementor_data', true ) ),
			'type'     => get_post_meta( $post_id, '_elementor_template_type', true ),
		);
	}

	/* ------------------------------------------------------------------ identity */

	public function test_the_component_follows_pros_names_and_stays_off_theme_templates() {
		$component = new Component();
		$this->assertSame( 'site-templates', $component->get_name() );
		$this->assertSame( 'templates', $component->get_group() );
		$this->assertSame( 'siteTemplates', $component->get_flag() );
		$this->assertSame( array( 'templates' ), $component->get_manifest_keys() );
		$this->assertTrue( $component->is_available() );
		$this->assertTrue( Registry::is_valid( $component ) );
		$this->assertSame( array( 'site-templates' ), array_keys( Registry::available() ) );

		$types = Component::document_types();
		foreach ( array( 'page', 'container' ) as $type ) {
			$this->assertContains( $type, $types );
		}
		foreach ( array( 'header', 'footer', 'popup', 'section', 'single', 'archive', 'loop-item', 'widget', 'not-supported', 'kit' ) as $type ) {
			$this->assertNotContains( $type, $types, $type . ' belongs to another runner or component.' );
		}
		$this->assertSame( array(), array_intersect( $types, \OpenBuilder\ThemeBuilder\Kit\Module::document_types() ) );
	}

	/* ------------------------------------------------------------------ export */

	public function test_export_writes_published_page_and_container_templates_only() {
		$page      = $this->template( 'page', 'obk02 page' );
		$container = $this->template( 'container', 'obk02 container' );
		$draft     = $this->template( 'page', 'obk02 draft', 'draft' );
		$header    = $this->template( 'header', 'obk02 header' );

		$result = ( new Component() )->export( array() );
		$this->assertCount( 1, $result['manifest'] );
		$manifest = $result['manifest'][0]['templates'];

		$this->assertArrayHasKey( $page, $manifest );
		$this->assertArrayHasKey( $container, $manifest );
		$this->assertArrayNotHasKey( $draft, $manifest, 'A draft is not exported.' );
		$this->assertArrayNotHasKey( $header, $manifest, 'Theme templates are the theme runner\'s.' );
		$this->assertSame( 'page', $manifest[ $page ]['doc_type'] );
		$this->assertSame( 'container', $manifest[ $container ]['doc_type'] );
		$this->assertSame( 'obk02 page', $manifest[ $page ]['title'] );

		$paths = array_column( $result['files'], 'path' );
		$this->assertContains( 'templates/' . $page, $paths );
		$this->assertContains( 'templates/' . $container, $paths );
		$this->assertNotContains( 'templates/' . $draft, $paths );
		$this->assertNotContains( 'templates/' . $header, $paths );
		foreach ( $result['files'] as $file ) {
			$this->assertIsArray( $file['data']['content'] );
		}
	}

	public function test_export_filter_leaves_single_templates_out() {
		$keep = $this->template( 'page', 'obk02 keep' );
		$skip = $this->template( 'page', 'obk02 skip' );
		add_filter(
			'openbuilder/kit/site_templates/export_ids',
			static function ( $ids ) use ( $skip ) {
				return array_diff( $ids, array( $skip ) );
			}
		);
		$manifest = ( new Component() )->export( array() )['manifest'][0]['templates'];
		$this->assertArrayHasKey( $keep, $manifest );
		$this->assertArrayNotHasKey( $skip, $manifest );
	}

	public function test_export_through_the_manager_follows_pros_flag_and_the_explicit_choice() {
		$page = $this->template( 'page', 'obk02 managed' );

		// Pro's flag on, part of the kit included: exported, in the shared `templates` manifest entry.
		$data   = array(
			'include'       => array( 'templates' ),
			'customization' => array( 'templates' => array( 'siteTemplates' => array( 'enabled' => true ) ) ),
		);
		$export = Manager::export( $data, false );
		$this->assertTrue( $export['manifest'][0][ Manager::MANIFEST_KEY ]['components']['site-templates'] );
		$found = false;
		foreach ( $export['manifest'] as $entry ) {
			$found = $found || ( isset( $entry['templates'][ $page ] ) );
		}
		$this->assertTrue( $found );
		$this->assertContains( 'templates/' . $page, array_column( $export['files'], 'path' ) );

		// Pro's flag off: no entry and no file.
		$data['customization']['templates']['siteTemplates']['enabled'] = false;
		$export = Manager::export( $data, false );
		$this->assertFalse( $export['manifest'][0][ Manager::MANIFEST_KEY ]['components']['site-templates'] );
		$this->assertSame( array(), $export['files'] );
		$this->assertCount( 1, $export['manifest'] );

		// An explicit choice of OpenBuilder's own works without the part being included: an ordinary-only site.
		$data   = array( 'customization' => array( 'openbuilder' => array( 'components' => array( 'site-templates' => true ) ) ) );
		$export = Manager::export( $data, false );
		$this->assertContains( 'templates/' . $page, array_column( $export['files'], 'path' ) );

		// Nothing chosen and nothing included: nothing is exported.
		$export = Manager::export( array(), false );
		$this->assertFalse( $export['manifest'][0][ Manager::MANIFEST_KEY ]['components']['site-templates'] );
	}

	/* ------------------------------------------------------------------ import */

	public function test_import_creates_new_templates_and_revert_takes_back_only_those() {
		$page      = $this->template( 'page', 'obk02 original page' );
		$container = $this->template( 'container', 'obk02 original container' );
		list( $page_entry, $page_file )           = $this->exported( $page );
		list( $container_entry, $container_file ) = $this->exported( $container );
		$before = array(
			$page      => $this->state( $page ),
			$container => $this->state( $container ),
		);
		$count  = count( $this->titled( 'obk02%' ) );

		$session = 'obk02-s-' . wp_generate_password( 8, false );
		$data    = $this->kit(
			$session,
			array(
				'7001' => $page_entry,
				'7002' => $container_entry,
			),
			array(
				'7001' => $page_file,
				'7002' => $container_file,
			)
		);

		$done = Manager::import( $data, array() );
		$this->assertSame( 'imported', $done['result'][ Manager::RUNNER_NAME ]['components']['site-templates']['status'] );
		$map = $done['result']['content']['openbuilder-site-templates']['succeed'];
		$this->assertSame( array( '7001', '7002' ), array_map( 'strval', array_keys( $map ) ) );
		$this->assertSame( array(), $done['result']['content']['openbuilder-site-templates']['failed'] );
		$this->assertSame(
			array(
				'page'      => 1,
				'container' => 1,
			),
			$done['result']['content']['openbuilder-site-templates']['succeed_summary']
		);

		$new_page = (int) $map['7001'];
		$this->assertNotSame( $page, $new_page, 'An existing template is never overwritten.' );
		$this->assertSame( $count + 2, count( $this->titled( 'obk02%' ) ) );
		$this->assertSame( 'obk02 original page', get_the_title( $new_page ) );
		$this->assertSame( 'page', get_post_meta( $new_page, '_elementor_template_type', true ) );
		$this->assertSame( 'builder', get_post_meta( $new_page, '_elementor_edit_mode', true ) );
		$this->assertSame( 'elementor_library', get_post_type( $new_page ) );
		$this->assertSame( 'publish', get_post_status( $new_page ) );
		$this->assertSame( $session, get_post_meta( $new_page, Session::MARKER_META, true ) );

		// Usable in the editor: the document loads and carries the elements.
		$document = Plugin::$instance->documents->get( $new_page );
		$this->assertInstanceOf( \Elementor\Modules\Library\Documents\Page::class, $document );
		$this->assertSame( 'obk02 original page heading', $document->get_elements_data()[0]['elements'][0]['settings']['title'] );
		$this->assertSame( 'container', Plugin::$instance->documents->get( (int) $map['7002'] )->get_name() );

		// Existing templates did not change.
		foreach ( $before as $id => $state ) {
			$this->assertSame( $state, $this->state( $id ) );
			$this->assertSame( '', (string) get_post_meta( $id, Session::MARKER_META, true ) );
		}

		// Revert removes what the import made, nothing else.
		$reverted = Manager::revert(
			array(
				'session_id' => $session,
				'runners'    => array( Manager::RUNNER_NAME => $done['metadata'] ),
			)
		);
		$this->assertSame( 'reverted', $reverted['site-templates']['status'] );
		$this->assertSame( 2, $reverted['site-templates']['removed'] );
		$this->assertNull( get_post( $new_page ) );
		$this->assertNull( get_post( (int) $map['7002'] ) );
		$this->assertSame( $count, count( $this->titled( 'obk02%' ) ) );
		foreach ( $before as $id => $state ) {
			$this->assertSame( $state, $this->state( $id ) );
		}
	}

	public function test_a_kit_made_without_openbuilder_with_theme_and_site_templates_imports_the_site_ones_only() {
		$page = $this->template( 'page', 'obk02 mixed page' );
		list( $entry, $file ) = $this->exported( $page );

		$session = 'obk02-m-' . wp_generate_password( 8, false );
		$data    = $this->kit(
			$session,
			array(
				'8001' => $entry,
				'8002' => array(
					'title'    => 'obk02 mixed header',
					'doc_type' => 'header',
				),
				'8003' => array(
					'title'    => 'obk02 widget',
					'doc_type' => 'widget',
				),
			),
			array(
				'8001' => $file,
				'8002' => array( 'content' => array() ),
				'8003' => array( 'content' => array() ),
			)
		);
		// No `openbuilder-kit` entry: this is what Pro or Elementor's own runner writes.
		$this->assertArrayNotHasKey( Manager::MANIFEST_KEY, $data['manifest'] );

		$done = Manager::import( $data, array() );
		$map  = $done['result']['content']['openbuilder-site-templates']['succeed'];
		$this->assertSame( array( '8001' ), array_map( 'strval', array_keys( $map ) ) );
		$this->assertSame( array(), $this->titled( 'obk02 mixed header' ) );
		$this->assertSame( array(), $this->titled( 'obk02 widget' ) );
	}

	public function test_import_only_takes_what_the_site_allows_through_the_filter() {
		$page = $this->template( 'page', 'obk02 filtered' );
		list( $entry, $file ) = $this->exported( $page );
		$session              = 'obk02-f-' . wp_generate_password( 8, false );
		$data                 = $this->kit(
			$session,
			array(
				'9001' => $entry,
				'9002' => $entry,
			),
			array(
				'9001' => $file,
				'9002' => $file,
			)
		);
		add_filter(
			'openbuilder/kit/site_templates/import_ids',
			static function ( $ids ) {
				return array_diff( $ids, array( '9002' ) );
			}
		);
		$map = Manager::import( $data, array() )['result']['content']['openbuilder-site-templates']['succeed'];
		$this->assertSame( array( '9001' ), array_map( 'strval', array_keys( $map ) ) );
	}

	public function test_every_template_succeeds_or_fails_alone() {
		$page = $this->template( 'page', 'obk02 alone' );
		list( $entry, $file ) = $this->exported( $page );
		$before               = $this->titled( 'obk02%' );

		$session = 'obk02-a-' . wp_generate_password( 8, false );
		$data    = $this->kit(
			$session,
			array(
				'1001'    => $entry,
				'1002'    => $entry,
				'1003'    => $entry,
				'../evil' => $entry,
				'1005'    => $entry,
			),
			array(
				'1001' => $file,
				'1002' => '{not json',
				'1003' => array( 'content' => 'not a list' ),
				'1005' => $file,
			)
		);

		$result = Manager::import( $data, array() )['result']['content']['openbuilder-site-templates'];
		$this->assertSame( array( '1001', '1005' ), array_map( 'strval', array_keys( $result['succeed'] ) ) );
		$this->assertEqualsCanonicalizing( array( '1002', '1003', '../evil' ), array_map( 'strval', array_keys( $result['failed'] ) ) );
		$this->assertCount( count( $before ) + 2, $this->titled( 'obk02%' ), 'Failed templates leave no post behind.' );
	}

	public function test_kit_meta_cannot_change_the_type_the_marker_or_protected_keys() {
		$page = $this->template( 'page', 'obk02 forged' );
		list( $entry, $file ) = $this->exported( $page );
		$file['metadata']     = array(
			'_elementor_template_type'  => 'header',
			'_elementor_conditions'     => array( 'include/general' ),
			Session::MARKER_META        => 'someone-else',
			'_wp_page_template'         => 'elementor_canvas',
			'_elementor_data'           => '[]',
			'obk02_note'                => 'kept',
			'obk02_nested'              => array( 'dropped' ),
			'obk02_serialized'          => 'O:8:"stdClass":0:{}',
		);

		$session = 'obk02-x-' . wp_generate_password( 8, false );
		$data    = $this->kit( $session, array( '5001' => $entry ), array( '5001' => $file ) );
		$done    = Manager::import( $data, array() );
		$new     = (int) $done['result']['content']['openbuilder-site-templates']['succeed']['5001'];

		$this->assertSame( 'page', get_post_meta( $new, '_elementor_template_type', true ) );
		$this->assertSame( $session, get_post_meta( $new, Session::MARKER_META, true ) );
		$this->assertSame( '', (string) get_post_meta( $new, '_elementor_conditions', true ) );
		$this->assertNotSame( 'elementor_canvas', get_post_meta( $new, '_wp_page_template', true ) );
		$this->assertNotSame( '[]', (string) get_post_meta( $new, '_elementor_data', true ) );
		$this->assertSame( 'kept', get_post_meta( $new, 'obk02_note', true ) );
		$this->assertSame( '', (string) get_post_meta( $new, 'obk02_nested', true ) );
		// A string that looks serialized stays a string.
		$this->assertSame( 'O:8:"stdClass":0:{}', get_post_meta( $new, 'obk02_serialized', true ) );
	}

	public function test_images_the_import_created_are_removed_by_revert_and_reused_ones_stay() {
		$token = wp_generate_password( 8, false, false );
		$new   = 'https://example.invalid/obk02-img-new-' . $token . '.png';
		$old   = 'https://example.invalid/obk02-img-old-' . $token . '.png';

		// An image the destination already holds for the second URL (same source hash as Elementor writes).
		$existing = wp_insert_attachment(
			array(
				'post_title'     => 'obk02 existing image',
				'post_mime_type' => 'image/png',
				'post_status'    => 'inherit',
			)
		);
		update_post_meta( $existing, '_elementor_source_image_hash', sha1( $old ) );

		$page_new = $this->template( 'page', 'obk02 with new image', 'publish', $new, 901001 );
		$page_old = $this->template( 'page', 'obk02 with old image', 'publish', $old, 901002 );
		list( $entry_new, $file_new ) = $this->exported( $page_new );
		list( $entry_old, $file_old ) = $this->exported( $page_old );

		$session = 'obk02-i-' . wp_generate_password( 8, false );
		$data    = $this->kit(
			$session,
			array(
				'6001' => $entry_new,
				'6002' => $entry_old,
			),
			array(
				'6001' => $file_new,
				'6002' => $file_old,
			)
		);
		$done = Manager::import( $data, array() );
		$map  = $done['result']['content']['openbuilder-site-templates']['succeed'];
		$this->assertCount( 2, $map );

		$image_of = static function ( $post_id ) {
			$elements = Plugin::$instance->documents->get( (int) $post_id )->get_elements_data();
			return $elements[0]['elements'][1]['settings']['image'];
		};
		$new_image = $image_of( $map['6001'] );
		$old_image = $image_of( $map['6002'] );

		$this->assertSame( 'attachment', get_post_type( (int) $new_image['id'] ), 'The asset reference points at a local attachment.' );
		$this->assertNotSame( 901001, (int) $new_image['id'] );
		$this->assertSame( wp_get_attachment_url( (int) $new_image['id'] ), $new_image['url'] );
		$this->assertSame( $session, get_post_meta( (int) $new_image['id'], Session::MARKER_META, true ) );
		$this->assertSame( $existing, (int) $old_image['id'], 'The destination image is reused.' );
		$this->assertSame( '', (string) get_post_meta( $existing, Session::MARKER_META, true ), 'A reused image is never tagged.' );

		Manager::revert(
			array(
				'session_id' => $session,
				'runners'    => array( Manager::RUNNER_NAME => $done['metadata'] ),
			)
		);
		$this->assertNull( get_post( (int) $new_image['id'] ), 'The image the import created is removed.' );
		$this->assertNotNull( get_post( $existing ), 'The image that was already there stays.' );
		$this->assertNull( get_post( (int) $map['6001'] ) );
		$this->assertNull( get_post( (int) $map['6002'] ) );
	}

	public function test_a_failed_template_takes_its_images_with_it() {
		$token = wp_generate_password( 8, false, false );
		$url   = 'https://example.invalid/obk02-img-fail-' . $token . '.png';
		$page  = $this->template( 'page', 'obk02 fails late', 'publish', $url, 902001 );
		list( $entry, $file ) = $this->exported( $page );

		// The thumbnail is fetched after the content; a kit that is damaged at the end is cleaned up completely.
		$session = 'obk02-t-' . wp_generate_password( 8, false );
		$data    = $this->kit( $session, array( '4001' => $entry ), array( '4001' => $file ) );
		add_action(
			'elementor/document/after_save',
			static function () {
				throw new \RuntimeException( 'Save failed on purpose.' );
			}
		);
		$result = Manager::import( $data, array() )['result']['content']['openbuilder-site-templates'];
		remove_all_actions( 'elementor/document/after_save' );

		$this->assertSame( array(), $result['succeed'] );
		$this->assertArrayHasKey( '4001', $result['failed'] );
		global $wpdb;
		$this->assertSame( '0', (string) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", Session::MARKER_META, $session ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$this->assertSame( '0', (string) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_title LIKE %s", 'obk02-img-fail-' . $token . '%' ) ), 'The image fetched for the failed template is removed.' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public function test_thumbnails_come_from_http_urls_only_and_are_tagged() {
		$page = $this->template( 'page', 'obk02 thumb' );
		list( $entry, $file ) = $this->exported( $page );

		$token             = wp_generate_password( 8, false, false );
		$entry['thumbnail'] = 'https://example.invalid/obk02-img-thumb-' . $token . '.png';
		$session           = 'obk02-h-' . wp_generate_password( 8, false );
		$done              = Manager::import( $this->kit( $session, array( '3001' => $entry ), array( '3001' => $file ) ), array() );
		$new               = (int) $done['result']['content']['openbuilder-site-templates']['succeed']['3001'];
		$thumb             = (int) get_post_thumbnail_id( $new );
		$this->assertGreaterThan( 0, $thumb );
		$this->assertSame( $session, get_post_meta( $thumb, Session::MARKER_META, true ) );

		// Another scheme is never fetched.
		$this->requested        = array();
		$entry['thumbnail']     = 'file:///etc/passwd';
		$done                   = Manager::import( $this->kit( 'obk02-h2-' . wp_generate_password( 8, false ), array( '3002' => $entry ), array( '3002' => $file ) ), array() );
		$new                    = (int) $done['result']['content']['openbuilder-site-templates']['succeed']['3002'];
		$this->assertSame( 0, (int) get_post_thumbnail_id( $new ) );
		$this->assertSame( array(), $this->requested );
	}

	public function test_a_later_copy_of_an_imported_template_survives_the_revert() {
		$page = $this->template( 'page', 'obk02 copy source' );
		list( $entry, $file ) = $this->exported( $page );
		$session              = 'obk02-c-' . wp_generate_password( 8, false );
		$done                 = Manager::import( $this->kit( $session, array( '2001' => $entry ), array( '2001' => $file ) ), array() );
		$new                  = (int) $done['result']['content']['openbuilder-site-templates']['succeed']['2001'];

		// A duplicate made later inherits the meta, including the marker.
		$copy = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => 'obk02 duplicate',
				'meta_input'  => array( Session::MARKER_META => $session ),
			)
		);
		Manager::revert(
			array(
				'session_id' => $session,
				'runners'    => array( Manager::RUNNER_NAME => $done['metadata'] ),
			)
		);
		$this->assertNull( get_post( $new ) );
		$this->assertNotNull( get_post( $copy ) );
	}

	/* ------------------------------------------------------------------ real processes */

	public function test_real_export_import_and_revert_of_ordinary_templates() {
		if ( ! class_exists( '\\ZipArchive' ) ) {
			$this->markTestSkipped( 'ZipArchive is missing.' );
		}
		$token     = wp_generate_password( 8, false, false );
		$image_url = 'https://example.invalid/obk02-img-real-' . $token . '.png';
		$page      = $this->template( 'page', 'obk02 real page', 'publish', $image_url, 903001 );
		$container = $this->template( 'container', 'obk02 real container' );
		$excluded  = $this->template( 'page', 'obk02 real excluded', 'draft' );
		$before    = array(
			$page      => $this->state( $page ),
			$container => $this->state( $container ),
			$excluded  => $this->state( $excluded ),
		);

		// The site's own theme templates are not under test.
		add_filter( 'openbuilder/kit/include_templates', '__return_false' );
		$processes    = '\\Elementor\\App\\Modules\\ImportExportCustomization\\Processes\\';
		$export_class = $processes . 'Export';
		$import_class = $processes . 'Import';
		$revert_class = $processes . 'Revert';

		$process = new $export_class(
			array(
				'include'       => array( 'settings' ),
				'kitInfo'       => array(
					'title'       => 'obk02 kit',
					'description' => '',
				),
				'customization' => array(
					// Only the templates are under test: Elementor's variables of the site kit are left alone.
					'settings'    => array( 'variables' => false ),
					'openbuilder' => array( 'components' => array( 'site-templates' => true ) ),
				),
			)
		);
		do_action( 'elementor/import-export-customization/export-kit', $process );
		$export = $process->run();
		$this->dirs[] = dirname( $export['file_name'] );

		$this->assertTrue( $export['manifest'][ Manager::MANIFEST_KEY ]['components']['site-templates'] );
		$this->assertArrayHasKey( $page, $export['manifest']['templates'] );
		$this->assertArrayHasKey( $container, $export['manifest']['templates'] );
		$this->assertArrayNotHasKey( $excluded, $export['manifest']['templates'], 'The draft stays out of the kit.' );

		$zip = new \ZipArchive();
		$this->assertTrue( true === $zip->open( $export['file_name'] ) );
		$this->assertNotFalse( $zip->locateName( 'templates/' . $page . '.json' ) );
		$this->assertNotFalse( $zip->locateName( 'templates/' . $container . '.json' ) );
		$this->assertFalse( $zip->locateName( 'templates/' . $excluded . '.json' ) );
		$zip->close();

		$count = count( $this->titled( 'obk02%' ) );

		$import           = new $import_class(
			$export['file_name'],
			array(
				'include'       => array( 'settings' ),
				'customization' => array(
					// Only the templates are under test: Elementor's variables of the site kit are left alone.
					'settings'    => array( 'variables' => false ),
					'openbuilder' => array( 'components' => array( 'site-templates' => true ) ),
				),
			)
		);
		$this->sessions[] = $import->get_session_id();
		do_action( 'elementor/import-export-customization/import-kit', $import );
		$result = $import->run();

		$this->assertSame( $count + 2, count( $this->titled( 'obk02%' ) ) );
		$session_id = $import->get_session_id();
		global $wpdb;
		$created = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", Session::MARKER_META, $session_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$types   = array();
		$image   = 0;
		foreach ( $created as $id ) {
			if ( 'attachment' === get_post_type( $id ) ) {
				$image = $id;
				continue;
			}
			// Revisions of a template carry its meta, the marker included.
			if ( 'elementor_library' !== get_post_type( $id ) ) {
				continue;
			}
			// The site keeps ordinary templates of its own: they travel too. Look at the two made here.
			if ( 0 === strpos( get_the_title( $id ), 'obk02 real' ) ) {
				$types[] = get_post_meta( $id, '_elementor_template_type', true );
				$this->assertNotEmpty( Plugin::$instance->documents->get( $id )->get_elements_data(), 'The elements were saved at the end of the process.' );
			}
		}
		sort( $types );
		$this->assertSame( array( 'container', 'page' ), $types );
		$this->assertGreaterThan( 0, $image, 'The kit image became a local attachment.' );

		$sessions = \Elementor\App\Modules\ImportExportCustomization\Utils::get_import_sessions();
		$this->assertArrayHasKey( Manager::RUNNER_NAME, $sessions[ $session_id ]['runners'] );

		$revert = new $revert_class();
		do_action( 'elementor/import-export-customization/revert-kit', $revert );
		$revert->run();

		$this->assertSame( $count, count( $this->titled( 'obk02%' ) ) );
		foreach ( $created as $id ) {
			$this->assertNull( get_post( $id ), 'Everything the import created is gone.' );
		}
		foreach ( $before as $id => $state ) {
			$this->assertSame( $state, $this->state( $id ), 'Templates that were there before are untouched.' );
		}
	}

	private function titled( $like ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'elementor_library' AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
