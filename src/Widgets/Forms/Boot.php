<?php
/**
 * Starts the forms feature.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boot class listed in family.php.
 */
class Boot {

	/**
	 * Hooks everything up.
	 */
	public function register() {
		Module::instance()->register();
		( new Submissions\Rest() )->register();
		if ( is_admin() ) {
			( new Submissions\Admin_Page() )->register();
		}
	}
}
