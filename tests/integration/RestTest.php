<?php
/**
 * REST permission tests.
 *
 * @package OpenBuilder
 */

use PHPUnit\Framework\TestCase;

/**
 * Routes refuse visitors and editors without rights.
 */
class RestTest extends TestCase {

	protected function setUp(): void {
		do_action( 'rest_api_init', rest_get_server() );
	}

	protected function tearDown(): void {
		wp_set_current_user( 0 );
	}

	private function request( $method, $route, $body = array() ) {
		$request = new WP_REST_Request( $method, '/openbuilder/v1' . $route );
		foreach ( $body as $key => $value ) {
			$request->set_param( $key, $value );
		}
		return rest_get_server()->dispatch( $request );
	}

	public function test_visitor_is_refused() {
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->request( 'POST', '/modules/dynamic-tags', array( 'active' => false ) )->get_status() );
		$this->assertSame( 401, $this->request( 'POST', '/migration/scan' )->get_status() );
		$this->assertSame( 401, $this->request( 'GET', '/conditions/objects', array( 'condition' => 'post' ) )->get_status() );
	}

	public function test_subscriber_is_refused() {
		$user = get_user_by( 'login', 'ob-subscriber' );
		$id   = $user ? $user->ID : wp_insert_user( array( 'user_login' => 'ob-subscriber', 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
		wp_set_current_user( $id );
		$this->assertSame( 403, $this->request( 'POST', '/modules/dynamic-tags', array( 'active' => false ) )->get_status() );
		$ids = get_option( 'ob_parity_ids' );
		if ( $ids ) {
			$this->assertSame( 403, $this->request( 'POST', '/templates/' . $ids['templates']['header'] . '/conditions', array( 'conditions' => array( 'include/general' ) ) )->get_status() );
		}
	}

	public function test_admin_rejects_non_template_ids() {
		wp_set_current_user( 1 );
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$this->assertSame( 403, $this->request( 'GET', '/templates/' . $ids['post1'] . '/conditions' )->get_status() );
		$this->assertSame( 400, $this->request( 'POST', '/templates/' . $ids['templates']['header'] . '/conditions', array( 'conditions' => array( 'include/../../x' ) ) )->get_status() );
		$this->assertSame( 200, $this->request( 'GET', '/templates/' . $ids['templates']['header'] . '/conditions' )->get_status() );
	}

	public function test_label_of_a_saved_item_is_resolved_by_id() {
		wp_set_current_user( 1 );
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$response = $this->request( 'GET', '/conditions/label', array( 'condition' => 'post', 'id' => $ids['post1'] ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( get_the_title( $ids['post1'] ), $response->get_data()['label'] );
		$this->assertSame( '', $this->request( 'GET', '/conditions/label', array( 'condition' => 'post', 'id' => 999999999 ) )->get_data()['label'] );
		$this->assertSame( 400, $this->request( 'GET', '/conditions/label', array( 'condition' => 'general', 'id' => 1 ) )->get_status() );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->request( 'GET', '/conditions/label', array( 'condition' => 'post', 'id' => $ids['post1'] ) )->get_status() );
	}

	public function test_template_without_conditions_returns_an_empty_list() {
		wp_set_current_user( 1 );
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$id       = $ids['templates']['header'];
		$original = get_post_meta( $id, '_elementor_conditions', true );
		update_post_meta( $id, '_elementor_conditions', array( '' ) );
		try {
			$this->assertSame( array(), $this->request( 'GET', '/templates/' . $id . '/conditions' )->get_data()['conditions'] );
		} finally {
			update_post_meta( $id, '_elementor_conditions', $original );
		}
	}
}
