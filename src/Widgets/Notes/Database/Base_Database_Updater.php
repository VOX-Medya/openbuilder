<?php
/**
 * Base of the Notes database updater.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs the migrations that are newer than the saved version, in order.
 *
 * The version is written after every step, so a failed step is tried again next
 * time and the steps before it are not repeated. A failed step stops the run and
 * leaves the version at the last step that worked.
 */
abstract class Base_Database_Updater {

	/**
	 * Connection.
	 *
	 * @var \wpdb
	 */
	protected $wpdb;

	/**
	 * Option that holds the installed version.
	 *
	 * @var string
	 */
	protected $option_name;

	/**
	 * Message of the last failed step, empty when the last run worked.
	 *
	 * @var string
	 */
	protected $last_error = '';

	/**
	 * Constructor.
	 *
	 * @param \wpdb|null  $wpdb_instance Connection. Defaults to the global one.
	 * @param string|null $option_name   Version option. Defaults to the shared one; a different name is for tests.
	 */
	public function __construct( ?\wpdb $wpdb_instance = null, $option_name = null ) {
		if ( ! $wpdb_instance ) {
			global $wpdb;
			$wpdb_instance = $wpdb;
		}
		$this->wpdb        = $wpdb_instance;
		$this->option_name = $option_name ? (string) $option_name : $this->get_db_version_option_name();
	}

	/**
	 * Runs the migrations that are still missing.
	 *
	 * @param bool $force Run every step again, whatever the saved version. Steps only add what is missing, so this is safe.
	 * @return bool Whether the database is up to date afterwards.
	 */
	public function up( $force = false ) {
		$this->last_error = '';
		$installed        = $this->get_installed_version();
		$target           = $this->get_db_version();

		// Up to date, or made by a newer version. Nothing to do.
		if ( ! $force && $target <= $installed ) {
			return true;
		}

		$migrations = $this->get_migrations();
		ksort( $migrations );

		foreach ( $migrations as $version => $migration ) {
			if ( ! $force && $version <= $installed ) {
				continue;
			}

			try {
				$migration->up();
			} catch ( \RuntimeException $e ) {
				$this->last_error = $e->getMessage();

				/**
				 * Fires when a Notes migration step fails. The version stays at the previous step.
				 *
				 * @param int    $version Step that failed.
				 * @param string $message Database error.
				 */
				do_action( 'openbuilder/notes/migration_failed', $version, $this->last_error );
				return false;
			}

			// Never lower a version that a newer release wrote while a forced run replays old steps.
			if ( $version > $this->get_installed_version() ) {
				$this->update_db_version_option( $version );
			}
		}

		if ( $target > $this->get_installed_version() ) {
			$this->update_db_version_option( $target );
		}

		return true;
	}

	/**
	 * Message of the last failed step.
	 *
	 * @return string
	 */
	public function get_last_error() {
		return $this->last_error;
	}

	/**
	 * Registers the hook that brings the tables up to date.
	 */
	public function register() {
		// Early on `init`, so a request that needs the tables (REST, admin-ajax) finds them even if no admin screen was opened yet.
		add_action( 'init', array( $this, 'maybe_up' ), 5 );
	}

	/**
	 * Runs the migrations once, even if several requests arrive together.
	 */
	public function maybe_up() {
		if ( $this->get_db_version() <= $this->get_installed_version() ) {
			return;
		}

		$lock = $this->option_name . '_lock';

		// `add_option` is atomic on the option name, so only one request gets the lock.
		if ( ! add_option( $lock, time(), '', false ) ) {
			// A lock older than a minute belongs to a request that died.
			if ( time() - (int) get_option( $lock ) < MINUTE_IN_SECONDS ) {
				return;
			}
			delete_option( $lock );
			if ( ! add_option( $lock, time(), '', false ) ) {
				return;
			}
		}

		try {
			$this->up();
		} finally {
			delete_option( $lock );
		}
	}

	/**
	 * Installed version.
	 *
	 * @return int
	 */
	public function get_installed_version() {
		return (int) get_option( $this->option_name );
	}

	/**
	 * Saves the installed version.
	 *
	 * @param int $version Version.
	 */
	protected function update_db_version_option( $version ) {
		update_option( $this->option_name, $version );
	}

	/**
	 * Newest version of the database.
	 *
	 * @return int
	 */
	abstract protected function get_db_version();

	/**
	 * Name of the option that holds the installed version.
	 *
	 * @return string
	 */
	abstract protected function get_db_version_option_name();

	/**
	 * Migrations by version number.
	 *
	 * @return Base_Migration[]
	 */
	abstract protected function get_migrations();
}
