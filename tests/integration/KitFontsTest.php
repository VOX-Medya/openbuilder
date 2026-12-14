<?php
/**
 * Kit component for custom fonts.
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Kit\Components\Fonts\Component;
use OpenBuilder\ThemeBuilder\Kit\Components\Manager;
use OpenBuilder\ThemeBuilder\Kit\Components\Registry;
use OpenBuilder\ThemeBuilder\Kit\Components\Selection;
use OpenBuilder\ThemeBuilder\Kit\Components\Session;
use OpenBuilder\Widgets\Assets\Fonts;
use PHPUnit\Framework\TestCase;

/**
 * Font families travel in a kit with their files and come back out with a revert.
 */
class KitFontsTest extends TestCase {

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
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) || ! post_type_exists( 'elementor_font' ) ) {
			$this->markTestSkipped( 'The premium add-on is active or the fonts module is off.' );
		}
		wp_set_current_user( 1 );
		delete_user_meta( 1, Selection::META_KEY );
		add_filter( 'openbuilder/kit/components', array( $this, 'only_fonts' ), 99 );
		Registry::reset();
	}

	/**
	 * Keeps the fonts component only.
	 *
	 * @param array $components Components.
	 * @return array
	 */
	public function only_fonts( $components ) {
		return array_values(
			array_filter(
				(array) $components,
				static function ( $component ) {
					return $component instanceof Component;
				}
			)
		);
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $wpdb->get_results( "SELECT ID, post_type FROM {$wpdb->posts} WHERE post_title LIKE 'obk05%' AND post_type IN ('attachment','elementor_font')" ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'attachment' === $row->post_type ? wp_delete_attachment( (int) $row->ID, true ) : wp_delete_post( (int) $row->ID, true );
		}
		foreach ( array( 'elementor_import_sessions', 'elementor_revert_sessions' ) as $option ) {
			$records = get_option( $option );
			if ( is_array( $records ) ) {
				$kept = array_filter(
					$records,
					static function ( $record ) {
						return ! isset( $record['kit_title'] ) || 'obk05 kit' !== $record['kit_title'];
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
		remove_filter( 'openbuilder/kit/components', array( $this, 'only_fonts' ), 99 );
		Registry::reset();
		( new Fonts() )->catalog( true );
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
	 * Real font bytes shipped with WordPress.
	 *
	 * @param string $ext woff2, woff, ttf or eot.
	 * @return string
	 */
	private function bytes( $ext ) {
		return (string) file_get_contents( ABSPATH . WPINC . '/fonts/dashicons.' . $ext );
	}

	/**
	 * Saves a font family the way the font screen does.
	 *
	 * @param string $title      Family (prefix obk05).
	 * @param array  $variations Rows: weight, style and the extensions to store.
	 * @return int Font post ID.
	 */
	private function font( $title, array $variations ) {
		$font_id = wp_insert_post(
			array(
				'post_type'   => 'elementor_font',
				'post_status' => 'publish',
				'post_title'  => $title,
			)
		);
		$mimes   = static function ( $m ) {
			return array_merge( $m, Fonts::formats() );
		};
		add_filter( 'upload_mimes', $mimes );
		$rows = array();
		foreach ( $variations as $i => $variation ) {
			$row = array(
				'font_weight' => $variation['weight'],
				'font_style'  => isset( $variation['style'] ) ? $variation['style'] : 'normal',
			);
			foreach ( $variation['ext'] as $ext ) {
				$upload        = wp_upload_bits( sanitize_title( $title ) . '-' . $i . '.' . $ext, null, $this->bytes( $ext ) );
				$id            = wp_insert_attachment(
					array(
						'post_title'     => $title . ' ' . $ext,
						'post_status'    => 'inherit',
						'post_mime_type' => Fonts::formats()[ $ext ],
					),
					$upload['file'],
					$font_id
				);
				$row[ $ext ] = array(
					'id'  => $id,
					'url' => $upload['url'],
				);
			}
			$rows[] = $row;
		}
		remove_filter( 'upload_mimes', $mimes );
		Fonts::store( $font_id, $rows );
		return $font_id;
	}

	/**
	 * Writes a fake extracted kit and returns runner data for it.
	 *
	 * @param string $session Session ID.
	 * @param mixed  $fonts   Content of custom-fonts.json (array encoded, string as is).
	 * @return array
	 */
	private function kit( $session, $fonts ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-font-' . wp_generate_uuid4();
		mkdir( $dir, 0777, true );
		$this->dirs[]     = $dir;
		$this->sessions[] = $session;
		file_put_contents( $dir . '/custom-fonts.json', is_string( $fonts ) ? $fonts : wp_json_encode( $fonts ) );
		return array(
			'session_id'               => $session,
			'include'                  => array( 'settings' ),
			'manifest'                 => array( 'custom-fonts' => array( 'x' => array() ) ),
			'extracted_directory_path' => $dir . '/',
			'customization'            => null,
		);
	}

	/**
	 * Kit entry for a family with the given variations.
	 *
	 * @param string $title Family.
	 * @param array  $rows  Each: weight and ext list.
	 * @return array
	 */
	private function entry( $title, array $rows ) {
		$variations = array();
		foreach ( $rows as $row ) {
			$files = array();
			foreach ( $row['ext'] as $ext ) {
				$files[ $ext ] = array(
					'name' => 'x.' . $ext,
					'data' => base64_encode( $this->bytes( $ext ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				);
			}
			$variations[] = array(
				'font_weight' => $row['weight'],
				'font_style'  => 'normal',
				'files'       => $files,
			);
		}
		return array(
			'ID'         => 4000 + count( $rows ),
			'post_title' => $title,
			'variations' => $variations,
		);
	}

	private function families( $title ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'elementor_font' AND post_title = %s", $title ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private function attachments_like( $like ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private function revert( $session, $done ) {
		return Manager::revert(
			array(
				'session_id' => $session,
				'runners'    => array( Manager::RUNNER_NAME => $done['metadata'] ),
			)
		);
	}

	/* ------------------------------------------------------------------ identity */

	public function test_the_component_follows_pros_names() {
		$component = new Component();
		$this->assertSame( 'custom-fonts', $component->get_name() );
		$this->assertSame( 'settings', $component->get_group() );
		$this->assertSame( 'customFonts', $component->get_flag() );
		$this->assertSame( array( 'custom-fonts' ), $component->get_manifest_keys() );
		$this->assertTrue( $component->is_available() );
		$this->assertTrue( Registry::is_valid( $component ) );
		$this->assertFalse( $component->requires_explicit_selection( 'import' ) );
	}

	/* ------------------------------------------------------------------ export */

	public function test_export_carries_files_and_skips_what_is_unusable() {
		$good    = $this->font(
			'obk05 Good',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
				array(
					'weight' => '700',
					'ext'    => array( 'woff', 'ttf' ),
				),
			)
		);
		$missing = $this->font(
			'obk05 Missing',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$broken  = $this->font(
			'obk05 Broken',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$draft   = $this->font(
			'obk05 Draft',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		wp_update_post(
			array(
				'ID'          => $draft,
				'post_status' => 'draft',
			)
		);

		$rows = get_post_meta( $missing, Fonts::FILES, true );
		unlink( get_attached_file( $rows[0]['woff2']['id'] ) );
		$rows = get_post_meta( $broken, Fonts::FILES, true );
		file_put_contents( get_attached_file( $rows[0]['woff2']['id'] ), 'this is not a font' );
		$this->assertGreaterThan( 0, $good );

		$result = ( new Component() )->export( array() );
		$this->assertSame( 'custom-fonts', $result['files'][0]['path'] );
		$by_title = array_column( $result['files'][0]['data'], null, 'post_title' );
		$this->assertArrayHasKey( 'obk05 Good', $by_title );
		$this->assertArrayNotHasKey( 'obk05 Missing', $by_title, 'A font with no readable file is left out.' );
		$this->assertArrayNotHasKey( 'obk05 Broken', $by_title, 'A file without a font header is left out.' );
		$this->assertArrayNotHasKey( 'obk05 Draft', $by_title );

		$variations = $by_title['obk05 Good']['variations'];
		$this->assertCount( 2, $variations );
		$this->assertSame( '400', $variations[0]['font_weight'] );
		$this->assertSame( array( 'woff2' ), array_keys( $variations[0]['files'] ) );
		$this->assertSame( array( 'woff', 'ttf' ), array_keys( $variations[1]['files'] ) );
		$this->assertSame( $this->bytes( 'woff2' ), base64_decode( $variations[0]['files']['woff2']['data'], true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$this->assertArrayNotHasKey( 'woff2', $variations[0], 'No URL or attachment ID of this site travels.' );

		$manifest = $result['manifest'][0]['custom-fonts'];
		$this->assertSame( 2, $manifest['obk05 Good']['variations'] );
		$this->assertNotEmpty( $manifest['obk05 Missing']['skipped'] );
		$this->assertNotEmpty( $manifest['obk05 Broken']['skipped'] );
	}

	public function test_export_follows_pros_flag() {
		$this->font(
			'obk05 Flag',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$on = Manager::export(
			array(
				'include'       => array( 'settings' ),
				'customization' => array( 'settings' => array( 'customFonts' => true ) ),
			),
			false
		);
		$this->assertTrue( $on['manifest'][0][ Manager::MANIFEST_KEY ]['components']['custom-fonts'] );
		$this->assertContains( 'custom-fonts', array_column( $on['files'], 'path' ) );

		$off = Manager::export(
			array(
				'include'       => array( 'settings' ),
				'customization' => array( 'settings' => array( 'customFonts' => false ) ),
			),
			false
		);
		$this->assertFalse( $off['manifest'][0][ Manager::MANIFEST_KEY ]['components']['custom-fonts'] );
		$this->assertSame( array(), $off['files'] );

		$none = Manager::export( array( 'include' => array( 'content' ) ), false );
		$this->assertFalse( $none['manifest'][0][ Manager::MANIFEST_KEY ]['components']['custom-fonts'], 'Needs the settings part of the kit.' );
	}

	/* ------------------------------------------------------------------ import */

	public function test_import_makes_local_files_rebuilds_the_css_and_revert_removes_them() {
		$entry   = $this->entry(
			'obk05 Dash',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2', 'woff' ),
				),
				array(
					'weight' => '700',
					'ext'    => array( 'ttf' ),
				),
			)
		);
		$session = 'obk05-a-' . wp_generate_password( 8, false );
		$done    = Manager::import( $this->kit( $session, array( $entry ) ), array() );
		$this->assertSame( 'imported', $done['result'][ Manager::RUNNER_NAME ]['components']['custom-fonts']['status'] );
		$map = $done['result']['content']['openbuilder-custom-fonts']['succeed'];
		$new = (int) $map[ (string) $entry['ID'] ];

		$this->assertSame( 'elementor_font', get_post_type( $new ) );
		$this->assertSame( 'publish', get_post_status( $new ) );
		$rows = get_post_meta( $new, Fonts::FILES, true );
		$this->assertCount( 2, $rows );
		$this->assertSame( '400', $rows[0]['font_weight'] );
		$this->assertSame( '700', $rows[1]['font_weight'] );

		$ids = array();
		foreach ( array( array( 0, 'woff2' ), array( 0, 'woff' ), array( 1, 'ttf' ) ) as $pair ) {
			$file = $rows[ $pair[0] ][ $pair[1] ];
			$this->assertSame( 'attachment', get_post_type( $file['id'] ) );
			$this->assertSame( $new, (int) get_post_field( 'post_parent', $file['id'] ) );
			$this->assertSame( wp_get_attachment_url( $file['id'] ), $file['url'] );
			$this->assertStringContainsString( wp_get_upload_dir()['baseurl'], $file['url'], 'The file is local.' );
			$this->assertSame( $this->bytes( $pair[1] ), file_get_contents( get_attached_file( $file['id'] ) ) );
			$this->assertSame( Fonts::formats()[ $pair[1] ], get_post_mime_type( $file['id'] ) );
			$this->assertSame( $session, get_post_meta( $file['id'], Session::MARKER_META, true ) );
			$ids[] = $file['id'];
		}

		$face = get_post_meta( $new, Fonts::FACE, true );
		$this->assertStringContainsString( "font-family: 'obk05 Dash'", $face );
		$this->assertStringContainsString( 'font-weight: 700', $face );
		$this->assertStringContainsString( $rows[1]['ttf']['url'], $face );
		$this->assertArrayHasKey( 'obk05 Dash', ( new Fonts() )->catalog() );

		$this->revert( $session, $done );
		$this->assertNull( get_post( $new ) );
		foreach ( $ids as $id ) {
			$this->assertNull( get_post( $id ) );
		}
		$this->assertArrayNotHasKey( 'obk05 Dash', ( new Fonts() )->catalog() );
	}

	public function test_an_existing_family_and_a_duplicate_in_the_kit_are_left_alone() {
		$existing = $this->font(
			'obk05 Twin',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$before   = array( get_post_meta( $existing, Fonts::FILES, true ), get_post_meta( $existing, Fonts::FACE, true ) );
		$count    = count( $this->attachments_like( 'obk05%' ) );

		$twin = $this->entry(
			'obk05 Twin',
			array(
				array(
					'weight' => '900',
					'ext'    => array( 'woff' ),
				),
			)
		);
		$new  = $this->entry(
			'obk05 Fresh',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$new['ID'] = 5001;
		$copy      = $new;
		$copy['ID'] = 5002;

		$session = 'obk05-d-' . wp_generate_password( 8, false );
		$done    = Manager::import( $this->kit( $session, array( $twin, $new, $copy ) ), array() );
		$result  = $done['result']['content']['openbuilder-custom-fonts'];
		$this->assertSame( array( '5001' ), array_map( 'strval', array_keys( $result['succeed'] ) ) );
		$this->assertCount( 2, $result['failed'], 'The existing family and the second copy are reported.' );
		$this->assertSame( array( $existing ), $this->families( 'obk05 Twin' ) );
		$this->assertCount( 1, $this->families( 'obk05 Fresh' ) );
		$this->assertSame( $before, array( get_post_meta( $existing, Fonts::FILES, true ), get_post_meta( $existing, Fonts::FACE, true ) ) );
		$this->assertCount( $count + 1, $this->attachments_like( 'obk05%' ), 'Only the new family got a file.' );

		// Revert keeps the family that was there before, and the media it shares with nobody else.
		$this->revert( $session, $done );
		$this->assertNotNull( get_post( $existing ) );
		$rows = get_post_meta( $existing, Fonts::FILES, true );
		$this->assertNotNull( get_post( $rows[0]['woff2']['id'] ) );
		$this->assertFileExists( get_attached_file( $rows[0]['woff2']['id'] ) );
		$this->assertSame( array(), $this->families( 'obk05 Fresh' ) );
		$this->assertCount( $count, $this->attachments_like( 'obk05%' ) );
	}

	public function test_invalid_files_are_refused_and_leave_nothing_behind() {
		$count = count( $this->attachments_like( 'obk05%' ) );

		$good = $this->entry(
			'obk05 Valid',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);

		$fake              = $this->entry(
			'obk05 Fake',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$fake['variations'][0]['files']['woff2']['data'] = base64_encode( '<?php echo 1;' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		$wrong_ext              = $this->entry(
			'obk05 Wrong',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$wrong_ext['variations'][0]['files']['woff2']['data'] = base64_encode( $this->bytes( 'woff' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		$not_base64 = $this->entry(
			'obk05 Garbage',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$not_base64['variations'][0]['files']['woff2']['data'] = '!!!not base64!!!';

		// The second variation is bad: the first one's file must not stay.
		$half = $this->entry(
			'obk05 Half',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
				array(
					'weight' => '700',
					'ext'    => array( 'woff' ),
				),
			)
		);
		$half['variations'][1]['files']['woff']['data'] = base64_encode( 'nope' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		$php_name = $this->entry(
			'obk05 Script',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$php_name['variations'][0]['files']['php'] = array( 'data' => base64_encode( '<?php echo 1;' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		$nothing = array(
			'ID'         => 9,
			'post_title' => 'obk05 Nothing',
			'variations' => array(),
		);

		$list = array( $good, $fake, $wrong_ext, $not_base64, $half, $php_name, $nothing );
		foreach ( $list as $i => $item ) {
			$list[ $i ]['ID'] = 100 + $i;
		}
		$list[] = 'text';

		$session = 'obk05-i-' . wp_generate_password( 8, false );
		$done    = Manager::import( $this->kit( $session, $list ), array() );
		$result  = $done['result']['content']['openbuilder-custom-fonts'];

		$succeeded = array();
		foreach ( array( 'obk05 Valid', 'obk05 Script' ) as $title ) {
			$succeeded[ $title ] = $this->families( $title );
		}
		$this->assertCount( 1, $succeeded['obk05 Valid'] );
		// Unknown file types in a variation are ignored; the family keeps only what is a font.
		$this->assertCount( 1, $succeeded['obk05 Script'] );
		$script_rows = get_post_meta( $succeeded['obk05 Script'][0], Fonts::FILES, true );
		$this->assertArrayNotHasKey( 'php', $script_rows[0] );
		$this->assertSame( '', $script_rows[0]['ttf']['url'] );

		foreach ( array( 'obk05 Fake', 'obk05 Wrong', 'obk05 Garbage', 'obk05 Half', 'obk05 Nothing' ) as $title ) {
			$this->assertSame( array(), $this->families( $title ), $title . ' was refused.' );
		}
		$this->assertCount( 6, $result['failed'], 'Five refused families and one entry that is not a font.' );
		$this->assertCount( $count + 2, $this->attachments_like( 'obk05%' ), 'Only the two valid families wrote a file.' );
		foreach ( glob( wp_get_upload_dir()['path'] . '/obk05-*' ) ? glob( wp_get_upload_dir()['path'] . '/obk05-*' ) : array() as $file ) {
			$this->assertStringNotContainsString( 'half', $file, 'No file of a refused family stays in uploads.' );
		}
	}

	public function test_a_kit_without_the_file_or_with_broken_json_is_refused_before_anything_is_written() {
		$session = 'obk05-j-' . wp_generate_password( 8, false );
		$data    = $this->kit( $session, '{not json' );
		$done    = Manager::import( $data, array() );
		$this->assertSame( 'failed', $done['result'][ Manager::RUNNER_NAME ]['components']['custom-fonts']['status'] );

		unlink( $data['extracted_directory_path'] . 'custom-fonts.json' );
		$done = Manager::import( $data, array() );
		$this->assertSame( 'failed', $done['result'][ Manager::RUNNER_NAME ]['components']['custom-fonts']['status'] );
	}

	public function test_a_pro_kit_without_embedded_files_is_reported_not_imported() {
		// Pro writes the font records with URLs of the source site, no bytes.
		$pro = array(
			array(
				'ID'           => 77,
				'post_title'   => 'obk05 FromPro',
				'post_content' => '',
				'post_status'  => 'publish',
				'font_files'   => array(
					array(
						'font_weight' => '400',
						'woff2'       => array(
							'id'  => 5,
							'url' => 'https://example.invalid/a.woff2',
						),
					),
				),
				'attachments'  => array(
					array(
						'id'    => 5,
						'title' => 'a',
						'url'   => 'https://example.invalid/a.woff2',
					),
				),
			),
		);
		$session = 'obk05-p-' . wp_generate_password( 8, false );
		$done    = Manager::import( $this->kit( $session, $pro ), array() );
		$result  = $done['result']['content']['openbuilder-custom-fonts'];
		$this->assertSame( array(), $result['succeed'] );
		$this->assertArrayHasKey( '77', $result['failed'] );
		$this->assertSame( array(), $this->families( 'obk05 FromPro' ) );
	}

	public function test_the_flag_switches_the_import_off() {
		$entry   = $this->entry(
			'obk05 Off',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
			)
		);
		$session = 'obk05-o-' . wp_generate_password( 8, false );
		$data    = $this->kit( $session, array( $entry ) );
		$data['customization'] = array( 'settings' => array( 'customFonts' => false ) );
		$done  = Manager::import( $data, array() );
		$this->assertSame( array(), $this->families( 'obk05 Off' ) );
		$this->assertArrayNotHasKey( 'openbuilder-custom-fonts', $done['result']['content'] );
	}

	/* ------------------------------------------------------------------ real processes */

	public function test_real_export_import_and_revert() {
		if ( ! class_exists( '\\ZipArchive' ) ) {
			$this->markTestSkipped( 'ZipArchive is missing.' );
		}
		$source = $this->font(
			'obk05 Real',
			array(
				array(
					'weight' => '400',
					'ext'    => array( 'woff2' ),
				),
				array(
					'weight' => '700',
					'ext'    => array( 'woff' ),
				),
			)
		);
		add_filter( 'openbuilder/kit/include_templates', '__return_false' );
		$processes    = '\\Elementor\\App\\Modules\\ImportExportCustomization\\Processes\\';
		$export_class = $processes . 'Export';
		$import_class = $processes . 'Import';
		$revert_class = $processes . 'Revert';
		$custom       = array(
			// Only the fonts are under test: Elementor's variables of the site kit are left alone.
			'settings' => array( 'variables' => false ),
		);

		$process = new $export_class(
			array(
				'include'       => array( 'settings' ),
				'kitInfo'       => array(
					'title'       => 'obk05 kit',
					'description' => '',
				),
				'customization' => $custom,
			)
		);
		do_action( 'elementor/import-export-customization/export-kit', $process );
		$export       = $process->run();
		$this->dirs[] = dirname( $export['file_name'] );
		$this->assertTrue( $export['manifest'][ Manager::MANIFEST_KEY ]['components']['custom-fonts'] );
		$this->assertArrayHasKey( 'obk05 Real', $export['manifest']['custom-fonts'] );

		$zip = new \ZipArchive();
		$this->assertTrue( true === $zip->open( $export['file_name'] ) );
		$this->assertNotFalse( $zip->locateName( 'custom-fonts.json' ) );
		$zip->close();

		// Move the family away, as if the kit came from another site.
		$rows = get_post_meta( $source, Fonts::FILES, true );
		foreach ( $rows as $row ) {
			foreach ( array( 'woff2', 'woff' ) as $ext ) {
				if ( ! empty( $row[ $ext ]['id'] ) ) {
					wp_delete_attachment( $row[ $ext ]['id'], true );
				}
			}
		}
		wp_delete_post( $source, true );
		$this->assertSame( array(), $this->families( 'obk05 Real' ) );

		$import           = new $import_class(
			$export['file_name'],
			array(
				'include'       => array( 'settings' ),
				'customization' => $custom,
			)
		);
		$this->sessions[] = $import->get_session_id();
		do_action( 'elementor/import-export-customization/import-kit', $import );
		$import->run();

		$new = $this->families( 'obk05 Real' );
		$this->assertCount( 1, $new );
		$rows = get_post_meta( $new[0], Fonts::FILES, true );
		$this->assertCount( 2, $rows );
		$this->assertSame( $this->bytes( 'woff2' ), file_get_contents( get_attached_file( $rows[0]['woff2']['id'] ) ) );
		$this->assertSame( $this->bytes( 'woff' ), file_get_contents( get_attached_file( $rows[1]['woff']['id'] ) ) );
		$this->assertArrayHasKey( 'obk05 Real', ( new Fonts() )->catalog() );
		$attachments = array( $rows[0]['woff2']['id'], $rows[1]['woff']['id'] );

		$revert = new $revert_class();
		do_action( 'elementor/import-export-customization/revert-kit', $revert );
		$revert->run();
		$this->assertSame( array(), $this->families( 'obk05 Real' ) );
		foreach ( $attachments as $id ) {
			$this->assertNull( get_post( $id ) );
		}
		$this->assertArrayNotHasKey( 'obk05 Real', ( new Fonts() )->catalog() );
	}
}
