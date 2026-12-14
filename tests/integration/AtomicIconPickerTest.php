<?php
/**
 * The atomic icon picker lists only uploaded packs, only editors can read them, nothing discloses a server path,
 * and Font Awesome Pro icons render only from a configured kit and stored geometry.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Assets\Integrations;
use OpenBuilder\Widgets\Atomic\Icons\Font_Awesome_Pro_Icons;
use OpenBuilder\Widgets\Atomic\Icons\Module as IconsModule;
use OpenBuilder\Widgets\Atomic\Icons\Resolver;
use PHPUnit\Framework\TestCase;

/**
 * Packs are written to uploads/elementor/custom-icons and removed again after each test.
 */
class AtomicIconPickerTest extends TestCase {

	const PATH = 'M0 0L500 0L500 500L0 500Z';

	/**
	 * Folders to remove.
	 *
	 * @var string[]
	 */
	private $dirs = array();

	/**
	 * Tabs registered for the test.
	 *
	 * @var array
	 */
	private $tabs = array();

	/**
	 * Users to remove.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Kit option before the test.
	 *
	 * @var mixed
	 */
	private $kit_before;

	protected function setUp(): void {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		if ( ! class_exists( '\Elementor\Icons_Manager' ) || ! IconsModule::available() ) {
			$this->markTestSkipped( 'The Elementor atomic icon seam is missing or Pro is active.' );
		}
		add_filter( 'elementor/icons_manager/additional_tabs', array( $this, 'add_tabs' ) );
		$this->kit_before = get_option( Integrations::AWESOME, null );
		Resolver::reset_memory();
		Font_Awesome_Pro_Icons::reset_cache();
	}

	protected function tearDown(): void {
		remove_filter( 'elementor/icons_manager/additional_tabs', array( $this, 'add_tabs' ) );
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		if ( null === $this->kit_before ) {
			delete_option( Integrations::AWESOME );
		} else {
			update_option( Integrations::AWESOME, $this->kit_before );
		}
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( Font_Awesome_Pro_Icons::OPTION_PREFIX ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_set_current_user( 0 );
		$this->dirs = $this->tabs = $this->users = array();
		Resolver::reset_memory();
		Font_Awesome_Pro_Icons::reset_cache();
	}

	/**
	 * Filter callback.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function add_tabs( $tabs ) {
		return array_replace( $tabs, $this->tabs );
	}

	private function root() {
		$upload = wp_upload_dir();
		wp_mkdir_p( $upload['basedir'] . '/elementor/custom-icons' );
		return $upload['basedir'] . '/elementor/custom-icons';
	}

	private function remove_dir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( scandir( $dir ) as $entry ) {
			if ( '.' !== $entry && '..' !== $entry ) {
				is_dir( $dir . '/' . $entry ) ? $this->remove_dir( $dir . '/' . $entry ) : unlink( $dir . '/' . $entry );
			}
		}
		rmdir( $dir );
	}

	/**
	 * Writes a Fontello pack with the given icon names and registers its tab.
	 *
	 * @param string[] $names Icon names without the prefix.
	 * @param string   $label Tab label.
	 * @return string Library name.
	 */
	private function pack( array $names, $label = 'Test pack' ) {
		$name = 'obpicker-' . wp_generate_password( 6, false );
		$dir  = $this->root() . '/' . $name;
		$glyphs = array();
		foreach ( $names as $index => $icon ) {
			$glyphs[] = array(
				'css'  => $icon,
				'code' => 59392 + $index,
				'svg'  => array(
					'path'  => self::PATH,
					'width' => 800,
				),
			);
		}
		wp_mkdir_p( $dir );
		file_put_contents(
			$dir . '/config.json',
			wp_json_encode(
				array(
					'name'            => 'x',
					'css_prefix_text' => 'icon-',
					'glyphs'          => $glyphs,
				)
			)
		);
		$this->dirs[]        = $dir;
		$this->tabs[ $name ] = array(
			'name'             => $name,
			'label'            => $label,
			'prefix'           => 'icon-',
			'displayPrefix'    => '',
			'custom_icon_type' => 'fontello',
			'ver'              => '1.0.0',
		);
		Resolver::reset_memory();
		return $name;
	}

	private function as_role( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'obpicker_' . $role . '_' . wp_generate_password( 5, false ),
				'user_pass'  => wp_generate_password( 20 ),
				'user_email' => 'obpicker-' . $role . '-' . wp_generate_password( 5, false ) . '@example.test',
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		wp_set_current_user( $id );
		return $id;
	}

	/**
	 * Calls the route through the REST server, skipping the test where the plugin did not register it.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route below the namespace.
	 * @param array  $params Parameters.
	 * @return WP_REST_Response
	 */
	private function rest( $method, $route, array $params = array() ) {
		$full = '/openbuilder/v1/' . $route;
		if ( ! isset( rest_get_server()->get_routes()[ $full ] ) ) {
			$this->markTestSkipped( 'The atomic icon routes are not registered (atomic elements off).' );
		}
		$request = new WP_REST_Request( $method, $full );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		return rest_do_request( $request );
	}

	public function test_the_picker_filters_list_only_readable_packs() {
		$lib    = $this->pack( array( 'one', 'two' ), 'My pack' );
		$module = new IconsModule();

		$libraries = $module->custom_libraries( array(), array() );
		$this->assertSame( 'My pack', $libraries[ $lib ] );
		$this->assertArrayNotHasKey( 'fa-solid', $libraries );
		$this->assertArrayNotHasKey( 'all', $libraries );

		$values = $module->library_values( array(), $lib );
		$this->assertSame( 2, $values['total'] );
		$this->assertContains( 'icon icon-one', $values['values'] );

		$this->assertTrue( $module->is_renderable( false, $lib, 'icon icon-one' ) );
		$this->assertFalse( $module->is_renderable( false, $lib, 'icon icon-missing' ) );
		// Libraries that are not ours keep the earlier answer.
		$this->assertSame( 'kept', $module->library_values( 'kept', 'fa-solid' ) );
		$this->assertTrue( $module->is_renderable( true, 'unknown-lib', 'x' ) );

		$items = $module->filter_items( array( array( 'type' => 'all' ) ) );
		$this->assertSame( 'group', $items[1]['type'] );
		$this->assertSame( $lib, $items[2]['value'] );
	}

	public function test_a_removed_pack_disappears_from_every_answer() {
		$lib    = $this->pack( array( 'one' ) );
		$module = new IconsModule();
		$this->assertArrayHasKey( $lib, $module->custom_libraries( array(), array() ) );

		unset( $this->tabs[ $lib ] );
		Resolver::reset_memory();

		$this->assertArrayNotHasKey( $lib, $module->custom_libraries( array(), array() ) );
		$this->assertSame( '', apply_filters( 'elementor/atomic-widgets/icon/svg-html', '', array( 'library' => $lib, 'value' => 'icon icon-one' ) ) );
		$this->assertFalse( $module->is_renderable( false, $lib, 'icon icon-one' ) );
		$this->assertSame( 'untouched', $module->library_values( 'untouched', $lib ) );
	}

	public function test_the_editor_config_names_packs_without_any_server_path() {
		$this->pack( array( 'one' ) );
		$module = new IconsModule();

		$this->as_role( 'editor' );
		$config = $module->editor_config( array( 'jsonFiles' => array() ) );
		$this->assertTrue( $config['customIconRenderingEnabled'] );
		$this->assertTrue( $config['customIconLibrariesEnabled'] );
		$this->assertCount( 1, array_filter( array_keys( $config['customIconPacks'] ), fn( $name ) => 0 === strpos( $name, 'obpicker-' ) ) );
		$this->assertArrayNotHasKey( 'customIconLibrariesUploadUrl', $config, 'Only administrators get the upload link.' );
		$upload = wp_upload_dir();
		$this->assertStringNotContainsString( $upload['basedir'], wp_json_encode( $config ) );
		$this->assertStringNotContainsString( ABSPATH, wp_json_encode( $config ) );

		$this->as_role( 'administrator' );
		$config = $module->editor_config( array() );
		$this->assertStringContainsString( 'post_type=elementor_icons', $config['customIconLibrariesUploadUrl'] );
		$this->assertSame( 'x', $module->editor_config( 'x' ) );
	}

	public function test_only_editors_can_read_icons_through_rest() {
		$lib = $this->pack( array( 'one', 'two', 'three' ) );

		wp_set_current_user( 0 );
		$this->assertContains( $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib ) )->get_status(), array( 401, 403 ) );

		$this->as_role( 'subscriber' );
		$this->assertSame( 403, $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib ) )->get_status() );

		$this->as_role( 'contributor' );
		$page = $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib, 'offset' => 1, 'limit' => 1 ) );
		$this->assertSame( 200, $page->get_status() );
		$data = $page->get_data();
		$this->assertSame( array( 'icon icon-two' ), array_keys( $data['icons'] ) );
		$this->assertSame( 3, $data['total'] );
		$this->assertTrue( $data['truncated'] );
		$this->assertStringContainsString( self::PATH, $data['icons']['icon icon-two'] );

		$single = $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib, 'value' => 'icon icon-three' ) )->get_data();
		$this->assertStringContainsString( '<svg', $single['html'] );
		$missing = $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib, 'value' => 'icon icon-nope' ) )->get_data();
		$this->assertSame( '', $missing['html'] );
	}

	public function test_rest_answers_only_listed_packs_and_never_discloses_a_path() {
		$lib = $this->pack( array( 'one' ) );
		$this->as_role( 'editor' );
		$upload = wp_upload_dir();

		foreach ( array( '../' . $lib, $lib . '/../..', 'fa-solid', 'unknown-library', '/etc/passwd', "\0" ) as $bad ) {
			$response = $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $bad ) );
			$this->assertContains( $response->get_status(), array( 400, 404 ), 'Library ' . wp_json_encode( $bad ) );
			$this->assertStringNotContainsString( $upload['basedir'], wp_json_encode( $response->get_data() ) );
			$this->assertStringNotContainsString( ABSPATH, wp_json_encode( $response->get_data() ) );
		}

		$this->assertSame( 400, $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib, 'limit' => 251 ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib, 'offset' => -1 ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'GET', 'custom-icon-svg', array( 'library' => str_repeat( 'a', 300 ) ) )->get_status() );

		$ok = $this->rest( 'GET', 'custom-icon-svg', array( 'library' => $lib ) );
		$this->assertSame( 200, $ok->get_status() );
		$this->assertStringNotContainsString( $upload['basedir'], wp_json_encode( $ok->get_data() ) );
	}

	public function test_font_awesome_pro_renders_only_stored_geometry_and_only_with_a_kit() {
		$module = new IconsModule();
		$icon   = array(
			'library' => 'fa-light',
			'value'   => 'fa-light fa-star',
		);
		$this->assertTrue( Font_Awesome_Pro_Icons::store( 'fa-light', 'fa-light fa-star', 576, 512, array( self::PATH ) ) );
		Font_Awesome_Pro_Icons::reset_cache();

		delete_option( Integrations::AWESOME );
		$this->assertSame( '', $module->fill_font_awesome_pro_icon_svg( '', $icon ), 'No kit, default icon.' );
		$this->assertSame( '', apply_filters( 'elementor/atomic-widgets/icon/svg-html', '', $icon ) );

		update_option( Integrations::AWESOME, 'abc123def4' );
		$html = $module->fill_font_awesome_pro_icon_svg( '', $icon );
		$this->assertStringContainsString( 'viewBox="0 0 576 512"', $html );
		$this->assertStringContainsString( self::PATH, $html );
		$this->assertSame( '<svg>earlier</svg>', $module->fill_font_awesome_pro_icon_svg( '<svg>earlier</svg>', $icon ) );
		$this->assertSame( '', $module->fill_font_awesome_pro_icon_svg( '', array( 'library' => 'fa-light', 'value' => 'fa-light fa-moon' ) ), 'Never stored.' );

		$items = $module->filter_items( array() );
		$this->assertSame( 'fa-light', $items[0]['value'] );
		$this->assertTrue( $module->editor_config( array() )['fontAwesomePro']['enabled'] );
		delete_option( Integrations::AWESOME );
		$this->assertArrayNotHasKey( 'fontAwesomePro', $module->editor_config( array() ) );
	}

	public function test_font_awesome_pro_storage_validates_and_keeps_the_first_write() {
		$bad = array(
			array( 'fa-duotone', 'fa-duotone fa-star', 512, 512, array( self::PATH ) ),
			array( 'fa-light', 'fa-solid fa-star', 512, 512, array( self::PATH ) ),
			array( 'fa-light', 'fa-light fa-star', 0, 512, array( self::PATH ) ),
			array( 'fa-light', 'fa-light fa-star', 512, 512, array() ),
			array( 'fa-light', 'fa-light fa-star', 512, 512, array( 'M0 0<script>' ) ),
			array( 'fa-light', 'fa-light fa-star', 512, 512, array( self::PATH, self::PATH, self::PATH ) ),
			array( 'fa-light', 'fa-light fa-star', 512, 512, array( str_repeat( 'M0 0L1 1', 2000 ) ) ),
		);
		foreach ( $bad as $args ) {
			$this->assertInstanceOf( WP_Error::class, Font_Awesome_Pro_Icons::store( ...$args ) );
		}

		$this->assertTrue( Font_Awesome_Pro_Icons::store( 'fa-solid', 'fa-solid fa-bolt', 512, 512, array( 'M1 1L2 2Z' ) ) );
		$this->as_role( 'editor' );
		$this->assertTrue( Font_Awesome_Pro_Icons::store( 'fa-solid', 'fa-solid fa-bolt', 512, 512, array( 'M9 9L8 8Z' ) ) );
		$this->assertStringContainsString( 'M1 1L2 2Z', Font_Awesome_Pro_Icons::resolve( array( 'library' => 'fa-solid', 'value' => 'fa-solid fa-bolt' ) ), 'An editor cannot replace stored geometry.' );
		$this->as_role( 'administrator' );
		Font_Awesome_Pro_Icons::store( 'fa-solid', 'fa-solid fa-bolt', 512, 512, array( 'M9 9L8 8Z' ) );
		$this->assertStringContainsString( 'M9 9L8 8Z', Font_Awesome_Pro_Icons::resolve( array( 'library' => 'fa-solid', 'value' => 'fa-solid fa-bolt' ) ) );
	}

	public function test_font_awesome_pro_rest_permissions() {
		if ( ! IconsModule::is_core_font_awesome_pro_supported() ) {
			$this->markTestSkipped( 'This Elementor does not resolve Font Awesome extension icons.' );
		}
		$body = array(
			'library' => 'fa-light',
			'value'   => 'fa-light fa-star',
			'width'   => 512,
			'height'  => 512,
			'paths'   => array( self::PATH ),
		);

		delete_option( Integrations::AWESOME );
		$this->as_role( 'editor' );
		$this->assertSame( 403, $this->rest( 'POST', 'font-awesome-pro-icon', $body )->get_status(), 'No kit, nothing is stored.' );
		$get = $this->rest( 'GET', 'font-awesome-pro-icon', array( 'library' => 'fa-light', 'value' => 'fa-light fa-star' ) );
		$this->assertSame( '', $get->get_data()['html'] );

		update_option( Integrations::AWESOME, 'abc123def4' );
		$this->as_role( 'contributor' );
		$this->assertSame( 403, $this->rest( 'POST', 'font-awesome-pro-icon', $body )->get_status(), 'Contributors cannot publish.' );
		wp_set_current_user( 0 );
		$this->assertContains( $this->rest( 'POST', 'font-awesome-pro-icon', $body )->get_status(), array( 401, 403 ) );

		$this->as_role( 'editor' );
		$this->assertSame( 200, $this->rest( 'POST', 'font-awesome-pro-icon', $body )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', 'font-awesome-pro-icon', array_merge( $body, array( 'paths' => array( '<bad>' ) ) ) )->get_status() );
		$get = $this->rest( 'GET', 'font-awesome-pro-icon', array( 'library' => 'fa-light', 'value' => 'fa-light fa-star' ) );
		$this->assertStringContainsString( self::PATH, $get->get_data()['html'] );

		$this->as_role( 'subscriber' );
		$this->assertSame( 403, $this->rest( 'GET', 'font-awesome-pro-icon', array( 'library' => 'fa-light', 'value' => 'fa-light fa-star' ) )->get_status() );
	}
}
