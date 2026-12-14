<?php
/**
 * The editor endpoint `global-widget/templates` returns template elements only for readable `widget` templates.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Global_Widget;
use OpenBuilder\Widgets\Forms\Global_Widget_Controller;
use OpenBuilder\Widgets\Forms\Global_Widgets;
use PHPUnit\Framework\TestCase;

/**
 * Published, draft, private, pending, protected, trashed, other-user and non-widget template IDs.
 */
class GlobalWidgetAccessTest extends TestCase {

	const ROUTE = '/elementor/v1/global-widget/templates';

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
	}

	private function template( $status, $args = array() ) {
		$args = array_merge(
			array(
				'type'     => 'widget',
				'password' => '',
				'author'   => 1,
				'post'     => 'elementor_library',
				'date'     => '',
			),
			$args
		);
		$post = array(
				'post_type'     => $args['post'],
				'post_status'   => $status,
				'post_title'    => 'OBGW ' . $status,
				'post_author'   => $args['author'],
				'post_password' => $args['password'],
			);
		if ( $args['date'] ) {
			$post['post_date']     = $args['date'];
			$post['post_date_gmt'] = get_gmt_from_date( $args['date'] );
		}
		$id = wp_insert_post( $post );
		$this->assertIsInt( $id );
		update_post_meta( $id, '_elementor_template_type', $args['type'] );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		if ( 'widget' === $args['type'] ) {
			update_post_meta( $id, '_elementor_template_widget_type', 'heading' );
		}
		update_post_meta(
			$id,
			'_elementor_data',
			wp_slash(
				wp_json_encode(
					array(
						array(
							'id'         => 'gw12345',
							'elType'     => 'widget',
							'widgetType' => 'heading',
							'settings'   => array( 'title' => 'SECRET-' . $status ),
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
				'user_login' => 'ob-gw-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	private function fetch( $ids ) {
		$request = new WP_REST_Request( 'GET', self::ROUTE );
		$request->set_param( 'ids', is_array( $ids ) ? implode( ',', $ids ) : $ids );
		return rest_do_request( $request );
	}

	/**
	 * IDs the response returned data for.
	 */
	private function returned( $ids ) {
		$response = $this->fetch( $ids );
		$this->assertSame( 200, $response->get_status() );
		return array_map( 'intval', array_keys( (array) $response->get_data() ) );
	}

	public function test_route_is_registered_and_the_controller_is_known_to_elementor() {
		$routes = rest_get_server()->get_routes();
		$this->assertArrayHasKey( self::ROUTE, $routes );
		$this->assertArrayHasKey( 'global-widget/templates', \Elementor\Data\Manager::instance()->get_controllers() );
		$this->assertInstanceOf( Global_Widget_Controller::class, \Elementor\Data\Manager::instance()->get_controllers()['global-widget/templates'] );
	}

	public function test_only_users_who_can_edit_posts_may_call_the_endpoint() {
		$id = $this->template( 'publish' );

		wp_set_current_user( 0 );
		$this->assertContains( $this->fetch( $id )->get_status(), array( 401, 403 ) );

		wp_set_current_user( $this->user( 'subscriber' ) );
		$this->assertSame( 403, $this->fetch( $id )->get_status() );

		wp_set_current_user( $this->user( 'contributor' ) );
		$this->assertSame( 200, $this->fetch( $id )->get_status() );
	}

	public function test_response_has_the_pro_shape() {
		$id = $this->template( 'publish' );
		wp_set_current_user( $this->user( 'editor' ) );

		$data = $this->fetch( $id )->get_data();

		$this->assertSame( array( $id ), array_keys( $data ) );
		$this->assertSame( 'widget', $data[ $id ]['elType'] );
		$this->assertSame( 'heading', $data[ $id ]['widgetType'] );
		$this->assertSame( 'SECRET-publish', $data[ $id ]['settings']['title'] );
	}

	public function test_published_unprotected_template_is_readable_by_a_contributor() {
		$id = $this->template( 'publish' );
		wp_set_current_user( $this->user( 'contributor' ) );

		$this->assertSame( array( $id ), $this->returned( $id ) );
	}

	public function test_unpublished_templates_need_edit_permission_on_that_template() {
		$owner       = $this->user( 'author' );
		$other       = $this->user( 'author' );
		$contributor = $this->user( 'contributor' );
		$editor      = $this->user( 'editor' );

		foreach ( array( 'draft', 'pending', 'private' ) as $status ) {
			$id = $this->template( $status, array( 'author' => $owner ) );

			wp_set_current_user( $other );
			$this->assertSame( array(), $this->returned( $id ), "$status, another author" );

			wp_set_current_user( $contributor );
			$this->assertSame( array(), $this->returned( $id ), "$status, contributor" );

			wp_set_current_user( $owner );
			$this->assertSame( array( $id ), $this->returned( $id ), "$status, its author" );

			wp_set_current_user( $editor );
			$this->assertSame( array( $id ), $this->returned( $id ), "$status, editor" );
		}
	}

	public function test_scheduled_template_is_not_readable_without_edit_permission() {
		$id = $this->template( 'future', array( 'date' => gmdate( 'Y-m-d H:i:s', time() + YEAR_IN_SECONDS ) ) );
		$this->assertSame( 'future', get_post_status( $id ) );

		wp_set_current_user( $this->user( 'contributor' ) );
		$this->assertSame( array(), $this->returned( $id ) );

		wp_set_current_user( $this->user( 'editor' ) );
		$this->assertSame( array( $id ), $this->returned( $id ) );
	}

	public function test_password_protected_template_needs_edit_permission() {
		$id = $this->template( 'publish', array( 'password' => 'secret-pass' ) );

		wp_set_current_user( $this->user( 'contributor' ) );
		$this->assertSame( array(), $this->returned( $id ) );

		wp_set_current_user( $this->user( 'editor' ) );
		$this->assertSame( array( $id ), $this->returned( $id ) );
	}

	public function test_trashed_template_is_never_returned() {
		$id = $this->template( 'publish' );
		wp_trash_post( $id );
		$this->assertSame( 'trash', get_post_status( $id ) );

		foreach ( array( 'contributor', 'editor', 'administrator' ) as $role ) {
			wp_set_current_user( $this->user( $role ) );
			$this->assertSame( array(), $this->returned( $id ), $role );
		}
	}

	public function test_only_widget_templates_are_returned() {
		$section = $this->template( 'publish', array( 'type' => 'section' ) );
		$page    = $this->template( 'publish', array( 'type' => 'page' ) );
		$post    = $this->template( 'publish', array( 'post' => 'post' ) );
		$widget  = $this->template( 'publish' );

		foreach ( array( 'contributor', 'administrator' ) as $role ) {
			wp_set_current_user( $this->user( $role ) );
			$this->assertSame( array( $widget ), $this->returned( array( $section, $page, $post, $widget ) ), $role );
		}
	}

	public function test_missing_and_garbage_ids_look_like_forbidden_ones() {
		$draft = $this->template( 'draft' );
		wp_set_current_user( $this->user( 'contributor' ) );

		$forbidden = $this->fetch( $draft );
		$missing   = $this->fetch( '987654321' );
		$garbage   = $this->fetch( 'abc,-5,0,1e3, ,3.5,' . $draft . 'x' );

		$this->assertSame( 200, $forbidden->get_status() );
		$this->assertSame( $forbidden->get_data(), $missing->get_data() );
		$this->assertSame( $forbidden->get_data(), $garbage->get_data() );
		$this->assertSame( array(), $forbidden->get_data() );
		$this->assertSame( array(), $this->fetch( '' )->get_data() );
	}

	public function test_a_mixed_list_returns_only_what_the_user_may_read() {
		$published = $this->template( 'publish' );
		$draft     = $this->template( 'draft' );
		$private   = $this->template( 'private' );

		wp_set_current_user( $this->user( 'contributor' ) );
		$this->assertSame( array( $published ), $this->returned( array( $draft, $published, $private, $published ) ) );

		wp_set_current_user( 1 );
		$this->assertSame( array( $draft, $published, $private ), $this->returned( array( $draft, $published, $private, $published ) ) );
	}

	public function test_ids_are_parsed_strictly_unique_and_limited() {
		$this->assertSame( array( 5, 7 ), Global_Widget_Controller::parse_ids( ' 5, 7 ,5' ) );
		$this->assertSame( array( 4, 9 ), Global_Widget_Controller::parse_ids( array( '4', '9' ) ) );
		$this->assertSame( array(), Global_Widget_Controller::parse_ids( null ) );
		$this->assertSame( array(), Global_Widget_Controller::parse_ids( array( array( 1 ) ) ) );
		$this->assertSame( array(), Global_Widget_Controller::parse_ids( '0,-1,+2,1.5,0x1A,abc' ) );
		$this->assertCount( Global_Widget_Controller::MAX_IDS, Global_Widget_Controller::parse_ids( implode( ',', range( 1, Global_Widget_Controller::MAX_IDS + 50 ) ) ) );
	}

	public function test_can_read_in_editor_follows_the_same_rule() {
		$draft     = $this->template( 'draft' );
		$published = $this->template( 'publish' );

		wp_set_current_user( 0 );
		$this->assertTrue( Global_Widgets::can_read_in_editor( $published ), 'published widgets are public' );
		$this->assertFalse( Global_Widgets::can_read_in_editor( $draft ) );
		$this->assertFalse( Global_Widgets::can_read_in_editor( 0 ) );
		$this->assertFalse( Global_Widgets::can_read_in_editor( 'x' ) );
		$this->assertNull( Global_Widgets::get_template_element( $draft ) );

		wp_set_current_user( 1 );
		$this->assertTrue( Global_Widgets::can_read_in_editor( $draft ) );
	}

	/**
	 * Rendered HTML of a `global` element that points to a template.
	 */
	private function render_global( $template_id ) {
		$type   = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( 'global' );
		$widget = new Global_Widget(
			array(
				'id'         => 'pg12345',
				'elType'     => 'widget',
				'widgetType' => 'global',
				'originalWidgetType' => 'heading',
				'templateID' => $template_id,
				'settings'   => array( 'title' => 'PAGE-COPY' ),
				'elements'   => array(),
			),
			$type->get_default_args()
		);
		ob_start();
		$widget->render_content();
		return ob_get_clean();
	}

	public function test_public_rendering_of_a_published_template_is_unchanged_for_visitors() {
		$id = $this->template( 'publish' );

		wp_set_current_user( 0 );
		$html = $this->render_global( $id );

		$this->assertStringContainsString( 'SECRET-publish', $html, 'template settings win over the page copy' );
		$this->assertStringNotContainsString( 'PAGE-COPY', $html );
	}

	public function test_public_rendering_never_shows_the_settings_of_a_draft_template_to_visitors() {
		$id = $this->template( 'draft' );

		wp_set_current_user( 0 );
		$html = $this->render_global( $id );

		$this->assertStringNotContainsString( 'SECRET-draft', $html );
		$this->assertStringContainsString( 'PAGE-COPY', $html, 'the page copy is shown instead' );
	}
}
