<?php
/**
 * Admin icons and the switched-off MX Icons library.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Support\Icons;
use OpenBuilder\Widgets\Icons\Mx_Icon_Library;
use OpenBuilder\Widgets\Icons\Mx_Icons;
use PHPUnit\Framework\TestCase;

/**
 * Every module card has a Lucide icon, and MX Icons stays off unless it is switched on.
 */
class ModuleIconsTest extends TestCase {

	protected function tearDown(): void {
		remove_all_filters( 'openbuilder/mx_icons/enabled' );
		remove_filter( 'elementor/icons_manager/additional_tabs', array( Mx_Icon_Library::class, 'additional_tabs' ) );
		parent::tearDown();
	}

	public function test_module_icons_exist_in_the_lucide_sprite() {
		$sprite = (string) file_get_contents( OPENBUILDER_PATH . 'assets/icons/admin-icons.svg' );
		$this->assertStringContainsString( 'Lucide', $sprite );
		$modules = new \OpenBuilder\Modules();
		foreach ( $modules->definitions() as $slug => $definition ) {
			$this->assertNotEmpty( $definition['icon'], $slug . ' has no icon.' );
			$this->assertStringContainsString( 'id="ob-icon-' . $definition['icon'] . '"', $sprite, $slug . ' uses an icon that is not in the sprite.' );
		}
	}

	public function test_the_sprite_has_every_alias_and_nothing_from_mx_icons() {
		$sprite  = (string) file_get_contents( OPENBUILDER_PATH . 'assets/icons/admin-icons.svg' );
		$aliases = array();
		foreach ( file( OPENBUILDER_PATH . 'tools/admin-icons.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
			if ( '#' !== $line[0] ) {
				$aliases[] = strtok( $line, " \t" );
			}
		}
		$this->assertCount( 48, $aliases );
		$this->assertSame( 48, substr_count( $sprite, '<symbol ' ) );
		foreach ( $aliases as $alias ) {
			$this->assertStringContainsString( 'id="ob-icon-' . $alias . '"', $sprite );
		}
		$this->assertStringNotContainsStringIgnoringCase( 'mx-icons', $sprite );
	}

	public function test_icons_use_the_lucide_sprite() {
		$this->assertSame(
			'<svg class="ob-icon extra" width="18" height="18" aria-hidden="true" focusable="false"><use href="#ob-icon-check"></use></svg>',
			Icons::get( 'check', 'extra', 18 )
		);
		$this->assertStringNotContainsString( '"><script', Icons::get( 'x', '"><script>' ) );

		$printed = ( new ReflectionClass( Icons::class ) )->getProperty( 'sprite_printed' );
		$printed->setAccessible( true );
		$printed->setValue( null, false );
		ob_start();
		Icons::print_sprite();
		$html = ob_get_clean();
		$printed->setValue( null, false );
		$this->assertStringContainsString( 'id="ob-icon-logo"', $html );
		$this->assertStringContainsString( 'Lucide', $html );
	}

	public function test_mx_icons_registers_nothing_by_default() {
		( new Mx_Icons() )->register();

		$this->assertFalse( has_filter( 'elementor/icons_manager/additional_tabs', array( Mx_Icon_Library::class, 'additional_tabs' ) ) );
		$tabs = apply_filters( 'elementor/icons_manager/additional_tabs', array() );
		$this->assertSame( array(), preg_grep( '/^mx-icons-/', array_keys( (array) $tabs ) ) );
	}

	public function test_the_switch_brings_mx_icons_back_where_the_files_are() {
		if ( ! is_readable( OPENBUILDER_PATH . 'assets/mx-icons/libraries.php' ) ) {
			$this->markTestSkipped( 'The MX Icons files are not in this copy.' );
		}
		add_filter( 'openbuilder/mx_icons/enabled', '__return_true' );

		$this->assertTrue( Mx_Icons::enabled() );
		( new Mx_Icons() )->register();
		$this->assertNotFalse( has_filter( 'elementor/icons_manager/additional_tabs', array( Mx_Icon_Library::class, 'additional_tabs' ) ) );
	}

	public function test_a_saved_mx_icon_renders_without_errors_while_switched_off() {
		$warnings = array();
		set_error_handler(
			function ( $errno, $errstr ) use ( &$warnings ) {
				$warnings[] = $errstr;
				return true;
			}
		);
		ob_start();
		$result = \Elementor\Icons_Manager::render_icon(
			array(
				'library' => 'mx-icons-bold',
				'value'   => 'mx-icon-heart',
			),
			array( 'aria-hidden' => 'true' )
		);
		$html = ob_get_clean();
		restore_error_handler();

		$this->assertSame( array(), $warnings );
		$this->assertNotFalse( $result );
		$this->assertStringNotContainsString( '<svg', $html );
		$this->assertSame( 1, preg_match( '#^<i [^>]*class="mx-icon-heart"[^>]*></i>$#', trim( $html ) ), $html );
	}
}
