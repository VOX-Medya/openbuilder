<?php
/**
 * A password typed into a form reaches webhooks and custom actions, never an email, a chat or the stored submissions.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Actions\Cf7db;
use OpenBuilder\Widgets\Forms\Actions\Discord;
use OpenBuilder\Widgets\Forms\Actions\Email;
use OpenBuilder\Widgets\Forms\Actions\Mailing_Services;
use OpenBuilder\Widgets\Forms\Actions\Slack;
use OpenBuilder\Widgets\Forms\Actions\Webhook;
use OpenBuilder\Widgets\Forms\Atomic\Submit_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

/**
 * Classic and atomic forms.
 */
class PasswordFieldTest extends TestCase {

	const SECRET = 'Tr0ub4dor-3';

	/**
	 * Mails, requests and cfdb calls caught by the doubles.
	 *
	 * @var array
	 */
	private $mails = array();

	private $http = array();

	private $cfdb = array();

	private $posts = array();

	private $submissions = array();

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! class_exists( Form_Record::class ) ) {
			$this->markTestSkipped( 'The forms are not running.' );
		}
		add_filter( 'pre_wp_mail', array( $this, 'mail_double' ), 10, 2 );
		add_filter( 'pre_http_request', array( $this, 'http_double' ), 10, 3 );
		add_action( 'cfdb_submit', array( $this, 'cfdb_double' ) );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'mail_double' ), 10 );
		remove_filter( 'pre_http_request', array( $this, 'http_double' ), 10 );
		remove_action( 'cfdb_submit', array( $this, 'cfdb_double' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		array_map( array( Query::class, 'delete_submission' ), $this->submissions );
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$_POST = array();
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

	public function cfdb_double( $data ) {
		$this->cfdb[] = $data;
	}

	public function die_handler() {
		return static function () {
			throw new RuntimeException( 'wp_die' );
		};
	}

	/**
	 * A submission of a classic form with a name and a password.
	 *
	 * @param array  $settings More form settings.
	 * @param string $secret   Password sent.
	 * @return Form_Record
	 */
	private function record( array $settings = array(), $secret = self::SECRET ) {
		$fields = array();
		foreach ( array( 'who' => 'text', 'pass' => 'password' ) as $id => $type ) {
			$fields[] = array(
				'custom_id'   => $id,
				'field_type'  => $type,
				'field_label' => ucfirst( $id ),
			);
		}
		return new Form_Record(
			array(
				'who'  => 'Ada',
				'pass' => $secret,
			),
			array(
				'widgetType' => 'form',
				'settings'   => $settings + array(
					'id'          => 'pw12345',
					'form_name'   => 'Join',
					'form_fields' => $fields,
				),
			)
		);
	}

	public function test_the_record_keeps_the_password_and_the_readable_list_does_not() {
		$record = $this->record();
		$this->assertSame( self::SECRET, $record->get( 'fields' )['pass']['value'], 'Checks and custom actions need it.' );
		$readable = $record->get_readable_fields();
		$this->assertStringNotContainsString( self::SECRET, wp_json_encode( $readable ) );
		$this->assertSame( Form_Record::MASK, $readable['pass']['value'] );
		$this->assertSame( 'Ada', $readable['who']['value'] );
		$this->assertSame( '', $this->record( array(), '' )->get_readable_fields()['pass']['value'], 'An empty password reads as empty.' );
		$this->assertSame( 'Ada ' . Form_Record::MASK, $record->replace_setting_shortcodes( '[field id="who"] [field id="pass"]' ) );
	}

	public function test_a_classic_form_shows_no_password_in_email_chat_or_contact_form_db() {
		$record = $this->record(
			array(
				'email_to'                => 'owner@example.test',
				'email_subject'           => 'Hi [field id="pass"]',
				'email_content'           => '[all-fields] / [field id="pass"]',
				'email_content_type'      => 'html',
				'form_metadata'           => array(),
				'slack_webhook'           => 'https://hooks.slack.com/services/a',
				'slack_add_fields'        => 'yes',
				'discord_webhook'         => 'https://discord.com/api/webhooks/a',
				'discord_form_data'       => 'yes',
				'form_fields_attachments' => array(),
			)
		);
		$handler = new \OpenBuilder\Widgets\Forms\Ajax_Handler();
		( new Email() )->run( $record, $handler );
		( new Slack() )->run( $record, $handler );
		( new Discord() )->run( $record, $handler );
		( new Cf7db() )->run( $record, $handler );

		$this->assertCount( 1, $this->mails );
		$this->assertCount( 2, $this->http, 'Slack and Discord were called.' );
		$this->assertCount( 1, $this->cfdb );
		foreach ( array( $this->mails, $this->http, $this->cfdb ) as $sent ) {
			$text = wp_json_encode( $sent );
			$this->assertStringNotContainsString( self::SECRET, $text );
			$this->assertStringContainsString( 'Ada', $text );
			$this->assertStringContainsString( Form_Record::MASK, $text );
		}
	}

	public function test_a_password_is_not_added_to_a_mailing_list() {
		$record = $this->record(
			array(
				'map' => array(
					array( 'remote_id' => 'name', 'local_id' => 'who' ),
					array( 'remote_id' => 'note', 'local_id' => 'pass' ),
				),
			)
		);
		$mapped = new ReflectionMethod( Mailing_Services::class, 'mapped' );
		$mapped->setAccessible( true );
		$this->assertSame( array( 'name' => 'Ada' ), $mapped->invoke( null, $record, 'map' ) );
	}

	public function test_a_webhook_still_gets_the_password() {
		$record = $this->record( array( 'webhooks' => 'https://example.test/join' ) );
		( new Webhook() )->run( $record, new \OpenBuilder\Widgets\Forms\Ajax_Handler() );
		$this->assertSame( self::SECRET, $this->http[0][1]['body']['Pass'] );
	}

	/**
	 * Atomic setting value.
	 *
	 * @param string $type  Prop type.
	 * @param mixed  $value Value.
	 * @return array
	 */
	private static function prop( $type, $value ) {
		return array(
			'$$type' => $type,
			'value'  => $value,
		);
	}

	/**
	 * The browser says "text": the saved form decides what a password is. The value is posted
	 * under the CSS ID or the element ID.
	 *
	 * @dataProvider posted_ids
	 * @param string $posted Field ID in the request.
	 */
	public function test_an_atomic_form_masks_the_password_too( $posted ) {
		if ( ! class_exists( Submit_Handler::class ) || ! Query::tables_exist() ) {
			$this->markTestSkipped( 'Atomic forms or the submissions tables are missing.' );
		}
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );

		$page          = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Password form',
			)
		);
		$this->posts[] = $page;
		$types         = array();
		foreach ( array( 'collect-submissions', 'email', 'webhook', 'redirect' ) as $type ) {
			$types[] = self::prop( 'string', $type );
		}
		$form = array(
			'id'       => 'frmpass',
			'elType'   => 'e-form',
			'settings' => array(
				'actions-after-submit' => self::prop( 'string-array', $types ),
				'webhook_url'          => self::prop( 'string', 'https://example.com/join' ),
				'redirect_url'         => self::prop( 'string', 'https://example.com/?p=[field id="' . $posted . '"]' ),
			),
			'elements' => array(
				array(
					'id'         => 'fldpass',
					'elType'     => 'widget',
					'widgetType' => 'e-form-input',
					'settings'   => array(
						'_cssid' => self::prop( 'string', 'secret' ),
						'type'   => self::prop( 'string', 'password' ),
					),
					'elements'   => array(),
					'version'    => '0.0',
				),
			),
			'version'  => '0.0',
		);
		update_post_meta( $page, '_elementor_edit_mode', 'builder' );
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'sec1', 'elType' => 'container', 'settings' => array(), 'elements' => array( $form ) ) ) ) ) );
		$_POST = array(
			'_nonce'      => wp_create_nonce( Submit_Handler::ACTION ),
			'post_id'     => (string) $page,
			'form_id'     => 'frmpass',
			'form_name'   => 'Join',
			'form_fields' => wp_slash(
				array(
					array(
						'id'    => $posted,
						'type'  => 'text',
						'label' => 'Pass',
						'value' => self::SECRET,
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
		$answer  = ob_get_clean();
		$decoded = json_decode( $answer, true );
		$this->assertTrue( $decoded['success'], $answer );
		$results             = array_column( $decoded['data']['data']['actionResults'], null, 'type' );
		$id                  = (int) $results['collect-submissions']['submissionId'];
		$this->submissions[] = $id;

		$this->assertStringNotContainsString( self::SECRET, $answer, 'The redirect address.' );
		$this->assertCount( 1, $this->mails );
		$this->assertStringNotContainsString( self::SECRET, wp_json_encode( $this->mails ) );
		$this->assertStringContainsString( Form_Record::MASK, $this->mails[0]['message'] );
		$this->assertSame( array( Form_Record::MASK ), wp_list_pluck( Query::get_submission( $id )['values'], 'value' ) );
		$this->assertSame( self::SECRET, $this->http[0][1]['body']['Pass'], 'The webhook gets the real value.' );
	}

	public function posted_ids() {
		return array( array( 'secret' ), array( 'fldpass' ) );
	}
}
