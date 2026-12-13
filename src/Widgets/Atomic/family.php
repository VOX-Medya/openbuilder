<?php
/**
 * Atomic family: what the add-on adds to Elementor's v4 (atomic) elements that
 * saved pages depend on: display conditions, size variables, custom
 * attributes, transitions, template styles, interactions, the carousel and
 * the loop elements.
 *
 * @package OpenBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'boot' => array(
		\OpenBuilder\Widgets\Atomic\Module::class,
	),
);
