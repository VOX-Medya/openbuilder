<?php
/**
 * Notes database updater.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database;

use OpenBuilder\Widgets\Notes\Database\Migrations\Add_Author_Display_Name;
use OpenBuilder\Widgets\Notes\Database\Migrations\Add_Capabilities;
use OpenBuilder\Widgets\Notes\Database\Migrations\Add_Note_Position;
use OpenBuilder\Widgets\Notes\Database\Migrations\Add_Route_Post_Id;
use OpenBuilder\Widgets\Notes\Database\Migrations\Initial;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Same versions and the same option as the premium add-on (version 5), so tables
 * it made are recognised as up to date, tables from an older add-on are brought
 * forward, and the add-on finds nothing to redo if it is installed later.
 */
class Notes_Database_Updater extends Base_Database_Updater {

	const DB_VERSION  = 5;
	const OPTION_NAME = 'elementor_notes_db_version';

	/**
	 * {@inheritdoc}
	 */
	protected function get_migrations() {
		return array(
			1 => new Initial( $this->wpdb ),
			2 => new Add_Capabilities( $this->wpdb ),
			3 => new Add_Author_Display_Name( $this->wpdb ),
			4 => new Add_Route_Post_Id( $this->wpdb ),
			5 => new Add_Note_Position( $this->wpdb ),
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_db_version() {
		return self::DB_VERSION;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_db_version_option_name() {
		return self::OPTION_NAME;
	}
}
