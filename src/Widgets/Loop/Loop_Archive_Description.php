<?php
/**
 * Archive description tag that also reads the term of a taxonomy loop.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Loop;

use OpenBuilder\DynamicTags\Tags\Archive_Description;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inside a taxonomy loop item the tag prints the listed term's description.
 */
class Loop_Archive_Description extends Archive_Description {

	/**
	 * Replaces the plain tag after the tags module registered it.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Tags manager.
	 */
	public static function replace( $manager ) {
		$tags = $manager->get_tags();
		if ( isset( $tags['archive-description']['class'] ) && Archive_Description::class === ltrim( $tags['archive-description']['class'], '\\' ) ) {
			$manager->register( new self() );
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function render() {
		global $wp_query;
		if ( ! empty( $wp_query->is_loop_taxonomy ) ) {
			if ( isset( $wp_query->loop_term ) && is_object( $wp_query->loop_term ) ) {
				echo wp_kses_post( isset( $wp_query->loop_term->description ) ? $wp_query->loop_term->description : '' );
			}
			return;
		}
		parent::render();
	}
}
