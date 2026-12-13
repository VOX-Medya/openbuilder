<?php
/**
 * Form submissions: filters, bulk actions and REST routes (F09).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

/**
 * Each test stores three submissions of two made-up forms and removes them again.
 */
class SubmissionsManageTest extends TestCase {

	/**
	 * Submission IDs by letter.
	 *
	 * @var int[]
	 */
	private $ids = array();

	protected function setUp(): void {
		if ( ! Query::tables_exist() ) {
			$this->markTestSkipped( 'The submissions tables do not exist on this site.' );
		}
		do_action( 'rest_api_init', rest_get_server() );
		$this->ids = array(
			'a' => $this->add( 990001, 'obtest01', 'OB Manage Test A', '2026-01-10 10:00:00', 'ada@example.com' ),
			'b' => $this->add( 990001, 'obtest01', 'OB Manage Test A', '2026-02-15 12:00:00', 'bob@example.com' ),
			'c' => $this->add( 990002, 'obtest02', 'OB Manage Test B', '2026-02-20 09:00:00', 'cem@example.com' ),
		);
	}

	protected function tearDown(): void {
		foreach ( $this->ids as $id ) {
			Query::delete_submission( $id );
		}
		wp_set_current_user( 0 );
	}

	private function add( $post_id, $element_id, $name, $date, $email ) {
		$id = Query::add_submission(
			array(
				'main_meta_id'			  => 0,
				'post_id'				  => $post_id,
				'referer'				  => 'https://example.com/contact/',
				'referer_title'			  => 'Contact',
				'element_id'			  => $element_id,
				'form_name'				  => $name,
				'campaign_id'			  => 0,
				'user_id'				  => 0,
				'user_ip'				  => '203.0.113.7',
				'user_agent'			  => 'PHPUnit',
				'actions_count'			  => 0,
				'actions_succeeded_count' => 0,
				'meta'					  => '{}',
				'created_at'			  => $date,
				'created_at_gmt'		  => $date,
			),
			array(
				array(
					'id'	=> 'email',
					'type'	=> 'email',
					'value' => $email,
				),
				array(
					'id'	=> 'message',
					'type'	=> 'textarea',
					'value' => 'Hello',
				),
			)
		);
		$this->assertGreaterThan( 0, $id );
		return $id;
	}

	private function ids_of( array $args ) {
		$result = Query::get_submissions( array_merge( array( 'search' => 'OB Manage Test', 'per_page' => 50 ), $args ) );
		$ids	= array_map( 'intval', wp_list_pluck( $result['rows'], 'id' ) );
		sort( $ids );
		return $ids;
	}

	private function request( $method, $route, $params = array() ) {
		$request = new WP_REST_Request( $method, '/openbuilder/v1' . $route );
		foreach ( $params as $key => $value ) {
			$request->set_param( $key, $value );
		}
		return rest_get_server()->dispatch( $request );
	}

	public function test_filter_by_form_and_by_date() {
		$this->assertSame( array( $this->ids['a'], $this->ids['b'] ), $this->ids_of( array( 'form' => '990001:obtest01' ) ) );
		$this->assertSame( array( $this->ids['b'], $this->ids['c'] ), $this->ids_of( array( 'after' => '2026-02-01', 'before' => '2026-02-28' ) ) );
		$this->assertSame( array( $this->ids['b'] ), $this->ids_of( array( 'form' => '990001:obtest01', 'after' => '2026-02-15', 'before' => '2026-02-15' ) ) );
		// A value that is not a form key or a date is ignored, not passed to the database.
		$this->assertCount( 3, $this->ids_of( array( 'form' => "1' OR '1'='1", 'after' => '2026-13-45' ) ) );
	}

	public function test_dates_are_checked() {
		$this->assertTrue( Query::is_date( '2026-02-28' ) );
		$this->assertFalse( Query::is_date( '2026-02-30' ) );
		$this->assertFalse( Query::is_date( '28.02.2026' ) );
		$this->assertFalse( Query::is_date( array( '2026-02-28' ) ) );
	}

	public function test_forms_are_listed_with_counts() {
		$forms = array();
		foreach ( Query::get_forms() as $form ) {
			$forms[ $form['key'] ] = $form;
		}
		$this->assertSame( 2, $forms['990001:obtest01']['count'] );
		$this->assertSame( 'OB Manage Test B', $forms['990002:obtest02']['name'] );
	}

	public function test_bulk_actions() {
		$two = array( $this->ids['a'], $this->ids['b'] );

		$this->assertSame( 2, Query::bulk( $two, 'trash' ) );
		$this->assertSame( Query::STATUS_TRASH, Query::get_submission( $this->ids['a'] )['status'] );
		$this->assertSame( $two, $this->ids_of( array( 'status' => 'trash' ) ) );

		$this->assertSame( 2, Query::bulk( $two, 'restore' ) );
		$this->assertSame( Query::STATUS_NEW, Query::get_submission( $this->ids['b'] )['status'] );

		Query::bulk( $two, 'read' );
		$this->assertSame( 1, (int) Query::get_submission( $this->ids['a'] )['is_read'] );
		Query::bulk( $two, 'unread' );
		$this->assertSame( 0, (int) Query::get_submission( $this->ids['a'] )['is_read'] );

		$this->assertSame( 0, Query::bulk( $two, 'drop-table' ), 'An unknown action does nothing.' );
		$this->assertSame( 1, Query::bulk( array( $this->ids['c'], $this->ids['c'], 0 ), 'delete' ), 'Duplicates and zero are left out.' );
		$this->assertNull( Query::get_submission( $this->ids['c'] ) );
	}

	public function test_rest_refuses_visitors_and_subscribers() {
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->request( 'GET', '/submissions' )->get_status() );
		$this->assertSame( 401, $this->request( 'GET', '/submissions/' . $this->ids['a'] )->get_status() );
		$this->assertSame( 401, $this->request( 'DELETE', '/submissions/' . $this->ids['a'], array( 'force' => true ) )->get_status() );

		$user = get_user_by( 'login', 'ob-subscriber' );
		if ( $user ) {
			wp_set_current_user( $user->ID );
			$this->assertSame( 403, $this->request( 'GET', '/submissions' )->get_status() );
			$this->assertSame( 403, $this->request( 'POST', '/submissions/' . $this->ids['a'], array( 'status' => 'trash' ) )->get_status() );
		}
		$this->assertSame( Query::STATUS_NEW, Query::get_submission( $this->ids['a'] )['status'] );
	}

	public function test_rest_lists_shows_changes_and_deletes() {
		wp_set_current_user( 1 );

		$list = $this->request( 'GET', '/submissions', array( 'form' => '990001:obtest01' ) );
		$this->assertSame( 200, $list->get_status() );
		$data = $list->get_data();
		$this->assertSame( 2, $data['total'] );
		$this->assertSame( 'bob@example.com', $data['items'][0]['values']->email, 'Newest first.' );
		$this->assertArrayNotHasKey( 'user_ip', $data['items'][0], 'The list leaves the visitor address out.' );

		$one = $this->request( 'GET', '/submissions/' . $this->ids['a'] )->get_data();
		$this->assertSame( 'ada@example.com', $one['values']->email );
		$this->assertSame( '203.0.113.7', $one['user_ip'] );
		$this->assertFalse( $one['is_read'] );

		$this->assertTrue( $this->request( 'POST', '/submissions/' . $this->ids['a'], array( 'is_read' => true ) )->get_data()['is_read'] );
		$this->assertSame( 'trash', $this->request( 'DELETE', '/submissions/' . $this->ids['a'] )->get_data()['status'] );
		$this->assertSame( 'new', $this->request( 'POST', '/submissions/' . $this->ids['a'], array( 'status' => 'new' ) )->get_data()['status'] );

		$this->assertTrue( $this->request( 'DELETE', '/submissions/' . $this->ids['a'], array( 'force' => true ) )->get_data()['deleted'] );
		$this->assertSame( 404, $this->request( 'GET', '/submissions/' . $this->ids['a'] )->get_status() );

		$this->assertSame( 400, $this->request( 'GET', '/submissions', array( 'after' => 'yesterday' ) )->get_status() );
		$this->assertSame( 400, $this->request( 'GET', '/submissions', array( 'per_page' => 5000 ) )->get_status() );

		$keys = wp_list_pluck( $this->request( 'GET', '/submissions/forms' )->get_data(), 'key' );
		$this->assertContains( '990002:obtest02', $keys );
	}
}
