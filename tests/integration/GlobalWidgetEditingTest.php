<?php
/**
 * Shared editing of global widgets: the server side of saving the shared definition, cache invalidation of the
 * pages that use it and the editor settings and panel template of the locked instance page.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Global_Widgets;
use PHPUnit\Framework\TestCase;

/**
 * Updates of a global widget template (what the editor sends with `update_templates`).
 */
class GlobalWidgetEditingTest extends TestCase {

	/**
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * @var int[]
	 */
	private $users = array();

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		$this->posts = array();
		$this->users = array();
		wp_set_current_user( 0 );
		$GLOBALS['pagenow'] = 'index.php';
		wp_dequeue_script( 'openbuilder-global-widgets' );
		wp_deregister_script( 'openbuilder-global-widgets' );
	}

	private function element( $title, $widget_type = 'heading', $extra = array() ) {
		return array_merge(
			array(
				'id'         => 'ge12345',
				'elType'     => 'widget',
				'widgetType' => $widget_type,
				'settings'   => array( 'title' => $title ),
				'elements'   => array(),
			),
			$extra
		);
	}

	private function template( $type = 'widget', $author = 1, $widget_type = 'heading' ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => 'OBGWE template',
				'post_author' => $author,
			)
		);
		$this->assertIsInt( $id );
		update_post_meta( $id, '_elementor_template_type', $type );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		if ( 'widget' === $type ) {
			update_post_meta( $id, '_elementor_template_widget_type', $widget_type );
		}
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( array( $this->element( 'Start', $widget_type ) ) ) ) );
		// The post was seen by Elementor before it had a type: build its document again.
		\Elementor\Plugin::$instance->documents->get( $id, false );
		$this->posts[] = $id;
		return $id;
	}

	private function page() {
		$id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OBGWE page',
			)
		);
		$this->assertIsInt( $id );
		$this->posts[] = $id;
		return $id;
	}

	private function user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'ob-gwe-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	/**
	 * What the editor sends: `update_templates` with the template element as JSON.
	 *
	 * @param int   $id       Template.
	 * @param array $elements Template content.
	 * @param string $type    Type the request claims.
	 * @return mixed
	 */
	private function update( $id, $elements, $type = 'widget' ) {
		return \Elementor\Plugin::$instance->templates_manager->update_templates(
			array(
				'templates' => array(
					array(
						'id'      => $id,
						'source'  => 'local',
						'type'    => $type,
						'content' => wp_json_encode( $elements ),
					),
				),
			)
		);
	}

	private function stored( $id ) {
		return json_decode( get_post_meta( $id, '_elementor_data', true ), true );
	}

	public function test_an_administrator_can_update_the_shared_definition_of_a_global_widget() {
		// (Elementor's own content sanitizer warns about scalar settings for users below administrator.)
		$id = $this->template();
		wp_set_current_user( 1 );

		$result = $this->update( $id, array( $this->element( 'Shared v2', 'heading', array( 'templateID' => $id ) ) ) );

		$this->assertTrue( true === $result, is_wp_error( $result ) ? $result->get_error_message() : '' );
		$data = $this->stored( $id );
		$this->assertCount( 1, $data );
		$this->assertSame( 'Shared v2', $data[0]['settings']['title'] );
		$this->assertSame( 'heading', $data[0]['widgetType'] );
		$this->assertSame( 'publish', get_post_status( $id ) );
	}

	public function test_an_editor_can_update_a_global_widget_that_is_not_a_heading() {
		// (A heading is left out: Elementor's content sanitizer warns about it for users below administrator.)
		$id = $this->template( 'widget', 1, 'button' );
		wp_set_current_user( $this->user( 'editor' ) );

		$result = $this->update( $id, array( $this->element( 'Shared button v2', 'button', array( 'templateID' => $id ) ) ) );

		$this->assertTrue( true === $result, is_wp_error( $result ) ? $result->get_error_message() : '' );
		$data = $this->stored( $id );
		$this->assertSame( 'Shared button v2', $data[0]['settings']['title'] );
		$this->assertSame( 'button', $data[0]['widgetType'] );
		$this->assertArrayNotHasKey( 'templateID', $data[0] );
	}

	public function test_the_template_never_points_to_itself_or_to_another_global_widget() {
		$id = $this->template();
		wp_set_current_user( 1 );

		$this->update(
			$id,
			array(
				$this->element(
					'Clean',
					'heading',
					array(
						'templateID'         => $id,
						'originalWidgetType' => 'heading',
						'elements'           => array( $this->element( 'Nested' ) ),
					)
				),
				$this->element( 'Second element' ),
			)
		);

		$data = $this->stored( $id );
		$this->assertCount( 1, $data );
		$this->assertSame( 'Clean', $data[0]['settings']['title'] );
		$this->assertArrayNotHasKey( 'templateID', $data[0] );
		$this->assertArrayNotHasKey( 'originalWidgetType', $data[0] );
		$this->assertSame( array(), $data[0]['elements'] );
	}

	public function test_a_definition_of_another_widget_type_is_dropped_and_the_stored_one_stays() {
		$id = $this->template();
		wp_set_current_user( 1 );

		$this->update( $id, array( $this->element( 'Now a button', 'button' ) ) );

		$data = $this->stored( $id );
		$this->assertSame( 'heading', $data[0]['widgetType'] );
		$this->assertSame( 'Start', $data[0]['settings']['title'] );
	}

	public function test_an_empty_or_malformed_definition_is_dropped() {
		$id = $this->template();
		wp_set_current_user( 1 );

		$this->update( $id, array() );
		$this->assertSame( 'Start', $this->stored( $id )[0]['settings']['title'] );

		$this->update( $id, array( array( 'id' => 'x', 'elType' => 'container', 'settings' => array(), 'elements' => array() ) ) );
		$this->assertSame( 'heading', $this->stored( $id )[0]['widgetType'] );
		$this->assertSame( 'Start', $this->stored( $id )[0]['settings']['title'] );
	}

	public function test_a_contributor_cannot_change_the_shared_definition_of_another_users_widget() {
		$id = $this->template();
		wp_set_current_user( $this->user( 'contributor' ) );

		$result = $this->update( $id, array( $this->element( 'EVIL' ) ) );

		$this->assertTrue( is_wp_error( $result ) );
		$this->assertSame( 'Start', $this->stored( $id )[0]['settings']['title'] );
	}

	public function test_other_template_types_are_not_touched_by_the_widget_rules() {
		$id = $this->template( 'section' );
		wp_set_current_user( 1 );

		$this->update(
			$id,
			array(
				array(
					'id'       => 'ct12345',
					'elType'   => 'container',
					'settings' => array(),
					'elements' => array( $this->element( 'Child' ) ),
				),
			),
			'section'
		);

		$data = $this->stored( $id );
		$this->assertSame( 'container', $data[0]['elType'] );
		$this->assertCount( 1, $data[0]['elements'] );
	}

	public function test_updating_a_global_widget_clears_the_css_and_element_cache_of_the_pages_that_use_it() {
		$id   = $this->template();
		$one  = $this->page();
		$two  = $this->page();
		$free = $this->page();
		foreach ( array( $one, $two, $free ) as $page ) {
			update_post_meta( $page, '_elementor_css', array( 'status' => 'file' ) );
			update_post_meta( $page, '_elementor_element_cache', array( 'timeout' => 9999999999, 'value' => array() ) );
		}
		update_post_meta( $id, '_elementor_global_widget_included_posts', array( $one => true, $two => true ) );
		wp_set_current_user( 1 );

		$this->update( $id, array( $this->element( 'Changed' ) ) );

		foreach ( array( $one, $two ) as $page ) {
			$this->assertSame( '', get_post_meta( $page, '_elementor_css', true ) );
			$this->assertSame( '', get_post_meta( $page, '_elementor_element_cache', true ) );
		}
		$this->assertNotSame( '', get_post_meta( $free, '_elementor_css', true ) );
		$this->assertNotSame( '', get_post_meta( $free, '_elementor_element_cache', true ) );
	}

	public function test_the_type_sent_by_the_request_does_not_decide_which_pages_lose_their_cache() {
		$section = $this->template( 'section' );
		$page    = $this->page();
		update_post_meta( $page, '_elementor_css', array( 'status' => 'file' ) );
		update_post_meta( $section, '_elementor_global_widget_included_posts', array( $page => true ) );
		wp_set_current_user( 1 );

		do_action( 'elementor/template-library/after_update_template', $section, array( 'type' => 'widget' ) );

		$this->assertNotSame( '', get_post_meta( $page, '_elementor_css', true ) );
	}

	public function test_pages_that_save_with_a_global_widget_are_remembered_for_the_next_update() {
		$id   = $this->template();
		$page = $this->page();

		( new Global_Widgets() )->remember_including_posts(
			$page,
			array(
				array(
					'id'         => 'c1',
					'elType'     => 'container',
					'settings'   => array(),
					'elements'   => array( $this->element( 'In page', 'global', array( 'templateID' => $id ) ) ),
				),
			)
		);

		$this->assertArrayHasKey( $page, get_post_meta( $id, '_elementor_global_widget_included_posts', true ) );
	}

	public function test_an_editor_may_edit_widget_templates_on_the_editor_page_too() {
		$id = $this->template();
		wp_set_current_user( $this->user( 'editor' ) );

		// On post.php Elementor strips `edit_post` of documents that have no screen of their own.
		$GLOBALS['pagenow'] = 'post.php';
		$this->assertFalse( current_user_can( 'edit_post', $id ) );

		$this->assertTrue( Global_Widgets::current_user_can_edit( $id ) );
		$this->assertTrue( current_user_can( 'edit_posts' ) );
		$this->assertSame( array( $id ), ( new Global_Widgets() )->get_editable_ids( array( $id ) ) );
		$this->assertFalse( current_user_can( 'edit_post', $id ), 'The cap filter is put back.' );
	}

	public function test_contributors_are_not_offered_editing_of_widgets_they_do_not_own() {
		$mine   = $this->template( 'widget', $this->user( 'contributor' ) );
		$theirs = $this->template();
		wp_set_current_user( (int) get_post( $mine )->post_author );

		$editable = ( new Global_Widgets() )->get_editable_ids( array( $mine, $theirs ) );

		$this->assertNotContains( $theirs, $editable );
		$this->assertFalse( Global_Widgets::current_user_can_edit( 0 ) );
	}

	public function test_editor_settings_list_the_templates_the_user_may_edit() {
		$id = $this->template();
		wp_set_current_user( $this->user( 'editor' ) );

		$module = new Global_Widgets();
		$module->prepare_catalog();
		$module->enqueue_editor_script();

		$inline = wp_scripts()->get_data( 'openbuilder-global-widgets', 'before' );
		$json   = substr( implode( '', (array) $inline ), strlen( 'window.openBuilderGlobalWidgets = ' ), -1 );
		$config = json_decode( $json, true );
		$this->assertContains( $id, $config['editable_ids'] );
	}

	public function test_panel_template_of_the_locked_instance_page_has_edit_and_unlink() {
		$html = ( new Global_Widgets() )->get_panel_templates_html();

		$this->assertStringContainsString( 'id="tmpl-elementor-panel-global-widget"', $html );
		$this->assertStringContainsString( 'id="elementor-global-widget-locked-edit"', $html );
		$this->assertStringContainsString( 'id="elementor-global-widget-locked-unlink"', $html );
		$this->assertStringContainsString( 'id="elementor-global-widget-loading"', $html );
		$this->assertStringContainsString( 'id="tmpl-elementor-panel-global-widget-no-templates"', $html );
	}
}
