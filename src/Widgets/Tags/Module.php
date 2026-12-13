<?php
/**
 * Registers the extra dynamic tags.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Tags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds every tag saved pages may reference, under the same names, groups and
 * settings keys. Field plugin tags only load when their plugin is active.
 */
class Module {

	const POST_GROUP     = 'post';
	const ARCHIVE_GROUP  = 'archive';
	const SITE_GROUP     = 'site';
	const MEDIA_GROUP    = 'media';
	const ACTION_GROUP   = 'action';
	const AUTHOR_GROUP   = 'author';
	const COMMENTS_GROUP = 'comments';

	/**
	 * Tag classes in this family.
	 */
	const TAGS = array(
		Archive_Meta::class,
		Author_Info::class,
		Author_Meta::class,
		Author_Profile_Picture::class,
		Comments_Number::class,
		Comments_URL::class,
		Post_Gallery::class,
		Post_Terms::class,
		Internal_URL::class,
		Current_Date_Time::class,
		Reload_Page::class,
		Request_Parameter::class,
		Lightbox::class,
		Featured_Image_Data::class,
		Shortcode::class,
		Contact_URL::class,
		User_Info::class,
		User_Profile_Picture::class,
		Post_Custom_Field::class,
		Off_Canvas::class,
	);

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_tags' ), 20 );
		add_filter( 'elementor/document/save/data', array( new Author_Meta_Guard(), 'filter' ), 10, 2 );
		add_action(
			'init',
			function () {
				foreach ( $this->integrations() as $integration ) {
					$integration->register_hooks();
				}
			},
			5
		);
	}

	/**
	 * Field plugin integrations that are available on this site.
	 *
	 * @return array<int, object>
	 */
	private function integrations() {
		$list = array();
		if ( class_exists( '\acf' ) && function_exists( 'acf_get_field_groups' ) ) {
			$list[] = new Acf\Integration();
		}
		if ( function_exists( 'wpcf_admin_fields_get_groups' ) ) {
			$list[] = new Toolset\Integration();
		}
		if ( function_exists( 'pods' ) ) {
			$list[] = new Pods\Integration();
		}
		return $list;
	}

	/**
	 * Registers groups and tags that are not registered yet.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Tags manager.
	 */
	public function register_tags( $manager ) {
		$groups = array(
			self::POST_GROUP     => __( 'Post', 'openbuilder' ),
			self::ARCHIVE_GROUP  => __( 'Archive', 'openbuilder' ),
			self::SITE_GROUP     => __( 'Site', 'openbuilder' ),
			self::MEDIA_GROUP    => __( 'Media', 'openbuilder' ),
			self::ACTION_GROUP   => __( 'Actions', 'openbuilder' ),
			self::AUTHOR_GROUP   => __( 'Author', 'openbuilder' ),
			self::COMMENTS_GROUP => __( 'Comments', 'openbuilder' ),
		);

		$classes = self::TAGS;
		foreach ( $this->integrations() as $integration ) {
			$groups[ $integration::GROUP ] = $integration->get_group_title();
			$classes                       = array_merge( $classes, $integration->get_tag_classes() );
		}

		foreach ( $groups as $name => $title ) {
			$manager->register_group( $name, array( 'title' => $title ) );
		}

		foreach ( $classes as $class ) {
			$tag = new $class();
			if ( ! $manager->get_tag_info( $tag->get_name() ) ) {
				$manager->register( $tag );
			}
		}
	}

	/**
	 * Whether the loop builder is rendering a taxonomy item.
	 *
	 * @param bool $strict Also require the current term.
	 * @return bool
	 */
	public static function is_loop_taxonomy( $strict = false ) {
		global $wp_query;
		$is_loop = ! empty( $wp_query->is_loop_taxonomy );
		if ( ! $strict ) {
			return $is_loop;
		}
		return $is_loop && ! empty( $wp_query->loop_term );
	}
}
