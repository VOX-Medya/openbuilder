<?php
/**
 * Registrar handed to `elementor_pro/forms/fields/register`.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Compat\Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field add-ons call `$registrar->register( new My_Field() )`. A field built
 * on Field_Base hooks itself into the form when it is constructed, so the
 * registrar only has to keep it. Answers the premium `Form_Fields_Registrar`.
 */
class Fields_Registrar extends Registrar {
}
