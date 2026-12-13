<?php
/**
 * Loop position dynamic tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** One tag instance for each loop context value. */
abstract class Loop_Tag extends Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * Value to expose.
	 *
	 * @var string
	 */
	protected $value = 'index';

	/** {@inheritdoc} */
	public function get_name() {
		return 'ob-loop-' . $this->value;
	}

	/** {@inheritdoc} */
	public function get_title() {
		$titles = array(
			'index'  => __( 'Loop Index', 'openbuilder' ),
			'total'  => __( 'Loop Total', 'openbuilder' ),
			'parity' => __( 'Loop Parity', 'openbuilder' ),
		);
		return $titles[ $this->value ];
	}

	/** {@inheritdoc} */
	public function get_group() {
		return 'ob-loop';
	}

	/** {@inheritdoc} */
	public function get_categories() {
		return array( Module::TEXT_CATEGORY, Module::NUMBER_CATEGORY );
	}

	/** {@inheritdoc} */
	protected function register_controls() {
		if ( 'index' !== $this->value ) {
			return;
		}
		$this->add_control(
			'zero_based',
			array(
				'label' => __( 'Zero-based index', 'openbuilder' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
		$this->add_control(
			'global',
			array(
				'label' => __( 'Continue across pages', 'openbuilder' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);
	}

	/** Print only inside a loop item. */
	public function render() {
		$item = Loop_Context::current();
		if ( null === $item ) {
			return;
		}
		if ( 'total' === $this->value ) {
			$value = $item['total'];
		} elseif ( 'parity' === $this->value ) {
			$value = 0 === $item['index'] % 2 ? 'odd' : 'even';
		} else {
			$value  = $item['index'] + ( 'yes' === $this->get_settings( 'global' ) ? $item['start'] : 0 );
			$value += 'yes' === $this->get_settings( 'zero_based' ) ? 0 : 1;
		}
		echo esc_html( (string) $value );
	}
}
