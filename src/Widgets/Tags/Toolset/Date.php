<?php
/**
 * Toolset tag: Date.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Toolset;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date Toolset field with a display format.
 */
class Date extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'toolset-date';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Toolset', 'openbuilder' ) . ' ' . __( 'Date Field', 'openbuilder' );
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
		return array( 'date' );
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
		$data = Integration::field( $this->get_settings( 'key' ) );
		if ( ! $data ) {
			return;
		}
		list( $key, $field ) = $data;

		$value = '';
		if ( $field && ! empty( $field['type'] ) && 'date' === $field['type'] ) {
			$timestamp = types_render_field(
				$key,
				array(
					'output' => 'raw',
					'style'  => 'text',
				)
			);
			if ( empty( $timestamp ) ) {
				return;
			}
			$format = $this->get_settings( 'format' );
			if ( 'human' === $format ) {
				$value = human_time_diff( $timestamp );
			} else {
				if ( 'default' === $format ) {
					$format = get_option( 'date_format' );
				} elseif ( 'custom' === $format ) {
					$format = $this->get_settings( 'custom_format' );
				}
				$value = date_i18n( (string) $format, $timestamp );
			}
		}

		echo wp_kses_post( $value );
	}
}
