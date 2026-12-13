<?php
/**
 * Carousel strings for screen readers.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Carousel;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Labels printed in the markup and passed to the front end handler.
 */
class I18n {

	/**
	 * Labels by key.
	 *
	 * @return array<string, string>
	 */
	public static function labels() {
		return array(
			'carousel_name'            => __( 'Carousel', 'openbuilder' ),
			'carousel_roledescription' => _x( 'carousel', 'aria-roledescription', 'openbuilder' ),
			'slide_roledescription'    => _x( 'slide', 'aria-roledescription', 'openbuilder' ),
			'arrow_prev_aria_label'    => __( 'Previous slide', 'openbuilder' ),
			'arrow_next_aria_label'    => __( 'Next slide', 'openbuilder' ),
			'pagination_aria_label'    => __( 'Slides', 'openbuilder' ),
			/* translators: 1: current slide number, 2: total number of slides. */
			'slide_position'           => __( '%1$d of %2$d', 'openbuilder' ),
			/* translators: %d: slide number. */
			'go_to_slide'              => __( 'Go to slide %d', 'openbuilder' ),
			'autoplay_aria_playing'    => __( 'Pause carousel', 'openbuilder' ),
			'autoplay_aria_paused'     => __( 'Play carousel', 'openbuilder' ),
		);
	}
}
