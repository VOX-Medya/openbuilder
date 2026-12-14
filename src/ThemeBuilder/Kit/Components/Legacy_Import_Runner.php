<?php
/**
 * Legacy kit import of the kit components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

use Elementor\App\Modules\ImportExport\Runners\Import\Import_Runner_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runner for the legacy kit module, used by `wp elementor kit` (see Import_Logic).
 */
class Legacy_Import_Runner extends Import_Runner_Base {
	use Import_Logic;
}
