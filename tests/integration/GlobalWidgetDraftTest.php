<?php
/**
 * Draft and autosave saves of a page keep the settings of its global widget instances (a snapshot).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Global_Widget;
use PHPUnit\Framework\TestCase;

/**
 * Mirrors Pro's `is_draft_or_autosave_process` handling.
 */
class GlobalWidgetDraftTest extends TestCase {

	/**
	 * @var int
	 */
	private $template = 0;

	protected function setUp(): void {
		$this->template = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => 'OBGWD template',
				'post_author' => 1,
			)
		);
		update_post_meta( $this->template, '_elementor_template_type', 'widget' );
		update_post_meta( $this->template, '_elementor_edit_mode', 'builder' );
		update_post_meta( $this->template, '_elementor_template_widget_type', 'heading' );
		update_post_meta(
			$this->template,
			'_elementor_data',
			wp_slash( wp_json_encode( array( array( 'id' => 't1', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'Shared' ), 'elements' => array() ) ) ) )
		);
		wp_set_current_user( 1 );
	}

	protected function tearDown(): void {
		$this->ajax_call( null );
		wp_delete_post( $this->template, true );
		wp_set_current_user( 0 );
	}

	private function ajax_call( $status ) {
		$ajax = \Elementor\Plugin::$instance->common->get_component( 'ajax' );
		$requests = new ReflectionProperty( $ajax, 'requests' );
		$requests->setAccessible( true );
		$current = new ReflectionProperty( $ajax, 'current_action_id' );
		$current->setAccessible( true );
		$requests->setValue( $ajax, null === $status ? array() : array( 'a1' => array( 'action' => 'save_builder', 'data' => array( 'status' => $status ) ) ) );
		$current->setValue( $ajax, null === $status ? null : 'a1' );
	}

	private function instance() {
		return new Global_Widget(
			array(
				'id'                 => 'gd12345',
				'elType'             => 'widget',
				'widgetType'         => 'global',
				'originalWidgetType' => 'heading',
				'templateID'         => $this->template,
				'settings'           => array( 'title' => 'Page snapshot' ),
				'elements'           => array(),
			),
			array()
		);
	}

	public function test_a_normal_save_takes_the_template_settings() {
		$raw = $this->instance()->get_raw_data();

		$this->assertSame( 'Shared', $raw['settings']['title'] );
		$this->assertArrayNotHasKey( 'draft', $raw );
		$this->assertSame( 'global', $raw['widgetType'] );
	}

	public function test_draft_and_autosave_saves_keep_the_page_settings_and_mark_a_draft() {
		foreach ( array( 'draft', 'autosave' ) as $status ) {
			$this->ajax_call( $status );
			$raw = $this->instance()->get_raw_data();

			$this->assertSame( 'Page snapshot', $raw['settings']['title'], $status );
			$this->assertTrue( $raw['draft'], $status );
			$this->assertSame( 'global', $raw['widgetType'], $status );
		}
	}

	public function test_publish_and_private_saves_are_not_drafts() {
		foreach ( array( 'publish', 'private' ) as $status ) {
			$this->ajax_call( $status );
			$this->assertFalse( Global_Widget::is_draft_or_autosave_process(), $status );
		}
	}

	public function test_a_stored_draft_snapshot_is_read_back_with_its_settings_and_the_real_type() {
		$widget = new Global_Widget(
			array(
				'id'         => 'gd12346',
				'elType'     => 'widget',
				'widgetType' => 'global',
				'templateID' => $this->template,
				'draft'      => true,
				'settings'   => array( 'title' => 'Stored snapshot' ),
				'elements'   => array(),
			),
			array()
		);

		$raw = $widget->get_raw_data();

		$this->assertSame( 'Stored snapshot', $raw['settings']['title'] );
		$this->assertSame( 'heading', $raw['widgetType'] );
	}
}
