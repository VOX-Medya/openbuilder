<?php
/**
 * Post taxonomy skin of the loop widgets.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop\Skins;

use OpenBuilder\Widgets\Loop\Taxonomy\Taxonomy_Loop_Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the terms of a post taxonomy (categories by default).
 */
class Skin_Loop_Post_Taxonomy extends Skin_Loop_Taxonomy_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_id() {
		return Taxonomy_Loop_Provider::POST_TAXONOMY_SKIN;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_title() {
		return __( 'Post Taxonomy', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_default_source_option() {
		return Taxonomy_Loop_Provider::POST_CATEGORY_TAXONOMY;
	}
}
