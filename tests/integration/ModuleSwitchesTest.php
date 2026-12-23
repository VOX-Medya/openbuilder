<?php
/**
 * Module switches, caches and clean-up fixed after the cross-review (F07, F13, F20, F21, F22).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Assets\Fonts;
use OpenBuilder\Widgets\Assets\Icons;
use OpenBuilder\Widgets\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Nothing here writes a setting: switches are simulated with a filter on the option.
 */
class ModuleSwitchesTest extends TestCase {

	/**
	 * Modules that the simulated site has switched off.
	 *
	 * @var string[]
	 */
	private $disabled = array();

	/**
	 * Posts and folders created by a test.
	 *
	 * @var array
	 */
	private $posts = array();
	private $dirs  = array();

	protected function setUp(): void {
		add_filter( 'pre_option_' . \OpenBuilder\Modules::OPTION, array( $this, 'disabled_modules' ) );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_option_' . \OpenBuilder\Modules::OPTION, array( $this, 'disabled_modules' ) );
		$this->disabled = array();
		Registry::reset();
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( $this->dirs as $dir ) {
			if ( is_dir( $dir ) ) {
				array_map( 'unlink', (array) glob( $dir . '/*' ) );
				rmdir( $dir );
			}
		}
		$this->posts = array();
		$this->dirs  = array();
		Fonts::flush();
		Icons::flush();
	}

	public function disabled_modules() {
		return $this->disabled;
	}

	private function families() {
		Registry::reset();
		return array_keys( Registry::families() );
	}

	public function test_widgets_switch_only_closes_widget_families() {
		$this->disabled = array( 'widgets' );
		$families       = $this->families();

		$expected = array( 'Forms', 'Popups', 'Assets', 'Effects', 'Roles', 'Cli', 'Tags' );
		if ( \OpenBuilder\Modules::has_custom_code() ) {
			$expected[] = 'CustomCode';
		}
		foreach ( $expected as $kept ) {
			$this->assertContains( $kept, $families, $kept . ' has its own switch and must stay on.' );
		}
		foreach ( array( 'Creative', 'Extras', 'Loop', 'Site', 'Woo', 'Atomic', 'Floating' ) as $closed ) {
			$this->assertNotContains( $closed, $families, $closed . ' is a widget family and must follow the switch.' );
		}
	}

	public function test_each_feature_follows_its_own_switch() {
		$this->disabled = array( 'effects' );
		$families       = $this->families();
		$this->assertNotContains( 'Effects', $families );
		if ( \OpenBuilder\Modules::has_custom_code() ) {
			$this->assertContains( 'CustomCode', $families, 'Custom Code is no longer tied to the effects family.' );
		}
		$this->assertContains( 'Creative', $families );

		$this->disabled = array( 'custom-code', 'forms' );
		$families       = $this->families();
		$this->assertNotContains( 'CustomCode', $families );
		$this->assertNotContains( 'Forms', $families );
		$this->assertContains( 'Effects', $families );
	}

	public function test_role_restrictions_cannot_be_switched_off_by_accident() {
		$this->disabled = array( 'widgets', 'effects', 'forms', 'popups', 'custom-code', 'custom-assets', 'dynamic-tags', 'template-library' );
		$this->assertContains( 'Roles', $this->families() );
	}

	public function test_effects_module_is_listed() {
		$modules = new \OpenBuilder\Modules();
		$this->assertArrayHasKey( 'effects', $modules->definitions() );
		$this->assertTrue( $modules->is_active( 'effects' ) );
	}

	public function test_premium_experiment_names_are_active() {
		foreach ( \OpenBuilder\Compat\Experiments::NAMES as $name ) {
			$this->assertTrue( \Elementor\Plugin::$instance->experiments->is_feature_active( $name ), $name );
		}
	}

	public function test_common_base_has_no_upgrade_teasers() {
		$widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( 'common-base' );
		if ( ! $widget ) {
			$this->markTestSkipped( 'This Elementor version has no common-base stack.' );
		}
		$controls = array_keys( $widget->get_controls() );
		foreach ( array( 'display_conditions_pro', 'motion_effects_promotion_divider', 'mouse_effects_pro', 'scrolling_effects_pro', 'sticky_pro' ) as $teaser ) {
			$this->assertNotContains( $teaser, $controls );
		}
	}

	public function test_font_catalog_is_read_once_per_request() {
		global $wpdb;
		$fonts = new Fonts();
		$first = $fonts->catalog( true );
		$this->assertIsArray( get_option( Fonts::FONTS ) );

		$before = $wpdb->num_queries;
		$this->assertSame( $first, $fonts->catalog() );
		$this->assertSame( $first, ( new Fonts() )->catalog() );
		$this->assertSame( $before, $wpdb->num_queries, 'A second read must not query the database.' );
	}

	public function test_icon_catalog_is_read_once_per_request() {
		global $wpdb;
		$icons = new Icons();
		$first = $icons->catalog( true );

		$before = $wpdb->num_queries;
		$this->assertSame( $first, $icons->catalog() );
		$this->assertSame( $before, $wpdb->num_queries );
	}

	public function test_deleting_an_icon_set_removes_its_folder_and_nothing_else() {
		$upload = wp_upload_dir();
		$base   = trailingslashit( $upload['basedir'] ) . 'elementor/custom-icons';
		wp_mkdir_p( $base );

		$inside  = $base . '/ob-test-' . wp_generate_password( 8, false );
		$outside = trailingslashit( $upload['basedir'] ) . 'ob-test-outside-' . wp_generate_password( 8, false );
		foreach ( array( $inside, $outside ) as $dir ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . '/style.css', '/* test */' );
			$this->dirs[] = $dir;
		}

		$set   = wp_insert_post( array( 'post_type' => 'elementor_icons', 'post_status' => 'publish', 'post_title' => 'OB test set' ) );
		$other = wp_insert_post( array( 'post_type' => 'elementor_icons', 'post_status' => 'publish', 'post_title' => 'OB test set outside' ) );
		$this->posts = array( $set, $other );
		update_post_meta( $set, '_elementor_icon_set_path', $inside . '/' );
		update_post_meta( $other, '_elementor_icon_set_path', $outside . '/' );

		wp_delete_post( $set, true );
		wp_delete_post( $other, true );

		$this->assertDirectoryDoesNotExist( $inside, 'The folder of the deleted set must be removed.' );
		$this->assertFileExists( $outside . '/style.css', 'A path outside the icon folder must never be touched.' );
	}
}
