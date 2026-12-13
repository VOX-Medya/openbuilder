<?php
/**
 * Submissions storage.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Submissions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the `e_submissions` tables (same schema the site already
 * has, so earlier submissions stay visible).
 */
class Query {

	const STATUS_NEW   = 'new';
	const STATUS_TRASH = 'trash';

	const LOG_SUCCESS = 'success';
	const LOG_FAILED  = 'failed';

	/**
	 * Submissions table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'e_submissions';
	}

	/**
	 * Values table.
	 *
	 * @return string
	 */
	public static function values_table() {
		global $wpdb;
		return $wpdb->prefix . 'e_submissions_values';
	}

	/**
	 * Actions log table.
	 *
	 * @return string
	 */
	public static function log_table() {
		global $wpdb;
		return $wpdb->prefix . 'e_submissions_actions_log';
	}

	/**
	 * Current time pair (GMT, local) in MySQL format.
	 *
	 * @return string[]
	 */
	private static function now() {
		$gmt = current_time( 'mysql', true );
		return array( $gmt, get_date_from_gmt( $gmt ) );
	}

	/**
	 * Stores a submission and its values.
	 *
	 * @param array $data   Submission columns.
	 * @param array $fields Record fields (id, type, value).
	 * @return int Submission ID, 0 on failure.
	 */
	public static function add_submission( array $data, array $fields ) {
		global $wpdb;

		Migration::install();

		list( $gmt, $local ) = self::now();
		$data                = array_merge(
			array(
				'created_at_gmt' => $gmt,
				'updated_at_gmt' => $gmt,
				'created_at'     => $local,
				'updated_at'     => $local,
				'type'           => 'submission',
				'status'         => self::STATUS_NEW,
			),
			$data,
			array( 'hash_id' => wp_generate_uuid4() )
		);

		$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $wpdb->insert( self::table(), $data ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return 0;
		}
		$id    = (int) $wpdb->insert_id;
		$main  = 0;
		$first = 0;
		foreach ( $fields as $field ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				self::values_table(),
				array(
					'submission_id' => $id,
					'key'           => $field['id'],
					'value'         => $field['value'],
				)
			);
			if ( ! $first ) {
				$first = (int) $wpdb->insert_id;
			}
			if ( ! $main && 'email' === $field['type'] ) {
				$main = (int) $wpdb->insert_id;
			}
		}
		$wpdb->update( self::table(), array( 'main_meta_id' => $main ? $main : $first ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return $id;
	}

	/**
	 * Updates submission columns.
	 *
	 * @param int   $id   Submission ID.
	 * @param array $data Columns.
	 * @return int|false
	 */
	public static function update_submission( $id, array $data ) {
		global $wpdb;
		list( $gmt, $local )    = self::now();
		$data['updated_at_gmt'] = $gmt;
		$data['updated_at']     = $local;
		return $wpdb->update( self::table(), $data, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Logs the outcome of an action.
	 *
	 * @param int    $id      Submission ID.
	 * @param object $action  Action.
	 * @param string $status  success or failed.
	 * @param string $message Log text.
	 * @return int|false
	 */
	public static function add_action_log( $id, $action, $status, $message = null ) {
		global $wpdb;
		list( $gmt, $local ) = self::now();
		return $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::log_table(),
			array(
				'submission_id'  => (int) $id,
				'action_name'    => $action->get_name(),
				'action_label'   => $action->get_label(),
				'status'         => $status,
				'log'            => $message,
				'created_at_gmt' => $gmt,
				'updated_at_gmt' => $gmt,
				'created_at'     => $local,
				'updated_at'     => $local,
			)
		);
	}

	/**
	 * A page of submissions.
	 *
	 * @param array $args status (new|trash|all), search, page, per_page.
	 * @return array rows and total.
	 */
	public static function get_submissions( $args = array() ) {
		global $wpdb;
		$args   = wp_parse_args(
			$args,
			array(
				'status'   => 'all',
				'search'   => '',
				'page'     => 1,
				'per_page' => 20,
			)
		);
		$where  = array( '1=1' );
		$params = array();
		if ( self::STATUS_TRASH === $args['status'] ) {
			$where[]  = 's.status = %s';
			$params[] = self::STATUS_TRASH;
		} else {
			$where[]  = 's.status != %s';
			$params[] = self::STATUS_TRASH;
		}
		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(s.form_name LIKE %s OR s.referer_title LIKE %s OR s.id IN (SELECT v.submission_id FROM ' . self::values_table() . ' v WHERE v.value LIKE %s))';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		$where_sql = implode( ' AND ', $where );
		$table     = self::table();
		$per_page  = max( 1, (int) $args['per_page'] );
		$offset    = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- table names are ours, values are prepared.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` s WHERE {$where_sql}", $params ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT s.* FROM `{$table}` s WHERE {$where_sql} ORDER BY s.created_at_gmt DESC, s.id DESC LIMIT %d OFFSET %d", array_merge( $params, array( $per_page, $offset ) ) ), ARRAY_A );
		// phpcs:enable

		return array(
			'rows'  => (array) $rows,
			'total' => $total,
		);
	}

	/**
	 * Counts by status.
	 *
	 * @return array all and trash.
	 */
	public static function count_by_status() {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT status, COUNT(*) AS c FROM `{$table}` GROUP BY status", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array(
			'all'   => 0,
			'trash' => 0,
		);
		foreach ( (array) $rows as $row ) {
			if ( self::STATUS_TRASH === $row['status'] ) {
				$out['trash'] += (int) $row['c'];
			} else {
				$out['all'] += (int) $row['c'];
			}
		}
		return $out;
	}

	/**
	 * One submission with values and log.
	 *
	 * @param int $id Submission ID.
	 * @return array|null
	 */
	public static function get_submission( $id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM `' . self::table() . '` WHERE id = %d', $id ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		$row['values'] = $wpdb->get_results( $wpdb->prepare( 'SELECT `key`, `value` FROM `' . self::values_table() . '` WHERE submission_id = %d ORDER BY id', $id ), ARRAY_A );
		$row['log']    = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM `' . self::log_table() . '` WHERE submission_id = %d ORDER BY id', $id ), ARRAY_A );
		// phpcs:enable
		return $row;
	}

	/**
	 * Values of several submissions.
	 *
	 * @param int[] $ids Submission IDs.
	 * @return array submission ID => list of key/value.
	 */
	public static function get_values( $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'intval', (array) $ids ) );
		if ( ! $ids ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT submission_id, `key`, `value` FROM `' . self::values_table() . "` WHERE submission_id IN ({$placeholders}) ORDER BY id", $ids ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['submission_id'] ][] = $row;
		}
		return $out;
	}

	/**
	 * Moves a submission to the trash or back.
	 *
	 * @param int  $id    Submission ID.
	 * @param bool $trash To trash.
	 */
	public static function set_trash( $id, $trash = true ) {
		self::update_submission( $id, array( 'status' => $trash ? self::STATUS_TRASH : self::STATUS_NEW ) );
	}

	/**
	 * Marks a submission read.
	 *
	 * @param int $id Submission ID.
	 */
	public static function mark_read( $id ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'is_read' => 1 ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Deletes a submission for good.
	 *
	 * @param int $id Submission ID.
	 */
	public static function delete_submission( $id ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( self::values_table(), array( 'submission_id' => (int) $id ) );
		$wpdb->delete( self::log_table(), array( 'submission_id' => (int) $id ) );
		$wpdb->delete( self::table(), array( 'id' => (int) $id ) );
		// phpcs:enable
	}

	/**
	 * Empties the trash after EMPTY_TRASH_DAYS (wp_scheduled_delete).
	 */
	public static function delete_old_trash() {
		global $wpdb;
		if ( ! self::tables_exist() ) {
			return;
		}
		$before = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * EMPTY_TRASH_DAYS );
		$ids    = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM `' . self::table() . '` WHERE status = %s AND updated_at_gmt < %s', self::STATUS_TRASH, $before ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $ids as $id ) {
			self::delete_submission( $id );
		}
	}

	/**
	 * Whether the submissions table exists.
	 *
	 * @return bool
	 */
	public static function tables_exist() {
		global $wpdb;
		return self::table() === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( self::table() ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
