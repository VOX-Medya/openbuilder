<?php
/**
 * Editor side of global widgets: the Global tab catalog, the title of a saved global widget and the editor script.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Global_Widgets;
use PHPUnit\Framework\TestCase;

/**
 * Catalog (who sees which templates), title sanitizing, creation permission and the editor assets.
 */
class GlobalWidgetCreateTest extends TestCase {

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
		wp_dequeue_script( 'openbuilder-global-widgets' );
		wp_deregister_script( 'openbuilder-global-widgets' );
	}

	private function template( $status, $args = array() ) {
		$args = array_merge(
			array(
				'type'        => 'widget',
				'password'    => '',
				'author'      => 1,
				'title'       => 'OBGWC ' . $status,
				'widget_type' => 'heading',
			),
			$args
		);
		$id   = wp_insert_post(
			array(
				'post_type'     => 'elementor_library',
				'post_status'   => $status,
				'post_title'    => $args['title'],
				'post_author'   => $args['author'],
				'post_password' => $args['password'],
			)
		);
		$this->assertIsInt( $id );
		update_post_meta( $id, '_elementor_template_type', $args['type'] );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		if ( 'widget' === $args['type'] ) {
			update_post_meta( $id, '_elementor_template_widget_type', $args['widget_type'] );
		}
		update_post_meta(
			$id,
			'_elementor_data',
			wp_slash(
				wp_json_encode(
					array(
						array(
							'id'         => 'gc12345',
							'elType'     => 'widget',
							'widgetType' => $args['widget_type'],
							'settings'   => array( 'title' => 'T' ),
							'elements'   => array(),
						),
					)
				)
			)
		);
		$this->posts[] = $id;
		return $id;
	}

	private function user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'ob-gwc-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	private function catalog() {
		return ( new Global_Widgets() )->get_catalog();
	}

	public function test_catalog_of_a_contributor_holds_only_published_unprotected_widget_templates() {
		$owner     = $this->user( 'author' );
		$published = $this->template( 'publish' );
		$this->template( 'draft', array( 'author' => $owner ) );
		$this->template( 'pending', array( 'author' => $owner ) );
		$this->template( 'private', array( 'author' => $owner ) );
		$this->template( 'publish', array( 'password' => 'secret-pass' ) );
		$trashed = $this->template( 'publish' );
		wp_trash_post( $trashed );
		$this->template( 'publish', array( 'type' => 'section' ) );
		$this->template( 'publish', array( 'widget_type' => 'no-such-widget' ) );

		wp_set_current_user( $this->user( 'contributor' ) );
		$catalog = $this->catalog();

		$mine = array_filter(
			$catalog,
			function ( $item ) {
				return 0 === strpos( $item['title'], 'OBGWC' );
			}
		);
		$this->assertSame( array( $published ), array_keys( $mine ) );
		$this->assertSame( 'widget', $catalog[ $published ]['elType'] );
		$this->assertSame( 'heading', $catalog[ $published ]['widgetType'] );
	}

	public function test_catalog_of_an_author_adds_their_own_unpublished_templates() {
		$owner = $this->user( 'author' );
		$other = $this->user( 'author' );
		$draft = $this->template( 'draft', array( 'author' => $owner ) );
		$this->template( 'private', array( 'author' => $other ) );

		wp_set_current_user( $owner );
		$ids = array_keys( $this->catalog() );

		$this->assertContains( $draft, $ids );
		$this->assertNotContains( (int) $this->posts[1], $ids );
	}

	public function test_catalog_of_an_editor_holds_unpublished_templates_but_never_trashed_or_other_types() {
		$draft   = $this->template( 'draft' );
		$private = $this->template( 'private' );
		$trashed = $this->template( 'publish' );
		wp_trash_post( $trashed );
		$section = $this->template( 'publish', array( 'type' => 'section' ) );

		wp_set_current_user( $this->user( 'editor' ) );
		$ids = array_keys( $this->catalog() );

		$this->assertContains( $draft, $ids );
		$this->assertContains( $private, $ids );
		$this->assertNotContains( $trashed, $ids );
		$this->assertNotContains( $section, $ids );
	}

	public function test_catalog_titles_are_plain_text_safe_for_the_panel_template() {
		$id = $this->template( 'publish', array( 'title' => 'Hero <img src=x onerror=alert(1)> & more' ) );
		wp_set_current_user( $this->user( 'editor' ) );

		$title = $this->catalog()[ $id ]['title'];

		$this->assertStringNotContainsString( '<', $title );
		$this->assertStringNotContainsString( 'img', $title );
		$this->assertStringContainsString( '&amp; more', $title );
	}

	public function test_saving_a_new_global_widget_cleans_its_title_and_stores_the_widget_type() {
		wp_set_current_user( 1 );
		$id = $this->template( 'publish', array( 'title' => '<b>Hero</b> <script>alert(1)</script>heading' ) );
		delete_post_meta( $id, '_elementor_template_widget_type' );

		do_action(
			'elementor/template-library/after_save_template',
			$id,
			array(
				'type'    => 'widget',
				'content' => array( array( 'widgetType' => 'Heading!' ) ),
			)
		);

		$this->assertSame( 'Hero heading', get_post( $id )->post_title );
		$this->assertSame( 'heading', get_post_meta( $id, '_elementor_template_widget_type', true ) );
	}

	public function test_other_template_types_keep_their_title() {
		wp_set_current_user( 1 );
		$id = $this->template( 'publish', array( 'type' => 'section', 'title' => 'Keep <em>markup</em>' ) );
		$before = get_post( $id )->post_title;

		do_action( 'elementor/template-library/after_save_template', $id, array( 'type' => 'section', 'content' => array() ) );

		$this->assertSame( $before, get_post( $id )->post_title );
	}

	public function test_whoever_can_create_library_templates_can_create_global_widgets() {
		wp_set_current_user( $this->user( 'subscriber' ) );
		$this->assertFalse( Global_Widgets::current_user_can_create() );
		wp_set_current_user( $this->user( 'contributor' ) );
		$this->assertTrue( Global_Widgets::current_user_can_create() );
		wp_set_current_user( $this->user( 'editor' ) );
		$this->assertTrue( Global_Widgets::current_user_can_create() );
	}

	public function test_a_user_without_the_template_permission_cannot_save_a_global_widget() {
		wp_set_current_user( $this->user( 'subscriber' ) );

		$result = \Elementor\Plugin::$instance->templates_manager->save_template(
			array(
				'post_id' => 1,
				'source'  => 'local',
				'type'    => 'widget',
				'title'   => 'No',
				'content' => wp_json_encode( array( array( 'id' => 'a', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array(), 'elements' => array() ) ) ),
			)
		);

		$this->assertTrue( is_wp_error( $result ) );
	}

	private function save_widget_template_as( $user_id ) {
		wp_set_current_user( $user_id );
		$result = \Elementor\Plugin::$instance->templates_manager->save_template(
			array(
				'post_id' => 1,
				'source'  => 'local',
				'type'    => 'widget',
				'title'   => 'OBGWC real save',
				'content' => wp_json_encode( array( array( 'id' => 'rs12345', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'Real' ), 'elements' => array() ) ) ),
			)
		);
		if ( is_array( $result ) && ! empty( $result['template_id'] ) ) {
			$this->posts[] = (int) $result['template_id'];
		}
		return $result;
	}

	public function test_saving_a_widget_template_stores_its_content_and_version() {
		$result = $this->save_widget_template_as( 1 );

		$this->assertIsArray( $result );
		$id   = (int) $result['template_id'];
		$data = json_decode( get_post_meta( $id, '_elementor_data', true ), true );
		$this->assertSame( 'Real', $data[0]['settings']['title'] );
		$this->assertNotEmpty( get_post_meta( $id, '_elementor_version', true ) );
		$this->assertSame( 'heading', get_post_meta( $id, '_elementor_template_widget_type', true ) );
		$this->assertSame( 'publish', get_post_status( $id ) );
	}

	public function test_a_contributor_cannot_save_content_into_an_admin_widget_template() {
		$id = $this->template( 'publish' );
		$before = get_post_meta( $id, '_elementor_data', true );
		wp_set_current_user( $this->user( 'contributor' ) );

		$document = \Elementor\Plugin::$instance->documents->get( $id );
		$saved    = $document->save( array( 'elements' => array( array( 'id' => 'ev12345', 'elType' => 'widget', 'widgetType' => 'heading', 'settings' => array( 'title' => 'EVIL' ), 'elements' => array() ) ) ) );

		$this->assertFalse( $saved );
		$this->assertSame( $before, get_post_meta( $id, '_elementor_data', true ) );
	}

	public function test_editor_script_gets_the_catalog_of_the_current_user_and_the_create_flag() {
		$published = $this->template( 'publish' );
		$this->template( 'draft' );
		wp_set_current_user( $this->user( 'contributor' ) );

		$module = new Global_Widgets();
		$module->prepare_catalog();
		$module->enqueue_editor_script();

		$this->assertTrue( wp_script_is( 'openbuilder-global-widgets', 'enqueued' ) );
		$inline = wp_scripts()->get_data( 'openbuilder-global-widgets', 'before' );
		$json   = substr( implode( '', (array) $inline ), strlen( 'window.openBuilderGlobalWidgets = ' ), -1 );
		$config = json_decode( $json, true );
		$this->assertTrue( $config['can_create'] );
		$this->assertArrayHasKey( (string) $published, $config['widget_templates'] );
		$this->assertSame( 1, count( array_filter( array_keys( $config['widget_templates'] ), function ( $id ) {
			return 0 === strpos( get_the_title( $id ), 'OBGWC' );
		} ) ) );
	}

	public function test_panel_template_of_the_empty_tab_is_built_for_the_editor() {
		$html = ( new Global_Widgets() )->get_panel_templates_html();

		$this->assertStringContainsString( 'id="tmpl-elementor-panel-global-widget-no-templates"', $html );
		$this->assertStringContainsString( 'Save Your First Global Widget', $html );
	}
}
