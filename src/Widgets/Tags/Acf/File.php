<?php
/**
 * ACF tag: File.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags\Acf;

use Elementor\Modules\DynamicTags\Module as TagsModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * File ACF field (same value shape as the image tag).
 */
class File extends Image {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'acf-file';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'ACF', 'openbuilder' ) . ' ' . __( 'File Field', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_categories() {
		return array( TagsModule::MEDIA_CATEGORY );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_supported_fields() {
		return array( 'file' );
	}
}
