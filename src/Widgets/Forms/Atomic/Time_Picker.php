<?php
/**
 * Atomic time picker.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `e-form-time-picker`: native time input with an optional range.
 */
class Time_Picker extends Date_Picker {

	/**
	 * Input type, also the template name stem.
	 */
	const KIND = 'time';

	/**
	 * {@inheritdoc}
	 */
	public static function get_element_type(): string {
		return 'e-form-time-picker';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title(): string {
		return esc_html__( 'Time picker', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_icon(): string {
		return 'eicon-atomic-time-picker';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_keywords() {
		return array( 'atomic', 'form', 'time', 'picker', 'clock' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function range_prop_class() {
		return '\Elementor\Modules\AtomicWidgets\PropTypes\Time_Range_Prop_Type';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function range_control_class() {
		return '\Elementor\Modules\AtomicWidgets\Controls\Types\Time_Range_Control';
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function id_description() {
		return 'ID of the time picker, should be unique and describe the time requested (e.g. reservation-time).';
	}
}
