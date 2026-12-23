<?php
/**
 * Regression tests for the fixes that followed the cross-review of 13 December 2026.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Site\Query\Query_Module;
use PHPUnit\Framework\TestCase;

/**
 * Permissions, rounding and caching fixes (F05, F12, F15, F17, F18, F19).
 */
class ReviewFixesTest extends TestCase {

	/**
	 * Posts created by a test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->posts = array();
		delete_transient( 'openbuilder_user_count' );
		wp_set_current_user( 0 );
	}

	private function user( $login, $role ) {
		$user = get_user_by( 'login', $login );
		return $user ? $user->ID : wp_insert_user(
			array(
				'user_login' => $login,
				'user_pass'  => wp_generate_password(),
				'user_email' => $login . '@example.test',
				'role'       => $role,
			)
		);
	}

	private function template( $status, $title ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => $status,
				'post_title'  => $title,
				'post_author' => 1,
			)
		);
		if ( 'trash' !== $status ) {
			update_post_meta( $id, '_elementor_template_type', 'section' );
		}
		$this->posts[] = $id;
		return $id;
	}

	private function search( $data ) {
		$results = ( new Query_Module() )->ajax_search( $data );
		return wp_list_pluck( $results['results'], 'id' );
	}

	public function test_contributor_does_not_see_other_users_unpublished_templates() {
		$draft   = $this->template( 'draft', 'OBFIX secret draft' );
		$private = $this->template( 'private', 'OBFIX secret private' );
		$trash   = $this->template( 'trash', 'OBFIX secret trash' );

		$request = array(
			'autocomplete' => array(
				'object' => 'library_template',
				'query'  => array( 'post_status' => array( 'draft', 'private', 'trash', 'publish' ) ),
			),
			'q'            => 'OBFIX secret',
		);

		wp_set_current_user( $this->user( 'ob-fix-contributor', 'contributor' ) );
		$found = $this->search( $request );
		$this->assertNotContains( $draft, $found );
		$this->assertNotContains( $private, $found );
		$this->assertNotContains( $trash, $found );

		$default = $this->search(
			array(
				'autocomplete' => array( 'object' => 'library_template' ),
				'q'            => 'OBFIX secret',
			)
		);
		$this->assertNotContains( $private, $default );

		wp_set_current_user( 1 );
		$found = $this->search( $request );
		$this->assertContains( $draft, $found );
		$this->assertContains( $private, $found );
		$this->assertNotContains( $trash, $found, 'The trash is never listed.' );
	}

	public function test_contributor_sees_own_draft_template() {
		$contributor = $this->user( 'ob-fix-contributor', 'contributor' );
		$own         = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'draft',
				'post_title'  => 'OBFIX own draft',
				'post_author' => $contributor,
			)
		);
		$this->posts[] = $own;

		wp_set_current_user( $contributor );
		$found = $this->search(
			array(
				'autocomplete' => array(
					'object' => 'library_template',
					'query'  => array( 'post_status' => array( 'draft' ) ),
				),
				'q'            => 'OBFIX own',
			)
		);
		$this->assertContains( $own, $found );
	}

	public function test_user_search_is_limited_without_list_users() {
		$hidden = $this->user( 'ob-fix-hidden-user', 'subscriber' );

		wp_set_current_user( $this->user( 'ob-fix-contributor', 'contributor' ) );
		$found = $this->search(
			array(
				'autocomplete' => array( 'object' => 'user' ),
				'q'            => 'ob-fix-hidden',
			)
		);
		$this->assertNotContains( $hidden, $found );

		wp_set_current_user( 1 );
		$found = $this->search(
			array(
				'autocomplete' => array( 'object' => 'user' ),
				'q'            => 'ob-fix-hidden',
			)
		);
		$this->assertContains( $hidden, $found );
	}

	public function test_snippets_are_not_readable_over_rest_by_visitors() {
		if ( ! class_exists( '\\OpenBuilder\\Widgets\\Effects\\Custom_Code' ) ) {
			$this->markTestSkipped( 'There is no Custom Code module here.' );
		}
		do_action( 'rest_api_init', rest_get_server() );

		wp_set_current_user( 0 );
		$this->assertSame( 401, rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/elementor_snippet' ) )->get_status() );
		$this->assertSame( 401, rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/ELEMENTOR_SNIPPET/1' ) )->get_status() );

		wp_set_current_user( $this->user( 'ob-fix-contributor', 'contributor' ) );
		$this->assertSame( 403, rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/elementor_snippet' ) )->get_status() );

		wp_set_current_user( 1 );
		$this->assertSame( 200, rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/elementor_snippet' ) )->get_status() );
		$this->assertSame( 200, rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/posts' ) )->get_status() );
	}

	/**
	 * @dataProvider cents
	 */
	public function test_stripe_amount_in_cents( $amount, $expected ) {
		$method = new ReflectionMethod( \OpenBuilder\Widgets\Extras\Stripe_Checkout::class, 'to_cents' );
		$method->setAccessible( true );
		$this->assertSame( $expected, $method->invoke( null, $amount ) );
	}

	public static function cents() {
		return array(
			array( 19.99, 1999 ),
			array( '19.99', 1999 ),
			array( 0.29, 29 ),
			array( 1.15, 115 ),
			array( 8.2, 820 ),
			array( 10, 1000 ),
			array( 19.995, 1999 ),
			array( 0, 0 ),
		);
	}

	private function render_tag( $class, array $settings ) {
		$tag = new $class(
			array(
				'id'       => 'obfix',
				'settings' => $settings,
			)
		);
		ob_start();
		$tag->render();
		return ob_get_clean();
	}

	public function test_user_field_shows_own_email_only() {
		$subscriber = $this->user( 'ob-fix-subscriber', 'subscriber' );
		$email      = get_userdata( $subscriber )->user_email;
		$settings   = array(
			'source' => 'current',
			'field'  => 'email',
		);

		wp_set_current_user( $subscriber );
		$this->assertSame( $email, $this->render_tag( \OpenBuilder\Widgets\TagsPlus\User_Field::class, $settings ) );

		// Someone else's address (the post author's) stays hidden from a subscriber.
		$post          = wp_insert_post(
			array(
				'post_title'  => 'OBFIX author post',
				'post_status' => 'publish',
				'post_author' => 1,
			)
		);
		$this->posts[] = $post;
		$GLOBALS['post'] = get_post( $post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( '', $this->render_tag( \OpenBuilder\Widgets\TagsPlus\User_Field::class, array( 'source' => 'author', 'field' => 'email' ) ) );
		unset( $GLOBALS['post'] );

		wp_set_current_user( 0 );
		$this->assertSame( '', $this->render_tag( \OpenBuilder\Widgets\TagsPlus\User_Field::class, $settings ) );
	}

	public function test_counter_reads_the_cached_user_count() {
		delete_transient( 'openbuilder_user_count' );
		$real = count_users();
		$this->assertSame( (string) $real['total_users'], $this->render_tag( \OpenBuilder\Widgets\TagsPlus\Counter::class, array( 'source' => 'users' ) ) );
		$this->assertSame( (int) $real['total_users'], (int) get_transient( 'openbuilder_user_count' ) );

		set_transient( 'openbuilder_user_count', 4242, MINUTE_IN_SECONDS );
		$this->assertSame( '4242', $this->render_tag( \OpenBuilder\Widgets\TagsPlus\Counter::class, array( 'source' => 'users' ) ) );
	}

	public function test_nav_hides_pages_that_are_not_registered() {
		$context = new \OpenBuilder\Admin\ViewContext( \OpenBuilder\Plugin::instance()->modules(), 'openbuilder', array() );
		$before  = isset( $GLOBALS['submenu'] ) ? $GLOBALS['submenu'] : null;

		$GLOBALS['submenu'] = array( 'openbuilder' => array( array( 'Dashboard', 'edit_posts', 'openbuilder' ) ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertTrue( $context->has_page( 'openbuilder' ) );
		$this->assertFalse( $context->has_page( 'openbuilder-submissions' ) );

		wp_set_current_user( 1 );
		$this->assertNotContains( 'openbuilder-submissions', wp_list_pluck( $context->nav_items(), 'id' ) );

		$GLOBALS['submenu']['openbuilder'][] = array( 'Submissions', 'manage_options', 'openbuilder-submissions' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertContains( 'openbuilder-submissions', wp_list_pluck( $context->nav_items(), 'id' ) );

		$GLOBALS['submenu'] = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}
}
