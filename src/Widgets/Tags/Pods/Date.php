<?php
/**
 * Pods tag: Date.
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
 * Date Pods field with a display format.
 */
class Date extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'pods-date';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pods', 'openbuilder' ) . ' ' . __( 'Date Field', 'openbuilder' );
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
		return array( TagsModule::TEXT_CATEGORY, TagsModule::POST_META_CATEGORY );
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
		return array( 'datetime', 'date' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this, $this->get_supported_fields() );

		$this->add_control(
			'format',
			array(
				'label'   => __( 'Format', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'default' => __( 'Default', 'openbuilder' ),
					'F j, Y'  => gmdate( 'F j, Y' ),
					'Y-m-d'   => gmdate( 'Y-m-d' ),
					'm/d/Y'   => gmdate( 'm/d/Y' ),
					'd/m/Y'   => gmdate( 'd/m/Y' ),
					'human'   => __( 'Human Readable', 'openbuilder' ),
					'custom'  => __( 'Custom', 'openbuilder' ),
				),
				'default' => 'default',
			)
		);

		$this->add_control(
			'custom_format',
			array(
				'label'     => __( 'Custom Format', 'openbuilder' ),
				'default'   => '',
				'condition' => array( 'format' => 'custom' ),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$data  = Integration::field( $this->get_settings( 'key' ) );
		$field = isset( $data['field'] ) ? $data['field'] : null;
		$value = empty( $data['value'] ) ? '' : $data['value'];

		if ( ! empty( $field['type'] ) && in_array( $field['type'], array( 'date', 'datetime' ), true ) ) {
			$format    = $this->get_settings( 'format' );
			$timestamp = strtotime( $value );
			if ( 'human' === $format ) {
				$value = human_time_diff( $timestamp );
			} else {
				if ( 'default' === $format ) {
					$format = get_option( 'date_format' );
				} elseif ( 'custom' === $format ) {
					$format = $this->get_settings( 'custom_format' );
				}
				$value = gmdate( (string) $format, $timestamp );
			}
		}

		echo wp_kses_post( $value );
	}
}
