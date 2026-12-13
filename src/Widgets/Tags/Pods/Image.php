<?php
/**
 * Pods tag: Image.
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
 * Single image Pods field.
 */
class Image extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'pods-image';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Pods', 'openbuilder' ) . ' ' . __( 'Image Field', 'openbuilder' );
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
		return array( 'pods_image' );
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
		$fallback = $this->get_settings( 'fallback' );
		$data     = Integration::field( $this->get_settings( 'key' ) );
		if ( false === $data ) {
			return $fallback;
		}
		if ( ! $data ) {
			return array();
		}

		$image = $data['value'];
		return array(
			'id'  => empty( $image['ID'] ) ? $fallback['id'] : $image['ID'],
			'url' => empty( $image['guid'] ) ? $fallback['url'] : $image['guid'],
		);
	}
}
