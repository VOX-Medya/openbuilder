<?php
/**
 * Atomic Font Awesome Pro icons: REST routes of the editor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor reads a saved Font Awesome Pro icon here and, from the owner's configured kit, stores the icon's
 * geometry once. Reading needs `edit_posts`; storing needs `publish_posts` (stored geometry renders site-wide) and a
 * configured kit. Nothing here fetches anything from Font Awesome.
 */
class Font_Awesome_Pro_Rest_Api {

	const API_NAMESPACE = 'openbuilder/v1';

	const API_BASE = 'font-awesome-pro-icon';

	/**
	 * Hooks into WordPress.
	 */
	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers the routes.
	 */
	public function register_routes() {
		register_rest_route(
			self::API_NAMESPACE,
			'/' . self::API_BASE,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_icon' ),
					'permission_callback' => array( $this, 'can_read' ),
					'args'                => array(
						'library' => array(
							'type'     => 'string',
							'required' => true,
						),
						'value'   => array(
							'type'     => 'string',
							'required' => true,
						),
					),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'store_icon' ),
					'permission_callback' => array( $this, 'can_store' ),
					'args'                => array(
						'library' => array(
							'type'     => 'string',
							'required' => true,
						),
						'value'   => array(
							'type'     => 'string',
							'required' => true,
						),
						'width'   => array(
							'type'     => 'integer',
							'required' => true,
						),
						'height'  => array(
							'type'     => 'integer',
							'required' => true,
						),
						'paths'   => array(
							'type'     => 'array',
							'required' => true,
							'items'    => array( 'type' => 'string' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Editors may read saved icons.
	 *
	 * @return bool
	 */
	public function can_read() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Stored geometry renders site-wide, so contributors, who cannot publish, cannot set it, and nothing is stored
	 * without a configured kit.
	 *
	 * @return bool
	 */
	public function can_store() {
		return current_user_can( 'publish_posts' ) && Module::has_font_awesome_pro_kit();
	}

	/**
	 * Markup of a stored icon.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_icon( \WP_REST_Request $request ) {
		$html = Module::has_font_awesome_pro_kit()
			? Font_Awesome_Pro_Icons::resolve(
				array(
					'library' => Rest_Api::sanitize_text( $request->get_param( 'library' ) ),
					'value'   => Rest_Api::sanitize_text( $request->get_param( 'value' ) ),
				)
			)
			: '';

		return rest_ensure_response( array( 'html' => $html ) );
	}

	/**
	 * Stores the geometry of an icon.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function store_icon( \WP_REST_Request $request ) {
		$result = Font_Awesome_Pro_Icons::store(
			Rest_Api::sanitize_text( $request->get_param( 'library' ) ),
			Rest_Api::sanitize_text( $request->get_param( 'value' ) ),
			(int) $request->get_param( 'width' ),
			(int) $request->get_param( 'height' ),
			(array) $request->get_param( 'paths' )
		);

		if ( is_wp_error( $result ) ) {
			return new \WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => 400 ) );
		}

		return rest_ensure_response( array( 'stored' => true ) );
	}
}
