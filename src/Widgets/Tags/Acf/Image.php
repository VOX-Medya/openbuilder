<?php
/**
 * ACF tag: Image.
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
 * Image ACF field.
 */
class Image extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-image';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'Image Field', 'openbuilder' );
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
	 * ACF field types this tag reads.
	 *
	 * @return string[]
	 */
	public function get_supported_fields() {
		return array( 'image', 'icon_picker' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this );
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
		$data = array(
			'id'  => null,
			'url' => '',
		);

		list( $field, $meta_key ) = Integration::field( $this->get_settings( 'key' ) ) + array( false, '' );

		if ( $field && is_array( $field ) ) {
			$format = $field['save_format'] ?? $field['return_format'] ?? '';
			if ( 'icon_picker' === $field['type'] ) {
				$raw   = Integration::raw_value( $this->get_settings( 'key' ) );
				$id    = is_array( $raw ) && 'media_library' === ( $raw['type'] ?? '' ) && is_numeric( $raw['value'] ?? null ) ? (int) $raw['value'] : 0;
				$url   = $id ? wp_get_attachment_url( $id ) : false;
				$value = $url ? array(
					'id'  => $id,
					'url' => $url,
				) : array();
			} elseif ( 'object' === $format || 'array' === $format ) {
				$value = $field['value'];
			} elseif ( 'url' === $format ) {
				$value = array(
					'id'  => 0,
					'url' => $field['value'],
				);
			} elseif ( 'id' === $format ) {
				$src   = wp_get_attachment_image_src( $field['value'], $field['preview_size'] ?? 'full' );
				$value = array(
					'id'  => $field['value'],
					'url' => $src ? $src[0] : ( 'file' === $field['type'] && $field['value'] ? ( wp_get_attachment_url( $field['value'] ) ?: null ) : null ),
				);
			}
		}

		if ( ! isset( $value ) ) {
			$value = get_field( $meta_key );
		}
		if ( is_numeric( $value ) && $value ) {
			$value = array(
				'id'  => $value,
				'url' => wp_get_attachment_url( $value ) ?: '',
			);
		} elseif ( is_string( $value ) && $value ) {
			$value = array(
				'id'  => 0,
				'url' => $value,
			);
		}
		if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
			$value = $this->get_settings( 'fallback' );
		}
		if ( ! empty( $value ) && is_array( $value ) ) {
			$data['id']  = $value['id'] ?? $value['ID'] ?? null;
			$data['url'] = array_key_exists( 'url', $value ) ? $value['url'] : '';
		}

		return $data;
	}
}
