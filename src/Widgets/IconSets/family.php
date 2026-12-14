<?php
/**
 * Bundled icon sets (Lucide, Tabler, Phosphor) for Elementor's icon library.
 *
 * Always on ('module' => ''): saved icons have to render whatever is switched on.
 * Each set has its own module (icons-lucide, icons-tabler, icons-phosphor) that
 * decides whether the picker offers it; see OpenBuilder\Widgets\Icons\Icon_Sets.
 * The classes live in src/Widgets/Icons/Icon_Sets next to the MX Icons code; this
 * folder only exists because the registry reads family files one level deep and the
 * Icons family follows the Premium Widgets switch.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'module'  => '',
	'widgets' => array(),
	'styles'  => array(),
	'scripts' => array(),
	'boot'    => array( \OpenBuilder\Widgets\Icons\Icon_Sets\Boot::class ),
);
