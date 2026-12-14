<?php
/**
 * Legacy kit revert of the kit components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

use Elementor\App\Modules\ImportExport\Runners\Revert\Revert_Runner_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runner for the legacy kit module, used by `wp elementor kit` (see Revert_Logic).
 */
class Legacy_Revert_Runner extends Revert_Runner_Base {
	use Revert_Logic;
}
