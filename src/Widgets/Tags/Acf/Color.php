<?php
/**
 * ACF tag: Color.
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
 * Color picker ACF field.
 */
class Color extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-color';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'Color Picker Field', 'openbuilder' );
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
		return array( TagsModule::COLOR_CATEGORY );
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
		return array( 'color_picker' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		list( $field, $meta_key ) = Integration::field( $this->get_settings( 'key' ) ) + array( false, '' );
		$value                    = $field ? $field['value'] : get_field( $meta_key );
		if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
			$value = $this->get_settings( 'fallback' );
		}
		return $value;
	}
}
