<?php
/**
 * Field mapping control of mailing list actions.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

use Elementor\Control_Repeater;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repeater of remote_id => local_id pairs. The editor shows it as a
 * plain repeater (see forms-editor.js).
 */
class Fields_Map_Control extends Control_Repeater {

	const TYPE = 'fields_map';

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return self::TYPE;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_settings() {
		return array_merge(
			parent::get_default_settings(),
			array(
				'render_type' => 'none',
				'fields'      => array(
					array(
						'name' => 'remote_id',
						'type' => Controls_Manager::HIDDEN,
					),
					array(
						'name' => 'local_id',
						'type' => Controls_Manager::SELECT,
					),
				),
			)
		);
	}
}
