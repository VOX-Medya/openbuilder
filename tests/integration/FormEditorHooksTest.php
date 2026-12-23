<?php
/**
 * Form editor preview hooks (package H03).
 *
 * The browser side (Pro's `content_template/item` and `content_template/field/{type}` filters applied to the
 * preview) was checked in the editor with Playwright; here the pieces PHP owns are pinned.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Compat\ProHooks;
use OpenBuilder\Widgets\Forms\Module;
use PHPUnit\Framework\TestCase;

/**
 * Editor script and the server-side field path the preview hooks sit on top of.
 */
class FormEditorHooksTest extends TestCase {

	public function test_editor_script_is_enqueued_for_the_elementor_editor_and_carries_both_extension_points() {
		wp_deregister_script( 'ob-forms-editor' );
		Module::instance()->enqueue_editor_script();
		$script = wp_scripts()->query( 'ob-forms-editor' );
		$this->assertNotFalse( $script );
		$this->assertContains( 'elementor-editor', $script->deps );

		$path = OPENBUILDER_PATH . 'assets/js/frontend/forms-editor.js';
		$this->assertFileExists( $path );
		$source = file_get_contents( $path );
		$this->assertStringContainsString( "'elementor_pro/forms/content_template/item'", $source );
		$this->assertStringContainsString( "'elementor_pro/forms/content_template/field/'", $source );
		$this->assertStringContainsString( 'frontend/element_ready/form.default', $source );

		$min = OPENBUILDER_PATH . 'assets/js/frontend/forms-editor.min.js';
		$this->assertFileExists( $min );
		$this->assertStringContainsString( 'content_template/field/', file_get_contents( $min ) );
		wp_deregister_script( 'ob-forms-editor' );
	}

	public function test_a_premium_style_field_still_renders_its_own_php_markup() {
		if ( ! ProHooks::is_active() ) {
			$this->markTestSkipped( 'The pro-hooks module is off.' );
		}
		if ( ! class_exists( 'Obfix_H03_Field', false ) ) {
			eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Declares the class at run time, as an add-on's file would.
				'class Obfix_H03_Field extends \ElementorPro\Modules\Forms\Fields\Field_Base {
					public function get_type() { return "obfix_h03"; }
					public function get_name() { return "OBFIX H03"; }
					public function render( $item, $item_index, $form ) { echo "<input class=\"obfix-h03\" value=\"" . esc_attr( $item["field_label"] ) . "\">"; }
				}'
			);
		}
		new Obfix_H03_Field();

		ob_start();
		ProHooks::fire( 'elementor_pro/forms/render_field/obfix_h03', array( 'field_label' => 'L' ), 0, null );
		$this->assertSame( '<input class="obfix-h03" value="L">', ob_get_clean() );
	}
}
