<?php
/**
 * Submissions tables: every index is created (also where MySQL refuses long prefixes) and
 * sites that missed some get them on the next run.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Submissions\Migration;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use PHPUnit\Framework\TestCase;

/**
 * Runs the migration against scratch tables (their own prefix) in the real database.
 */
class SubmissionsMigrationTest extends TestCase {

	private $prefix;

	private $options = array();

	protected function setUp(): void {
		global $wpdb;
		$this->prefix = $wpdb->prefix;
		foreach ( array( Migration::OPTION, Migration::INDEX_OPTION ) as $option ) {
			$this->options[ $option ] = get_option( $option, null );
		}
		$wpdb->prefix = 'zzmig_';
		$this->drop_tables();
		$this->reset();
	}

	protected function tearDown(): void {
		global $wpdb;
		$this->drop_tables();
		$wpdb->prefix = $this->prefix;
		foreach ( $this->options as $option => $value ) {
			null === $value ? delete_option( $option ) : update_option( $option, $value );
		}
		delete_transient( Migration::RETRY_TRANSIENT );
		$this->reset();
	}

	private function reset() {
		$property = new ReflectionProperty( Migration::class, 'checked' );
		$property->setAccessible( true );
		$property->setValue( null, false );
		delete_option( Migration::OPTION );
		delete_option( Migration::INDEX_OPTION );
		delete_transient( Migration::RETRY_TRANSIENT );
	}

	private function drop_tables() {
		global $wpdb;
		foreach ( array( Query::table(), Query::values_table(), Query::log_table() ) as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore
		}
	}

	private function index_names( $table ) {
		global $wpdb;
		return array_unique( $wpdb->get_col( "SHOW INDEX FROM `{$table}`", 2 ) ); // phpcs:ignore
	}

	public function test_fresh_install_gets_every_index_and_the_versions() {
		Migration::install();

		$names = $this->index_names( Query::table() );
		foreach ( array( 'hash_id_unique_index', 'hash_id_index', 'type_index', 'element_id_index', 'referer_index', 'referer_title_index', 'status_index' ) as $name ) {
			$this->assertContains( $name, $names );
		}
		$this->assertContains( 'key_index', $this->index_names( Query::values_table() ) );
		$this->assertContains( 'action_name_index', $this->index_names( Query::log_table() ) );
		$this->assertSame( Migration::VERSION, (int) get_option( Migration::OPTION ) );
		$this->assertSame( Migration::INDEX_VERSION, (int) get_option( Migration::INDEX_OPTION ) );
	}

	public function test_site_that_already_recorded_version_five_without_indexes_is_repaired() {
		global $wpdb;
		Migration::install();
		foreach ( array( 'hash_id_unique_index', 'hash_id_index', 'type_index', 'element_id_index' ) as $name ) {
			$wpdb->query( 'ALTER TABLE `' . Query::table() . "` DROP INDEX `{$name}`" ); // phpcs:ignore
		}
		$wpdb->query( 'ALTER TABLE `' . Query::values_table() . '` DROP INDEX `key_index`' ); // phpcs:ignore
		// What the broken release left behind: version 5 recorded, no repair marker.
		$this->reset();
		update_option( Migration::OPTION, 5 );

		Migration::install();

		$this->assertContains( 'hash_id_unique_index', $this->index_names( Query::table() ) );
		$this->assertContains( 'element_id_index', $this->index_names( Query::table() ) );
		$this->assertContains( 'key_index', $this->index_names( Query::values_table() ) );
		$this->assertSame( Migration::INDEX_VERSION, (int) get_option( Migration::INDEX_OPTION ) );
	}

	public function test_the_repair_marker_only_advances_after_every_index_exists() {
		global $wpdb;
		Migration::install();
		$table = Query::table();
		$wpdb->query( "ALTER TABLE `{$table}` DROP INDEX `hash_id_unique_index`" ); // phpcs:ignore
		// Two rows with one hash: the unique index cannot be rebuilt.
		foreach ( array( 1, 2 ) as $n ) {
			$wpdb->query( "INSERT INTO `{$table}` (hash_id, main_meta_id, post_id, referer, element_id, form_name, campaign_id, user_ip, user_agent, status, created_at_gmt, updated_at_gmt, created_at, updated_at) VALUES ('same', 0, 1, '', 'abc', 'f', 0, '', '', 'new', NOW(), NOW(), NOW(), NOW())" ); // phpcs:ignore
		}
		$this->reset();
		update_option( Migration::OPTION, 5 );

		Migration::install();

		$this->assertNotContains( 'hash_id_unique_index', $this->index_names( $table ) );
		$this->assertContains( 'status_index', $this->index_names( $table ), 'The indexes that can be built still are.' );
		$this->assertSame( 0, (int) get_option( Migration::INDEX_OPTION ) );
	}
}
