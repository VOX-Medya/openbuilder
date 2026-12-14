<?php
/**
 * Atomic custom icons: REST reads for the icon picker.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets the editor read the icons of an uploaded library, or one saved icon, as safe inline SVG. Only editors can ask
 * (`edit_posts`, with the REST nonce a cookie session needs), only libraries the picker lists are answered, and a
 * response carries markup and counts, never a file path.
 */
class Rest_Api {

	const API_NAMESPACE = 'openbuilder/v1';

	const API_BASE = 'custom-icon-svg';

	/**
	 * Hooks into WordPress.
	 */
	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers the route.
	 */
	public function register_routes() {
		register_rest_route(
			self::API_NAMESPACE,
			'/' . self::API_BASE,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_svg' ),
					'permission_callback' => array( $this, 'can_read' ),
					'args'                => array(
						'library' => array(
							'type'              => 'string',
							'required'          => true,
							'maxLength'         => Resolver::MAX_VALUE_LENGTH,
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => array( __CLASS__, 'sanitize_text' ),
						),
						'offset'  => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'limit'   => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => Resolver::MAX_LIBRARY_ICONS,
						),
						'value'   => array(
							'type'              => 'string',
							'maxLength'         => Resolver::MAX_VALUE_LENGTH,
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => array( __CLASS__, 'sanitize_text' ),
						),
					),
				),
			)
		);
	}

	/**
	 * Only people who can edit may read icons.
	 *
	 * @return bool
	 */
	public function can_read() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Keeps a scalar as text, anything else as nothing. The value is only ever compared with the pack, never echoed.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_text( $value ) {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Markup of one saved icon, or one page of a library.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_svg( \WP_REST_Request $request ) {
		$library = (string) $request->get_param( 'library' );
		$value   = $request->get_param( 'value' );

		if ( '' === $library ) {
			return new \WP_Error( 'invalid_library', __( 'The "library" parameter is required.', 'openbuilder' ), array( 'status' => 400 ) );
		}

		if ( ! Resolver::is_library( $library ) ) {
			return new \WP_Error( 'unknown_library', __( 'This icon library does not exist.', 'openbuilder' ), array( 'status' => 404 ) );
		}

		if ( is_string( $value ) && '' !== $value ) {
			return rest_ensure_response(
				array(
					'html' => Resolver::resolve(
						array(
							'library' => $library,
							'value'   => $value,
						)
					),
				)
			);
		}

		$limit = (int) $request->get_param( 'limit' );

		return rest_ensure_response(
			Resolver::resolve_library_response(
				$library,
				(int) $request->get_param( 'offset' ),
				$limit > 0 ? $limit : Resolver::MAX_LIBRARY_ICONS
			)
		);
	}
}
