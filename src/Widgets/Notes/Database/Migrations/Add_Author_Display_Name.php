<?php
/**
 * Notes migration 3: author display name.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Migrations;

use OpenBuilder\Widgets\Notes\Database\Base_Migration;
use OpenBuilder\Widgets\Notes\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the column that keeps the author's name after the user is deleted.
 */
class Add_Author_Display_Name extends Base_Migration {

	/**
	 * {@inheritdoc}
	 */
	public function up() {
		$this->add_columns(
			Module::TABLE_NOTES,
			array(
				'author_display_name' => 'varchar(250) null comment "Save the author name when the author was deleted." AFTER `author_id`',
			)
		);
	}
}
