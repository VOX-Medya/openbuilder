<?php
/**
 * Registers the TagsPlus dynamic tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\TagsPlus;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers groups and tags that are not registered yet, under the same group
 * names the rest of the plugin uses. Runs late so the Tags and WooCommerce
 * families have registered their groups first.
 */
class Module {

	const POST_GROUP    = 'post';
	const ARCHIVE_GROUP = 'archive';
	const SITE_GROUP    = 'site';
	const AUTHOR_GROUP  = 'author';

	/**
	 * Tag classes in this family.
	 */
	const TAGS = array(
		Counter::class,
		Post_Field::class,
		Post_Field_Image::class,
		Post_Field_URL::class,
		Query_Var::class,
		Reading_Time::class,
		Site_Option::class,
		Term_Meta::class,
		User_Field::class,
	);

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_tags' ), 30 );
	}

	/**
	 * Registers groups and tags that are not registered yet.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Tags manager.
	 */
	public function register_tags( $manager ) {
		$groups = array(
			self::POST_GROUP    => __( 'Post', 'openbuilder' ),
			self::ARCHIVE_GROUP => __( 'Archive', 'openbuilder' ),
			self::SITE_GROUP    => __( 'Site', 'openbuilder' ),
			self::AUTHOR_GROUP  => __( 'Author', 'openbuilder' ),
		);

		// The manager has no group getter; registering again keeps the same title.
		foreach ( $groups as $name => $title ) {
			$manager->register_group( $name, array( 'title' => $title ) );
		}

		foreach ( self::TAGS as $class ) {
			$tag = new $class();
			if ( ! $manager->get_tag_info( $tag->get_name() ) ) {
				$manager->register( $tag );
			}
		}
	}

	/**
	 * Public post types for the picker controls.
	 *
	 * @return array<string, string>
	 */
	public static function post_type_options() {
		$options = array();
		foreach ( (array) get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$options[ $type->name ] = $type->labels->singular_name;
		}
		return $options;
	}

	/**
	 * Public taxonomies for the picker controls.
	 *
	 * @return array<string, string>
	 */
	public static function taxonomy_options() {
		$options = array();
		foreach ( (array) get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
			$options[ $taxonomy->name ] = $taxonomy->labels->singular_name;
		}
		return $options;
	}
}
