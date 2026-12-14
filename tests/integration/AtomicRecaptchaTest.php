<?php
/**
 * Score-based reCAPTCHA: settings section, credential validation and the submit check.
 *
 * Google is replaced by a `pre_http_request` double: no real key is used and no request leaves the test.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Atomic\Module;
use OpenBuilder\Widgets\Forms\Atomic\Recaptcha_Admin;
use OpenBuilder\Widgets\Forms\Atomic\Recaptcha_Score;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

/**
 * Settings, validation request and assessment handling.
 */
class AtomicRecaptchaTest extends TestCase {

	const OPTIONS = array(
		Recaptcha_Score::OPTION_SITE_KEY,
		Recaptcha_Score::OPTION_PROJECT_ID,
		Recaptcha_Score::OPTION_API_KEY,
		Recaptcha_Score::OPTION_THRESHOLD,
	);

	/**
	 * Option values before the test.
	 *
	 * @var array
	 */
	private $saved = array();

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
	 * What Google answers: array with code and body, or 'down'.
	 *
	 * @var mixed
	 */
	private $google;

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! Module::has_recaptcha_score() || ! Recaptcha_Admin::is_available() ) {
			$this->markTestSkipped( 'Score-based reCAPTCHA is not available.' );
		}
		if ( ! Query::tables_exist() ) {
			$this->markTestSkipped( 'The submissions tables are missing.' );
		}
		foreach ( self::OPTIONS as $name ) {
			$this->saved[ $name ] = get_option( $name, null );
		}
		$this->requests = array();
		$this->google   = array( 200, array() );
		add_filter( 'pre_http_request', array( $this, 'http_double' ), 10, 3 );
		add_filter( 'pre_wp_mail', '__return_true' );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		$_POST = array();
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'http_double' ), 10 );
		remove_filter( 'pre_wp_mail', '__return_true' );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		foreach ( $this->submissions as $id ) {
			Query::delete_submission( $id );
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( $this->saved as $name => $value ) {
			null === $value ? delete_option( $name ) : update_option( $name, $value );
		}
		$this->saved       = array();
		$this->posts       = array();
		$this->submissions = array();
		$_POST             = array();
		wp_set_current_user( 0 );
	}

	public function die_handler() {
		return function () {
			throw new RuntimeException( 'wp_die' );
		};
	}

	/**
	 * The Google double.
	 *
	 * @param mixed  $pre  Pre-filter value.
	 * @param array  $args Request arguments.
	 * @param string $url  URL.
	 * @return mixed
	 */
	public function http_double( $pre, $args, $url ) {
		if ( false === strpos( $url, 'recaptchaenterprise.googleapis.com' ) ) {
			return new WP_Error( 'blocked', 'OBA05 test: only the Google double answers.' );
		}
		$this->requests[] = array(
			'url'     => $url,
			'headers' => $args['headers'],
			'body'    => json_decode( $args['body'], true ),
		);
		if ( 'down' === $this->google ) {
			return new WP_Error( 'down', 'unreachable' );
		}
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( $this->google[1] ),
			'response' => array(
				'code'    => $this->google[0],
				'message' => '',
			),
			'cookies'  => array(),
		);
	}

	private function credentials( $threshold = 0.5 ) {
		update_option( Recaptcha_Score::OPTION_SITE_KEY, 'oba05-site-key' );
		update_option( Recaptcha_Score::OPTION_PROJECT_ID, 'oba05-project' );
		update_option( Recaptcha_Score::OPTION_API_KEY, 'oba05-fake-api-key' );
		update_option( Recaptcha_Score::OPTION_THRESHOLD, $threshold );
	}

	private static function assessment( $score, $valid = true, $action = Recaptcha_Score::ACTION ) {
		return array(
			200,
			array(
				'tokenProperties' => array(
					'valid'  => $valid,
					'action' => $action,
				),
				'riskAnalysis'    => array( 'score' => $score ),
			),
		);
	}

	/**
	 * Submits a form that has the reCAPTCHA element.
	 *
	 * @param string|null $token Posted token; null posts none.
	 * @param bool        $with_element Whether the form holds the element.
	 * @return array The JSON answer.
	 */
	private function submit( $token, $with_element = true ) {
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OBA05 form',
			)
		);
		$this->posts[] = $page;
		update_post_meta( $page, '_elementor_edit_mode', 'builder' );
		$elements = array(
			array(
				'id'         => 'fld1234',
				'elType'     => 'widget',
				'widgetType' => 'e-form-input',
				'settings'   => array( '_cssid' => array( '$$type' => 'string', 'value' => 'email' ) ),
				'elements'   => array(),
				'version'    => '0.0',
			),
		);
		if ( $with_element ) {
			$elements[] = array(
				'id'         => 'rcp1234',
				'elType'     => 'widget',
				'widgetType' => 'e-form-recaptcha-score',
				'settings'   => array(),
				'elements'   => array(),
				'version'    => '0.0',
			);
		}
		$form = array(
			'id'         => 'frm1234',
			'elType'     => 'e-form',
			'settings'   => array(
				'actions-after-submit' => array(
					'$$type' => 'string-array',
					'value'  => array( array( '$$type' => 'string', 'value' => 'collect-submissions' ) ),
				),
			),
			'elements'   => $elements,
			'version'    => '0.0',
		);
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'sec1', 'elType' => 'container', 'settings' => array(), 'elements' => array( $form ) ) ) ) ) );

		$_POST = array(
			'action'      => 'elementor_pro_atomic_forms_send_form',
			'_nonce'      => wp_create_nonce( 'elementor_pro_atomic_forms_send_form' ),
			'post_id'     => (string) $page,
			'form_id'     => 'frm1234',
			'form_name'   => 'OBA05',
			'form_fields' => wp_slash(
				array(
					array(
						'id'    => 'email',
						'type'  => 'text',
						'label' => 'Email',
						'name'  => 'email',
						'value' => 'a05@example.test',
					),
				)
			),
		);
		if ( null !== $token ) {
			$_POST[ Recaptcha_Score::TOKEN_FIELD ] = $token;
		}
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

	/**
	 * Calls the validation request.
	 *
	 * @param array $post     Posted values.
	 * @param bool  $nonce    Whether to send a valid nonce.
	 * @param int   $user     User ID.
	 * @return array|null JSON answer.
	 */
	private function validate( array $post, $nonce = true, $user = 1 ) {
		wp_set_current_user( $user );
		$_POST    = $post;
		$_REQUEST = $post;
		if ( $nonce ) {
			$_POST['_nonce']    = wp_create_nonce( Recaptcha_Admin::VALIDATE_ACTION );
			$_REQUEST['_nonce'] = $_POST['_nonce'];
		}
		ob_start();
		try {
			( new Recaptcha_Admin() )->ajax_validate();
		} catch ( RuntimeException $e ) {
			unset( $e );
		}
		$_REQUEST = array();
		return json_decode( ob_get_clean(), true );
	}

	private static function typed() {
		return array(
			'site_key'   => 'oba05-site-key',
			'project_id' => 'oba05-project',
			'api_key'    => 'oba05-fake-api-key',
		);
	}

	public function test_the_settings_section_has_pros_fields_threshold_and_validate_button() {
		$captured = null;
		$settings = new class() {
			public $sections = array();
			public function add_section( $tab, $id, $args ) {
				$this->sections[ $id ] = array( $tab, $args );
			}
		};
		( new Recaptcha_Admin() )->register_fields( $settings );

		$this->assertArrayHasKey( 'recaptcha_score', $settings->sections );
		$fields = $settings->sections['recaptcha_score'][1]['fields'];
		$this->assertSame( \Elementor\Settings::TAB_INTEGRATIONS, $settings->sections['recaptcha_score'][0] );
		foreach ( array( 'pro_recaptcha_score_site_key', 'pro_recaptcha_score_project_id', 'pro_recaptcha_score_api_key', 'pro_recaptcha_score_threshold', 'recaptcha_score_validate' ) as $field ) {
			$this->assertArrayHasKey( $field, $fields, $field );
		}
		$this->assertSame( 'number', $fields['pro_recaptcha_score_threshold']['field_args']['type'] );
		$this->assertSame( array( Recaptcha_Score::class, 'sanitize_threshold' ), $fields['pro_recaptcha_score_threshold']['setting_args']['sanitize_callback'] );
		$this->assertStringContainsString( Recaptcha_Admin::VALIDATE_ACTION, $fields['recaptcha_score_validate']['field_args']['html'] );
		$this->assertStringContainsString( 'data-nonce="', $fields['recaptcha_score_validate']['field_args']['html'] );
		$this->assertStringContainsString( 'elementor_settings_section=recaptcha_score', Recaptcha_Admin::get_section_url() );
	}

	public function test_the_threshold_is_clamped_and_a_bad_value_falls_back_to_the_default() {
		$this->assertSame( 1.0, Recaptcha_Score::sanitize_threshold( '7' ) );
		$this->assertSame( 0.0, Recaptcha_Score::sanitize_threshold( -3 ) );
		$this->assertSame( 0.7, Recaptcha_Score::sanitize_threshold( '0.7' ) );
		$this->assertSame( 0.5, Recaptcha_Score::sanitize_threshold( 'abc' ) );
		update_option( Recaptcha_Score::OPTION_THRESHOLD, '4' );
		$this->assertSame( 0.5, Recaptcha_Score::threshold() );
		update_option( Recaptcha_Score::OPTION_THRESHOLD, '0.8' );
		$this->assertSame( 0.8, Recaptcha_Score::threshold() );
	}

	public function test_the_setup_notice_points_at_the_settings_section_until_credentials_are_saved() {
		foreach ( self::OPTIONS as $name ) {
			delete_option( $name );
		}
		$element = new Recaptcha_Score();
		$json    = (string) wp_json_encode( $element->get_atomic_controls() );
		$this->assertStringContainsString( '_recaptcha_score_setup_notice', $json );
		$this->assertStringContainsString( 'elementor_settings_section=recaptcha_score', str_replace( '\/', '/', $json ) );

		$this->credentials();
		$json = (string) wp_json_encode( ( new Recaptcha_Score() )->get_atomic_controls() );
		$this->assertStringNotContainsString( '_recaptcha_score_setup_notice', $json );
		$this->assertStringContainsString( '"position"', $json );
	}

	public function test_validation_accepts_good_credentials_and_sends_the_key_in_a_header_only() {
		$answer = $this->validate( self::typed() );
		$this->assertTrue( $answer['success'] );
		$this->assertCount( 1, $this->requests );
		$request = $this->requests[0];
		$this->assertSame( 'oba05-fake-api-key', $request['headers']['X-goog-api-key'] );
		$this->assertStringNotContainsString( 'oba05-fake-api-key', $request['url'] );
		$this->assertStringContainsString( '/projects/oba05-project/assessments', $request['url'] );
		$this->assertSame( 'oba05-site-key', $request['body']['event']['siteKey'] );
		$this->assertSame( Recaptcha_Score::CREDENTIALS_CHECK_TOKEN, $request['body']['event']['token'] );
	}

	public function test_validation_rejects_refused_credentials_an_unreachable_google_and_missing_values() {
		$this->google = array( 403, array( 'error' => array( 'message' => 'API key not valid' ) ) );
		$answer       = $this->validate( self::typed() );
		$this->assertFalse( $answer['success'] );
		$this->assertStringNotContainsString( 'oba05-fake-api-key', (string) wp_json_encode( $answer ) );

		$this->google = 'down';
		$this->assertFalse( $this->validate( self::typed() )['success'] );

		$this->requests = array();
		$typed          = self::typed();
		$typed['api_key'] = '';
		$this->assertFalse( $this->validate( $typed )['success'] );
		$this->assertSame( array(), $this->requests, 'Nothing is sent without all three values.' );
	}

	public function test_validation_is_protected_by_a_nonce_and_the_manage_options_capability() {
		$this->requests = array();
		$answer         = $this->validate( self::typed(), true, 0 );
		$this->assertFalse( $answer['success'], 'A visitor is refused.' );

		$editor = self::factory_user( 'editor' );
		$answer = $this->validate( self::typed(), true, $editor );
		$this->assertFalse( $answer['success'], 'An editor is refused.' );
		$this->assertSame( array(), $this->requests );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $editor );

		wp_set_current_user( 1 );
		$_POST    = self::typed();
		$_REQUEST = $_POST;
		ob_start();
		$died = false;
		try {
			( new Recaptcha_Admin() )->ajax_validate();
		} catch ( RuntimeException $e ) {
			$died = true;
		}
		ob_end_clean();
		$_REQUEST = array();
		$this->assertTrue( $died, 'A request without the nonce dies.' );
		$this->assertSame( array(), $this->requests );
	}

	private static function factory_user( $role ) {
		return wp_insert_user(
			array(
				'user_login' => 'oba05_' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password( 20 ),
				'role'       => $role,
			)
		);
	}

	public function test_a_form_without_the_element_is_not_checked() {
		$this->credentials();
		$answer = $this->submit( null, false );
		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$this->assertSame( array(), $this->requests );
	}

	public function test_a_missing_token_or_missing_credentials_reject_without_calling_google() {
		$this->credentials();
		$this->assertFalse( $this->submit( null )['success'], 'No token.' );
		$this->assertFalse( $this->submit( '' )['success'], 'Empty token.' );
		$this->assertSame( array(), $this->requests );

		delete_option( Recaptcha_Score::OPTION_API_KEY );
		$this->assertFalse( $this->submit( 'tok' )['success'], 'No credentials.' );
		$this->assertSame( array(), $this->requests );
	}

	public function test_a_high_score_submits_and_the_assessment_carries_the_site_key_action_and_token() {
		$this->credentials( 0.5 );
		$this->google = self::assessment( 0.9 );
		$answer       = $this->submit( 'good-token' );
		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$this->assertCount( 1, $this->requests );
		$event = $this->requests[0]['body']['event'];
		$this->assertSame( 'good-token', $event['token'] );
		$this->assertSame( 'oba05-site-key', $event['siteKey'] );
		$this->assertSame( 'atomic_form_submit', $event['expectedAction'] );
		$this->assertSame( 'oba05-fake-api-key', $this->requests[0]['headers']['X-goog-api-key'] );
	}

	public function test_a_score_at_the_threshold_passes_and_one_below_is_rejected() {
		$this->credentials( 0.7 );
		$this->google = self::assessment( 0.7 );
		$this->assertTrue( $this->submit( 't' )['success'] );
		$this->google = self::assessment( 0.6 );
		$this->assertFalse( $this->submit( 't' )['success'] );
	}

	public function test_an_invalid_token_a_wrong_action_a_missing_score_and_an_unavailable_google_are_rejected() {
		$this->credentials();
		$this->google = self::assessment( 0.9, false );
		$this->assertFalse( $this->submit( 't' )['success'], 'Invalid token.' );
		$this->google = self::assessment( 0.9, true, 'login' );
		$this->assertFalse( $this->submit( 't' )['success'], 'Wrong action.' );
		$this->google = array( 200, array( 'tokenProperties' => array( 'valid' => true, 'action' => Recaptcha_Score::ACTION ) ) );
		$this->assertFalse( $this->submit( 't' )['success'], 'No score.' );
		$this->google = array( 500, array() );
		$this->assertFalse( $this->submit( 't' )['success'], 'Google error.' );
		$this->google = 'down';
		$this->assertFalse( $this->submit( 't' )['success'], 'Google unreachable.' );
		$this->google = array( 200, array() );
		$this->assertFalse( $this->submit( 't' )['success'], 'Empty answer.' );
	}

	public function test_a_rejection_does_not_leak_the_credentials_and_stores_nothing() {
		$this->credentials();
		$this->google = self::assessment( 0.1 );
		$answer       = $this->submit( 't' );
		$this->assertFalse( $answer['success'] );
		$this->assertStringNotContainsString( 'oba05-fake-api-key', (string) wp_json_encode( $answer ) );
		$this->assertSame( array(), $this->submissions, 'A rejected post is not stored.' );
	}
}
