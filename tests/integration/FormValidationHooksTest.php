<?php
/**
 * Validation skip filters and submission snapshots (package H02).
 *
 * @package OpenBuilder
 */

use OpenBuilder\Compat\ProHooks;
use OpenBuilder\Widgets\Forms\Actions\Save_To_Database;
use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;
use OpenBuilder\Widgets\Forms\Submissions\Migration;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use OpenBuilder\Widgets\Forms\Submissions\Snapshots;
use PHPUnit\Framework\TestCase;

/**
 * The skip filters only work through a callback registered on the server.
 */
class FormValidationHooksTest extends TestCase {

	/**
	 * Real table prefix, restored after the scratch tables.
	 *
	 * @var string
	 */
	private $prefix;

	/**
	 * Hooks added by a test: array( kind, hook, callback ).
	 *
	 * @var array
	 */
	private $added = array();

	/**
	 * Posts created by a test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function setUp(): void {
		global $wpdb;
		$this->prefix = $wpdb->prefix;
		$wpdb->prefix = 'zzval_';
		$this->drop_tables();
		$this->install();
		$_POST = array();
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->added as $hook ) {
			remove_filter( $hook[0], $hook[1], 10 );
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->drop_tables();
		$wpdb->prefix = $this->prefix;
		$_POST        = array();
	}

	/**
	 * Skips a test that registers callbacks on the premium hook names.
	 */
	private function require_premium_hooks() {
		if ( ! ProHooks::is_active() ) {
			$this->markTestSkipped( 'The pro-hooks module is off.' );
		}
	}

	private function install() {
		$property = new ReflectionProperty( Migration::class, 'checked' );
		$property->setAccessible( true );
		$property->setValue( null, false );
		// Scratch tables must not touch the real version markers.
		add_filter( 'pre_update_option_' . Migration::OPTION, '__return_false' );
		add_filter( 'pre_update_option_' . Migration::INDEX_OPTION, '__return_false' );
		add_filter( 'pre_option_' . Migration::OPTION, '__return_zero' );
		add_filter( 'pre_option_' . Migration::INDEX_OPTION, '__return_zero' );
		Migration::install();
		remove_filter( 'pre_update_option_' . Migration::OPTION, '__return_false' );
		remove_filter( 'pre_update_option_' . Migration::INDEX_OPTION, '__return_false' );
		remove_filter( 'pre_option_' . Migration::OPTION, '__return_zero' );
		remove_filter( 'pre_option_' . Migration::INDEX_OPTION, '__return_zero' );
		$property->setValue( null, true );
		delete_transient( Migration::RETRY_TRANSIENT );
	}

	private function drop_tables() {
		global $wpdb;
		foreach ( array( Query::table(), Query::values_table(), Query::log_table() ) as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore
		}
	}

	private function add_filter( $hook, $callback, $args = 1 ) {
		add_filter( $hook, $callback, 10, $args );
		$this->added[] = array( $hook, $callback );
	}

	private function handler() {
		return ( new ReflectionClass( Ajax_Handler::class ) )->newInstanceWithoutConstructor();
	}

	private function form( array $extra = array() ) {
		return array(
			'id'         => 'val1234',
			'widgetType' => 'form',
			'settings'   => array_merge(
				array(
					'form_name'      => 'Validation form',
					'form_post_id'   => 1,
					'edit_post_id'   => 1,
					'submit_actions' => array( 'save-to-database' ),
					'form_fields'    => array(
						array(
							'custom_id'   => 'name',
							'field_type'  => 'text',
							'field_label' => 'Name',
							'required'    => 'true',
						),
						array(
							'custom_id'   => 'trap',
							'field_type'  => 'honeypot',
							'field_label' => 'Trap',
						),
						array(
							'custom_id'   => 'captcha',
							'field_type'  => 'recaptcha',
							'field_label' => 'Captcha',
						),
					),
				),
				$extra
			),
		);
	}

	private function record( array $sent, array $extra = array() ) {
		return new Form_Record( $sent, $this->form( $extra ) );
	}

	public function test_without_callbacks_invalid_submissions_keep_failing() {
		$handler = $this->handler();
		$this->assertFalse( $this->record( array( 'name' => '' ) )->validate( $handler ) );
		$this->assertArrayHasKey( 'name', $handler->errors );

		$handler = $this->handler();
		$this->assertFalse( $this->record( array( 'name' => 'Ada', 'trap' => 'bot' ) )->validate( $handler ) );
		$this->assertArrayHasKey( 'invalid_form', $handler->errors );
	}

	public function test_a_request_cannot_turn_the_skip_filters_on() {
		$_POST = array(
			'skip_all'   => '1',
			'skip_types' => array( 'honeypot' ),
			'form_fields' => array( 'name' => '', 'trap' => 'bot' ),
		);
		$handler = $this->handler();
		$record  = $this->record( array( 'name' => '', 'trap' => 'bot' ) );
		$this->assertFalse( $record->validate( $handler ) );
		$this->assertArrayHasKey( 'name', $handler->errors );
		$this->assertArrayHasKey( 'invalid_form', $handler->errors );
		$this->assertArrayHasKey( 'trap', $record->get( 'fields' ) );
	}

	public function test_skip_types_removes_a_field_type_and_keeps_every_other_check() {
		$this->require_premium_hooks();
		$seen  = 0;
		$types = array( 'honeypot', 'recaptcha' );
		$this->add_filter(
			'elementor_pro/forms/validation/skip_types',
			static function ( $list ) use ( &$seen, &$types ) {
				++$seen;
				return array_merge( $list, $types );
			}
		);

		$handler = $this->handler();
		$record  = $this->record( array( 'name' => 'Ada', 'trap' => 'bot', 'captcha' => 'token' ) );
		$ok      = $record->validate( $handler );
		$this->assertSame( array(), $handler->errors );
		$this->assertTrue( $ok );
		$this->assertSame( 1, $seen );
		$this->assertSame( array( 'name' ), array_keys( $record->get( 'fields' ) ) );

		// A required field still fails.
		$handler = $this->handler();
		$this->assertFalse( $this->record( array( 'name' => '', 'trap' => 'bot' ) )->validate( $handler ) );
		$this->assertArrayHasKey( 'name', $handler->errors );
		$this->assertArrayNotHasKey( 'invalid_form', $handler->errors );

		// Only the honeypot type is skipped: the captcha check (when it is set up on the site) and the required check stay.
		$types   = array( 'honeypot' );
		$handler = $this->handler();
		$record  = $this->record( array( 'name' => '', 'trap' => 'bot' ) );
		$this->assertFalse( $record->validate( $handler ) );
		$this->assertArrayHasKey( 'name', $handler->errors );
		$this->assertArrayNotHasKey( 'trap', $record->get( 'fields' ) );
		$this->assertArrayHasKey( 'captcha', $record->get( 'fields' ) );
	}

	public function test_skipped_field_types_do_not_run_their_validators() {
		$this->require_premium_hooks();
		$ran = array();
		$cb  = static function ( $field ) use ( &$ran ) {
			$ran[] = $field['id'];
		};
		add_action( 'elementor_pro/forms/validation/honeypot', $cb, 10, 3 );
		add_action( 'elementor_pro/forms/validation/text', $cb, 10, 3 );
		$this->add_filter(
			'openbuilder/forms/validation/skip_types',
			static function () {
				return array( 'honeypot' );
			}
		);

		$this->record( array( 'name' => 'Ada' ) )->validate( $this->handler() );
		remove_action( 'elementor_pro/forms/validation/honeypot', $cb, 10 );
		remove_action( 'elementor_pro/forms/validation/text', $cb, 10 );
		$this->assertSame( array( 'name' ), $ran );
	}

	public function test_skip_all_returns_early_and_strips_captcha_and_honeypot_values() {
		$this->require_premium_hooks();
		$general = 0;
		$count   = static function () use ( &$general ) {
			++$general;
		};
		add_action( 'elementor_pro/forms/validation', $count, 10, 2 );
		$calls = 0;
		$this->add_filter(
			'elementor_pro/forms/validation/skip_all',
			static function ( $skip, $record, $handler ) use ( &$calls ) {
				++$calls;
				return $record instanceof Form_Record && $handler instanceof Ajax_Handler ? true : $skip;
			},
			3
		);

		$handler = $this->handler();
		$record  = $this->record( array( 'name' => '', 'trap' => 'bot', 'captcha' => 'token' ) );
		$this->assertTrue( $record->validate( $handler ) );
		remove_action( 'elementor_pro/forms/validation', $count, 10 );

		$this->assertSame( 1, $calls );
		$this->assertSame( 0, $general, 'No validation hook runs when everything is skipped.' );
		$this->assertSame( array(), $handler->errors );
		$this->assertSame( array( 'name' ), array_keys( $record->get( 'fields' ) ) );
		$formatted = wp_json_encode( $record->get_formatted_data() );
		$this->assertStringNotContainsString( 'bot', $formatted );
		$this->assertStringNotContainsString( 'token', $formatted );
	}

	public function test_skip_all_strip_types_can_be_changed() {
		$this->require_premium_hooks();
		$defaults = array();
		$this->add_filter( 'openbuilder/forms/validation/skip_all', '__return_true' );
		$this->add_filter(
			'elementor_pro/forms/validation/skip_all_strip_types',
			static function ( $types ) use ( &$defaults ) {
				$defaults = $types;
				return array( 'honeypot' );
			}
		);

		$record = $this->record( array( 'name' => 'Ada', 'trap' => 'bot', 'captcha' => 'token' ) );
		$this->assertTrue( $record->validate( $this->handler() ) );
		$this->assertSame( array( 'name', 'captcha' ), array_keys( $record->get( 'fields' ) ) );
		$this->assertSame( array( 'recaptcha', 'recaptcha_v3', 'honeypot', 'hcaptcha', 'turnstile' ), $defaults );
	}

	public function test_skipped_values_never_reach_the_stored_submission() {
		$this->require_premium_hooks();
		$this->add_filter( 'elementor_pro/forms/validation/skip_all', '__return_true' );
		$post = self::factory_post();
		$this->posts[] = $post;

		$form   = $this->form( array( 'form_post_id' => $post, 'edit_post_id' => $post ) );
		$record = new Form_Record( array( 'name' => 'Ada', 'trap' => 'bot', 'captcha' => 'token' ), $form );
		$this->assertTrue( $record->validate( $this->handler() ) );
		$this->run_action( $record, $form );

		global $wpdb;
		$values = $wpdb->get_col( 'SELECT value FROM `' . Query::values_table() . '`' ); // phpcs:ignore
		$this->assertSame( array( 'Ada' ), $values );
	}

	public function test_snapshot_applies_the_render_filters() {
		$this->require_premium_hooks();
		$post = self::factory_post();
		$this->posts[] = $post;

		$seen = array();
		$this->add_filter(
			'elementor_pro/forms/render/item',
			static function ( $item, $index, $widget ) use ( &$seen ) {
				$seen[] = array( $index, $item['custom_id'], is_object( $widget ) );
				return $item;
			},
			3
		);
		$this->add_filter(
			'elementor_pro/forms/render/item/text',
			static function ( $item ) {
				$item['field_label'] .= ' (filtered)';
				return $item;
			},
			3
		);
		$this->add_filter(
			'openbuilder/forms/render/item/select',
			static function ( $item ) {
				$item['field_options'] = "one\ntwo";
				return $item;
			},
			3
		);

		$extra  = array(
			'form_post_id' => $post,
			'edit_post_id' => $post,
			'form_fields'  => array(
				array( 'custom_id' => 'name', 'field_type' => 'text', 'field_label' => 'Name' ),
				array( 'custom_id' => 'pick', 'field_type' => 'select', 'field_label' => 'Pick' ),
				array( 'custom_id' => 'trap', 'field_type' => 'honeypot', 'field_label' => 'Trap' ),
			),
		);
		$form   = $this->form( $extra );
		$record = new Form_Record( array( 'name' => 'Ada' ), $form );
		$this->run_action( $record, $form );

		$snapshot = Snapshots::find( $post, 'val1234' );
		$this->assertSame( 'Name (filtered)', $snapshot['fields'][0]['label'] );
		$this->assertSame( array( 'one', 'two' ), $snapshot['fields'][1]['options'] );
		$this->assertSame( 'pick', $snapshot['fields'][1]['id'] );
		$this->assertSame( 3, count( $seen ) );
		$this->assertSame( array( 0, 'name', true ), $seen[0] );
		$this->assertSame( array( 2, 'trap', true ), $seen[2] );
	}

	private static function factory_post() {
		return wp_insert_post(
			array(
				'post_title'  => 'H02 scratch',
				'post_status' => 'draft',
				'post_type'   => 'post',
			)
		);
	}

	private function run_action( $record, $form ) {
		$handler = new class( $form ) {
			private $form;
			public function __construct( $form ) {
				$this->form = $form;
			}
			public function get_current_form() {
				return $this->form;
			}
		};
		( new Save_To_Database() )->run( $record, $handler );
	}
}
