<?php
/**
 * Open animation picker of the menu dropdowns.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Control_Hover_Animation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hover animation control with the dropdown animations only.
 */
class Dropdown_Animation_Control extends Control_Hover_Animation {

	const TYPE = 'animation_menu_dropdown';

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return self::TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_animations() {
		return array( 'fadeIn' => __( 'Fade in', 'openbuilder' ) );
	}
}
