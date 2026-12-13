<?php
/**
 * Toolset tag: URL.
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
 * Link-like Toolset field.
 */
class Url extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'toolset-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Toolset', 'openbuilder' ) . ' ' . __( 'URL Field', 'openbuilder' );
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
		return array( TagsModule::URL_CATEGORY );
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
		return array( 'email', 'image', 'file', 'audio', 'url' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this, $this->get_supported_fields() );
		$this->add_control( 'fallback', array( 'label' => __( 'Fallback', 'openbuilder' ) ) );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		$data = Integration::field( $this->get_settings( 'key' ) );
		if ( ! $data ) {
			return null;
		}
		list( $key, $field ) = $data;

		$value = '';
		if ( $field && ! empty( $field['type'] ) ) {
			if ( 'email' === $field['type'] ) {
				$value = 'mailto:' . types_render_field( $key, array( 'output' => 'raw' ) );
			} elseif ( 'image' === $field['type'] ) {
				$value = types_render_field( $key, array( 'url' => true ) );
			} else {
				$value = types_render_field( $key, array( 'output' => 'raw' ) );
			}
		}

		if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
			$value = $this->get_settings( 'fallback' );
		}
		return wp_kses_post( $value );
	}
}
