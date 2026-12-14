<?php
/**
 * Custom icon packs in kit exports, imports and reverts.
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Kit\Components\Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Icons\Component as IconsComponent;
use OpenBuilder\ThemeBuilder\Kit\Components\Import_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Manager;
use OpenBuilder\ThemeBuilder\Kit\Components\Registry;
use OpenBuilder\ThemeBuilder\Kit\Components\Revert_Runner;
use OpenBuilder\Widgets\Assets\Icon_Importer;
use OpenBuilder\Widgets\Assets\Icons;
use PHPUnit\Framework\TestCase;

/**
 * Icon pack component of the kit.
 */
class KitIconsTest extends TestCase {

	/**
	 * Temporary folders and files.
	 *
	 * @var string[]
	 */
	private $temp = array();

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Module' ) || ! post_type_exists( 'elementor_icons' ) || ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'Elementor, the kit module or custom icons are not available.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'The premium add-on is active.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		wp_set_current_user( 1 );
		add_filter( 'openbuilder/kit/components', array( $this, 'only_icons' ), 99 );
		Registry::reset();
	}

	/**
	 * Keeps the icons component only.
	 *
	 * @param array $components Components.
	 * @return array
	 */
	public function only_icons( $components ) {
		return array_values(
			array_filter(
				(array) $components,
				static function ( $component ) {
					return $component instanceof IconsComponent;
				}
			)
		);
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'elementor_icons' AND post_title LIKE 'obk06 %'" ) as $id ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_delete_post( (int) $id, true );
		}
		foreach ( $this->temp as $path ) {
			if ( is_dir( $path ) ) {
				foreach ( (array) glob( $path . '/*' ) as $file ) {
					unlink( $file );
				}
				rmdir( $path );
			} elseif ( is_file( $path ) ) {
				unlink( $path );
			}
		}
		remove_filter( 'openbuilder/kit/components', array( $this, 'only_icons' ), 99 );
		( new Icons() )->catalog( true );
		Registry::reset();
		wp_set_current_user( 0 );
	}

	/**
	 * Zip of a pack.
	 *
	 * @param string $type  Fontello or Icomoon.
	 * @param string $name  Pack name.
	 * @param string $font  Font bytes (woff magic by default).
	 * @return string Path of the zip.
	 */
	private function archive( $type, $name, $font = "wOFF\x00\x01\x00\x00fakefont" ) {
		$path = wp_tempnam( 'obk06' );
		$this->temp[] = $path;
		$zip  = new ZipArchive();
		$zip->open( $path, ZipArchive::OVERWRITE );
		if ( 'Fontello' === $type ) {
			$zip->addFromString(
				'config.json',
				wp_json_encode(
					array(
						'name'            => $name,
						'css_prefix_text' => 'obk6-',
						'glyphs'          => array(
							array(
								'css'  => 'star',
								'code' => 59392,
								'svg'  => array(
									'path'  => 'M0 0L10 0L10 10Z',
									'width' => 1000,
								),
							),
							array(
								'css'  => 'moon',
								'code' => 59393,
							),
						),
					)
				)
			);
		} else {
			$zip->addFromString(
				'selection.json',
				wp_json_encode(
					array(
						'metadata'    => array( 'name' => $name ),
						'icons'       => array(
							array( 'properties' => array( 'name' => 'sun', 'code' => 59648 ) ),
							array( 'properties' => array( 'name' => 'rain', 'code' => 59649 ) ),
						),
						'preferences' => array( 'fontPref' => array( 'prefix' => 'obk6i-', 'classSelector' => '.obk6i' ) ),
					)
				)
			);
		}
		if ( null !== $font ) {
			$zip->addFromString( 'fonts/' . $name . '.woff', $font );
		}
		$zip->close();
		return $path;
	}

	/**
	 * Imports a zip the way the icon screen does and publishes the pack.
	 *
	 * @param string $title Title.
	 * @param string $path  Zip path.
	 * @return int Post ID.
	 */
	private function pack( $title, $path ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_icons',
				'post_status' => 'publish',
				'post_title'  => $title,
			)
		);
		$config = ( new Icon_Importer() )->import_path( $path, $id );
		$this->assertIsArray( $config );
		update_post_meta( $id, Icons::META, wp_slash( wp_json_encode( $config ) ) );
		( new Icons() )->catalog( true );
		return $id;
	}

	/**
	 * Exports with the explicit choice and builds import data from only this test's packs.
	 *
	 * @param string $session Session ID.
	 * @return array Import runner data.
	 */
	private function kit( $session ) {
		$data   = array(
			'include'       => array( 'settings' ),
			'customization' => array( 'openbuilder' => array( 'components' => array( 'custom-icons' => true ) ) ),
		);
		$result = ( new Export_Runner() )->export( $data );
		$dir    = trailingslashit( get_temp_dir() ) . 'ob-kit-icons-' . wp_generate_uuid4();
		mkdir( $dir, 0777, true );
		$this->temp[] = $dir;

		$manifest = array();
		foreach ( $result['files'] as $file ) {
			$mine = array_values(
				array_filter(
					$file['data'],
					static function ( $item ) {
						return 0 === strpos( $item['post_title'], 'obk06 ' );
					}
				)
			);
			file_put_contents( $dir . '/' . $file['path'] . '.json', wp_json_encode( $mine ) );
		}
		foreach ( $result['manifest'] as $entry ) {
			$manifest += $entry;
		}
		return array(
			'session_id'               => $session,
			'include'                  => array( 'settings' ),
			'manifest'                 => $manifest,
			'extracted_directory_path' => $dir . '/',
			'customization'            => $data['customization'],
		);
	}

	private function raw_kit( $session, array $items ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-icons-' . wp_generate_uuid4();
		mkdir( $dir, 0777, true );
		$this->temp[] = $dir;
		file_put_contents( $dir . '/custom-icons.json', wp_json_encode( $items ) );
		return array(
			'session_id'               => $session,
			'include'                  => array( 'settings' ),
			'manifest'                 => array( 'custom-icons' => array( 1 => array( 'title' => 'x' ) ) ),
			'extracted_directory_path' => $dir . '/',
			'customization'            => array( 'openbuilder' => array( 'components' => array( 'custom-icons' => true ) ) ),
		);
	}

	private function posts( $like ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'elementor_icons' AND post_title LIKE %s ORDER BY ID", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private function remove_all( $like ) {
		foreach ( $this->posts( $like ) as $id ) {
			wp_delete_post( $id, true );
		}
	}

	public function test_selected_by_default_and_left_out_when_excluded() {
		$component = Registry::get( 'custom-icons' );
		$this->assertNotNull( $component );
		$this->assertSame( 'customIcons', $component->get_flag() );
		$this->assertSame( 'settings', $component->get_group() );
		$this->pack( 'obk06 fontello', $this->archive( 'Fontello', 'obk6-pack' ) );

		$result = ( new Export_Runner() )->export( array( 'include' => array( 'settings' ) ) );
		$this->assertSame( array( 'custom-icons' ), array_column( $result['files'], 'path' ) );

		$result = ( new Export_Runner() )->export( array( 'include' => array( 'settings' ), 'customization' => array( 'settings' => array( 'customIcons' => false ) ) ) );
		$this->assertSame( array(), array_column( $result['files'], 'path' ), 'Explicitly excluded.' );
		$info = array();
		foreach ( $result['manifest'] as $entry ) {
			$this->assertArrayNotHasKey( 'custom-icons', $entry );
			if ( isset( $entry[ Manager::MANIFEST_KEY ] ) ) {
				$info = $entry[ Manager::MANIFEST_KEY ];
			}
		}
		$this->assertSame( array( 'custom-icons' => false ), $info['components'] );
	}

	public function test_a_fontello_and_an_icomoon_pack_round_trip_with_local_urls_and_revert() {
		$a = $this->pack( 'obk06 fontello', $this->archive( 'Fontello', 'obk6-pack' ) );
		$b = $this->pack( 'obk06 icomoon', $this->archive( 'Icomoon', 'obk6-moon' ) );
		$src_a = json_decode( get_post_meta( $a, Icons::META, true ), true );
		$src_b = json_decode( get_post_meta( $b, Icons::META, true ), true );

		$data = $this->kit( 'obkit-k6a' );
		$this->assertArrayHasKey( 'custom-icons', $data['manifest'] );
		$kit_json = (string) file_get_contents( $data['extracted_directory_path'] . 'custom-icons.json' );
		$this->assertStringNotContainsString( 'http', $kit_json, 'No source URL travels.' );
		$this->assertStringNotContainsString( ABSPATH, $kit_json, 'No source path travels.' );

		// Another site: the packs and their folders are gone.
		$this->remove_all( 'obk06 %' );
		$this->assertDirectoryDoesNotExist( (string) $src_a['url'] ? dirname( $this->path_of_url( $src_a['url'] ) ) . '/' . $src_a['name'] : '' );

		$runner = new Import_Runner();
		$result = $runner->import( $data, array() );
		$this->assertSame( 'imported', $result[ Manager::RUNNER_NAME ]['components']['custom-icons']['status'] );
		$this->assertSame( array( 'Icon packs' => 2 ), $result[ Manager::RUNNER_NAME ]['components']['custom-icons']['summary'] );

		$ids = $this->posts( 'obk06 %' );
		$this->assertCount( 2, $ids );
		$catalog = ( new Icons() )->catalog( true );
		foreach ( $ids as $id ) {
			$this->assertSame( 'publish', get_post_status( $id ) );
			$config = json_decode( get_post_meta( $id, Icons::META, true ), true );
			$this->assertStringStartsWith( content_url(), $config['url'], 'The stylesheet is local.' );
			$css_path = trailingslashit( get_post_meta( $id, '_elementor_icon_set_path', true ) ) . 'style.css';
			$this->assertFileExists( $css_path );
			$css = file_get_contents( $css_path );
			$this->assertStringContainsString( 'url("fonts/', $css );
			$this->assertStringNotContainsString( 'http', $css );
			$this->assertFileExists( trailingslashit( get_post_meta( $id, '_elementor_icon_set_path', true ) ) . 'fonts/' . ( 'obk6-pack' === $config['name'] || 0 === strpos( $config['name'], 'obk6-pack' ) ? 'obk6-pack.woff' : 'obk6-moon.woff' ) );
			$this->assertArrayHasKey( $config['name'], $catalog );
			$this->assertSame( 2, $config['count'] );
		}
		$new_a = json_decode( get_post_meta( $ids[0], Icons::META, true ), true );
		$new_b = json_decode( get_post_meta( $ids[1], Icons::META, true ), true );
		$this->assertSame( $src_a['prefix'], $new_a['prefix'] );
		$this->assertSame( $src_b['prefix'], $new_b['prefix'] );
		$this->assertSame( 'obk6i', $new_b['displayPrefix'], 'The display prefix survives.' );
		$this->assertSame( array( 'star', 'moon' ), $new_a['icons'] );

		// Revert takes the posts and their folders and nothing else.
		$dirs = array_map(
			static function ( $id ) {
				return (string) get_post_meta( $id, '_elementor_icon_set_path', true );
			},
			$ids
		);
		$this->assertDirectoryExists( $dirs[0] );
		( new Revert_Runner() )->revert(
			array(
				'session_id' => 'obkit-k6a',
				'runners'    => array( Manager::RUNNER_NAME => $runner->get_import_session_metadata() ),
			)
		);
		$this->assertSame( array(), $this->posts( 'obk06 %' ) );
		foreach ( $dirs as $dir ) {
			$this->assertDirectoryDoesNotExist( $dir );
		}
		$this->assertArrayNotHasKey( $new_a['name'], ( new Icons() )->catalog( true ) );
	}

	private function path_of_url( $url ) {
		$uploads = wp_get_upload_dir();
		return str_replace( $uploads['baseurl'], $uploads['basedir'], $url );
	}

	public function test_an_existing_pack_of_the_same_name_is_left_alone_and_survives_a_revert() {
		$mine = $this->pack( 'obk06 fontello', $this->archive( 'Fontello', 'obk6-pack' ) );
		$data = $this->kit( 'obkit-k6b' );
		$dir  = (string) get_post_meta( $mine, '_elementor_icon_set_path', true );

		$runner = new Import_Runner();
		$result = $runner->import( $data, array() );
		$report = $result[ Manager::RUNNER_NAME ]['components']['custom-icons'];
		$this->assertSame( array(), $report['summary'] );
		$this->assertCount( 1, $report['failed'] );
		$this->assertSame( array( $mine ), $this->posts( 'obk06 %' ) );

		( new Revert_Runner() )->revert(
			array(
				'session_id' => 'obkit-k6b',
				'runners'    => array( Manager::RUNNER_NAME => $runner->get_import_session_metadata() ),
			)
		);
		$this->assertNotNull( get_post( $mine ) );
		$this->assertDirectoryExists( $dir );
	}

	public function test_same_pack_name_under_another_title_gets_its_own_folder() {
		$a = $this->pack( 'obk06 fontello', $this->archive( 'Fontello', 'obk6-pack' ) );
		$data = $this->kit( 'obkit-k6c' );
		$dir_a = (string) get_post_meta( $a, '_elementor_icon_set_path', true );
		wp_update_post( array( 'ID' => $a, 'post_title' => 'obk06 renamed' ) );

		( new Import_Runner() )->import( $data, array() );
		$ids = $this->posts( 'obk06 %' );
		$this->assertCount( 2, $ids );
		$dir_b = (string) get_post_meta( $ids[1], '_elementor_icon_set_path', true );
		$this->assertNotSame( $dir_a, $dir_b );
		$this->assertDirectoryExists( $dir_a );
		$this->assertDirectoryExists( $dir_b );
	}

	public function test_invalid_archives_are_refused_and_leave_no_post_or_file() {
		$good  = file_get_contents( $this->archive( 'Fontello', 'obk6-pack' ) );
		$bad_font = file_get_contents( $this->archive( 'Fontello', 'obk6-bad', 'not a font at all' ) );
		$no_data  = file_get_contents( $this->archive( 'Fontello', 'obk6-nodata', null ) );

		$traversal = wp_tempnam( 'obk06' );
		$this->temp[] = $traversal;
		$zip = new ZipArchive();
		$zip->open( $traversal, ZipArchive::OVERWRITE );
		$zip->addFromString( 'config.json', wp_json_encode( array( 'name' => 'obk6-trav', 'css_prefix_text' => 'x-', 'glyphs' => array( array( 'css' => 'a', 'code' => 59392 ) ) ) ) );
		$zip->addFromString( '../evil.woff', "wOFFxxxx" );
		$zip->addFromString( 'fonts/a.woff', "wOFFxxxx" );
		$zip->close();
		$traversal = file_get_contents( $traversal );

		$base = wp_upload_dir()['basedir'] . '/elementor/custom-icons';
		$before = is_dir( $base ) ? scandir( $base ) : array();

		$enc  = static function ( $bytes ) {
			return base64_encode( $bytes ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		};
		$data = $this->raw_kit(
			'obkit-k6d',
			array(
				array( 'ID' => 1, 'post_title' => 'obk06 bad font', 'archive' => $enc( $bad_font ) ),
				array( 'ID' => 2, 'post_title' => 'obk06 no data', 'archive' => $enc( $no_data ) ),
				array( 'ID' => 3, 'post_title' => 'obk06 traversal', 'archive' => $enc( $traversal ) ),
				array( 'ID' => 4, 'post_title' => 'obk06 not base64', 'archive' => '***' ),
				array( 'ID' => 5, 'post_title' => 'obk06 not a zip', 'archive' => $enc( 'plain text, not a zip file at all' ) ),
				array( 'ID' => 6, 'post_title' => 'obk06 good', 'archive' => $enc( $good ) ),
				array( 'ID' => 7, 'post_title' => 'obk06 url only', 'icon_set_path' => '/etc', 'attachments' => array( array( 'url' => 'http://example.invalid/x.woff' ) ) ),
			)
		);
		$result = ( new Import_Runner() )->import( $data, array() );
		$report = $result[ Manager::RUNNER_NAME ]['components']['custom-icons'];
		$this->assertSame( 'imported', $report['status'] );
		$this->assertSame( array( '1', '2', '3', '4', '5', '7' ), array_map( 'strval', array_keys( $report['failed'] ) ) );
		$this->assertSame( 1, $report['summary']['Icon packs'] );

		$this->assertCount( 1, $this->posts( 'obk06 %' ), 'Only the good pack remains.' );
		$after = scandir( $base );
		$this->assertCount( count( $before ) + 1, $after, 'Failed imports left no folder behind.' );
		$this->assertFileDoesNotExist( dirname( $base ) . '/evil.woff' );
	}

	public function test_a_damaged_kit_file_is_refused() {
		$data = $this->raw_kit( 'obkit-k6e', array() );
		file_put_contents( $data['extracted_directory_path'] . 'custom-icons.json', 'not json' );
		$result = ( new Import_Runner() )->import( $data, array() );
		$this->assertSame( 'failed', $result[ Manager::RUNNER_NAME ]['components']['custom-icons']['status'] );
	}
}
