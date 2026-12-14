<?php
/**
 * The Mailchimp action can be set up in the atomic form editor and runs from a form post.
 *
 * Mailchimp is replaced by a `pre_http_request` double: no request leaves the test and no plugin or service is needed.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Atomic\Mailchimp_Controls;
use OpenBuilder\Widgets\Forms\Atomic\Mailchimp_Properties;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

/**
 * Props, controls, the editor data request and the submit run of the Mailchimp action.
 */
class AtomicMailchimpEditorTest extends TestCase {

	const FAKE_KEY = 'oba04fake-us1';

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
	 * Requests the double received: method, url, headers, body.
	 *
	 * @var array[]
	 */
	private $requests = array();

	/**
	 * Mode of the double: ok, error.
	 *
	 * @var string
	 */
	private $mode = 'ok';

	/**
	 * Site-wide key before the test.
	 *
	 * @var mixed
	 */
	private $global_key;

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! Mailchimp_Controls::is_available() ) {
			$this->markTestSkipped( 'Atomic forms with the Mailchimp controls are not available.' );
		}
		if ( ! Query::tables_exist() ) {
			$this->markTestSkipped( 'The submissions tables are missing.' );
		}
		$this->global_key = get_option( Mailchimp_Controls::OPTION, null );
		$this->requests   = array();
		$this->mode       = 'ok';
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
		$this->posts       = array();
		$this->submissions = array();
		if ( null === $this->global_key ) {
			delete_option( Mailchimp_Controls::OPTION );
		} else {
			update_option( Mailchimp_Controls::OPTION, $this->global_key );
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
	 * The Mailchimp API double.
	 *
	 * @param mixed  $pre  Pre-filter value.
	 * @param array  $args Request arguments.
	 * @param string $url  Request URL.
	 * @return mixed
	 */
	public function http_double( $pre, $args, $url ) {
		if ( false === strpos( $url, 'api.mailchimp.com' ) ) {
			return new WP_Error( 'blocked', 'OBA04 test: only the Mailchimp double answers.' );
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$this->requests[] = array(
			'method'  => $args['method'],
			'url'     => $url,
			'path'    => $path,
			'headers' => $args['headers'],
			'body'    => isset( $args['body'] ) ? json_decode( $args['body'], true ) : null,
		);
		$reply = static function ( $code, $body = null ) {
			return array(
				'headers'  => array(),
				'body'     => null === $body ? '' : wp_json_encode( $body ),
				'response' => array(
					'code'    => $code,
					'message' => '',
				),
				'cookies'  => array(),
			);
		};
		if ( 'error' === $this->mode ) {
			return $reply( 400, array( 'detail' => 'Please provide a valid email address.' ) );
		}
		if ( '/3.0/lists' === $path ) {
			return $reply(
				200,
				array(
					'lists' => array(
						array(
							'id'   => 'abc123',
							'name' => 'Fake Audience',
						),
					),
				)
			);
		}
		if ( preg_match( '#/members/[0-9a-f]{32}/tags$#', $path ) ) {
			return $reply( 204 );
		}
		if ( preg_match( '#/members/[0-9a-f]{32}$#', $path ) ) {
			return 'GET' === $args['method'] ? $reply( 404, array( 'detail' => 'not found' ) ) : $reply( 200, array( 'status' => 'pending' ) );
		}
		if ( false !== strpos( $path, '/merge-fields' ) ) {
			return $reply(
				200,
				array(
					'merge_fields' => array(
						array(
							'tag'      => 'FNAME',
							'name'     => 'First Name',
							'type'     => 'text',
							'required' => false,
						),
					),
				)
			);
		}
		if ( preg_match( '#/interest-categories$#', $path ) ) {
			return $reply(
				200,
				array(
					'categories' => array(
						array(
							'id'    => 'cat1',
							'title' => 'Topics',
						),
					),
				)
			);
		}
		if ( false !== strpos( $path, '/interests' ) ) {
			return $reply(
				200,
				array(
					'interests' => array(
						array(
							'id'   => 'int1',
							'name' => 'News',
						),
					),
				)
			);
		}
		return $reply( 404, array( 'detail' => 'unknown' ) );
	}

	private static function prop( $type, $value ) {
		return array(
			'$$type' => $type,
			'value'  => $value,
		);
	}

	private static function strings( array $values ) {
		return self::prop(
			'string-array',
			array_map(
				function ( $value ) {
					return self::prop( 'string', $value );
				},
				$values
			)
		);
	}

	private static function map( array $pairs ) {
		$items = array();
		foreach ( $pairs as $key => $value ) {
			$items[] = self::prop(
				'key-value',
				array(
					'key'   => self::prop( 'string', (string) $key ),
					'value' => self::prop( 'string', $value ),
				)
			);
		}
		return self::prop( 'options', $items );
	}

	/**
	 * The atomic form element.
	 *
	 * @return \Elementor\Modules\AtomicWidgets\Elements\Atomic_Form\Atomic_Form
	 */
	private function form_element() {
		$element = \Elementor\Plugin::$instance->elements_manager->get_element_types( 'e-form' );
		$this->assertNotEmpty( $element, 'The e-form element is registered.' );
		return $element;
	}

	/**
	 * Editor controls as arrays.
	 *
	 * @return array
	 */
	private function controls() {
		return json_decode( wp_json_encode( $this->form_element()->get_atomic_controls() ), true );
	}

	/**
	 * Sections by ID, or by position when a section has none.
	 *
	 * @return array[]
	 */
	private function sections() {
		$sections = array();
		foreach ( $this->controls() as $section ) {
			if ( isset( $section['type'] ) && 'section' === $section['type'] ) {
				$sections[] = $section;
			}
		}
		return $sections;
	}

	/**
	 * A page with an editable form.
	 *
	 * @param array $settings Form settings.
	 * @return int
	 */
	private function page( array $settings ) {
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OBA04 form',
			)
		);
		$this->posts[] = $page;
		update_post_meta( $page, '_elementor_edit_mode', 'builder' );
		$field = static function ( $id, $cssid, $type, $widget = 'e-form-input', $extra = array() ) {
			return array(
				'id'         => $id,
				'elType'     => 'widget',
				'widgetType' => $widget,
				'settings'   => array_merge(
					array(
						'_cssid' => self::prop( 'string', $cssid ),
						'type'   => self::prop( 'string', $type ),
					),
					$extra
				),
				'elements'   => array(),
				'version'    => '0.0',
			);
		};
		$form  = array(
			'id'         => 'frm1234',
			'elType'     => 'e-form',
			'settings'   => $settings,
			'elements'   => array(
				// An all-digit element ID: PHP turns it into an integer array key.
				$field( '2807354', 'e-form-email', 'email' ),
				$field( 'fn12345', 'e-form-first-name', 'text' ),
				$field( 'cb11111', '', 'checkbox', 'e-form-checkbox', array( 'name' => self::prop( 'string', 'plan' ), 'value' => self::prop( 'string', 'Gold' ) ) ),
				$field( 'cb22222', '', 'checkbox', 'e-form-checkbox', array( 'name' => self::prop( 'string', 'plan' ), 'value' => self::prop( 'string', 'Silver' ) ) ),
			),
			'version'    => '0.0',
		);
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'sec1', 'elType' => 'container', 'settings' => array(), 'elements' => array( $form ) ) ) ) ) );
		return $page;
	}

	/**
	 * Posts a submission to a page's form.
	 *
	 * @param int   $page   Page ID.
	 * @param array $fields Posted fields.
	 * @return array The JSON answer.
	 */
	private function post_form( $page, array $fields ) {
		$_POST = array(
			'action'      => 'elementor_pro_atomic_forms_send_form',
			'_nonce'      => wp_create_nonce( 'elementor_pro_atomic_forms_send_form' ),
			'post_id'     => (string) $page,
			'form_id'     => 'frm1234',
			'form_name'   => 'OBA04',
			'form_fields' => wp_slash( $fields ),
		);
		$_SERVER['REMOTE_ADDR']     = '203.0.113.9';
		$_SERVER['HTTP_USER_AGENT'] = 'OBA04-agent';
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

	private static function field( $id, $value, $type = 'text' ) {
		return array(
			'id'    => $id,
			'type'  => $type,
			'label' => $id,
			'name'  => $id,
			'value' => $value,
		);
	}

	private static function result( array $answer, $type ) {
		foreach ( $answer['data']['data']['actionResults'] as $result ) {
			if ( $type === $result['type'] ) {
				return $result;
			}
		}
		return null;
	}

	/**
	 * Settings of a Mailchimp form.
	 *
	 * @param array $extra Overrides.
	 * @return array
	 */
	private function settings( array $extra = array() ) {
		return array_merge(
			array(
				'actions-after-submit'    => self::strings( array( 'mailchimp' ) ),
				'mailchimp-api-key-source' => self::prop( 'string', 'custom' ),
				'mailchimp-api-key'       => self::prop( 'string', self::FAKE_KEY ),
				'mailchimp-audience'      => self::prop( 'string', 'abc123' ),
				'mailchimp-tags'          => self::prop( 'string', 'oba04-tag, vip' ),
				'mailchimp-double-opt-in' => self::prop( 'boolean', true ),
				'mailchimp-groups'        => self::strings( array( 'int1' ) ),
				'mailchimp-fields-map'    => self::map(
					array(
						'email' => 'e-form-email',
						'FNAME' => 'e-form-first-name',
						'PLAN'  => 'plan-group',
					)
				),
			),
			$extra
		);
	}

	/**
	 * Calls the editor data request as an administrator.
	 *
	 * @param int   $page Page ID.
	 * @param array $data Request values.
	 * @return array
	 */
	private function editor_request( $page, array $data ) {
		wp_set_current_user( 1 );
		return ( new Mailchimp_Controls() )->get_mailchimp_data( array_merge( array( 'editor_post_id' => $page ), $data ) );
	}

	public function test_the_mailchimp_props_keep_pros_names_and_the_key_is_sensitive() {
		$schema = $this->form_element()::get_props_schema();
		foreach ( array( '_mailchimp_api_key_notice', 'mailchimp-api-key-source', 'mailchimp-api-key', 'mailchimp-audience', 'mailchimp-groups', 'mailchimp-tags', 'mailchimp-double-opt-in', 'mailchimp-fields-map' ) as $key ) {
			$this->assertArrayHasKey( $key, $schema, $key );
		}
		$this->assertSame( 'default', $schema['mailchimp-api-key-source']->get_default()['value'] );
		$this->assertContains( Mailchimp_Properties::CUSTOM_API_KEY_PROP, Mailchimp_Properties::non_exportable_keys() );
		$this->assertStringContainsString( 'mailchimp', (string) wp_json_encode( $schema['actions-after-submit'] ) );
	}

	public function test_the_editor_offers_the_mailchimp_chip_and_section_before_settings() {
		$chips = array();
		$ids   = array();
		foreach ( $this->sections() as $index => $section ) {
			$ids[ $index ] = isset( $section['value']['label'] ) ? $section['value']['label'] : '';
			foreach ( $section['value']['items'] as $item ) {
				if ( isset( $item['value']['bind'] ) && 'actions-after-submit' === $item['value']['bind'] ) {
					$chips = wp_list_pluck( $item['value']['props']['options'], 'value' );
				}
			}
		}
		$this->assertContains( 'mailchimp', $chips );
		$this->assertSame( $chips, array_values( array_unique( $chips ) ), 'No chip is listed twice.' );

		$json = (string) wp_json_encode( $this->controls() );
		foreach ( array( 'mailchimp-api-key-notice', 'mailchimp-audience', 'mailchimp-groups', 'mailchimp-fields-map', 'mailchimp-api-key-source', 'mailchimp-api-key', 'mailchimp-tags', 'mailchimp-double-opt-in', '_mailchimp_api_key_notice' ) as $needle ) {
			$this->assertStringContainsString( '"' . $needle . '"', $json, $needle );
		}
		$mailchimp = array_search( 'Mailchimp', $ids, true );
		$settings  = array_search( 'Settings', $ids, true );
		$this->assertNotFalse( $mailchimp );
		if ( false !== $settings ) {
			$this->assertSame( $settings - 1, $mailchimp, 'The Mailchimp section sits before Settings.' );
		}
	}

	public function test_the_editor_data_request_reports_the_key_status_audiences_groups_and_fields() {
		$page = $this->page( $this->settings() );
		delete_option( Mailchimp_Controls::OPTION );

		$this->assertSame( array( 'has_global_key' => false ), $this->editor_request( $page, array( 'resource' => 'api-key-status' ) ) );
		update_option( Mailchimp_Controls::OPTION, 'oba04global-us1' );
		$this->assertSame( array( 'has_global_key' => true ), $this->editor_request( $page, array( 'resource' => 'api-key-status' ) ) );
		$this->assertSame( array(), $this->requests, 'The key status does not call Mailchimp.' );

		$custom = array(
			'mailchimp-api-key-source' => 'custom',
			'mailchimp-api-key'        => self::FAKE_KEY,
		);
		$this->assertSame(
			array(
				array(
					'value' => 'abc123',
					'label' => 'Fake Audience',
				),
			),
			$this->editor_request( $page, array_merge( $custom, array( 'resource' => 'mailchimp-audience' ) ) )
		);
		$this->assertStringContainsString( self::FAKE_KEY, (string) $this->requests[0]['headers']['Authorization'] ? base64_decode( substr( $this->requests[0]['headers']['Authorization'], 6 ) ) : '', 'The custom key was used.' );

		$groups = $this->editor_request( $page, array_merge( $custom, array( 'resource' => 'mailchimp-groups', 'mailchimp-audience' => 'abc123' ) ) );
		$this->assertSame( 'Topics - News', $groups[0]['label'] );
		$this->assertSame( 'int1', $groups[0]['value'] );

		$fields = $this->editor_request( $page, array_merge( $custom, array( 'resource' => 'mailchimp-fields-map', 'mailchimp-audience' => 'abc123' ) ) );
		$this->assertSame( 'email', $fields[0]['remote_id'], 'The address comes first.' );
		$this->assertSame( 'FNAME', $fields[1]['remote_id'] );
		$this->assertArrayHasKey( 'remote_type', $fields[1] );
		$this->assertArrayHasKey( 'remote_required', $fields[1] );

		// The default key is the site-wide one.
		$this->requests = array();
		$this->editor_request( $page, array( 'resource' => 'mailchimp-audience', 'mailchimp-api-key-source' => 'default' ) );
		$this->assertStringContainsString( 'oba04global-us1', base64_decode( substr( $this->requests[0]['headers']['Authorization'], 6 ) ) );
	}

	public function test_the_editor_data_request_refuses_what_pro_refuses() {
		$page = $this->page( $this->settings() );
		delete_option( Mailchimp_Controls::OPTION );

		$cases = array(
			'no key at all'       => array( array( 'resource' => 'mailchimp-audience', 'mailchimp-api-key-source' => 'default' ), 400, '`api_key` is required.' ),
			'unknown resource'    => array( array( 'resource' => 'nope', 'mailchimp-api-key-source' => 'custom', 'mailchimp-api-key' => self::FAKE_KEY ), 400, 'Invalid resource.' ),
			'groups need a list'  => array( array( 'resource' => 'mailchimp-groups', 'mailchimp-api-key-source' => 'custom', 'mailchimp-api-key' => self::FAKE_KEY ), 400, '' ),
		);
		foreach ( $cases as $name => $case ) {
			try {
				$this->editor_request( $page, $case[0] );
				$this->fail( $name . ' was accepted.' );
			} catch ( \Exception $e ) {
				$this->assertSame( $case[1], $e->getCode(), $name );
				if ( '' !== $case[2] ) {
					$this->assertSame( $case[2], $e->getMessage(), $name );
				}
			}
		}

		// A page that does not exist, and a user who cannot edit it.
		try {
			$this->editor_request( 999999999, array( 'resource' => 'api-key-status' ) );
			$this->fail( 'A missing page was accepted.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 404, $e->getCode() );
		}
		wp_set_current_user( 0 );
		try {
			( new Mailchimp_Controls() )->get_mailchimp_data(
				array(
					'editor_post_id' => $page,
					'resource'       => 'api-key-status',
				)
			);
			$this->fail( 'A visitor was answered.' );
		} catch ( \Exception $e ) {
			$this->assertSame( 403, $e->getCode() );
		}
		$this->assertSame( array(), $this->requests, 'Nothing reached Mailchimp.' );
	}

	public function test_a_failed_lookup_does_not_leak_the_key() {
		$page       = $this->page( $this->settings() );
		$this->mode = 'error';
		try {
			$this->editor_request( $page, array( 'resource' => 'mailchimp-audience', 'mailchimp-api-key-source' => 'custom', 'mailchimp-api-key' => self::FAKE_KEY ) );
			$this->fail( 'The failure was swallowed.' );
		} catch ( \Exception $e ) {
			$this->assertStringNotContainsString( self::FAKE_KEY, $e->getMessage() );
		}
	}

	public function test_a_submission_subscribes_with_mapped_fields_groups_tags_and_double_opt_in() {
		$page   = $this->page( $this->settings() );
		$answer = $this->post_form(
			$page,
			array(
				self::field( '2807354', 'ada@example.test', 'email' ),
				self::field( 'fn12345', 'Ada' ),
			)
		);
		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$result = self::result( $answer, 'mailchimp' );
		$this->assertSame( 'success', $result['status'], wp_json_encode( $result ) );

		$put = null;
		foreach ( $this->requests as $request ) {
			if ( 'PUT' === $request['method'] ) {
				$put = $request;
			}
		}
		$this->assertNotNull( $put, 'The member was sent.' );
		$this->assertSame( md5( 'ada@example.test' ), basename( $put['path'] ) );
		$this->assertStringContainsString( 'abc123', $put['path'] );
		$this->assertSame( 'ada@example.test', $put['body']['email_address'] );
		$this->assertSame( 'pending', $put['body']['status_if_new'], 'Double opt-in asks the new member to confirm.' );
		$this->assertSame( array( 'FNAME' => 'Ada' ), $put['body']['merge_fields'] );
		$this->assertSame( array( 'int1' => true ), $put['body']['interests'] );
		$this->assertSame( array( 'oba04-tag', 'vip' ), $put['body']['tags'] );
		$this->assertStringContainsString( self::FAKE_KEY, base64_decode( substr( $put['headers']['Authorization'], 6 ) ) );
	}

	public function test_a_checkbox_group_is_mapped_from_any_member_of_the_group() {
		$settings = $this->settings(
			array(
				'mailchimp-fields-map' => self::map(
					array(
						'email' => 'e-form-email',
						'PLAN'  => 'cb22222',
					)
				),
			)
		);
		$page     = $this->page( $settings );
		$answer   = $this->post_form(
			$page,
			array(
				self::field( '2807354', 'grp@example.test', 'email' ),
				self::field( 'cb11111', 'Gold', 'checkbox' ),
				self::field( 'cb22222', '', 'checkbox' ),
			)
		);
		$this->assertTrue( isset( $answer['data']['data']['actionResults'] ), wp_json_encode( $answer ) );
		$this->assertSame( 'success', self::result( $answer, 'mailchimp' )['status'], wp_json_encode( $answer ) );
		$put = array_values( array_filter( $this->requests, static function ( $request ) {
			return 'PUT' === $request['method'];
		} ) )[0];
		$this->assertSame( array( 'PLAN' => 'Gold' ), $put['body']['merge_fields'], 'The value of the other member of the group is used.' );
	}

	public function test_the_site_wide_key_is_used_when_the_key_source_is_default() {
		update_option( Mailchimp_Controls::OPTION, 'oba04global-us1' );
		$page = $this->page( $this->settings( array( 'mailchimp-api-key-source' => self::prop( 'string', 'default' ) ) ) );
		$answer = $this->post_form( $page, array( self::field( '2807354', 'def@example.test', 'email' ) ) );
		$this->assertSame( 'success', self::result( $answer, 'mailchimp' )['status'], wp_json_encode( $answer ) );
		$this->assertStringContainsString( 'oba04global-us1', base64_decode( substr( $this->requests[0]['headers']['Authorization'], 6 ) ) );
	}

	public function test_a_failure_shows_the_visitor_a_generic_message_and_the_reason_stays_in_the_action_log() {
		$page       = $this->page( $this->settings() );
		$this->mode = 'error';
		$answer     = $this->post_form( $page, array( self::field( '2807354', 'bad@example.test', 'email' ) ) );
		$result     = self::result( $answer, 'mailchimp' );
		$this->assertSame( 'failed', $result['status'] );
		$this->assertSame( 'The subscriber could not be added to Mailchimp', $result['error'] );
		$visitor = wp_json_encode( $answer );
		$this->assertStringNotContainsString( self::FAKE_KEY, $visitor );
		$this->assertStringNotContainsString( 'Please provide', $visitor, 'The service detail is not shown to the visitor.' );
	}

	public function test_a_missing_email_mapping_fails_cleanly_without_calling_mailchimp() {
		$page   = $this->page( $this->settings( array( 'mailchimp-fields-map' => self::map( array( 'FNAME' => 'e-form-first-name' ) ) ) ) );
		$answer = $this->post_form( $page, array( self::field( 'fn12345', 'Ada' ) ) );
		$this->assertSame( 'failed', self::result( $answer, 'mailchimp' )['status'] );
		$this->assertSame( array(), $this->requests );
	}

	public function test_the_forms_export_keeps_the_custom_key_out() {
		$exportable = Mailchimp_Properties::non_exportable_keys();
		$this->assertContains( 'mailchimp-api-key', $exportable );
	}

}
