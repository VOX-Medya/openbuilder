<?php
/**
 * Carousel part: Play button.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Carousel;

use Elementor\Modules\AtomicWidgets\PropTypes\Dimensions_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type;
use Elementor\Modules\AtomicWidgets\PropTypes\Span_Prop_Type;
use Elementor\Modules\AtomicWidgets\Styles\Style_Definition;
use Elementor\Modules\AtomicWidgets\Styles\Style_States;
use Elementor\Modules\AtomicWidgets\Styles\Style_Variant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Play button of the autoplay controls.
 */
class Autoplay_Play extends Autoplay_Button_Base {

	const ELEMENT_TYPE = 'e-carousel-autoplay-play';
	const TEMPLATE     = 'autoplay-play';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Play Button', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-play';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function icon() {
		return 'play';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function aria_label() {
		$labels = I18n::labels();
		return $labels['autoplay_aria_paused'];
	}
}
