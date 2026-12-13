<?php
/**
 * Toolset tag: Text.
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
 * Text-like Toolset field.
 */
class Text extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'toolset-text';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Toolset', 'openbuilder' ) . ' ' . __( 'Field', 'openbuilder' );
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
		return array( 'textfield', 'phone', 'textarea', 'checkbox', 'select', 'numeric', 'email', 'embed', 'google_address', 'wysiwyg', 'radio' );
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
		$data = Integration::field( $this->get_settings( 'key' ) );
		if ( ! $data ) {
			return;
		}
		list( $key, $field ) = $data;

		$args = array();
		if ( $field && ! empty( $field['type'] ) ) {
			if ( 'google_address' === $field['type'] ) {
				$args = array( 'format' => 'FIELD_ADDRESS' );
			} elseif ( in_array( $field['type'], array( 'email', 'embed' ), true ) ) {
				$args = array( 'output' => 'raw' );
			}
		}

		echo wp_kses_post( $args ? types_render_field( $key, $args ) : types_render_field( $key ) );
	}
}
