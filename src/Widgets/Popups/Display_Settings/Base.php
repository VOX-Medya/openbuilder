<?php
/**
 * Base for the popup's trigger and timing rule sets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Popups\Display_Settings;

use Elementor\Controls_Manager;
use Elementor\Controls_Stack;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A list of rule groups. Each group has an on/off switch named after the group
 * (`page_load`) and options prefixed with it (`page_load_delay`), which is how
 * the rules are stored in `_elementor_popup_display_settings`.
 */
abstract class Base extends Controls_Stack {

	/**
	 * Group being registered.
	 *
	 * @var string|null
	 */
	private $group = null;

	/**
	 * Opens a group.
	 *
	 * @param string $name  Group name.
	 * @param string $label Heading shown in the editor.
	 */
	protected function open_group( $name, $label ) {
		$this->group = $name;

		$this->add_control(
			$name . '_heading',
			array(
				'type'  => Controls_Manager::HEADING,
				'label' => $label,
			)
		);
	}

	/**
	 * Closes a group with its on/off switch.
	 */
	protected function close_group() {
		$this->add_control(
			$this->group,
			array(
				'type'               => Controls_Manager::SWITCHER,
				'classes'            => 'elementor-popup__display-settings__group-toggle',
				'frontend_available' => true,
			)
		);

		$this->group = null;
	}

	/**
	 * Adds an option to the open group. It only applies while the group is on.
	 *
	 * @param string $id   Option name without the group prefix.
	 * @param array  $args Control arguments.
	 */
	protected function add_option( $id, array $args ) {
		$args['frontend_available'] = true;

		$condition = array();
		if ( ! empty( $args['condition'] ) ) {
			foreach ( $args['condition'] as $key => $value ) {
				$condition[ $this->prefixed( $key ) ] = $value;
			}
		}
		$condition[ $this->group ] = 'yes';
		$args['condition']         = $condition;

		$this->add_control( $this->prefixed( $id ), $args );
	}

	/**
	 * Option name with the group prefix.
	 *
	 * @param string $id Option name.
	 * @return string
	 */
	protected function prefixed( $id ) {
		return $this->group . '_' . $id;
	}
}
