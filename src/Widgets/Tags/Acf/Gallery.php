<?php
/**
 * ACF tag: Gallery.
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
 * Gallery ACF field.
 */
class Gallery extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-gallery';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'Gallery Field', 'openbuilder' );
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
	 * ACF field types this tag reads.
	 *
	 * @return string[]
	 */
	public function get_supported_fields() {
		return array( 'gallery' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		Integration::add_key_control( $this );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		list( $field, $meta_key ) = Integration::field( $this->get_settings( 'key' ) ) + array( false, '' );
		$value                    = $field ? $field['value'] : get_field( $meta_key );
		$images                   = array();
		if ( is_array( $value ) ) {
			foreach ( $value as $image ) {
				if ( is_array( $image ) ) {
					$id = $image['ID'] ?? $image['id'] ?? 0;
					if ( is_numeric( $id ) && $id > 0 ) {
						// Preserve the existing array-format control value exactly.
						$images[] = array( 'id' => $id );
					}
				} elseif ( is_numeric( $image ) || is_string( $image ) ) {
					$id  = is_numeric( $image ) ? (int) $image : attachment_url_to_postid( $image );
					$url = $id ? wp_get_attachment_url( $id ) : false;
					if ( $url ) {
						$images[] = array(
							'id'  => $id,
							'url' => $url,
						);
					}
				}
			}
		}
		return $images;
	}
}
