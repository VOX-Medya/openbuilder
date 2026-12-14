<?php
/**
 * Notes migration 4: route post ID.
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
 * Adds the post the note's page belongs to.
 */
class Add_Route_Post_Id extends Base_Migration {

	/**
	 * {@inheritdoc}
	 */
	public function up() {
		$this->add_columns(
			Module::TABLE_NOTES,
			array(
				'route_post_id' => 'bigint(20) unsigned null comment "The post id of the route that the note was created on." AFTER `route_title`',
			)
		);
	}
}
