<?php
/**
 * Email marketing services (F01): every request is answered by the test, nothing leaves the machine.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Actions\Integration;
use OpenBuilder\Widgets\Forms\Actions\Mailing_Services;
use PHPUnit\Framework\TestCase;

/**
 * Minimal stand-in for a submitted form.
 */
class OB_Test_Form_Record {

	public $fields = array();

	public $form_settings = array();

	public function __construct( array $values, array $settings ) {
		foreach ( $values as $id => $value ) {
			$this->fields[ $id ] = array(
				'id'	=> $id,
				'value' => $value,
			);
		}
		$this->form_settings = $settings;
	}

	public function get( $property ) {
		return isset( $this->{$property} ) ? $this->{$property} : null;
	}

	public function get_form_settings( $setting ) {
		return isset( $this->form_settings[ $setting ] ) ? $this->form_settings[ $setting ] : null;
	}

	public function replace_setting_shortcodes( $setting ) {
		return $setting;
	}
}

/**
 * Request shapes, credentials and error handling of the form actions.
 */
class MailingServicesTest extends TestCase {

	/**
	 * Requests the code under test made.
	 *
	 * @var array
	 */
	private $requests = array();

	/**
	 * Answers to give, in order: array( code, body ) or a WP_Error.
	 *
	 * @var array
	 */
	private $answers = array();

	/**
	 * Simulated site-wide keys.
	 *
	 * @var array
	 */
	private $options = array();

	protected function setUp(): void {
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
		foreach ( Mailing_Services::OPTIONS as $names ) {
			foreach ( $names as $name ) {
				add_filter( 'pre_option_elementor_' . $name, array( $this, 'option' ), 10, 2 );
			}
		}
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ), 10 );
		foreach ( Mailing_Services::OPTIONS as $names ) {
			foreach ( $names as $name ) {
				remove_filter( 'pre_option_elementor_' . $name, array( $this, 'option' ), 10 );
			}
		}
		$this->requests = array();
		$this->answers	= array();
		$this->options	= array();
	}

	public function option( $pre, $option ) {
		return isset( $this->options[ $option ] ) ? $this->options[ $option ] : '';
	}

	public function answer( $pre, $args, $url ) {
		$this->requests[] = array(
			'url'	  => $url,
			'method'  => $args['method'],
			'headers' => $args['headers'],
			'body'	  => isset( $args['body'] ) ? $args['body'] : null,
		);
		$answer			  = $this->answers ? array_shift( $this->answers ) : array( 200, array() );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		return array(
			'headers'  => array(),
			'cookies'  => array(),
			'body'	   => wp_json_encode( $answer[1] ),
			'response' => array(
				'code'	  => $answer[0],
				'message' => '',
			),
		);
	}

	private function json( $index ) {
		return json_decode( $this->requests[ $index ]['body'], true );
	}

	private function map( array $pairs ) {
		$rows = array();
		foreach ( $pairs as $remote => $local ) {
			$rows[] = array(
				'remote_id' => $remote,
				'local_id'	=> $local,
			);
		}
		return $rows;
	}

	private function mailchimp_record( array $settings = array() ) {
		return new OB_Test_Form_Record(
			array(
				'email' => 'Ada@Example.com',
				'name'	=> 'Ada',
				'empty' => '',
			),
			$settings + array(
				'mailchimp_api_key_source' => 'default',
				'mailchimp_list'		   => 'abc123',
				'mailchimp_groups'		   => array( 'g1' ),
				'mailchimp_tags'		   => 'news, vip',
				'mailchimp_double_opt_in'  => '',
				'mailchimp_fields_map'	   => $this->map(
					array(
						'email' => 'email',
						'FNAME' => 'name',
						'LNAME' => 'empty',
					)
				),
			)
		);
	}

	public function test_mailchimp_adds_member_with_groups_and_tags() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array(
			array( 200, array( 'tags' => array( array( 'name' => 'news' ) ) ) ),
			array( 204, array() ),
		);

		Mailing_Services::send( 'mailchimp', $this->mailchimp_record() );

		$this->assertCount( 2, $this->requests );
		$this->assertSame( 'PUT', $this->requests[0]['method'] );
		$this->assertSame( 'https://us5.api.mailchimp.com/3.0/lists/abc123/members/' . md5( 'ada@example.com' ), $this->requests[0]['url'] );
		$this->assertSame( 'Basic ' . base64_encode( 'user:sitekey-us5' ), $this->requests[0]['headers']['Authorization'] );

		$body = $this->json( 0 );
		$this->assertSame( 'Ada@Example.com', $body['email_address'] );
		$this->assertSame( 'subscribed', $body['status'] );
		$this->assertSame( 'subscribed', $body['status_if_new'] );
		$this->assertSame( array( 'FNAME' => 'Ada' ), $body['merge_fields'], 'Empty values are not sent.' );
		$this->assertSame( array( 'g1' => true ), $body['interests'] );
		$this->assertSame( array( 'news', 'vip' ), $body['tags'] );

		$this->assertSame( 'POST', $this->requests[1]['method'] );
		$this->assertStringEndsWith( '/tags', $this->requests[1]['url'] );
		$this->assertSame(
			array(
				array( 'name' => 'news', 'status' => 'active' ),
				array( 'name' => 'vip', 'status' => 'active' ),
			),
			$this->json( 1 )['tags']
		);
	}

	public function test_mapped_zero_values_are_sent_but_blank_ones_are_not() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array( array( 200, array() ) );
		$record											  = new OB_Test_Form_Record(
			array(
				'email'	  => 'ada@example.com',
				'age'	  => 0,
				'count'	  => '0',
				'blank'	  => '',
			),
			array(
				'mailchimp_api_key_source' => 'default',
				'mailchimp_list'		   => 'abc123',
				'mailchimp_fields_map'	   => $this->map(
					array(
						'email' => 'email',
						'AGE'	=> 'age',
						'COUNT' => 'count',
						'BLANK' => 'blank',
					)
				),
			)
		);

		Mailing_Services::send( 'mailchimp', $record );

		$this->assertSame( array( 'AGE' => 0, 'COUNT' => '0' ), $this->json( 0 )['merge_fields'] );
	}

	public function test_mailchimp_double_opt_in_asks_a_former_subscriber_to_confirm_again() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array(
			array( 200, array( 'status' => 'unsubscribed' ) ),
			array( 200, array( 'tags' => array() ) ),
		);

		Mailing_Services::send( 'mailchimp', $this->mailchimp_record( array( 'mailchimp_double_opt_in' => 'yes', 'mailchimp_tags' => '' ) ) );

		$this->assertSame( 'GET', $this->requests[0]['method'] );
		$this->assertSame( 'pending', $this->json( 1 )['status'] );
		$this->assertSame( 'pending', $this->json( 1 )['status_if_new'] );
		$this->assertCount( 2, $this->requests, 'No tag request without tags.' );
	}

	public function test_form_can_use_its_own_key() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		Mailing_Services::send( 'mailchimp', $this->mailchimp_record( array( 'mailchimp_api_key_source' => 'custom', 'mailchimp_api_key' => 'formkey-us9', 'mailchimp_tags' => '' ) ) );
		$this->assertStringStartsWith( 'https://us9.api.mailchimp.com/', $this->requests[0]['url'] );
	}

	public function test_missing_or_malformed_key_stops_before_any_request() {
		foreach ( array( '', 'no-datacenter-', 'key-evil.example.com/x' ) as $key ) {
			$this->options['elementor_pro_mailchimp_api_key'] = $key;
			try {
				Mailing_Services::send( 'mailchimp', $this->mailchimp_record() );
				$this->fail( 'Expected a failure for key "' . $key . '".' );
			} catch ( \Exception $e ) {
				$this->assertSame( 'Invalid API key.', $e->getMessage() );
			}
		}
		$this->assertSame( array(), $this->requests );
	}

	public function test_service_error_reaches_the_editor_without_the_key() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array( array( 400, array( 'detail' => 'Bad address' ) ) );
		try {
			Mailing_Services::send( 'mailchimp', $this->mailchimp_record() );
			$this->fail( 'Expected a failure.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 'HTTP 400 Bad address', $e->getMessage() );
		}

		$this->answers = array( new \WP_Error( 'http_request_failed', 'cURL error 6: https://x/?api_key=sitekey-us5' ) );
		try {
			Mailing_Services::send( 'mailchimp', $this->mailchimp_record() );
			$this->fail( 'Expected a failure.' );
		} catch ( \Exception $e ) {
			$this->assertStringNotContainsString( 'sitekey', $e->getMessage() );
		}
	}

	public function test_every_service_needs_an_email_field() {
		foreach ( array( 'mailchimp', 'drip', 'activecampaign', 'getresponse', 'convertkit', 'mailerlite' ) as $service ) {
			try {
				Mailing_Services::send( $service, new OB_Test_Form_Record( array( 'name' => 'Ada' ), array() ) );
				$this->fail( $service . ' accepted a submission without an address.' );
			} catch ( \Exception $e ) {
				$this->assertNotSame( '', $e->getMessage() );
			}
		}
		$this->assertSame( array(), $this->requests );
	}

	public function test_drip() {
		$this->options['elementor_pro_drip_api_token'] = 'driptoken';
		$record										   = new OB_Test_Form_Record(
			array( 'email' => 'ada@example.com', 'city' => 'London' ),
			array(
				'drip_api_token_source' => 'default',
				'drip_account'			=> '4242',
				'tags'					=> 'a, b',
				'drip_custom_fields'	=> 'yes',
				'drip_fields_map'		=> $this->map( array( 'email' => 'email' ) ),
			)
		);
		Mailing_Services::send( 'drip', $record );

		$this->assertSame( 'https://api.getdrip.com/v2/4242/subscribers', $this->requests[0]['url'] );
		$this->assertSame( 'Basic ' . base64_encode( 'driptoken:' ), $this->requests[0]['headers']['Authorization'] );
		$subscriber = $this->json( 0 )['subscribers'][0];
		$this->assertSame( 'ada@example.com', $subscriber['email'] );
		$this->assertSame( array( 'a', 'b' ), $subscriber['tags'] );
		$this->assertSame( array( 'city' => 'London' ), $subscriber['custom_fields'] );
	}

	public function test_activecampaign_and_its_refusal() {
		$this->options['elementor_pro_activecampaign_api_key'] = 'ackey';
		$this->options['elementor_pro_activecampaign_api_url'] = 'https://acme.api-us1.com';
		$record = new OB_Test_Form_Record(
			array( 'email' => 'ada@example.com', 'name' => 'Ada' ),
			array(
				'activecampaign_api_credentials_source' => 'default',
				'activecampaign_list'					=> '7',
				'activecampaign_tags'					=> 'lead',
				'activecampaign_fields_map'				=> $this->map( array( 'email' => 'email', 'first_name' => 'name' ) ),
			)
		);
		$this->answers = array( array( 200, array( 'result_code' => 1 ) ) );
		Mailing_Services::send( 'activecampaign', $record );

		$this->assertStringStartsWith( 'https://acme.api-us1.com/admin/api.php?', $this->requests[0]['url'] );
		$this->assertStringContainsString( 'api_action=contact_sync', $this->requests[0]['url'] );
		$this->assertSame( 'ada@example.com', $this->requests[0]['body']['email'] );
		$this->assertSame( 'Ada', $this->requests[0]['body']['first_name'] );
		$this->assertSame( '7', $this->requests[0]['body']['p[7]'] );
		$this->assertSame( 'lead', $this->requests[0]['body']['tags'] );

		$this->answers = array( array( 200, array( 'result_code' => 0, 'result_message' => 'List not found' ) ) );
		$this->expectExceptionMessage( 'List not found' );
		Mailing_Services::send( 'activecampaign', $record );
	}

	public function test_getresponse_treats_an_existing_contact_as_done() {
		$this->options['elementor_pro_getresponse_api_key'] = 'grkey';
		$record = new OB_Test_Form_Record(
			array( 'email' => 'ada@example.com', 'name' => 'Ada', 'city' => 'London' ),
			array(
				'getresponse_api_key_source' => 'default',
				'getresponse_list'			 => 'LiSt1',
				'getresponse_dayofcycle'	 => '',
				'getresponse_fields_map'	 => $this->map( array( 'email' => 'email', 'name' => 'name', 'pQr' => 'city' ) ),
			)
		);
		$this->answers = array( array( 409, array( 'message' => 'Contact already added' ) ) );
		Mailing_Services::send( 'getresponse', $record );

		$this->assertSame( 'https://api.getresponse.com/v3/contacts', $this->requests[0]['url'] );
		$this->assertSame( 'api-key grkey', $this->requests[0]['headers']['X-Auth-Token'] );
		$body = $this->json( 0 );
		$this->assertSame( array( 'campaignId' => 'LiSt1' ), $body['campaign'] );
		$this->assertSame( 'Ada', $body['name'] );
		$this->assertSame( array( array( 'customFieldId' => 'pQr', 'value' => array( 'London' ) ) ), $body['customFieldValues'] );
		$this->assertArrayNotHasKey( 'dayOfCycle', $body, 'An empty setting must not put the contact on day 0 of an autoresponder.' );
	}

	public function test_convertkit_keeps_the_key_out_of_the_address() {
		$this->options['elementor_pro_convertkit_api_key'] = 'ckkey';
		$record = new OB_Test_Form_Record(
			array( 'email' => 'ada@example.com', 'name' => 'Ada' ),
			array(
				'convertkit_api_key_source' => 'default',
				'convertkit_form'			=> '55',
				'convertkit_tags'			=> array( '1', '2' ),
				'convertkit_fields_map'		=> $this->map( array( 'email' => 'email', 'first_name' => 'name' ) ),
			)
		);
		Mailing_Services::send( 'convertkit', $record );

		$this->assertSame( 'https://api.convertkit.com/v3/forms/55/subscribe', $this->requests[0]['url'] );
		$this->assertSame( array( 'api_key' => 'ckkey', 'email' => 'ada@example.com', 'first_name' => 'Ada', 'tags' => array( '1', '2' ) ), $this->json( 0 ) );
	}

	public function test_mailerlite_classic_and_current_platform() {
		$settings = array(
			'mailerlite_api_key_source' => 'default',
			'mailerlite_group'			=> '99',
			'allow_resubscribe'			=> 'yes',
			'mailerlite_fields_map'		=> $this->map( array( 'email' => 'email', 'name' => 'name', 'city' => 'city' ) ),
		);
		$values	  = array( 'email' => 'ada@example.com', 'name' => 'Ada', 'city' => 'London' );

		$this->options['elementor_pro_mailerlite_api_key'] = str_repeat( 'a', 32 );
		Mailing_Services::send( 'mailerlite', new OB_Test_Form_Record( $values, $settings ) );
		$this->assertSame( 'https://api.mailerlite.com/api/v2/groups/99/subscribers', $this->requests[0]['url'] );
		$this->assertSame( str_repeat( 'a', 32 ), $this->requests[0]['headers']['X-MailerLite-ApiKey'] );
		$this->assertSame( array( 'email' => 'ada@example.com', 'name' => 'Ada', 'fields' => array( 'city' => 'London' ), 'resubscribe' => true ), $this->json( 0 ) );

		$token											   = 'eyJ' . str_repeat( 'a', 60 ) . '.' . str_repeat( 'b', 60 ) . '.' . str_repeat( 'c', 60 );
		$this->options['elementor_pro_mailerlite_api_key'] = $token;
		Mailing_Services::send( 'mailerlite', new OB_Test_Form_Record( $values, $settings ) );
		$this->assertSame( 'https://connect.mailerlite.com/api/subscribers', $this->requests[1]['url'] );
		$this->assertSame( 'Bearer ' . $token, $this->requests[1]['headers']['Authorization'] );
		$this->assertSame( array( 'email' => 'ada@example.com', 'groups' => array( '99' ), 'fields' => array( 'city' => 'London', 'name' => 'Ada' ), 'status' => 'active' ), $this->json( 1 ) );
	}

	public function test_form_action_sends_instead_of_skipping() {
		$this->options['elementor_pro_drip_api_token'] = 'driptoken';
		$definitions								   = Integration::definitions();
		$action										   = new Integration( 'drip', $definitions['drip'] );
		$action->run(
			new OB_Test_Form_Record(
				array( 'email' => 'ada@example.com' ),
				array(
					'drip_api_token_source' => 'default',
					'drip_account'			=> '1',
					'drip_fields_map'		=> $this->map( array( 'email' => 'email' ) ),
				)
			),
			null
		);
		$this->assertCount( 1, $this->requests );
		$this->assertSame( '', $action->skipped );
	}

	public function test_editor_gets_lists_fields_and_groups() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array(
			array( 200, array( 'lists' => array( array( 'id' => 'abc123', 'name' => 'Newsletter' ) ) ) ),
			array( 200, array( 'merge_fields' => array( array( 'tag' => 'FNAME', 'name' => 'First Name', 'required' => false ) ) ) ),
			array( 200, array( 'categories' => array( array( 'id' => 'c1', 'title' => 'Topics' ) ) ) ),
			array( 200, array( 'interests' => array( array( 'id' => 'i1', 'name' => 'Design' ) ) ) ),
		);

		$data = Mailing_Services::editor_data( 'mailchimp', array( 'mailchimp_api_key_source' => 'default', 'list' => 'abc123' ) );

		$this->assertSame( array( 'abc123' => 'Newsletter' ), $data['lists'] );
		$this->assertSame( array( 'email', 'FNAME' ), wp_list_pluck( $data['fields'], 'remote_id' ) );
		$this->assertSame( array( 'i1' => 'Topics - Design' ), $data['groups'] );
	}

	public function test_atomic_form_mailchimp_action() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array( array( 200, array( 'tags' => array() ) ) );

		$class	 = new \ReflectionClass( \OpenBuilder\Widgets\Forms\Atomic\Submit_Handler::class );
		$handler = $class->newInstanceWithoutConstructor();
		$method	 = $class->getMethod( 'action_mailchimp' );
		$method->setAccessible( true );

		$settings = array(
			'mailchimp-audience'   => 'abc123',
			'mailchimp-fields-map' => array(
				array( 'key' => 'email', 'value' => 'mail' ),
				array( 'key' => 'FNAME', 'value' => 'el2' ),
			),
		);
		$result	  = $method->invoke( $handler, array( 'el1' => 'ada@example.com', 'el2' => 'Ada' ), $settings, array( 'cssid_map' => array( 'mail' => 'el1' ) ) );

		$this->assertSame( 'success', $result['status'] );
		$this->assertSame( array( 'FNAME' => 'Ada' ), $this->json( 0 )['merge_fields'] );

		$result = $method->invoke( $handler, array( 'el1' => 'not-an-address' ), $settings, array( 'cssid_map' => array( 'mail' => 'el1' ) ) );
		$this->assertSame( 'failed', $result['status'] );
		$this->assertCount( 1, $this->requests, 'An invalid address is not sent.' );
	}

	public function test_mailchimp_double_opt_in_leaves_a_current_subscriber_alone_and_a_new_one_pending() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';

		// Already subscribed: no "status", so Mailchimp keeps them subscribed.
		$this->answers = array(
			array( 200, array( 'status' => 'subscribed' ) ),
			array( 200, array( 'tags' => array() ) ),
		);
		Mailing_Services::send( 'mailchimp', $this->mailchimp_record( array( 'mailchimp_double_opt_in' => 'yes', 'mailchimp_tags' => '' ) ) );
		$this->assertArrayNotHasKey( 'status', $this->json( 1 ) );
		$this->assertSame( 'pending', $this->json( 1 )['status_if_new'] );

		// Not on the audience yet: the lookup says 404 and the new member is created as pending.
		$this->requests = array();
		$this->answers	= array(
			array( 404, array( 'status' => 404 ) ),
			array( 200, array( 'tags' => array() ) ),
		);
		Mailing_Services::send( 'mailchimp', $this->mailchimp_record( array( 'mailchimp_double_opt_in' => 'yes', 'mailchimp_tags' => '' ) ) );
		$this->assertSame( 'GET', $this->requests[0]['method'] );
		$this->assertArrayNotHasKey( 'status', $this->json( 1 ) );
		$this->assertSame( 'pending', $this->json( 1 )['status_if_new'] );
	}

	public function test_mailchimp_double_opt_in_goes_on_when_the_member_lookup_fails() {
		// The lookup only decides whether a former subscriber is asked again; without it a new member is still pending.
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array(
			array( 500, array() ),
			array( 200, array( 'tags' => array() ) ),
		);
		Mailing_Services::send( 'mailchimp', $this->mailchimp_record( array( 'mailchimp_double_opt_in' => 'yes', 'mailchimp_tags' => '' ) ) );

		$this->assertCount( 2, $this->requests );
		$this->assertSame( 'GET', $this->requests[0]['method'] );
		$this->assertSame( 'PUT', $this->requests[1]['method'] );
		$this->assertSame( 'pending', $this->json( 1 )['status_if_new'] );
		$this->assertArrayNotHasKey( 'status', $this->json( 1 ), 'Never subscribe someone directly when double opt-in is on.' );

		// A rejected key still fails, at the member request.
		$this->requests = array();
		$this->answers	= array( array( 401, array( 'detail' => 'API Key Invalid' ) ), array( 401, array( 'detail' => 'API Key Invalid' ) ) );
		$this->expectExceptionMessage( 'HTTP 401 API Key Invalid' );
		Mailing_Services::send( 'mailchimp', $this->mailchimp_record( array( 'mailchimp_double_opt_in' => 'yes' ) ) );
	}

	public function test_mailchimp_existing_member_keeps_their_tags_when_new_ones_are_added() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array(
			array( 200, array( 'tags' => array( array( 'name' => 'old' ) ) ) ),
			array( 204, array() ),
		);
		Mailing_Services::send( 'mailchimp', $this->mailchimp_record() );

		$this->assertSame(
			array(
				array( 'name' => 'old', 'status' => 'active' ),
				array( 'name' => 'news', 'status' => 'active' ),
				array( 'name' => 'vip', 'status' => 'active' ),
			),
			$this->json( 1 )['tags']
		);
	}

	public function test_mailchimp_tag_request_failure_is_reported() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$this->answers									  = array(
			array( 200, array( 'tags' => array() ) ),
			array( 400, array( 'detail' => 'Tag is invalid' ) ),
		);
		$this->expectExceptionMessage( 'HTTP 400 Tag is invalid' );
		Mailing_Services::send( 'mailchimp', $this->mailchimp_record() );
	}

	public function test_no_service_puts_its_key_into_an_error_message() {
		$cases = array(
			'drip'			 => array( 'elementor_pro_drip_api_token', 'SECRETdrip' ),
			'activecampaign' => array( 'elementor_pro_activecampaign_api_key', 'SECRETac' ),
			'getresponse'	 => array( 'elementor_pro_getresponse_api_key', 'SECRETgr' ),
			'convertkit'	 => array( 'elementor_pro_convertkit_api_key', 'SECRETck' ),
			'mailerlite'	 => array( 'elementor_pro_mailerlite_api_key', 'SECRETml' ),
		);
		$this->options['elementor_pro_activecampaign_api_url'] = 'https://acme.api-us1.com';

		foreach ( $cases as $service => $case ) {
			$this->options[ $case[0] ] = $case[1];
			$settings				   = array(
				$service . '_fields_map' => $this->map( array( 'email' => 'email' ) ),
				'drip_account'			 => '1',
				'activecampaign_list'	 => '1',
				'getresponse_list'		 => 'L1',
				'convertkit_form'		 => '1',
				'mailerlite_group'		 => '1',
			);
			// The transport error holds the address (and with it the key); a refusal body may repeat it.
			foreach ( array( new \WP_Error( 'http_request_failed', 'cURL error 6: https://x/?api_key=' . $case[1] ), array( 401, array( 'message' => 'Unauthorized' ) ) ) as $answer ) {
				$this->answers = array( $answer );
				try {
					Mailing_Services::send( $service, new OB_Test_Form_Record( array( 'email' => 'ada@example.com' ), $settings ) );
					$this->fail( $service . ' did not fail.' );
				} catch ( \Exception $e ) {
					$this->assertStringNotContainsString( $case[1], $e->getMessage(), $service );
				}
			}
		}
	}

	public function test_failures_say_what_the_service_answered() {
		$this->options['elementor_pro_getresponse_api_key'] = 'grkey';
		$this->options['elementor_pro_mailerlite_api_key']	= str_repeat( 'a', 32 );
		$gr = new OB_Test_Form_Record( array( 'email' => 'ada@example.com' ), array( 'getresponse_list' => 'L1', 'getresponse_fields_map' => $this->map( array( 'email' => 'email' ) ) ) );
		$ml = new OB_Test_Form_Record( array( 'email' => 'ada@example.com' ), array( 'mailerlite_group' => '5', 'mailerlite_fields_map' => $this->map( array( 'email' => 'email' ) ) ) );

		$this->answers = array( array( 400, array( 'message' => 'Invalid email address' ) ) );
		try {
			Mailing_Services::send( 'getresponse', $gr );
			$this->fail( 'Expected a failure.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 'HTTP 400 Invalid email address', $e->getMessage() );
			$this->assertSame( 400, $e->getCode() );
		}

		// MailerLite Classic nests its message.
		$this->answers = array( array( 400, array( 'error' => array( 'code' => 1, 'message' => 'Invalid email' ) ) ) );
		try {
			Mailing_Services::send( 'mailerlite', $ml );
			$this->fail( 'Expected a failure.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 'HTTP 400 Invalid email', $e->getMessage() );
		}

		// GetResponse answers 202 with an empty body when it accepts a contact.
		$this->answers = array( array( 202, array() ) );
		Mailing_Services::send( 'getresponse', $gr );
		$this->addToAssertionCount( 1 );
	}

	public function test_mailerlite_resubscribe_is_only_sent_when_asked_for() {
		$values	  = array( 'email' => 'ada@example.com', 'name' => 'Ada' );
		$settings = array(
			'mailerlite_group'		=> '99',
			'mailerlite_fields_map' => $this->map( array( 'email' => 'email', 'name' => 'name' ) ),
		);

		$this->options['elementor_pro_mailerlite_api_key'] = str_repeat( 'a', 32 );
		Mailing_Services::send( 'mailerlite', new OB_Test_Form_Record( $values, $settings ) );
		$this->assertSame( array( 'email' => 'ada@example.com', 'name' => 'Ada' ), $this->json( 0 ) );

		$this->options['elementor_pro_mailerlite_api_key'] = 'eyJ' . str_repeat( 'a', 60 ) . '.' . str_repeat( 'b', 60 ) . '.' . str_repeat( 'c', 60 );
		Mailing_Services::send( 'mailerlite', new OB_Test_Form_Record( $values, $settings ) );
		$this->assertSame(
			array(
				'email'	 => 'ada@example.com',
				'groups' => array( '99' ),
				'fields' => array( 'name' => 'Ada' ),
			),
			$this->json( 1 )
		);
	}

	public function test_editor_gets_the_lists_of_drip_getresponse_and_convertkit() {
		$this->options['elementor_pro_drip_api_token']	   = 'driptoken';
		$this->options['elementor_pro_getresponse_api_key'] = 'grkey';
		$this->options['elementor_pro_convertkit_api_key']  = 'ckkey';

		$this->answers = array( array( 200, array( 'accounts' => array( array( 'id' => 4242, 'name' => 'Shop' ) ) ) ) );
		$data		   = Mailing_Services::editor_data( 'drip', array( 'drip_api_token_source' => 'default' ) );
		$this->assertSame( 'GET', $this->requests[0]['method'] );
		$this->assertSame( 'https://api.getdrip.com/v2/accounts', $this->requests[0]['url'] );
		$this->assertSame( 'Basic ' . base64_encode( 'driptoken:' ), $this->requests[0]['headers']['Authorization'] );
		$this->assertSame( array( '4242' => 'Shop' ), $data['lists'] );

		$this->answers = array(
			array( 200, array( array( 'campaignId' => 'Vx1', 'name' => 'news' ) ) ),
			array( 200, array( array( 'customFieldId' => 'cfA', 'name' => 'city' ) ) ),
		);
		$data		   = Mailing_Services::editor_data( 'getresponse', array( 'getresponse_api_key_source' => 'default' ) );
		$this->assertStringStartsWith( 'https://api.getresponse.com/v3/campaigns', $this->requests[1]['url'] );
		$this->assertStringStartsWith( 'https://api.getresponse.com/v3/custom-fields', $this->requests[2]['url'] );
		$this->assertSame( 'api-key grkey', $this->requests[1]['headers']['X-Auth-Token'] );
		$this->assertSame( array( 'Vx1' => 'news' ), $data['lists'] );
		$this->assertSame( array( 'email', 'name', 'cfA' ), wp_list_pluck( $data['fields'], 'remote_id' ) );

		$this->answers = array(
			array( 200, array( 'forms' => array( array( 'id' => 12, 'name' => 'Landing' ) ) ) ),
			array( 200, array( 'tags' => array( array( 'id' => 7, 'name' => 'vip' ) ) ) ),
		);
		$data		   = Mailing_Services::editor_data( 'convertkit', array( 'convertkit_api_key_source' => 'default' ) );
		$this->assertStringStartsWith( 'https://api.convertkit.com/v3/forms?api_key=ckkey', $this->requests[3]['url'] );
		$this->assertStringStartsWith( 'https://api.convertkit.com/v3/tags?api_key=ckkey', $this->requests[4]['url'] );
		$this->assertSame( array( '12' => 'Landing' ), $data['lists'] );
		$this->assertSame( array( '7' => 'vip' ), $data['tags'] );
	}

	public function test_editor_gets_the_lists_and_fields_of_activecampaign() {
		$this->options['elementor_pro_activecampaign_api_key'] = 'ackey';
		$this->options['elementor_pro_activecampaign_api_url'] = 'https://acme.api-us1.com';
		$this->answers										   = array(
			array( 200, array( '0' => array( 'id' => '3', 'name' => 'Leads' ), 'result_code' => 1 ) ),
			array( 200, array( '0' => array( 'id' => '5', 'title' => 'Company size', 'isrequired' => '1' ), 'result_code' => 1 ) ),
		);

		$data = Mailing_Services::editor_data( 'activecampaign', array( 'activecampaign_api_credentials_source' => 'default' ) );

		$this->assertStringStartsWith( 'https://acme.api-us1.com/admin/api.php?', $this->requests[0]['url'] );
		$this->assertStringContainsString( 'api_action=list_list', $this->requests[0]['url'] );
		$this->assertStringContainsString( 'api_action=list_field_view', $this->requests[1]['url'] );
		$this->assertSame( array( '3' => 'Leads' ), $data['lists'] );
		$this->assertSame( array( 'email', 'first_name', 'last_name', 'phone', 'orgname', 'field[5,0]' ), wp_list_pluck( $data['fields'], 'remote_id' ) );
		$this->assertTrue( $data['fields'][5]['remote_required'] );
	}

	public function test_editor_gets_the_groups_and_fields_of_mailerlite() {
		$this->options['elementor_pro_mailerlite_api_key'] = str_repeat( 'a', 32 );
		$this->answers									   = array(
			array( 200, array( array( 'id' => 555, 'name' => 'Customers' ) ) ),
			array( 200, array( array( 'key' => 'email', 'title' => 'Email' ), array( 'key' => 'city', 'title' => 'City' ) ) ),
		);
		$data = Mailing_Services::editor_data( 'mailerlite', array( 'mailerlite_api_key_source' => 'default' ) );
		$this->assertSame( 'https://api.mailerlite.com/api/v2/groups', $this->requests[0]['url'] );
		$this->assertSame( 'https://api.mailerlite.com/api/v2/fields', $this->requests[1]['url'] );
		$this->assertSame( array( '555' => 'Customers' ), $data['lists'] );
		$this->assertSame( array( 'email', 'name', 'city' ), wp_list_pluck( $data['fields'], 'remote_id' ) );

		$token											   = 'eyJ' . str_repeat( 'a', 60 ) . '.' . str_repeat( 'b', 60 ) . '.' . str_repeat( 'c', 60 );
		$this->options['elementor_pro_mailerlite_api_key'] = $token;
		$this->answers									   = array(
			array( 200, array( 'data' => array( array( 'id' => '9', 'name' => 'Kit group' ) ) ) ),
			array( 200, array( 'data' => array( array( 'key' => 'city', 'name' => 'City' ) ) ) ),
		);
		$data = Mailing_Services::editor_data( 'mailerlite', array( 'mailerlite_api_key_source' => 'default' ) );
		$this->assertStringStartsWith( 'https://connect.mailerlite.com/api/groups', $this->requests[2]['url'] );
		$this->assertStringStartsWith( 'https://connect.mailerlite.com/api/fields', $this->requests[3]['url'] );
		$this->assertSame( 'Bearer ' . $token, $this->requests[2]['headers']['Authorization'] );
		$this->assertSame( array( '9' => 'Kit group' ), $data['lists'] );
		$this->assertSame( array( 'email', 'name', 'city' ), wp_list_pluck( $data['fields'], 'remote_id' ) );
	}

	public function test_drip_error_shows_the_reason_without_the_key() {
		$this->options['elementor_pro_drip_api_token'] = 'driptoken';
		$this->answers								   = array( array( 422, array( 'errors' => array( array( 'code' => 'validation_error', 'message' => 'Email is invalid' ) ) ) ) );
		$record										   = new OB_Test_Form_Record(
			array( 'email' => 'ada@example.com' ),
			array(
				'drip_api_token_source' => 'default',
				'drip_account'			=> '4242',
				'drip_fields_map'		=> $this->map( array( 'email' => 'email' ) ),
			)
		);
		try {
			Mailing_Services::send( 'drip', $record );
			$this->fail( 'Expected a failure.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 'HTTP 422 Email is invalid', $e->getMessage() );
			$this->assertStringNotContainsString( 'driptoken', $e->getMessage() );
		}
	}

	public function test_editor_request_stops_on_a_rejected_key_and_a_bad_address() {
		$this->answers = array( array( 401, array( 'title' => 'API Key Invalid', 'detail' => 'Your API key may be invalid' ) ) );
		try {
			Mailing_Services::editor_data( 'mailchimp', array( 'mailchimp_api_key_source' => 'custom', 'mailchimp_api_key' => 'k-us1' ) );
			$this->fail( 'Expected a failure.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 'HTTP 401 Your API key may be invalid', $e->getMessage() );
		}

		$this->requests = array();
		try {
			Mailing_Services::editor_data( 'activecampaign', array( 'activecampaign_api_credentials_source' => 'custom', 'activecampaign_api_key' => 'k', 'activecampaign_api_url' => 'javascript:alert(1)' ) );
			$this->fail( 'Expected a failure.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 'Invalid API URL.', $e->getMessage() );
		}
		$this->assertSame( array(), $this->requests );
	}

	public function test_atomic_form_mailchimp_double_opt_in_tags_and_failure() {
		$this->options['elementor_pro_mailchimp_api_key'] = 'sitekey-us5';
		$class	 = new \ReflectionClass( \OpenBuilder\Widgets\Forms\Atomic\Submit_Handler::class );
		$handler = $class->newInstanceWithoutConstructor();
		$method	 = $class->getMethod( 'action_mailchimp' );
		$method->setAccessible( true );
		$settings = array(
			'mailchimp-audience'		=> 'abc123',
			'mailchimp-tags'			=> 'atomic, web',
			'mailchimp-groups'			=> array( 'g1' ),
			'mailchimp-double-opt-in'	=> true,
			'mailchimp-fields-map'		=> array( array( 'key' => 'email', 'value' => 'el1' ) ),
		);

		$this->answers = array( array( 404, array() ), array( 200, array( 'tags' => array( array( 'name' => 'atomic' ), array( 'name' => 'web' ) ) ) ) );
		$result		   = $method->invoke( $handler, array( 'el1' => 'ada@example.com' ), $settings, array() );
		$this->assertSame( 'success', $result['status'] );
		$this->assertSame( 'GET', $this->requests[0]['method'] );
		$this->assertSame( 'pending', $this->json( 1 )['status_if_new'] );
		$this->assertSame( array( 'atomic', 'web' ), $this->json( 1 )['tags'] );
		$this->assertSame( array( 'g1' => true ), $this->json( 1 )['interests'] );

		$this->answers = array( array( 404, array() ), array( 400, array( 'detail' => 'Member Exists' ) ) );
		$result		   = $method->invoke( $handler, array( 'el1' => 'ada@example.com' ), $settings, array() );
		$this->assertSame( 'failed', $result['status'] );
	}
}
