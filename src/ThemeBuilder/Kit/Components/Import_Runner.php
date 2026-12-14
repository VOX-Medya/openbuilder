<?php
/**
 * Kit import of the kit components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

use Elementor\App\Modules\ImportExportCustomization\Runners\Import\Import_Runner_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runner for the current kit module (see Import_Logic).
 */
class Import_Runner extends Import_Runner_Base {
	use Import_Logic;
}
