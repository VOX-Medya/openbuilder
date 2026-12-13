<?php
/**
 * ACF tag: Number.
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
 * Number ACF field.
 */
class Number extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-number';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'Number Field', 'openbuilder' );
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
		return array( TagsModule::NUMBER_CATEGORY, TagsModule::POST_META_CATEGORY );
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
		return array( 'number' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this );
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		list( $field, $meta_key ) = Integration::field( $this->get_settings( 'key' ) ) + array( false, '' );
		$value                    = ( $field && ! empty( $field['type'] ) ) ? $field['value'] : get_field( $meta_key );
		echo wp_kses_post( $value );
	}
}
