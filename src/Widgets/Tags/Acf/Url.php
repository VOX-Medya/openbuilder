<?php
/**
 * ACF tag: URL.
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
 * URL-like ACF field (link, e-mail, file, post, term).
 */
class Url extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-url';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'URL Field', 'openbuilder' );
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
		return array( TagsModule::URL_CATEGORY, 'svg' ); // Elementor's SVG_CATEGORY constant only exists in newer versions.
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
		return array( 'text', 'email', 'image', 'file', 'page_link', 'post_object', 'relationship', 'taxonomy', 'url', 'link', 'user', 'oembed' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this );
		$this->add_control( 'fallback', array( 'label' => __( 'Fallback', 'openbuilder' ) ) );
	}

	/**
	 * URL for a field value.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return mixed
	 */
	private function to_url( array $field, $value ) {
		$format = isset( $field['return_format'] ) ? $field['return_format'] : ( isset( $field['save_format'] ) ? $field['save_format'] : '' );

		switch ( $field['type'] ) {
			case 'link':
				return is_array( $value ) ? ( $value['url'] ?? '' ) : $value;
			case 'user':
				$users = Integration::users( $value );
				return 1 === count( $users ) ? get_author_posts_url( $users[0]->ID ) : '';
			case 'email':
				return 'mailto:' . $value;
			case 'image':
			case 'file':
				if ( 'array' === $format || 'object' === $format ) {
					return is_array( $value ) ? ( $value['url'] ?? '' ) : '';
				}
				if ( 'id' === $format ) {
					if ( 'image' === $field['type'] ) {
						$src = wp_get_attachment_image_src( $value, 'full' );
						return $src ? $src[0] : null;
					}
					return wp_get_attachment_url( $value );
				}
				return $value;
			case 'post_object':
			case 'relationship':
				return get_permalink( $value );
			case 'taxonomy':
				return get_term_link( $value, $field['taxonomy'] );
		}
		return $value;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		list( $field, $meta_key ) = Integration::field( $this->get_settings( 'key' ) ) + array( false, '' );

		if ( $field ) {
			$value = $field['value'];
			if ( 'oembed' === $field['type'] ) {
				$value = Integration::raw_value( $this->get_settings( 'key' ) );
			}
			if ( 'user' !== $field['type'] && is_array( $value ) && isset( $value[0] ) ) {
				$value = $value[0];
			}
			if ( $value ) {
				$value = $this->to_url( $field, $value );
			}
		} else {
			$value = get_field( $meta_key );
		}

		if ( is_wp_error( $value ) || ! is_scalar( $value ) ) {
			$value = '';
		}
		if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
			$value = $this->get_settings( 'fallback' );
		}

		return wp_kses_post( $value );
	}
}
