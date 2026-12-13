<?php
/**
 * Kit revert of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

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
