<?php
/**
 * Notes module: owns the two Notes tables and keeps them compatible with the
 * premium add-on's Notes feature.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes;

use OpenBuilder\Widgets\Notes\Data\Controller;
use OpenBuilder\Widgets\Notes\Database\Notes_Database_Updater;
use OpenBuilder\Widgets\Notes\Notifications\Listener;
use OpenBuilder\Widgets\Notes\Ui\Admin_Page;
use OpenBuilder\Widgets\Notes\Ui\Frontend;
use OpenBuilder\Widgets\Notes\User\Capabilities;
use OpenBuilder\Widgets\Notes\User\Delete_User;
use OpenBuilder\Widgets\Notes\User\Personal_Data;
use OpenBuilder\Widgets\Notes\User\Preferences;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notes storage. The tables, the version option and the capability names are the
 * ones the premium add-on uses, so a site that already has Notes keeps every
 * thread, reply, position, author and read mark, and the add-on can be put back
 * later without migrating again.
 *
 * Nothing here ever drops a table, deletes a row or resets the version option:
 * switching the module off only stops these hooks from being registered.
 */
class Module {

	const NAME = 'notes';

	// Table names without the prefix, as the premium add-on names them.
	const TABLE_NOTES                 = 'e_notes';
	const TABLE_NOTES_USERS_RELATIONS = 'e_notes_users_relations';

	/**
	 * Slug of the admin page that opens a note.
	 */
	const PAGE_ID = 'openbuilder-notes';

	/**
	 * Whether the premium add-on is running, so it owns the tables and the feature.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		/**
		 * Filters whether Notes stands down because the premium add-on is active.
		 *
		 * @param bool $active Whether the premium add-on is defined.
		 */
		return (bool) apply_filters( 'openbuilder/notes/stand_down', defined( 'ELEMENTOR_PRO_VERSION' ) );
	}

	/**
	 * Table names of this module, without the prefix.
	 *
	 * @return string[]
	 */
	public static function tables() {
		return array( self::TABLE_NOTES, self::TABLE_NOTES_USERS_RELATIONS );
	}

	/**
	 * Full table name for the current site, or for the connection given.
	 *
	 * @param string     $table      One of the TABLE_* constants.
	 * @param \wpdb|null $connection Connection with its own prefix, for tests.
	 * @return string
	 */
	public static function table_name( $table, $connection = null ) {
		global $wpdb;
		$db = $connection ? $connection : $wpdb;
		return $db->prefix . $table;
	}

	/**
	 * Registers the hooks.
	 */
	public function register() {
		if ( self::pro_active() ) {
			return;
		}

		$this->define_tables();

		// Each site of a network has its own prefix, so define the tables again after a switch.
		add_action( 'switch_blog', array( $this, 'define_tables' ) );

		( new Notes_Database_Updater() )->register();
		( new Capabilities() )->register();
		( new Frontend() )->register();
		( new Admin_Page() )->register();
		( new Preferences() )->register();
		( new Personal_Data() )->register();
		( new Delete_User() )->register();
		( new Document_Events() )->register();
		( new Listener() )->register();

		// The REST controller must exist before `rest_api_init`.
		if ( did_action( 'elementor/init' ) ) {
			$this->register_data_controller();
		} else {
			add_action( 'elementor/init', array( $this, 'register_data_controller' ) );
		}
	}

	/**
	 * Registers the `notes` data controller (REST routes under `elementor/v1/notes`).
	 */
	public function register_data_controller() {
		$manager = \Elementor\Plugin::$instance->data_manager_v2;

		if ( ! $manager || isset( $manager->get_controllers()['notes'] ) ) {
			return;
		}

		$manager->register_controller( new Controller() );
	}

	/**
	 * Makes the tables known to wpdb (`$wpdb->e_notes`), so multisite helpers see them.
	 */
	public function define_tables() {
		global $wpdb;

		foreach ( self::tables() as $table ) {
			$wpdb->$table = $wpdb->prefix . $table;
			if ( ! in_array( $table, $wpdb->tables, true ) ) {
				$wpdb->tables[] = $table;
			}
		}
	}
}
