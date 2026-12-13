<?php
/**
 * Dynamic tag: Featured Image Data.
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
 * Title, alt, caption, description or URLs of the featured image.
 */
class Featured_Image_Data extends \Elementor\Core\DynamicTags\Tag {

	use \OpenBuilder\DynamicTags\Advanced_Output;

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'featured-image-data';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Featured Image Data', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::MEDIA_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::TEXT_CATEGORY, TagsModule::URL_CATEGORY, TagsModule::POST_META_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_editor_config() {
		$config = parent::get_editor_config();

		$config['display_conditions'] = array(
			'featured_image_data_title'   => array(
				'label'    => __( 'Image Title', 'openbuilder' ),
				'settings' => array( 'attachment_data' => 'title' ),
				'group'    => 'featured_image',
			),
			'featured_image_data_alt'     => array(
				'label'    => __( 'Image Alt', 'openbuilder' ),
				'settings' => array( 'attachment_data' => 'alt' ),
				'group'    => 'featured_image',
			),
			'featured_image_data_caption' => array(
				'label'    => __( 'Image Caption', 'openbuilder' ),
				'settings' => array( 'attachment_data' => 'caption' ),
				'group'    => 'featured_image',
			),
		);

		return $config;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function register_controls() {
		$this->add_control(
			'attachment_data',
			array(
				'label'   => __( 'Data', 'openbuilder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'title',
				'options' => array(
					'title'       => __( 'Title', 'openbuilder' ),
					'alt'         => __( 'Alt', 'openbuilder' ),
					'caption'     => __( 'Caption', 'openbuilder' ),
					'description' => __( 'Description', 'openbuilder' ),
					'src'         => __( 'File URL', 'openbuilder' ),
					'href'        => __( 'Attachment URL', 'openbuilder' ),
				),
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		$thumbnail_id = get_post_thumbnail_id();
		$attachment   = $thumbnail_id ? get_post( $thumbnail_id ) : null;
		if ( ! $attachment ) {
			return;
		}

		switch ( $this->get_settings( 'attachment_data' ) ) {
			case 'alt':
				$value = get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true );
				break;
			case 'caption':
				$value = $attachment->post_excerpt;
				break;
			case 'description':
				$value = $attachment->post_content;
				break;
			case 'href':
				$value = get_permalink( $attachment->ID );
				break;
			case 'src':
				$value = $attachment->guid;
				break;
			case 'title':
				$value = $attachment->post_title;
				break;
			default:
				$value = '';
		}

		echo wp_kses_post( $value );
	}
}
