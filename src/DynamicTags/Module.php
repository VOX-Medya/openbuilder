<?php
/**
 * Dynamic tags module.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\DynamicTags;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers dynamic tags under the tag names existing content already uses.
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
	 * Tag classes.
	 */
	const TAGS = array(
		Tags\Post_Title::class,
		Tags\Post_Excerpt::class,
		Tags\Post_Featured_Image::class,
		Tags\Post_URL::class,
		Tags\Post_ID::class,
		Tags\Post_Date::class,
		Tags\Post_Time::class,
		Tags\Page_Title::class,
		Tags\Archive_Title::class,
		Tags\Archive_Description::class,
		Tags\Archive_URL::class,
		Tags\Site_Title::class,
		Tags\Site_Tagline::class,
		Tags\Site_URL::class,
		Tags\Site_Logo::class,
		Tags\Author_Name::class,
		Tags\Author_URL::class,
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'elementor/dynamic_tags/register', array( $this, 'register_tags' ) );
		if ( false === has_action( 'elementor/element/before_section_end', array( self::class, 'register_advanced_output_controls' ) ) ) {
			add_action( 'elementor/element/before_section_end', array( self::class, 'register_advanced_output_controls' ), 10, 2 );
		}
	}

	/**
	 * Appends controls only to participating tags, including inherited traits.
	 *
	 * @param object $element    Controls stack.
	 * @param string $section_id Section being closed.
	 */
	public static function register_advanced_output_controls( $element, $section_id ) {
		if ( 'advanced' !== $section_id || ! $element instanceof \Elementor\Core\DynamicTags\Tag ) {
			return;
		}
		$participates = false;
		for ( $class = get_class( $element ); $class; $class = get_parent_class( $class ) ) {
			if ( in_array( Advanced_Output::class, class_uses( $class ), true ) ) {
				$participates = true;
				break;
			}
		}
		if ( $participates ) {
			$element->add_advanced_output_controls();
		}
	}

	/**
	 * Tag groups shown in the editor.
	 *
	 * @return array<string, array<string, string>>
	 */
	public function get_groups() {
		return array(
			self::POST_GROUP     => array( 'title' => __( 'Post', 'openbuilder' ) ),
			self::ARCHIVE_GROUP  => array( 'title' => __( 'Archive', 'openbuilder' ) ),
			self::SITE_GROUP     => array( 'title' => __( 'Site', 'openbuilder' ) ),
			self::MEDIA_GROUP    => array( 'title' => __( 'Media', 'openbuilder' ) ),
			self::ACTION_GROUP   => array( 'title' => __( 'Actions', 'openbuilder' ) ),
			self::AUTHOR_GROUP   => array( 'title' => __( 'Author', 'openbuilder' ) ),
			self::COMMENTS_GROUP => array( 'title' => __( 'Comments', 'openbuilder' ) ),
		);
	}

	/**
	 * Registers groups and tags.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $manager Tags manager.
	 */
	public function register_tags( $manager ) {
		foreach ( $this->get_groups() as $name => $args ) {
			$manager->register_group( $name, $args );
		}

		foreach ( self::TAGS as $class ) {
			$tag = new $class();
			if ( ! $manager->get_tag_info( $tag->get_name() ) ) {
				$manager->register( $tag );
			}
		}
	}

	/**
	 * Archive or page title, with optional context ("Category: News").
	 *
	 * @param bool $include_context Whether to prefix the type.
	 * @return string
	 */
	public static function get_page_title( $include_context = true ) {
		$title = '';

		if ( is_singular() ) {
			$title = get_the_title();
			if ( $include_context ) {
				$post_type_obj = get_post_type_object( get_post_type() );
				$title         = sprintf( '%s: %s', $post_type_obj->labels->singular_name, $title );
			}
		} elseif ( is_search() ) {
			/* translators: %s: search term. */
			$title = sprintf( __( 'Search Results for: %s', 'openbuilder' ), get_search_query() );
			if ( get_query_var( 'paged' ) ) {
				/* translators: %s: page number. */
				$title .= sprintf( __( '&nbsp;&ndash; Page %s', 'openbuilder' ), get_query_var( 'paged' ) );
			}
		} elseif ( is_category() ) {
			$title = single_cat_title( '', false );
			if ( $include_context ) {
				/* translators: %s: category name. */
				$title = sprintf( __( 'Category: %s', 'openbuilder' ), $title );
			}
		} elseif ( is_tag() ) {
			$title = single_tag_title( '', false );
			if ( $include_context ) {
				/* translators: %s: tag name. */
				$title = sprintf( __( 'Tag: %s', 'openbuilder' ), $title );
			}
		} elseif ( is_author() ) {
			$title = '<span class="vcard">' . get_the_author() . '</span>';
			if ( $include_context ) {
				/* translators: %s: author name. */
				$title = sprintf( __( 'Author: %s', 'openbuilder' ), $title );
			}
		} elseif ( is_year() ) {
			$title = get_the_date( _x( 'Y', 'yearly archives date format', 'openbuilder' ) );
			if ( $include_context ) {
				/* translators: %s: year. */
				$title = sprintf( __( 'Year: %s', 'openbuilder' ), $title );
			}
		} elseif ( is_month() ) {
			$title = get_the_date( _x( 'F Y', 'monthly archives date format', 'openbuilder' ) );
			if ( $include_context ) {
				/* translators: %s: month and year. */
				$title = sprintf( __( 'Month: %s', 'openbuilder' ), $title );
			}
		} elseif ( is_day() ) {
			$title = get_the_date( _x( 'F j, Y', 'daily archives date format', 'openbuilder' ) );
			if ( $include_context ) {
				/* translators: %s: date. */
				$title = sprintf( __( 'Day: %s', 'openbuilder' ), $title );
			}
		} elseif ( is_tax( 'post_format' ) ) {
			$formats = array(
				'post-format-aside'   => _x( 'Asides', 'post format archive title', 'openbuilder' ),
				'post-format-gallery' => _x( 'Galleries', 'post format archive title', 'openbuilder' ),
				'post-format-image'   => _x( 'Images', 'post format archive title', 'openbuilder' ),
				'post-format-video'   => _x( 'Videos', 'post format archive title', 'openbuilder' ),
				'post-format-quote'   => _x( 'Quotes', 'post format archive title', 'openbuilder' ),
				'post-format-link'    => _x( 'Links', 'post format archive title', 'openbuilder' ),
				'post-format-status'  => _x( 'Statuses', 'post format archive title', 'openbuilder' ),
				'post-format-audio'   => _x( 'Audio', 'post format archive title', 'openbuilder' ),
				'post-format-chat'    => _x( 'Chats', 'post format archive title', 'openbuilder' ),
			);
			foreach ( $formats as $format => $label ) {
				if ( is_tax( 'post_format', $format ) ) {
					$title = $label;
					break;
				}
			}
		} elseif ( is_post_type_archive() ) {
			$title = post_type_archive_title( '', false );
			if ( $include_context ) {
				/* translators: %s: post type name. */
				$title = sprintf( __( 'Archives: %s', 'openbuilder' ), $title );
			}
		} elseif ( is_tax() ) {
			$title = single_term_title( '', false );
			if ( $include_context ) {
				$tax = get_taxonomy( get_queried_object()->taxonomy );
				/* translators: 1: taxonomy singular name, 2: term name. */
				$title = sprintf( __( '%1$s: %2$s', 'openbuilder' ), $tax->labels->singular_name, $title );
			}
		} elseif ( is_archive() ) {
			$title = __( 'Archives', 'openbuilder' );
		} elseif ( is_404() ) {
			$title = __( 'Page Not Found', 'openbuilder' );
		} elseif ( is_home() ) {
			$title = wp_get_document_title();
		}

		/** Same filter name the existing ecosystem uses for this title. */
		return (string) apply_filters( 'elementor/utils/get_the_archive_title', $title );
	}

	/**
	 * URL of the current archive.
	 *
	 * @return string
	 */
	public static function get_the_archive_url() {
		$url = '';
		if ( is_category() || is_tag() || is_tax() ) {
			$url = get_term_link( get_queried_object() );
		} elseif ( is_author() ) {
			$url = get_author_posts_url( get_queried_object_id() );
		} elseif ( is_year() ) {
			$url = get_year_link( get_query_var( 'year' ) );
		} elseif ( is_month() ) {
			$url = get_month_link( get_query_var( 'year' ), get_query_var( 'monthnum' ) );
		} elseif ( is_day() ) {
			$url = get_day_link( get_query_var( 'year' ), get_query_var( 'monthnum' ), get_query_var( 'day' ) );
		} elseif ( is_post_type_archive() ) {
			$url = get_post_type_archive_link( get_post_type() );
		}

		return is_wp_error( $url ) ? '' : (string) $url;
	}

	/**
	 * Keeps the first N words.
	 *
	 * @param string $text   Text.
	 * @param int    $length Word count, 0 for all.
	 * @return string
	 */
	public static function trim_words( $text, $length ) {
		if ( ! $length ) {
			return $text;
		}
		$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		if ( count( $words ) > $length ) {
			$words = array_slice( $words, 0, $length );
		}
		return implode( ' ', $words );
	}
}
