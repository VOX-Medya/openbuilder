<?php
/**
 * The library list of the icon picker scrolls on its own.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * With many icon libraries the list is taller than the picker dialog.
 */
class IconPickerScrollTest extends TestCase {

	public function test_icon_picker_library_list_scrolls_on_its_own() {
		wp_register_style( 'elementor-editor', false, array(), '1' );
		\OpenBuilder\Widgets\Icons\Icon_Sets\Boot::picker_style();
		$inline = implode( '', (array) wp_styles()->get_data( 'elementor-editor', 'after' ) );
		$this->assertStringContainsString( '#elementor-icons-manager__sidebar{overflow-y:auto}', $inline );
	}
}
