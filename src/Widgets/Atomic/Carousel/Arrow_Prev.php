<?php
/**
 * Carousel part: Previous arrow.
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
 * Previous slide button.
 */
class Arrow_Prev extends Arrow_Base {

	const ELEMENT_TYPE = 'e-carousel-arrow-prev';
	const TEMPLATE     = 'arrow-prev';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Previous arrow', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-chevron-left';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function edge() {
		return 'inline-start';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function icon() {
		return 'chevron-left';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_initial_attributes() {
		$labels = I18n::labels();
		return array(
			'type'       => 'button',
			'aria-label' => $labels['arrow_prev_aria_label'],
		);
	}
}
