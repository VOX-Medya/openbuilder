<?php
/**
 * One submission while it is handled.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Submitted values matched to the saved form fields.
 */
class Form_Record {

	/**
	 * Stands for a password wherever people read a submission. The length says
	 * nothing about the real one.
	 */
	const MASK = '********';

	/**
	 * Posted values by field ID, sanitized.
	 *
	 * @var array
	 */
	protected $sent_data;

	/**
	 * Fields by ID: id, type, title, value, raw_value, required.
	 *
	 * @var array
	 */
	protected $fields = array();

	/**
	 * Widget type.
	 *
	 * @var string
	 */
	protected $form_type;

	/**
	 * Form settings (with display values).
	 *
	 * @var array
	 */
	protected $form_settings;

	/**
	 * Stored files by field ID.
	 *
	 * @var array
	 */
	protected $files = array();

	/**
	 * Request metadata (date, page URL...).
	 *
	 * @var array
	 */
	protected $meta = array();

	/**
	 * Constructor.
	 *
	 * @param array $sent_data Posted `form_fields`.
	 * @param array $form      Form element data with display settings.
	 */
	public function __construct( $sent_data, $form ) {
		$this->form_type     = isset( $form['widgetType'] ) ? $form['widgetType'] : 'form';
		$this->form_settings = $form['settings'];

		$this->set_fields( is_array( $sent_data ) ? stripslashes_deep( $sent_data ) : array() );
		if ( ! empty( $this->form_settings['form_metadata'] ) ) {
			$this->meta = $this->get_form_meta( $this->form_settings['form_metadata'] );
		}
	}

	/**
	 * Builds the field list from the saved fields. Everything kept on the
	 * record, `raw_value` and `sent_data` included, is sanitized here.
	 *
	 * @param array $sent Posted values, unslashed.
	 */
	private function set_fields( array $sent ) {
		$this->sent_data = map_deep( $sent, 'sanitize_text_field' );

		foreach ( (array) $this->form_settings['form_fields'] as $form_field ) {
			$id    = $form_field['custom_id'];
			$field = array(
				'id'        => $id,
				'type'      => $form_field['field_type'],
				'title'     => $form_field['field_label'],
				'value'     => '',
				'raw_value' => '',
				'required'  => ! empty( $form_field['required'] ),
			);

			if ( 'upload' === $field['type'] ) {
				foreach ( array( 'file_sizes', 'file_types', 'max_files', 'attachment_type' ) as $key ) {
					$field[ $key ] = isset( $form_field[ $key ] ) ? $form_field[ $key ] : '';
				}
			}
			if ( 'number' === $field['type'] ) {
				$field['field_min'] = isset( $form_field['field_min'] ) ? $form_field['field_min'] : '';
				$field['field_max'] = isset( $form_field['field_max'] ) ? $form_field['field_max'] : '';
			}

			if ( isset( $sent[ $id ] ) ) {
				$list           = is_array( $sent[ $id ] );
				$field['value'] = $this->sanitize( $field, $list ? implode( ', ', array_filter( $sent[ $id ], 'is_scalar' ) ) : $sent[ $id ] );

				// A list keeps its items apart; a single value is the cleaned value itself.
				$field['raw_value']     = $list ? $this->sent_data[ $id ] : $field['value'];
				$this->sent_data[ $id ] = $field['raw_value'];
			}

			$this->fields[ $id ] = $field;
		}
	}

	/**
	 * Cleans one line of text. An address is cleaned as an address: the text
	 * rules would drop its percent codes ("a%20b" would become "ab").
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function sanitize_line( $value ) {
		$value = trim( (string) $value );
		return preg_match( '#^https?://[^\s<>"]+$#i', $value ) ? sanitize_url( $value, array( 'http', 'https' ) ) : sanitize_text_field( $value );
	}

	/**
	 * Cleans a value for its field type.
	 *
	 * @param array  $field Field.
	 * @param string $value Value.
	 * @return string
	 */
	private function sanitize( $field, $value ) {
		switch ( $field['type'] ) {
			case 'text':
			case 'hidden':
				return self::sanitize_line( $value );
			case 'password':
			case 'search':
			case 'checkbox':
			case 'radio':
			case 'select':
				return sanitize_text_field( $value );
			case 'url':
				return esc_url_raw( $value );
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'email':
				return sanitize_email( $value );
		}

		$handler = Module::instance()->field( $field['type'] );
		$value   = $handler ? $handler->sanitize_field( $value, $field ) : sanitize_text_field( $value );

		/**
		 * Filters the cleaned value of a custom field type.
		 *
		 * @param string $value Value.
		 * @param array  $field Field.
		 */
		$value = apply_filters( "openbuilder/forms/sanitize/{$field['type']}", $value, $field );

		return \OpenBuilder\Compat\ProHooks::filter( "elementor_pro/forms/sanitize/{$field['type']}", $value, $field );
	}

	/**
	 * Runs required checks and the field validators.
	 *
	 * @param Ajax_Handler $handler Response.
	 * @return bool
	 */
	public function validate( $handler ) {
		$module = Module::instance();

		/**
		 * Skips the whole validation: the field checks, the captcha and spam
		 * checks, and the required-field checks. Only a callback registered on
		 * the server can return true; a request can never turn this on.
		 *
		 * @param bool         $skip    Whether to skip all validation.
		 * @param Form_Record  $record  Record.
		 * @param Ajax_Handler $handler Response.
		 */
		if ( apply_filters( 'openbuilder/forms/validation/skip_all', false, $this, $handler ) ) {
			/**
			 * Field types removed from the record when all validation is skipped:
			 * their values (captcha tokens, honeypot markers) must not reach
			 * the field processors, the emails or the stored submission.
			 *
			 * @param string[] $strip_types Field types.
			 */
			$strip_types = (array) apply_filters(
				'openbuilder/forms/validation/skip_all_strip_types',
				array( 'recaptcha', 'recaptcha_v3', 'honeypot', 'hcaptcha', 'turnstile' )
			);

			foreach ( $this->fields as $id => $field ) {
				if ( in_array( $field['type'], $strip_types, true ) ) {
					unset( $this->fields[ $id ] );
				}
			}

			return true;
		}

		/**
		 * Field types whose validation is skipped. Fields of these types are
		 * also removed from the record, so they reach neither an email nor the
		 * stored submission.
		 *
		 * @param string[] $skip_types Field types.
		 */
		$skip_types = (array) apply_filters( 'openbuilder/forms/validation/skip_types', array() );

		foreach ( $this->fields as $id => $field ) {
			if ( in_array( $field['type'], $skip_types, true ) ) {
				unset( $this->fields[ $id ] );
				continue;
			}

			if ( ! empty( $field['required'] ) && '' === $field['value'] && 'upload' !== $field['type'] ) {
				$handler->add_error( $id, Ajax_Handler::get_default_message( Ajax_Handler::FIELD_REQUIRED, $this->form_settings ) );
			}

			$type_handler = $module->field( $field['type'] );
			if ( $type_handler ) {
				$type_handler->validation( $field, $this, $handler );
			}

			/** Validates one field type. */
			do_action( "openbuilder/forms/validation/{$field['type']}", $field, $this, $handler );
			\OpenBuilder\Compat\ProHooks::fire( "elementor_pro/forms/validation/{$field['type']}", $field, $this, $handler );
		}

		foreach ( $module->fields() as $type_handler ) {
			$type_handler->validate_record( $this, $handler );
		}

		/** Validates the whole record. */
		do_action( 'openbuilder/forms/validation', $this, $handler );

		return empty( $handler->errors );
	}

	/**
	 * Processes fields (uploads).
	 *
	 * @param Ajax_Handler $handler Response.
	 */
	public function process_fields( $handler ) {
		$module = Module::instance();

		foreach ( $this->fields as $field ) {
			$type_handler = $module->field( $field['type'] );
			if ( $type_handler ) {
				$type_handler->process_field( $field, $this, $handler );
			}
			do_action( "openbuilder/forms/process/{$field['type']}", $field, $this, $handler );
			\OpenBuilder\Compat\ProHooks::fire( "elementor_pro/forms/process/{$field['type']}", $field, $this, $handler );
		}

		foreach ( $module->fields() as $type_handler ) {
			$type_handler->process_record( $this, $handler );
		}

		do_action( 'openbuilder/forms/process', $this, $handler );
	}

	/**
	 * Reads a property.
	 *
	 * @param string $property Name.
	 * @return mixed
	 */
	public function get( $property ) {
		return isset( $this->{$property} ) ? $this->{$property} : null;
	}

	/**
	 * Writes a property.
	 *
	 * @param string $property Name.
	 * @param mixed  $value    Value.
	 */
	public function set( $property, $value ) {
		$this->{$property} = $value;
	}

	/**
	 * One form setting.
	 *
	 * @param string $setting Key.
	 * @return mixed
	 */
	public function get_form_settings( $setting ) {
		return isset( $this->form_settings[ $setting ] ) ? $this->form_settings[ $setting ] : null;
	}

	/**
	 * Fields matching arguments (null for all).
	 *
	 * @param array|null $args Filter.
	 * @return array
	 */
	public function get_field( $args ) {
		return wp_list_filter( $this->fields, (array) $args );
	}

	/**
	 * The fields as people may read them: a password is only shown as filled in.
	 * Emails, chat messages and stored submissions use this list. The record
	 * keeps the real value for the checks, webhooks and custom actions.
	 *
	 * @return array
	 */
	public function get_readable_fields() {
		$fields = $this->fields;
		foreach ( $fields as $id => $field ) {
			if ( 'password' === $field['type'] && '' !== $field['value'] ) {
				$fields[ $id ]['value']     = self::MASK;
				$fields[ $id ]['raw_value'] = self::MASK;
			}
		}
		return $fields;
	}

	/**
	 * Removes a field.
	 *
	 * @param string $id Field ID.
	 */
	public function remove_field( $id ) {
		unset( $this->fields[ $id ] );
	}

	/**
	 * Updates an existing field property.
	 *
	 * @param string $id       Field ID.
	 * @param string $property Property.
	 * @param mixed  $value    Value.
	 */
	public function update_field( $id, $property, $value ) {
		if ( isset( $this->fields[ $id ][ $property ] ) ) {
			$this->fields[ $id ][ $property ] = $value;
		}
	}

	/**
	 * Fields (and optionally metadata) as label => value.
	 *
	 * @param bool $with_meta Include metadata.
	 * @param bool $readable  Mask passwords, see get_readable_fields().
	 * @return array
	 */
	public function get_formatted_data( $with_meta = false, $readable = false ) {
		$out    = array();
		$fields = $readable ? $this->get_readable_fields() : $this->fields;
		$fields = $with_meta ? array_merge( $fields, $this->meta ) : $fields;
		foreach ( $fields as $key => $field ) {
			$label         = empty( $field['title'] ) ? esc_html__( 'No Label', 'openbuilder' ) . ' ' . $key : $field['title'];
			$out[ $label ] = $field['value'];
		}
		return $out;
	}

	/**
	 * Request metadata.
	 *
	 * @param string[] $keys date, time, page_url, page_title, user_agent, remote_ip, credit.
	 * @return array
	 */
	public function get_form_meta( $keys = array() ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form.
		$values = array(
			'date'       => array(
				__( 'Date', 'openbuilder' ),
				function () {
						return date_i18n( get_option( 'date_format' ) );
				},
			),
			'time'       => array(
				__( 'Time', 'openbuilder' ),
				function () {
						return date_i18n( get_option( 'time_format' ) );
				},
			),
			'page_url'   => array(
				__( 'Page URL', 'openbuilder' ),
				function () {
						return isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';
				},
			),
			'page_title' => array(
				__( 'Page Title', 'openbuilder' ),
				function () {
						return isset( $_POST['referer_title'] ) ? sanitize_text_field( wp_unslash( $_POST['referer_title'] ) ) : '';
				},
			),
			'user_agent' => array(
				__( 'User Agent', 'openbuilder' ),
				function () {
						return isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
				},
			),
			'remote_ip'  => array( __( 'Remote IP', 'openbuilder' ), array( Module::class, 'client_ip' ) ),
			'credit'     => array(
				__( 'Powered by', 'openbuilder' ),
				function () {
						return 'OpenBuilder';
				},
			),
		);
		// phpcs:enable

		$result = array();
		foreach ( (array) $keys as $key ) {
			if ( isset( $values[ $key ] ) ) {
				$result[ $key ] = array(
					'title' => $values[ $key ][0],
					'value' => call_user_func( $values[ $key ][1] ),
				);
			}
		}
		return $result;
	}

	/**
	 * Replaces `[field id="…"]` shortcodes with submitted values, passwords masked.
	 *
	 * @param string $setting   Text.
	 * @param bool   $urlencode Encode values for URLs.
	 * @return string
	 */
	public function replace_setting_shortcodes( $setting, $urlencode = false ) {
		$fields = $this->get_readable_fields();
		return preg_replace_callback(
			'/(\[field[^]]*id="(\w+)"[^]]*\])/',
			function ( $matches ) use ( $urlencode, $fields ) {
				$value = isset( $fields[ $matches[2] ] ) ? $fields[ $matches[2] ]['value'] : '';
				return $urlencode ? urlencode( $value ) : $value; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- "+" for spaces, like saved redirect URLs expect.
			},
			(string) $setting
		);
	}

	/**
	 * Records a stored file.
	 *
	 * @param string $id    Field ID.
	 * @param int    $index File index.
	 * @param array  $file  path and url.
	 */
	public function add_file( $id, $index, $file ) {
		if ( ! isset( $this->files[ $id ] ) ) {
			$this->files[ $id ] = array(
				'url'  => array(),
				'path' => array(),
			);
		}
		$type = isset( $this->fields[ $id ]['attachment_type'] ) ? $this->fields[ $id ]['attachment_type'] : '';

		$this->files[ $id ]['url'][ $index ]  = Fields\Upload::MODE_ATTACH === $type ? 'attached' : $file['url'];
		$this->files[ $id ]['path'][ $index ] = $file['path'];
	}

	/**
	 * Whether the record has a field type.
	 *
	 * @param string $type Field type.
	 * @return bool
	 */
	public function has_field_type( $type ) {
		foreach ( $this->fields as $field ) {
			if ( $type === $field['type'] ) {
				return true;
			}
		}
		return false;
	}
}
