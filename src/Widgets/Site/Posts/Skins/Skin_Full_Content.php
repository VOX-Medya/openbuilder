<?php
/**
 * Full content skin of the posts widget.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Posts\Skins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whole posts in one column, with the classic box styles.
 */
class Skin_Full_Content extends Skin_Classic {

	use Full_Content_Trait;

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'full_content';
	}
}
