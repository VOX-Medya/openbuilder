<?php
/**
 * Dynamic tag: Current Date Time.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Today's date and/or time in a chosen format.
 */
class Current_Date_Time extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'current-date-time';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Current Date Time', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'date_format',
			array(
				'label'   => __( 'Date Format', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'default' => __( 'Default', 'openbuilder' ),
					''        => __( 'None', 'openbuilder' ),
					'F j, Y'  => gmdate( 'F j, Y' ),
					'Y-m-d'   => gmdate( 'Y-m-d' ),
					'm/d/Y'   => gmdate( 'm/d/Y' ),
					'd/m/Y'   => gmdate( 'd/m/Y' ),
					'custom'  => __( 'Custom', 'openbuilder' ),
				),
				'default' => 'default',
			)
		);

		$this->add_control(
			'time_format',
			array(
				'label'     => __( 'Time Format', 'openbuilder' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'default' => __( 'Default', 'openbuilder' ),
					''        => __( 'None', 'openbuilder' ),
					'g:i a'   => gmdate( 'g:i a' ),
					'g:i A'   => gmdate( 'g:i A' ),
					'H:i'     => gmdate( 'H:i' ),
				),
				'default'   => 'default',
				'condition' => array( 'date_format!' => 'custom' ),
			)
		);

		$this->add_control(
			'custom_format',
			array(
				'label'       => __( 'Custom Format', 'openbuilder' ),
				'default'     => get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
				'description' => __( 'Uses PHP date format characters, for example "l, F j".', 'openbuilder' ),
				'condition'   => array( 'date_format' => 'custom' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_settings();

		if ( 'custom' === $settings['date_format'] ) {
			$format = (string) $settings['custom_format'];
		} else {
			$date   = 'default' === $settings['date_format'] ? get_option( 'date_format' ) : $settings['date_format'];
			$time   = 'default' === $settings['time_format'] ? get_option( 'time_format' ) : $settings['time_format'];
			$format = implode( ' ', array_filter( array( (string) $date, (string) $time ) ) );
		}

		echo wp_kses_post( date_i18n( $format ) );
	}
}
