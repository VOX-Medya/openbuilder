<?php
/**
 * Carousel part: Pause button.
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
 * Pause button of the autoplay controls.
 */
class Autoplay_Pause extends Autoplay_Button_Base {

	const ELEMENT_TYPE = 'e-carousel-autoplay-pause';
	const TEMPLATE     = 'autoplay-pause';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pause Button', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-pause';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function icon() {
		return 'pause';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function aria_label() {
		$labels = I18n::labels();
		return $labels['autoplay_aria_playing'];
	}
}
