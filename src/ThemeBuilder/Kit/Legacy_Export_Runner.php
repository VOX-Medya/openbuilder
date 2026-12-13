<?php
/**
 * Legacy kit export of theme templates.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit;

use Elementor\App\Modules\ImportExport\Runners\Export\Export_Runner_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runner for the legacy kit module, used by `wp elementor kit` (see Export_Logic).
 */
class Legacy_Export_Runner extends Export_Runner_Base {
	use Export_Logic;
}
