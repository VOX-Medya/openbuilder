<?php
/**
 * Base of a Notes database migration.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helpers for migrations that may meet tables the premium add-on already made.
 *
 * Every helper checks what exists first, so a step can run again on a site where
 * the version option was lost, or on a site that stopped half way, without
 * touching a row. There is no down step: a migration here only adds.
 */
abstract class Base_Migration {

	// Same limit as the premium add-on (WordPress' own utf8mb4 index limit).
	const MAX_INDEX_LENGTH = 191;

	/**
	 * Connection.
	 *
	 * @var \wpdb
	 */
	protected $wpdb;

	/**
	 * Constructor.
	 *
	 * @param \wpdb|null $wpdb_instance Connection to use. Defaults to the global one.
	 */
	public function __construct( ?\wpdb $wpdb_instance = null ) {
		if ( ! $wpdb_instance ) {
			global $wpdb;
			$wpdb_instance = $wpdb;
		}
		$this->wpdb = $wpdb_instance;
	}

	/**
	 * Runs the step. Throws a RuntimeException when a query fails.
	 *
	 * @return void
	 */
	abstract public function up();

	/**
	 * Creates a table, unless it exists.
	 *
	 * @param string $table_name Name without the prefix.
	 * @param array  $columns    Column name => definition.
	 */
	protected function create_table( $table_name, array $columns ) {
		$full = $this->wpdb->prefix . $table_name;

		if ( $this->table_exists( $full ) ) {
			return;
		}

		$columns_sql = array();
		foreach ( $columns as $name => $definition ) {
			$columns_sql[] = "`{$name}` {$definition}";
		}

		$this->run( "CREATE TABLE `{$full}` (" . implode( ', ', $columns_sql ) . ") {$this->wpdb->get_charset_collate()};" );
	}

	/**
	 * Adds the columns that are missing.
	 *
	 * @param string $table_name Name without the prefix.
	 * @param array  $columns    Column name => definition.
	 */
	protected function add_columns( $table_name, array $columns ) {
		$full     = $this->wpdb->prefix . $table_name;
		$existing = array_map( 'strtolower', wp_list_pluck( $this->get_columns( $full ), 'Field' ) );
		$sql      = array();

		foreach ( $columns as $name => $definition ) {
			if ( ! in_array( strtolower( $name ), $existing, true ) ) {
				$sql[] = "ADD COLUMN `{$name}` {$definition}";
			}
		}

		if ( $sql ) {
			$this->run( "ALTER TABLE `{$full}` " . implode( ', ', $sql ) . ';' );
		}
	}

	/**
	 * Adds an index named `{column}_index` for every column that has none.
	 *
	 * @param string   $table_name   Name without the prefix.
	 * @param string[] $column_names Columns to index.
	 */
	protected function create_indexes( $table_name, array $column_names ) {
		$full    = $this->wpdb->prefix . $table_name;
		$columns = $this->get_columns( $full );

		if ( ! $columns ) {
			return;
		}

		$prefixed = array();
		foreach ( $columns as $column ) {
			$length = 0;
			if ( preg_match( '/\((\d+)\)/', $column['Type'], $match ) ) {
				$length = (int) $match[1];
			}
			if ( $length > self::MAX_INDEX_LENGTH || in_array( strtolower( $column['Type'] ), array( 'text', 'longtext' ), true ) ) {
				$prefixed[] = $column['Field'];
			}
		}

		$have = array_map( 'strtolower', wp_list_pluck( $this->get_indexes( $full ), 'Key_name' ) );
		$sql  = array();

		foreach ( $column_names as $name ) {
			if ( in_array( strtolower( $name . '_index' ), $have, true ) ) {
				continue;
			}
			$length = in_array( $name, $prefixed, true ) ? ' (' . self::MAX_INDEX_LENGTH . ')' : '';
			$sql[]  = "ADD INDEX `{$name}_index` (`{$name}`{$length})";
		}

		if ( $sql ) {
			$this->run( "ALTER TABLE `{$full}` " . implode( ', ', $sql ) . ';' );
		}
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $full_name Name with the prefix.
	 * @return bool
	 */
	protected function table_exists( $full_name ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- `SHOW TABLES LIKE` with a bound, escaped value.
		$found = $this->wpdb->get_var( $this->wpdb->prepare( 'SHOW TABLES LIKE %s', $this->wpdb->esc_like( $full_name ) ) );
		return is_string( $found ) && strtolower( $found ) === strtolower( $full_name );
	}

	/**
	 * Columns of a table.
	 *
	 * @param string $full_name Name with the prefix.
	 * @return array[]
	 */
	protected function get_columns( $full_name ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- `%i` binds the table name.
		$rows = $this->wpdb->get_results( $this->wpdb->prepare( 'SHOW COLUMNS FROM %i', $full_name ), ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Index rows of a table (one per indexed column).
	 *
	 * @param string $full_name Name with the prefix.
	 * @return array[]
	 */
	protected function get_indexes( $full_name ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- `%i` binds the table name.
		$rows = $this->wpdb->get_results( $this->wpdb->prepare( 'SHOW INDEX FROM %i', $full_name ), ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Runs a schema statement and throws when it fails.
	 *
	 * @param string $sql Statement built from constants and the table prefix only.
	 * @throws \RuntimeException When the statement fails.
	 */
	protected function run( $sql ) {
		$suppress = $this->wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Schema change built from constants.
		$result = $this->wpdb->query( $sql );
		$error  = $this->wpdb->last_error;
		$this->wpdb->suppress_errors( $suppress );

		if ( false === $result ) {
			throw new \RuntimeException( $error ? $error : 'Database query failed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}
}
