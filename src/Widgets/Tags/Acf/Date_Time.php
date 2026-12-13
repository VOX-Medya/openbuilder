<?php
/**
 * ACF tag: Date Time.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Acf;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date time picker ACF field, as Y-m-d H:i:s.
 */
class Date_Time extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-date-time';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'Date Time Field', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Integration::GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::DATETIME_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_panel_template_setting_key() {
		return 'key';
	}

	/**
	 * ACF field types this tag reads.
	 *
	 * @return string[]
	 */
	public function get_supported_fields() {
		return array( 'date_time_picker' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this );
		$this->add_control(
			'fallback',
			array(
				'type'  => Controls_Manager::DATE_TIME,
				'label' => __( 'Fallback', 'openbuilder' ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		$data = Integration::field( $this->get_settings( 'key' ) );
		if ( ! $data ) {
			return '';
		}

		$value = '';
		if ( $data[0] ) {
			$date  = \DateTime::createFromFormat( $data[0]['return_format'], $data[0]['value'] );
			$value = $date instanceof \DateTime ? $date->format( 'Y-m-d H:i:s' ) : '';
		}
		if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
			$value = $this->get_settings( 'fallback' );
		}
		return wp_kses_post( $value );
	}
}
