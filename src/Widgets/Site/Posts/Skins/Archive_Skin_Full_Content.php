<?php
/**
 * Full content skin of the archive posts widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whole posts of the archive in one column.
 */
class Archive_Skin_Full_Content extends Skin_Full_Content {

	use Archive_Skin_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'archive_full_content';
	}
}
