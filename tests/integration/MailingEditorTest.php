<?php
/**
 * The form editor's data for the mailing services (M03): Pro's "pro_forms_panel_action_data" contract,
 * document-specific authorization, field types and ActiveCampaign's logical failures. Every outbound
 * request is answered by the test (pre_http_request); nothing leaves the machine.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Actions\Mailing_Services;
use OpenBuilder\Widgets\Forms\Module;
use PHPUnit\Framework\TestCase;

/**
 * Editor lookups.
 */
class MailingEditorTest extends TestCase {

	/**
	 * Requests the code under test made.
	 *
	 * @var array
	 */
	private $requests = array();

	/**
	 * Answers to give, in order: array( code, body array or raw string ) or a WP_Error.
	 *
	 * @var array
	 */
	private $answers = array();

	/**
	 * Posts created by a test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Users created by a test.
	 *
	 * @var int[]
	 */
	private $users = array();

	protected function setUp(): void {
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		$_POST = array();
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 10 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		$this->posts    = array();
		$this->users    = array();
		$this->requests = array();
		$this->answers  = array();
		$_POST          = array();
		$_REQUEST       = array();
		wp_set_current_user( 0 );
	}

	public function die_handler() {
		return function () {
			throw new Error( 'wp_die' ); // Not an Exception: the code under test catches those, a real wp_die ends the request.
		};
	}

	public function answer( $pre, $args, $url ) {
		$this->requests[] = array(
			'url'     => $url,
			'method'  => $args['method'],
			'headers' => $args['headers'],
		);
		$answer           = $this->answers ? array_shift( $this->answers ) : array( 200, array() );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		return array(
			'headers'  => array(),
			'cookies'  => array(),
			'body'     => is_string( $answer[1] ) ? $answer[1] : wp_json_encode( $answer[1] ),
			'response' => array(
				'code'    => $answer[0],
				'message' => '',
			),
		);
	}

	private function user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'ob-editor-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	private function page( $author ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => 'M03 editor test',
				'post_author' => $author,
			)
		);
		$this->assertIsInt( $id );
		$this->posts[] = $id;
		return $id;
	}

	/**
	 * Runs Pro's panel request as the current user.
	 *
	 * @param array $data Request values.
	 * @return array|null
	 */
	private function panel( array $data ) {
		return Module::instance()->forms_panel_action_data( $data );
	}

	/**
	 * Runs the editor's own AJAX handler and returns its JSON answer.
	 *
	 * @param array $post Request values.
	 * @return array|null
	 */
	private function ajax( array $post ) {
		$_POST    = wp_slash(
			$post + array(
				'action' => Mailing_Services::AJAX_ACTION,
				'nonce'  => wp_create_nonce( Mailing_Services::AJAX_ACTION ),
			)
		);
		$_REQUEST = $_POST;
		ob_start();
		try {
			Mailing_Services::ajax_data();
		} catch ( Error $e ) {
			unset( $e );
		}
		return json_decode( ob_get_clean(), true );
	}

	private function admin_page() {
		$admin = $this->user( 'administrator' );
		wp_set_current_user( $admin );
		return $this->page( $admin );
	}

	private function refused( callable $call, $message ) {
		try {
			$call();
		} catch ( \Exception $e ) {
			$this->assertSame( $message, $e->getMessage() );
			return;
		}
		$this->fail( 'Expected the exception: ' . $message );
	}

	/* ------------------------------------------------------------ Pro's contract and its authorization */

	public function test_the_module_registers_pros_ajax_action_only_with_the_premium_hooks_module() {
		$registered = array();
		$ajax       = new class( $registered ) {
			public $names = array();
			public function __construct( &$names ) {
				$this->names = &$names;
			}
			public function register_ajax_action( $name, $callback ) {
				$this->names[ $name ] = $callback;
			}
		};
		Module::instance()->register_ajax_actions( $ajax );
		$expected = \OpenBuilder\Compat\ProHooks::is_active() ? array( 'pro_forms_panel_action_data' => array( Module::instance(), 'forms_panel_action_data' ) ) : array();
		$this->assertSame( $expected, $registered );
		$this->assertSame( ! defined( 'ELEMENTOR_PRO_VERSION' ), (bool) has_action( 'elementor/ajax/register_actions', array( Module::instance(), 'register_ajax_actions' ) ) );
	}

	public function test_pro_format_mailchimp_requests_answer_in_pros_shapes() {
		$page = $this->admin_page();
		$base = array(
			'editor_post_id'     => $page,
			'service'            => 'mailchimp',
			'use_global_api_key' => 'custom',
			'api_key'            => 'secretkey-us5',
		);

		$this->answers = array( array( 200, array( 'lists' => array( array( 'id' => 'abc123', 'name' => 'News' ) ) ) ) );
		$out           = $this->panel( $base + array( 'mailchimp_action' => 'lists' ) );
		$this->assertSame( array( 'lists' => array( '' => 'Select...', 'abc123' => 'News' ) ), $out );
		$this->assertSame( 'https://us5.api.mailchimp.com/3.0/lists?count=999&fields=lists.id,lists.name', $this->requests[0]['url'] );
		$this->assertStringNotContainsString( 'secretkey', wp_json_encode( $out ) );

		$this->answers = array(
			array( 200, array( 'lists' => array( array( 'id' => 'abc123', 'name' => 'News' ) ) ) ),
			array( 200, array( 'merge_fields' => array( array( 'tag' => 'FNAME', 'name' => 'First', 'type' => 'text', 'required' => true ) ) ) ),
			array( 200, array( 'categories' => array( array( 'id' => 'c1', 'title' => 'Topics' ) ) ) ),
			array( 200, array( 'interests' => array( array( 'id' => 'i1', 'name' => 'Design' ) ) ) ),
		);
		$out           = $this->panel( $base + array( 'mailchimp_action' => 'fields', 'mailchimp_list' => 'abc123' ) );
		$this->assertSame( array( 'email', 'FNAME' ), wp_list_pluck( $out['fields'], 'remote_id' ) );
		$this->assertTrue( $out['fields'][1]['remote_required'] );

		$this->answers = array(
			array( 200, array( 'lists' => array() ) ),
			array( 200, array( 'merge_fields' => array() ) ),
			array( 200, array( 'categories' => array( array( 'id' => 'c1', 'title' => 'Topics' ) ) ) ),
			array( 200, array( 'interests' => array( array( 'id' => 'i1', 'name' => 'Design' ) ) ) ),
		);
		$out           = $this->panel( $base + array( 'mailchimp_action' => 'groups', 'mailchimp_list' => 'abc123' ) );
		$this->assertSame( array( 'groups' => array( 'i1' => 'Topics - Design' ) ), $out );

		$this->answers = array(
			array( 200, array( 'lists' => array() ) ),
			array( 200, array( 'merge_fields' => array() ) ),
			array( 200, array( 'categories' => array() ) ),
		);
		$out           = $this->panel( $base + array( 'mailchimp_action' => '', 'mailchimp_list' => 'abc123' ) );
		$this->assertSame( array( 'groups', 'fields' ), array_keys( $out['list_details'] ) );
	}

	public function test_pro_format_requests_of_the_other_services() {
		$page = $this->admin_page();

		$this->answers = array( array( 200, array( 'accounts' => array( array( 'id' => '9', 'name' => 'Shop' ) ) ) ) );
		$out           = $this->panel( array( 'editor_post_id' => $page, 'service' => 'drip', 'api_token' => 'custom', 'custom_api_token' => 'dripkey' ) );
		$this->assertSame( array( 'accounts' => array( '' => 'Select...', '9' => 'Shop' ) ), $out );

		$this->answers = array(
			array( 200, array( '0' => array( 'id' => '3', 'name' => 'Leads' ), 'result_code' => 1 ) ),
			array( 200, array( '0' => array( 'id' => '5', 'title' => 'Plan', 'type' => 'dropdown', 'isrequired' => '1' ), 'result_code' => 1 ) ),
		);
		$out           = $this->panel( array( 'editor_post_id' => $page, 'service' => 'activecampaign', 'api_cred' => 'custom', 'api_key' => 'ackey', 'api_url' => 'https://acme.api-us1.com' ) );
		$this->assertSame( array( '' => 'Select...', '3' => 'Leads' ), $out['lists'] );
		$this->assertContains( 'field[5,0]', wp_list_pluck( $out['fields'], 'remote_id' ) );
		$this->assertSame( 'select', $out['fields'][5]['remote_type'] );

		$this->answers = array( array( 200, array( array( 'campaignId' => 'c9', 'name' => 'Welcome' ) ) ) );
		$out           = $this->panel( array( 'editor_post_id' => $page, 'service' => 'getresponse', 'api_key' => 'custom', 'custom_api_key' => 'grkey', 'getresponse_action' => 'lists' ) );
		$this->assertSame( array( 'lists' => array( '' => 'Select...', 'c9' => 'Welcome' ) ), $out );

		$this->answers = array(
			array( 200, array( array( 'campaignId' => 'c9', 'name' => 'Welcome' ) ) ),
			array( 200, array( array( 'customFieldId' => 'f1', 'name' => 'City', 'type' => 'single_select' ) ) ),
		);
		$out           = $this->panel( array( 'editor_post_id' => $page, 'service' => 'getresponse', 'api_key' => 'custom', 'custom_api_key' => 'grkey', 'getresponse_action' => 'fields' ) );
		$this->assertSame( array( 'email', 'name', 'f1' ), wp_list_pluck( $out['fields'], 'remote_id' ) );
		$this->assertSame( 'select', $out['fields'][2]['remote_type'] );

		$this->answers = array(
			array( 200, array( 'forms' => array( array( 'id' => 12, 'name' => 'Landing' ) ) ) ),
			array( 200, array( 'tags' => array( array( 'id' => 7, 'name' => 'vip' ) ) ) ),
		);
		$out           = $this->panel( array( 'editor_post_id' => $page, 'service' => 'convertkit', 'api_key' => 'custom', 'custom_api_key' => 'ckkey' ) );
		$this->assertSame( array( 'data' ), array_keys( $out ) );
		$this->assertSame( array( '' => 'Select...', '12' => 'Landing' ), $out['data']['forms'] );
		$this->assertSame( array( '' => 'Select...', '7' => 'vip' ), $out['data']['tags'] );

		$this->answers = array(
			array( 200, array( array( 'id' => 555, 'name' => 'Customers' ) ) ),
			array( 200, array( array( 'key' => 'city', 'title' => 'City', 'type' => 'TEXT' ) ) ),
		);
		$out           = $this->panel( array( 'editor_post_id' => $page, 'service' => 'mailerlite', 'api_key' => 'custom', 'custom_api_key' => str_repeat( 'a', 32 ), 'mailerlite_action' => 'groups' ) );
		$this->assertSame( array( '' => 'Select...', '555' => 'Customers' ), $out['groups'] );
		$this->assertSame( 'text', end( $out['fields'] )['remote_type'] );
	}

	public function test_the_global_key_is_used_without_being_sent_or_returned() {
		$page = $this->admin_page();
		add_filter(
			'pre_option_elementor_pro_drip_api_token',
			$filter = function () {
				return 'globalsecret';
			}
		);
		$this->answers = array( array( 200, array( 'accounts' => array() ) ) );
		$out           = $this->panel( array( 'editor_post_id' => $page, 'service' => 'drip', 'api_token' => 'default', 'custom_api_token' => 'ignored' ) );
		remove_filter( 'pre_option_elementor_pro_drip_api_token', $filter );
		$this->assertStringContainsString( base64_encode( 'globalsecret:' ), wp_json_encode( $this->requests[0]['headers'] ) );
		$this->assertStringNotContainsString( 'globalsecret', wp_json_encode( $out ) );
		$this->assertStringNotContainsString( 'ignored', wp_json_encode( $this->requests ) );
	}

	public function test_a_document_the_user_may_not_edit_is_refused_before_any_request() {
		$owner  = $this->user( 'administrator' );
		$page   = $this->page( $owner );
		$data   = array( 'service' => 'drip', 'api_token' => 'custom', 'custom_api_token' => 'k' );
		wp_set_current_user( $this->user( 'subscriber' ) );
		$this->refused( function () use ( $data, $page ) { $this->panel( $data + array( 'editor_post_id' => $page ) ); }, 'Access denied.' );
		wp_set_current_user( $this->user( 'contributor' ) ); // Can edit posts, not other people's pages.
		$this->refused( function () use ( $data, $page ) { $this->panel( $data + array( 'editor_post_id' => $page ) ); }, 'Access denied.' );
		wp_set_current_user( $owner );
		$this->refused( function () use ( $data ) { $this->panel( $data + array( 'editor_post_id' => 99999999 ) ); }, 'Not found.' );
		$this->refused( function () use ( $data ) { $this->panel( $data ); }, 'Not found.' );
		$this->assertSame( array(), $this->requests );
	}

	public function test_missing_values_and_unknown_services_are_refused_like_pro() {
		$page = $this->admin_page();
		$this->refused( function () use ( $page ) { $this->panel( array( 'editor_post_id' => $page ) ); }, 'Service required.' );
		$this->refused( function () use ( $page ) { $this->panel( array( 'editor_post_id' => $page, 'service' => 'nope' ) ); }, 'Action not found.' );
		$this->refused( function () use ( $page ) { $this->panel( array( 'editor_post_id' => $page, 'service' => 'drip', 'api_token' => 'custom' ) ); }, '`api_key` is required.' );
		$this->refused( function () use ( $page ) { $this->panel( array( 'editor_post_id' => $page, 'service' => 'activecampaign', 'api_cred' => 'custom', 'api_key' => 'k' ) ); }, '`api_url` is required.' );
		$this->refused( function () use ( $page ) { $this->panel( array( 'editor_post_id' => $page, 'service' => 'mailchimp', 'use_global_api_key' => 'custom', 'api_key' => 'k-us1', 'mailchimp_action' => 'fields' ) ); }, '`mailchimp_list` is required.' );
		$this->assertNull( $this->panel( array( 'editor_post_id' => $page, 'service' => 'mailpoet' ) ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_a_failing_service_reaches_the_editor_without_the_key() {
		$page          = $this->admin_page();
		$this->answers = array( array( 401, array( 'detail' => 'API key invalid' ) ) );
		try {
			$this->panel( array( 'editor_post_id' => $page, 'service' => 'mailchimp', 'use_global_api_key' => 'custom', 'api_key' => 'topsecret-us5', 'mailchimp_action' => 'lists' ) );
			$this->fail( 'Expected an exception.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 'HTTP 401 API key invalid', $e->getMessage() );
			$this->assertStringNotContainsString( 'topsecret', $e->getMessage() );
		}
	}

	/* ------------------------------------------------------------ The editor's own AJAX handler */

	public function test_the_editor_request_with_a_document_needs_that_document_to_be_editable() {
		$owner = $this->user( 'administrator' );
		$page  = $this->page( $owner );
		$post  = array( 'service' => 'drip', 'source' => 'custom', 'key' => 'dripkey', 'post_id' => $page );

		wp_set_current_user( $this->user( 'contributor' ) ); // Passes edit_posts, but may not edit this page.
		$out = $this->ajax( $post );
		$this->assertFalse( $out['success'] );
		$this->assertSame( array(), $this->requests );

		wp_set_current_user( $owner );
		$this->answers = array( array( 200, array( 'accounts' => array( array( 'id' => '9', 'name' => 'Shop' ) ) ) ) );
		$out           = $this->ajax( $post );
		$this->assertTrue( $out['success'] );
		$this->assertSame( array( '9' => 'Shop' ), $out['data']['lists'] );

		$out = $this->ajax( array( 'post_id' => 99999999 ) + $post );
		$this->assertFalse( $out['success'] );
		$this->assertCount( 1, $this->requests );
	}

	public function test_the_editor_request_without_a_document_still_works_for_editors() {
		wp_set_current_user( $this->user( 'editor' ) );
		$this->answers = array( array( 200, array( 'accounts' => array() ) ) );
		$out           = $this->ajax( array( 'service' => 'drip', 'source' => 'custom', 'key' => 'dripkey' ) );
		$this->assertTrue( $out['success'] );

		wp_set_current_user( $this->user( 'subscriber' ) );
		$out = $this->ajax( array( 'service' => 'drip', 'source' => 'custom', 'key' => 'dripkey' ) );
		$this->assertFalse( $out['success'] );
		$this->assertCount( 1, $this->requests );
	}

	/* ------------------------------------------------------------ Field types and logical failures */

	public function test_field_types_follow_pros_tables() {
		$expected = array(
			'text'     => 'text',
			'number'   => 'number',
			'address'  => 'text',
			'phone'    => 'text',
			'date'     => 'text',
			'url'      => 'url',
			'imageurl' => 'url',
			'radio'    => 'radio',
			'dropdown' => 'select',
			'birthday' => 'text',
			'zip'      => 'text',
			'unknown'  => 'text',
		);
		foreach ( $expected as $type => $normal ) {
			$this->assertSame( $normal, Mailing_Services::normalize_type( $type ), $type );
		}
		$this->assertSame( 'text', Mailing_Services::normalize_type( null ) );
	}

	public function test_mailchimp_merge_fields_carry_their_real_types() {
		$this->answers = array(
			array( 200, array( 'lists' => array() ) ),
			array(
				200,
				array(
					'merge_fields' => array(
						array( 'tag' => 'FNAME', 'name' => 'First', 'type' => 'text', 'required' => false ),
						array( 'tag' => 'AGE', 'name' => 'Age', 'type' => 'number', 'required' => false ),
						array( 'tag' => 'SITE', 'name' => 'Site', 'type' => 'url', 'required' => false ),
						array( 'tag' => 'PLAN', 'name' => 'Plan', 'type' => 'dropdown', 'required' => true ),
						array( 'tag' => 'SIZE', 'name' => 'Size', 'type' => 'radio', 'required' => false ),
						array( 'tag' => 'ADDR', 'name' => 'Address', 'type' => 'address', 'required' => false ),
					),
				),
			),
			array( 200, array( 'categories' => array() ) ),
		);
		$data          = Mailing_Services::editor_data( 'mailchimp', array( 'mailchimp_api_key_source' => 'custom', 'mailchimp_api_key' => 'k-us1', 'list' => 'abc123' ) );
		$this->assertSame( array( 'email', 'text', 'number', 'url', 'select', 'radio', 'text' ), wp_list_pluck( $data['fields'], 'remote_type' ) );
		$this->assertSame( array( 'email', 'FNAME', 'AGE', 'SITE', 'PLAN', 'SIZE', 'ADDR' ), wp_list_pluck( $data['fields'], 'remote_id' ) );
	}

	public function test_activecampaign_http_200_with_result_code_0_is_a_failure() {
		$settings = array( 'activecampaign_api_credentials_source' => 'custom', 'activecampaign_api_key' => 'badkey', 'activecampaign_api_url' => 'https://acme.api-us1.com' );

		$bodies = array(
			array( 200, array( 'result_code' => 0, 'result_message' => 'Failed: Access denied: invalid credentials', 'result_output' => 'json' ) ),
			array( 200, '<html>Gateway</html>' ),
			array( 200, array( '0' => array( 'id' => '3', 'name' => 'Leads' ) ) ),
		);
		foreach ( $bodies as $body ) {
			$this->answers = array( $body );
			try {
				Mailing_Services::editor_data( 'activecampaign', $settings );
				$this->fail( 'Expected a failure.' );
			} catch ( \Exception $e ) {
				$this->assertStringNotContainsString( 'badkey', $e->getMessage() );
				$this->assertStringNotContainsString( 'invalid credentials', $e->getMessage() );
			}
		}

		// The lists answer is fine but the custom fields one is refused: nothing half-filled is returned.
		$this->answers = array(
			array( 200, array( '0' => array( 'id' => '3', 'name' => 'Leads' ), 'result_code' => 1 ) ),
			array( 200, array( 'result_code' => 0, 'result_message' => 'You are not authorized to access this file' ) ),
		);
		$this->expectException( \Exception::class );
		Mailing_Services::editor_data( 'activecampaign', $settings );
	}

	public function test_activecampaign_with_nothing_to_list_is_an_empty_answer_not_a_failure() {
		$this->answers = array(
			array( 200, array( 'result_code' => 0, 'result_message' => 'Nothing is returned' ) ),
			array( 200, array( 'result_code' => 0, 'result_message' => 'Nothing is returned' ) ),
		);
		$data          = Mailing_Services::editor_data( 'activecampaign', array( 'activecampaign_api_credentials_source' => 'custom', 'activecampaign_api_key' => 'k', 'activecampaign_api_url' => 'https://acme.api-us1.com' ) );
		$this->assertSame( array(), $data['lists'] );
		$this->assertSame( array( 'email', 'first_name', 'last_name', 'phone', 'orgname' ), wp_list_pluck( $data['fields'], 'remote_id' ) );
	}

	public function test_no_editor_lookup_creates_anything() {
		$page          = $this->admin_page();
		$this->answers = array( array( 200, array( 'lists' => array() ) ) );
		$this->panel( array( 'editor_post_id' => $page, 'service' => 'mailchimp', 'use_global_api_key' => 'custom', 'api_key' => 'k-us1', 'mailchimp_action' => 'lists' ) );
		foreach ( $this->requests as $request ) {
			$this->assertSame( 'GET', $request['method'] );
		}
	}
}
