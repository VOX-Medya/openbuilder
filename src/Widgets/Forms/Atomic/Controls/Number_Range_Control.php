<?php
/**
 * Min/max number pair control.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic\Controls;

use Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `number-range` control (min and max with a validation message).
 */
class Number_Range_Control extends Atomic_Control_Base {

	/**
	 * Labels and message.
	 *
	 * @var array
	 */
	private $texts = array(
		'minLabel'     => null,
		'maxLabel'     => null,
		'errorMessage' => null,
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_type(): string {
		return 'number-range';
	}

	/**
	 * Sets the min label.
	 *
	 * @param string $label Label.
	 * @return self
	 */
	public function set_min_label( $label ) {
		$this->texts['minLabel'] = $label;
		return $this;
	}

	/**
	 * Sets the max label.
	 *
	 * @param string $label Label.
	 * @return self
	 */
	public function set_max_label( $label ) {
		$this->texts['maxLabel'] = $label;
		return $this;
	}

	/**
	 * Sets the message shown when min is above max.
	 *
	 * @param string $message Message.
	 * @return self
	 */
	public function set_error_message( $message ) {
		$this->texts['errorMessage'] = $message;
		return $this;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_props(): array {
		return $this->texts;
	}
}
