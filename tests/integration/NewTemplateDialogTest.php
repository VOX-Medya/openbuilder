<?php
/**
 * "Add new template" dialog and the template type tabs on the Theme Builder screen.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\ViewContext;
use OpenBuilder\Modules;
use PHPUnit\Framework\TestCase;

/**
 * New template dialog.
 */
class NewTemplateDialogTest extends TestCase {

	private function context() {
		return new ViewContext( new Modules(), 'openbuilder-theme-builder', array() );
	}

	private function choices_by_type() {
		$out = array();
		foreach ( $this->context()->new_template_choices() as $group => $data ) {
			foreach ( $data['items'] as $item ) {
				$out[ $item['type'] ] = $item + array( 'group' => $group );
			}
		}
		return $out;
	}

	public function test_every_library_type_elementor_registers_is_offered() {
		$choices = $this->choices_by_type();
		foreach ( \Elementor\Plugin::$instance->documents->get_document_types() as $type => $class ) {
			$props = $class::get_properties();
			if ( 'not-supported' === $type || ( empty( $props['show_in_library'] ) && 'floating-buttons' !== $type ) ) {
				$this->assertArrayNotHasKey( $type, $choices, $type );
				continue;
			}
			$this->assertArrayHasKey( $type, $choices, $type );
		}
	}

	public function test_theme_parts_loops_popups_and_floating_elements_are_grouped() {
		$choices = $this->choices_by_type();
		foreach ( array( 'header', 'footer', 'single-post', 'archive', 'error-404' ) as $type ) {
			$this->assertSame( 'site', $choices[ $type ]['group'], $type );
		}
		foreach ( array( 'loop-item', 'popup' ) as $type ) {
			$this->assertSame( 'dynamic', $choices[ $type ]['group'], $type );
		}
		if ( isset( $choices['floating-buttons'] ) ) {
			$this->assertSame( 'dynamic', $choices['floating-buttons']['group'] );
		}
		$this->assertSame( 'blocks', $choices['section']['group'] );
		$this->assertArrayNotHasKey( 'other', $this->context()->new_template_choices(), 'Every core type has a known group.' );
	}

	public function test_each_choice_has_a_nonced_elementor_create_url_for_its_type() {
		foreach ( $this->choices_by_type() as $type => $choice ) {
			$this->assertNotSame( '', $choice['title'], $type );
			$this->assertNotSame( '', $choice['description'], $type );
			$query = array();
			wp_parse_str( (string) wp_parse_url( $choice['url'], PHP_URL_QUERY ), $query );
			$this->assertSame( 'elementor_new_post', $query['action'], $type );
			$this->assertSame( $type, $query['template_type'], $type );
			$this->assertNotEmpty( $query['_wpnonce'], $type );
		}
	}

	public function test_loop_items_and_product_templates_get_tabs() {
		$ctx   = $this->context();
		$types = $ctx->document_types();
		$tabs  = $ctx->template_tabs();
		$this->assertArrayHasKey( 'loop-item', $types );
		foreach ( array_keys( $types ) as $type ) {
			$this->assertArrayHasKey( $type, $tabs, $type );
		}
		$this->assertSame( 'loop', $tabs['loop-item'][1] );
	}

	public function test_every_tab_and_choice_icon_is_in_the_sprite() {
		$sprite = file_get_contents( OPENBUILDER_PATH . 'assets/icons/admin-icons.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$icons  = array_column( $this->context()->template_tabs(), 1 );
		foreach ( $this->choices_by_type() as $choice ) {
			$icons[] = $choice['icon'];
		}
		foreach ( array_unique( $icons ) as $icon ) {
			$this->assertStringContainsString( 'id="ob-icon-' . $icon . '"', $sprite, $icon );
		}
	}
}
