<?php
/**
 * Kit revert of the kit components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

use Elementor\App\Modules\ImportExportCustomization\Runners\Revert\Revert_Runner_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runner for the current kit module (see Revert_Logic).
 */
class Revert_Runner extends Revert_Runner_Base {
	use Revert_Logic;
}
