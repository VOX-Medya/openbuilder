<?php
/**
 * The "Validate API Key" buttons of the integrations settings page: every outbound request is
 * answered by the test (pre_http_request), nothing leaves the machine and no subscriber is created.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Actions\Credential_Validator;
use OpenBuilder\Widgets\Forms\Actions\Mailing_Services;
use PHPUnit\Framework\TestCase;

/**
 * Pro's AJAX contract (action names, nonce, typed values), capabilities, the read-only requests and
 * the answers of the validator.
 */
class MailingValidationTest extends TestCase {

	/**
	 * Requests the check made.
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
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		$this->users     = array();
		$this->requests  = array();
		$this->answers   = array();
		$_POST           = array();
		$_REQUEST        = array();
		wp_set_current_user( 0 );
	}

	/**
	 * wp_die ends an AJAX answer; in the test it becomes an exception, like in the browser.
	 */
	public function die_handler() {
		return function () {
			throw new RuntimeException( 'wp_die' );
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
				'user_login' => 'ob-validate-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	/**
	 * Runs the handler of a service and returns its JSON answer (null when wp_die stopped it first).
	 *
	 * @param string      $service Service.
	 * @param array       $post    Typed values (api_key, api_url).
	 * @param string|null $nonce   Nonce; null creates the right one for the current user.
	 */
	private function call( $service, array $post, $nonce = null ) {
		if ( ! get_current_user_id() ) {
			wp_set_current_user( $this->user( 'administrator' ) );
		}
		$post['_nonce'] = null === $nonce ? wp_create_nonce( Mailing_Services::OPTIONS[ $service ]['key'] ) : $nonce;
		$_POST          = wp_slash( $post );
		$_REQUEST       = $_POST;

		ob_start();
		try {
			Credential_Validator::handle( $service );
		} catch ( RuntimeException $e ) {
			unset( $e );
		}
		return json_decode( ob_get_clean(), true );
	}

	public function test_it_hooks_one_prefixed_action_per_service() {
		$expected = array(
			'mailchimp'      => 'openbuilder_pro_mailchimp_api_key_validate',
			'drip'           => 'openbuilder_pro_drip_api_token_validate',
			'activecampaign' => 'openbuilder_pro_activecampaign_api_key_validate',
			'getresponse'    => 'openbuilder_pro_getresponse_api_key_validate',
			'convertkit'     => 'openbuilder_pro_convertkit_api_key_validate',
			'mailerlite'     => 'openbuilder_pro_mailerlite_api_key_validate',
		);
		Credential_Validator::register();
		foreach ( $expected as $service => $action ) {
			$this->assertSame( $action, Credential_Validator::action( $service ) );
			$this->assertNotFalse( has_action( 'wp_ajax_' . $action ), $action );
			$this->assertFalse( has_action( 'wp_ajax_nopriv_' . $action ), $action . ' is for logged-in users only.' );
		}
	}

	public function test_the_integrations_tab_gets_one_button_per_service_like_pros() {
		wp_set_current_user( $this->user( 'administrator' ) );
		$sections = array();
		$settings = new class( $sections ) {
			public $sections;
			public function __construct( &$sections ) {
				$this->sections = &$sections;
			}
			public function add_section( $tab, $id, $args ) {
				$this->sections[ $id ] = array( $tab, $args );
			}
		};
		Mailing_Services::register_settings( $settings );

		$this->assertArrayHasKey( 'openbuilder_mailing_services', $sections );
		$this->assertSame( \Elementor\Settings::TAB_INTEGRATIONS, $sections['openbuilder_mailing_services'][0] );
		$fields = $sections['openbuilder_mailing_services'][1]['fields'];

		foreach ( Mailing_Services::OPTIONS as $service => $names ) {
			$field = $fields[ 'ob_' . $service . '_validate' ];
			$this->assertSame( 'raw_html', $field['field_args']['type'], $service );
			$html = $field['field_args']['html'];
			$this->assertStringContainsString( 'id="elementor_' . $names['key'] . '_button"', $html, $service );
			$this->assertStringContainsString( 'data-action="openbuilder_' . $names['key'] . '_validate"', $html, $service );
			$this->assertStringContainsString( 'data-nonce="' . wp_create_nonce( $names['key'] ) . '"', $html, $service );
			$this->assertStringContainsString( 'class="button elementor-button-spinner"', $html, $service );
			$this->assertStringContainsString( 'data-key-field="elementor_' . $names['key'] . '"', $html, $service );
			// The button follows its own key (and URL) field.
			$order = array_keys( $fields );
			$this->assertSame( 1, array_search( 'ob_' . $service . '_validate', $order, true ) - array_search( isset( $names['url'] ) ? $names['url'] : $names['key'], $order, true ), $service );
		}
		$this->assertStringContainsString( 'data-url-field="elementor_pro_activecampaign_api_url"', $fields['ob_activecampaign_validate']['field_args']['html'] );
	}

	public function test_a_request_without_or_with_a_wrong_nonce_is_refused() {
		wp_set_current_user( $this->user( 'administrator' ) );

		// No nonce at all.
		$_POST = array( 'api_key' => 'key-us1' );
		$_REQUEST = $_POST;
		ob_start();
		try {
			Credential_Validator::handle( 'mailchimp' );
			$this->fail( 'Expected a refusal.' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( '', ob_get_clean(), 'Nothing is answered without a nonce.' );
		}

		// A forged nonce, and the nonce of another service.
		foreach ( array( 'not-the-nonce', wp_create_nonce( Mailing_Services::OPTIONS['drip']['key'] ) ) as $nonce ) {
			$_POST = array(
				'api_key' => 'key-us1',
				'_nonce'  => $nonce,
			);
			$_REQUEST = $_POST;
			ob_start();
			try {
				Credential_Validator::handle( 'mailchimp' );
				$this->fail( 'Expected a refusal.' );
			} catch ( RuntimeException $e ) {
				$this->assertSame( '', ob_get_clean() );
			}
		}

		$this->assertSame( array(), $this->requests, 'No service is contacted.' );
	}

	public function test_users_without_manage_options_are_refused_even_with_a_valid_nonce() {
		wp_set_current_user( $this->user( 'editor' ) );
		$json = $this->call( 'mailchimp', array( 'api_key' => 'key-us1' ) );

		$this->assertFalse( $json['success'] );
		$this->assertSame( 'Permission denied', $json['data'] );
		$this->assertSame( array(), $this->requests, 'No service is contacted.' );
	}

	public function test_an_anonymous_visitor_is_refused() {
		wp_set_current_user( 0 );
		$_POST = array(
			'api_key' => 'key-us1',
			'_nonce'  => wp_create_nonce( Mailing_Services::OPTIONS['mailchimp']['key'] ),
		);
		$_REQUEST = $_POST;
		ob_start();
		try {
			Credential_Validator::handle( 'mailchimp' );
		} catch ( RuntimeException $e ) {
			unset( $e );
		}
		$json = json_decode( ob_get_clean(), true );

		$this->assertTrue( null === $json || empty( $json['success'] ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_empty_or_malformed_keys_fail_before_any_request() {
		foreach ( array_keys( Mailing_Services::OPTIONS ) as $service ) {
			foreach ( array( array(), array( 'api_key' => '' ), array( 'api_key' => '   ' ), array( 'api_key' => "ab\r\nX-Evil: 1" ), array( 'api_key' => 'has space' ), array( 'api_key' => array( 'x' ) ), array( 'api_key' => str_repeat( 'a', 3000 ) ) ) as $post ) {
				$json = $this->call( $service, $post + array( 'api_url' => 'https://acme.api-us1.com' ) );
				$this->assertFalse( $json['success'], $service . ' ' . wp_json_encode( $post ) );
				$this->assertSame( 'Invalid API key.', $json['data']['message'], $service );
			}
		}
		// A Mailchimp key needs its data centre.
		$json = $this->call( 'mailchimp', array( 'api_key' => 'nodatacentre' ) );
		$this->assertFalse( $json['success'] );
		$this->assertSame( 'Invalid API key.', $json['data']['message'] );
		$this->assertSame( array(), $this->requests );
	}

	public function test_every_service_is_checked_with_one_authenticated_read() {
		$calls = array(
			'mailchimp'      => array( 'typed-us2', array( 'https://us2.api.mailchimp.com/3.0/lists?count=1' ) ),
			'drip'           => array( 'driptoken', array( 'https://api.getdrip.com/v2/accounts' ) ),
			'activecampaign' => array( 'ackey', array( 'https://acme.api-us1.com/admin/api.php?', 'api_action=list_list', 'api_key=ackey' ) ),
			'getresponse'    => array( 'grkey', array( 'https://api.getresponse.com/v3/campaigns?perPage=1' ) ),
			'convertkit'     => array( 'ckkey', array( 'https://api.convertkit.com/v3/forms?api_key=ckkey' ) ),
			'mailerlite'     => array( str_repeat( 'a', 32 ), array( 'https://api.mailerlite.com/api/v2/groups' ) ),
		);
		$headers = array(
			'mailchimp'   => array( 'Authorization', 'Basic ' . base64_encode( 'user:typed-us2' ) ),
			'drip'        => array( 'Authorization', 'Basic ' . base64_encode( 'driptoken:' ) ),
			'getresponse' => array( 'X-Auth-Token', 'api-key grkey' ),
			'mailerlite'  => array( 'X-MailerLite-ApiKey', str_repeat( 'a', 32 ) ),
		);

		foreach ( $calls as $service => $call ) {
			$this->answers = array( array( 200, 'activecampaign' === $service ? array( 'result_code' => 1 ) : array( 'ok' => true ) ) );
			$json = $this->call( $service, array( 'api_key' => $call[0], 'api_url' => 'https://acme.api-us1.com' ), null );
			$this->assertTrue( $json['success'], $service );
			$this->assertCount( 1, $this->requests, $service );
			$request = $this->requests[0];
			$this->assertSame( 'GET', $request['method'], $service . ' is only read, never written.' );
			foreach ( $call[1] as $part ) {
				$this->assertStringContainsString( $part, $request['url'], $service );
			}
			if ( isset( $headers[ $service ] ) ) {
				$this->assertSame( $headers[ $service ][1], $request['headers'][ $headers[ $service ][0] ], $service );
			}
			$this->requests = array();
		}

		// A MailerLite token of the current platform is checked against that platform.
		$token = 'eyJ' . str_repeat( 'a', 60 ) . '.' . str_repeat( 'b', 60 ) . '.' . str_repeat( 'c', 60 );
		$this->call( 'mailerlite', array( 'api_key' => $token ) );
		$this->assertSame( 'https://connect.mailerlite.com/api/groups?limit=1', $this->requests[0]['url'] );
		$this->assertSame( 'Bearer ' . $token, $this->requests[0]['headers']['Authorization'] );
	}

	public function test_an_empty_list_is_still_a_valid_key() {
		// GetResponse and MailerLite Classic answer a fresh account with an empty JSON list.
		foreach ( array( 'getresponse', 'mailerlite' ) as $service ) {
			$this->answers = array( array( 200, array() ) );
			$this->assertTrue( $this->call( $service, array( 'api_key' => str_repeat( 'a', 32 ) ) )['success'], $service );
		}
	}

	public function test_activecampaign_needs_its_url() {
		$json = $this->call( 'activecampaign', array( 'api_key' => 'ackey' ) );
		$this->assertFalse( $json['success'] );
		$this->assertSame( 'Invalid API URL.', $json['data']['message'] );
		$this->assertSame( array(), $this->requests );

		$json = $this->call( 'activecampaign', array( 'api_key' => 'ackey', 'api_url' => 'javascript:alert(1)' ) );
		$this->assertFalse( $json['success'] );
		$this->assertSame( array(), $this->requests );
	}

	public function test_a_refusal_shows_the_status_but_not_the_service_message() {
		$this->answers = array( array( 401, array( 'title' => 'API Key Invalid', 'detail' => 'Your API key may be invalid' ) ) );
		$json          = $this->call( 'mailchimp', array( 'api_key' => 'sitekey-us5' ) );

		$this->assertFalse( $json['success'] );
		$this->assertSame( 'The service refused the key (HTTP 401).', $json['data']['message'] );
	}

	public function test_the_activecampaign_result_code_counts_as_a_refusal() {
		foreach ( array( array( 'result_code' => 0, 'result_message' => 'An invalid API key was provided' ), array( 'foo' => 'bar' ) ) as $body ) {
			$this->answers = array( array( 200, $body ) );
			$json          = $this->call( 'activecampaign', array( 'api_key' => 'ackey', 'api_url' => 'https://acme.api-us1.com' ) );

			$this->assertFalse( $json['success'] );
			$this->assertSame( 'The service refused the key.', $json['data']['message'] );
		}
	}

	public function test_an_unreachable_service_fails_with_a_plain_message() {
		foreach ( array_keys( Mailing_Services::OPTIONS ) as $service ) {
			$this->answers = array( new WP_Error( 'http_request_failed', 'cURL error 7: connection refused' ) );
			$json          = $this->call( $service, array( 'api_key' => 'abc-us1', 'api_url' => 'https://acme.api-us1.com' ) );
			$this->assertFalse( $json['success'], $service );
			$this->assertSame( 'The service could not be reached.', $json['data']['message'], $service );
		}
	}

	public function test_a_malformed_answer_is_not_a_verified_key() {
		foreach ( array_keys( Mailing_Services::OPTIONS ) as $service ) {
			foreach ( array( '<html>proxy login</html>', '', 'null' ) as $raw ) {
				$this->answers = array( array( 200, $raw ) );
				$json          = $this->call( $service, array( 'api_key' => 'abc-us1', 'api_url' => 'https://acme.api-us1.com' ) );
				$this->assertFalse( $json['success'], $service . ' ' . $raw );
			}
		}
	}

	/**
	 * No answer of any service, and no transport error, ever shows the key.
	 */
	public function test_no_answer_contains_the_key() {
		$keys = array(
			'mailchimp'      => 'SECRETmc-us1',
			'drip'           => 'SECRETdrip',
			'activecampaign' => 'SECRETac',
			'getresponse'    => 'SECRETgr',
			'convertkit'     => 'SECRETck',
			'mailerlite'     => 'SECRETml',
		);

		foreach ( $keys as $service => $key ) {
			foreach (
				array(
					// The transport error holds the address, and with ConvertKit the address holds the key.
					new WP_Error( 'http_request_failed', 'cURL error 6: could not resolve https://x/?api_key=' . $key ),
					// A refusal body may repeat the key back.
					array( 401, array( 'message' => 'Key ' . $key . ' is invalid' ) ),
					array( 200, array( 'result_code' => 0, 'result_message' => 'Key ' . $key . ' is invalid' ) ),
					array( 200, array( 'echo' => $key ) ),
				) as $answer
			) {
				$this->answers = array( $answer );
				$raw           = $this->call( $service, array( 'api_key' => $key, 'api_url' => 'https://acme.api-us1.com' ) );
				$this->assertStringNotContainsString( $key, wp_json_encode( $raw ), $service );
			}
		}
	}
}
