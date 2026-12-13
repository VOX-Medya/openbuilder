<?php
/**
 * Every module card on the Dashboard and Modules screens has an icon from the bundled sprite.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * An unknown icon name prints an empty square.
 */
class ModuleIconsTest extends TestCase {

	public function test_module_icons_exist_in_the_sprite() {
		$sprite = (string) file_get_contents( OPENBUILDER_PATH . 'assets/icons/mx-icons.svg' );
		$this->assertNotSame( '', $sprite );
		$modules = new \OpenBuilder\Modules();
		foreach ( $modules->definitions() as $slug => $definition ) {
			$this->assertNotEmpty( $definition['icon'], $slug . ' has no icon.' );
			$this->assertStringContainsString( 'id="ob-icon-' . $definition['icon'] . '"', $sprite, $slug . ' uses an icon that is not in the sprite.' );
		}
	}
}
