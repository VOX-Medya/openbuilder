<?php
/**
 * Legacy kit export of the kit components.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Kit\Components;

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
