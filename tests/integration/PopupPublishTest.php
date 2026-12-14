<?php
/**
 * Popup publish dialog (Conditions, Triggers, Advanced Rules): what the editor sends and what is stored.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Popups\Document;
use OpenBuilder\Widgets\Popups\Editor_Settings;
use PHPUnit\Framework\TestCase;

/**
 * The dialog writes `ob_conditions`, `ob_triggers__*` and `ob_timing__*` into the document settings and the
 * editor's save splits them into `_elementor_conditions` and `_elementor_popup_display_settings`.
 */
class PopupPublishTest extends TestCase {

	/**
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * @var callable|null
	 */
	private $ajax_filter = null;

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->posts = array();
		if ( $this->ajax_filter ) {
			remove_filter( 'wp_doing_ajax', $this->ajax_filter );
			$this->ajax_filter = null;
		}
		unset( $_POST['action'] );
		wp_set_current_user( 0 );
	}

	private function popup() {
		wp_set_current_user( 1 );
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'draft',
				'post_title'  => 'OBPOPUPPUBLISH',
				'post_author' => 1,
			)
		);
		update_post_meta( $id, '_elementor_template_type', 'popup' );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		$this->posts[] = $id;

		$document = \Elementor\Plugin::$instance->documents->get( $id, false );
		$this->assertInstanceOf( Document::class, $document );
		return $document;
	}

	private function as_editor_save() {
		$_POST['action']   = 'elementor_ajax';
		$this->ajax_filter = '__return_true';
		add_filter( 'wp_doing_ajax', $this->ajax_filter );
	}

	// The three groups of the dialog arrive as page settings: one save writes both metas.
	public function test_the_editor_save_stores_conditions_triggers_and_timing_together() {
		$document = $this->popup();
		$id       = $document->get_main_id();
		$this->as_editor_save();

		$rest = Editor_Settings::split_on_save(
			$document,
			array(
				'post_title'                 => 'Kept',
				'ob_conditions'              => array(
					array(
						'type'      => 'include',
						'condition' => 'singular/page',
						'sub_id'    => '12',
					),
					array(
						'type'      => 'exclude',
						'condition' => 'singular/front_page',
						'sub_id'    => '',
					),
				),
				'ob_triggers__page_load'       => 'yes',
				'ob_triggers__page_load_delay' => 2,
				'ob_timing__times'             => 'yes',
				'ob_timing__times_times'       => 1,
			)
		);

		$this->assertSame( array( 'post_title' => 'Kept' ), $rest, 'No panel value is left in the page settings.' );
		$this->assertSame( array( 'include/singular/page/12', 'exclude/singular/front_page' ), get_post_meta( $id, '_elementor_conditions', true ) );

		$display = get_post_meta( $id, '_elementor_popup_display_settings', true );
		$this->assertSame( 'yes', $display['triggers']['page_load'] );
		$this->assertEquals( 2, $display['triggers']['page_load_delay'] );
		$this->assertSame( 'yes', $display['timing']['times'] );
		$this->assertEquals( 1, $display['timing']['times_times'] );
	}

	// Saving again with the values the panels hold (nothing changed) keeps everything: the dialog and the panels agree.
	public function test_the_stored_values_round_trip_through_the_panels() {
		$document = $this->popup();
		$id       = $document->get_main_id();
		$this->as_editor_save();

		$document->save_display_settings_data(
			array(
				'triggers' => array(
					'page_load'       => 'yes',
					'page_load_delay' => 5,
				),
				'timing'   => array( 'sessions' => 'yes' ),
			)
		);
		update_post_meta( $id, '_elementor_conditions', array( 'include/singular/post/7' ) );

		$values = Editor_Settings::stored_values( $id );
		$this->assertSame( 'yes', $values['ob_triggers__page_load'] );
		$this->assertEquals( 5, $values['ob_triggers__page_load_delay'] );
		$this->assertSame( 'yes', $values['ob_timing__sessions'] );
		$this->assertSame( 'include', $values['ob_conditions'][0]['type'] );
		$this->assertSame( 'singular/post', $values['ob_conditions'][0]['condition'] );
		$this->assertSame( '7', $values['ob_conditions'][0]['sub_id'] );

		Editor_Settings::split_on_save( $document, $values );

		$this->assertSame( array( 'include/singular/post/7' ), get_post_meta( $id, '_elementor_conditions', true ) );
		$display = get_post_meta( $id, '_elementor_popup_display_settings', true );
		$this->assertSame( 'yes', $display['triggers']['page_load'] );
		$this->assertEquals( 5, $display['triggers']['page_load_delay'] );
		$this->assertSame( 'yes', $display['timing']['sessions'] );
	}

	// Without the editor's save request nothing is written (the autosave of the page settings is no save of the dialog).
	public function test_a_request_outside_the_editor_save_writes_nothing() {
		$document = $this->popup();
		$id       = $document->get_main_id();

		$rest = Editor_Settings::split_on_save( $document, array( 'ob_triggers__page_load' => 'yes' ) );

		$this->assertSame( array(), $rest );
		$this->assertSame( '', get_post_meta( $id, '_elementor_popup_display_settings', true ) );
	}

	// The tabs build their controls from this: the two rule sets, each in one section, plus the location for E01.
	// (The editor config itself needs the page settings manager, which only the editor request has.)
	public function test_the_rule_sets_are_handed_to_the_editor_in_one_section_each() {
		$document = $this->popup();
		$display  = $document->get_display_settings();
		$method   = new ReflectionMethod( Document::class, 'in_section' );
		$method->setAccessible( true );

		foreach ( array( 'triggers', 'timing' ) as $group ) {
			$controls = $method->invoke( null, $display[ $group ]->get_controls(), $group );
			$this->assertSame( $group, array_key_first( $controls ) );
			$this->assertSame( 'section', $controls[ $group ]['type'] );
			foreach ( $controls as $name => $control ) {
				if ( $name !== $group ) {
					$this->assertSame( $group, $control['section'], $name );
				}
			}
		}
		$this->assertArrayHasKey( 'page_load', $display['triggers']->get_controls() );
		$this->assertArrayHasKey( 'times_times', $display['timing']->get_controls() );

		$full = apply_filters( 'elementor/document/config', array(), $document->get_main_id() );
		$this->assertSame( 'popup', $full['ob_theme_builder']['location'] );
	}

	// The runtime is unchanged: triggers reach the page only for a popup that its conditions put there.
	public function test_triggers_reach_the_front_end_only_with_matching_conditions() {
		$document = $this->popup();
		$id       = $document->get_main_id();
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'publish',
			)
		);
		$document->save_display_settings_data(
			array(
				'triggers' => array(
					'page_load'       => 'yes',
					'page_load_delay' => 3,
				),
				'timing'   => array(),
			)
		);

		$manager = \OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager();

		$manager->save_conditions( $id, array() );
		$document = \Elementor\Plugin::$instance->documents->get( $id, false );
		$this->assertArrayNotHasKey( 'triggers', $document->get_frontend_settings() );

		$manager->save_conditions( $id, array( 'include/general' ) );
		$document = \Elementor\Plugin::$instance->documents->get( $id, false );
		$settings = $document->get_frontend_settings();
		$this->assertArrayHasKey( 'triggers', $settings );
		$this->assertSame( 'yes', $settings['triggers']['page_load'] );
	}

	public function test_the_dialog_script_is_queued_after_the_conditions_script() {
		wp_set_current_user( 1 );
		wp_enqueue_script( 'openbuilder-template-conditions', 'about:blank', array(), '1', true );
		( new \OpenBuilder\Widgets\Popups\Module() )->enqueue_publish_dialog();

		$this->assertTrue( wp_script_is( 'openbuilder-popup-publish', 'enqueued' ) );
		$this->assertContains( 'openbuilder-template-conditions', wp_scripts()->registered['openbuilder-popup-publish']->deps );
		wp_dequeue_script( 'openbuilder-popup-publish' );
		wp_dequeue_script( 'openbuilder-template-conditions' );
	}

	public function test_a_visitor_gets_no_dialog_script() {
		wp_set_current_user( 0 );
		wp_enqueue_script( 'openbuilder-template-conditions', 'about:blank', array(), '1', true );
		wp_dequeue_script( 'openbuilder-popup-publish' );
		( new \OpenBuilder\Widgets\Popups\Module() )->enqueue_publish_dialog();

		$this->assertFalse( wp_script_is( 'openbuilder-popup-publish', 'enqueued' ) );
		wp_dequeue_script( 'openbuilder-template-conditions' );
	}

	public function test_dialog_files_exist_with_minified_siblings() {
		foreach ( array( 'assets/js/editor/popup-publish', 'assets/js/editor/template-conditions' ) as $base ) {
			$this->assertFileExists( OPENBUILDER_PATH . $base . '.js' );
			$this->assertFileExists( OPENBUILDER_PATH . $base . '.min.js' );
		}
		$this->assertFileExists( OPENBUILDER_PATH . 'assets/css/editor-template-conditions.css' );
		$this->assertFileExists( OPENBUILDER_PATH . 'assets/css/editor-template-conditions.min.css' );
	}
}
