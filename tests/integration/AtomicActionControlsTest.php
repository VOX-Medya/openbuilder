<?php
/**
 * Collect submissions and popup actions can be set up in the atomic form editor and run.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Atomic\Collection_Controls;
use OpenBuilder\Widgets\Forms\Atomic\Popup_Controls;
use OpenBuilder\Widgets\Forms\Module as Forms_Module;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

/**
 * Props schema, editor controls and the submit run of both actions.
 */
class AtomicActionControlsTest extends TestCase {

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
	 * Submissions option before the test.
	 *
	 * @var mixed
	 */
	private $option;

	protected function setUp(): void {
		if ( ! did_action( 'elementor/init' ) || ! Popup_Controls::is_available() ) {
			$this->markTestSkipped( 'Atomic forms with popups are not available.' );
		}
		$this->option = get_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION, null );
		if ( ! Query::tables_exist() ) {
			$this->markTestSkipped( 'The submissions tables are missing.' );
		}
		add_filter( 'pre_wp_mail', '__return_true' );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		$_POST = array();
	}

	protected function tearDown(): void {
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
		if ( null === $this->option ) {
			delete_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION );
		} else {
			update_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION, $this->option );
		}
		$_POST = array();
		wp_set_current_user( 0 );
	}

	public function die_handler() {
		return function () {
			throw new RuntimeException( 'wp_die' );
		};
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
	 * Options of the actions chips control.
	 *
	 * @return string[]
	 */
	private function action_chips() {
		foreach ( $this->controls() as $section ) {
			foreach ( isset( $section['value']['items'] ) ? $section['value']['items'] : array() as $item ) {
				if ( isset( $item['value']['bind'] ) && 'actions-after-submit' === $item['value']['bind'] ) {
					return wp_list_pluck( $item['value']['props']['options'], 'value' );
				}
			}
		}
		return array();
	}

	/**
	 * A popup template.
	 *
	 * @param string $status Post status.
	 * @param string $type   Template type.
	 * @return int
	 */
	private function popup( $status = 'publish', $type = 'popup' ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => $status,
				'post_title'  => 'OBA03 popup ' . $status . ' ' . $type,
			)
		);
		update_post_meta( $id, '_elementor_template_type', $type );
		$this->posts[] = $id;
		return $id;
	}

	/**
	 * Saves a page with a form of the given settings, posts to it.
	 *
	 * @param array $settings Form settings.
	 * @return array The JSON answer.
	 */
	private function submit( array $settings ) {
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'OBA03 form',
			)
		);
		$this->posts[] = $page;
		update_post_meta( $page, '_elementor_edit_mode', 'builder' );
		$field = array(
			'id'         => 'fld1234',
			'elType'     => 'widget',
			'widgetType' => 'e-form-input',
			'settings'   => array( '_cssid' => self::prop( 'string', 'email' ) ),
			'elements'   => array(),
			'version'    => '0.0',
		);
		$form  = array(
			'id'         => 'frm1234',
			'elType'     => 'widget',
			'widgetType' => 'e-form',
			'settings'   => $settings,
			'elements'   => array( $field ),
			'version'    => '0.0',
		);
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( array( 'id' => 'sec1', 'elType' => 'container', 'settings' => array(), 'elements' => array( $form ) ) ) ) ) );

		$_POST = array(
			'action'      => 'elementor_pro_atomic_forms_send_form',
			'_nonce'      => wp_create_nonce( 'elementor_pro_atomic_forms_send_form' ),
			'post_id'     => (string) $page,
			'form_id'     => 'frm1234',
			'form_name'   => 'OBA03',
			'form_fields' => wp_slash(
				array(
					array(
						'id'    => 'email',
						'type'  => 'text',
						'label' => 'Email',
						'name'  => 'email',
						'value' => 'a03@example.test',
					),
				)
			),
		);

		$_SERVER['REMOTE_ADDR']     = '203.0.113.9';
		$_SERVER['HTTP_USER_AGENT'] = 'OBA03-agent';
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

	private static function result( array $answer, $type ) {
		foreach ( $answer['data']['data']['actionResults'] as $result ) {
			if ( $type === $result['type'] ) {
				return $result;
			}
		}
		return null;
	}

	public function test_the_popup_props_follow_elementor_pros_names_and_show_only_for_the_popup_action() {
		$schema = $this->form_element()::get_props_schema();
		foreach ( array( 'popup-action', 'popup-id', 'popup-do-not-show-again', 'submissions_metadata' ) as $key ) {
			$this->assertArrayHasKey( $key, $schema, $key );
		}
		$this->assertSame( 'none', $schema['popup-action']->get_default()['value'] );
		$this->assertStringContainsString( '"enum":["none","open","close"]', wp_json_encode( $schema['popup-action'] ) );
		$this->assertSame( 'query', $schema['popup-id']::get_key() );
		$this->assertStringContainsString( 'popup', wp_json_encode( $schema['popup-id']->get_dependencies() ) );
		$this->assertStringContainsString( '"close"', wp_json_encode( $schema['popup-do-not-show-again']->get_dependencies() ) );
		$this->assertStringContainsString( 'collect-submissions', wp_json_encode( $schema['submissions_metadata']->get_dependencies() ) );
	}

	public function test_the_editor_offers_the_popup_and_collect_chips_with_their_sections() {
		delete_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION );
		$chips = $this->action_chips();
		$this->assertContains( 'collect-submissions', $chips );
		$this->assertContains( 'popup', $chips );
		$this->assertContains( 'webhook', $chips );
		$this->assertLessThan( array_search( 'webhook', $chips, true ), array_search( 'collect-submissions', $chips, true ), 'Collect comes before Webhook.' );
		$this->assertSame( $chips, array_values( array_unique( $chips ) ), 'No chip is listed twice.' );

		$json = wp_json_encode( $this->controls() );
		foreach ( array( 'popup-action', 'popup-id', 'popup-do-not-show-again', 'submissions_metadata' ) as $bind ) {
			$this->assertStringContainsString( '"bind":"' . $bind . '"', $json, $bind );
		}
		$this->assertStringContainsString( 'Include metadata', $json );
		$this->assertSame( 1, substr_count( $json, '"bind":"submissions_metadata"' ), 'One metadata control.' );
	}

	public function test_the_collect_chip_is_hidden_while_submissions_are_turned_off() {
		update_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION, '1' );
		$chips = $this->action_chips();
		$this->assertNotContains( 'collect-submissions', $chips );
		$this->assertContains( 'popup', $chips );
	}

	public function test_a_saved_collect_action_keeps_only_the_chosen_metadata() {
		delete_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION );
		$answer = $this->submit(
			array(
				'actions-after-submit' => self::strings( array( 'collect-submissions' ) ),
				'submissions_metadata' => self::strings( array( 'user_agent', 'bogus' ) ),
			)
		);
		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$collect = self::result( $answer, 'collect-submissions' );
		$this->assertSame( 'success', $collect['status'] );

		$row = Query::get_submission( $collect['submissionId'] );
		$this->assertSame( '', $row['user_ip'], 'The IP was not chosen.' );
		$this->assertSame( 'OBA03-agent', $row['user_agent'] );
		$this->assertSame( 'frm1234', $row['element_id'] );
		$this->assertSame( 'a03@example.test', $row['values'][0]['value'] );
	}

	public function test_collect_and_popup_run_together_and_the_action_log_shows_both() {
		delete_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION );
		$popup  = $this->popup();
		$answer = $this->submit(
			array(
				'actions-after-submit' => self::strings( array( 'popup', 'collect-submissions' ) ),
				'submissions_metadata' => self::strings( array( 'remote_ip' ) ),
				'popup-action'         => self::prop( 'string', 'open' ),
				'popup-id'             => self::prop(
					'query',
					array(
						'id'    => self::prop( 'number', $popup ),
						'label' => self::prop( 'string', 'Popup' ),
					)
				),
			)
		);
		$this->assertTrue( $answer['success'], wp_json_encode( $answer ) );
		$this->assertSame( 'collect-submissions', $answer['data']['data']['actionResults'][0]['type'], 'Collect runs first.' );
		$open = self::result( $answer, 'popup' );
		$this->assertSame( 'success', $open['status'] );
		$this->assertSame(
			array(
				'action' => 'open',
				'id'     => $popup,
			),
			$open['popup']
		);

		$row = Query::get_submission( self::result( $answer, 'collect-submissions' )['submissionId'] );
		$this->assertSame( '203.0.113.9', $row['user_ip'] );
		$this->assertSame( '', $row['user_agent'] );
		$this->assertSame( array( 'popup' ), wp_list_pluck( $row['log'], 'action_name' ) );
		$this->assertSame( 'success', $row['log'][0]['status'] );
		$this->assertSame( 1, (int) $row['actions_succeeded_count'] );
	}

	public function test_a_popup_that_is_missing_unpublished_or_not_a_popup_does_not_open() {
		$unusable = array(
			'draft'     => $this->popup( 'draft' ),
			'private'   => $this->popup( 'private' ),
			'section'   => $this->popup( 'publish', 'section' ),
			'missing'   => 999999991,
			'not an id' => 'abc',
		);
		foreach ( $unusable as $label => $id ) {
			$this->assertSame( 0, Popup_Controls::get_popup_id( $id ), $label );
			$answer = $this->submit(
				array(
					'actions-after-submit' => self::strings( array( 'popup' ) ),
					'popup-action'         => self::prop( 'string', 'open' ),
					'popup-id'             => self::prop(
						'query',
						array( 'id' => self::prop( 'number', is_int( $id ) ? $id : 0 ) )
					),
				)
			);
			$result = self::result( $answer, 'popup' );
			$this->assertSame( 'success', $result['status'], $label );
			$this->assertArrayNotHasKey( 'popup', $result, $label );
			$this->assertSame( 'Selected popup is not available', $result['message'], $label );
		}
		$usable = $this->popup();
		$this->assertSame( $usable, Popup_Controls::get_popup_id( $usable ) );
	}

	public function test_closing_a_popup_passes_the_do_not_show_again_choice() {
		foreach ( array( true, false ) as $again ) {
			$answer = $this->submit(
				array(
					'actions-after-submit'    => self::strings( array( 'popup' ) ),
					'popup-action'            => self::prop( 'string', 'close' ),
					'popup-do-not-show-again' => self::prop( 'boolean', $again ),
				)
			);
			$result = self::result( $answer, 'popup' );
			$this->assertSame(
				array(
					'action'            => 'close',
					'do_not_show_again' => $again,
				),
				$result['popup']
			);
		}
	}

	public function test_a_saved_collect_action_fails_cleanly_when_submissions_are_turned_off() {
		update_option( Forms_Module::SUBMISSIONS_DISABLED_OPTION, '1' );
		$before = Query::get_submissions( array( 'form' => '' ) );
		$answer = $this->submit(
			array(
				'actions-after-submit' => self::strings( array( 'collect-submissions', 'email' ) ),
			)
		);
		$collect = self::result( $answer, 'collect-submissions' );
		$this->assertSame( 'failed', $collect['status'] );
		$this->assertArrayNotHasKey( 'submissionId', $collect );
		$this->assertSame( 'success', self::result( $answer, 'email' )['status'], 'The other actions still run.' );
		$this->assertSame( $before['total'], Query::get_submissions( array( 'form' => '' ) )['total'], 'Nothing was stored.' );
	}

	public function test_the_unwrapped_popup_value_is_accepted_too() {
		$popup = $this->popup();
		$this->assertSame( $popup, Popup_Controls::get_popup_id( $popup ) );
		$this->assertSame( $popup, Popup_Controls::get_popup_id( (string) $popup ) );
		$this->assertSame(
			$popup,
			Popup_Controls::get_popup_id(
				array(
					'id'    => $popup,
					'label' => 'x',
				)
			)
		);
		$this->assertSame( array( 'remote_ip', 'user_agent' ), Collection_Controls::metadata_keys() );
	}
}
