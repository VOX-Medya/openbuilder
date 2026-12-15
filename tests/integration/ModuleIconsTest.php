<?php
/**
 * Admin icons.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Support\Icons;
use PHPUnit\Framework\TestCase;

/**
 * Every module card has a Lucide icon from the admin sprite.
 */
class ModuleIconsTest extends TestCase {

	public function test_module_icons_exist_in_the_lucide_sprite() {
		$sprite = (string) file_get_contents( OPENBUILDER_PATH . 'assets/icons/admin-icons.svg' );
		$this->assertStringContainsString( 'Lucide', $sprite );
		$modules = new \OpenBuilder\Modules();
		foreach ( $modules->definitions() as $slug => $definition ) {
			$this->assertNotEmpty( $definition['icon'], $slug . ' has no icon.' );
			$this->assertStringContainsString( 'id="ob-icon-' . $definition['icon'] . '"', $sprite, $slug . ' uses an icon that is not in the sprite.' );
		}
	}

	public function test_the_sprite_has_every_alias() {
		$sprite  = (string) file_get_contents( OPENBUILDER_PATH . 'assets/icons/admin-icons.svg' );
		$aliases = array();
		foreach ( file( OPENBUILDER_PATH . 'tools/admin-icons.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
			if ( '#' !== $line[0] ) {
				$aliases[] = strtok( $line, " \t" );
			}
		}
		$this->assertCount( 59, $aliases );
		$this->assertSame( 59, substr_count( $sprite, '<symbol ' ) );
		foreach ( $aliases as $alias ) {
			$this->assertStringContainsString( 'id="ob-icon-' . $alias . '"', $sprite );
		}
		$this->assertStringContainsString( 'Lucide', $sprite );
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
}
