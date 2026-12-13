<?php
/**
 * Classic skin of the archive posts widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The classic skin, listing the archive's own posts.
 */
class Archive_Skin_Classic extends Skin_Classic {

	use Archive_Skin_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'archive_classic';
	}

	/**
	 * Uses the class (and CSS) of the posts skin.
	 *
	 * @return string
	 */
	public function get_container_class() {
		return 'elementor-posts--skin-classic';
	}
}
