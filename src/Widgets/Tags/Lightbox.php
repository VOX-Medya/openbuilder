<?php
/**
 * Dynamic tag: Lightbox.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Action link that opens an image or a video in Elementor's lightbox.
 */
class Lightbox extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'lightbox';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Lightbox', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::ACTION_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::URL_CATEGORY );
	}

	/**
	 * No before/after/fallback section.
	 */
	protected function register_advanced_section() {}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'openbuilder' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => array(
					'video' => array(
						'title'       => __( 'Video', 'openbuilder' ),
						'icon'        => 'eicon-video-camera',
						'atomic-icon' => 'BrandYoutubeIcon',
					),
					'image' => array(
						'title'       => __( 'Image', 'openbuilder' ),
						'icon'        => 'eicon-image-bold',
						'atomic-icon' => 'PhotoIcon',
					),
				),
				'default' => 'video',
			)
		);

		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'openbuilder' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => array( 'type' => 'image' ),
			)
		);

		$this->add_control(
			'video_url',
			array(
				'label'       => __( 'Video URL', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => array( 'type' => 'video' ),
				'ai'          => array( 'active' => false ),
			)
		);
	}

	/**
	 * Attachment id of the image setting (classic or v4 shape).
	 *
	 * @param array $image Image setting.
	 * @return int
	 */
	private function image_id( array $image ) {
		if ( ! empty( $image['id'] ) ) {
			return (int) $image['id'];
		}
		return empty( $image['src']['id'] ) ? 0 : (int) $image['src']['id'];
	}

	/**
	 * Image URL of the image setting (classic or v4 shape).
	 *
	 * @param array $image Image setting.
	 * @return mixed
	 */
	private function image_url( array $image ) {
		if ( ! empty( $image['url'] ) ) {
			return $image['url'];
		}
		if ( empty( $image['src'] ) ) {
			return '';
		}
		if ( ! empty( $image['src']['id'] ) ) {
			$src      = wp_get_attachment_image_src( $image['src']['id'], 'full' );
			$fallback = isset( $image['src']['url'] ) ? $image['src']['url'] : '';
			return empty( $src[0] ) ? $fallback : $src[0];
		}
		return $image['src'];
	}

	/**
	 * Lightbox data for the settings, or an empty value.
	 *
	 * @param array $settings Settings.
	 * @return array|string
	 */
	private function lightbox_data( array $settings ) {
		if ( 'image' === $settings['type'] && $settings['image'] ) {
			$image = (array) $settings['image'];
			$data  = array(
				'url'  => $this->image_url( $image ),
				'type' => 'image',
			);
			$id    = $this->image_id( $image );
			if ( $id ) {
				$data = array_merge( $data, \Elementor\Plugin::$instance->images_manager->get_lightbox_image_attributes( $id ) );
			}
			return $data;
		}

		if ( 'video' === $settings['type'] && $settings['video_url'] ) {
			$properties = \Elementor\Embed::get_video_properties( $settings['video_url'] );
			if ( $properties ) {
				$video_type = $properties['provider'];
				$url        = \Elementor\Embed::get_embed_url( $settings['video_url'] );
			} else {
				$video_type = 'hosted';
				$url        = $settings['video_url'];
			}
			if ( null === $url ) {
				return '';
			}
			return array(
				'type'      => 'video',
				'videoType' => $video_type,
				'url'       => $url,
			);
		}

		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$settings = $this->get_settings();
		if ( ! $settings['type'] ) {
			return;
		}

		$data = $this->lightbox_data( $settings );
		if ( ! $data ) {
			return;
		}

		// Elementor builds and escapes the action hash.
		echo \Elementor\Plugin::$instance->frontend->create_action_hash( 'lightbox', $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
