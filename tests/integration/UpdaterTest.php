<?php
/**
 * Updates from OpenBuilder's own update server.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Support\Updater;
use PHPUnit\Framework\TestCase;

/**
 * The update check, the details window and the package checksum, with every HTTP request faked.
 */
class UpdaterTest extends TestCase {

	/**
	 * Faked response for the next requests: [ code, body ] or a WP_Error.
	 *
	 * @var array|\WP_Error
	 */
	private $reply;

	/**
	 * URLs requested during the test.
	 *
	 * @var string[]
	 */
	private $requested = array();

	protected function setUp(): void {
		Updater::flush();
		$this->reply     = array( 200, wp_json_encode( $this->info() ) );
		$this->requested = array();
		add_filter( 'pre_http_request', array( $this, 'fake_http' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'fake_http' ), 10 );
		remove_all_filters( 'openbuilder/update/info_url' );
		Updater::flush();
	}

	/**
	 * Answers every request with the faked reply.
	 *
	 * @param false|array $pre  Earlier result.
	 * @param array       $args Request arguments.
	 * @param string      $url  Address.
	 * @return array|\WP_Error
	 */
	public function fake_http( $pre, $args, $url ) {
		if ( false !== $pre ) {
			return $pre;
		}
		$this->requested[] = $url;
		if ( is_wp_error( $this->reply ) ) {
			return $this->reply;
		}
		if ( ! empty( $args['stream'] ) && ! empty( $args['filename'] ) ) {
			file_put_contents( $args['filename'], $this->reply[1] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return array(
			'headers'  => array(),
			'body'     => $this->reply[1],
			'response' => array(
				'code'    => $this->reply[0],
				'message' => 'x',
			),
			'cookies'  => array(),
			'filename' => isset( $args['filename'] ) ? $args['filename'] : null,
		);
	}

	/**
	 * A valid info.json, with overrides.
	 *
	 * @param array $over Fields to change.
	 * @return array
	 */
	private function info( array $over = array() ) {
		return array_merge(
			array(
				'name'         => 'OpenBuilder',
				'slug'         => 'openbuilder',
				'version'      => '9.9.9',
				'download_url' => 'https://mehmetaksoy.dev/updates/openbuilder/openbuilder-9.9.9.zip',
				'sha256'       => hash( 'sha256', 'zip-bytes' ),
				'homepage'     => 'https://mehmetaksoy.dev/',
				'requires'     => '6.8',
				'tested'       => '6.9',
				'requires_php' => '7.4',
				'last_updated' => '2026-12-15',
				'sections'     => array(
					'changelog' => '<p>New</p><script>alert(1)</script>',
				),
			),
			$over
		);
	}

	/**
	 * Runs the update_plugins_{hostname} filter the way wp_update_plugins() does.
	 *
	 * @return array|false
	 */
	private function check() {
		$file = plugin_basename( OPENBUILDER_FILE );
		$data = get_plugin_data( OPENBUILDER_FILE, false, false );
		return apply_filters( 'update_plugins_mehmetaksoy.dev', false, $data, $file, array() );
	}

	public function test_the_header_names_the_update_server() {
		$data = get_plugin_data( OPENBUILDER_FILE, false, false );
		$this->assertSame( 'https://mehmetaksoy.dev/updates/openbuilder/', $data['UpdateURI'] );
		$this->assertSame( Updater::UPDATE_URI, $data['UpdateURI'] );
	}

	public function test_a_newer_version_is_offered_with_its_package() {
		$update = $this->check();
		$this->assertIsArray( $update );
		$this->assertSame( '9.9.9', $update['version'] );
		$this->assertSame( '9.9.9', $update['new_version'] );
		$this->assertSame( 'openbuilder', $update['slug'] );
		$this->assertSame( 'https://mehmetaksoy.dev/updates/openbuilder/openbuilder-9.9.9.zip', $update['package'] );
		$this->assertSame( array( Updater::INFO_URL ), $this->requested );
	}

	public function test_the_answer_is_cached() {
		$this->check();
		$this->check();
		$this->assertCount( 1, $this->requested );
	}

	public function test_other_plugins_are_left_alone() {
		$this->assertFalse( apply_filters( 'update_plugins_mehmetaksoy.dev', false, array(), 'hello.php', array() ) );
		$this->assertSame( array(), $this->requested );
	}

	/**
	 * @return array
	 */
	public function bad_info() {
		return array(
			'http package'       => array( array( 'download_url' => 'http://mehmetaksoy.dev/updates/openbuilder/x.zip' ) ),
			'other host'         => array( array( 'download_url' => 'https://example.com/openbuilder.zip' ) ),
			'no checksum'        => array( array( 'sha256' => '' ) ),
			'short checksum'     => array( array( 'sha256' => 'abc' ) ),
			'bad version'        => array( array( 'version' => '1.0<script>' ) ),
			'no version'         => array( array( 'version' => '' ) ),
			'other plugin slug'  => array( array( 'slug' => 'something-else' ) ),
			'other folder'       => array( array( 'download_url' => 'https://mehmetaksoy.dev/media/uploads/openbuilder.zip' ) ),
			'other port'         => array( array( 'download_url' => 'https://mehmetaksoy.dev:8443/updates/openbuilder/x.zip' ) ),
			'dot segments'       => array( array( 'download_url' => 'https://mehmetaksoy.dev/updates/openbuilder/../x.zip' ) ),
			'version not text'   => array( array( 'version' => array( '9.9.9' ) ) ),
			'checksum not text'  => array( array( 'sha256' => array( 'x' ) ) ),
		);
	}

	/**
	 * @dataProvider bad_info
	 *
	 * @param array $over Broken fields.
	 */
	public function test_invalid_information_offers_nothing( array $over ) {
		$this->reply = array( 200, wp_json_encode( $this->info( $over ) ) );
		$this->assertFalse( $this->check() );
	}

	public function test_server_errors_offer_nothing_and_are_not_retried_at_once() {
		$this->reply = array( 500, 'oops' );
		$this->assertFalse( $this->check() );
		$this->assertFalse( $this->check() );
		$this->assertCount( 1, $this->requested );

		Updater::flush();
		$this->reply = array( 200, 'not json' );
		$this->assertFalse( $this->check() );

		Updater::flush();
		$this->reply = new WP_Error( 'http_request_failed', 'down' );
		$this->assertFalse( $this->check() );
	}

	public function test_an_empty_address_switches_updates_off() {
		add_filter( 'openbuilder/update/info_url', '__return_empty_string' );
		$this->assertFalse( $this->check() );
		$this->assertSame( array(), $this->requested );
	}

	public function test_a_plain_http_address_is_refused() {
		add_filter(
			'openbuilder/update/info_url',
			static function () {
				return 'http://mehmetaksoy.dev/updates/openbuilder/info.json';
			}
		);
		$this->assertFalse( $this->check() );
		$this->assertSame( array(), $this->requested );
	}

	public function test_the_details_window_gets_cleaned_sections() {
		$details = apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'openbuilder' ) );
		$this->assertIsObject( $details );
		$this->assertSame( '9.9.9', $details->version );
		$this->assertStringStartsWith( '<p>New</p>', $details->sections['changelog'] );
		$this->assertStringNotContainsString( '<script', $details->sections['changelog'] );
		$this->assertFalse( apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'akismet' ) ) );
		$this->assertFalse( apply_filters( 'plugins_api', false, 'query_plugins', (object) array( 'slug' => 'openbuilder' ) ) );
	}

	public function test_the_package_is_installed_only_when_its_checksum_matches() {
		$info = $this->info();
		$this->check();

		$this->reply = array( 200, 'zip-bytes' );
		$file        = apply_filters( 'upgrader_pre_download', false, $info['download_url'], null, array() );
		$this->assertIsString( $file );
		$this->assertSame( 'zip-bytes', file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		wp_delete_file( $file );

		$this->reply = array( 200, 'tampered' );
		$error       = apply_filters( 'upgrader_pre_download', false, $info['download_url'], null, array() );
		$this->assertInstanceOf( WP_Error::class, $error );
		$this->assertSame( 'openbuilder_update_checksum', $error->get_error_code() );

		$this->assertFalse( apply_filters( 'upgrader_pre_download', false, 'https://downloads.wordpress.org/plugin/akismet.zip', null, array() ) );
	}
	public function test_a_package_the_server_does_not_list_is_refused() {
		$this->check();
		$plugin = array( 'plugin' => plugin_basename( OPENBUILDER_FILE ) );

		// In the update folder, but not the listed package: refused after one fresh look at the server.
		$before = count( $this->requested );
		$error  = apply_filters( 'upgrader_pre_download', false, 'https://mehmetaksoy.dev/updates/openbuilder/openbuilder-0.0.1.zip', null, array() );
		$this->assertInstanceOf( WP_Error::class, $error );
		$this->assertSame( 'openbuilder_update_unknown_package', $error->get_error_code() );
		$this->assertCount( $before + 1, $this->requested );

		// An OpenBuilder upgrade from anywhere else is refused too.
		$error = apply_filters( 'upgrader_pre_download', false, 'https://example.com/openbuilder.zip', null, $plugin );
		$this->assertInstanceOf( WP_Error::class, $error );

		// With the server down, nothing from the update folder is installed unchecked.
		Updater::flush();
		$this->reply = array( 500, '' );
		$error       = apply_filters( 'upgrader_pre_download', false, 'https://mehmetaksoy.dev/updates/openbuilder/openbuilder-9.9.9.zip', null, $plugin );
		$this->assertInstanceOf( WP_Error::class, $error );

		// Another product's folder on the same host is not OpenBuilder's business.
		$this->assertFalse( apply_filters( 'upgrader_pre_download', false, 'https://mehmetaksoy.dev/updates/lingobridge/lingobridge-1.0.zip', null, array( 'plugin' => 'lingobridge/lingobridge.php' ) ) );
	}

	public function test_a_newer_listing_found_at_download_time_is_used() {
		$this->check();
		$newer       = $this->info( array( 'version' => '9.9.10', 'download_url' => 'https://mehmetaksoy.dev/updates/openbuilder/openbuilder-9.9.10.zip', 'sha256' => hash( 'sha256', 'newer-bytes' ) ) );
		$this->reply = array( 200, wp_json_encode( $newer ) );
		$this->assertSame( '9.9.9', Updater::info()['version'] );

		// WordPress asks for the newer package; the cache still has the older listing.
		$hits = array();
		add_filter(
			'pre_http_request',
			function ( $pre, $args, $url ) use ( &$hits ) {
				$hits[] = $url;
				if ( false !== strpos( $url, '.zip' ) ) {
					file_put_contents( $args['filename'], 'newer-bytes' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
					return array( 'headers' => array(), 'body' => '', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => $args['filename'] );
				}
				return $pre;
			},
			5,
			3
		);
		$file = apply_filters( 'upgrader_pre_download', false, $newer['download_url'], null, array() );
		remove_all_filters( 'pre_http_request', 5 );
		$this->assertIsString( $file );
		$this->assertSame( 'newer-bytes', file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		wp_delete_file( $file );
	}
	public function test_check_again_asks_the_server_again() {
		$this->check();
		delete_site_transient( 'update_plugins' );
		$this->check();
		$this->assertCount( 2, $this->requested );
	}

	public function test_a_wrong_package_inside_the_folder_is_refused_for_an_openbuilder_upgrade() {
		$this->check();
		$error = apply_filters( 'upgrader_pre_download', false, 'https://mehmetaksoy.dev/updates/openbuilder/openbuilder-0.0.1.zip', null, array( 'plugin' => plugin_basename( OPENBUILDER_FILE ) ) );
		$this->assertInstanceOf( WP_Error::class, $error );
		$this->assertSame( 'openbuilder_update_unknown_package', $error->get_error_code() );
	}
}
