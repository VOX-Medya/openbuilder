<?php
/**
 * Atomic form developer API written for the premium add-on: custom actions and the `elementor_pro/atomic_forms/*` hooks.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Compat\ProHooks;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

if ( ProHooks::is_active() ) {
	/**
	 * A custom action that records what it received. Extends the premium class name, which ProHooks aliases.
	 */
	class OBA06_Custom_Action extends \ElementorPro\Modules\AtomicForm\Actions\Action_Base {
		public static $calls = array();
		public static $mode  = 'ok';

		public function get_type(): string {
			return 'oba06-crm';
		}

		public function execute( array $form_data, array $widget_settings, array $context ): array {
			self::$calls[] = array( $form_data, $context );
			if ( 'fail' === self::$mode ) {
				return $this->failure( 'CRM said no', array( 'log' => 'CRM detail: quota exceeded' ) );
			}
			if ( 'throw' === self::$mode ) {
				throw new \Exception( 'CRM exploded' );
			}
			if ( 'error' === self::$mode ) {
				return 'not an array'; // A bug in the add-on: a TypeError, which must not take the request down.
			}
			return $this->success( 'Sent to CRM', array( 'log' => 'CRM id 42' ) );
		}
	}
}

/**
 * Registration, order, logs, labels and the relayed filters.
 */
class AtomicFormHooksTest extends TestCase {

	/**
	 * Posts to delete.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Submissions to delete.
	 *
	 * @var int[]
	 */
	private $submissions = array();

	/**
	 * Mails and HTTP requests seen by the doubles.
	 *
	 * @var array
	 */
	private $mails = array();

	/**
	 * Webhook requests.
	 *
	 * @var array
	 */
	private $http = array();

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! ProHooks::is_active() || ! class_exists( \OpenBuilder\Widgets\Forms\Atomic\Submit_Handler::class ) ) {
			$this->markTestSkipped( 'The premium compatibility layer is not running.' );
		}
		if ( ! Query::tables_exist() ) {
			$this->markTestSkipped( 'The submissions tables are missing.' );
		}
		OBA06_Custom_Action::$calls = array();
		OBA06_Custom_Action::$mode  = 'ok';
		$this->reset_runner();
		$this->mails = array();
		$this->http  = array();
		add_filter( 'pre_wp_mail', array( $this, 'mail_double' ), 10, 2 );
		add_filter( 'pre_http_request', array( $this, 'http_double' ), 10, 3 );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		$_POST = array();
	}

	protected function tearDown(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'mail_double' ), 10 );
		remove_filter( 'pre_http_request', array( $this, 'http_double' ), 10 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		foreach ( $this->submissions as $id ) {
			Query::delete_submission( $id );
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->posts       = array();
		$this->submissions = array();
		$this->reset_runner();
		remove_all_actions( 'elementor_pro/atomic_forms/actions/register' );
		remove_all_actions( 'elementor_pro/atomic_forms/form_submitted' );
		foreach ( array( 'spam_check', 'email_headers', 'email_message', 'webhooks/request_args', 'action_log_label' ) as $name ) {
			remove_all_filters( 'elementor_pro/atomic_forms/' . $name );
		}
		$_POST = array();
		wp_set_current_user( 0 );
	}

	public function die_handler() {
		return function () {
			throw new RuntimeException( 'wp_die' );
		};
	}

	/**
	 * Forgets registered actions and lets the registration hook fire again.
	 */
	private function reset_runner() {
		$class = \OpenBuilder\Compat\Pro\AtomicForms\Action_Runner::class;
		foreach ( array( 'actions' => array(), 'initialized' => false ) as $name => $value ) {
			$property = new ReflectionProperty( $class, $name );
			$property->setAccessible( true );
			$property->setValue( null, $value );
		}
	}

	public function mail_double( $pre, $atts ) {
		$this->mails[] = $atts;
		return true;
	}

	public function http_double( $pre, $args, $url ) {
		$this->http[] = array( $url, $args );
		return array(
			'headers'  => array(),
			'body'     => 'ok',
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
		);
	}

	private static function prop( $type, $value ) {
		return array(
			'$$type' => $type,
			'value'  => $value,
		);
	}

	private static function actions( array $types ) {
		return self::prop(
			'string-array',
			array_map(
				function ( $type ) {
					return self::prop( 'string', $type );
				},
				$types
			)
		);
	}

	/**
	 * Submits a form with the given actions.
	 *
	 * @param string[] $types    Actions after submit.
	 * @param array    $settings More form settings.
	 * @return array JSON answer.
	 */
	private function submit( array $types, array $settings = array() ) {
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OBA06 form',
			)
		);
		$this->posts[] = $page;
		update_post_meta( $page, '_elementor_edit_mode', 'builder' );
		$form = array(
			'id'         => 'frm1234',
			'elType'     => 'e-form',
			'settings'   => array_merge( array( 'actions-after-submit' => self::actions( $types ) ), $settings ),
			'elements'   => array(
				array(
					'id'         => 'fld1234',
					'elType'     => 'widget',
					'widgetType' => 'e-form-input',
					'settings'   => array( '_cssid' => self::prop( 'string', 'email' ) ),
					'elements'   => array(),
					'version'    => '0.0',
				),
			),
			'version'    => '0.0',
		);
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'sec1', 'elType' => 'container', 'settings' => array(), 'elements' => array( $form ) ) ) ) ) );
		$_POST = array(
			'action'      => 'elementor_pro_atomic_forms_send_form',
			'_nonce'      => wp_create_nonce( 'elementor_pro_atomic_forms_send_form' ),
			'post_id'     => (string) $page,
			'form_id'     => 'frm1234',
			'form_name'   => 'OBA06',
			'form_fields' => wp_slash(
				array(
					array(
						'id'    => 'email',
						'type'  => 'text',
						'label' => 'Email',
						'name'  => 'email',
						'value' => 'a06@example.test',
					),
				)
			),
		);
		ob_start();
		try {
			( new \OpenBuilder\Widgets\Forms\Atomic\Submit_Handler() )->send();
		} catch ( RuntimeException $e ) {
			unset( $e );
		}
		$answer = json_decode( ob_get_clean(), true );
		if ( isset( $answer['data']['data']['actionResults'] ) ) {
			foreach ( $answer['data']['data']['actionResults'] as $result ) {
				if ( ! empty( $result['submissionId'] ) ) {
					$this->submissions[] = (int) $result['submissionId'];
				}
			}
		}
		return $answer;
	}

	private function register_custom( &$fired = null ) {
		$fired = 0;
		add_action(
			'elementor_pro/atomic_forms/actions/register',
			function ( $runner ) use ( &$fired ) {
				++$fired;
				$runner::register_action( new OBA06_Custom_Action() );
			}
		);
	}

	private static function results( array $answer ) {
		return array_column( $answer['data']['data']['actionResults'], null, 'type' );
	}

	public function test_a_custom_action_registered_on_the_premium_hook_runs_after_the_built_in_ones_in_order() {
		$this->register_custom( $fired );
		$answer = $this->submit( array( 'oba06-crm', 'email', 'collect-submissions' ), array( 'email' => self::prop( 'string', '' ) ) );
		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$types = wp_list_pluck( $answer['data']['data']['actionResults'], 'type' );
		$this->assertSame( 'collect-submissions', $types[0], 'Collect runs first.' );
		$this->assertSame( array( 'collect-submissions', 'oba06-crm', 'email' ), $types, 'The rest keep the saved order.' );
		$results = self::results( $answer );
		$this->assertSame( 'success', $results['oba06-crm']['status'] );
		$this->assertSame( 'Sent to CRM', $results['oba06-crm']['message'] );
		$this->assertArrayNotHasKey( 'log', $results['oba06-crm'], 'The log text is not sent to the visitor.' );

		$this->assertCount( 1, OBA06_Custom_Action::$calls );
		list( $data, $context ) = OBA06_Custom_Action::$calls[0];
		$this->assertSame( 'a06@example.test', $data['email'] );
		$this->assertSame( 'oba06-crm', $context['action_type'] );
		$this->assertSame( 'frm1234', $context['form_id'] );
		$this->assertSame( 'OBA06', $context['form_name'] );
		$this->assertGreaterThan( 0, $context['submission_id'], 'The submission exists before the custom action runs.' );
	}

	public function test_the_registration_hook_fires_once_per_request_however_many_forms_are_submitted() {
		$this->register_custom( $fired );
		$this->submit( array( 'oba06-crm' ) );
		$this->submit( array( 'oba06-crm' ) );
		$this->assertSame( 1, $fired );
		$this->assertCount( 2, OBA06_Custom_Action::$calls );
	}

	public function test_the_registration_hook_does_not_fire_for_forms_that_only_use_built_in_actions() {
		$this->register_custom( $fired );
		$this->submit( array( 'collect-submissions' ) );
		$this->assertSame( 0, $fired );
	}

	public function test_success_and_failure_are_logged_with_the_custom_label_and_the_log_text() {
		$this->register_custom();
		add_filter(
			'elementor_pro/atomic_forms/action_log_label',
			function ( $label, $type ) {
				return 'oba06-crm' === $type ? 'CRM hand-off' : $label;
			},
			10,
			2
		);
		$answer = $this->submit( array( 'collect-submissions', 'oba06-crm' ) );
		$id     = (int) self::results( $answer )['collect-submissions']['submissionId'];
		$log    = Query::get_submission( $id )['log'];
		$this->assertCount( 1, $log );
		$this->assertSame( 'oba06-crm', $log[0]['action_name'] );
		$this->assertSame( 'CRM hand-off', $log[0]['action_label'] );
		$this->assertSame( 'success', $log[0]['status'] );
		$this->assertSame( 'CRM id 42', $log[0]['log'] );

		OBA06_Custom_Action::$mode = 'fail';
		$answer                    = $this->submit( array( 'collect-submissions', 'oba06-crm' ) );
		$result                    = self::results( $answer )['oba06-crm'];
		$this->assertSame( 'failed', $result['status'] );
		$this->assertSame( 'CRM said no', $result['error'] );
		$this->assertContains( 'oba06-crm', $answer['data']['data']['failedActions'] );
		$this->assertFalse( $answer['data']['data']['allActionsSucceeded'] );
		$log = Query::get_submission( (int) self::results( $answer )['collect-submissions']['submissionId'] )['log'];
		$this->assertSame( 'failed', $log[0]['status'] );
		$this->assertSame( 'CRM detail: quota exceeded', $log[0]['log'], 'The detail is in the log, the visitor sees the error.' );
	}

	public function test_an_exception_or_a_type_error_in_a_custom_action_fails_that_action_only() {
		$this->register_custom();
		foreach ( array( 'throw', 'error' ) as $mode ) {
			OBA06_Custom_Action::$mode = $mode;
			$answer                    = $this->submit( array( 'collect-submissions', 'oba06-crm' ) );
			$results                   = self::results( $answer );
			$this->assertSame( 'failed', $results['oba06-crm']['status'], $mode );
			$this->assertSame( 'success', $results['collect-submissions']['status'], $mode );
		}
	}

	public function test_a_type_nobody_registered_is_invalid() {
		$this->register_custom();
		$answer = $this->submit( array( 'collect-submissions', 'oba06-unknown' ) );
		$this->assertSame( 'failed', self::results( $answer )['oba06-unknown']['status'] );
		$this->assertStringContainsString( 'Invalid action type', self::results( $answer )['oba06-unknown']['error'] );
	}

	public function test_the_premium_class_names_answer_with_open_builder_classes() {
		$this->assertTrue( is_subclass_of( OBA06_Custom_Action::class, \OpenBuilder\Compat\Pro\AtomicForms\Action_Base::class ) );
		$this->assertTrue( class_exists( '\ElementorPro\Modules\AtomicForm\Actions\Action_Runner' ) );
		$this->assertSame( 'email', \ElementorPro\Modules\AtomicForm\Actions\Action_Type::normalize_email_actions( 'email_2' ) );
		$this->assertTrue( \ElementorPro\Modules\AtomicForm\Actions\Action_Type::is_valid( 'mailchimp' ) );
		$this->assertFalse( \ElementorPro\Modules\AtomicForm\Actions\Action_Type::is_valid( 'oba06-crm' ) );
		$presenter = new \ElementorPro\Modules\AtomicForm\Actions\Action_Log_Presenter( 'x', 'X label' );
		$this->assertSame( 'X label', $presenter->get_label() );
		$this->assertSame( 'x', $presenter->get_name() );
	}

	public function test_the_spam_check_filter_receives_pros_five_arguments_and_can_reject() {
		$seen = array();
		add_filter(
			'elementor_pro/atomic_forms/spam_check',
			function ( $spam, $fields, $settings, $post_id, $data ) use ( &$seen ) {
				$seen[] = func_get_args();
				return true;
			},
			10,
			5
		);
		$answer = $this->submit( array( 'collect-submissions' ) );
		$this->assertFalse( $answer['success'], 'A flagged post is refused.' );
		$this->assertCount( 1, $seen, 'The callback ran once.' );
		$this->assertFalse( $seen[0][0] );
		$this->assertSame( 'email', $seen[0][1][0]['id'], 'The raw posted fields.' );
		$this->assertIsArray( $seen[0][2] );
		$this->assertSame( $this->posts[0], (int) $seen[0][3] );
		$this->assertSame( 'a06@example.test', $seen[0][4]['email'] );
	}

	public function test_the_email_headers_and_message_filters_change_the_mail_once() {
		$calls = array( 'headers' => 0, 'message' => 0 );
		add_filter(
			'elementor_pro/atomic_forms/email_headers',
			function ( $headers, $data, $settings ) use ( &$calls ) {
				++$calls['headers'];
				$headers[] = 'X-OBA06: yes';
				return $headers;
			},
			10,
			3
		);
		add_filter(
			'elementor_pro/atomic_forms/email_message',
			function ( $message, $data, $settings ) use ( &$calls ) {
				++$calls['message'];
				return $message . ' [OBA06 footer]';
			},
			10,
			3
		);
		$this->submit( array( 'email' ) );
		$this->assertSame( array( 'headers' => 1, 'message' => 1 ), $calls );
		$this->assertCount( 1, $this->mails );
		$this->assertContains( 'X-OBA06: yes', (array) $this->mails[0]['headers'] );
		$this->assertStringContainsString( '[OBA06 footer]', $this->mails[0]['message'] );
	}

	public function test_the_webhook_request_args_filter_receives_four_arguments_and_changes_the_request() {
		$seen = array();
		add_filter(
			'elementor_pro/atomic_forms/webhooks/request_args',
			function ( $args, $data, $settings, $context ) use ( &$seen ) {
				$seen[]                    = array( $data, $context );
				$args['headers']['X-OBA06'] = 'hook';
				return $args;
			},
			10,
			4
		);
		$answer = $this->submit( array( 'webhook' ), array( 'webhook_url' => self::prop( 'string', 'https://example.com/oba06' ) ) );
		$this->assertSame( 'success', self::results( $answer )['webhook']['status'], wp_json_encode( $answer ) );
		$this->assertCount( 1, $seen );
		$this->assertSame( 'frm1234', $seen[0][1]['form_id'] );
		$this->assertCount( 1, $this->http );
		$this->assertSame( 'hook', $this->http[0][1]['headers']['X-OBA06'] );
	}

	public function test_form_submitted_fires_the_premium_action_with_the_module_once() {
		$args = array();
		add_action(
			'elementor_pro/atomic_forms/form_submitted',
			function ( ...$received ) use ( &$args ) {
				$args[] = $received;
			}
		);
		$module = new \OpenBuilder\Widgets\Forms\Atomic\Module();
		do_action( 'openbuilder/forms/atomic/form_submitted', $module );
		$this->assertCount( 1, $args );
		$this->assertSame( $module, $args[0][0] );
	}

	public function test_nothing_is_relayed_or_registered_while_the_layer_stands_down() {
		$active = new ReflectionProperty( ProHooks::class, 'active' );
		$active->setAccessible( true );
		$this->register_custom( $fired );
		$filtered = 0;
		add_filter(
			'elementor_pro/atomic_forms/spam_check',
			function ( $spam ) use ( &$filtered ) {
				++$filtered;
				return $spam;
			}
		);
		$active->setValue( null, false );
		try {
			$this->assertNull( ProHooks::atomic_action( 'oba06-crm' ) );
			$this->assertFalse( apply_filters( 'openbuilder/forms/atomic/spam_check', false, array(), array(), 1, array() ) );
			$this->assertSame( 0, $filtered );
			$this->assertSame( 0, $fired );
		} finally {
			$active->setValue( null, true );
		}
	}
}
