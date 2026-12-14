<?php
/**
 * Kit import rejects manifest keys that leave templates/ and ignores a malformed manifest.
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Kit\Import_Runner;
use OpenBuilder\ThemeBuilder\Kit\Module as KitModule;
use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;
use PHPUnit\Framework\TestCase;

/**
 * Import hardening.
 */
class KitImportHardeningTest extends TestCase {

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
		if ( ! class_exists( ThemeBuilder::class ) || ! did_action( 'elementor/init' ) || ! class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Module' ) ) {
			$this->markTestSkipped( 'Theme builder or the kit module is not running.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'The premium add-on is active.' );
		}
		wp_set_current_user( 1 );
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->sessions as $session ) {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_import_session_id' AND meta_value = %s", $session ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			foreach ( $ids as $id ) {
				wp_delete_post( (int) $id, true );
			}
		}
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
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

	private function kit_dir() {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-hard-' . wp_generate_uuid4();
		mkdir( $dir . '/templates', 0777, true );
		$this->dirs[] = $dir;
		return $dir;
	}

	private function template_json() {
		return wp_json_encode(
			array(
				'content'  => array(
					array(
						'id'       => 'a1b2c3d',
						'elType'   => 'container',
						'settings' => array(),
						'elements' => array(),
					),
				),
				'settings' => array(),
				'metadata' => array(),
			)
		);
	}

	public function test_manifest_ids_cannot_leave_the_templates_directory() {
		$dir     = $this->kit_dir();
		$session = 'obkit-trav-' . wp_generate_password( 6, false, false );
		$this->sessions[] = $session;
		// A readable, valid template outside templates/, and one inside.
		file_put_contents( $dir . '/site-settings.json', $this->template_json() );
		file_put_contents( $dir . '/templates/12.json', $this->template_json() );

		$entry = array(
			'doc_type' => 'header',
			'title'    => 'OB traversal',
		);
		$data  = array(
			'session_id'               => $session,
			'include'                  => array( 'templates' ),
			'manifest'                 => array(
				'templates' => array(
					'../site-settings' => $entry,
					'a/../../x'        => $entry,
					'12'               => $entry,
				),
			),
			'extracted_directory_path' => $dir . '/',
			'customization'            => null,
		);

		$result = ( new Import_Runner() )->import( $data, array() );

		$this->assertArrayHasKey( '../site-settings', $result['templates']['failed'] );
		$this->assertArrayHasKey( 'a/../../x', $result['templates']['failed'] );
		$this->assertStringNotContainsString( $dir, implode( ' ', $result['templates']['failed'] ), 'No filesystem path is echoed.' );
		$this->assertArrayNotHasKey( '../site-settings', $result['templates']['succeed'] );
		$this->assertArrayNotHasKey( 'a/../../x', $result['templates']['succeed'] );
		$this->assertArrayHasKey( '12', $result['templates']['succeed'], 'A normal numeric ID still imports: ' . wp_json_encode( $result['templates']['failed'] ) );
	}

	public function test_scalar_templates_in_the_manifest_are_ignored() {
		$dir = $this->kit_dir();
		foreach ( array( 'oops', 5, true ) as $value ) {
			$data = array(
				'session_id'               => 'obkit-scalar',
				'include'                  => array( 'templates' ),
				'manifest'                 => array( 'templates' => $value ),
				'extracted_directory_path' => $dir . '/',
				'customization'            => null,
			);
			$this->assertFalse( ( new Import_Runner() )->should_import( $data ) );
			$result = ( new Import_Runner() )->import( $data, array() );
			$this->assertSame( array(), $result['templates']['succeed'] );
			$this->assertSame( array(), $result['templates']['failed'] );
		}

		$module = new KitModule( false );
		$spy    = new class() {
			public $registered = 0;
			public $include    = array( 'content' );
			public function register( $runner, $priority = 0 ) {
				++$this->registered;
			}
			public function get_settings_include() {
				return $this->include;
			}
			public function get_manifest() {
				return array( 'templates' => 'oops' );
			}
		};
		// Other kit components share one more runner; count the theme template runner by itself.
		add_filter( 'openbuilder/kit/components', '__return_empty_array', 99 );
		\OpenBuilder\ThemeBuilder\Kit\Components\Registry::reset();
		$module->register_import_runner( $spy );
		remove_filter( 'openbuilder/kit/components', '__return_empty_array', 99 );
		\OpenBuilder\ThemeBuilder\Kit\Components\Registry::reset();
		$this->assertSame( 1, $spy->registered );
		$this->assertSame( array( 'content' ), $spy->include );
	}
}
