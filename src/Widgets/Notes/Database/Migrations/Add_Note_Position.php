<?php
/**
 * Notes migration 5: note position.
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
 * Adds the pin position inside the element.
 */
class Add_Note_Position extends Base_Migration {

	/**
	 * {@inheritdoc}
	 */
	public function up() {
		$this->add_columns(
			Module::TABLE_NOTES,
			array(
				'position' => 'text null comment "A JSON string that represents the position of the note inside the element in percentages. e.g. {x:10, y:15}" AFTER `status`',
			)
		);
	}
}
