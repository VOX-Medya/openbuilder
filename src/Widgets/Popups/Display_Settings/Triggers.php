<?php
/**
 * Popup triggers: what opens the popup.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups\Display_Settings;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page load, scroll, scroll to element, clicks, inactivity, exit intent and
 * ad blocker detection.
 */
class Triggers extends Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'popup_triggers';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->start_controls_section( 'triggers' );

		$this->open_group( 'page_load', __( 'When the page loads', 'openbuilder' ) );
		$this->add_option(
			'delay',
			array(
				'type'    => Controls_Manager::NUMBER,
				'label'   => __( 'After (sec)', 'openbuilder' ),
				'default' => 0,
				'min'     => 0,
				'step'    => 0.1,
			)
		);
		$this->close_group();

		$this->open_group( 'scrolling', __( 'When the visitor scrolls', 'openbuilder' ) );
		$this->add_option(
			'direction',
			array(
				'type'    => Controls_Manager::SELECT,
				'label'   => __( 'Direction', 'openbuilder' ),
				'default' => 'down',
				'options' => array(
					'down' => __( 'Down', 'openbuilder' ),
					'up'   => __( 'Up', 'openbuilder' ),
				),
			)
		);
		$this->add_option(
			'offset',
			array(
				'type'      => Controls_Manager::NUMBER,
				'label'     => __( 'After (%)', 'openbuilder' ),
				'default'   => 50,
				'min'       => 1,
				'max'       => 100,
				'condition' => array( 'direction' => 'down' ),
			)
		);
		$this->close_group();

		$this->open_group( 'scrolling_to', __( 'When an element scrolls into view', 'openbuilder' ) );
		$this->add_option(
			'selector',
			array(
				'type'        => Controls_Manager::TEXT,
				'label'       => __( 'Selector', 'openbuilder' ),
				'placeholder' => '.my-class',
				'ai'          => array( 'active' => false ),
			)
		);
		$this->close_group();

		$this->open_group( 'click', __( 'After clicks on the page', 'openbuilder' ) );
		$this->add_option(
			'times',
			array(
				'label'   => __( 'Number of clicks', 'openbuilder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 1,
				'min'     => 1,
			)
		);
		$this->close_group();

		$this->open_group( 'inactivity', __( 'When the visitor is idle', 'openbuilder' ) );
		$this->add_option(
			'time',
			array(
				'type'    => Controls_Manager::NUMBER,
				'label'   => __( 'After (sec)', 'openbuilder' ),
				'default' => 30,
				'min'     => 1,
				'step'    => 0.1,
			)
		);
		$this->close_group();

		$this->open_group( 'exit_intent', __( 'When the visitor is about to leave', 'openbuilder' ) );
		$this->close_group();

		$this->open_group( 'adblock_detection', __( 'When an ad blocker is found', 'openbuilder' ) );
		$this->add_option(
			'delay',
			array(
				'type'    => Controls_Manager::NUMBER,
				'label'   => __( 'After (sec)', 'openbuilder' ),
				'default' => 0,
				'min'     => 0,
				'step'    => 0.1,
			)
		);
		$this->close_group();

		$this->end_controls_section();
	}
}
