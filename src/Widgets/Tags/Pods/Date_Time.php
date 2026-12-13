<?php
/**
 * Pods tag: Date Time.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Pods;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date time Pods field, as Y-m-d H:i:s.
 */
class Date_Time extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'pods-date-time';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pods', 'openbuilder' ) . ' ' . __( 'Date Time Field', 'openbuilder' );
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
	 * Field types this tag reads.
	 *
	 * @return string[]
	 */
	protected function get_supported_fields() {
		return array( 'datetime' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this, $this->get_supported_fields() );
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
		$key  = trim( (string) $this->get_settings( 'key' ) );
		$data = ( '' !== $key && 2 === substr_count( $key, ':' ) ) ? Integration::field( $key ) : array();

		$value = isset( $data['value'] ) ? $data['value'] : '';
		if ( ! empty( $value ) ) {
			$value = gmdate( 'Y-m-d H:i:s', strtotime( $value ) );
		}
		if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
			$value = $this->get_settings( 'fallback' );
		}
		return wp_kses_post( $value );
	}
}
