<?php
/**
 * Custom code snippets in the head and body.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Effects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints `elementor_snippet` posts at their location:
 *
 *  - `_elementor_location`: `elementor_head`, `elementor_body_start` or `elementor_body_end`;
 *  - `_elementor_priority`: 1 (first) to 10, then post ID;
 *  - `_elementor_code`: the code, printed as saved;
 *  - `_elementor_extra_options`: list, `ensure_jquery` loads jQuery first;
 *  - `_elementor_conditions`: theme builder conditions, none means everywhere.
 */
class Custom_Code {

	const CPT           = 'elementor_snippet';
	const DOCUMENT_TYPE = 'code_snippet';
	const CAPABILITY    = 'manage_options';

	const LOCATION_HEAD       = 'elementor_head';
	const LOCATION_BODY_START = 'elementor_body_start';
	const LOCATION_BODY_END   = 'elementor_body_end';

	/**
	 * Hooks into WordPress and Elementor.
	 */
	public function register() {
		// Respect the Custom Code switch on the modules screen when it is turned off.
		$plugin = \OpenBuilder\Plugin::instance();
		if ( $plugin->modules() && in_array( 'custom-code', $plugin->modules()->disabled(), true ) ) {
			return;
		}

		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
		add_filter( 'rest_pre_dispatch', array( $this, 'restrict_rest_reading' ), 10, 3 );
		add_action( 'elementor/documents/register', array( $this, 'register_document' ) );
		add_action( 'elementor/theme/register_locations', array( $this, 'register_locations' ) );

		// Same moment as other Elementor add-ons, so the order in <head> is unchanged.
		Elementor_Ready::run( array( $this, 'add_print_hooks' ) );

		if ( is_admin() ) {
			( new Custom_Code_Admin() )->register();
		}
	}

	/**
	 * Prints snippets at the three locations.
	 */
	public function add_print_hooks() {
		add_action(
			'wp_head',
			function () {
				$this->print_location( self::LOCATION_HEAD );
			}
		);
		add_action(
			'wp_body_open',
			function () {
				$this->print_location( self::LOCATION_BODY_START );
			}
		);
		add_action(
			'wp_footer',
			function () {
				$this->print_location( self::LOCATION_BODY_END );
			},
			21 // After the footer scripts.
		);
	}

	/**
	 * Location labels.
	 *
	 * @return array<string, string>
	 */
	public static function locations() {
		return array(
			self::LOCATION_HEAD       => esc_html__( 'Head', 'openbuilder' ),
			self::LOCATION_BODY_START => esc_html__( 'Body start', 'openbuilder' ),
			self::LOCATION_BODY_END   => esc_html__( 'Body end', 'openbuilder' ),
		);
	}

	/**
	 * Registers the snippet post type.
	 */
	public function register_post_type() {
		if ( post_type_exists( self::CPT ) ) {
			return;
		}

		register_post_type(
			self::CPT,
			array(
				'labels'              => array(
					'name'          => esc_html__( 'Custom Code', 'openbuilder' ),
					'singular_name' => esc_html__( 'Snippet', 'openbuilder' ),
					'add_new'       => esc_html__( 'Add snippet', 'openbuilder' ),
					'add_new_item'  => esc_html__( 'New snippet', 'openbuilder' ),
					'edit_item'     => esc_html__( 'Edit snippet', 'openbuilder' ),
					'not_found'     => esc_html__( 'No snippets yet.', 'openbuilder' ),
				),
				'public'              => false,
				'rewrite'             => false,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'exclude_from_search' => true,
				'show_in_rest'        => true,
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'author', 'custom-fields' ),
				'capabilities'        => array(
					'publish_posts'       => self::CAPABILITY,
					'edit_posts'          => self::CAPABILITY,
					'edit_others_posts'   => self::CAPABILITY,
					'delete_posts'        => self::CAPABILITY,
					'delete_others_posts' => self::CAPABILITY,
					'read_private_posts'  => self::CAPABILITY,
					'edit_post'           => self::CAPABILITY,
					'delete_post'         => self::CAPABILITY,
					'read_post'           => self::CAPABILITY,
				),
			)
		);
	}

	/**
	 * REST-visible meta, for admins only.
	 */
	public function register_meta() {
		$auth = function ( $allowed, $meta_key, $object_id ) {
			$post = get_post( $object_id );
			return $post && self::CPT === $post->post_type && current_user_can( self::CAPABILITY );
		};

		register_meta(
			'post',
			'_elementor_location',
			array(
				'object_subtype'    => self::CPT,
				'show_in_rest'      => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array_keys( self::locations() ),
					),
				),
				'single'            => true,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth,
				'default'           => self::LOCATION_HEAD,
			)
		);

		register_meta(
			'post',
			'_elementor_priority',
			array(
				'object_subtype'    => self::CPT,
				'show_in_rest'      => array(
					'schema' => array( 'type' => 'integer' ),
				),
				'single'            => true,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'auth_callback'     => $auth,
				'default'           => 1,
			)
		);

		register_meta(
			'post',
			'_elementor_code',
			array(
				'object_subtype'    => self::CPT,
				'show_in_rest'      => array(
					'schema' => array( 'type' => 'string' ),
				),
				'single'            => true,
				'type'              => 'string',
				'auth_callback'     => $auth,
				'sanitize_callback' => array( __CLASS__, 'sanitize_code' ),
			)
		);
	}

	/**
	 * Keeps snippets out of REST answers for everyone who may not manage them.
	 *
	 * WordPress lets anyone read published posts of a REST-enabled post type, so
	 * `/wp/v2/elementor_snippet` listed every snippet with its code, location and
	 * author to visitors. The snippet screens do not use this route.
	 *
	 * @param mixed            $result  Response to send instead of the route's, or null.
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function restrict_rest_reading( $result, $server, $request ) {
		// Routes are matched without regard to case.
		$route = strtolower( untrailingslashit( (string) $request->get_route() ) );
		$base  = '/wp/v2/' . self::CPT;
		if ( $route !== $base && 0 !== strpos( $route, $base . '/' ) ) {
			return $result;
		}

		if ( current_user_can( self::CAPABILITY ) ) {
			return $result;
		}

		return new \WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to read custom code.', 'openbuilder' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Code is stored raw for users who may post unfiltered HTML.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function sanitize_code( $code ) {
		return current_user_can( 'unfiltered_html' ) ? $code : wp_kses_post( $code );
	}

	/**
	 * Registers the document type when the theme builder classes exist.
	 *
	 * @param \Elementor\Core\Documents_Manager $documents_manager Documents manager.
	 */
	public function register_document( $documents_manager ) {
		$documents_manager->register_document_type( self::DOCUMENT_TYPE, Custom_Code_Document::class );
	}

	/**
	 * Registers the three locations (several snippets each, not editable as content).
	 *
	 * @param object $locations_manager Theme builder locations manager.
	 */
	public function register_locations( $locations_manager ) {
		foreach ( array_keys( self::locations() ) as $location ) {
			$locations_manager->register_location(
				$location,
				array(
					'multiple'        => true,
					'public'          => false,
					'edit_in_content' => false,
				)
			);
		}
	}

	/**
	 * Published snippets of a location, by priority then ID.
	 *
	 * @param string $location Location.
	 * @return \WP_Post[]
	 */
	public static function snippets( $location ) {
		return get_posts(
			array(
				'numberposts' => -1,
				'post_type'   => self::CPT,
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_query
					array(
						'key'   => '_elementor_location',
						'value' => $location,
					),
				),
				'orderby'     => array(
					'meta_value_num' => 'ASC',
					'ID'             => 'ASC',
				),
				'meta_key'    => '_elementor_priority', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
			)
		);
	}

	/**
	 * Theme builder module when it runs in this request.
	 *
	 * @return \OpenBuilder\ThemeBuilder\Module|null
	 */
	private function theme_builder() {
		$compat = \OpenBuilder\Plugin::instance()->compat();
		if ( $compat && $compat->has_theme_builder() && class_exists( '\\OpenBuilder\\ThemeBuilder\\Module' ) ) {
			return \OpenBuilder\ThemeBuilder\Module::instance();
		}
		return null;
	}

	/**
	 * Prints the snippets of a location.
	 *
	 * @param string $location Location.
	 */
	public function print_location( $location ) {
		if ( isset( $_REQUEST['elementor-mode'] ) && 'safe' === $_REQUEST['elementor-mode'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$snippets = self::snippets( $location );
		$builder  = $this->theme_builder();

		if ( $builder ) {
			$by_conditions = $builder->get_conditions_manager()->get_documents_for_location( $location );
			$locations     = $builder->get_locations_manager();

			foreach ( $snippets as $snippet ) {
				// Snippets without conditions run everywhere.
				if ( isset( $by_conditions[ $snippet->ID ] ) || ! get_post_meta( $snippet->ID, '_elementor_conditions', true ) ) {
					$locations->add_doc_to_location( $location, $snippet->ID );
				}
			}

			$locations->do_location( $location );
			return;
		}

		// Without the theme builder only site wide rules can be honoured.
		foreach ( $snippets as $snippet ) {
			$conditions = get_post_meta( $snippet->ID, '_elementor_conditions', true );
			if ( ! $conditions || self::is_site_wide( (array) $conditions ) ) {
				self::print_snippet( $snippet );
			}
		}
	}

	/**
	 * Whether conditions are "entire site" with no exclusions.
	 *
	 * @param string[] $conditions Condition strings.
	 * @return bool
	 */
	private static function is_site_wide( array $conditions ) {
		$site_wide = false;
		foreach ( $conditions as $condition ) {
			if ( 0 === strpos( (string) $condition, 'exclude/' ) ) {
				return false;
			}
			if ( 'include/general' === $condition ) {
				$site_wide = true;
			}
		}
		return $site_wide;
	}

	/**
	 * Prints one snippet. Administrators also see a comment naming it.
	 *
	 * @param \WP_Post $post Snippet.
	 */
	public static function print_snippet( $post ) {
		$code = get_post_meta( $post->ID, '_elementor_code', true ) . PHP_EOL;

		Custom_Code_Document::apply_options( get_post_meta( $post->ID, '_elementor_extra_options', true ) );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Snippets are code saved by administrators.
			return;
		}

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Every dynamic part of the comment is passed through esc_html() below.
		echo implode(
			PHP_EOL,
			array(
				'',
				'<!--',
				'Title: ' . esc_html( $post->post_title ),
				'Type: ' . self::CPT,
				'Author: ' . esc_html( get_the_author_meta( 'display_name', $post->post_author ) ),
				'Last edited: ' . esc_html( $post->post_modified ),
				'--- The comment is visible only for administrators ---',
				'-->',
				'',
			)
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

		echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Snippets are code saved by administrators.

		echo PHP_EOL . '<!-- End of snippet -->' . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
