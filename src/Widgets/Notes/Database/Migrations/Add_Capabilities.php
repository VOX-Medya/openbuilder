<?php
/**
 * Notes migration 2: administrator capabilities.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Notes\Database\Migrations;

use OpenBuilder\Widgets\Notes\Database\Base_Migration;
use OpenBuilder\Widgets\Notes\Database\Note_Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the administrator role every Notes capability. The add-on does the same in
 * its own version 2 step, and it skips the step when the version is already 5, so
 * the step has to run here as well or a site started on OpenBuilder would never get them.
 */
class Add_Capabilities extends Base_Migration {

	/**
	 * {@inheritdoc}
	 */
	public function up() {
		$admin = get_role( 'administrator' );

		if ( $admin instanceof \WP_Role ) {
			foreach ( Note_Capabilities::all() as $capability ) {
				if ( empty( $admin->capabilities[ $capability ] ) ) {
					$admin->add_cap( $capability );
				}
			}
		}
	}
}
