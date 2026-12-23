<?php
/**
 * REST routes used by the admin screens.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Admin;

use OpenBuilder\Migration\Scanner;
use OpenBuilder\Modules;
use OpenBuilder\Plugin;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Routes under openbuilder/v1.
 */
class Rest {

	const NAMESPACE_V1 = 'openbuilder/v1';

	/**
	 * Module registry.
	 *
	 * @var Modules
	 */
	private $modules;

	/**
	 * Constructor.
	 *
	 * @param Modules $modules Module registry.
	 */
	public function __construct( Modules $modules ) {
		$this->modules = $modules;
	}

	/**
	 * Hooks into WordPress.
	 */
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers the routes.
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/modules/(?P<slug>[a-z0-9\-]+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'toggle_module' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'active' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/templates/(?P<id>\d+)/conditions',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_conditions' ),
					'permission_callback' => array( $this, 'can_edit_template' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_conditions' ),
					'permission_callback' => array( $this, 'can_edit_template' ),
					'args'                => array(
						'conditions' => array(
							'type'     => 'array',
							'required' => true,
							'items'    => array( 'type' => 'string' ),
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/conditions/objects',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search_objects' ),
				'permission_callback' => array( $this, 'can_publish' ),
				'args'                => array(
					'condition' => array(
						'type'     => 'string',
						'required' => true,
					),
					'search'    => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/conditions/label',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'object_label' ),
				'permission_callback' => array( $this, 'can_publish' ),
				'args'                => array(
					'condition' => array(
						'type'     => 'string',
						'required' => true,
					),
					'id'        => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/migration/scan',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'scan' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	/**
	 * Capability: manage options.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Capability: publish posts (needed to change where templates show).
	 *
	 * @return bool
	 */
	public function can_publish() {
		return current_user_can( 'publish_posts' );
	}

	/**
	 * Capability: edit this template.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public function can_edit_template( WP_REST_Request $request ) {
		$id = (int) $request['id'];
		return $this->can_publish() && 'elementor_library' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
	}

	/**
	 * The theme builder, or an error when it is not running.
	 *
	 * @return \OpenBuilder\ThemeBuilder\Module|WP_Error
	 */
	private function theme_builder() {
		$compat = Plugin::instance()->compat();
		if ( ! $compat || ! $compat->has_theme_builder() ) {
			return new WP_Error( 'openbuilder_theme_builder_off', __( 'The Theme Builder is not running right now.', 'openbuilder' ), array( 'status' => 409 ) );
		}
		return \OpenBuilder\ThemeBuilder\Module::instance();
	}

	/**
	 * POST modules/{slug}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function toggle_module( WP_REST_Request $request ) {
		$slug = sanitize_key( $request['slug'] );
		if ( ! $this->modules->set_active( $slug, (bool) $request['active'] ) ) {
			return new WP_Error( 'openbuilder_module_unknown', __( 'This module cannot be switched.', 'openbuilder' ), array( 'status' => 400 ) );
		}
		return array(
			'slug'   => $slug,
			'active' => $this->modules->is_active( $slug ),
		);
	}

	/**
	 * GET templates/{id}/conditions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function get_conditions( WP_REST_Request $request ) {
		$module = $this->theme_builder();
		if ( is_wp_error( $module ) ) {
			return $module;
		}
		$document = $module->get_document( (int) $request['id'] );
		if ( ! $document ) {
			return new WP_Error( 'openbuilder_not_theme_template', __( 'This template has no display conditions.', 'openbuilder' ), array( 'status' => 400 ) );
		}
		$conditions = (array) $document->get_main_meta( '_elementor_conditions' );
		return array(
			'id'         => $document->get_main_id(),
			'location'   => $document->get_location(),
			'conditions' => array_values(
				array_filter(
					$conditions,
					function ( $condition ) {
						return is_string( $condition ) && '' !== trim( $condition );
					}
				)
			),
		);
	}

	/**
	 * GET conditions/label: the title of the post, term or author a saved condition points at.
	 * Answers only for items that search_objects() could offer or the user may read; the label
	 * is empty for everything else, so the answer does not tell missing and hidden items apart.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function object_label( WP_REST_Request $request ) {
		$module = $this->theme_builder();
		if ( is_wp_error( $module ) ) {
			return $module;
		}

		$condition = $module->get_conditions_manager()->get_condition( sanitize_key( $request['condition'] ) );
		if ( ! $condition || ! $condition->get_id_object() ) {
			return new WP_Error( 'openbuilder_condition_unknown', __( 'This condition does not target single items.', 'openbuilder' ), array( 'status' => 400 ) );
		}

		$id    = (int) $request['id'];
		$query = (array) $condition->get_id_query();
		$label = '';
		switch ( $condition->get_id_object() ) {
			case 'post':
				$post = get_post( $id );
				if ( $post && current_user_can( 'read_post', $id ) ) {
					$label = html_entity_decode( get_the_title( $post ), ENT_QUOTES, get_bloginfo( 'charset' ) );
				}
				break;
			case 'term':
				$taxonomies = isset( $query['taxonomy'] ) ? (array) $query['taxonomy'] : get_taxonomies( array( 'public' => true ) );
				$term       = get_term( $id );
				if ( $term && ! is_wp_error( $term ) && in_array( $term->taxonomy, $taxonomies, true ) ) {
					$label = $term->name;
				}
				break;
			case 'author':
				$args = array(
					'include' => array( $id ),
					'number'  => 1,
					'fields'  => array( 'ID', 'display_name' ),
				);
				// WordPress shows the names of published authors publicly; other users need list_users.
				if ( ! current_user_can( 'list_users' ) ) {
					$args['has_published_posts'] = true;
				}
				$users = $id > 0 ? get_users( $args ) : array();
				$label = $users ? $users[0]->display_name : '';
				break;
		}

		return array(
			'id'    => $id,
			'label' => $label,
		);
	}

	/**
	 * POST templates/{id}/conditions.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function save_conditions( WP_REST_Request $request ) {
		$module = $this->theme_builder();
		if ( is_wp_error( $module ) ) {
			return $module;
		}

		$id       = (int) $request['id'];
		$document = $module->get_document( $id );
		if ( ! $document ) {
			return new WP_Error( 'openbuilder_not_theme_template', __( 'This template has no display conditions.', 'openbuilder' ), array( 'status' => 400 ) );
		}

		$manager    = $module->get_conditions_manager();
		$conditions = array();
		foreach ( (array) $request['conditions'] as $raw ) {
			$raw       = trim( (string) $raw );
			$condition = $manager->build_condition( sanitize_text_field( $raw ) );
			if ( rtrim( $raw, '/' ) !== $condition || ! $manager->is_valid_condition_string( $condition ) ) {
				return new WP_Error( 'openbuilder_condition_invalid', __( 'One of the conditions is not valid.', 'openbuilder' ), array( 'status' => 400 ) );
			}
			$parsed = $manager->parse_condition( $condition );
			$name   = '' !== $parsed['sub_name'] ? $parsed['sub_name'] : $parsed['name'];
			if ( ! $manager->get_condition( $name ) ) {
				return new WP_Error( 'openbuilder_condition_unknown', __( 'One of the conditions is not known on this site.', 'openbuilder' ), array( 'status' => 400 ) );
			}
			$conditions[] = $condition;
		}

		if ( ! $manager->save_conditions( $id, $conditions ) ) {
			return new WP_Error( 'openbuilder_condition_save', __( 'The conditions could not be saved.', 'openbuilder' ), array( 'status' => 500 ) );
		}

		$conflicts = array();
		$location  = $document->get_location();
		foreach ( $conditions as $condition ) {
			foreach ( $manager->get_conditions_conflicts_by_location( $condition, $location, $id ) as $conflict ) {
				$conflicts[ $conflict['template_id'] ] = $conflict;
			}
		}

		return array(
			'id'         => $id,
			'conditions' => array_values( array_unique( $conditions ) ),
			'conflicts'  => array_values( $conflicts ),
		);
	}

	/**
	 * GET conditions/objects: finds posts, terms or authors for a condition.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public function search_objects( WP_REST_Request $request ) {
		$module = $this->theme_builder();
		if ( is_wp_error( $module ) ) {
			return $module;
		}

		$condition = $module->get_conditions_manager()->get_condition( sanitize_key( $request['condition'] ) );
		if ( ! $condition || ! $condition->get_id_object() ) {
			return new WP_Error( 'openbuilder_condition_unknown', __( 'This condition does not target single items.', 'openbuilder' ), array( 'status' => 400 ) );
		}

		$search = sanitize_text_field( (string) $request['search'] );
		$query  = (array) $condition->get_id_query();
		$items  = array();

		switch ( $condition->get_id_object() ) {
			case 'post':
				$post_type = isset( $query['post_type'] ) ? $query['post_type'] : 'any';
				$posts     = get_posts(
					array(
						'post_type'        => $post_type,
						'post_status'      => 'publish',
						's'                => $search,
						'posts_per_page'   => 20,
						'suppress_filters' => false,
					)
				);
				foreach ( $posts as $post ) {
					$items[] = array(
						'id'   => $post->ID,
						'text' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, get_bloginfo( 'charset' ) ),
					);
				}
				break;

			case 'term':
				$terms = get_terms(
					array(
						'taxonomy'   => isset( $query['taxonomy'] ) ? $query['taxonomy'] : array_keys( get_taxonomies( array( 'public' => true ) ) ),
						'search'     => $search,
						'number'     => 20,
						'hide_empty' => false,
					)
				);
				if ( ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term ) {
						$items[] = array(
							'id'   => $term->term_id,
							'text' => $term->name,
						);
					}
				}
				break;

			case 'author':
				$users = get_users(
					array(
						'search'              => $search ? '*' . $search . '*' : '',
						'number'              => 20,
						'has_published_posts' => true,
						'fields'              => array( 'ID', 'display_name' ),
					)
				);
				foreach ( $users as $user ) {
					$items[] = array(
						'id'   => (int) $user->ID,
						'text' => $user->display_name,
					);
				}
				break;
		}

		return array( 'items' => $items );
	}

	/**
	 * POST migration/scan.
	 *
	 * @return array
	 */
	public function scan() {
		return ( new Scanner() )->run();
	}
}
