<?php
/**
 * Carousel part: Next arrow.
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
 * Next slide button.
 */
class Arrow_Next extends Arrow_Base {

	const ELEMENT_TYPE = 'e-carousel-arrow-next';
	const TEMPLATE     = 'arrow-next';

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Next arrow', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon() {
		return 'eicon-chevron-right';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function edge() {
		return 'inline-end';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function icon() {
		return 'chevron-right';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function define_initial_attributes() {
		$labels = I18n::labels();
		return array(
			'type'       => 'button',
			'aria-label' => $labels['arrow_next_aria_label'],
		);
	}
}
