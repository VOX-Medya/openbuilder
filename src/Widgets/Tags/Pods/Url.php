<?php
/**
 * Pods tag: URL.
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
 * Link-like Pods field (website, e-mail, phone, file).
 */
class Url extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'Pods-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pods', 'openbuilder' ) . ' ' . __( 'URL Field', 'openbuilder' );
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
		return array( 'pods_url' );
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
		if ( false === $data ) {
			return false;
		}
		if ( ! $data ) {
			return array();
		}

		$field = $data['field'];
		$value = $data['value'];
		if ( $field && ! empty( $field['type'] ) ) {
			if ( 'phone' === $field['type'] ) {
				$value = 'tel:' . $value;
			} elseif ( 'file' === $field['type'] ) {
				$value = empty( $value['guid'] ) ? '' : $value['guid'];
			} elseif ( 'email' === $field['type'] ) {
				$value = 'mailto:' . $value;
			}
		}

		if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
			$value = $this->get_settings( 'fallback' );
		}
		return wp_kses_post( $value );
	}
}
