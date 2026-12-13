<?php
/**
 * Posts skin of the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Skins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists posts.
 */
class Skin_Loop_Post extends Skin_Loop_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'post';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Posts', 'openbuilder' );
	}
}
