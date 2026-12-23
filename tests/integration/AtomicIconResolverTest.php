<?php
/**
 * Atomic custom icons resolve to safe inline SVG and nothing outside the icon pack folders is ever read.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Assets\Icon_Importer;
use OpenBuilder\Widgets\Atomic\Icons\Module as IconsModule;
use OpenBuilder\Widgets\Atomic\Icons\Pack_Directory;
use OpenBuilder\Widgets\Atomic\Icons\Resolver;
use OpenBuilder\Widgets\Atomic\Icons\Svg_Guard;
use PHPUnit\Framework\TestCase;

/**
 * Packs are written to uploads/elementor/custom-icons with the same file names Pro's pack uploads use, and removed
 * again after each test.
 */
class AtomicIconResolverTest extends TestCase {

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
	 * Files outside the icon root that the tests plant.
	 *
	 * @var string[]
	 */
	private $outside = array();

	/**
	 * Posts to remove.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function setUp(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! class_exists( '\Elementor\Icons_Manager' ) || ! class_exists( Resolver::class ) ) {
			$this->markTestSkipped( 'Elementor is not running.' );
		}
		add_filter( 'elementor/icons_manager/additional_tabs', array( $this, 'add_tabs' ) );
		Resolver::reset_memory();
	}

	protected function tearDown(): void {
		remove_filter( 'elementor/icons_manager/additional_tabs', array( $this, 'add_tabs' ) );
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
		foreach ( $this->outside as $path ) {
			if ( is_link( $path ) || is_file( $path ) ) {
				unlink( $path );
			} else {
				$this->remove_dir( $path );
			}
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->dirs = $this->tabs = $this->outside = $this->posts = array();
		Resolver::reset_memory();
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
		if ( is_link( $dir ) ) {
			unlink( $dir );
			return;
		}
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( scandir( $dir ) as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			is_dir( $dir . '/' . $entry ) && ! is_link( $dir . '/' . $entry ) ? $this->remove_dir( $dir . '/' . $entry ) : unlink( $dir . '/' . $entry );
		}
		rmdir( $dir );
	}

	/**
	 * Writes a pack and registers its tab.
	 *
	 * @param string $type  fontello, icomoon or fontastic.
	 * @param array  $files Relative path => contents.
	 * @param array  $tab   Extra tab values.
	 * @return string Library name.
	 */
	private function pack( $type, array $files, array $tab = array() ) {
		$name = 'obtest-' . $type . '-' . wp_generate_password( 6, false );
		$dir  = $this->root() . '/' . $name;
		foreach ( $files as $relative => $contents ) {
			wp_mkdir_p( dirname( $dir . '/' . $relative ) );
			file_put_contents( $dir . '/' . $relative, $contents );
		}
		$this->dirs[]        = $dir;
		$this->tabs[ $name ] = array_merge(
			array(
				'name'             => $name,
				'label'            => $name,
				'prefix'           => 'icon-',
				'displayPrefix'    => '',
				'custom_icon_type' => $type,
				'ver'              => '1.0.0',
			),
			$tab
		);
		Resolver::reset_memory();
		return $name;
	}

	private function fontello_config( $path = self::PATH ) {
		return wp_json_encode(
			array(
				'name'            => 'x',
				'css_prefix_text' => 'icon-',
				'glyphs'          => array(
					array(
						'css'  => 'box',
						'code' => 59392,
						'svg'  => array(
							'path'  => $path,
							'width' => 800,
						),
					),
				),
			)
		);
	}

	private function svg_font() {
		return '<?xml version="1.0" standalone="no"?><svg xmlns="http://www.w3.org/2000/svg"><defs><font horiz-adv-x="1000"><font-face units-per-em="1000" ascent="800" descent="-200"/>'
			. '<glyph glyph-name="tri" unicode="&#xe800;" d="M0 0L100 0L50 100Z" horiz-adv-x="600"/></font></defs></svg>';
	}

	private function icon( $library, $value ) {
		return array(
			'library' => $library,
			'value'   => $value,
		);
	}

	public function test_fontello_config_path_renders_as_pro_does() {
		$lib = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config() ) );
		$this->assertSame(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" fill="currentColor" width="100%" height="100%"><path d="' . self::PATH . '" fill="currentColor"></path></svg>',
			Resolver::resolve( $this->icon( $lib, 'icon-box' ) )
		);
	}

	public function test_fontello_svg_font_glyph_is_flipped_by_the_ascent() {
		$lib = $this->pack(
			'fontello',
			array(
				'config.json'       => wp_json_encode(
					array(
						'css_prefix_text' => 'icon-',
						'glyphs'          => array(
							array(
								'css'  => 'tri',
								'code' => 59392,
							),
						),
					)
				),
				'font/fontello.svg' => $this->svg_font(),
			)
		);
		$this->assertSame(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 1000" fill="currentColor" width="100%" height="100%"><g transform="translate(0,800) scale(1,-1)"><path d="M0 0L100 0L50 100Z" fill="currentColor"></path></g></svg>',
			Resolver::resolve( $this->icon( $lib, 'icon-tri' ) )
		);
	}

	public function test_icomoon_selection_renders_with_em_size_and_width() {
		$lib = $this->pack(
			'icomoon',
			array(
				'selection.json' => wp_json_encode(
					array(
						'icons'       => array(
							array(
								'icon'       => array(
									'paths' => array( 'M0 0L10 0L10 10Z', 'M20 20L30 20L30 30Z' ),
									'width' => 896,
								),
								'properties' => array(
									'name' => 'tri',
									'code' => 59648,
								),
							),
						),
						'preferences' => array( 'fontPref' => array( 'prefix' => 'icon-', 'metrics' => array( 'emSize' => 512 ) ) ),
					)
				),
			)
		);
		$this->assertSame(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 896 512" fill="currentColor" width="100%" height="100%"><path d="M0 0L10 0L10 10Z" fill="currentColor"></path><path d="M20 20L30 20L30 30Z" fill="currentColor"></path></svg>',
			Resolver::resolve( $this->icon( $lib, 'icon-tri' ) )
		);
	}

	public function test_icomoon_without_selection_paths_falls_back_to_the_svg_font() {
		$lib = $this->pack( 'icomoon', array( 'fonts/icomoon.svg' => $this->svg_font() ), array( 'custom_icon_type' => 'Icomoon' ) );
		$this->assertStringContainsString( 'scale(1,-1)', Resolver::resolve( $this->icon( $lib, 'icon-tri' ) ) );
	}

	public function test_pack_type_is_found_from_the_files_when_the_tab_has_none() {
		$lib = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config(), 'fonts/custom-name.svg' => $this->svg_font() ), array( 'custom_icon_type' => '' ) );
		$this->assertSame( 'fontello', Pack_Directory::detect_type( $this->tabs[ $lib ] ) );
		$this->assertNotSame( '', Resolver::resolve( $this->icon( $lib, 'icon-box' ) ) );
	}

	public function test_unknown_missing_and_font_awesome_libraries_give_nothing() {
		$lib = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config() ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( 'no-such-pack', 'icon-box' ) ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( 'fa-solid', 'fas fa-star' ) ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'icon-missing' ) ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, '' ) ) );
		$this->assertSame( '', Resolver::resolve( array( 'library' => array( 'x' ), 'value' => 'icon-box' ) ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, str_repeat( 'a', 300 ) ) ) );
		$this->assertFalse( Resolver::is_renderable_value( $lib, 'icon-missing' ) );
		$this->assertTrue( Resolver::is_renderable_value( $lib, 'icon-box' ) );
	}

	public function test_pack_names_that_leave_the_icon_folder_are_rejected() {
		$secret = dirname( $this->root() ) . '/obtest-secret-' . wp_generate_password( 6, false );
		wp_mkdir_p( $secret );
		file_put_contents( $secret . '/config.json', $this->fontello_config() );
		$this->outside[] = $secret;
		foreach ( array( '../' . basename( $secret ), '..', '.', '', 'a/../../' . basename( $secret ), $secret ) as $name ) {
			$this->tabs[ 'odd' . $name ] = array(
				'name'             => $name,
				'prefix'           => 'icon-',
				'custom_icon_type' => 'fontello',
			);
			Resolver::reset_memory();
			$this->assertSame( '', Pack_Directory::resolve( $this->tabs[ 'odd' . $name ] ), 'Name ' . $name );
			$this->assertSame( '', Resolver::resolve( $this->icon( 'odd' . $name, 'icon-box' ) ), 'Library ' . $name );
		}
	}

	public function test_fetch_json_urls_cannot_point_outside_the_icon_folder() {
		if ( ! \OpenBuilder\Compat\ProHooks::is_active() ) {
			$this->markTestSkipped( 'The pro-hooks module is inactive.' );
		}

		$upload = wp_upload_dir();
		$secret = $upload['basedir'] . '/obtest-outside-' . wp_generate_password( 6, false );
		wp_mkdir_p( $secret );
		file_put_contents( $secret . '/e_icons.js', '{"icons":["box"]}' );
		file_put_contents( $secret . '/config.json', $this->fontello_config() );
		$this->outside[] = $secret;
		$tab             = array(
			'name'             => 'obtest-fetch',
			'prefix'           => 'icon-',
			'custom_icon_type' => 'fontello',
		);
		foreach ( array( $upload['baseurl'] . '/' . basename( $secret ) . '/e_icons.js', $upload['baseurl'] . '/elementor/custom-icons/../' . basename( $secret ) . '/e_icons.js', $upload['baseurl'] . '/elementor/custom-icons/%2e%2e/' . basename( $secret ) . '/e_icons.js', 'https://example.com/elementor/custom-icons/x/e_icons.js' ) as $url ) {
			$tab['fetchJson'] = $url;
			$this->assertSame( '', Pack_Directory::resolve( $tab ), $url );
		}
		// The filter cannot widen the folder either.
		$widen = static function () use ( $secret ) {
			return $secret;
		};
		add_filter( 'elementor-pro/atomic-custom-icons/library-dir', $widen );
		unset( $tab['fetchJson'] );
		$this->assertSame( '', Pack_Directory::resolve( $tab ) );
		remove_filter( 'elementor-pro/atomic-custom-icons/library-dir', $widen );
	}

	public function test_a_fetch_json_inside_the_pack_lists_the_icons() {
		$lib = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config(), 'e_icons.js' => '{"icons":["box"]}' ) );
		$upload = wp_upload_dir();
		$this->tabs[ $lib ]['fetchJson'] = $upload['baseurl'] . '/elementor/custom-icons/' . $lib . '/e_icons.js';
		Resolver::reset_memory();
		$this->assertSame( array( 'box' => 'icon icon-box' ), Resolver::resolve_library_values( $lib )['values'] );
		$this->assertSame( array( 'icon icon-box' ), array_keys( Resolver::resolve_library( $lib ) ) );
		$this->assertSame( array(), Resolver::resolve_library_values( 'no-such-pack' )['values'] );
	}

	public function test_symlinks_inside_a_pack_cannot_read_files_outside_it() {
		$outside = dirname( $this->root() ) . '/obtest-link-' . wp_generate_password( 6, false ) . '.json';
		file_put_contents( $outside, $this->fontello_config() );
		$this->outside[] = $outside;
		$lib             = $this->pack( 'fontello', array( 'placeholder.txt' => 'x' ) );
		$dir             = $this->root() . '/' . $lib;
		symlink( $outside, $dir . '/config.json' );
		$this->assertSame( '', Pack_Directory::read_file( Pack_Directory::resolve( $this->tabs[ $lib ] ), 'config.json' ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'icon-box' ) ) );
		foreach ( array( '../config.json', '/etc/passwd', 'a\\b', "config.json\0" ) as $relative ) {
			$this->assertSame( '', Pack_Directory::read_file( Pack_Directory::resolve( $this->tabs[ $lib ] ), $relative ) );
		}
	}

	public function test_a_pack_folder_that_is_a_symlink_out_of_the_root_is_rejected() {
		$target = dirname( $this->root() ) . '/obtest-linkdir-' . wp_generate_password( 6, false );
		wp_mkdir_p( $target );
		file_put_contents( $target . '/config.json', $this->fontello_config() );
		$this->outside[] = $target;
		$name            = 'obtest-link-' . wp_generate_password( 6, false );
		symlink( $target, $this->root() . '/' . $name );
		$this->dirs[]        = $this->root() . '/' . $name;
		$this->tabs[ $name ] = array(
			'name'             => $name,
			'prefix'           => 'icon-',
			'custom_icon_type' => 'fontello',
		);
		$this->assertSame( '', Pack_Directory::resolve( $this->tabs[ $name ] ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( $name, 'icon-box' ) ) );
	}

	public function test_malformed_or_hostile_path_data_is_rejected() {
		foreach ( array( 'M0 0"/><script>alert(1)</script><path d="', 'M0 0 <b>', 'javascript:alert(1)', "M0 0\nonload=alert(1)", '', 'L 1 1', 'M0 0 url(http://example.com/x)' ) as $path ) {
			$lib = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config( $path ) ) );
			$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'icon-box' ) ), $path );
		}
		$lib = $this->pack(
			'icomoon',
			array( 'selection.json' => '{"icons":[{"icon":{"paths":["M0 0Z","<script>"]},"properties":{"name":"x"}}]}' )
		);
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'icon-x' ) ) );
		$bad_font = str_replace( 'M0 0L100 0L50 100Z', 'M0 0"><script>alert(1)</script>', $this->svg_font() );
		$lib      = $this->pack( 'fontello', array( 'config.json' => '{"glyphs":[{"css":"tri","code":59392}]}', 'font/fontello.svg' => $bad_font ), array( 'prefix' => '' ) );
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'tri' ) ) );
	}

	public function test_broken_xml_and_entities_in_an_svg_font_are_ignored() {
		$entity = '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]>' . $this->svg_font();
		foreach ( array( '<svg><font><glyph d="M0 0Z"', $entity ) as $font ) {
			$lib = $this->pack( 'fontello', array( 'config.json' => '{"glyphs":[{"css":"tri","code":59392}]}', 'font/fontello.svg' => $font ), array( 'prefix' => '' ) );
			$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'tri' ) ) );
		}
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'tri' ) ) );
	}

	public function test_svg_guard_keeps_plain_icons_and_rejects_everything_else() {
		$ns    = 'xmlns="http://www.w3.org/2000/svg"';
		$plain = '<svg ' . $ns . ' viewBox="0 0 10 10" fill="currentColor"><path d="M0 0L10 0Z"></path></svg>';
		$this->assertSame( $plain, Svg_Guard::clean( $plain ) );
		$hostile = array(
			'<svg ' . $ns . ' onload="alert(1)"><path d="M0 0Z"></path></svg>',
			'<svg ' . $ns . '><script>alert(1)</script></svg>',
			'<svg ' . $ns . '><foreignObject><div>x</div></foreignObject></svg>',
			'<svg ' . $ns . '><style>*{background:url(http://example.com/x)}</style></svg>',
			'<svg ' . $ns . '><image href="http://example.com/x.png"></image></svg>',
			'<svg ' . $ns . '><a href="javascript:alert(1)"><path d="M0 0Z"></path></a></svg>',
			'<svg ' . $ns . '><use href="http://example.com/x.svg#a"></use></svg>',
			'<svg ' . $ns . '><path d="M0 0Z" style="fill:url(http://example.com/x)"></path></svg>',
			'<svg ' . $ns . '><path d="M0 0Z" fill="url(http://example.com/x)"></path></svg>',
			'<svg ' . $ns . ' xmlns:x="http://example.com/x"><path d="M0 0Z"></path></svg>',
			'<svg ' . $ns . '><path d="M0 0Z">text</path></svg>',
			'<!DOCTYPE svg [<!ENTITY x "y">]><svg ' . $ns . '><path d="M0 0Z"></path></svg>',
			'<svg ' . $ns . '><path d="M0 0Z"></path>',
			'<div></div>',
			'',
		);
		foreach ( $hostile as $markup ) {
			// Elementor's sanitizer may strip the bad part and leave a plain icon; nothing unsafe may survive either way.
			$this->assertDoesNotMatchRegularExpression( '~\son\w+=|<script|foreignObject|<style|<image|<a[ >]|<use|javascript|example\.com|DOCTYPE|ENTITY|xmlns:|url\(|>text<~i', Svg_Guard::clean( $markup ), $markup );
		}
		foreach ( array( $hostile[3], $hostile[10], $hostile[12], $hostile[13], $hostile[14] ) as $markup ) {
			$this->assertSame( '', Svg_Guard::clean( $markup ), $markup );
		}
		$this->assertFalse( Svg_Guard::is_path( 'M0 0 ' . str_repeat( '1', Svg_Guard::MAX_PATH_LENGTH ) ) );
		$this->assertTrue( Svg_Guard::is_path( 'M1.5e-3,-2 C1 2 3 4 5 6z' ) );
	}

	public function test_a_changed_pack_never_serves_old_markup() {
		$lib = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config() ) );
		$old = Resolver::resolve( $this->icon( $lib, 'icon-box' ) );
		$this->assertStringContainsString( self::PATH, $old );
		file_put_contents( $this->root() . '/' . $lib . '/config.json', $this->fontello_config( 'M0 0L9 9Z' ) );
		// Same request, memory kept: the memoized signature is the one cost; a new request reads the new file.
		Resolver::reset_memory();
		$new = Resolver::resolve( $this->icon( $lib, 'icon-box' ) );
		$this->assertStringContainsString( 'M0 0L9 9Z', $new );
		$this->assertNotSame( $old, $new );
		// A new version of the tab changes the cache key too.
		$this->tabs[ $lib ]['ver'] = '2.0.0';
		Resolver::reset_memory();
		$this->assertStringContainsString( 'M0 0L9 9Z', Resolver::resolve( $this->icon( $lib, 'icon-box' ) ) );
		// Deleting the pack stops resolving at once.
		$this->remove_dir( $this->root() . '/' . $lib );
		Resolver::reset_memory();
		$this->assertSame( '', Resolver::resolve( $this->icon( $lib, 'icon-box' ) ) );
	}

	public function test_the_object_cache_is_keyed_by_the_pack_signature() {
		$lib = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config() ) );
		Resolver::resolve( $this->icon( $lib, 'icon-box' ) );
		$cached = wp_cache_get( md5( $lib . "\0icon-box\0" . $this->signature( $lib ) ), Resolver::CACHE_GROUP );
		$this->assertIsString( $cached );
		$this->assertStringContainsString( self::PATH, $cached );
	}

	private function signature( $lib ) {
		$method = new ReflectionMethod( Resolver::class, 'pack_signature' );
		$method->setAccessible( true );
		return $method->invoke( null, $this->tabs[ $lib ] );
	}

	public function test_the_atomic_icon_filter_answers_for_custom_libraries() {
		if ( ! IconsModule::available() ) {
			$this->markTestSkipped( 'Elementor atomic icon seam or Pro is active.' );
		}
		$lib   = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config() ) );
		$icon  = $this->icon( $lib, 'icon-box' );
		$found = apply_filters( 'elementor/atomic-widgets/icon/svg-html', '', $icon );
		$this->assertStringContainsString( self::PATH, $found );
		$this->assertSame( '', apply_filters( 'elementor/atomic-widgets/icon/svg-html', '', $this->icon( 'unknown', 'x' ) ) );
		// Earlier answers win.
		$this->assertSame( '<svg></svg>', apply_filters( 'elementor/atomic-widgets/icon/svg-html', '<svg></svg>', $icon ) );
	}

	public function test_elementor_renders_the_icon_through_its_transformer() {
		$transformer = '\Elementor\Modules\AtomicWidgets\PropsResolver\Transformers\Icon_Transformer';
		if ( ! IconsModule::available() || ! class_exists( $transformer ) || ! method_exists( $transformer, 'transform' ) ) {
			$this->markTestSkipped( 'Elementor atomic icon transformer is not available.' );
		}
		$lib    = $this->pack( 'fontello', array( 'config.json' => $this->fontello_config() ) );
		$result = ( new $transformer() )->transform( $this->icon( $lib, 'icon-box' ), \Elementor\Modules\AtomicWidgets\PropsResolver\Props_Resolver_Context::make() );
		$this->assertStringContainsString( self::PATH, $result['html'] );
		$this->assertStringContainsString( 'viewBox="0 0 800 1000"', $result['html'] );
		$missing = ( new $transformer() )->transform( $this->icon( $lib, 'icon-nope' ), \Elementor\Modules\AtomicWidgets\PropsResolver\Props_Resolver_Context::make() );
		$this->assertNotSame( '', $missing['html'], 'A missing icon falls back to Elementor\'s default icon.' );
		$this->assertStringNotContainsString( self::PATH, $missing['html'] );
	}

	/**
	 * Builds an icon archive in memory and runs the importer on it.
	 *
	 * @param array $files Path => contents.
	 * @return array|WP_Error|null Config, or null when the importer aborted.
	 */
	private function import( array $files ) {
		$zip_path = wp_tempnam( 'obtest.zip' );
		$zip      = new ZipArchive();
		$zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		foreach ( $files as $path => $contents ) {
			$zip->addFromString( $path, $contents );
		}
		$zip->close();
		$post_id       = wp_insert_post(
			array(
				'post_type'   => 'elementor_icons',
				'post_status' => 'draft',
				'post_title'  => 'obtest',
			)
		);
		$this->posts[] = $post_id;
		$method        = new ReflectionMethod( Icon_Importer::class, 'read' );
		$method->setAccessible( true );
		$zip = new ZipArchive();
		$zip->open( $zip_path );
		try {
			$config = $method->invoke( new Icon_Importer(), $zip, $post_id );
		} catch ( RuntimeException $error ) {
			$config = null;
		}
		$zip->close();
		unlink( $zip_path );
		if ( is_array( $config ) ) {
			$this->dirs[] = $this->root() . '/' . $config['name'];
		}
		return $config;
	}

	public function test_an_imported_fontello_pack_resolves_to_svg() {
		$config = $this->import(
			array(
				'pack/config.json'       => $this->fontello_config(),
				'pack/font/fontello.svg' => $this->svg_font(),
			)
		);
		$this->assertIsArray( $config );
		$this->assertFileExists( $this->root() . '/' . $config['name'] . '/config.json' );
		$this->tabs[ $config['name'] ] = $config;
		Resolver::reset_memory();
		$this->assertStringContainsString( self::PATH, Resolver::resolve( $this->icon( $config['name'], 'icon-box' ) ) );
		$this->assertStringContainsString( 'viewBox="0 0 800 1000"', Resolver::resolve( $this->icon( $config['name'], 'icon-box' ) ) );
		// The rebuilt font keeps its glyphs, which Elementor's SVG sanitizer would drop.
		$font = (string) file_get_contents( $this->root() . '/' . $config['name'] . '/fonts/fontello.svg' );
		$this->assertStringContainsString( '<glyph', $font );
		$stored = json_decode( (string) file_get_contents( $this->root() . '/' . $config['name'] . '/config.json' ), true );
		$this->assertSame( array( 'css_prefix_text', 'glyphs', 'name' ), array_keys( $stored ), 'Only validated values are kept.' );
	}

	public function test_an_imported_icomoon_pack_resolves_to_svg() {
		$selection = wp_json_encode(
			array(
				'metadata'    => array( 'name' => 'Obtest' ),
				'icons'       => array(
					array(
						'icon'       => array(
							'paths' => array( 'M1 1L5 1L5 5Z' ),
							'tags'  => array( 'evil<script>' ),
						),
						'properties' => array(
							'name' => 'tri',
							'code' => 59648,
						),
					),
				),
				'preferences' => array( 'fontPref' => array( 'prefix' => 'icon-' ) ),
			)
		);
		$config    = $this->import(
			array(
				'selection.json'   => $selection,
				'fonts/icomoon.svg' => $this->svg_font(),
			)
		);
		$this->assertIsArray( $config );
		$this->assertStringNotContainsString( 'evil', (string) file_get_contents( $this->root() . '/' . $config['name'] . '/selection.json' ) );
		$this->tabs[ $config['name'] ] = $config;
		Resolver::reset_memory();
		$this->assertStringContainsString( 'M1 1L5 1L5 5Z', Resolver::resolve( $this->icon( $config['name'], 'icon-tri' ) ) );
	}

	public function test_an_imported_fontastic_pack_resolves_through_its_svg_font() {
		$css    = '[class^="icon-"]:before{font-family:"obfast";} .icon-tri:before{content:"\\e800";}';
		$config = $this->import(
			array(
				'icons-reference.html' => '<html></html>',
				'styles.css'           => $css,
				'fonts/obfast.svg'     => $this->svg_font(),
			)
		);
		$this->assertIsArray( $config );
		$this->assertSame( 'Fontastic', $config['custom_icon_type'] );
		$this->tabs[ $config['name'] ] = $config;
		Resolver::reset_memory();
		$this->assertStringContainsString( 'M0 0L100 0L50 100Z', Resolver::resolve( $this->icon( $config['name'], 'icon-tri' ) ) );
	}

	public function test_an_archive_with_malformed_path_data_still_imports_but_that_geometry_is_dropped() {
		$config = $this->import( array( 'config.json' => $this->fontello_config( 'M0 0"><script>alert(1)</script>' ), 'font/fontello.svg' => $this->svg_font() ) );
		$this->assertIsArray( $config, 'The classic icon font keeps working.' );
		$this->assertStringNotContainsString( 'script', (string) file_get_contents( $this->root() . '/' . $config['name'] . '/config.json' ) );
		$this->assertStringNotContainsString( 'script', (string) file_get_contents( $this->root() . '/' . $config['name'] . '/fonts/fontello.svg' ) );
		$this->tabs[ $config['name'] ] = $config;
		Resolver::reset_memory();
		// The config path is gone; what is left is the font glyph with the same code, as Pro resolves it.
		$this->assertStringNotContainsString( 'script', Resolver::resolve( $this->icon( $config['name'], 'icon-box' ) ) );

		$bad_font = str_replace( 'M0 0L100 0L50 100Z', 'M0 0 &amp;x', $this->svg_font() );
		$config   = $this->import( array( 'config.json' => $this->fontello_config(), 'font/fontello.svg' => $bad_font ) );
		$this->assertIsArray( $config );
		$this->assertStringNotContainsString( '&x', (string) file_get_contents( $this->root() . '/' . $config['name'] . '/fonts/fontello.svg' ) );
		$this->assertNull( $this->import( array( 'config.json' => $this->fontello_config(), 'font/fontello.svg' => '<svg><font><glyph d="M0 0Z"' ) ), 'Malformed XML still aborts.' );
	}

	public function test_an_archive_with_an_entity_declaration_is_not_imported() {
		$before = glob( $this->root() . '/*' );
		$entity = '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg"><defs><font><glyph d="M0 0Z"/></font></defs></svg>';
		$this->assertNull( $this->import( array( 'config.json' => $this->fontello_config(), 'font/fontello.svg' => $entity ) ) );
		$this->assertNull( $this->import( array( 'config.json' => '{"glyphs":[{"css":"a b","code":59392}]}', 'font/fontello.svg' => $this->svg_font() ) ) );
		$this->assertSame( $before, glob( $this->root() . '/*' ), 'A rejected archive leaves no folder behind.' );
	}

	public function test_icons_with_many_paths_resolve() {
		$paths = array();
		for ( $i = 0; $i < 200; $i++ ) {
			$paths[] = 'M' . $i . ' 0L' . $i . ' 1L' . ( $i + 1 ) . ' 1Z';
		}
		$config = $this->import(
			array(
				'selection.json'    => wp_json_encode(
					array(
						'icons'       => array(
							array(
								'icon'       => array( 'paths' => $paths ),
								'properties' => array(
									'name' => 'many',
									'code' => 59648,
								),
							),
						),
						'preferences' => array( 'fontPref' => array( 'prefix' => 'ic-' ) ),
					)
				),
				'fonts/icomoon.svg' => $this->svg_font(),
			)
		);
		$this->assertIsArray( $config );
		$this->tabs[ $config['name'] ] = $config;
		Resolver::reset_memory();
		$this->assertSame( 200, substr_count( Resolver::resolve( $this->icon( $config['name'], 'ic ic-many' ) ), '<path ' ) );
	}

	public function test_packs_with_non_ascii_names_resolve() {
		$config = $this->import(
			array(
				'config.json'       => wp_json_encode(
					array(
						'name'            => '日本語',
						'css_prefix_text' => 'icon-',
						'glyphs'          => array(
							array(
								'css'  => 'box',
								'code' => 59392,
								'svg'  => array( 'path' => self::PATH, 'width' => 800 ),
							),
						),
					)
				),
				'font/fontello.svg' => $this->svg_font(),
			)
		);
		$this->assertIsArray( $config );
		$this->assertNotSame( 1, preg_match( '/^[\x00-\x7f]+$/', $config['name'] ), 'The folder name keeps its letters.' );
		$this->tabs[ $config['name'] ] = $config;
		Resolver::reset_memory();
		$this->assertStringContainsString( self::PATH, Resolver::resolve( $this->icon( $config['name'], 'icon icon-box' ) ) );
	}

	public function test_elementors_svg_sanitizer_drops_font_glyphs_which_is_why_the_font_is_rebuilt() {
		if ( ! class_exists( '\Elementor\Core\Utils\Svg\Svg_Sanitizer' ) ) {
			$this->markTestSkipped( 'No sanitizer.' );
		}
		$sanitized = ( new \Elementor\Core\Utils\Svg\Svg_Sanitizer() )->sanitize( $this->svg_font() );
		$this->assertStringNotContainsString( '<glyph', (string) $sanitized );
	}
}
