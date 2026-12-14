<?php
/**
 * Optional Akismet spam check of the atomic form.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use Elementor\Modules\AtomicWidgets\Controls\Section;
use Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control;
use Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds an "Akismet" switch to the atomic form when the Akismet plugin has an API key, and
 * checks a submission through Akismet's `comment-check` when the switch is on (the same
 * contract as Elementor Pro: the `akismet-enabled` prop and the spam check filter).
 *
 * Only the text, e-mail, URL and textarea values and their labels are sent, with the
 * request data Akismet's own comment check sends; cookies, authorization data and
 * anything that looks like a secret are never sent. A failing request counts as "not spam".
 */
class Akismet {

	const PROP     = 'akismet-enabled';
	const ACTIONS  = 'actions-after-submit';
	const IGNORED  = array( 'HTTP_COOKIE', 'HTTP_COOKIE2', 'PHP_AUTH_PW' );
	const SECRET   = '/(AUTH|COOKIE|TOKEN|SECRET|PASSWORD|PASSWD|API_?KEY|CREDENTIAL|SESSION)/i';
	const PRIORITY = 10;
	const NETWORK  = array( 'REMOTE_ADDR', 'REMOTE_PORT', 'REQUEST_METHOD', 'REQUEST_URI', 'QUERY_STRING', 'SERVER_NAME', 'SERVER_PORT', 'SERVER_PROTOCOL', 'SCRIPT_NAME', 'CONTENT_TYPE', 'CONTENT_LENGTH' );

	/**
	 * Whether this site adds the check: not when Elementor Pro does.
	 *
	 * @return bool
	 */
	public static function is_available() {
		return ! defined( 'ELEMENTOR_PRO_VERSION' );
	}

	/**
	 * Hooks the prop, the control and the spam check.
	 */
	public function register() {
		if ( ! self::is_available() ) {
			return;
		}
		add_filter( 'elementor/atomic-widgets/props-schema', array( $this, 'register_props' ) );
		add_filter( 'elementor/atomic-widgets/controls', array( $this, 'register_controls' ), 10, 2 );
		add_filter( 'openbuilder/forms/atomic/spam_check', array( $this, 'is_spam' ), self::PRIORITY, 4 );
	}

	/**
	 * Whether the Akismet plugin is loaded and has an API key.
	 *
	 * @return bool
	 */
	public function is_akismet_active() {
		if ( ! class_exists( '\Akismet' ) || ! is_callable( array( '\Akismet', 'get_api_key' ) ) ) {
			return false;
		}
		$key = \Akismet::get_api_key();
		return ! empty( $key );
	}

	/**
	 * Adds the switch prop.
	 *
	 * @param array $schema Props schema.
	 * @return array
	 */
	public function register_props( $schema ) {
		if ( ! is_array( $schema ) || ! isset( $schema[ self::ACTIONS ] ) || ! $this->is_akismet_active() ) {
			return $schema;
		}
		$schema[ self::PROP ] = Boolean_Prop_Type::make()->default( false );
		return $schema;
	}

	/**
	 * Adds the "Akismet" section.
	 *
	 * @param array $controls Controls.
	 * @param mixed $element  Element.
	 * @return array
	 */
	public function register_controls( $controls, $element ) {
		if ( ! is_array( $controls ) || ! is_object( $element ) || ! method_exists( $element, 'get_name' ) || 'e-form' !== $element->get_name() || ! $this->is_akismet_active() ) {
			return $controls;
		}
		$controls[] = Section::make()
			->set_label( __( 'Akismet', 'openbuilder' ) )
			->set_items(
				array(
					Switch_Control::bind_to( self::PROP )
						->set_label( __( 'Akismet spam protection', 'openbuilder' ) ),
				)
			);
		return $controls;
	}

	/**
	 * The spam check filter.
	 *
	 * @param bool  $is_spam  Whether an earlier check found spam.
	 * @param array $fields   Raw fields of the submission.
	 * @param array $settings Form settings.
	 * @param int   $post_id  Post ID.
	 * @return bool
	 */
	public function is_spam( $is_spam, $fields = array(), $settings = array(), $post_id = 0 ) {
		if ( $is_spam ) {
			return true;
		}
		if ( ! is_array( $settings ) || empty( $settings[ self::PROP ] ) || ! $this->is_akismet_active() ) {
			return false;
		}
		return $this->remote_check( $this->build_params( $this->map_fields( is_array( $fields ) ? $fields : array() ), (int) $post_id ) );
	}

	/**
	 * Maps the fields to the Akismet comment fields: the only form data that is sent.
	 *
	 * @param array $form_fields Raw fields.
	 * @return array
	 */
	public function map_fields( array $form_fields ) {
		$mapped    = array(
			'comment_author'       => '',
			'comment_author_email' => '',
			'comment_author_url'   => '',
			'comment_content'      => '',
		);
		$text      = array();
		$textareas = array();

		foreach ( $form_fields as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$raw   = isset( $field['value'] ) && is_scalar( $field['value'] ) ? (string) $field['value'] : '';
			$type  = sanitize_text_field( isset( $field['type'] ) && is_scalar( $field['type'] ) ? (string) $field['type'] : 'text' );
			$value = sanitize_text_field( $raw );
			$label = sanitize_text_field( isset( $field['label'] ) && is_scalar( $field['label'] ) ? (string) $field['label'] : '' );

			switch ( $type ) {
				case 'email':
					if ( '' === $mapped['comment_author_email'] ) {
						$mapped['comment_author_email'] = $value;
					}
					break;
				case 'url':
					if ( '' === $mapped['comment_author_url'] ) {
						$mapped['comment_author_url'] = $value;
					}
					break;
				case 'textarea':
					$textareas[] = array(
						'label' => $label,
						'value' => sanitize_textarea_field( $raw ),
					);
					break;
				case 'text':
					$text[] = array(
						'label' => $label,
						'value' => $value,
					);
					break;
			}
		}

		$mapped['comment_author']  = $this->concatenate( $text );
		$mapped['comment_content'] = $this->concatenate( $textareas );
		return $mapped;
	}

	/**
	 * Joins values; with more than one, each gets its label.
	 *
	 * @param array $fields Label/value pairs.
	 * @return string
	 */
	private function concatenate( array $fields ) {
		if ( empty( $fields ) ) {
			return '';
		}
		if ( 1 === count( $fields ) ) {
			return $fields[0]['value'];
		}
		$parts = array();
		foreach ( $fields as $field ) {
			$parts[] = ( '' !== $field['label'] ? $field['label'] : 'Field' ) . ': ' . $field['value'];
		}
		return implode( ' | ', $parts );
	}

	/**
	 * The request body: mapped fields, site and visitor data, and the request headers.
	 *
	 * @param array $mapped  Mapped fields.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	public function build_params( array $mapped, $post_id = 0 ) {
		$params = $mapped;

		$params['blog']         = get_option( 'home' );
		$params['blog_lang']    = get_locale();
		$params['blog_charset'] = get_option( 'blog_charset' );
		if ( $post_id ) {
			$params['permalink'] = get_permalink( $post_id );
		}
		$params['user_ip']  = \OpenBuilder\Widgets\Forms\Module::client_ip();
		$params['referrer'] = wp_get_referer();
		if ( ! empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			$params['user_agent'] = sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		}
		$params['comment_type'] = 'contact-form';

		foreach ( $_SERVER as $key => $value ) {
			if ( is_string( $value ) && ! isset( $params[ $key ] ) && self::may_send( $key ) ) {
				$params[ $key ] = sanitize_text_field( wp_unslash( $value ) );
			}
		}

		/**
		 * Filters what is sent to Akismet for an atomic form submission.
		 *
		 * @param array $params Request parameters.
		 * @param array $mapped Mapped form fields.
		 */
		$filtered = apply_filters( 'openbuilder/forms/atomic/akismet_params', $params, $mapped );
		return is_array( $filtered ) ? $filtered : $params;
	}

	/**
	 * Whether a server variable may be sent: request headers and network facts only, and never
	 * cookies, credentials or secrets. Server paths and environment variables stay home.
	 *
	 * @param string $key Server variable name.
	 * @return bool
	 */
	public static function may_send( $key ) {
		$key = (string) $key;
		if ( in_array( $key, self::IGNORED, true ) || preg_match( self::SECRET, $key ) ) {
			return false;
		}
		return 0 === strpos( $key, 'HTTP_' ) || in_array( $key, self::NETWORK, true );
	}

	/**
	 * Asks Akismet. Anything but an explicit "true" is not spam.
	 *
	 * @param array $params Request parameters.
	 * @return bool
	 */
	private function remote_check( array $params ) {
		$response = \Akismet::http_post( _http_build_query( $params, '', '&' ), 'comment-check' );
		return is_array( $response ) && isset( $response[1] ) && 'true' === $response[1];
	}
}
