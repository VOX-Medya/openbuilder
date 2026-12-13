<?php
/**
 * Kit export of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\App\Modules\ImportExportCustomization\Runners\Export\Export_Runner_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runner for the current kit module (see Export_Logic).
 */
class Export_Runner extends Export_Runner_Base {
	use Export_Logic;
}
