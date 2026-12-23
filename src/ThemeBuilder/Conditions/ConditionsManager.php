<?php
/**
 * Registry and resolver for display conditions.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\ThemeBuilder\Conditions;

use OpenBuilder\Compat\ProHooks;
use OpenBuilder\ThemeBuilder\Documents\Theme_Document;
use OpenBuilder\ThemeBuilder\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the conditions and decides which templates print in a location.
 */
class ConditionsManager {

	/**
	 * Static conditions by name. Conditions that depend on post types and
	 * taxonomies are created at runtime by their parents.
	 */
	const CLASS_MAP = array(
		'general'      => General::class,
		'archive'      => Archive::class,
		'singular'     => Singular::class,
		'front_page'   => Front_Page::class,
		'not_found404' => Not_Found404::class,
		'search'       => Search::class,
		'date'         => Date::class,
		'author'       => Author::class,
		'child_of'     => Child_Of::class,
		'any_child_of' => Any_Child_Of::class,
		'by_author'    => By_Author::class,
	);

	/**
	 * Registered conditions.
	 *
	 * @var Condition[]
	 */
	private $conditions = array();

	/**
	 * Index of templates.
	 *
	 * @var ConditionsCache
	 */
	private $cache;

	/**
	 * Resolved documents per location for this request.
	 *
	 * @var array
	 */
	private $location_cache = array();

	/**
	 * Theme builder module.
	 *
	 * @var Module
	 */
	private $module;

	/**
	 * Constructor.
	 *
	 * @param Module $module Theme builder module.
	 */
	public function __construct( Module $module ) {
		$this->module = $module;
		$this->cache  = new ConditionsCache( $module );

		add_action( 'wp_loaded', array( $this, 'register_conditions' ) ); // After post types exist.
		add_action( 'wp_trash_post', array( $this, 'purge_post_from_cache' ) );
		add_action( 'untrashed_post', array( $this, 'on_untrash_post' ) );
		add_filter( 'wp_untrash_post_status', array( $this, 'untrash_status' ), 10, 3 );
		add_action( 'deleted_post', array( $this, 'purge_post_from_cache' ) );
	}

	/**
	 * Public post types used for conditions.
	 *
	 * @param array $args Extra get_post_types() arguments.
	 * @return array<string, string> Name => label.
	 */
	public static function public_post_types( $args = array() ) {
		$post_type_args = wp_parse_args( array( 'show_in_nav_menus' => true ), $args );
		$post_types     = array();

		foreach ( get_post_types( $post_type_args, 'objects' ) as $name => $object ) {
			$post_types[ $name ] = $object->label;
		}

		/** Filters this list of post types while the pro-hooks module is active. */
		$post_types = ProHooks::filter( 'elementor_pro/utils/get_public_post_types', $post_types );

		// WooCommerce products have their own templates.
		if ( class_exists( 'woocommerce' ) ) {
			unset( $post_types['product'] );
		}

		return $post_types;
	}

	/**
	 * Public taxonomies of a post type that appear in menus.
	 *
	 * @param string $post_type Post type.
	 * @return \WP_Taxonomy[]
	 */
	public static function nav_taxonomies( $post_type ) {
		$taxonomies = get_object_taxonomies( $post_type, 'objects' );

		return wp_filter_object_list(
			$taxonomies,
			array(
				'public'            => true,
				'show_in_nav_menus' => true,
			)
		);
	}

	/**
	 * True for a term or author archive whose object does not exist.
	 *
	 * @return bool
	 */
	public static function is_missing_term_or_author_archive() {
		if ( is_author() && ! get_queried_object() ) {
			return true;
		}
		return ( is_category() || is_tag() || is_tax() ) && ! get_queried_object();
	}

	/**
	 * Registers all conditions, starting from "general".
	 */
	public function register_conditions() {
		$this->register_by_name( 'general' );

		/**
		 * Fires after the built-in conditions are registered.
		 *
		 * @param ConditionsManager $manager The registry.
		 */
		do_action( 'openbuilder/theme/register_conditions', $this );
	}

	/**
	 * Registers a static condition and its children.
	 *
	 * @param string $name Condition name.
	 */
	private function register_by_name( $name ) {
		if ( isset( $this->conditions[ $name ] ) || ! isset( self::CLASS_MAP[ $name ] ) ) {
			return;
		}

		$class     = self::CLASS_MAP[ $name ];
		$condition = new $class();
		$this->register_instance( $condition );

		foreach ( $condition->get_sub_conditions() as $sub_name ) {
			$this->register_by_name( $sub_name );
		}
	}

	/**
	 * Registers a condition instance.
	 *
	 * @param Condition $condition Condition.
	 */
	public function register_instance( Condition $condition ) {
		$name = $condition->get_name();
		if ( isset( $this->conditions[ $name ] ) ) {
			return;
		}
		$this->conditions[ $name ] = $condition;
		$condition->attach( $this );
	}

	/**
	 * Registers a condition instance under its name, replacing an earlier one
	 * of the same name, as the premium add-on's registry does.
	 *
	 * @param Condition $instance Condition.
	 */
	public function register_condition_instance( $instance ) {
		if ( ! $instance instanceof Condition ) {
			return;
		}
		unset( $this->conditions[ $instance->get_name() ] );
		$this->register_instance( $instance );
	}

	/**
	 * A condition by name.
	 *
	 * @param string $name Condition name.
	 * @return Condition|false
	 */
	public function get_condition( $name ) {
		if ( empty( $this->conditions ) && did_action( 'init' ) ) {
			$this->register_conditions();
		}
		return isset( $this->conditions[ $name ] ) ? $this->conditions[ $name ] : false;
	}

	/**
	 * Every registered condition.
	 *
	 * @return Condition[]
	 */
	public function get_conditions() {
		if ( empty( $this->conditions ) && did_action( 'init' ) ) {
			$this->register_conditions();
		}
		return $this->conditions;
	}

	/**
	 * Config for the admin editor.
	 *
	 * @return array
	 */
	public function get_conditions_config() {
		$config = array();
		foreach ( $this->get_conditions() as $condition ) {
			$config[ $condition->get_name() ] = $condition->get_config();
		}
		return $config;
	}

	/**
	 * The index.
	 *
	 * @return ConditionsCache
	 */
	public function get_cache() {
		return $this->cache;
	}

	/**
	 * Splits "include/singular/post/42" into its parts.
	 *
	 * @param string $condition Condition string.
	 * @return array{type:string,name:string,sub_name:string,sub_id:string}
	 */
	public function parse_condition( $condition ) {
		list( $type, $name, $sub_name, $sub_id ) = array_pad( explode( '/', (string) $condition ), 4, '' );
		return compact( 'type', 'name', 'sub_name', 'sub_id' );
	}

	/**
	 * Builds a condition string from parts, the same way existing data is written.
	 *
	 * @param array|string $condition Parts or a ready string.
	 * @return string
	 */
	public function build_condition( $condition ) {
		if ( is_string( $condition ) ) {
			return rtrim( $condition, '/' );
		}
		unset( $condition['_id'] );
		$parts = array();
		foreach ( array( 'type', 'name', 'sub_name', 'sub_id' ) as $key ) {
			if ( array_key_exists( $key, $condition ) ) {
				$parts[] = (string) $condition[ $key ];
			}
		}
		if ( empty( $parts ) ) {
			$parts = array_map( 'strval', array_values( $condition ) );
		}
		return rtrim( implode( '/', $parts ), '/' );
	}

	/**
	 * Saves conditions for a template and rebuilds the index.
	 *
	 * @param int   $post_id    Template ID.
	 * @param array $conditions List of condition strings or part arrays.
	 * @return bool
	 */
	public function save_conditions( $post_id, array $conditions ) {
		$to_save = array();
		foreach ( $conditions as $condition ) {
			$string = $this->build_condition( $condition );
			if ( '' !== $string && $this->is_valid_condition_string( $string ) ) {
				$to_save[] = $string;
			}
		}

		$document = $this->module->get_document( $post_id );
		if ( ! $document ) {
			return false;
		}

		if ( empty( $to_save ) ) {
			$document->delete_meta( '_elementor_conditions' );
			$saved = true;
		} else {
			$to_save = array_values( array_unique( $to_save ) );
			// update_meta() reports false when nothing changed; that still counts as saved.
			$saved = $document->get_main_meta( '_elementor_conditions' ) === $to_save
				|| false !== $document->update_meta( '_elementor_conditions', $to_save );
		}

		$this->cache->regenerate();
		$this->clear_location_cache();

		return $saved;
	}

	/**
	 * Checks the shape of a condition string.
	 *
	 * @param string $condition Condition string.
	 * @return bool
	 */
	public function is_valid_condition_string( $condition ) {
		$parsed = $this->parse_condition( $condition );
		if ( ! in_array( $parsed['type'], array( 'include', 'exclude' ), true ) ) {
			return false;
		}
		foreach ( array( 'name', 'sub_name' ) as $key ) {
			if ( '' !== $parsed[ $key ] && ! preg_match( '/^[a-z0-9_\-]+$/i', $parsed[ $key ] ) ) {
				return false;
			}
		}
		return '' === $parsed['sub_id'] || ctype_digit( (string) $parsed['sub_id'] );
	}

	/**
	 * Parsed conditions of a template.
	 *
	 * @param Theme_Document $document Template.
	 * @return array[]
	 */
	public function get_document_conditions( $document ) {
		$saved      = $document->get_main_meta( '_elementor_conditions' );
		$conditions = array();
		if ( is_array( $saved ) ) {
			foreach ( $saved as $condition ) {
				$conditions[] = $this->parse_condition( $condition );
			}
		}
		return $conditions;
	}

	/**
	 * Human summary of where a template shows.
	 *
	 * @param int $post_id Template ID.
	 * @return array<string, string>
	 */
	public function get_document_instances( $post_id ) {
		$document = $this->module->get_document( $post_id );
		$summary  = array();
		if ( ! $document ) {
			return $summary;
		}

		foreach ( $this->get_document_conditions( $document ) as $parsed ) {
			if ( 'exclude' === $parsed['type'] ) {
				continue;
			}
			$name      = ! empty( $parsed['sub_name'] ) ? $parsed['sub_name'] : $parsed['name'];
			$condition = $this->get_condition( $name );
			if ( ! $condition ) {
				continue;
			}
			$summary[ $condition->get_name() ] = ! empty( $parsed['sub_id'] )
				? $condition->get_label() . ' #' . $parsed['sub_id']
				: $condition->get_all_label();
		}

		return $summary;
	}

	/**
	 * Templates in the same location that already use a condition.
	 *
	 * @param string   $condition      Condition string.
	 * @param string   $location       Location.
	 * @param int|null $ignore_post_id Template to skip.
	 * @return array[]
	 */
	public function get_conditions_conflicts_by_location( $condition, $location, $ignore_post_id = null ) {
		$location_settings = $this->module->get_locations_manager()->get_location( $location );
		if ( ! empty( $location_settings['multiple'] ) ) {
			return array();
		}

		$conflicts = array();
		foreach ( $this->cache->get_by_location( $location ) as $template_id => $conditions ) {
			if ( ! get_post( $template_id ) ) {
				$this->purge_post_from_cache( $template_id );
				continue;
			}
			if ( (int) $ignore_post_id === (int) $template_id ) {
				continue;
			}
			if ( in_array( $condition, (array) $conditions, true ) ) {
				$conflicts[] = array(
					'template_id'    => (int) $template_id,
					'template_title' => get_the_title( $template_id ),
				);
			}
		}

		return $conflicts;
	}

	/**
	 * Templates that already use a condition, in the location of a template.
	 *
	 * @param int    $post_id   Template ID.
	 * @param string $condition Condition string.
	 * @return array[]
	 */
	public function get_conditions_conflicts( $post_id, $condition ) {
		$document = $this->module->get_document( $post_id );
		if ( ! $document ) {
			return array();
		}
		return $this->get_conditions_conflicts_by_location( $condition, $document->get_location(), $post_id );
	}

	/**
	 * Lower number means more specific. Mirrors the established ranking so the
	 * same template wins as before.
	 *
	 * @param Condition      $condition     Top condition.
	 * @param Condition|null $sub_condition Sub condition.
	 * @param string         $sub_id        Specific object ID.
	 * @return int
	 */
	private function get_condition_priority( $condition, $sub_condition, $sub_id ) {
		$priority = $condition::get_priority();

		if ( $sub_condition ) {
			if ( $sub_condition::get_priority() < $priority ) {
				$priority = $sub_condition::get_priority();
			}

			$priority -= 10;

			if ( $sub_id ) {
				$priority -= 10;
			} elseif ( 0 === count( $sub_condition->get_sub_conditions() ) ) {
				$priority -= 5;
			}
		}

		return $priority;
	}

	/**
	 * Published templates that match the current request in a location,
	 * sorted with the most specific first.
	 *
	 * @param string $location Location.
	 * @return array<int, int> Template ID => priority.
	 */
	public function get_location_templates( $location ) {
		$priorities = array();
		$groups     = $this->cache->get_by_location( $location );
		if ( empty( $groups ) ) {
			return $priorities;
		}

		$excludes = array();

		foreach ( $groups as $template_id => $conditions ) {
			/** Lets translation plugins swap a template for its translation. */
			$template_id = apply_filters( 'elementor/theme/get_location_templates/template_id', $template_id, $location );

			foreach ( (array) $conditions as $condition ) {
				$parsed     = $this->parse_condition( $condition );
				$is_include = 'include' === $parsed['type'];
				$instance   = $this->get_condition( $parsed['name'] );

				if ( ! $instance ) {
					continue;
				}

				$pass         = $instance->check( array() );
				$sub_instance = null;

				if ( $pass && $parsed['sub_name'] ) {
					$sub_instance = $this->get_condition( $parsed['sub_name'] );
					if ( ! $sub_instance ) {
						continue;
					}

					$args = array(
						'id' => apply_filters( 'elementor/theme/get_location_templates/condition_sub_id', $parsed['sub_id'], $parsed ),
					);

					$pass = $sub_instance->check( $args );
				}

				if ( ! $pass ) {
					continue;
				}

				if ( 'publish' !== get_post_status( $template_id ) ) {
					continue;
				}

				if ( $is_include ) {
					$priorities[ $template_id ] = $this->get_condition_priority( $instance, $sub_instance, $parsed['sub_id'] );
				} else {
					$excludes[] = $template_id;
				}
			}
		}

		foreach ( $excludes as $exclude_id ) {
			unset( $priorities[ $exclude_id ] );
		}

		asort( $priorities );

		return $priorities;
	}

	/**
	 * Template IDs for a location, honouring a forced template in previews.
	 *
	 * @param string $location Location.
	 * @return array<int, int>
	 */
	public function get_theme_templates_ids( $location ) {
		/** Lets previews force a template into its location while the pro-hooks module is active. */
		$forced = ProHooks::filter( 'elementor_pro/theme_builder/force_template_id', null, $location );
		if ( null === $forced && isset( $_GET['theme_template_id'] ) && is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$forced = absint( wp_unslash( $_GET['theme_template_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			// Only someone who may edit the template may preview it: it can be a draft or private.
			if ( ! current_user_can( 'edit_post', $forced ) ) {
				$forced = null;
			}
		}

		if ( $forced ) {
			$document = $this->module->get_document( $forced );
			if ( $document && $location === $document->get_location() ) {
				return array( (int) $forced => 1 );
			}
		}

		$current_post_id = get_the_ID();
		$document        = $current_post_id ? $this->module->get_document( $current_post_id ) : null;
		if ( $document && $location === $document->get_location() ) {
			return array( (int) $current_post_id => 1 );
		}

		return $this->get_location_templates( $location );
	}

	/**
	 * Documents to print in a location.
	 *
	 * @param string $location Location.
	 * @return Theme_Document[]
	 */
	public function get_documents_for_location( $location ) {
		if ( isset( $this->location_cache[ $location ] ) ) {
			return $this->location_cache[ $location ];
		}

		$settings  = $this->module->get_locations_manager()->get_location( $location );
		$documents = array();

		foreach ( array_keys( $this->get_theme_templates_ids( $location ) ) as $template_id ) {
			$document = $this->module->get_document( $template_id );
			if ( $document ) {
				$documents[ $template_id ] = $document;
			}
			if ( empty( $settings['multiple'] ) ) {
				break;
			}
		}

		$this->location_cache[ $location ] = $documents;

		return $documents;
	}

	/**
	 * Removes a template from the index.
	 *
	 * @param int $post_id Template ID.
	 * @return bool
	 */
	public function purge_post_from_cache( $post_id ) {
		return $this->cache->remove( $post_id )->save();
	}

	/**
	 * A template taken out of the trash gets its old status back. WordPress makes
	 * every restored post a draft, which would silently switch a header or footer off.
	 *
	 * @param string $new_status      Status WordPress picked.
	 * @param int    $post_id         Post ID.
	 * @param string $previous_status Status before trashing.
	 * @return string
	 */
	public function untrash_status( $new_status, $post_id, $previous_status ) {
		if ( 'elementor_library' === get_post_type( $post_id ) && $previous_status && 'trash' !== $previous_status ) {
			return $previous_status;
		}
		return $new_status;
	}

	/**
	 * Re-adds a restored template.
	 *
	 * @param int $post_id Template ID.
	 */
	public function on_untrash_post( $post_id ) {
		$document = $this->module->get_document( $post_id );
		if ( ! $document ) {
			return;
		}
		$conditions = $document->get_meta( '_elementor_conditions' );
		if ( $conditions ) {
			$this->cache->add( $document, (array) $conditions )->save();
		}
	}

	/**
	 * Empties the in-memory index.
	 */
	public function clear_cache() {
		$this->cache->clear();
	}

	/**
	 * Forgets resolved locations (after saving).
	 */
	public function clear_location_cache() {
		$this->location_cache = array();
	}
}
