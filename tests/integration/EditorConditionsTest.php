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

	// The Publish menu entry and the first-publish prompt read this: where the template prints and how many conditions it has.
	public function test_editor_config_carries_location_and_condition_count() {
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids || empty( $ids['templates']['header'] ) ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$id     = (int) $ids['templates']['header'];
		$config = apply_filters( 'elementor/document/config', array(), $id );
		$this->assertArrayHasKey( 'ob_theme_builder', $config );
		$this->assertSame( 'header', $config['ob_theme_builder']['location'] );
		$this->assertSame( count( array_filter( (array) get_post_meta( $id, '_elementor_conditions', true ) ) ), $config['ob_theme_builder']['conditions'] );
	}

	public function test_editor_config_is_absent_for_an_ordinary_page() {
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids || empty( $ids['page1'] ) ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$config = apply_filters( 'elementor/document/config', array(), (int) $ids['page1'] );
		$this->assertArrayNotHasKey( 'ob_theme_builder', $config );
	}

	public function test_script_wires_the_publish_menu_and_the_save_hook() {
		$script = file_get_contents( OPENBUILDER_PATH . 'assets/js/editor/template-conditions.js' );
		$this->assertStringContainsString( 'documentOptionsMenu', $script );
		$this->assertStringContainsString( "'document/save/default'", $script );
		$this->assertStringContainsString( 'ob_theme_builder', $script );
		$this->assertStringContainsString( 'args.force', $script );
	}
}
