<?php
/**
 * Query controls: registration, editor lookups and the shown-posts list.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Site\Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `query` control and the query group controls, answers the
 * editor's autocomplete requests and remembers which posts listings showed.
 */
class Query_Module {

	/**
	 * Post statuses a template picker may ask for. The trash and auto-drafts are
	 * never listed, whatever the request says.
	 *
	 * @var string[]
	 */
	const PICKER_STATUSES = array( 'publish', 'private', 'draft', 'pending', 'future' );

	/**
	 * Posts shown by listing widgets on this page.
	 *
	 * @var int[]
	 */
	private static $shown = array();

	/**
	 * Hooks.
	 */
	public function register() {
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
		add_action( 'elementor/ajax/register_actions', array( $this, 'register_ajax_actions' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_script' ) );
	}

	/**
	 * Remembers shown posts.
	 *
	 * @param int[] $ids Post ids.
	 */
	public static function remember_shown( $ids ) {
		self::$shown = array_unique( array_merge( self::$shown, array_map( 'intval', (array) $ids ) ) );
	}

	/**
	 * Posts shown so far.
	 *
	 * @return int[]
	 */
	public static function shown_ids() {
		return self::$shown;
	}

	/**
	 * Builds and runs the query of a widget's group control.
	 *
	 * @param \Elementor\Widget_Base $widget   Widget.
	 * @param string                 $group    Group control name.
	 * @param array                  $args     Arguments set by the widget.
	 * @param array                  $fallback Fallback arguments.
	 * @return \WP_Query
	 */
	public static function query( $widget, $group, $args = array(), $fallback = array() ) {
		if ( 'related' === $widget->get_settings( $group . '_post_type' ) ) {
			$builder = new Related_Query( $widget, $group, $args, $fallback );
		} else {
			$builder = new Post_Query( $widget, $group, $args );
		}
		return $builder->get_query();
	}

	/**
	 * Registers the controls unless something else already did.
	 *
	 * @param \Elementor\Controls_Manager $manager Controls manager.
	 */
	public function register_controls( $manager ) {
		if ( ! $manager->get_control( Query_Control::TYPE ) ) {
			$manager->register( new Query_Control() );
		}
		foreach ( array( Group_Control_Query::class, Group_Control_Related::class ) as $class ) {
			if ( ! $manager->get_control_groups( $class::get_type() ) ) {
				$manager->add_group_control( $class::get_type(), new $class() );
			}
		}
	}

	/**
	 * Editor script for the autocomplete control.
	 */
	public function enqueue_editor_script() {
		wp_enqueue_script(
			'ob-site-query-control',
			\OpenBuilder\Support\Assets::src( 'assets/js/frontend/site-editor-query-control.js' ),
			array( 'elementor-editor' ),
			OPENBUILDER_VERSION,
			true
		);
	}

	/**
	 * Registers the editor AJAX actions (Elementor checks the nonce).
	 *
	 * @param \Elementor\Core\Common\Modules\Ajax\Module $ajax Ajax module.
	 */
	public function register_ajax_actions( $ajax ) {
		$ajax->register_ajax_action( 'openbuilder_query_search', array( $this, 'ajax_search' ) );
		$ajax->register_ajax_action( 'openbuilder_query_titles', array( $this, 'ajax_titles' ) );
	}

	/**
	 * Stops users who cannot edit posts.
	 *
	 * @throws \Exception When not allowed.
	 */
	private static function check_access() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			throw new \Exception( 'Access denied.' );
		}
	}

	/**
	 * Normalized request data.
	 *
	 * @param array $data Request data.
	 * @return array
	 */
	private static function request( array $data ) {
		$autocomplete = isset( $data['autocomplete'] ) && is_array( $data['autocomplete'] ) ? $data['autocomplete'] : array();
		return array(
			'object'   => isset( $autocomplete['object'] ) ? sanitize_key( $autocomplete['object'] ) : 'post',
			'display'  => isset( $autocomplete['display'] ) ? sanitize_key( $autocomplete['display'] ) : 'minimal',
			'types'    => isset( $data['object_type'] ) ? array_map( 'sanitize_key', (array) $data['object_type'] ) : array(),
			'source'   => isset( $data['post_type'] ) ? sanitize_key( $data['post_type'] ) : '',
			'search'   => isset( $data['q'] ) ? sanitize_text_field( wp_unslash( $data['q'] ) ) : '',
			'ids'      => isset( $data['id'] ) ? array_filter( array_map( 'absint', (array) $data['id'] ) ) : array(),
			'tpl'      => self::template_types( $autocomplete ),
			'status'   => isset( $autocomplete['query']['post_status'] ) ? array_map( 'sanitize_key', (array) $autocomplete['query']['post_status'] ) : array(),
			'taxonomy' => isset( $autocomplete['query']['taxonomy'] ) ? sanitize_key( $autocomplete['query']['taxonomy'] ) : '',
		);
	}

	/**
	 * Template types a template picker is limited to, read from its
	 * `autocomplete.query.meta_query` (the `_elementor_template_type` clause).
	 *
	 * @param array $autocomplete Control autocomplete settings.
	 * @return string[]
	 */
	private static function template_types( array $autocomplete ) {
		if ( empty( $autocomplete['query']['meta_query'] ) || ! is_array( $autocomplete['query']['meta_query'] ) ) {
			return array();
		}
		foreach ( $autocomplete['query']['meta_query'] as $clause ) {
			if ( is_array( $clause ) && isset( $clause['key'], $clause['value'] ) && '_elementor_template_type' === $clause['key'] ) {
				return array_values( array_filter( array_map( 'sanitize_key', (array) $clause['value'] ) ) );
			}
		}
		return array();
	}

	/**
	 * Autocomplete search.
	 *
	 * @param array $data Request data.
	 * @return array
	 */
	public function ajax_search( array $data ) {
		self::check_access();
		$request = self::request( $data );
		return array( 'results' => $this->lookup( $request, false ) );
	}

	/**
	 * Labels of saved values.
	 *
	 * @param array $data Request data.
	 * @return array
	 */
	public function ajax_titles( array $data ) {
		self::check_access();
		$request = self::request( $data );
		$labels  = array();
		foreach ( $this->lookup( $request, true ) as $item ) {
			$labels[ $item['id'] ] = $item['text'];
		}
		return $labels;
	}

	/**
	 * Finds items by search text or by ids.
	 *
	 * @param array $request Request.
	 * @param bool  $by_ids  Whether to look up `ids`.
	 * @return array List of id/text pairs.
	 */
	private function lookup( array $request, $by_ids ) {
		if ( $by_ids && ! $request['ids'] ) {
			return array();
		}
		$results = array();

		switch ( $request['object'] ) {
			case 'tax':
			case 'cpt_tax':
				// A picker that names one taxonomy (display conditions) stores
				// and searches term_id inside that taxonomy only. Without one,
				// every taxonomy is searched and term_taxonomy_id is returned,
				// as the query controls expect.
				if ( $request['taxonomy'] && taxonomy_exists( $request['taxonomy'] ) ) {
					$args = array(
						'taxonomy'   => $request['taxonomy'],
						'hide_empty' => false,
					);
					if ( $by_ids ) {
						$args['include'] = $request['ids'];
					} else {
						$args['search'] = $request['search'];
						$args['number'] = 20;
					}
					$terms = get_terms( $args );
					if ( ! is_wp_error( $terms ) ) {
						foreach ( $terms as $term ) {
							$results[] = array(
								'id'   => $term->term_id,
								'text' => $term->name,
							);
						}
					}
					break;
				}
				$taxonomies = get_taxonomies( array( 'show_in_nav_menus' => true ) );
				if ( 'cpt_tax' === $request['object'] && $request['source'] && ! in_array( $request['source'], array( 'by_id', 'current_query', 'related' ), true ) ) {
					$taxonomies = get_object_taxonomies( $request['source'] );
				}
				$args = array(
					'taxonomy'   => array_values( $taxonomies ),
					'hide_empty' => false,
				);
				if ( $by_ids ) {
					$args['term_taxonomy_id'] = $request['ids'];
				} else {
					$args['search'] = $request['search'];
					$args['number'] = 20;
				}
				$detailed = 'detailed' === $request['display'];
				foreach ( get_terms( $args ) as $term ) {
					$taxonomy  = get_taxonomy( $term->taxonomy );
					$results[] = array(
						'id'   => $term->term_taxonomy_id,
						'text' => $detailed && $taxonomy ? $taxonomy->labels->name . ': ' . $term->name : $term->name,
					);
				}
				break;

			case 'author':
			case 'user':
				$args = array(
					'fields' => array( 'ID', 'display_name' ),
					'number' => 20,
				);
				if ( 'author' === $request['object'] ) {
					$args['capability'] = array( 'edit_posts' );
				}
				// Users who may not list users (contributors, authors) only get the users
				// WordPress already shows publicly: authors of published posts.
				if ( ! current_user_can( 'list_users' ) && ! current_user_can( 'edit_others_posts' ) ) {
					$args['has_published_posts'] = true;
				}
				if ( $by_ids ) {
					$args['include'] = $request['ids'];
				} else {
					$args['search']         = '*' . $request['search'] . '*';
					$args['search_columns'] = array( 'user_login', 'user_nicename', 'display_name' );
				}
				foreach ( get_users( $args ) as $user ) {
					$results[] = array(
						'id'   => (int) $user->ID,
						'text' => $user->display_name,
					);
				}
				break;

			default:
				$types = $request['types'];
				if ( 'library_template' === $request['object'] ) {
					$types = array( 'elementor_library' );
				} elseif ( 'attachment' === $request['object'] ) {
					$types = array( 'attachment' );
				} elseif ( ! $types ) {
					$types = array_keys( Group_Control_Query::public_post_types() );
				}
				$args = array(
					'post_type'      => $types,
					// Published and private posts by default. WP_Query does not check who may read a
					// post once statuses are named, so can_list() below drops what the user may not read.
					'post_status'    => 'attachment' === $request['object'] ? 'inherit' : array( 'publish', 'private' ),
					'posts_per_page' => 20,
				);
				if ( 'library_template' === $request['object'] ) {
					if ( $request['tpl'] ) {
						$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_query
							array(
								'key'     => '_elementor_template_type',
								'value'   => $request['tpl'],
								'compare' => 'IN',
							),
						);
					}
					// A template picker may ask for other statuses, but only from a fixed list:
					// never the trash or auto-drafts.
					$statuses = array_values( array_intersect( $request['status'], self::PICKER_STATUSES ) );
					if ( $statuses ) {
						$args['post_status'] = $statuses;
					}
				}
				if ( $by_ids ) {
					$args['post__in']       = $request['ids'];
					$args['posts_per_page'] = -1;
				} else {
					$args['s'] = $request['search'];
				}
				foreach ( get_posts( $args ) as $post ) {
					if ( ! self::can_list( $post ) ) {
						continue;
					}
					$type      = get_post_type_object( $post->post_type );
					$title     = get_the_title( $post );
					$results[] = array(
						'id'   => $post->ID,
						'text' => 'detailed' === $request['display'] && $type ? $type->labels->singular_name . ': ' . $title : $title,
					);
				}
		}

		return $results;
	}

	/**
	 * Whether the current user may see a post in a picker.
	 *
	 * Published posts and media library items are listed for everyone who reaches
	 * these actions. Any other status (private, draft, pending, scheduled) needs
	 * `read_post`: the author, a user who may read private posts of that type, or a
	 * user who may edit the post.
	 *
	 * @param \WP_Post $post Post.
	 * @return bool
	 */
	private static function can_list( $post ) {
		if ( 'publish' === $post->post_status ) {
			return true;
		}
		if ( 'attachment' === $post->post_type && 'inherit' === $post->post_status ) {
			return true;
		}
		return current_user_can( 'read_post', $post->ID );
	}
}
