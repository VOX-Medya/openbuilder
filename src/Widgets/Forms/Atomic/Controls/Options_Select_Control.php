<?php
/**
 * Picks one of the select element's own options.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic\Controls;

use Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `options-select` control.
 */
class Options_Select_Control extends Atomic_Control_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type(): string {
		return 'options-select';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_props(): array {
		return array();
	}
}
