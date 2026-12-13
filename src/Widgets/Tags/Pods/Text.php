<?php
/**
 * Pods tag: Text.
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
 * Text-like Pods field.
 */
class Text extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'pods-text';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pods', 'openbuilder' ) . ' ' . __( 'Field', 'openbuilder' );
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
		return array( 'text', 'phone', 'paragraph', 'relationship', 'pick', 'numeric', 'email', 'oembed', 'google_address', 'wysiwyg', 'time' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this, $this->get_supported_fields() );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$data  = Integration::field( $this->get_settings( 'key' ) );
		$field = isset( $data['field'] ) ? $data['field'] : null;
		$value = empty( $data['value'] ) ? '' : $data['value'];

		if ( ! empty( $field['type'] ) && in_array( $field['type'], array( 'paragraph', 'pick' ), true ) ) {
			$value = $data['display'];
			if ( 'pick' === $field['type'] && is_array( $value ) ) {
				$value = implode( ', ', $value );
			}
		}

		echo wp_kses_post( $value );
	}
}
