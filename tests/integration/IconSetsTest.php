<?php
/**
 * Bundled icon sets: Lucide, Tabler and Phosphor in Elementor's icon library.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Modules;
use OpenBuilder\Widgets\Icons\Icon_Sets\Boot;
use OpenBuilder\Widgets\Icons\Icon_Sets\Catalog;
use OpenBuilder\Widgets\Icons\Icon_Sets\Library;
use OpenBuilder\Widgets\Icons\Icon_Sets\Svg_Renderer;
use PHPUnit\Framework\TestCase;

/**
 * Module switches are simulated with filters on the two options, except in the
 * toggle test, which writes them and puts the old values back.
 */
class IconSetsTest extends TestCase {

	const LIBRARIES = array( 'ob-lucide', 'ob-tabler-outline', 'ob-tabler-filled', 'ob-phosphor-regular', 'ob-phosphor-fill' );

	/**
	 * Simulated openbuilder_disabled_modules.
	 *
	 * @var string[]
	 */
	private $disabled = array();

	/**
	 * Simulated openbuilder_enabled_modules.
	 *
	 * @var string[]
	 */
	private $enabled = array();

	/**
	 * Warnings and notices raised during a test.
	 *
	 * @var string[]
	 */
	private $warnings = array();

	/**
	 * Saved option values, restored in tearDown.
	 *
	 * @var array
	 */
	private $saved_options = array();

	protected function setUp(): void {
		add_filter( 'pre_option_' . Modules::OPTION, array( $this, 'disabled_modules' ) );
		add_filter( 'pre_option_' . Modules::ENABLED_OPTION, array( $this, 'enabled_modules' ) );
		Catalog::reset();
		Svg_Renderer::reset();
		$this->warnings = array();
		set_error_handler(
			function ( $errno, $errstr, $errfile, $errline ) {
				$this->warnings[] = $errstr . ' in ' . $errfile . ':' . $errline;
				return true;
			}
		);
	}

	protected function tearDown(): void {
		restore_error_handler();
		remove_filter( 'pre_option_' . Modules::OPTION, array( $this, 'disabled_modules' ) );
		remove_filter( 'pre_option_' . Modules::ENABLED_OPTION, array( $this, 'enabled_modules' ) );
		foreach ( $this->saved_options as $option => $value ) {
			if ( false === $value ) {
				delete_option( $option );
			} else {
				update_option( $option, $value, false );
			}
		}
		$this->saved_options = array();
		$this->disabled      = array();
		$this->enabled       = array();
		Catalog::reset();
		Svg_Renderer::reset();
	}

	public function disabled_modules() {
		return $this->disabled;
	}

	public function enabled_modules() {
		return $this->enabled;
	}

	/**
	 * Fails on any warning or notice collected so far.
	 */
	private function assertNoWarnings() {
		$this->assertSame( array(), $this->warnings );
	}

	/**
	 * Library names in the editor's picker settings.
	 *
	 * @return string[]
	 */
	private function picker_libraries() {
		$settings = apply_filters( 'elementor/editor/localize_settings', array( 'icons' => array( 'libraries' => \Elementor\Icons_Manager::get_icon_manager_tabs_config() ) ) );
		return array_values( array_intersect( self::LIBRARIES, wp_list_pluck( $settings['icons']['libraries'], 'name' ) ) );
	}

	/**
	 * Markup Elementor prints for a saved icon.
	 *
	 * @param string $library Library name.
	 * @param string $value   Saved value.
	 * @return string
	 */
	private function render( $library, $value ) {
		ob_start();
		\Elementor\Icons_Manager::render_icon(
			array(
				'library' => $library,
				'value'   => $value,
			),
			array( 'aria-hidden' => 'true' )
		);
		return trim( (string) ob_get_clean() );
	}

	public function test_modules_are_listed_with_their_defaults() {
		$modules     = new Modules();
		$definitions = $modules->definitions();
		$aliases     = array();
		foreach ( file( OPENBUILDER_PATH . 'tools/admin-icons.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
			if ( '#' !== $line[0] ) {
				$aliases[] = strtok( $line, " \t" );
			}
		}

		foreach ( array( 'icons-lucide', 'icons-tabler', 'icons-phosphor' ) as $slug ) {
			$this->assertArrayHasKey( $slug, $definitions );
			$this->assertSame( 'stable', $definitions[ $slug ]['status'] );
			$this->assertNotEmpty( $definitions[ $slug ]['title'] );
			$this->assertNotEmpty( $definitions[ $slug ]['description'] );
			$this->assertContains( $definitions[ $slug ]['icon'], $aliases, $slug . ' uses an icon alias the admin sprite does not have.' );
		}

		$this->assertTrue( $modules->is_active( 'icons-lucide' ) );
		$this->assertFalse( $modules->is_active( 'icons-tabler' ) );
		$this->assertFalse( $modules->is_active( 'icons-phosphor' ) );
		$this->assertSame( array( 'icons-tabler', 'icons-phosphor', 'pro-hooks' ), $modules->default_off() );

		// The old list keeps its meaning: other modules stay on unless listed there.
		$this->assertTrue( $modules->is_active( 'widgets' ) );
		$this->disabled = array( 'widgets', 'icons-tabler' );
		$this->assertFalse( $modules->is_active( 'widgets' ) );
		$this->assertSame( array( 'widgets', 'icons-tabler' ), $modules->disabled() );

		// Off-by-default modules follow only the new list.
		$this->enabled = array( 'icons-tabler', 'icons-phosphor' );
		$this->assertTrue( $modules->is_active( 'icons-tabler' ) );
		$this->assertTrue( $modules->is_active( 'icons-phosphor' ) );
		$this->disabled = array( 'icons-lucide' );
		$this->assertFalse( $modules->is_active( 'icons-lucide' ) );
		$this->assertNoWarnings();
	}

	public function test_toggling_a_module_writes_the_right_option() {
		remove_filter( 'pre_option_' . Modules::OPTION, array( $this, 'disabled_modules' ) );
		remove_filter( 'pre_option_' . Modules::ENABLED_OPTION, array( $this, 'enabled_modules' ) );
		foreach ( array( Modules::OPTION, Modules::ENABLED_OPTION ) as $option ) {
			$this->saved_options[ $option ] = get_option( $option );
		}
		update_option( Modules::OPTION, array( 'icons-tabler' ), false );
		delete_option( Modules::ENABLED_OPTION );

		$modules = new Modules();
		$this->assertFalse( $modules->is_active( 'icons-tabler' ) );
		$this->assertTrue( $modules->set_active( 'icons-tabler', true ) );
		$this->assertTrue( $modules->is_active( 'icons-tabler' ) );
		$this->assertSame( array( 'icons-tabler' ), get_option( Modules::ENABLED_OPTION ) );
		$this->assertSame( array(), get_option( Modules::OPTION ), 'Switching an off-by-default module clears it from the other list.' );

		$this->assertTrue( $modules->set_active( 'icons-tabler', false ) );
		$this->assertFalse( $modules->is_active( 'icons-tabler' ) );
		$this->assertSame( array(), get_option( Modules::ENABLED_OPTION ) );

		$this->assertTrue( $modules->set_active( 'icons-lucide', false ) );
		$this->assertFalse( $modules->is_active( 'icons-lucide' ) );
		$this->assertContains( 'icons-lucide', get_option( Modules::OPTION ) );
		$this->assertTrue( $modules->set_active( 'icons-lucide', true ) );
		$this->assertTrue( $modules->is_active( 'icons-lucide' ) );

		$this->assertFalse( $modules->set_active( 'icons-nope', true ) );

		// The Modules screen switches go through the REST route.
		$request = new WP_REST_Request( 'POST', '/openbuilder/v1/modules/icons-phosphor' );
		$request->set_url_params( array( 'slug' => 'icons-phosphor' ) );
		$request->set_param( 'active', true );
		$response = ( new \OpenBuilder\Admin\Rest( $modules ) )->toggle_module( $request );
		$this->assertSame(
			array(
				'slug'   => 'icons-phosphor',
				'active' => true,
			),
			$response
		);
		$request->set_param( 'active', false );
		$response = ( new \OpenBuilder\Admin\Rest( $modules ) )->toggle_module( $request );
		$this->assertFalse( $response['active'] );
		$this->assertNoWarnings();
	}

	public function test_the_new_option_is_removed_on_uninstall() {
		$this->assertStringContainsString( "'openbuilder_enabled_modules'", (string) file_get_contents( OPENBUILDER_PATH . 'uninstall.php' ) );
	}

	public function test_picker_offers_only_switched_on_sets() {
		$this->assertNotFalse( has_filter( 'elementor/icons_manager/additional_tabs', array( Library::class, 'additional_tabs' ) ) );
		$this->assertNotFalse( has_filter( 'elementor/editor/localize_settings', array( Library::class, 'editor_settings' ) ) );

		$this->assertSame( array( 'ob-lucide' ), $this->picker_libraries() );

		$this->enabled = array( 'icons-tabler' );
		$this->assertSame( array( 'ob-lucide', 'ob-tabler-outline', 'ob-tabler-filled' ), $this->picker_libraries() );

		$this->enabled  = array( 'icons-tabler', 'icons-phosphor' );
		$this->disabled = array( 'icons-lucide' );
		$this->assertSame( array( 'ob-tabler-outline', 'ob-tabler-filled', 'ob-phosphor-regular', 'ob-phosphor-fill' ), $this->picker_libraries() );

		$this->enabled = array();
		$this->assertSame( array(), $this->picker_libraries() );

		// Render support stays: every library is still a tab with a render callback.
		$tabs = \Elementor\Icons_Manager::get_icon_manager_tabs();
		foreach ( self::LIBRARIES as $library ) {
			$this->assertArrayHasKey( $library, $tabs );
			$this->assertSame( array( Svg_Renderer::class, 'render_icon' ), $tabs[ $library ]['render_callback'] );
			$this->assertArrayNotHasKey( 'url', $tabs[ $library ], 'No stylesheet may be registered for an icon set.' );
			$this->assertSame( 'obi-', $tabs[ $library ]['prefix'] );
			$this->assertSame( $library, $tabs[ $library ]['displayPrefix'] );
			$this->assertStringStartsWith( OPENBUILDER_URL . 'assets/icon-sets/', $tabs[ $library ]['fetchJson'] );
		}

		// The editor gets the hidden tabs to draw saved icons in the canvas.
		$config = Boot::renderer_config();
		$this->assertSame( self::LIBRARIES, array_keys( $config['libraries'] ) );
		$this->assertSame( self::LIBRARIES, array_keys( (array) $config['hidden'] ) );
		$this->assertArrayNotHasKey( 'fetchJson', ( (array) $config['hidden'] )['ob-lucide'] );

		$this->enabled  = array( 'icons-tabler', 'icons-phosphor' );
		$this->disabled = array();
		$this->assertSame( array(), (array) Boot::renderer_config()['hidden'] );
		$this->assertNoWarnings();
	}

	public function test_saved_icons_render_inline_whether_the_set_is_on_or_off() {
		$cases = array(
			array( 'ob-lucide', 'ob-lucide obi-heart', 'icons-lucide' ),
			array( 'ob-tabler-outline', 'ob-tabler-outline obi-heart', 'icons-tabler' ),
			array( 'ob-tabler-filled', 'ob-tabler-filled obi-heart', 'icons-tabler' ),
			array( 'ob-phosphor-regular', 'ob-phosphor-regular obi-heart', 'icons-phosphor' ),
			array( 'ob-phosphor-fill', 'ob-phosphor-fill obi-heart', 'icons-phosphor' ),
		);

		foreach ( array( true, false ) as $on ) {
			$this->enabled  = $on ? array( 'icons-tabler', 'icons-phosphor' ) : array();
			$this->disabled = $on ? array() : array( 'icons-lucide' );
			foreach ( $cases as $case ) {
				list( $library, $value, $module ) = $case;
				$this->assertSame( $on, ( new Modules() )->is_active( $module ) );

				$html = $this->render( $library, $value );
				$this->assertMatchesRegularExpression(
					'#^<i class="' . preg_quote( $library, '#' ) . ' obi-heart" aria-hidden="true"><svg class="ob-iconset-svg" xmlns="http://www\.w3\.org/2000/svg" viewBox="[0-9 ]+" width="1em" height="1em" aria-hidden="true" focusable="false"[^>]*>.+</svg></i>$#s',
					$html,
					$library . ( $on ? ' (on)' : ' (off)' )
				);
				$this->assertStringNotContainsString( '<script', $html );
			}
		}

		// Elementor's own attributes: classes are sanitised, unknown attributes dropped.
		$html = Svg_Renderer::render_icon(
			array(
				'library' => 'ob-lucide',
				'value'   => 'ob-lucide obi-star',
			),
			array(
				'class'       => array( 'extra', '"><x' ),
				'onclick'     => 'alert(1)',
				'data-test'   => '"x"',
				'aria-hidden' => 'true',
			)
		);
		$this->assertStringStartsWith( '<i class="ob-lucide obi-star extra x" aria-hidden="true" data-test="&quot;x&quot;"><svg ', $html );
		$this->assertStringNotContainsString( 'onclick', $html );
		$this->assertNoWarnings();
	}

	public function test_bad_values_are_rejected() {
		$bad = array(
			array( 'ob-lucide', 'ob-lucide obi-../heart' ),
			array( 'ob-lucide', 'ob-lucide obi-heart/../../wp-config' ),
			array( 'ob-lucide', '../../../wp-config.php' ),
			array( 'ob-lucide', 'ob-lucide obi-..' ),
			array( 'ob-lucide', 'ob-lucide obi-hea\\rt' ),
			array( 'ob-lucide', "ob-lucide obi-heart\0" ),
			array( 'ob-lucide', 'ob-lucide obi-Heart' ),
			array( 'ob-lucide', 'ob-lucide obi-no-such-icon-at-all' ),
			array( 'ob-lucide', 'ob-lucide heart' ),
			array( 'ob-lucide', 'obi-' ),
			array( 'ob-nope', 'ob-nope obi-heart' ),
			array( 'ob-../lucide', 'ob-lucide obi-heart' ),
			array( 'ob-tabler', 'ob-tabler obi-heart' ),
			array( 'ob-phosphor-bold', 'ob-phosphor-bold obi-heart' ),
			array( 'fa-solid', 'fa-solid obi-heart' ),
			array( 'ob-lucide', array( 'obi-heart' ) ),
			array( 'ob-lucide', '' ),
			array( '', 'ob-lucide obi-heart' ),
		);
		foreach ( $bad as $case ) {
			$this->assertSame(
				'',
				Svg_Renderer::render_icon(
					array(
						'library' => $case[0],
						'value'   => $case[1],
					)
				),
				wp_json_encode( $case )
			);
		}
		$this->assertSame( '', Svg_Renderer::render_icon( 'ob-lucide obi-heart' ) );
		$this->assertSame( '', Svg_Renderer::render_icon( null ) );
		$this->assertSame( '', Svg_Renderer::load_svg( 'lucide', '../lucide/heart' ) );
		$this->assertSame( '', Svg_Renderer::load_svg( 'lucide', 'heart.svg' ) );
		$this->assertSame( '', Svg_Renderer::load_svg( '../lucide', 'heart' ) );
		$this->assertSame( '', Svg_Renderer::load_svg( 'nope', 'heart' ) );
		$this->assertSame( '', Catalog::variant_of( 'ob-lucide/../x' ) );
		$this->assertSame( 'tabler-outline', Catalog::variant_of( 'ob-tabler-outline' ) );
		$this->assertNoWarnings();
	}

	public function test_the_front_end_loads_nothing_for_the_sets() {
		foreach ( array( array( array(), array( 'icons-tabler', 'icons-phosphor' ) ), array( array( 'icons-lucide' ), array() ) ) as $state ) {
			list( $this->disabled, $this->enabled ) = $state;
			\Elementor\Plugin::$instance->icons_manager->register_styles();
			foreach ( self::LIBRARIES as $library ) {
				$this->assertFalse( wp_style_is( 'elementor-icons-' . $library, 'registered' ), $library );
			}
			foreach ( array( wp_styles(), wp_scripts() ) as $dependencies ) {
				foreach ( $dependencies->registered as $handle => $item ) {
					$this->assertStringNotContainsString( 'assets/icon-sets', (string) $item->src, $handle );
					$this->assertStringNotContainsString( 'icon-sets-renderer', (string) $item->src, $handle );
				}
			}
			$this->assertFalse( wp_script_is( Boot::HANDLE, 'registered' ) );
		}
		$this->assertNoWarnings();
	}

	public function test_generated_files_match_the_manifests() {
		$expected = array(
			'lucide'   => array( 'lucide' ),
			'tabler'   => array( 'tabler-outline', 'tabler-filled' ),
			'phosphor' => array( 'phosphor-regular', 'phosphor-fill' ),
		);
		$stroke   = array( 'lucide', 'tabler-outline' );

		foreach ( $expected as $set => $variants ) {
			$dir      = OPENBUILDER_PATH . 'assets/icon-sets/' . $set . '/';
			$metadata = include $dir . 'libraries.php';
			$this->assertFileExists( $dir . 'LICENSE' );
			$this->assertSame( $set, $metadata['set'] );
			$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+$/', $metadata['version'] );
			$this->assertSame( $variants, array_keys( $metadata['variants'] ) );

			foreach ( $variants as $variant ) {
				$manifest = json_decode( (string) file_get_contents( $dir . 'manifests/' . $variant . '.json' ), true );
				$this->assertIsArray( $manifest['icons'] );
				$files = array_map(
					static function ( $file ) {
						return basename( $file, '.svg' );
					},
					glob( $dir . 'icons/' . $variant . '/*' )
				);
				sort( $files, SORT_STRING );
				$listed = $manifest['icons'];
				sort( $listed, SORT_STRING );
				$this->assertSame( $files, $listed, $variant . ': the manifest must list exactly the SVG files.' );
				$this->assertSame( count( $files ), $metadata['variants'][ $variant ]['count'] );
				$this->assertGreaterThan( 1000, count( $files ) );
				$this->assertContains( 'heart', $listed );

				foreach ( glob( $dir . 'icons/' . $variant . '/*.svg' ) as $file ) {
					$svg = (string) file_get_contents( $file );
					$this->assertSame( 1, preg_match( '#^<svg xmlns="http://www\.w3\.org/2000/svg" viewBox="[0-9 ]+"( fill="currentColor")?>.+</svg>\n$#s', $svg ), $file );
					$this->assertSame( 0, preg_match( '/\s(?:class|width|height|style|id|href|on[a-z]+)="|<!--|<script|<style/', substr( $svg, 0, strpos( $svg, '>' ) + 1 ) . preg_replace( '/<rect [^>]*>/', '', $svg ) ), $file );
					$this->assertSame( 0, preg_match( '/(?:fill|stroke)="(?!none"|currentColor")/', $svg ), $file . ' has a colour other than currentColor.' );
					if ( in_array( $variant, $stroke, true ) ) {
						// Elementor's colour controls set a CSS fill on the <svg>; the <g> keeps outlines unfilled.
						$this->assertStringStartsWith( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><g fill="none" stroke="currentColor"', $svg, $file );
					}
				}
			}
		}

		$phosphor = include OPENBUILDER_PATH . 'assets/icon-sets/phosphor/libraries.php';
		$this->assertSame( $phosphor['variants']['phosphor-regular']['count'], $phosphor['variants']['phosphor-fill']['count'] );
		$this->assertNoWarnings();
	}
}
