<?php
/**
 * Archive template.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Documents;

use OpenBuilder\ThemeBuilder\Conditions\ConditionsManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Template for archive views.
 */
class Archive extends Archive_Single_Base {

	/**
	 * {@inheritdoc}
	 */
	public static function get_properties() {
		$properties                   = parent::get_properties();
		$properties['location']       = 'archive';
		$properties['condition_type'] = 'archive';
		return $properties;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_type() {
		return 'archive';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_title() {
		return __( 'Archive', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_plural_title() {
		return __( 'Archives', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected static function get_editor_panel_categories() {
		$categories = array(
			'theme-elements-archive' => array( 'title' => __( 'Archive', 'openbuilder' ) ),
		);
		return $categories + parent::get_editor_panel_categories();
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_default() {
		return 'archive/recent_posts';
	}

	/**
	 * {@inheritdoc}
	 */
	public static function get_preview_as_options() {
		$post_type_archives = array();
		$taxonomies         = array();

		foreach ( array_keys( ConditionsManager::public_post_types() ) as $post_type ) {
			$object = get_post_type_object( $post_type );
			if ( $object && $object->has_archive ) {
				/* translators: %s: post type label. */
				$post_type_archives[ 'post_type_archive/' . $post_type ] = sprintf( __( '%s Archive', 'openbuilder' ), $object->label );
			}
			foreach ( ConditionsManager::nav_taxonomies( $post_type ) as $slug => $taxonomy ) {
				/* translators: %s: taxonomy label. */
				$taxonomies[ 'taxonomy/' . $slug ] = sprintf( __( '%s Archive', 'openbuilder' ), $taxonomy->label );
			}
		}

		$options = array(
			'archive/recent_posts' => __( 'Recent Posts', 'openbuilder' ),
			'archive/date'         => __( 'Date Archive', 'openbuilder' ),
			'archive/author'       => __( 'Author Archive', 'openbuilder' ),
			'search'               => __( 'Search Results', 'openbuilder' ),
		);

		return array(
			'archive' => array(
				'label'   => __( 'Archive', 'openbuilder' ),
				'options' => $options + $taxonomies + $post_type_archives,
			),
		);
	}
}
