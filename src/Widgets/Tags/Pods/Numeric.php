<?php
/**
 * Pods tag: Numeric.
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
 * Numeric Pods field.
 */
class Numeric extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'pods-numeric';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pods', 'openbuilder' ) . ' ' . __( 'Numeric Field', 'openbuilder' );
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
	 * Field types this tag reads.
	 *
	 * @return string[]
	 */
	protected function get_supported_fields() {
		return array( 'numeric' );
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
		echo wp_kses_post( ! empty( $data['value'] ) && is_numeric( $data['value'] ) ? $data['value'] : '' );
	}
}
