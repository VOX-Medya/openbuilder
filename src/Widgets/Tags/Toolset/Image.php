<?php
/**
 * Toolset tag: Image.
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
 * Single image Toolset field.
 */
class Image extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'toolset-image';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Toolset', 'openbuilder' ) . ' ' . __( 'Image Field', 'openbuilder' );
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
		return array( TagsModule::IMAGE_CATEGORY );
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
		return array( 'toolset_image' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this, $this->get_supported_fields() );
		$this->add_control(
			'fallback',
			array(
				'label' => __( 'Fallback', 'openbuilder' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		if ( ! function_exists( 'types_render_field' ) ) {
			return array();
		}
		$fallback = $this->get_settings( 'fallback' );
		$data     = Integration::field( $this->get_settings( 'key' ) );
		if ( ! $data ) {
			return $fallback;
		}
		list( $key, $field ) = $data;
		if ( ! $field || empty( $field['type'] ) ) {
			return $fallback;
		}
		$url = types_render_field( $key, array( 'url' => true ) );
		if ( empty( $url ) ) {
			return $fallback;
		}
		return array(
			'id'  => attachment_url_to_postid( $url ),
			'url' => $url,
		);
	}
}
