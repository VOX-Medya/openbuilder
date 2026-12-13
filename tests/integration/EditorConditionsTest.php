<?php
/**
 * Theme templates: conditions and preview item are edited inside the editor (F08).
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * The template settings carry the button that opens the conditions dialog and a preview picker that searches by name.
 */
class EditorConditionsTest extends TestCase {

	private function header_controls() {
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids || empty( $ids['templates']['header'] ) ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$document = \Elementor\Plugin::$instance->documents->get( $ids['templates']['header'] );
		$this->assertInstanceOf( \OpenBuilder\ThemeBuilder\Documents\Theme_Document::class, $document );
		return $document->get_controls();
	}

	// Outside the editor Elementor keeps only the type and place of a control, so the texts and the event
	// name are checked in the browser (the editor probe of the test tools), not here.
	public function test_template_settings_have_the_conditions_button() {
		$controls = $this->header_controls();
		$this->assertArrayHasKey( 'ob_conditions_section', $controls );
		$this->assertArrayHasKey( 'ob_conditions_button', $controls );
		$this->assertSame( 'button', $controls['ob_conditions_button']['type'] );
		$this->assertSame( 'ob_conditions_section', $controls['ob_conditions_button']['section'] );
	}

	public function test_preview_item_is_searched_by_name_when_the_query_control_exists() {
		$controls = $this->header_controls();
		$has      = (bool) \Elementor\Plugin::$instance->controls_manager->get_control( 'query' );
		$this->assertSame( $has ? 'query' : 'number', $controls['preview_id']['type'] );
		$this->assertSame( 'preview_settings', $controls['preview_id']['section'] );
	}

	public function test_preview_settings_have_the_apply_and_preview_button() {
		$controls = $this->header_controls();
		$this->assertArrayHasKey( 'apply_preview', $controls );
		$this->assertSame( 'button', $controls['apply_preview']['type'] );
		$this->assertSame( 'preview_settings', $controls['apply_preview']['section'] );
	}

	public function test_the_button_and_picker_save_nothing() {
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids || empty( $ids['templates']['header'] ) ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$settings = \Elementor\Plugin::$instance->documents->get( $ids['templates']['header'] )->get_settings();
		$this->assertArrayNotHasKey( 'ob_conditions_button', array_filter( $settings ) );
	}

	public function test_editor_files_exist() {
		foreach ( array( 'assets/js/conditions-picker.js', 'assets/js/editor/template-conditions.js', 'assets/js/editor/preview-settings.js', 'assets/css/editor-template-conditions.css' ) as $file ) {
			$this->assertFileExists( OPENBUILDER_PATH . $file );
		}
	}
}
