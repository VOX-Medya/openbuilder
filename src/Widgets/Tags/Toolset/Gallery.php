<?php
/**
 * Toolset tag: Gallery.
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
 * Repeating image Toolset field.
 */
class Gallery extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'toolset-gallery';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Toolset', 'openbuilder' ) . ' ' . __( 'Gallery Field', 'openbuilder' );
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
		return array( TagsModule::GALLERY_CATEGORY );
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
		return array( 'toolset_gallery' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this, $this->get_supported_fields() );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		$data = Integration::field( $this->get_settings( 'key' ) );
		if ( ! $data || ! $data[1] || empty( $data[1]['type'] ) ) {
			return array();
		}

		$urls = explode(
			'|',
			types_render_field(
				$data[0],
				array(
					'separator' => '|',
					'url'       => true,
				)
			)
		);

		$images = array();
		foreach ( $urls as $url ) {
			$id = wp_cache_get( $url, 'openbuilder_toolset_gallery' );
			if ( false === $id ) {
				$id = attachment_url_to_postid( $url );
				wp_cache_set( $url, $id, 'openbuilder_toolset_gallery' );
			}
			$images[] = array(
				'id'  => $id,
				'url' => $url,
			);
		}
		return $images;
	}
}
