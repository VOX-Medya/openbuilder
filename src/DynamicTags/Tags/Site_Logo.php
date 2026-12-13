<?php
/**
 * Dynamic tag: Site Logo.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\DynamicTags\Tags;

use Elementor\Controls_Manager;
use Elementor\Modules\DynamicTags\Module as TagsModule;
use OpenBuilder\DynamicTags\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Logo.
 */
class Site_Logo extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'site-logo';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Site Logo', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_group() {
		return Module::SITE_GROUP;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::IMAGE_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param array $options Unused.
	 */
	public function get_value( array $options = array() ) {
		unset( $options );
		$logo_id = get_theme_mod( 'custom_logo' );
		$url     = '';

		if ( $logo_id ) {
			$src = wp_get_attachment_image_src( $logo_id, 'full' );
			$url = $src ? $src[0] : '';
		}

		if ( '' === $url ) {
			$url = \Elementor\Utils::get_placeholder_image_src();
		}

		return array(
			'id'  => $logo_id,
			'url' => $url,
		);
	}
}
