<?php
/**
 * The email actions: shortcodes run only on the template, and attached files live until the last email.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Actions\Email;
use OpenBuilder\Widgets\Forms\Actions\Email2;
use OpenBuilder\Widgets\Forms\Form_Record;
use PHPUnit\Framework\TestCase;

/**
 * Runs the actions against a real record and records what wp_mail was given.
 */
class FormsEmailActionTest extends TestCase {

	/**
	 * Emails handed to wp_mail.
	 *
	 * @var array[]
	 */
	private $mails = array();

	/**
	 * Attachments that existed when each mail was sent.
	 *
	 * @var array[]
	 */
	private $existing = array();

	/**
	 * Temporary files.
	 *
	 * @var string[]
	 */
	private $files = array();

	protected function setUp(): void {
		add_filter( 'pre_wp_mail', array( $this, 'capture' ), 10, 2 );
		add_shortcode( 'obtest_secret', array( $this, 'secret' ) );
		add_shortcode( 'obtest_upper', array( $this, 'upper' ) );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'capture' ), 10 );
		remove_shortcode( 'obtest_secret' );
		remove_shortcode( 'obtest_upper' );
		Email::delete_files();
		foreach ( $this->files as $file ) {
			if ( file_exists( $file ) ) {
				unlink( $file );
			}
		}
		$this->mails    = array();
		$this->existing = array();
		$this->files    = array();
	}

	public function upper( $atts, $content = '' ) {
		return strtoupper( do_shortcode( $content ) );
	}

	public function secret() {
		return 'PRIVATE-CONTENT';
	}

	public function capture( $pre, $atts ) {
		$this->mails[]    = $atts;
		$this->existing[] = array_values( array_filter( (array) $atts['attachments'], 'file_exists' ) );
		return true;
	}

	/**
	 * A record for a form with a message field and an upload field.
	 *
	 * @param array  $posted   Posted values.
	 * @param array  $settings Form settings.
	 * @param string $file     Path of the stored upload, if any.
	 * @return Form_Record
	 */
	private function record( array $posted, array $settings, $file = '' ) {
		$fields = array(
			array( 'custom_id' => 'msg', 'field_type' => 'textarea', 'field_label' => 'Message' ),
			array( 'custom_id' => 'doc', 'field_type' => 'upload', 'field_label' => 'Document', 'attachment_type' => 'attach' ),
		);
		$record = new Form_Record(
			$posted,
			array(
				'widgetType' => 'form',
				'settings'   => array_merge(
					array(
						'form_fields'           => $fields,
						'email_content_type'    => 'plain',
						'form_metadata'         => array(),
						'email_content_type_2'  => 'plain',
						'form_metadata_2'       => array(),
					),
					$settings
				),
			)
		);
		if ( '' !== $file ) {
			$record->add_file( 'doc', 0, array( 'path' => $file, 'url' => 'attached' ) );
		}
		return $record;
	}

	private function handler() {
		return new class() {
			public function add_error_message( $message ) {
				return $this;
			}
		};
	}

	public function test_shortcodes_in_what_a_visitor_typed_are_not_run() {
		$record = $this->record(
			array( 'msg' => 'Hello [obtest_secret] and [elementor-template id="1"]' ),
			array(
				'email_to'      => 'a@example.test',
				'email_content' => 'You wrote: [field id="msg"] | mine: [obtest_secret]',
			)
		);

		( new Email() )->run( $record, $this->handler() );

		$body = $this->mails[0]['message'];
		$this->assertStringContainsString( 'You wrote: Hello [obtest_secret] and [elementor-template id="1"]', $body );
		$this->assertStringContainsString( 'mine: PRIVATE-CONTENT', $body, 'Shortcodes the site owner wrote still run.' );
		$this->assertSame( 1, substr_count( $body, 'PRIVATE-CONTENT' ) );
	}

	public function test_all_fields_and_field_tags_still_fill_in() {
		$record = $this->record(
			array( 'msg' => 'Plain text' ),
			array(
				'email_to'      => 'a@example.test',
				'email_content' => '[all-fields]--[field id="msg"]',
			)
		);

		( new Email() )->run( $record, $this->handler() );

		$this->assertStringContainsString( 'Message: Plain text', $this->mails[0]['message'] );
		$this->assertStringContainsString( '--Plain text', $this->mails[0]['message'] );
	}

	public function test_attached_file_is_still_there_for_the_second_email() {
		$file = tempnam( sys_get_temp_dir(), 'obmail' );
		file_put_contents( $file, 'attachment body' );
		$this->files[] = $file;
		$settings      = array(
			'email_to'    => 'a@example.test',
			'email_to_2'  => 'b@example.test',
		);
		$record        = $this->record( array( 'msg' => 'Hi' ), $settings, $file );

		( new Email() )->run( $record, $this->handler() );
		( new Email2() )->run( $record, $this->handler() );

		$this->assertCount( 2, $this->mails );
		$this->assertSame( array( $file ), $this->existing[0] );
		$this->assertSame( array( $file ), $this->existing[1], 'The confirmation email must still get the file.' );
		$this->assertFileExists( $file, 'It stays until the submission is done.' );

		do_action( 'openbuilder/forms/new_record', $record, null );
		$this->assertFileDoesNotExist( $file, 'Attached files are not kept on the server.' );
	}

	public function test_a_formatting_shortcode_can_wrap_a_field_tag_without_running_the_value() {
		$record = $this->record(
			array( 'msg' => 'ada [obtest_secret]' ),
			array(
				'email_to'      => 'a@example.test',
				'email_content' => '[obtest_upper][field id="msg"][/obtest_upper]',
			)
		);

		( new Email() )->run( $record, $this->handler() );

		$body = $this->mails[0]['message'];
		$this->assertSame( 'ADA [OBTEST_SECRET]', $body );
		$this->assertStringNotContainsString( '%%0', $body );
		$this->assertStringNotContainsString( 'PRIVATE-CONTENT', $body );
	}
}
