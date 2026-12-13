<?php
/**
 * Storing a submission: every write is checked and a failed save is reported to the visitor.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Actions\Save_To_Database;
use OpenBuilder\Widgets\Forms\Form_Record;
use OpenBuilder\Widgets\Forms\Submissions\Migration;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

/**
 * Runs against scratch tables (their own prefix) in the real database.
 */
class SubmissionsStorageTest extends TestCase {

	private $prefix;

	protected function setUp(): void {
		global $wpdb;
		$this->prefix = $wpdb->prefix;
		$wpdb->prefix = 'zzsto_';
		$this->drop_tables();
		$this->install();
	}

	protected function tearDown(): void {
		global $wpdb;
		$this->drop_tables();
		$wpdb->prefix = $this->prefix;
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

	private function rows( $table ) {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" ); // phpcs:ignore
	}

	private function data( array $extra = array() ) {
		return array_merge(
			array(
				'main_meta_id'  => 0,
				'post_id'       => 1,
				'referer'       => 'http://example.test/',
				'referer_title' => 'Title',
				'element_id'    => 'abc1234',
				'form_name'     => 'Contact',
				'campaign_id'   => 0,
				'user_id'       => 0,
				'user_ip'       => '127.0.0.1',
				'user_agent'    => 'test',
				'meta'          => '{}',
			),
			$extra
		);
	}

	private function fields() {
		return array(
			array( 'id' => 'name', 'type' => 'text', 'value' => 'Ada' ),
			array( 'id' => 'email', 'type' => 'email', 'value' => 'ada@example.test' ),
		);
	}

	public function test_submission_is_stored_with_its_values() {
		$id = Query::add_submission( $this->data(), $this->fields() );
		$this->assertGreaterThan( 0, $id );
		$this->assertSame( 1, $this->rows( Query::table() ) );
		$this->assertSame( 2, $this->rows( Query::values_table() ) );
	}

	public function test_a_failing_value_write_rolls_the_whole_submission_back() {
		global $wpdb;
		$wpdb->query( 'DROP TABLE `' . Query::values_table() . '`' ); // phpcs:ignore

		$id = Query::add_submission( $this->data(), $this->fields() );

		$this->assertSame( 0, $id );
		$this->assertSame( 0, $this->rows( Query::table() ), 'No parent row may stay behind without its values.' );
	}

	public function test_text_longer_than_its_column_is_cut_instead_of_losing_the_submission() {
		$id = Query::add_submission( $this->data( array( 'form_name' => str_repeat( 'é', 80 ), 'referer_title' => str_repeat( 'T', 400 ) ) ), $this->fields() );
		$this->assertGreaterThan( 0, $id );
		$row = Query::get_submission( $id );
		$this->assertSame( 60, mb_strlen( $row['form_name'], 'UTF-8' ) );
		$this->assertSame( 300, mb_strlen( $row['referer_title'], 'UTF-8' ) );
	}

	private function run_action( $form_name ) {
		$form   = array(
			'id'         => 'abc1234',
			'widgetType' => 'form',
			'settings'   => array(
				'form_name'      => $form_name,
				'form_post_id'   => 1,
				'edit_post_id'   => 1,
				'submit_actions' => array( 'save-to-database' ),
				'form_fields'    => array(
					array( 'custom_id' => 'name', 'field_type' => 'text', 'field_label' => 'Name' ),
				),
			),
		);
		$record = new Form_Record( array( 'name' => 'Ada' ), $form );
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

	public function test_action_stores_a_submission_whose_form_name_is_too_long() {
		$this->run_action( str_repeat( 'N', 75 ) );
		$this->assertSame( 1, $this->rows( Query::table() ) );
	}

	public function test_action_reports_a_failed_save_instead_of_succeeding() {
		global $wpdb;
		$wpdb->query( 'DROP TABLE `' . Query::values_table() . '`' ); // phpcs:ignore

		$this->expectException( Exception::class );
		$this->expectExceptionMessage( 'Could not save the submission.' );
		$this->run_action( 'Contact' );
	}
}
