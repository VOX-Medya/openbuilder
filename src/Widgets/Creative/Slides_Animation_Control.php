<?php
/**
 * Entrance animation picker for slide contents.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

use Elementor\Control_Hover_Animation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Select control of the content animations the Slides widget offers. The
 * type name is part of the saved data format.
 */
class Slides_Animation_Control extends Control_Hover_Animation {

	const TYPE = 'animation_slides_content';

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return static::TYPE;
	}

	/**
	 * Available animations.
	 *
	 * @return array
	 */
	public static function get_animations() {
		return array(
			'fadeInDown'  => __( 'Down', 'openbuilder' ),
			'fadeInUp'    => __( 'Up', 'openbuilder' ),
			'fadeInRight' => __( 'Right', 'openbuilder' ),
			'fadeInLeft'  => __( 'Left', 'openbuilder' ),
			'zoomIn'      => __( 'Zoom', 'openbuilder' ),
		);
	}
}
