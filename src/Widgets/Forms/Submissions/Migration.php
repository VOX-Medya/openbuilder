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

		if ( (int) get_option( self::OPTION ) >= self::VERSION && Query::tables_exist() ) {
			return;
		}
		if ( Query::tables_exist() ) {
			// Tables from an older schema: add what the current one has.
			self::upgrade();
		} else {
			self::create();
		}
		update_option( self::OPTION, self::VERSION );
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
	 * Adds the indexes that are missing.
	 */
	private static function add_indexes() {
		global $wpdb;
		$len     = 191;
		$indexes = array(
			Query::table()        => array(
				'main_meta_id_index'   => 'ADD INDEX `main_meta_id_index` (`main_meta_id`)',
				'hash_id_unique_index' => "ADD UNIQUE INDEX `hash_id_unique_index` (`hash_id` ({$len}))",
				'hash_id_index'        => "ADD INDEX `hash_id_index` (`hash_id` ({$len}))",
				'type_index'           => "ADD INDEX `type_index` (`type` ({$len}))",
				'post_id_index'        => 'ADD INDEX `post_id_index` (`post_id`)',
				'element_id_index'     => "ADD INDEX `element_id_index` (`element_id` ({$len}))",
				'campaign_id_index'    => 'ADD INDEX `campaign_id_index` (`campaign_id`)',
				'user_id_index'        => 'ADD INDEX `user_id_index` (`user_id`)',
				'user_ip_index'        => 'ADD INDEX `user_ip_index` (`user_ip`)',
				'status_index'         => 'ADD INDEX `status_index` (`status`)',
				'is_read_index'        => 'ADD INDEX `is_read_index` (`is_read`)',
				'created_at_gmt_index' => 'ADD INDEX `created_at_gmt_index` (`created_at_gmt`)',
				'updated_at_gmt_index' => 'ADD INDEX `updated_at_gmt_index` (`updated_at_gmt`)',
				'created_at_index'     => 'ADD INDEX `created_at_index` (`created_at`)',
				'updated_at_index'     => 'ADD INDEX `updated_at_index` (`updated_at`)',
				'referer_index'        => "ADD INDEX `referer_index` (`referer` ({$len}))",
				'referer_title_index'  => "ADD INDEX `referer_title_index` (`referer_title` ({$len}))",
			),
			Query::values_table() => array(
				'submission_id_index' => 'ADD INDEX `submission_id_index` (`submission_id`)',
				'key_index'           => "ADD INDEX `key_index` (`key` ({$len}))",
			),
			Query::log_table()    => array(
				'submission_id_index'  => 'ADD INDEX `submission_id_index` (`submission_id`)',
				'action_name_index'    => "ADD INDEX `action_name_index` (`action_name` ({$len}))",
				'status_index'         => 'ADD INDEX `status_index` (`status`)',
				'created_at_gmt_index' => 'ADD INDEX `created_at_gmt_index` (`created_at_gmt`)',
				'updated_at_gmt_index' => 'ADD INDEX `updated_at_gmt_index` (`updated_at_gmt`)',
				'created_at_index'     => 'ADD INDEX `created_at_index` (`created_at`)',
				'updated_at_index'     => 'ADD INDEX `updated_at_index` (`updated_at`)',
			),
		);

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- our own table names.
		foreach ( $indexes as $table => $list ) {
			$existing = $wpdb->get_col( "SHOW INDEX FROM `{$table}`", 2 );
			$missing  = array_diff_key( $list, array_flip( (array) $existing ) );
			if ( $missing ) {
				$wpdb->query( "ALTER TABLE `{$table}` " . implode( ', ', $missing ) );
			}
		}
		// phpcs:enable
	}
}
