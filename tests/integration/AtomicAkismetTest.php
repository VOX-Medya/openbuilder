<?php
/**
 * Optional Akismet spam check of the atomic form.
 *
 * Akismet's servers are replaced by a `pre_http_request` double: no real key is used and no request
 * leaves the test. When the Akismet plugin is not loaded, a minimal stand-in class (same method
 * names and return shape as the plugin) is declared, so nothing has to be installed or activated.
 *
 * @package OpenBuilder
 */

use Elementor\Modules\AtomicWidgets\Controls\Section;
use OpenBuilder\Widgets\Forms\Atomic\Akismet as Atomic_Akismet;
use OpenBuilder\Widgets\Forms\Atomic\Module;
use OpenBuilder\Widgets\Forms\Atomic\Submit_Handler;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

if ( ! class_exists( 'Akismet', false ) ) {
	// phpcs:ignore Generic.Files.OneObjectStructurePerFile
	class Akismet {
		public static function get_api_key() {
			return apply_filters( 'akismet_get_api_key', get_option( 'wordpress_api_key' ) );
		}

		public static function http_post( $request, $path ) {
			$response = wp_remote_post( 'https://rest.akismet.com/1.1/' . $path, array( 'body' => add_query_arg( 'api_key', self::get_api_key(), $request ) ) );
			if ( is_wp_error( $response ) ) {
				return array( '', '' );
			}
			return array( wp_remote_retrieve_headers( $response ), wp_remote_retrieve_body( $response ) );
		}
	}
}

/**
 * Props, controls, the check and what is sent.
 */
class AtomicAkismetTest extends TestCase {

	/**
	 * Key before the test.
	 *
	 * @var mixed
	 */
	private $saved_key;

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
	 * Requests the double received.
	 *
	 * @var array[]
	 */
	private $requests = array();

	/**
	 * Akismet's answer: 'true', 'false', 'invalid' or 'down'.
	 *
	 * @var string
	 */
	private $verdict = 'false';

	/**
	 * Mails the double swallowed.
	 *
	 * @var int
	 */
	private $mails = 0;

	/**
	 * Server variables to restore.
	 *
	 * @var array
	 */
	private $server;

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! Module::is_active() || ! Atomic_Akismet::is_available() ) {
			$this->markTestSkipped( 'The atomic form or its Akismet support is not available.' );
		}
		if ( ! Query::tables_exist() ) {
			$this->markTestSkipped( 'The submissions tables are missing.' );
		}
		$this->saved_key = get_option( 'wordpress_api_key', null );
		$this->server    = $_SERVER;
		$this->requests  = array();
		$this->verdict   = 'false';
		$this->mails     = 0;
		add_filter( 'pre_http_request', array( $this, 'http_double' ), 10, 3 );
		add_filter( 'pre_wp_mail', array( $this, 'mail_double' ) );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		$_POST = array();
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'http_double' ), 10 );
		remove_filter( 'pre_wp_mail', array( $this, 'mail_double' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		foreach ( $this->submissions as $id ) {
			Query::delete_submission( $id );
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		null === $this->saved_key ? delete_option( 'wordpress_api_key' ) : update_option( 'wordpress_api_key', $this->saved_key );
		$this->posts       = array();
		$this->submissions = array();
		$_POST             = array();
		$_SERVER           = $this->server;
	}

	public function die_handler() {
		return function () {
			throw new RuntimeException( 'wp_die' );
		};
	}

	public function mail_double() {
		++$this->mails;
		return true;
	}

	/**
	 * The Akismet double.
	 *
	 * @param mixed  $pre  Pre-filter value.
	 * @param array  $args Request arguments.
	 * @param string $url  URL.
	 * @return mixed
	 */
	public function http_double( $pre, $args, $url ) {
		if ( false === strpos( $url, 'rest.akismet.com/1.1/' ) ) {
			return new WP_Error( 'blocked', 'OBA07 test: only the Akismet double answers.' );
		}
		$body = array();
		wp_parse_str( is_array( $args['body'] ) ? http_build_query( $args['body'] ) : (string) $args['body'], $body );
		$this->requests[] = array(
			'url'  => $url,
			'body' => $body,
		);
		if ( 'down' === $this->verdict ) {
			return new WP_Error( 'down', 'unreachable' );
		}
		return array(
			'headers'  => array(),
			'body'     => $this->verdict,
			'response' => array(
				'code'    => 200,
				'message' => '',
			),
			'cookies'  => array(),
		);
	}

	private function key( $on = true ) {
		$on ? update_option( 'wordpress_api_key', 'oba07fakekey' ) : delete_option( 'wordpress_api_key' );
	}

	private static function fields() {
		return array(
			array(
				'id'    => 'name',
				'type'  => 'text',
				'label' => 'Name',
				'value' => 'Ada Lovelace',
			),
			array(
				'id'    => 'email',
				'type'  => 'email',
				'label' => 'Email',
				'value' => 'ada@example.test',
			),
			array(
				'id'    => 'site',
				'type'  => 'url',
				'label' => 'Site',
				'value' => 'https://example.test/ada',
			),
			array(
				'id'    => 'msg',
				'type'  => 'textarea',
				'label' => 'Message',
				'value' => "Hello\nthere",
			),
			array(
				'id'    => 'plan',
				'type'  => 'select',
				'label' => 'Plan',
				'value' => 'oba07-private-select',
			),
			array(
				'id'    => 'pin',
				'type'  => 'hidden',
				'label' => 'Pin',
				'value' => 'oba07-private-hidden',
			),
		);
	}

	public function test_the_prop_exists_only_with_an_api_key_and_the_actions_prop() {
		$akismet = new Atomic_Akismet();
		$schema  = array( 'actions-after-submit' => true );

		$this->key( false );
		$this->assertArrayNotHasKey( 'akismet-enabled', $akismet->register_props( $schema ) );

		$this->key();
		$with = $akismet->register_props( $schema );
		$this->assertArrayHasKey( 'akismet-enabled', $with );
		$this->assertFalse( $with['akismet-enabled']->get_default()['value'] );
		$this->assertArrayNotHasKey( 'akismet-enabled', $akismet->register_props( array( 'other' => true ) ) );
	}

	public function test_the_section_is_added_to_the_form_only_with_an_api_key() {
		$akismet = new Atomic_Akismet();
		$form    = new class() {
			public function get_name() {
				return 'e-form';
			}
		};
		$other   = new class() {
			public function get_name() {
				return 'e-heading';
			}
		};

		$this->key( false );
		$this->assertSame( array(), $akismet->register_controls( array(), $form ) );

		$this->key();
		$controls = $akismet->register_controls( array(), $form );
		$this->assertCount( 1, $controls );
		$this->assertInstanceOf( Section::class, $controls[0] );
		$json = (string) wp_json_encode( $controls );
		$this->assertStringContainsString( 'akismet-enabled', $json );
		$this->assertStringContainsString( 'Akismet spam protection', $json );
		$this->assertSame( array(), $akismet->register_controls( array(), $other ) );
	}

	public function test_the_check_is_hooked_to_the_spam_filter() {
		$this->assertNotFalse( has_filter( 'openbuilder/forms/atomic/spam_check' ) );
		$found = false;
		global $wp_filter;
		foreach ( $wp_filter['openbuilder/forms/atomic/spam_check']->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof Atomic_Akismet ) {
					$found = true;
				}
			}
		}
		$this->assertTrue( $found );
	}

	public function test_nothing_is_sent_when_the_switch_is_off_the_key_is_missing_or_spam_is_already_found() {
		$akismet = new Atomic_Akismet();
		$this->verdict = 'true';

		$this->key();
		$this->assertFalse( $akismet->is_spam( false, self::fields(), array( 'akismet-enabled' => false ), 1 ) );
		$this->assertFalse( $akismet->is_spam( false, self::fields(), array(), 1 ) );
		$this->assertTrue( $akismet->is_spam( true, self::fields(), array( 'akismet-enabled' => true ), 1 ) );

		$this->key( false );
		$this->assertFalse( $akismet->is_spam( false, self::fields(), array( 'akismet-enabled' => true ), 1 ) );
		$this->assertCount( 0, $this->requests );
	}

	public function test_the_verdict_decides_and_a_failing_request_is_not_spam() {
		$akismet  = new Atomic_Akismet();
		$settings = array( 'akismet-enabled' => true );
		$this->key();

		$this->verdict = 'true';
		$this->assertTrue( $akismet->is_spam( false, self::fields(), $settings, 1 ) );
		$this->verdict = 'false';
		$this->assertFalse( $akismet->is_spam( false, self::fields(), $settings, 1 ) );
		$this->verdict = 'invalid';
		$this->assertFalse( $akismet->is_spam( false, self::fields(), $settings, 1 ) );
		$this->verdict = 'down';
		$this->assertFalse( $akismet->is_spam( false, self::fields(), $settings, 1 ) );
		$this->assertGreaterThanOrEqual( 4, count( $this->requests ), "Real Akismet may retry a failed request over plain HTTP." );
		$this->assertStringContainsString( 'rest.akismet.com/1.1/comment-check', $this->requests[0]['url'] );
	}

	public function test_only_text_email_url_and_textarea_values_are_sent() {
		$_SERVER['HTTP_COOKIE']                = 'wordpress_logged_in_x=oba07-cookie';
		$_SERVER['HTTP_AUTHORIZATION']         = 'Bearer oba07-token';
		$_SERVER['PHP_AUTH_USER']              = 'oba07-user';
		$_SERVER['PHP_AUTH_PW']                = 'oba07-pass';
		$_SERVER['HTTP_X_API_KEY']             = 'oba07-key';
		$_SERVER['HTTP_USER_AGENT']            = 'OBA07 agent';
		$_SERVER['HTTP_ACCEPT_LANGUAGE']       = 'en';
		$_SERVER['REMOTE_ADDR']                = '203.0.113.7';
		$_SERVER['DOCUMENT_ROOT']              = '/oba07/private/docroot';
		$_SERVER['SCRIPT_FILENAME']            = '/oba07/private/index.php';
		$akismet = new Atomic_Akismet();
		$this->key();
		$akismet->is_spam( false, self::fields(), array( 'akismet-enabled' => true ), 0 );

		$this->assertCount( 1, $this->requests );
		$body = $this->requests[0]['body'];
		$this->assertSame( 'Ada Lovelace', $body['comment_author'] );
		$this->assertSame( 'ada@example.test', $body['comment_author_email'] );
		$this->assertSame( 'https://example.test/ada', $body['comment_author_url'] );
		$this->assertSame( 'Hello there', str_replace( "\n", ' ', $body['comment_content'] ) );
		$this->assertSame( 'contact-form', $body['comment_type'] );
		$this->assertSame( 'OBA07 agent', $body['user_agent'] );
		$this->assertSame( '203.0.113.7', $body['user_ip'] );

		$sent = (string) wp_json_encode( $body );
		foreach ( array( 'oba07-private-select', 'oba07-private-hidden', 'oba07-cookie', 'oba07-token', 'oba07-user', 'oba07-pass', 'oba07-key', '/oba07/private' ) as $secret ) {
			$this->assertStringNotContainsString( $secret, $sent, $secret );
		}
		foreach ( array( 'HTTP_COOKIE', 'HTTP_AUTHORIZATION', 'PHP_AUTH_USER', 'PHP_AUTH_PW', 'HTTP_X_API_KEY', 'DOCUMENT_ROOT', 'SCRIPT_FILENAME' ) as $name ) {
			$this->assertArrayNotHasKey( $name, $body, $name );
		}
		$this->assertArrayHasKey( 'HTTP_ACCEPT_LANGUAGE', $body );
	}

	public function test_several_text_fields_are_joined_with_their_labels() {
		$akismet = new Atomic_Akismet();
		$mapped  = $akismet->map_fields(
			array(
				array(
					'type'  => 'text',
					'label' => 'First',
					'value' => 'Ada',
				),
				array(
					'type'  => 'text',
					'label' => '',
					'value' => 'Lovelace',
				),
				'not a field',
			)
		);
		$this->assertSame( 'First: Ada | Field: Lovelace', $mapped['comment_author'] );
		$this->assertSame( '', $mapped['comment_content'] );
	}

	public function test_the_parameters_can_be_filtered() {
		$akismet = new Atomic_Akismet();
		$strip   = function ( $params ) {
			unset( $params['user_agent'], $params['HTTP_ACCEPT_LANGUAGE'] );
			$params['oba07'] = 'x';
			return $params;
		};
		$_SERVER['HTTP_USER_AGENT'] = 'OBA07 agent';
		add_filter( 'openbuilder/forms/atomic/akismet_params', $strip );
		$params = $akismet->build_params( array( 'comment_content' => 'hi' ), 0 );
		remove_filter( 'openbuilder/forms/atomic/akismet_params', $strip );
		$this->assertArrayNotHasKey( 'user_agent', $params );
		$this->assertSame( 'x', $params['oba07'] );
	}

	/**
	 * Submits the form.
	 *
	 * @param bool $enabled Whether the form turns Akismet on.
	 * @param bool $mail    Whether the form also has the e-mail action.
	 * @return array The JSON answer.
	 */
	private function submit( $enabled, $mail = true ) {
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OBA07 form',
			)
		);
		$this->posts[] = $page;
		update_post_meta( $page, '_elementor_edit_mode', 'builder' );
		$actions  = array(
			array(
				'$$type' => 'string',
				'value'  => 'collect-submissions',
			),
		);
		$settings = array();
		if ( $mail ) {
			array_unshift(
				$actions,
				array(
					'$$type' => 'string',
					'value'  => 'email',
				)
			);
			$settings['email'] = array( '$$type' => 'string', 'value' => '' );
		}
		$settings['actions-after-submit'] = array(
			'$$type' => 'string-array',
			'value'  => $actions,
		);
		$settings['akismet-enabled']      = array(
			'$$type' => 'boolean',
			'value'  => $enabled,
		);
		$form = array(
			'id'       => 'frm1234',
			'elType'   => 'e-form',
			'settings' => $settings,
			'elements' => array(
				array(
					'id'         => 'fld1234',
					'elType'     => 'widget',
					'widgetType' => 'e-form-input',
					'settings'   => array( '_cssid' => array( '$$type' => 'string', 'value' => 'email' ) ),
					'elements'   => array(),
					'version'    => '0.0',
				),
			),
			'version'  => '0.0',
		);
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'sec1', 'elType' => 'container', 'settings' => array(), 'elements' => array( $form ) ) ) ) ) );

		$_POST = array(
			'action'      => 'elementor_pro_atomic_forms_send_form',
			'_nonce'      => wp_create_nonce( 'elementor_pro_atomic_forms_send_form' ),
			'post_id'     => (string) $page,
			'form_id'     => 'frm1234',
			'form_name'   => 'OBA07',
			'form_fields' => wp_slash(
				array(
					array(
						'id'    => 'email',
						'type'  => 'text',
						'label' => 'Email',
						'name'  => 'email',
						'value' => 'a07@example.test',
					),
				)
			),
		);
		ob_start();
		try {
			( new Submit_Handler() )->send();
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

	private function stored() {
		global $wpdb;
		$table = Query::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE form_name = %s", 'OBA07' ) ); // phpcs:ignore WordPress.DB
	}

	public function test_spam_stops_every_action_of_a_submission() {
		$this->key();
		$this->verdict = 'true';
		$answer         = $this->submit( true );

		$this->assertFalse( $answer['success'] );
		$this->assertCount( 1, $this->requests );
		$this->assertSame( 0, $this->mails );
		$this->assertSame( 0, $this->stored() );
	}

	public function test_a_ham_submission_runs_the_actions() {
		$this->key();
		$this->verdict = 'false';
		$answer         = $this->submit( true );

		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$this->assertCount( 1, $this->requests );
		$this->assertSame( 1, $this->mails );
		$this->assertSame( 1, $this->stored() );
	}

	public function test_a_form_with_the_switch_off_never_contacts_akismet() {
		$this->key();
		$this->verdict = 'true';
		$answer         = $this->submit( false );

		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$this->assertCount( 0, $this->requests );
		$this->assertSame( 1, $this->stored() );
	}

	public function test_without_a_key_a_form_that_has_the_switch_on_is_accepted_without_a_request() {
		$this->key( false );
		$this->verdict = 'true';
		$answer         = $this->submit( true );

		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$this->assertCount( 0, $this->requests );
	}
}
