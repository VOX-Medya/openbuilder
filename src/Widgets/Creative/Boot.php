<?php
/**
 * Hooks of the creative widget family.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Creative;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the custom control the Slides widget uses.
 */
class Boot {

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
	}

	/**
	 * Registers the slide content animation control.
	 *
	 * @param \Elementor\Controls_Manager $manager Controls manager.
	 */
	public function register_controls( $manager ) {
		if ( ! $manager->get_control( Slides_Animation_Control::TYPE ) ) {
			$manager->register( new Slides_Animation_Control() );
		}
	}
}
