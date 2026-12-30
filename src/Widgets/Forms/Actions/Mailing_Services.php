<?php
/**
 * Email marketing services: sends form submissions to the service and reads its lists for the editor.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use OpenBuilder\Widgets\Forms\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mailchimp, Drip, ActiveCampaign, GetResponse, ConvertKit (Kit), MailerLite and MailPoet.
 *
 * Setting names and stored options are the ones the premium add-on uses, so a form that was set up
 * there keeps sending without being opened again. Requests follow each service's public API.
 */
class Mailing_Services {

	const AJAX_ACTION = 'openbuilder_forms_integration_data';

	/**
	 * Site-wide credentials: option names as Elementor's settings page stores them (it adds "elementor_").
	 */
	const OPTIONS = array(
		'mailchimp'      => array( 'key' => 'pro_mailchimp_api_key' ),
		'drip'           => array( 'key' => 'pro_drip_api_token' ),
		'activecampaign' => array(
			'key' => 'pro_activecampaign_api_key',
			'url' => 'pro_activecampaign_api_url',
		),
		'getresponse'    => array( 'key' => 'pro_getresponse_api_key' ),
		'convertkit'     => array( 'key' => 'pro_convertkit_api_key' ),
		'mailerlite'     => array( 'key' => 'pro_mailerlite_api_key' ),
	);

	/**
	 * Per-form credentials: setting IDs of the key source and of the custom values.
	 */
	const SETTINGS = array(
		'mailchimp'      => array(
			'source' => 'mailchimp_api_key_source',
			'key'    => 'mailchimp_api_key',
		),
		'drip'           => array(
			'source' => 'drip_api_token_source',
			'key'    => 'drip_custom_api_token',
		),
		'activecampaign' => array(
			'source' => 'activecampaign_api_credentials_source',
			'key'    => 'activecampaign_api_key',
			'url'    => 'activecampaign_api_url',
		),
		'getresponse'    => array(
			'source' => 'getresponse_api_key_source',
			'key'    => 'getresponse_custom_api_key',
		),
		'convertkit'     => array(
			'source' => 'convertkit_api_key_source',
			'key'    => 'convertkit_custom_api_key',
		),
		'mailerlite'     => array(
			'source' => 'mailerlite_api_key_source',
			'key'    => 'mailerlite_custom_api_key',
		),
	);

	/**
	 * Hooks the settings fields and the editor request.
	 */
	public static function register() {
		add_action( 'elementor/admin/after_create_settings/elementor', array( __CLASS__, 'register_settings' ), 999 );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_data' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_validation_script' ) );
		Credential_Validator::register();
	}

	/**
	 * Adds the site-wide API keys to Elementor > Settings > Integrations.
	 *
	 * @param \Elementor\Settings $settings Settings page.
	 */
	public static function register_settings( $settings ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$field = function ( $label ) {
			return array(
				'label'      => $label,
				'field_args' => array( 'type' => 'text' ),
			);
		};

		$settings->add_section(
			\Elementor\Settings::TAB_INTEGRATIONS,
			'openbuilder_mailing_services',
			array(
				'callback' => function () {
					echo '<hr><h2>' . esc_html__( 'Email marketing services', 'openbuilder' ) . '</h2>';
					echo '<p>' . esc_html__( 'Site-wide API keys for the form actions. A form uses them when its "API key" setting is "Default". Leave a service empty if you do not use it.', 'openbuilder' ) . '</p>';
				},
				'fields'   => array(
					self::OPTIONS['mailchimp']['key']      => $field( esc_html__( 'Mailchimp API key', 'openbuilder' ) ),
					'ob_mailchimp_validate'                => Credential_Validator::button_field( 'mailchimp' ),
					self::OPTIONS['drip']['key']           => $field( esc_html__( 'Drip API token', 'openbuilder' ) ),
					'ob_drip_validate'                     => Credential_Validator::button_field( 'drip' ),
					self::OPTIONS['activecampaign']['key'] => $field( esc_html__( 'ActiveCampaign API key', 'openbuilder' ) ),
					self::OPTIONS['activecampaign']['url'] => $field( esc_html__( 'ActiveCampaign API URL', 'openbuilder' ) ),
					'ob_activecampaign_validate'           => Credential_Validator::button_field( 'activecampaign' ),
					self::OPTIONS['getresponse']['key']    => $field( esc_html__( 'GetResponse API key', 'openbuilder' ) ),
					'ob_getresponse_validate'              => Credential_Validator::button_field( 'getresponse' ),
					self::OPTIONS['convertkit']['key']     => $field( esc_html__( 'ConvertKit (Kit) API key', 'openbuilder' ) ),
					'ob_convertkit_validate'               => Credential_Validator::button_field( 'convertkit' ),
					self::OPTIONS['mailerlite']['key']     => $field( esc_html__( 'MailerLite API key', 'openbuilder' ) ),
					'ob_mailerlite_validate'               => Credential_Validator::button_field( 'mailerlite' ),
				),
			)
		);
	}

	/**
	 * Loads the "Validate API key" button script on Elementor > Settings.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function enqueue_validation_script( $hook ) {
		// Elementor > Settings (admin.php?page=elementor-settings).
		if ( 'elementor_page_elementor-settings' !== (string) $hook || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_script(
			'openbuilder-mailing-validation',
			\OpenBuilder\Support\Assets::src( 'assets/js/admin/mailing-validation.js' ),
			array(),
			OPENBUILDER_VERSION,
			true
		);
		wp_localize_script(
			'openbuilder-mailing-validation',
			'obMailingValidation',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'checking' => __( 'Checking…', 'openbuilder' ),
					'valid'    => __( 'The service accepted the key.', 'openbuilder' ),
					'invalid'  => __( 'The key could not be verified.', 'openbuilder' ),
				),
			)
		);
	}

	/**
	 * Sends one submission to a service. Throws when the service did not take it.
	 *
	 * @param string                                 $service Service name.
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record  Submission.
	 * @throws \Exception With a short reason an editor can act on.
	 */
	public static function send( $service, $record ) {
		$settings = (array) $record->get( 'form_settings' );

		switch ( $service ) {
			case 'mailchimp':
				self::send_mailchimp( $record, $settings );
				break;
			case 'drip':
				self::send_drip( $record, $settings );
				break;
			case 'activecampaign':
				self::send_activecampaign( $record, $settings );
				break;
			case 'getresponse':
				self::send_getresponse( $record, $settings );
				break;
			case 'convertkit':
				self::send_convertkit( $record, $settings );
				break;
			case 'mailerlite':
				self::send_mailerlite( $record, $settings );
				break;
			case 'mailpoet':
				self::send_mailpoet( $record, $settings );
				break;
			case 'mailpoet3':
				self::send_mailpoet3( $record, $settings );
				break;
			default:
				throw new \Exception( 'Unknown service.' );
		}
	}

	/**
	 * Credentials of a form: its own, or the site-wide ones.
	 *
	 * @param string $service  Service name.
	 * @param array  $settings Form settings (or the values the editor sent).
	 * @return array key and, for ActiveCampaign, url.
	 * @throws \Exception When a value is missing.
	 */
	public static function credentials( $service, array $settings ) {
		$ids    = self::SETTINGS[ $service ];
		$custom = isset( $settings[ $ids['source'] ] ) && 'custom' === $settings[ $ids['source'] ];
		$out    = array();

		foreach ( self::OPTIONS[ $service ] as $part => $option ) {
			$value = $custom
				? ( isset( $settings[ $ids[ $part ] ] ) ? $settings[ $ids[ $part ] ] : '' )
				: get_option( 'elementor_' . $option, '' );
			$value = is_string( $value ) ? trim( $value ) : '';
			if ( '' === $value ) {
				throw new \Exception( 'url' === $part ? 'Invalid API URL.' : 'Invalid API key.' );
			}
			$out[ $part ] = $value;
		}

		return $out;
	}

	/**
	 * Checks a key with the read the editor's lookups start with (Pro's validation does the same): the
	 * lists, campaigns, forms, groups or accounts of the service. Nothing is created or changed, and
	 * the answer must be a well-formed JSON one (an HTML page or an empty body is not a verified key).
	 * Used by the settings page before a key is saved.
	 *
	 * @param string $service Service name.
	 * @param string $key     API key.
	 * @param string $url     Account address, for ActiveCampaign.
	 * @return bool True when the service accepted the key.
	 * @throws \Exception With a fixed short reason (HTTP status at most) that never holds the key.
	 */
	public static function validate_key( $service, $key, $url = '' ) {
		if ( ! isset( self::OPTIONS[ $service ] ) ) {
			throw new \Exception( 'Unknown service.' );
		}
		$key = trim( (string) $key );
		if ( '' === $key ) {
			throw new \Exception( 'Invalid API key.' );
		}

		switch ( $service ) {
			case 'mailchimp':
				$result = self::request( 'GET', self::mailchimp_base( $key ) . 'lists?count=1&fields=lists.id', self::mailchimp_headers( $key ), null, array( 200 ) );
				break;
			case 'drip':
				$result = self::request( 'GET', 'https://api.getdrip.com/v2/accounts', self::drip_headers( $key ), null, array( 200 ) );
				break;
			case 'activecampaign':
				$result = self::request(
					'GET',
					self::activecampaign_url(
						array(
							'key' => $key,
							'url' => trim( (string) $url ),
						),
						'list_list',
						array( 'ids' => 'all' )
					),
					array(),
					null,
					array( 200 )
				);
				// ActiveCampaign answers a bad key with HTTP 200 and result_code 0.
				if ( ! isset( $result['body']['result_code'] ) || 1 !== (int) $result['body']['result_code'] ) {
					throw new \Exception( 'The service refused the key.' );
				}
				return true;
			case 'getresponse':
				$result = self::request( 'GET', 'https://api.getresponse.com/v3/campaigns?perPage=1', self::getresponse_headers( $key ), null, array( 200 ) );
				break;
			case 'convertkit':
				$result = self::request( 'GET', 'https://api.convertkit.com/v3/forms?api_key=' . rawurlencode( $key ), array(), null, array( 200 ) );
				break;
			default: // MailerLite: Classic keys and current-platform tokens.
				if ( self::mailerlite_is_new( $key ) ) {
					$result = self::request( 'GET', 'https://connect.mailerlite.com/api/groups?limit=1', self::mailerlite_headers( $key ), null, array( 200 ) );
				} else {
					$result = self::request( 'GET', 'https://api.mailerlite.com/api/v2/groups', self::mailerlite_headers( $key ), null, array( 200 ) );
				}
		}

		if ( empty( $result['json'] ) ) {
			throw new \Exception( 'The service answered in an unexpected way.' );
		}
		return true;
	}

	/**
	 * Values of the mapped fields, keyed by the service's field ID. Blank values are left out; zero is kept.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record  Submission.
	 * @param string                                 $setting Field map setting.
	 * @return array
	 */
	private static function mapped( $record, $setting ) {
		$out    = array();
		$fields = (array) $record->get( 'fields' );
		foreach ( (array) $record->get_form_settings( $setting ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['remote_id'] ) || empty( $item['local_id'] ) || ! isset( $fields[ $item['local_id'] ]['value'] ) ) {
				continue;
			}
			if ( isset( $fields[ $item['local_id'] ]['type'] ) && 'password' === $fields[ $item['local_id'] ]['type'] ) {
				continue; // A password has no place in a mailing list.
			}
			$value = $fields[ $item['local_id'] ]['value'];
			// Blank is "not filled in"; a zero is a real answer.
			if ( '' === $value || array() === $value ) {
				continue;
			}
			$out[ (string) $item['remote_id'] ] = $value;
		}
		return $out;
	}

	/**
	 * Comma separated text as a clean list.
	 *
	 * @param mixed $text Text.
	 * @return string[]
	 */
	private static function csv( $text ) {
		if ( ! is_string( $text ) || '' === trim( $text ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'trim', explode( ',', $text ) ), 'strlen' ) );
	}

	/**
	 * One HTTP request. Returns the status code and the decoded body.
	 *
	 * @param string       $method  Method.
	 * @param string       $url     Address.
	 * @param array        $headers Headers.
	 * @param string|array $body    Body, or null.
	 * @param int[]        $ok      Status codes that count as success.
	 * @return array code, body.
	 * @throws \Exception On a connection error or any other status.
	 */
	private static function request( $method, $url, array $headers, $body, array $ok ) {
		$args = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => $headers + array( 'User-Agent' => 'OpenBuilder Forms/' . OPENBUILDER_VERSION ),
		);
		if ( null !== $body ) {
			$args['body'] = $body;
		}

		$response = wp_safe_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			// The address can hold the API key, so the transport's own message is not passed on.
			throw new \Exception( 'The service could not be reached.' );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$json = is_array( $data );
		$data = $json ? $data : array();

		if ( ! in_array( $code, $ok, true ) ) {
			$detail = '';
			foreach ( array( 'detail', 'message', 'error', 'result_message' ) as $key ) {
				if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) && '' !== $data[ $key ] ) {
					$detail = $data[ $key ];
					break;
				}
				if ( isset( $data[ $key ]['message'] ) && is_string( $data[ $key ]['message'] ) ) {
					$detail = $data[ $key ]['message'];
					break;
				}
			}
			if ( '' === $detail && isset( $data['errors'][0]['message'] ) && is_string( $data['errors'][0]['message'] ) ) {
				$detail = $data['errors'][0]['message']; // Drip nests the reason in a list of errors.
			}
			throw new \Exception( trim( 'HTTP ' . $code . ' ' . sanitize_text_field( $detail ) ), $code ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception text, not output: built from an int and sanitize_text_field(); the caller sends it as JSON.
		}

		return array(
			'code' => $code,
			'body' => $data,
			'json' => $json,
		);
	}

	/* ---------------------------------------------------------------------- Mailchimp */

	/**
	 * API address of a Mailchimp key (the data centre is its last part).
	 *
	 * @param string $key API key.
	 * @return string
	 * @throws \Exception When the key has no valid data centre.
	 */
	private static function mailchimp_base( $key ) {
		$datacenter = substr( (string) strrchr( $key, '-' ), 1 );
		if ( ! preg_match( '/^[a-z]+\d+$/', $datacenter ) ) {
			throw new \Exception( 'Invalid API key.' );
		}
		return 'https://' . $datacenter . '.api.mailchimp.com/3.0/';
	}

	/**
	 * Mailchimp request headers.
	 *
	 * @param string $key API key.
	 * @return array
	 */
	private static function mailchimp_headers( $key ) {
		return array(
			'Authorization' => 'Basic ' . base64_encode( 'user:' . $key ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- HTTP basic authentication.
			'Content-Type'  => 'application/json; charset=utf-8',
		);
	}

	/**
	 * Adds or updates a Mailchimp audience member, with groups, tags and double opt-in.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_mailchimp( $record, array $settings ) {
		$credentials = self::credentials( 'mailchimp', $settings );
		self::mailchimp_subscribe(
			$credentials['key'],
			isset( $settings['mailchimp_list'] ) ? (string) $settings['mailchimp_list'] : '',
			self::mapped( $record, 'mailchimp_fields_map' ),
			isset( $settings['mailchimp_groups'] ) ? (array) $settings['mailchimp_groups'] : array(),
			self::csv( isset( $settings['mailchimp_tags'] ) ? $settings['mailchimp_tags'] : '' ),
			isset( $settings['mailchimp_double_opt_in'] ) && 'yes' === $settings['mailchimp_double_opt_in']
		);
	}

	/**
	 * The Mailchimp call itself, shared with the atomic form.
	 *
	 * @param string   $key    API key.
	 * @param string   $list   Audience ID.
	 * @param array    $fields Values by merge tag, with the address under "email".
	 * @param string[] $groups Interest IDs.
	 * @param string[] $tags   Tag names.
	 * @param bool     $double Whether new members confirm by email first.
	 * @throws \Exception On failure.
	 */
	public static function mailchimp_subscribe( $key, $list, array $fields, array $groups, array $tags, $double ) {
		$base = self::mailchimp_base( $key );
		if ( empty( $fields['email'] ) || ! is_string( $fields['email'] ) || ! preg_match( '/^[A-Za-z0-9]+$/', $list ) ) {
			throw new \Exception( 'Integration requires an email field and a selected audience.' );
		}

		$email = $fields['email'];
		unset( $fields['email'] );

		$headers = self::mailchimp_headers( $key );
		$member  = $base . 'lists/' . $list . '/members/' . md5( strtolower( $email ) );
		$body    = array(
			'email_address' => $email,
			'status_if_new' => $double ? 'pending' : 'subscribed',
		);
		if ( $fields ) {
			$body['merge_fields'] = $fields;
		}
		foreach ( $groups as $group ) {
			if ( is_string( $group ) && '' !== $group ) {
				$body['interests'][ $group ] = true;
			}
		}
		if ( $tags ) {
			$body['tags'] = $tags;
		}

		if ( $double ) {
			// Someone who unsubscribed earlier has to confirm again; a current subscriber is left alone.
			// If the lookup itself fails, the request below still goes out without a "status": a new member
			// is created as pending and an existing one keeps their status (a bad key fails there too).
			try {
				$existing = self::request( 'GET', $member, $headers, null, array( 200, 404 ) );
				if ( 200 === $existing['code'] && isset( $existing['body']['status'] ) && 'subscribed' !== $existing['body']['status'] ) {
					$body['status'] = 'pending';
				}
			} catch ( \Exception $e ) {
				unset( $e );
			}
		} else {
			$body['status'] = 'subscribed';
		}

		$saved = self::request( 'PUT', $member, $headers, wp_json_encode( $body ), array( 200 ) );

		if ( $tags ) {
			// Tags in the member request only apply to new members, so existing ones get theirs here.
			$current = array();
			foreach ( isset( $saved['body']['tags'] ) ? (array) $saved['body']['tags'] : array() as $tag ) {
				if ( isset( $tag['name'] ) ) {
					$current[] = $tag['name'];
				}
			}
			if ( array_diff( $tags, $current ) ) {
				$set = array();
				foreach ( array_unique( array_merge( $current, $tags ) ) as $name ) {
					$set[] = array(
						'name'   => $name,
						'status' => 'active',
					);
				}
				self::request( 'POST', $member . '/tags', $headers, wp_json_encode( array( 'tags' => $set ) ), array( 204 ) );
			}
		}
	}

	/* ---------------------------------------------------------------------- Drip */

	/**
	 * Drip request headers.
	 *
	 * @param string $token API token.
	 * @return array
	 */
	private static function drip_headers( $token ) {
		return array(
			'Authorization' => 'Basic ' . base64_encode( $token . ':' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- HTTP basic authentication.
			'Content-Type'  => 'application/vnd.api+json',
		);
	}

	/**
	 * Creates or updates a Drip subscriber.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_drip( $record, array $settings ) {
		$map = self::mapped( $record, 'drip_fields_map' );
		if ( empty( $map['email'] ) ) {
			throw new \Exception( 'Integration requires an email field.' );
		}
		$credentials = self::credentials( 'drip', $settings );
		$account     = isset( $settings['drip_account'] ) ? (string) $settings['drip_account'] : '';
		if ( ! preg_match( '/^\d+$/', $account ) ) {
			throw new \Exception( 'Integration requires a selected account.' );
		}

		$subscriber = array(
			'email'      => $map['email'],
			'ip_address' => Module::client_ip(),
		);
		if ( ! empty( $settings['tags'] ) && is_string( $settings['tags'] ) ) {
			$subscriber['tags'] = self::csv( $record->replace_setting_shortcodes( $settings['tags'] ) );
		}
		if ( isset( $settings['drip_custom_fields'] ) && 'yes' === $settings['drip_custom_fields'] ) {
			$email_field = '';
			foreach ( (array) $record->get_form_settings( 'drip_fields_map' ) as $item ) {
				if ( is_array( $item ) && isset( $item['remote_id'], $item['local_id'] ) && 'email' === $item['remote_id'] ) {
					$email_field = $item['local_id'];
				}
			}
			$custom = array();
			foreach ( (array) $record->get( 'fields' ) as $id => $field ) {
				if ( $id !== $email_field && isset( $field['value'] ) && '' !== $field['value'] && ( ! isset( $field['type'] ) || 'password' !== $field['type'] ) ) {
					$custom[ $id ] = $field['value'];
				}
			}
			if ( $custom ) {
				$subscriber['custom_fields'] = $custom;
			}
		}

		self::request(
			'POST',
			'https://api.getdrip.com/v2/' . $account . '/subscribers',
			self::drip_headers( $credentials['key'] ),
			wp_json_encode( array( 'subscribers' => array( $subscriber ) ) ),
			array( 200, 201 )
		);
	}

	/* ---------------------------------------------------------------------- ActiveCampaign */

	/**
	 * Address of an ActiveCampaign API action.
	 *
	 * @param array  $credentials key and url.
	 * @param string $action      API action.
	 * @param array  $query       More query arguments.
	 * @return string
	 * @throws \Exception When the account address is not a web address.
	 */
	private static function activecampaign_url( array $credentials, $action, array $query = array() ) {
		$base = esc_url_raw( $credentials['url'], array( 'https', 'http' ) );
		if ( '' === $base ) {
			throw new \Exception( 'Invalid API URL.' );
		}
		return add_query_arg(
			array_map(
				'rawurlencode',
				array(
					'api_action' => $action,
					'api_output' => 'json',
					'api_key'    => $credentials['key'],
				) + $query
			),
			trailingslashit( $base ) . 'admin/api.php'
		);
	}

	/**
	 * Adds or updates an ActiveCampaign contact and puts it on the list.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_activecampaign( $record, array $settings ) {
		$contact = self::mapped( $record, 'activecampaign_fields_map' );
		$list    = isset( $settings['activecampaign_list'] ) ? (string) $settings['activecampaign_list'] : '';
		if ( empty( $contact['email'] ) || ! preg_match( '/^\d+$/', $list ) ) {
			throw new \Exception( 'Integration requires an email field and a selected list.' );
		}
		$credentials = self::credentials( 'activecampaign', $settings );

		$contact['ip4']                = Module::client_ip();
		$contact[ 'p[' . $list . ']' ] = $list;
		if ( ! empty( $settings['activecampaign_tags'] ) && is_string( $settings['activecampaign_tags'] ) ) {
			$contact['tags'] = $settings['activecampaign_tags'];
		}
		if ( ! empty( $settings['form_id'] ) && is_scalar( $settings['form_id'] ) ) {
			$contact['form'] = (string) $settings['form_id'];
		}

		$result = self::request( 'POST', self::activecampaign_url( $credentials, 'contact_sync' ), array(), $contact, array( 200 ) );
		if ( isset( $result['body']['result_code'] ) && ! (int) $result['body']['result_code'] ) {
			$reason = isset( $result['body']['result_message'] ) && is_string( $result['body']['result_message'] ) ? $result['body']['result_message'] : '';
			throw new \Exception( trim( 'The service refused the contact. ' . sanitize_text_field( $reason ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception text, not output: sanitized with sanitize_text_field(); the caller sends it as JSON.
		}
	}

	/* ---------------------------------------------------------------------- GetResponse */

	/**
	 * GetResponse request headers.
	 *
	 * @param string $key API key.
	 * @return array
	 */
	private static function getresponse_headers( $key ) {
		return array(
			'X-Auth-Token' => 'api-key ' . $key,
			'Content-Type' => 'application/json',
		);
	}

	/**
	 * Adds a GetResponse contact. A contact that is already on the list counts as done.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_getresponse( $record, array $settings ) {
		$map  = self::mapped( $record, 'getresponse_fields_map' );
		$list = isset( $settings['getresponse_list'] ) ? (string) $settings['getresponse_list'] : '';
		if ( empty( $map['email'] ) ) {
			throw new \Exception( 'Integration requires an email field.' );
		}
		if ( '' === $list ) {
			throw new \Exception( 'Integration requires a selected list.' );
		}
		$credentials = self::credentials( 'getresponse', $settings );

		$contact = array(
			'email'             => $map['email'],
			'customFieldValues' => array(),
		);
		if ( ! empty( $map['name'] ) ) {
			$contact['name'] = $map['name'];
		}
		foreach ( $map as $id => $value ) {
			if ( 'email' === $id || 'name' === $id ) {
				continue;
			}
			$contact['customFieldValues'][] = array(
				'customFieldId' => $id,
				'value'         => array_values( (array) $value ),
			);
		}
		if ( isset( $settings['getresponse_dayofcycle'] ) && '' !== $settings['getresponse_dayofcycle'] ) {
			$contact['dayOfCycle'] = (int) $settings['getresponse_dayofcycle'];
		}
		$contact['ipAddress'] = Module::client_ip();
		$contact['campaign']  = array( 'campaignId' => $list );

		self::request( 'POST', 'https://api.getresponse.com/v3/contacts', self::getresponse_headers( $credentials['key'] ), wp_json_encode( $contact ), array( 200, 202, 409 ) );
	}

	/* ---------------------------------------------------------------------- ConvertKit (Kit) */

	/**
	 * Subscribes an address to a ConvertKit form.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_convertkit( $record, array $settings ) {
		$map  = self::mapped( $record, 'convertkit_fields_map' );
		$form = isset( $settings['convertkit_form'] ) ? (string) $settings['convertkit_form'] : '';
		if ( empty( $map['email'] ) ) {
			throw new \Exception( 'Integration requires an email field.' );
		}
		if ( ! preg_match( '/^\d+$/', $form ) ) {
			throw new \Exception( 'Integration requires a selected form.' );
		}
		$credentials = self::credentials( 'convertkit', $settings );

		$subscriber = array(
			'api_key' => $credentials['key'],
			'email'   => $map['email'],
		);
		if ( ! empty( $map['first_name'] ) ) {
			$subscriber['first_name'] = $map['first_name'];
		}
		if ( ! empty( $settings['convertkit_tags'] ) ) {
			$subscriber['tags'] = array_values( array_filter( (array) $settings['convertkit_tags'], 'is_scalar' ) );
		}

		self::request(
			'POST',
			'https://api.convertkit.com/v3/forms/' . $form . '/subscribe',
			array( 'Content-Type' => 'application/json; charset=utf-8' ),
			wp_json_encode( $subscriber ),
			array( 200, 201 )
		);
	}

	/* ---------------------------------------------------------------------- MailerLite */

	/**
	 * Whether a MailerLite key belongs to the current platform (a long token) and not to MailerLite Classic.
	 *
	 * @param string $key API key.
	 * @return bool
	 */
	private static function mailerlite_is_new( $key ) {
		return strlen( $key ) > 100 && 2 === substr_count( $key, '.' );
	}

	/**
	 * MailerLite request headers.
	 *
	 * @param string $key API key.
	 * @return array
	 */
	private static function mailerlite_headers( $key ) {
		if ( self::mailerlite_is_new( $key ) ) {
			return array(
				'Authorization' => 'Bearer ' . $key,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			);
		}
		return array(
			'X-MailerLite-ApiKey' => $key,
			'Content-Type'        => 'application/json',
		);
	}

	/**
	 * Adds a subscriber to a MailerLite group, on MailerLite Classic or the current platform.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_mailerlite( $record, array $settings ) {
		$map   = self::mapped( $record, 'mailerlite_fields_map' );
		$group = isset( $settings['mailerlite_group'] ) ? (string) $settings['mailerlite_group'] : '';
		if ( empty( $map['email'] ) ) {
			throw new \Exception( 'Integration requires an email field.' );
		}
		if ( ! preg_match( '/^\d+$/', $group ) ) {
			throw new \Exception( 'Integration requires a selected group.' );
		}
		$credentials = self::credentials( 'mailerlite', $settings );
		$resubscribe = isset( $settings['allow_resubscribe'] ) && 'yes' === $settings['allow_resubscribe'];

		$email = $map['email'];
		$name  = isset( $map['name'] ) ? $map['name'] : '';
		unset( $map['email'], $map['name'] );

		if ( self::mailerlite_is_new( $credentials['key'] ) ) {
			$subscriber = array(
				'email'  => $email,
				'groups' => array( $group ),
			);
			$fields     = $map + ( '' !== $name ? array( 'name' => $name ) : array() );
			if ( $fields ) {
				$subscriber['fields'] = $fields;
			}
			if ( $resubscribe ) {
				$subscriber['status'] = 'active';
			}
			self::request( 'POST', 'https://connect.mailerlite.com/api/subscribers', self::mailerlite_headers( $credentials['key'] ), wp_json_encode( $subscriber ), array( 200, 201 ) );
			return;
		}

		$subscriber = array(
			'email' => $email,
			'name'  => $name,
		);
		if ( $map ) {
			$subscriber['fields'] = $map;
		}
		if ( $resubscribe ) {
			$subscriber['resubscribe'] = true;
		}
		self::request( 'POST', 'https://api.mailerlite.com/api/v2/groups/' . $group . '/subscribers', self::mailerlite_headers( $credentials['key'] ), wp_json_encode( $subscriber ), array( 200, 201 ) );
	}

	/* ---------------------------------------------------------------------- MailPoet */

	/**
	 * The e-mail address of a mapped MailPoet subscriber, or a reason an editor can act on.
	 *
	 * @param array $map Mapped values.
	 * @return string
	 * @throws \Exception When the address is missing or not valid.
	 */
	private static function mailpoet_email( array $map ) {
		if ( empty( $map['email'] ) || ! is_string( $map['email'] ) ) {
			throw new \Exception( 'Integration requires an email field.' );
		}
		$email = trim( $map['email'] );
		if ( ! is_email( $email ) ) {
			throw new \Exception( 'The email address is not valid.' );
		}
		return $email;
	}

	/**
	 * Adds a subscriber through MailPoet 2 on the same site (Pro's Mailpoet action: one
	 * `addSubscriber()` call of the user helper with the mapped fields and the chosen lists).
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_mailpoet( $record, array $settings ) {
		if ( ! class_exists( '\WYSIJA' ) ) {
			throw new \Exception( 'MailPoet is not active.' );
		}
		$map          = self::mapped( $record, 'mailpoet_fields_map' );
		$map['email'] = self::mailpoet_email( $map );
		$subscriber   = array(
			'user'      => $map,
			'user_list' => array( 'list_ids' => isset( $settings['mailpoet_lists'] ) ? (array) $settings['mailpoet_lists'] : array() ),
		);
		\WYSIJA::get( 'user', 'helper' )->addSubscriber( $subscriber );
	}

	/**
	 * Whether MailPoet 3 refused a subscriber because the address is already in its list. Pro compares the
	 * message MailPoet translates in its own text domain; the English text is accepted too.
	 *
	 * @param \Exception $exception Thrown by `addSubscriber()`.
	 * @return bool
	 */
	private static function mailpoet3_is_duplicate( \Exception $exception ) {
		$message = $exception->getMessage();
		return 'This subscriber already exists.' === $message
			|| __( 'This subscriber already exists.', 'mailpoet' ) === $message; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- MailPoet's own message.
	}

	/**
	 * Adds a subscriber through MailPoet 3 on the same site, or puts an existing one on the lists. Same
	 * order as Pro's Mailpoet3 action: add first and, when MailPoet says the subscriber exists, subscribe
	 * that one to the lists (no look-up first, so two submissions at once cannot both pass a check). Any
	 * other MailPoet exception is passed on; the form shows editors its text and visitors only the
	 * form's generic error message.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Submission.
	 * @param array                                  $settings Form settings.
	 * @throws \Exception On failure.
	 */
	private static function send_mailpoet3( $record, array $settings ) {
		if ( ! class_exists( '\MailPoet\API\API' ) ) {
			throw new \Exception( 'MailPoet is not active.' );
		}
		$map          = self::mapped( $record, 'mailpoet3_fields_map' );
		$map['email'] = self::mailpoet_email( $map );
		$lists        = isset( $settings['mailpoet3_lists'] ) ? array_values( array_filter( array_map( 'absint', (array) $settings['mailpoet3_lists'] ) ) ) : array();
		$api          = \MailPoet\API\API::MP( 'v1' );

		try {
			$api->addSubscriber( $map, $lists );
		} catch ( \Exception $exception ) {
			if ( ! self::mailpoet3_is_duplicate( $exception ) ) {
				throw $exception;
			}
			// MailPoet refuses an empty list for an existing subscriber; with no list chosen there is nothing to add.
			if ( $lists ) {
				$api->subscribeToLists( $map['email'], $lists );
			}
		}
	}

	/* ---------------------------------------------------------------------- Editor */

	/**
	 * Field type the editor shows for a service's own type, by Pro's tables (the Mailchimp, ActiveCampaign,
	 * GetResponse and MailerLite handlers' normalize_type()). A type Pro has no entry for is plain text
	 * (Pro would stop with an undefined index there).
	 *
	 * @param mixed $type Type the service reported.
	 * @return string
	 */
	public static function normalize_type( $type ) {
		static $types = array(
			'text'          => 'text',
			'number'        => 'number',
			'address'       => 'text',
			'phone'         => 'text',
			'date'          => 'text',
			'url'           => 'url',
			'imageurl'      => 'url',
			'radio'         => 'radio',
			'dropdown'      => 'select',
			'single_select' => 'select',
			'textarea'      => 'text',
			'birthday'      => 'text',
			'zip'           => 'text',
			'country'       => 'text',
			'gender'        => 'text',
			'email'         => 'email',
			'boolean'       => 'text',
		);

		$type = is_string( $type ) ? strtolower( $type ) : '';
		return isset( $types[ $type ] ) ? $types[ $type ] : 'text';
	}

	/**
	 * ActiveCampaign answers a bad key, a wrong account or a refused call with HTTP 200 and result_code 0
	 * (an account with nothing to list answers the same way, with a "nothing returned" message). Anything
	 * else that is not a well-formed result_code 1 answer is refused too.
	 *
	 * @param array $result      Answer of request().
	 * @param bool  $allow_empty Whether "nothing returned" is a valid, empty answer.
	 * @throws \Exception With a fixed reason that never holds the key.
	 */
	private static function activecampaign_check( array $result, $allow_empty ) {
		if ( empty( $result['json'] ) ) {
			throw new \Exception( 'The service answered in an unexpected way.' );
		}
		$body = $result['body'];
		if ( isset( $body['result_code'] ) && 1 === (int) $body['result_code'] ) {
			return;
		}
		$message = isset( $body['result_message'] ) && is_string( $body['result_message'] ) ? $body['result_message'] : '';
		if ( $allow_empty && isset( $body['result_code'] ) && 0 === (int) $body['result_code'] && preg_match( '/nothing is returned|no result/i', $message ) ) {
			return;
		}
		throw new \Exception( 'The service refused the key.' );
	}

	/**
	 * Lists (and, where the service has them, fields, groups and tags) for the form editor.
	 *
	 * @param string $service  Service name.
	 * @param array  $settings Values of the credential settings, and the chosen list under "list".
	 * @return array lists, fields, groups, tags.
	 * @throws \Exception On failure.
	 */
	public static function editor_data( $service, array $settings ) {
		$email = array(
			'remote_id'       => 'email',
			'remote_label'    => __( 'Email', 'openbuilder' ),
			'remote_type'     => 'email',
			'remote_required' => true,
		);
		$text  = function ( $id, $label ) {
			return array(
				'remote_id'       => (string) $id,
				'remote_label'    => (string) $label,
				'remote_type'     => 'text',
				'remote_required' => false,
			);
		};
		$out   = array(
			'lists'  => array(),
			'fields' => array( $email ),
			'groups' => array(),
			'tags'   => array(),
		);

		if ( 'mailpoet3' === $service ) {
			if ( ! class_exists( '\MailPoet\API\API' ) ) {
				throw new \Exception( 'MailPoet is not active.' );
			}
			$api = \MailPoet\API\API::MP( 'v1' );
			foreach ( (array) $api->getLists() as $list ) {
				$out['lists'][ (string) $list['id'] ] = $list['name'];
			}
			// Pro's order: first name, last name, e-mail, then the custom fields the plugin reports.
			$out['fields'] = array( $text( 'first_name', __( 'First name', 'openbuilder' ) ), $text( 'last_name', __( 'Last name', 'openbuilder' ) ), $email );
			foreach ( (array) $api->getSubscriberFields() as $field ) {
				if ( ! is_array( $field ) || ! isset( $field['id'], $field['name'] ) || in_array( $field['id'], array( 'first_name', 'last_name', 'email' ), true ) ) {
					continue;
				}
				$out['fields'][] = $text( $field['id'], $field['name'] );
			}
			return $out;
		}

		if ( 'mailpoet' === $service ) {
			if ( ! class_exists( '\WYSIJA' ) ) {
				throw new \Exception( 'MailPoet is not active.' );
			}
			foreach ( (array) \WYSIJA::get( 'list', 'model' )->get( array( 'name', 'list_id' ), array( 'is_enabled' => 1 ) ) as $list ) {
				$out['lists'][ (string) $list['list_id'] ] = $list['name'];
			}
			$out['fields'] = array( $text( 'firstname', __( 'First name', 'openbuilder' ) ), $text( 'lastname', __( 'Last name', 'openbuilder' ) ), $email );
			return $out;
		}

		if ( ! isset( self::OPTIONS[ $service ] ) ) {
			throw new \Exception( 'Unknown service.' );
		}
		$credentials = self::credentials( $service, $settings );
		$key         = $credentials['key'];
		$list        = isset( $settings['list'] ) && is_string( $settings['list'] ) ? $settings['list'] : '';

		switch ( $service ) {
			case 'mailchimp':
				$base    = self::mailchimp_base( $key );
				$headers = self::mailchimp_headers( $key );
				$result  = self::request( 'GET', $base . 'lists?count=999&fields=lists.id,lists.name', $headers, null, array( 200 ) );
				foreach ( isset( $result['body']['lists'] ) ? (array) $result['body']['lists'] : array() as $item ) {
					$out['lists'][ (string) $item['id'] ] = $item['name'];
				}
				if ( preg_match( '/^[A-Za-z0-9]+$/', $list ) ) {
					$result = self::request( 'GET', $base . 'lists/' . $list . '/merge-fields?count=999', $headers, null, array( 200 ) );
					foreach ( isset( $result['body']['merge_fields'] ) ? (array) $result['body']['merge_fields'] : array() as $field ) {
						$row                    = $text( $field['tag'], $field['name'] );
						$row['remote_type']     = self::normalize_type( isset( $field['type'] ) ? $field['type'] : '' );
						$row['remote_required'] = ! empty( $field['required'] );
						$out['fields'][]        = $row;
					}
					$result = self::request( 'GET', $base . 'lists/' . $list . '/interest-categories?count=999', $headers, null, array( 200 ) );
					foreach ( isset( $result['body']['categories'] ) ? (array) $result['body']['categories'] : array() as $category ) {
						$interests = self::request( 'GET', $base . 'lists/' . $list . '/interest-categories/' . rawurlencode( $category['id'] ) . '/interests?count=999', $headers, null, array( 200 ) );
						foreach ( isset( $interests['body']['interests'] ) ? (array) $interests['body']['interests'] : array() as $interest ) {
							$out['groups'][ (string) $interest['id'] ] = $category['title'] . ' - ' . $interest['name'];
						}
					}
				}
				break;

			case 'drip':
				$result = self::request( 'GET', 'https://api.getdrip.com/v2/accounts', self::drip_headers( $key ), null, array( 200 ) );
				foreach ( isset( $result['body']['accounts'] ) ? (array) $result['body']['accounts'] : array() as $account ) {
					$out['lists'][ (string) $account['id'] ] = $account['name'];
				}
				break;

			case 'activecampaign':
				$result = self::request( 'GET', self::activecampaign_url( $credentials, 'list_list', array( 'ids' => 'all' ) ), array(), null, array( 200 ) );
				self::activecampaign_check( $result, true );
				foreach ( $result['body'] as $item ) {
					if ( is_array( $item ) && isset( $item['id'], $item['name'] ) ) {
						$out['lists'][ (string) $item['id'] ] = $item['name'];
					}
				}
				$out['fields'] = array( $email, $text( 'first_name', __( 'First name', 'openbuilder' ) ), $text( 'last_name', __( 'Last name', 'openbuilder' ) ), $text( 'phone', __( 'Phone', 'openbuilder' ) ), $text( 'orgname', __( 'Organization', 'openbuilder' ) ) );
				$result        = self::request( 'GET', self::activecampaign_url( $credentials, 'list_field_view', array( 'ids' => 'all' ) ), array(), null, array( 200 ) );
				self::activecampaign_check( $result, true );
				foreach ( $result['body'] as $field ) {
					if ( is_array( $field ) && isset( $field['id'], $field['title'] ) ) {
						$row                    = $text( 'field[' . $field['id'] . ',0]', $field['title'] );
						$row['remote_type']     = self::normalize_type( isset( $field['type'] ) ? $field['type'] : '' );
						$row['remote_required'] = ! empty( $field['isrequired'] );
						$out['fields'][]        = $row;
					}
				}
				break;

			case 'getresponse':
				$headers = self::getresponse_headers( $key );
				$result  = self::request( 'GET', 'https://api.getresponse.com/v3/campaigns?perPage=1000', $headers, null, array( 200 ) );
				foreach ( $result['body'] as $item ) {
					if ( is_array( $item ) && isset( $item['campaignId'], $item['name'] ) ) {
						$out['lists'][ (string) $item['campaignId'] ] = $item['name'];
					}
				}
				$out['fields'][] = $text( 'name', __( 'Name', 'openbuilder' ) );
				$result          = self::request( 'GET', 'https://api.getresponse.com/v3/custom-fields?perPage=1000', $headers, null, array( 200 ) );
				foreach ( $result['body'] as $field ) {
					if ( is_array( $field ) && isset( $field['customFieldId'], $field['name'] ) ) {
						$row                = $text( $field['customFieldId'], $field['name'] );
						$row['remote_type'] = self::normalize_type( isset( $field['type'] ) ? $field['type'] : '' );
						$out['fields'][]    = $row;
					}
				}
				break;

			case 'convertkit':
				$query  = '?api_key=' . rawurlencode( $key );
				$result = self::request( 'GET', 'https://api.convertkit.com/v3/forms' . $query, array(), null, array( 200 ) );
				foreach ( isset( $result['body']['forms'] ) ? (array) $result['body']['forms'] : array() as $item ) {
					$out['lists'][ (string) $item['id'] ] = $item['name'];
				}
				$result = self::request( 'GET', 'https://api.convertkit.com/v3/tags' . $query, array(), null, array( 200 ) );
				foreach ( isset( $result['body']['tags'] ) ? (array) $result['body']['tags'] : array() as $item ) {
					$out['tags'][ (string) $item['id'] ] = $item['name'];
				}
				$out['fields'][] = $text( 'first_name', __( 'First name', 'openbuilder' ) );
				break;

			case 'mailerlite':
				$headers = self::mailerlite_headers( $key );
				if ( self::mailerlite_is_new( $key ) ) {
					$result = self::request( 'GET', 'https://connect.mailerlite.com/api/groups?limit=1000', $headers, null, array( 200 ) );
					$groups = isset( $result['body']['data'] ) ? (array) $result['body']['data'] : array();
					$result = self::request( 'GET', 'https://connect.mailerlite.com/api/fields?limit=100', $headers, null, array( 200 ) );
					$fields = isset( $result['body']['data'] ) ? (array) $result['body']['data'] : array();
				} else {
					$result = self::request( 'GET', 'https://api.mailerlite.com/api/v2/groups', $headers, null, array( 200 ) );
					$groups = $result['body'];
					$result = self::request( 'GET', 'https://api.mailerlite.com/api/v2/fields', $headers, null, array( 200 ) );
					$fields = $result['body'];
				}
				foreach ( $groups as $item ) {
					if ( is_array( $item ) && isset( $item['id'], $item['name'] ) ) {
						$out['lists'][ (string) $item['id'] ] = $item['name'];
					}
				}
				$out['fields'] = array( $email, $text( 'name', __( 'Name', 'openbuilder' ) ) );
				foreach ( $fields as $field ) {
					if ( ! is_array( $field ) || empty( $field['key'] ) || in_array( $field['key'], array( 'email', 'name' ), true ) ) {
						continue;
					}
					$row                = $text( $field['key'], isset( $field['title'] ) ? $field['title'] : ( isset( $field['name'] ) ? $field['name'] : $field['key'] ) );
					$row['remote_type'] = self::normalize_type( isset( $field['type'] ) ? $field['type'] : '' );
					$out['fields'][]    = $row;
				}
				break;
		}

		return $out;
	}

	/**
	 * The document an editor request is about, when the current user may edit it (Pro's
	 * Utils::_unstable_get_document_for_edit()).
	 *
	 * @param mixed $post_id Post ID the editor sent.
	 * @return \Elementor\Core\Base\Document
	 * @throws \Exception When the document does not exist or may not be edited by this user.
	 */
	public static function document_for_edit( $post_id ) {
		$post_id   = is_scalar( $post_id ) ? absint( $post_id ) : 0;
		$documents = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ? \Elementor\Plugin::$instance->documents : null;
		$document  = $post_id && $documents ? $documents->get( $post_id ) : false;

		if ( ! $document ) {
			throw new \Exception( 'Not found.', 404 );
		}
		if ( ! $document->is_editable_by_current_user() ) {
			throw new \Exception( 'Access denied.', 403 );
		}
		return $document;
	}

	/**
	 * Names of Pro's panel request values, per service: the key-source value, the typed key, the typed
	 * address (ActiveCampaign) and the value that selects what to read.
	 */
	const PANEL = array(
		'mailchimp'      => array(
			'source' => 'use_global_api_key',
			'key'    => 'api_key',
		),
		'drip'           => array(
			'source' => 'api_token',
			'key'    => 'custom_api_token',
		),
		'activecampaign' => array(
			'source' => 'api_cred',
			'key'    => 'api_key',
			'url'    => 'api_url',
		),
		'getresponse'    => array(
			'source' => 'api_key',
			'key'    => 'custom_api_key',
		),
		'convertkit'     => array(
			'source' => 'api_key',
			'key'    => 'custom_api_key',
		),
		'mailerlite'     => array(
			'source' => 'api_key',
			'key'    => 'custom_api_key',
		),
	);

	/**
	 * Answers Pro's "pro_forms_panel_action_data" editor request (PM/forms/module.php:123-141 and the
	 * handle_panel_request() of each action): same request values, same answer shapes, nothing else
	 * in the answer than the lists, groups, tags and fields (never the key).
	 *
	 * @param array $data Request values, with "editor_post_id" and "service".
	 * @return array|null
	 * @throws \Exception On a missing value, an inaccessible document or a service failure.
	 */
	public static function panel_request( array $data ) {
		self::document_for_edit( isset( $data['editor_post_id'] ) ? $data['editor_post_id'] : 0 );

		$service = isset( $data['service'] ) && is_string( $data['service'] ) ? sanitize_key( $data['service'] ) : '';
		if ( '' === $service ) {
			throw new \Exception( 'Service required.' );
		}
		if ( 'mailpoet' === $service || 'mailpoet3' === $service ) {
			return null; // Pro's MailPoet actions have no panel request.
		}
		if ( ! isset( self::PANEL[ $service ] ) ) {
			throw new \Exception( 'Action not found.' );
		}

		$names    = self::PANEL[ $service ];
		$value    = function ( $name ) use ( $data ) {
			return isset( $data[ $name ] ) && is_string( $data[ $name ] ) ? trim( $data[ $name ] ) : '';
		};
		$ids      = self::SETTINGS[ $service ];
		$global   = 'default' === $value( $names['source'] );
		$settings = array( $ids['source'] => $global ? 'default' : 'custom' );
		if ( ! $global ) {
			$settings[ $ids['key'] ] = $value( $names['key'] );
			if ( '' === $settings[ $ids['key'] ] ) {
				throw new \Exception( '`api_key` is required.', 400 );
			}
			if ( isset( $ids['url'] ) ) {
				$settings[ $ids['url'] ] = esc_url_raw( $value( $names['url'] ) );
				if ( '' === $settings[ $ids['url'] ] ) {
					throw new \Exception( '`api_url` is required.', 400 );
				}
			}
		}

		$select = array( '' => __( 'Select...', 'openbuilder' ) );
		$list   = 'mailchimp' === $service ? $value( 'mailchimp_list' ) : '';
		$action = $value( $service . '_action' );

		// Mailchimp's groups and fields belong to one audience.
		if ( 'mailchimp' === $service && 'lists' !== $action && ! preg_match( '/^[A-Za-z0-9]+$/', $list ) ) {
			throw new \Exception( '`mailchimp_list` is required.', 400 );
		}
		$settings['list'] = $list;
		$out              = self::editor_data( $service, $settings );

		switch ( $service ) {
			case 'mailchimp':
				if ( 'lists' === $action ) {
					return array( 'lists' => $select + $out['lists'] );
				}
				if ( 'fields' === $action ) {
					return array( 'fields' => $out['fields'] );
				}
				if ( 'groups' === $action ) {
					return array( 'groups' => $out['groups'] );
				}
				return array(
					'list_details' => array(
						'groups' => $out['groups'],
						'fields' => $out['fields'],
					),
				);
			case 'drip':
				return array( 'accounts' => $select + $out['lists'] );
			case 'activecampaign':
				return array(
					'lists'  => $select + $out['lists'],
					'fields' => $out['fields'],
				);
			case 'getresponse':
				return 'lists' === $action ? array( 'lists' => $select + $out['lists'] ) : array( 'fields' => $out['fields'] );
			case 'convertkit':
				return array(
					'data' => array(
						'forms' => $select + $out['lists'],
						'tags'  => $select + $out['tags'],
					),
				);
			default: // MailerLite.
				return array(
					'groups' => $select + $out['lists'],
					'fields' => $out['fields'],
				);
		}
	}

	/**
	 * Answers the form editor's request for lists and fields.
	 */
	public static function ajax_data() {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		if ( isset( $_POST['post_id'] ) && '' !== $_POST['post_id'] ) {
			// The editor names its document: the user must be able to edit that very document.
			try {
				self::document_for_edit( sanitize_text_field( wp_unslash( $_POST['post_id'] ) ) );
			} catch ( \Exception $e ) {
				wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'openbuilder' ) ), 403 );
			}
		} elseif ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'openbuilder' ) ), 403 );
		}

		$service  = isset( $_POST['service'] ) ? sanitize_key( wp_unslash( $_POST['service'] ) ) : '';
		$settings = array( 'list' => isset( $_POST['list'] ) ? sanitize_text_field( wp_unslash( $_POST['list'] ) ) : '' );
		if ( isset( self::SETTINGS[ $service ] ) ) {
			$ids                        = self::SETTINGS[ $service ];
			$settings[ $ids['source'] ] = isset( $_POST['source'] ) && 'custom' === $_POST['source'] ? 'custom' : 'default';
			$settings[ $ids['key'] ]    = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
			if ( isset( $ids['url'] ) ) {
				$settings[ $ids['url'] ] = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
			}
		}
		// phpcs:enable

		try {
			wp_send_json_success( self::editor_data( $service, $settings ) );
		} catch ( \Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
	}
}
