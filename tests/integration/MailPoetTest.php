<?php
/**
 * MailPoet 2 and 3 form actions (package M01), checked against test doubles of the plugin's API.
 *
 * MailPoet is not installed anywhere. The doubles follow what Pro's `mailpoet.php` and `mailpoet3.php`
 * call: `\MailPoet\API\API::MP( 'v1' )` with getLists(), getSubscriberFields(), addSubscriber(),
 * subscribeToLists() (it throws "This subscriber already exists." for a known address, like the plugin),
 * and `\WYSIJA::get( 'user', 'helper' )->addSubscriber()` / `\WYSIJA::get( 'list', 'model' )->get()`.
 * They are declared inside the tests, which run in separate processes, so no other test sees them.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Actions\Integration;
use OpenBuilder\Widgets\Forms\Actions\Mailing_Services;
use OpenBuilder\Widgets\Forms\Actions\Registry;
use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Module;
use PHPUnit\Framework\TestCase;

/**
 * In-memory MailPoet 3 API.
 */
class OB_Test_MailPoet3_Backend {

	public $lists = array(
		1 => 'M01 list one',
		2 => 'M01 list two',
	);

	public $fields = array(
		array(
			'id'   => 'email',
			'name' => 'Email',
		),
		array(
			'id'   => 'first_name',
			'name' => 'First name',
		),
		array(
			'id'   => 'last_name',
			'name' => 'Last name',
		),
		array(
			'id'   => 'cf_1',
			'name' => 'M01 company',
		),
	);

	/**
	 * Subscribers by lower-case address: array( fields, lists ).
	 *
	 * @var array
	 */
	public $subscribers = array();

	/**
	 * Every call made: array( method, arguments ).
	 *
	 * @var array
	 */
	public $calls = array();

	/**
	 * Exception to throw from addSubscriber() instead of working.
	 *
	 * @var Exception|null
	 */
	public $fail_with = null;

	/**
	 * Message of the "exists" exception (a translated site shows a translated one).
	 *
	 * @var string
	 */
	public $exists_message = 'This subscriber already exists.';

	public function getLists() {
		$out = array();
		foreach ( $this->lists as $id => $name ) {
			$out[] = array(
				'id'   => (string) $id,
				'name' => $name,
			);
		}
		return $out;
	}

	public function getSubscriberFields() {
		return $this->fields;
	}

	public function addSubscriber( array $subscriber, array $list_ids = array(), array $options = array() ) {
		$this->calls[] = array( 'addSubscriber', array( $subscriber, $list_ids ) );
		if ( $this->fail_with ) {
			throw $this->fail_with;
		}
		if ( empty( $subscriber['email'] ) || ! is_email( $subscriber['email'] ) ) {
			throw new \Exception( 'Your email address is invalid!' );
		}
		$key = strtolower( $subscriber['email'] );
		if ( isset( $this->subscribers[ $key ] ) ) {
			throw new \Exception( $this->exists_message );
		}
		foreach ( $list_ids as $id ) {
			if ( ! isset( $this->lists[ (int) $id ] ) ) {
				throw new \Exception( 'The list does not exist.' );
			}
		}
		$this->subscribers[ $key ] = array(
			'fields' => $subscriber,
			'lists'  => array_map( 'intval', $list_ids ),
		);
		return $subscriber;
	}

	public function subscribeToLists( $email, array $list_ids ) {
		$this->calls[] = array( 'subscribeToLists', array( $email, $list_ids ) );
		if ( ! $list_ids ) {
			throw new \Exception( 'Please specify list IDs.' );
		}
		$key = strtolower( $email );
		if ( ! isset( $this->subscribers[ $key ] ) ) {
			throw new \Exception( 'This subscriber does not exist.' );
		}
		$this->subscribers[ $key ]['lists'] = array_values( array_unique( array_merge( $this->subscribers[ $key ]['lists'], array_map( 'intval', $list_ids ) ) ) );
	}

	public function getSubscriber( $email ) {
		$this->calls[] = array( 'getSubscriber', array( $email ) );
		throw new \Exception( 'getSubscriber must not be needed.' );
	}
}

/**
 * In-memory MailPoet 2 (WYSIJA) helpers.
 */
class OB_Test_Wysija_Backend {

	public $users = array();

	public $calls = array();

	public $result = 1;

	public $lists = array(
		array(
			'name'    => 'M01 legacy one',
			'list_id' => 5,
		),
		array(
			'name'    => 'M01 legacy two',
			'list_id' => 6,
		),
	);

	public function addSubscriber( $data ) {
		$this->calls[] = $data;
		$this->users[] = $data;
		return $this->result;
	}

	public function get( $fields = array(), $where = array() ) {
		$this->calls[] = array( 'list-get', $fields, $where );
		return $this->lists;
	}
}

/**
 * Minimal stand-in for a submitted form.
 */
class OB_Test_MailPoet_Record {

	public $fields = array();

	public $form_settings = array();

	public function __construct( array $values, array $settings ) {
		foreach ( $values as $id => $value ) {
			$this->fields[ $id ] = array(
				'id'    => $id,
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
}

/**
 * The MailPoet actions, against the doubles.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class MailPoetTest extends TestCase {

	/**
	 * MailPoet 3 double.
	 *
	 * @var OB_Test_MailPoet3_Backend
	 */
	private $mp3;

	/**
	 * MailPoet 2 double.
	 *
	 * @var OB_Test_Wysija_Backend
	 */
	private $wysija;

	/**
	 * Requests that tried to leave the machine.
	 *
	 * @var string[]
	 */
	private $outbound = array();

	/**
	 * Posts and users to remove.
	 *
	 * @var int[]
	 */
	private $posts = array();

	private $users = array();

	protected function setUp(): void {
		add_filter( 'pre_http_request', array( $this, 'block_http' ), 10, 3 );
		add_filter( 'pre_wp_mail', array( $this, 'block_mail' ), 10, 2 );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		$_POST = array();
	}

	protected function tearDown(): void {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		wp_set_current_user( 0 );
		$_POST = array();
	}

	public function block_http( $pre, $args, $url ) {
		$this->outbound[] = $url;
		return new WP_Error( 'blocked', 'Blocked in test.' );
	}

	public function block_mail( $pre, $atts ) {
		$this->outbound[] = 'mail';
		return true;
	}

	public function die_handler() {
		return function () {
			throw new Error( 'wp_die' ); // Not an Exception: the code under test catches those.
		};
	}

	/**
	 * Declares the MailPoet 3 API class, backed by a fresh double.
	 */
	private function with_mailpoet3() {
		$this->mp3                          = new OB_Test_MailPoet3_Backend();
		$GLOBALS['ob_test_mailpoet3']       = $this->mp3;
		eval( 'namespace MailPoet\API; class API { public static function MP( $version ) { return $GLOBALS["ob_test_mailpoet3"]; } }' ); // phpcs:ignore Squiz.PHP.Eval
	}

	/**
	 * Declares the MailPoet 2 class (WYSIJA), backed by fresh doubles.
	 */
	private function with_mailpoet2() {
		$this->wysija                       = new OB_Test_Wysija_Backend();
		$GLOBALS['ob_test_wysija']          = $this->wysija;
		eval( 'class WYSIJA { public static function get( $name, $type ) { return $GLOBALS["ob_test_wysija"]; } }' ); // phpcs:ignore Squiz.PHP.Eval
	}

	private function map( array $pairs ) {
		$rows = array();
		foreach ( $pairs as $remote => $local ) {
			$rows[] = array(
				'remote_id' => $remote,
				'local_id'  => $local,
			);
		}
		return $rows;
	}

	private function record3( array $values, array $lists = array( '1', '2' ), array $pairs = null ) {
		$pairs = null === $pairs ? array(
			'email'      => 'email',
			'first_name' => 'name',
			'cf_1'       => 'company',
		) : $pairs;
		return new OB_Test_MailPoet_Record(
			$values,
			array(
				'mailpoet3_lists'      => $lists,
				'mailpoet3_fields_map' => $this->map( $pairs ),
			)
		);
	}

	private function record2( array $values, array $lists = array( '5' ) ) {
		return new OB_Test_MailPoet_Record(
			$values,
			array(
				'mailpoet_lists'      => $lists,
				'mailpoet_fields_map' => $this->map(
					array(
						'email'     => 'email',
						'firstname' => 'name',
					)
				),
			)
		);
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

	/* ------------------------------------------------------------------ MailPoet 3 */

	public function test_mailpoet3_new_subscriber_gets_fields_custom_field_and_both_lists() {
		$this->with_mailpoet3();
		$record = $this->record3(
			array(
				'email'   => ' Ada@Example.com ',
				'name'    => 'Ada',
				'company' => 'Analytical Engines',
			)
		);

		Mailing_Services::send( 'mailpoet3', $record );

		$this->assertCount( 1, $this->mp3->subscribers );
		$stored = $this->mp3->subscribers['ada@example.com'];
		$this->assertSame( 'Ada@Example.com', $stored['fields']['email'] );
		$this->assertSame( 'Ada', $stored['fields']['first_name'] );
		$this->assertSame( 'Analytical Engines', $stored['fields']['cf_1'] );
		$this->assertSame( array( 1, 2 ), $stored['lists'] );
		// Pro adds first, with no look-up.
		$this->assertSame( array( 'addSubscriber' ), array_column( $this->mp3->calls, 0 ) );
		$this->assertSame( array(), $this->outbound );
	}

	public function test_mailpoet3_existing_subscriber_is_subscribed_to_the_extra_list_without_a_duplicate() {
		$this->with_mailpoet3();
		Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ada@example.com', 'name' => 'Ada' ), array( '1' ) ) );
		$this->mp3->calls = array();

		// Same address in another case, another name and the second list: no new subscriber.
		Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ADA@example.com', 'name' => 'Other' ), array( '2' ) ) );

		$this->assertCount( 1, $this->mp3->subscribers );
		$stored = $this->mp3->subscribers['ada@example.com'];
		$this->assertSame( array( 1, 2 ), $stored['lists'] );
		$this->assertSame( 'Ada', $stored['fields']['first_name'], 'An existing subscriber keeps their data, like in Pro.' );
		$this->assertSame( array( 'addSubscriber', 'subscribeToLists' ), array_column( $this->mp3->calls, 0 ) );
		$this->assertSame( array( 'ADA@example.com', array( 2 ) ), $this->mp3->calls[1][1] );
	}

	public function test_mailpoet3_a_third_identical_submission_is_harmless() {
		$this->with_mailpoet3();
		$record = $this->record3( array( 'email' => 'ada@example.com' ) );
		Mailing_Services::send( 'mailpoet3', $record );
		Mailing_Services::send( 'mailpoet3', $record );
		Mailing_Services::send( 'mailpoet3', $record );
		$this->assertCount( 1, $this->mp3->subscribers );
		$this->assertSame( array( 1, 2 ), $this->mp3->subscribers['ada@example.com']['lists'] );
	}

	public function test_mailpoet3_translated_exists_message_is_still_recognised() {
		$this->with_mailpoet3();
		$this->mp3->exists_message = 'Dieser Abonnent existiert bereits.';
		add_filter(
			'gettext',
			function ( $translation, $text, $domain ) {
				return ( 'mailpoet' === $domain && 'This subscriber already exists.' === $text ) ? 'Dieser Abonnent existiert bereits.' : $translation;
			},
			10,
			3
		);
		Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ada@example.com' ), array( '1' ) ) );
		Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ada@example.com' ), array( '2' ) ) );
		$this->assertCount( 1, $this->mp3->subscribers );
		$this->assertSame( array( 1, 2 ), $this->mp3->subscribers['ada@example.com']['lists'] );
	}

	public function test_mailpoet3_existing_subscriber_with_no_list_chosen_is_not_an_error() {
		$this->with_mailpoet3();
		Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ada@example.com' ), array() ) );
		Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ada@example.com' ), array() ) );
		$this->assertCount( 1, $this->mp3->subscribers );
	}

	public function test_mailpoet3_invalid_or_missing_email_never_reaches_the_plugin() {
		$this->with_mailpoet3();
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'not-an-address' ) ) );
			},
			'The email address is not valid.'
		);
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => '', 'name' => 'Ada' ) ) );
			},
			'Integration requires an email field.'
		);
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet3', $this->record3( array( 'name' => 'Ada' ), array( '1' ), array( 'first_name' => 'name' ) ) );
			},
			'Integration requires an email field.'
		);
		$this->assertSame( array(), $this->mp3->calls );
		$this->assertSame( array(), $this->mp3->subscribers );
	}

	public function test_mailpoet3_other_plugin_exceptions_are_passed_on_not_swallowed() {
		$this->with_mailpoet3();
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ada@example.com' ), array( '99' ) ) );
			},
			'The list does not exist.'
		);
		$this->assertSame( array(), $this->mp3->subscribers, 'A refused add must not leave a subscriber behind.' );
		$this->assertNotContains( 'subscribeToLists', array_column( $this->mp3->calls, 0 ) );
	}

	public function test_mailpoet3_plugin_missing_is_reported_without_calling_anything() {
		$this->assertFalse( class_exists( '\MailPoet\API\API', false ) );
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet3', $this->record3( array( 'email' => 'ada@example.com' ) ) );
			},
			'MailPoet is not active.'
		);
		$this->refused(
			function () {
				Mailing_Services::editor_data( 'mailpoet3', array() );
			},
			'MailPoet is not active.'
		);
	}

	public function test_mailpoet3_editor_data_lists_and_fields_in_pros_order() {
		$this->with_mailpoet3();
		$data = Mailing_Services::editor_data( 'mailpoet3', array() );
		$this->assertSame(
			array(
				'1' => 'M01 list one',
				'2' => 'M01 list two',
			),
			$data['lists']
		);
		$this->assertSame( array( 'first_name', 'last_name', 'email', 'cf_1' ), array_column( $data['fields'], 'remote_id' ) );
		$this->assertSame( 'M01 company', $data['fields'][3]['remote_label'] );
		$this->assertSame( 'email', $data['fields'][2]['remote_type'] );
		$this->assertTrue( $data['fields'][2]['remote_required'] );
		$this->assertFalse( $data['fields'][3]['remote_required'] );
	}

	/* ------------------------------------------------------------------ MailPoet 2 */

	public function test_mailpoet2_sends_pros_payload_with_the_chosen_lists() {
		$this->with_mailpoet2();
		Mailing_Services::send( 'mailpoet', $this->record2( array( 'email' => 'ada@example.com', 'name' => 'Ada' ), array( '5', '6' ) ) );

		$this->assertSame(
			array(
				array(
					'user'      => array(
						'email'     => 'ada@example.com',
						'firstname' => 'Ada',
					),
					'user_list' => array( 'list_ids' => array( '5', '6' ) ),
				),
			),
			$this->wysija->calls
		);
		$this->assertSame( array(), $this->outbound );
	}

	public function test_mailpoet2_invalid_or_missing_email_and_plugin_missing() {
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet', $this->record2( array( 'email' => 'ada@example.com' ) ) );
			},
			'MailPoet is not active.'
		);
		$this->with_mailpoet2();
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet', $this->record2( array( 'email' => 'nope' ) ) );
			},
			'The email address is not valid.'
		);
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet', $this->record2( array( 'name' => 'Ada' ) ) );
			},
			'Integration requires an email field.'
		);
		$this->assertSame( array(), $this->wysija->calls );
	}

	public function test_mailpoet2_plugin_exception_is_passed_on() {
		$this->with_mailpoet2();
		$boom = new class() extends OB_Test_Wysija_Backend {
			public function addSubscriber( $data ) {
				throw new \RuntimeException( 'SQL secret table wp_wysija_user' );
			}
		};
		$GLOBALS['ob_test_wysija'] = $boom;
		$this->refused(
			function () {
				Mailing_Services::send( 'mailpoet', $this->record2( array( 'email' => 'ada@example.com' ) ) );
			},
			'SQL secret table wp_wysija_user'
		);
	}

	public function test_mailpoet2_editor_data_lists_enabled_lists() {
		$this->with_mailpoet2();
		$data = Mailing_Services::editor_data( 'mailpoet', array() );
		$this->assertSame(
			array(
				'5' => 'M01 legacy one',
				'6' => 'M01 legacy two',
			),
			$data['lists']
		);
		$this->assertSame( array( 'firstname', 'lastname', 'email' ), array_column( $data['fields'], 'remote_id' ) );
		$this->assertSame( array( 'list-get', array( 'name', 'list_id' ), array( 'is_enabled' => 1 ) ), $this->wysija->calls[0] );
	}

	/* ------------------------------------------------------------------ Registration */

	public function test_actions_exist_only_while_their_plugin_is_there() {
		$names = array_map(
			function ( $action ) {
				return $action->get_name();
			},
			( new Registry() )->all()
		);
		$this->assertNotContains( 'mailpoet', $names );
		$this->assertNotContains( 'mailpoet3', $names );

		$this->with_mailpoet3();
		$this->with_mailpoet2();
		$names = array_map(
			function ( $action ) {
				return $action->get_name();
			},
			( new Registry() )->all()
		);
		$this->assertContains( 'mailpoet', $names );
		$this->assertContains( 'mailpoet3', $names );
	}

	/* ------------------------------------------------------------------ Whole submission */

	private function reset_registry() {
		$property = new ReflectionProperty( Module::class, 'actions' );
		$property->setAccessible( true );
		$property->setValue( Module::instance(), null );
	}

	/**
	 * Saves a published page with one form that has the MailPoet 3 action.
	 *
	 * @return int Page ID.
	 */
	private function form_page() {
		$data = array(
			array(
				'id'       => 'm01root',
				'elType'   => 'container',
				'settings' => array(),
				'elements' => array(
					array(
						'id'         => 'm01form1',
						'elType'     => 'widget',
						'widgetType' => 'form',
						'settings'   => array(
							'form_name'            => 'M01 form',
							'form_fields'          => array(
								array(
									'_id'         => 'email',
									'custom_id'   => 'email',
									'field_type'  => 'email',
									'field_label' => 'Email',
									'required'    => 'true',
								),
								array(
									'_id'         => 'name',
									'custom_id'   => 'name',
									'field_type'  => 'text',
									'field_label' => 'Name',
								),
							),
							'submit_actions'       => array( 'mailpoet3' ),
							'mailpoet3_lists'      => array( '1', '2' ),
							'mailpoet3_fields_map' => array(
								array(
									'remote_id' => 'email',
									'local_id'  => 'email',
								),
								array(
									'remote_id' => 'first_name',
									'local_id'  => 'name',
								),
							),
						),
						'elements'   => array(),
					),
				),
			),
		);
		$id   = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'M01 mailpoet form',
			)
		);
		$this->assertIsInt( $id );
		$this->posts[] = $id;
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
		return $id;
	}

	/**
	 * Submits the form the way the browser does and returns the JSON answer.
	 *
	 * @param int    $page  Page ID.
	 * @param string $email Address typed by the visitor.
	 * @return array
	 */
	private function submit( $page, $email ) {
		$_POST    = wp_slash(
			array(
				'action'      => Ajax_Handler::ACTION,
				'post_id'     => $page,
				'form_id'     => 'm01form1',
				'form_fields' => array(
					'email' => $email,
					'name'  => 'Ada',
				),
			)
		);
		$_REQUEST = $_POST;
		ob_start();
		try {
			( new ReflectionClass( Ajax_Handler::class ) )->newInstanceWithoutConstructor()->ajax_send_form();
		} catch ( Error $e ) {
			unset( $e );
		}
		return json_decode( ob_get_clean(), true );
	}

	private function user( $role ) {
		$id = wp_insert_user(
			array(
				'user_login' => 'm01-' . wp_generate_uuid4(),
				'user_pass'  => wp_generate_password(),
				'role'       => $role,
			)
		);
		$this->assertIsInt( $id );
		$this->users[] = $id;
		return $id;
	}

	public function test_submission_subscribes_once_and_a_repeat_does_not_duplicate() {
		$this->with_mailpoet3();
		$this->reset_registry();
		$page = $this->form_page();

		$first = $this->submit( $page, 'ada@example.com' );
		$this->assertTrue( $first['success'], wp_json_encode( $first ) );
		$second = $this->submit( $page, 'Ada@Example.com' );
		$this->assertTrue( $second['success'], wp_json_encode( $second ) );

		$this->assertCount( 1, $this->mp3->subscribers );
		$this->assertSame( array( 1, 2 ), $this->mp3->subscribers['ada@example.com']['lists'] );
	}

	public function test_plugin_exception_text_never_reaches_a_visitor_only_an_editor() {
		$this->with_mailpoet3();
		$this->mp3->fail_with = new \RuntimeException( 'DB error: table wp_mailpoet_subscribers is locked' );
		$this->reset_registry();
		$page = $this->form_page();

		// Visitor.
		wp_set_current_user( 0 );
		$visitor = $this->submit( $page, 'ada@example.com' );
		$this->assertFalse( $visitor['success'] );
		$this->assertStringNotContainsString( 'wp_mailpoet', wp_json_encode( $visitor ) );
		$this->assertStringNotContainsString( 'locked', wp_json_encode( $visitor ) );
		$this->assertStringContainsString( 'Your submission failed because of an error.', $visitor['data']['message'] );
		$this->assertStringNotContainsString( 'Only editors see this message', $visitor['data']['message'] );

		// A user who can edit the page sees the reason.
		wp_set_current_user( $this->user( 'administrator' ) );
		$editor = $this->submit( $page, 'ada@example.com' );
		$this->assertFalse( $editor['success'] );
		$this->assertStringContainsString( 'locked', $editor['data']['message'] );
		$this->assertStringContainsString( 'Only editors see this message', $editor['data']['message'] );

		$this->assertSame( array(), $this->mp3->subscribers );
		$this->assertSame( array(), $this->outbound );
	}

	public function test_plugin_disabled_after_the_form_was_saved_skips_the_action_like_pro() {
		// No MailPoet class: the action is not registered, so a saved form that still names it runs nothing
		// (Pro behaves the same) and no plugin name or error text reaches the visitor.
		$this->reset_registry();
		$page    = $this->form_page();
		$visitor = $this->submit( $page, 'ada@example.com' );
		$this->assertStringNotContainsString( 'MailPoet', wp_json_encode( $visitor ) );
		$this->assertSame( array(), $this->outbound );
	}
}
