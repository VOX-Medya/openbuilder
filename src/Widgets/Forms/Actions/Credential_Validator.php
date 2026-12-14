<?php
/**
 * AJAX check of the site-wide API keys from the integrations settings page.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Validate API Key" buttons under the key fields on Elementor > Settings > Integrations.
 *
 * Follows the premium add-on's contract so scripts and tests written for it keep working: one AJAX
 * action per service named "<option>_validate" (for example pro_mailchimp_api_key_validate), a nonce
 * created for the option name and sent as "_nonce", the typed values sent as "api_key" and "api_url",
 * and a plain success or error answer. The typed value is checked, so a key can be tried before it
 * is saved. Only admins may ask; the answer never contains the key or the service's own message.
 * The requests go through Mailing_Services::validate_key(), which only reads.
 */
class Credential_Validator {

	/**
	 * Hooks one AJAX action per service.
	 */
	public static function register() {
		foreach ( array_keys( Mailing_Services::OPTIONS ) as $service ) {
			add_action(
				'wp_ajax_' . self::action( $service ),
				static function () use ( $service ) {
					self::handle( $service );
				}
			);
		}
	}

	/**
	 * AJAX action of a service.
	 *
	 * @param string $service Service name.
	 * @return string
	 */
	public static function action( $service ) {
		return Mailing_Services::OPTIONS[ $service ]['key'] . '_validate';
	}

	/**
	 * Settings field that holds the button of a service.
	 *
	 * @param string $service Service name.
	 * @return array
	 */
	public static function button_field( $service ) {
		$key = Mailing_Services::OPTIONS[ $service ]['key'];

		return array(
			'field_args' => array(
				'type' => 'raw_html',
				'html' => sprintf(
					'<button type="button" data-action="%1$s" data-nonce="%2$s" data-key-field="%3$s" data-url-field="%4$s" class="button elementor-button-spinner" id="%5$s">%6$s</button>',
					esc_attr( self::action( $service ) ),
					esc_attr( wp_create_nonce( $key ) ),
					esc_attr( 'elementor_' . $key ),
					esc_attr( isset( Mailing_Services::OPTIONS[ $service ]['url'] ) ? 'elementor_' . Mailing_Services::OPTIONS[ $service ]['url'] : '' ),
					esc_attr( 'elementor_' . $key . '_button' ),
					esc_html__( 'Validate API Key', 'openbuilder' )
				),
			),
		);
	}

	/**
	 * Answers the settings page's validation request for one service.
	 *
	 * @param string $service Service name.
	 */
	public static function handle( $service ) {
		if ( ! isset( Mailing_Services::OPTIONS[ $service ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown service.', 'openbuilder' ) ) );
		}

		check_ajax_referer( Mailing_Services::OPTIONS[ $service ]['key'], '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied', 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		// The key is not sanitized: it may hold special characters. It is only ever sent as a request header or an encoded query value.
		$key = isset( $_POST['api_key'] ) && is_string( $_POST['api_key'] ) ? trim( wp_unslash( $_POST['api_key'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$url = isset( $_POST['api_url'] ) && is_string( $_POST['api_url'] ) ? trim( wp_unslash( $_POST['api_url'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passed through esc_url_raw() when the request is built.
		// phpcs:enable

		// A key never holds white space or control characters; refusing them also keeps header injection out.
		if ( '' === $key || strlen( $key ) > 2048 || preg_match( '/[\s\x00-\x1f\x7f]/', $key ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid API key.', 'openbuilder' ) ) );
		}

		try {
			Mailing_Services::validate_key( $service, $key, $url );
		} catch ( \Exception $e ) {
			wp_send_json_error( array( 'message' => self::reason( $e ) ) );
		}

		wp_send_json_success();
	}

	/**
	 * Short, fixed failure text. The service's own message and the transport's message are dropped:
	 * either can repeat the key.
	 *
	 * @param \Exception $e Failure of the check.
	 * @return string
	 */
	private static function reason( \Exception $e ) {
		$known = array(
			'Invalid API key.'                           => __( 'Invalid API key.', 'openbuilder' ),
			'Invalid API URL.'                           => __( 'Invalid API URL.', 'openbuilder' ),
			'The service could not be reached.'          => __( 'The service could not be reached.', 'openbuilder' ),
			'The service refused the key.'               => __( 'The service refused the key.', 'openbuilder' ),
			'The service answered in an unexpected way.' => __( 'The service answered in an unexpected way.', 'openbuilder' ),
		);
		if ( isset( $known[ $e->getMessage() ] ) ) {
			return $known[ $e->getMessage() ];
		}
		if ( 0 === strpos( $e->getMessage(), 'HTTP ' ) && $e->getCode() > 0 ) {
			/* translators: %d: HTTP status code. */
			return sprintf( __( 'The service refused the key (HTTP %d).', 'openbuilder' ), (int) $e->getCode() );
		}
		return __( 'The key could not be verified.', 'openbuilder' );
	}
}
