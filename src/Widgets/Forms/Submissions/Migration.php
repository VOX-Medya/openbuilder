<?php
/**
 * Submissions tables.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Submissions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the `e_submissions` tables when a site never had them. Existing
 * tables are left as they are (same schema, version 5).
 */
class Migration {

	const OPTION  = 'elementor_submissions_db_version';
	const VERSION = 5;

	/**
	 * Set once every index of the schema is present. Kept apart from the
	 * shared schema version above, which other plugins read as well.
	 */
	const INDEX_OPTION  = 'openbuilder_submissions_indexes';
	const INDEX_VERSION = 1;

	const RETRY_TRANSIENT = 'openbuilder_submissions_indexes_retry';

	/**
	 * Checked during this request.
	 *
	 * @var bool
	 */
	private static $checked = false;

	/**
	 * Creates missing tables.
	 */
	public static function install() {
		if ( self::$checked ) {
			return;
		}
		self::$checked = true;

		$exist = Query::tables_exist();
		if ( $exist && get_transient( self::RETRY_TRANSIENT ) ) {
			return; // A repair failed a moment ago: do not hammer the database on every request.
		}
		if ( $exist && (int) get_option( self::OPTION ) >= self::VERSION && (int) get_option( self::INDEX_OPTION ) >= self::INDEX_VERSION ) {
			return;
		}
		if ( $exist ) {
			// Tables from an older schema, or without all their indexes: add what is missing.
			self::upgrade();
		} else {
			self::create();
		}

		// Versions only advance once the tables and every index are really there.
		if ( ! Query::tables_exist() || self::missing_indexes() ) {
			set_transient( self::RETRY_TRANSIENT, 1, HOUR_IN_SECONDS );
			return;
		}
		delete_transient( self::RETRY_TRANSIENT );
		if ( (int) get_option( self::OPTION ) < self::VERSION ) {
			update_option( self::OPTION, self::VERSION );
		}
		update_option( self::INDEX_OPTION, self::INDEX_VERSION );
	}

	/**
	 * Creates the three tables with their indexes.
	 */
	private static function create() {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		$s       = Query::table();
		$v       = Query::values_table();
		$l       = Query::log_table();

		$sql = "CREATE TABLE `{$s}` (
			id bigint(20) unsigned auto_increment primary key,
			type varchar(60) null,
			hash_id varchar(60) not null,
			main_meta_id bigint(20) unsigned not null comment 'Id of main field. to represent the main meta field',
			post_id bigint(20) unsigned not null,
			referer varchar(500) not null,
			referer_title varchar(300) null,
			element_id varchar(20) not null,
			form_name varchar(60) not null,
			campaign_id bigint(20) unsigned not null,
			user_id bigint(20) unsigned null,
			user_ip varchar(46) not null,
			user_agent text not null,
			actions_count INT DEFAULT 0,
			actions_succeeded_count INT DEFAULT 0,
			status varchar(20) not null,
			is_read tinyint(1) default 0 not null,
			meta text null,
			created_at_gmt datetime not null,
			updated_at_gmt datetime not null,
			created_at datetime not null,
			updated_at datetime not null
		) {$charset};
		CREATE TABLE `{$v}` (
			id bigint(20) unsigned auto_increment primary key,
			submission_id bigint(20) unsigned not null default 0,
			`key` varchar(60) null,
			value longtext null
		) {$charset};
		CREATE TABLE `{$l}` (
			id bigint(20) unsigned auto_increment primary key,
			submission_id bigint(20) unsigned not null,
			action_name varchar(60) not null,
			action_label varchar(60) null,
			status varchar(20) not null,
			log text null,
			created_at_gmt datetime not null,
			updated_at_gmt datetime not null,
			created_at datetime not null,
			updated_at datetime not null
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		self::add_indexes();
	}

	/**
	 * Brings an older table set up to date.
	 */
	private static function upgrade() {
		global $wpdb;
		$s       = Query::table();
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM `{$s}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! in_array( 'referer_title', (array) $columns, true ) ) {
			$wpdb->query( "ALTER TABLE `{$s}` ADD COLUMN `referer_title` varchar(300) null AFTER `referer`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		self::add_indexes();
	}

	/**
	 * Indexes of the schema: table => index name => column definition.
	 *
	 * Columns shorter than 191 characters are indexed whole (MySQL and
	 * MariaDB refuse a prefix longer than the column); only the long text
	 * columns get a prefix.
	 *
	 * @return array
	 */
	private static function indexes() {
		return array(
			Query::table()        => array(
				'main_meta_id_index'   => array( 'main_meta_id' ),
				'hash_id_unique_index' => array( 'hash_id', 'UNIQUE' ),
				'hash_id_index'        => array( 'hash_id' ),
				'type_index'           => array( 'type' ),
				'post_id_index'        => array( 'post_id' ),
				'element_id_index'     => array( 'element_id' ),
				'campaign_id_index'    => array( 'campaign_id' ),
				'user_id_index'        => array( 'user_id' ),
				'user_ip_index'        => array( 'user_ip' ),
				'status_index'         => array( 'status' ),
				'is_read_index'        => array( 'is_read' ),
				'created_at_gmt_index' => array( 'created_at_gmt' ),
				'updated_at_gmt_index' => array( 'updated_at_gmt' ),
				'created_at_index'     => array( 'created_at' ),
				'updated_at_index'     => array( 'updated_at' ),
				'referer_index'        => array( 'referer', '', 191 ),
				'referer_title_index'  => array( 'referer_title', '', 191 ),
			),
			Query::values_table() => array(
				'submission_id_index' => array( 'submission_id' ),
				'key_index'           => array( 'key' ),
			),
			Query::log_table()    => array(
				'submission_id_index'  => array( 'submission_id' ),
				'action_name_index'    => array( 'action_name' ),
				'status_index'         => array( 'status' ),
				'created_at_gmt_index' => array( 'created_at_gmt' ),
				'updated_at_gmt_index' => array( 'updated_at_gmt' ),
				'created_at_index'     => array( 'created_at' ),
				'updated_at_index'     => array( 'updated_at' ),
			),
		);
	}

	/**
	 * ALTER fragment that adds one index.
	 *
	 * @param string $name       Index name.
	 * @param array  $definition Column, optional UNIQUE, optional prefix length.
	 * @return string
	 */
	private static function index_sql( $name, array $definition ) {
		$unique = ! empty( $definition[1] ) ? $definition[1] . ' ' : '';
		$prefix = ! empty( $definition[2] ) ? ' (' . (int) $definition[2] . ')' : '';
		return "ADD {$unique}INDEX `{$name}` (`{$definition[0]}`{$prefix})";
	}

	/**
	 * Indexes the tables do not have yet: table => index name => definition.
	 *
	 * @return array
	 */
	private static function missing_indexes() {
		global $wpdb;
		$missing = array();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- our own table names.
		foreach ( self::indexes() as $table => $list ) {
			$existing = $wpdb->get_col( "SHOW INDEX FROM `{$table}`", 2 );
			$lack     = array_diff_key( $list, array_flip( (array) $existing ) );
			if ( $lack ) {
				$missing[ $table ] = $lack;
			}
		}
		// phpcs:enable
		return $missing;
	}

	/**
	 * Adds the indexes that are missing, one statement each so a refused
	 * index cannot keep the others from being created.
	 */
	private static function add_indexes() {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- our own table names.
		foreach ( self::missing_indexes() as $table => $list ) {
			foreach ( $list as $name => $definition ) {
				$wpdb->query( "ALTER TABLE `{$table}` " . self::index_sql( $name, $definition ) );
			}
		}
		// phpcs:enable
	}
}
