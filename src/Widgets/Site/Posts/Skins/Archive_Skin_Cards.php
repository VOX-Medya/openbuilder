<?php
/**
 * Cards skin of the archive posts widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The cards skin, listing the archive's own posts.
 */
class Archive_Skin_Cards extends Skin_Cards {

	use Archive_Skin_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'archive_cards';
	}

	/**
	 * Uses the class (and CSS) of the posts skin.
	 *
	 * @return string
	 */
	public function get_container_class() {
		return 'elementor-posts--skin-cards';
	}
}
