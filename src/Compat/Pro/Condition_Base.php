<?php
/**
 * Base class for theme conditions written for the premium add-on.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro;

use OpenBuilder\ThemeBuilder\Conditions\Condition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kept for code that names this class. The premium name
 * `ElementorPro\Modules\ThemeBuilder\Conditions\Condition_Base` is answered by
 * OpenBuilder's own `Condition` (see `ProHooks::CLASS_MAP`), so a type hint
 * on it accepts the built-in conditions as well. A condition built on it is
 * added with `$manager->register_condition_instance( new My_Condition() )` or
 * `$manager->get_condition( 'general' )->register_sub_condition( new My_Condition() )`
 * on `elementor/theme/register_conditions`.
 */
abstract class Condition_Base extends Condition {
}
