<?php
/**
 * AJAX endpoint for atomic (v4) forms.
 *
 * Elementor's form script posts `form_fields[]` (id, value, label, type,
 * options), `post_id`, `form_id`, `form_name`, `referrer`, `referer_title`
 * and a `_nonce` for `elementor_pro_atomic_forms_send_form` (Elementor
 * itself prints that nonce in its front end config). The JSON reply keeps
 * the same shape, so cached pages keep working.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Atomic;

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;
use OpenBuilder\Widgets\Forms\Module as Forms_Module;
use OpenBuilder\Widgets\Forms\Submissions\Query;
use OpenBuilder\Widgets\Forms\Submissions\Snapshots;
use OpenBuilder\Widgets\Forms\Upload_Storage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates an atomic form post and runs its actions.
 */
class Submit_Handler {

	const ACTION              = 'elementor_pro_atomic_forms_send_form';
	const COLLECT_SUBMISSIONS = 'collect-submissions';

	/**
	 * File types never accepted.
	 *
	 * @var string[]
	 */
	const BLOCKED_TYPES = array( 'php', 'php2', 'php3', 'php4', 'php5', 'php6', 'php7', 'phps', 'pht', 'phtm', 'phtml', 'phar', 'hphp', 'phpt', 'shtml', 'asp', 'aspx', 'jsp', 'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'csh', 'cmd', 'bat', 'ps1', 'ps2', 'exe', 'com', 'jar', 'lnk', 'tmp', 'htm', 'html', 'js', 'htaccess', 'htpasswd', 'svg', 'svgz', 'swf', 'hta' );

	/**
	 * Field element types (labels, buttons and the score badge excluded).
	 *
	 * @var string[]
	 */
	const FIELD_TYPES = array( 'e-form-input', 'e-form-textarea', 'e-form-checkbox', 'e-form-radio-button', 'e-form-date-picker', 'e-form-time-picker', 'e-form-select', 'e-form-file-upload', 'e-form-hidden', 'e-form-honeypot' );

	/**
	 * Whether this request is an atomic form post.
	 *
	 * @return bool
	 */
	public static function is_form_submitted() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only routes the request; the nonce is checked in send().
		return wp_doing_ajax() && isset( $_POST['action'] ) && self::ACTION === $_POST['action'];
	}

	/**
	 * Hooks the endpoint.
	 */
	public function register() {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'send' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'send' ) );
	}

	/**
	 * Raw posted value, unslashed. Sanitized per use.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	private static function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in send(); sanitized per field.
		return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : null;
	}

	/**
	 * Handles the request and exits with JSON.
	 */
	public function send() {
		$nonce = isset( $_POST['_nonce'] ) && is_string( $_POST['_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_nonce'] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			$this->invalid();
		}

		$post_id = absint( self::posted( 'post_id' ) );
		$form_id = sanitize_text_field( (string) self::posted( 'form_id' ) );
		$fields  = $this->clean_fields( self::posted( 'form_fields' ) );
		if ( ! $post_id || '' === $form_id || empty( $fields ) ) {
			$this->invalid();
		}

		$form = $this->find_form( $post_id, $form_id );
		if ( is_wp_error( $form ) ) {
			$this->error( $form->get_error_message() );
		}

		$elements  = $this->field_elements( isset( $form['elements'] ) ? $form['elements'] : array() );
		$cssid_map = array();
		foreach ( $elements as $element_id => $element ) {
			if ( '' !== $element['cssid'] && ! isset( $cssid_map[ $element['cssid'] ] ) ) {
				$cssid_map[ $element['cssid'] ] = $element_id;
			}
		}

		// Honeypot: any value means a bot. Drop the field otherwise.
		$traps = array();
		foreach ( $elements as $element_id => $element ) {
			if ( 'e-form-honeypot' === $element['type'] ) {
				$traps[ $element_id ] = true;
				if ( '' !== $element['cssid'] ) {
					$traps[ $element['cssid'] ] = true;
				}
			}
		}
		$posted_fields = $fields;
		$kept          = array();
		foreach ( $fields as $field ) {
			if ( isset( $traps[ $field['id'] ] ) ) {
				if ( $field['filled'] ) {
					$this->error();
				}
				continue;
			}
			unset( $field['filled'] );
			$kept[] = $field;
		}
		$fields = $kept;

		$data = $this->field_data( $fields );
		if ( empty( $data ) ) {
			$this->invalid();
		}

		$metadata   = $this->field_metadata( $fields );
		$validation = $this->validation_error( $elements, $cssid_map, $data, $metadata );
		if ( null !== $validation ) {
			$this->error( $validation );
		}

		if ( $this->recaptcha_rejected( $form ) ) {
			$this->error();
		}

		$settings = $this->form_settings( $form, $post_id );

		$upload = $this->handle_uploads( $elements, $posted_fields );
		if ( is_string( $upload ) ) {
			$this->error( $upload );
		}
		// array_replace keeps all-digit element IDs, which array_merge would renumber.
		$data = array_replace( $data, $upload['data'] );

		$posted_name = sanitize_text_field( (string) self::posted( 'form_name' ) );
		$form_name   = '' !== $posted_name ? $posted_name : $form_id;

		/**
		 * Whether an atomic form post is spam.
		 *
		 * @param bool  $is_spam  Whether it is spam.
		 * @param array $fields   Posted fields, sanitized: id, type, label, value and options.
		 * @param array $settings Form settings.
		 * @param int   $post_id  Post ID.
		 * @param array $data     Sanitized values by field ID.
		 */
		if ( apply_filters( 'openbuilder/forms/atomic/spam_check', false, $fields, $settings, $post_id, $data ) ) {
			$this->delete_files( $upload['files'] );
			$this->error( __( 'Your submission was flagged as spam. Please try again or contact the site administrator.', 'openbuilder' ) );
		}

		$actions = isset( $settings['actions-after-submit'] ) && is_array( $settings['actions-after-submit'] ) ? $settings['actions-after-submit'] : array();
		if ( empty( $actions ) ) {
			$this->delete_files( $upload['files'] );
			$this->error( __( 'No actions configured for this form', 'openbuilder' ) );
		}

		$referrer = self::posted( 'referrer' );
		$title    = self::posted( 'referer_title' );

		$results = $this->run_actions(
			$actions,
			$data,
			$settings,
			array(
				'post_id'             => $post_id,
				'form_id'             => $form_id,
				'form_name'           => $form_name,
				'field_metadata'      => $metadata,
				'referer_title'       => is_string( $title ) ? sanitize_text_field( $title ) : '',
				'referrer'            => is_string( $referrer ) ? esc_url_raw( $referrer ) : '',
				'cssid_map'           => $cssid_map,
				'password_fields'     => $this->password_fields( $elements ),
				'field_group_members' => $this->field_group_members( $elements ),
				'files'               => $upload['files'],
				'file_field_settings' => $upload['settings'],
			)
		);

		$this->respond( $results );
	}

	/**
	 * Finds the form element in the post's saved data.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $form_id Element ID.
	 * @return array|\WP_Error
	 */
	private function find_form( $post_id, $form_id ) {
		$document = Ajax_Handler::can_submit_to( $post_id ) ? \Elementor\Plugin::$instance->documents->get( $post_id ) : null;
		if ( ! $document ) {
			return new \WP_Error( 'document_not_found', __( 'Document not found', 'openbuilder' ) );
		}
		$form = Forms_Module::find_element( $document->get_elements_data(), $form_id );
		if ( empty( $form ) ) {
			return new \WP_Error( 'form_not_found', __( 'Form element not found', 'openbuilder' ) );
		}
		return $form;
	}

	/**
	 * Field elements inside the form, by element ID, with resolved settings.
	 *
	 * @param array $elements Child elements.
	 * @param array $found    Accumulator.
	 * @return array
	 */
	private function field_elements( array $elements, array $found = array() ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			$type = isset( $element['widgetType'] ) ? $element['widgetType'] : '';
			if ( 'widget' === ( isset( $element['elType'] ) ? $element['elType'] : '' ) && in_array( $type, self::FIELD_TYPES, true ) && ! empty( $element['id'] ) ) {
				$found[ $element['id'] ] = array(
					'type'     => $type,
					'cssid'    => $this->cssid_of( $element ),
					'settings' => $this->element_settings( $element ),
				);
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$found = $this->field_elements( $element['elements'], $found );
			}
		}
		return $found;
	}

	/**
	 * IDs a password may be posted under. The saved form decides, not the type the browser sends.
	 *
	 * @param array $elements Field elements by element ID.
	 * @return string[]
	 */
	private function password_fields( array $elements ) {
		$ids = array();
		foreach ( $elements as $element_id => $element ) {
			if ( 'e-form-input' === $element['type'] && isset( $element['settings']['type'] ) && 'password' === $element['settings']['type'] ) {
				$ids[] = (string) $element_id;
				if ( '' !== $element['cssid'] ) {
					$ids[] = $element['cssid'];
				}
			}
		}
		return $ids;
	}

	/**
	 * The values as people may read them: a password is only shown as filled in.
	 *
	 * @param array $data    Values by field ID.
	 * @param array $context Context.
	 * @return array
	 */
	private static function readable( array $data, array $context ) {
		foreach ( isset( $context['password_fields'] ) ? $context['password_fields'] : array() as $id ) {
			if ( isset( $data[ $id ] ) && ! self::is_blank( $data[ $id ] ) ) {
				$data[ $id ] = Form_Record::MASK;
			}
		}
		return $data;
	}

	/**
	 * Checkbox and radio fields that share one group (their name, else their ID), by element ID, each
	 * with every member of its group (Pro's field group members: a mapped value is read from any member).
	 *
	 * @param array $elements Field elements by element ID.
	 * @return array
	 */
	private function field_group_members( array $elements ) {
		$groups = array();
		foreach ( $elements as $element_id => $element ) {
			if ( ! in_array( $element['type'], array( 'e-form-checkbox', 'e-form-radio-button' ), true ) ) {
				continue;
			}
			$settings = $element['settings'];
			$name     = isset( $settings['name'] ) && is_string( $settings['name'] ) && '' !== $settings['name'] ? $settings['name'] : $element['cssid'];
			if ( '' === $name ) {
				$name = (string) $element_id;
			}
			$groups[ $name ][] = (string) $element_id;
		}
		$members = array();
		foreach ( $groups as $ids ) {
			foreach ( $ids as $id ) {
				$members[ $id ] = $ids;
			}
		}
		return $members;
	}

	/**
	 * The ID a field posts under.
	 *
	 * @param array $element Element data.
	 * @return string
	 */
	private function cssid_of( array $element ) {
		$instance = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $element );
		if ( $instance && method_exists( $instance, 'get_atomic_setting' ) ) {
			$cssid = $instance->get_atomic_setting( '_cssid' );
			if ( is_string( $cssid ) && '' !== $cssid ) {
				return $cssid;
			}
		}
		$settings = self::plain( isset( $element['settings'] ) ? $element['settings'] : array() );
		return isset( $settings['_cssid'] ) && is_string( $settings['_cssid'] ) ? sanitize_text_field( $settings['_cssid'] ) : '';
	}

	/**
	 * Saved settings with defaults, as plain values.
	 *
	 * @param array $element Element data.
	 * @return array
	 */
	private function element_settings( array $element ) {
		$raw      = self::plain( isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array() );
		$instance = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $element );
		if ( $instance && method_exists( $instance, 'get_atomic_settings' ) ) {
			return array_merge( self::plain( $instance->get_atomic_settings() ), $raw );
		}
		return $raw;
	}

	/**
	 * The form's settings, dynamic tags resolved.
	 *
	 * @param array $form    Form element.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	private function form_settings( array $form, $post_id ) {
		$settings = isset( $form['settings'] ) && is_array( $form['settings'] ) ? $form['settings'] : array();
		$settings = $this->resolve_dynamic( $settings, $post_id );
		$resolved = self::plain( $settings );

		$instance = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $form );
		if ( $instance && method_exists( $instance, 'get_atomic_settings' ) ) {
			$resolved = array_merge( self::plain( $instance->get_atomic_settings() ), $resolved );
		}
		if ( ! isset( $resolved['actions-after-submit'] ) && isset( $resolved['email'] ) ) {
			$resolved['actions-after-submit'] = array( 'email' );
		}
		return $resolved;
	}

	/**
	 * Replaces dynamic tag values by their content.
	 *
	 * @param mixed $value   Value.
	 * @param int   $post_id Post ID.
	 * @return mixed
	 */
	private function resolve_dynamic( $value, $post_id ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( isset( $value['$$type'] ) && 'dynamic' === $value['$$type'] ) {
			if ( ! empty( $value['disabled'] ) || empty( $value['value']['name'] ) ) {
				return null;
			}
			$elementor = \Elementor\Plugin::$instance;
			$elementor->db->switch_to_post( $post_id );
			try {
				return $elementor->dynamic_tags->get_tag_data_content( null, $value['value']['name'], isset( $value['value']['settings'] ) ? $value['value']['settings'] : array() );
			} finally {
				$elementor->db->restore_current_post();
			}
		}
		foreach ( $value as $key => $item ) {
			$value[ $key ] = $this->resolve_dynamic( $item, $post_id );
		}
		return $value;
	}

	/**
	 * Unwraps `{ $$type, value }` prop values.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	private static function plain( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( ! empty( $value['$$type'] ) && array_key_exists( 'value', $value ) ) {
			return self::plain( $value['value'] );
		}
		return array_map( array( __CLASS__, 'plain' ), $value );
	}

	/**
	 * Sanitizes the posted fields before anything else reads them. The list
	 * keeps its keys: uploaded files are matched to fields by index.
	 *
	 * @param mixed $posted Posted fields.
	 * @return array Fields with id, type, label, value, options and `filled` (whether anything was posted, for honeypots).
	 */
	private function clean_fields( $posted ) {
		$clean = array();
		foreach ( is_array( $posted ) ? $posted : array() as $index => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$text = array();
			foreach ( array( 'id', 'type', 'label' ) as $key ) {
				$text[ $key ] = isset( $field[ $key ] ) && is_scalar( $field[ $key ] ) ? sanitize_text_field( (string) $field[ $key ] ) : '';
			}

			$raw = isset( $field['value'] ) ? $field['value'] : '';
			if ( is_array( $raw ) ) {
				$value = array_map( 'sanitize_text_field', array_map( 'strval', array_filter( $raw, 'is_scalar' ) ) );
			} elseif ( 'textarea' === $text['type'] ) {
				$value = sanitize_textarea_field( (string) $raw );
			} elseif ( in_array( $text['type'], array( 'text', 'url', 'hidden' ), true ) ) {
				$value = Form_Record::sanitize_line( (string) $raw );
			} else {
				$value = sanitize_text_field( (string) $raw );
			}

			$clean[ $index ] = $text + array(
				'value'   => $value,
				'options' => $this->clean_options( isset( $field['options'] ) ? $field['options'] : null ),
				'filled'  => is_array( $raw ) || '' !== (string) $raw,
			);
		}
		return $clean;
	}

	/**
	 * Decodes and sanitizes the posted choices of a field.
	 *
	 * @param mixed $json JSON list of texts or value/label pairs.
	 * @return array|null
	 */
	private function clean_options( $json ) {
		$options = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! is_array( $options ) ) {
			return null;
		}
		$clean = array();
		foreach ( $options as $option ) {
			if ( is_string( $option ) ) {
				$clean[] = sanitize_text_field( $option );
			} elseif ( is_array( $option ) ) {
				$clean[] = array(
					'value' => isset( $option['value'] ) && is_scalar( $option['value'] ) ? sanitize_text_field( (string) $option['value'] ) : '',
					'label' => isset( $option['label'] ) && is_scalar( $option['label'] ) ? sanitize_text_field( (string) $option['label'] ) : '',
				);
			}
		}
		return $clean;
	}

	/**
	 * Values by field ID.
	 *
	 * @param array $fields Fields from clean_fields().
	 * @return array
	 */
	private function field_data( array $fields ) {
		$data = array();
		foreach ( $fields as $field ) {
			if ( '' !== $field['id'] ) {
				$data[ $field['id'] ] = $field['value'];
			}
		}
		return $data;
	}

	/**
	 * Checks the posted values against the saved fields: required fields are
	 * filled in, email and number fields hold an email and a number, and
	 * select, radio and checkbox values are among the saved choices. The
	 * browser checks the same things, so this only stops posts that skip it.
	 *
	 * @param array $elements  Field elements by element ID.
	 * @param array $cssid_map CSS ID => element ID.
	 * @param array $data      Sanitized values by posted ID.
	 * @param array $metadata  Posted label, type and options by ID.
	 * @return string|null The first problem, or null.
	 */
	private function validation_error( array $elements, array $cssid_map, array $data, array $metadata ) {
		// Values by element, and the choice groups (same name) the elements belong to.
		$values = array();
		$labels = array();
		foreach ( $data as $id => $value ) {
			$element_id = isset( $elements[ $id ] ) ? $id : ( isset( $cssid_map[ $id ] ) ? $cssid_map[ $id ] : null );
			if ( null !== $element_id ) {
				$values[ $element_id ] = $value;
				$labels[ $element_id ] = isset( $metadata[ $id ]['label'] ) ? $metadata[ $id ]['label'] : '';
			}
		}

		$groups = array();
		foreach ( $elements as $element_id => $element ) {
			if ( ! in_array( $element['type'], array( 'e-form-checkbox', 'e-form-radio-button' ), true ) ) {
				continue;
			}
			$name = isset( $element['settings']['name'] ) && is_string( $element['settings']['name'] ) ? $element['settings']['name'] : '';
			if ( '' !== $name ) {
				$groups[ $element['type'] . ':' . $name ][] = $element_id;
			}
		}
		$group_of = array();
		foreach ( $groups as $key => $members ) {
			foreach ( $members as $member ) {
				$group_of[ $member ] = $key;
			}
		}

		// Every value posted for a group, whichever member carried it.
		$checked = array();
		foreach ( $groups as $key => $members ) {
			foreach ( $members as $member ) {
				if ( isset( $values[ $member ] ) && ! self::is_blank( $values[ $member ] ) ) {
					$checked[ $key ][] = $values[ $member ];
				}
			}
		}

		$required       = __( 'This field is required.', 'openbuilder' );
		$checked_groups = array();
		foreach ( $elements as $element_id => $element ) {
			if ( in_array( $element['type'], array( 'e-form-honeypot', 'e-form-file-upload', 'e-form-hidden' ), true ) ) {
				continue;
			}
			$settings = $element['settings'];
			$label    = isset( $labels[ $element_id ] ) && '' !== $labels[ $element_id ] ? $labels[ $element_id ] . ': ' : '';
			$value    = isset( $values[ $element_id ] ) ? $values[ $element_id ] : '';
			if ( isset( $group_of[ $element_id ] ) ) {
				$key = $group_of[ $element_id ];
				if ( isset( $checked_groups[ $key ] ) ) {
					continue; // Judged once per group.
				}
				$checked_groups[ $key ] = true;
				$posted                 = isset( $checked[ $key ] ) ? $checked[ $key ] : array();
				$all                    = $groups[ $key ];
				$is_required            = false;
				$allowed                = array();
				foreach ( $all as $member ) {
					$is_required = $is_required || ! empty( $elements[ $member ]['settings']['required'] );
					$option      = isset( $elements[ $member ]['settings']['value'] ) && is_string( $elements[ $member ]['settings']['value'] ) ? $elements[ $member ]['settings']['value'] : '';
					$allowed[]   = '' === $option ? 'on' : sanitize_text_field( $option );
				}
				if ( ! $posted ) {
					if ( $is_required ) {
						return $label . $required;
					}
					continue;
				}
				$multiple  = 'e-form-checkbox' === $element['type'];
				$selected  = 0;
				$not_valid = __( 'This value is not one of the choices.', 'openbuilder' );
				foreach ( $posted as $value ) {
					$selected += is_array( $value ) ? count( array_filter( $value, 'strlen' ) ) : 1;
					if ( ! self::is_choice( $value, $allowed, $multiple ) ) {
						return $label . $not_valid;
					}
				}
				if ( ! $multiple && $selected > 1 ) {
					return $label . $not_valid; // A radio group holds one choice.
				}
				continue;
			}

			if ( self::is_blank( $value ) ) {
				if ( ! empty( $settings['required'] ) ) {
					return $label . $required;
				}
				continue;
			}
			if ( is_array( $value ) && ! ( 'e-form-select' === $element['type'] && ! empty( $settings['multiple'] ) ) ) {
				return $label . __( 'Enter a single value.', 'openbuilder' ); // Only a multiple select posts a list.
			}
			if ( 'e-form-input' === $element['type'] && is_string( $value ) ) {
				$type = isset( $settings['type'] ) ? $settings['type'] : 'text';
				if ( 'email' === $type && ! is_email( $value ) ) {
					return $label . __( 'Enter a valid email address.', 'openbuilder' );
				}
				if ( 'number' === $type && ! is_numeric( $value ) ) {
					return $label . __( 'Enter a number.', 'openbuilder' );
				}
			}
			if ( 'e-form-select' === $element['type'] && ! empty( $settings['options'] ) && is_array( $settings['options'] ) ) {
				$allowed = array( '' );
				foreach ( $settings['options'] as $option ) {
					if ( ! is_array( $option ) ) {
						continue;
					}
					$option_value = isset( $option['value'] ) && is_scalar( $option['value'] ) && '' !== (string) $option['value'] ? $option['value'] : ( isset( $option['key'] ) ? $option['key'] : '' );
					if ( ! is_scalar( $option_value ) ) {
						$allowed = array();
						break;
					}
					$allowed[] = sanitize_text_field( (string) $option_value );
				}
				if ( $allowed && ! self::is_choice( $value, $allowed, ! empty( $settings['multiple'] ) ) ) {
					return $label . __( 'This value is not one of the choices.', 'openbuilder' );
				}
			}
		}

		/**
		 * Lets a site add its own check of an atomic form post.
		 *
		 * @param string|null $error    Message that stops the submission, or null.
		 * @param array       $data     Sanitized values by posted ID.
		 * @param array       $elements Saved field elements by element ID.
		 */
		$custom = apply_filters( 'openbuilder/forms/atomic/validation_error', null, $data, $elements );
		return is_string( $custom ) && '' !== $custom ? $custom : null;
	}

	/**
	 * Whether a posted value is empty (an unchecked box, a blank text).
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function is_blank( $value ) {
		return is_array( $value ) ? array() === array_filter( $value, 'strlen' ) : '' === trim( (string) $value );
	}

	/**
	 * Whether a posted selection is made of saved choices only. A list (or the
	 * ", " joined text the browser sends for several boxes) may hold several
	 * choices when the field allows it, each at most once.
	 *
	 * @param string|array $value    Posted value.
	 * @param string[]     $allowed  Saved choices.
	 * @param bool         $multiple Whether several choices may be selected.
	 * @return bool
	 */
	private static function is_choice( $value, array $allowed, $multiple ) {
		if ( is_array( $value ) ) {
			$value = array_values( array_filter( $value, 'strlen' ) );
			if ( ! $multiple && count( $value ) > 1 ) {
				return false;
			}
			foreach ( $value as $item ) {
				if ( ! is_string( $item ) || ! in_array( $item, $allowed, true ) ) {
					return false;
				}
			}
			return count( $value ) === count( array_unique( $value ) );
		}
		if ( in_array( $value, $allowed, true ) ) {
			return true;
		}
		return $multiple && self::is_sequence( $value, $allowed, array() );
	}

	/**
	 * Whether text is saved choices joined by ", ", read so that a choice may
	 * itself hold a comma.
	 *
	 * @param string   $text    Text left to read.
	 * @param string[] $allowed Saved choices.
	 * @param string[] $used    Choices already read.
	 * @return bool
	 */
	private static function is_sequence( $text, array $allowed, array $used ) {
		if ( '' === $text ) {
			return false;
		}
		foreach ( $allowed as $choice ) {
			if ( '' === $choice || in_array( $choice, $used, true ) ) {
				continue;
			}
			if ( $text === $choice ) {
				return true;
			}
			if ( 0 === strpos( $text, $choice . ', ' ) && self::is_sequence( substr( $text, strlen( $choice ) + 2 ), $allowed, array_merge( $used, array( $choice ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Label, type and options of each posted field.
	 *
	 * @param array $fields Fields from clean_fields().
	 * @return array
	 */
	private function field_metadata( array $fields ) {
		$meta = array();
		foreach ( $fields as $field ) {
			if ( '' !== $field['id'] ) {
				$meta[ $field['id'] ] = array(
					'label'   => $field['label'],
					'type'    => $field['type'],
					'options' => $field['options'],
				);
			}
		}
		return $meta;
	}

	/**
	 * Score-based reCAPTCHA check (only when the form has the element).
	 *
	 * @param array $form Form element.
	 * @return bool
	 */
	private function recaptcha_rejected( array $form ) {
		if ( ! $this->contains_type( isset( $form['elements'] ) ? $form['elements'] : array(), 'e-form-recaptcha-score' ) ) {
			return false;
		}
		$token = self::posted( Recaptcha_Score::TOKEN_FIELD );
		if ( ! is_string( $token ) || '' === $token || ! Recaptcha_Score::has_credentials() ) {
			return true;
		}
		return ! Recaptcha_Score::assessment_passed( Recaptcha_Score::create_assessment( $token ) );
	}

	/**
	 * Whether a tree holds an element of a type.
	 *
	 * @param array  $elements Elements.
	 * @param string $type     Widget type.
	 * @return bool
	 */
	private function contains_type( array $elements, $type ) {
		foreach ( $elements as $element ) {
			$widget = is_array( $element ) && isset( $element['widgetType'] ) ? $element['widgetType'] : '';
			if ( $type === $widget ) {
				return true;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) && $this->contains_type( $element['elements'], $type ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Validates and stores uploaded files.
	 *
	 * @param array $elements Field elements.
	 * @param array $fields   Posted fields as sent (their index matches $_FILES).
	 * @return array|string Data overrides, stored paths and field settings, or an error.
	 */
	private function handle_uploads( array $elements, array $fields ) {
		$result  = array(
			'data'     => array(),
			'files'    => array(),
			'settings' => array(),
		);
		$uploads = array();
		foreach ( $elements as $element_id => $element ) {
			if ( 'e-form-file-upload' === $element['type'] ) {
				$uploads[ $element_id ] = $element['settings'];
			}
		}
		if ( empty( $uploads ) ) {
			return $result;
		}

		$by_id = $this->posted_files( $fields );
		$saved = array();
		foreach ( $uploads as $element_id => $settings ) {
			$files = isset( $by_id[ $element_id ] ) ? $by_id[ $element_id ] : array();
			$error = $this->check_files( $files, $settings );
			if ( null === $error ) {
				foreach ( $files as $file ) {
					$stored = $this->store_file( $file );
					if ( isset( $stored['error'] ) ) {
						$error = $stored['error'];
						break;
					}
					$saved[]                          = $stored['path'];
					$result['files'][ $element_id ][] = $stored['path'];
					$result['data'][ $element_id ][]  = $stored['url'];
				}
			}
			if ( null !== $error ) {
				foreach ( $saved as $path ) {
					if ( file_exists( $path ) ) {
						wp_delete_file( $path );
					}
				}
				return $error;
			}
		}
		$result['settings'] = $uploads;
		return $result;
	}

	/**
	 * Files posted as `form_fields[index][value][]`, by element ID.
	 *
	 * @param array $fields Fields from clean_fields().
	 * @return array
	 */
	private function posted_files( array $fields ) {
		$raw = isset( $_FILES['form_fields'] ) && is_array( $_FILES['form_fields'] ) ? $_FILES['form_fields'] : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in send(); file arrays are checked one by one below.
		if ( ! $raw || empty( $raw['name'] ) || ! is_array( $raw['name'] ) ) {
			return array();
		}
		$by_id = array();
		foreach ( $raw['name'] as $index => $branch ) {
			$id = isset( $fields[ $index ]['id'] ) ? $fields[ $index ]['id'] : '';
			if ( '' === $id || ! isset( $branch['value'] ) || ! is_array( $branch['value'] ) ) {
				continue;
			}
			foreach ( array_keys( $branch['value'] ) as $n ) {
				$by_id[ $id ][] = array(
					'name'     => (string) $raw['name'][ $index ]['value'][ $n ],
					'type'     => isset( $raw['type'][ $index ]['value'][ $n ] ) ? (string) $raw['type'][ $index ]['value'][ $n ] : '',
					'tmp_name' => isset( $raw['tmp_name'][ $index ]['value'][ $n ] ) ? (string) $raw['tmp_name'][ $index ]['value'][ $n ] : '',
					'error'    => isset( $raw['error'][ $index ]['value'][ $n ] ) ? (int) $raw['error'][ $index ]['value'][ $n ] : UPLOAD_ERR_NO_FILE,
					'size'     => isset( $raw['size'][ $index ]['value'][ $n ] ) ? (int) $raw['size'][ $index ]['value'][ $n ] : 0,
				);
			}
		}
		return $by_id;
	}

	/**
	 * Required, count, type and size checks.
	 *
	 * @param array $files    Files.
	 * @param array $settings File upload settings.
	 * @return string|null Error.
	 */
	private function check_files( array $files, array $settings ) {
		if ( ! empty( $settings['required'] ) && empty( $files ) ) {
			return __( 'This field is required.', 'openbuilder' );
		}
		$max = ! empty( $settings['multiple'] ) ? (int) ( isset( $settings['max-files'] ) ? $settings['max-files'] : 1 ) : 1;
		if ( $max > 0 && count( $files ) > $max ) {
			/* translators: %d: maximum number of files. */
			return sprintf( _n( 'You can upload only %d file.', 'You can upload only %d files.', $max, 'openbuilder' ), $max );
		}
		$allowed = array();
		foreach ( explode( ',', (string) ( isset( $settings['file-types'] ) ? $settings['file-types'] : '' ) ) as $piece ) {
			$piece = strtolower( trim( ltrim( trim( $piece ), '.' ) ) );
			if ( '' !== $piece ) {
				$allowed[] = $piece;
			}
		}
		$max_bytes = min( (int) ( isset( $settings['max-file-size'] ) ? $settings['max-file-size'] : 5 ) * MB_IN_BYTES, wp_max_upload_size() );
		foreach ( $files as $file ) {
			$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			if ( in_array( $ext, self::BLOCKED_TYPES, true ) ) {
				return __( 'This file type is not allowed for security reasons.', 'openbuilder' );
			}
			if ( $allowed && ! in_array( $ext, $allowed, true ) ) {
				return __( 'This file type is not allowed.', 'openbuilder' );
			}
			if ( $file['size'] > $max_bytes ) {
				/* translators: %d: maximum size in MB. */
				return sprintf( __( 'File is too large. Maximum size is %d MB.', 'openbuilder' ), (int) ceil( $max_bytes / MB_IN_BYTES ) );
			}
		}
		return null;
	}

	/**
	 * Deletes the files of a submission that is refused after they were stored.
	 *
	 * @param array $files Paths by element ID.
	 */
	private function delete_files( array $files ) {
		foreach ( $files as $paths ) {
			array_map( 'wp_delete_file', $paths );
		}
	}

	/**
	 * Moves one upload into the protected storage folder.
	 *
	 * @param array $file File array.
	 * @return array path and url, or error.
	 */
	private function store_file( array $file ) {
		if ( UPLOAD_ERR_OK !== $file['error'] ) {
			return array( 'error' => __( 'Could not upload the file.', 'openbuilder' ) );
		}
		return Upload_Storage::store( $file, array( 'action' => self::ACTION ), pathinfo( $file['name'], PATHINFO_FILENAME ) );
	}

	/**
	 * Runs the actions; saving the submission always goes first.
	 *
	 * @param array $actions  Action types.
	 * @param array $data     Values by field ID.
	 * @param array $settings Form settings.
	 * @param array $context  Context.
	 * @return array actionResults, allActionsSucceeded, failedActions.
	 */
	private function run_actions( array $actions, array $data, array $settings, array $context ) {
		$actions = array_values( array_filter( $actions, 'is_string' ) );
		if ( in_array( self::COLLECT_SUBMISSIONS, $actions, true ) ) {
			$actions = array_merge( array( self::COLLECT_SUBMISSIONS ), array_values( array_diff( $actions, array( self::COLLECT_SUBMISSIONS ) ) ) );
		}
		$context['pending_actions_count'] = count( array_diff( $actions, array( self::COLLECT_SUBMISSIONS ) ) );

		// Webhooks and custom actions get the real values, everything people read gets these.
		$readable  = self::readable( $data, $context );
		$results   = array();
		$failed    = array();
		$succeeded = 0;
		foreach ( $actions as $type ) {
			$base = preg_match( '/^email_\d+$/', $type ) ? 'email' : $type;
			try {
				switch ( $base ) {
					case 'email':
						$result = $this->action_email( $type, $readable, $settings, $context );
						break;
					case self::COLLECT_SUBMISSIONS:
						$result = $this->action_collect( $readable, $settings, $context );
						break;
					case 'webhook':
						$result = $this->action_webhook( $data, $settings, $context );
						break;
					case 'redirect':
						$result = $this->action_redirect( $readable, $settings, $context );
						break;
					case 'popup':
						$result = $this->action_popup( $settings );
						break;
					case 'mailchimp':
						$result = $this->action_mailchimp( array_diff_key( $data, array_flip( $context['password_fields'] ) ), $settings, $context );
						break;
					default:
						$custom = \OpenBuilder\Compat\ProHooks::atomic_action( $type );
						if ( $custom ) {
							// An action written for the premium add-on's registry.
							try {
								$result = $custom->execute( $data, $settings, array_merge( $context, array( 'action_type' => $type ) ) );
							} catch ( \Error $e ) {
								$result = self::failure( __( 'The action could not run', 'openbuilder' ), array( 'log' => $e->getMessage() ) );
							}
							break;
						}
						/**
						 * Runs an action type this plugin does not know.
						 *
						 * Return an array with `status` (success|failed) plus
						 * `message` or `error`, or null to report it invalid.
						 *
						 * @param array|null $result   Result.
						 * @param string     $type     Action type.
						 * @param array      $data     Values by field ID.
						 * @param array      $settings Form settings.
						 * @param array      $context  Context.
						 */
						$result = apply_filters( 'openbuilder/forms/atomic/run_action', null, $type, $data, $settings, $context );
						if ( ! is_array( $result ) ) {
							/* translators: %s: action type. */
							$result = self::failure( sprintf( __( 'Invalid action type: %s', 'openbuilder' ), $type ) );
						}
				}
			} catch ( \Exception $e ) {
				$result = self::failure( $e->getMessage() );
			}

			$ok = 'success' === ( isset( $result['status'] ) ? $result['status'] : 'failed' );
			if ( self::COLLECT_SUBMISSIONS === $type && $ok && ! empty( $result['submissionId'] ) ) {
				$context['submission_id'] = (int) $result['submissionId'];
			}
			$log = isset( $result['log'] ) && is_string( $result['log'] ) && '' !== $result['log'] ? $result['log'] : ( ! $ok && isset( $result['error'] ) && is_string( $result['error'] ) ? $result['error'] : null );
			unset( $result['log'] );
			$results[] = array_merge( array( 'type' => $type ), $result );
			if ( ! $ok ) {
				$failed[] = $type;
			}
			$this->log_action( $context, $type, $ok, $log, $succeeded );
		}

		return array(
			'actionResults'       => $results,
			'allActionsSucceeded' => empty( $failed ),
			'failedActions'       => $failed,
		);
	}

	/**
	 * Adds an action's outcome to the saved submission.
	 *
	 * @param array       $context   Context.
	 * @param string      $type      Action type.
	 * @param bool        $ok        Succeeded.
	 * @param string|null $message   Log text.
	 * @param int         $succeeded Running success count.
	 */
	private function log_action( array $context, $type, $ok, $message, &$succeeded ) {
		$id = isset( $context['submission_id'] ) ? (int) $context['submission_id'] : 0;
		if ( self::COLLECT_SUBMISSIONS === $type || $id <= 0 ) {
			return;
		}
		$labels = array(
			'email'     => __( 'Email', 'openbuilder' ),
			'webhook'   => __( 'Webhook', 'openbuilder' ),
			'redirect'  => __( 'Redirect', 'openbuilder' ),
			'popup'     => __( 'Popup', 'openbuilder' ),
			'mailchimp' => __( 'Mailchimp', 'openbuilder' ),
		);
		$label  = isset( $labels[ $type ] ) ? $labels[ $type ] : ucwords( str_replace( array( '-', '_' ), ' ', $type ) );
		if ( ! isset( $labels[ $type ] ) ) {
			/**
			 * Filters the label an action gets in the submissions action log.
			 *
			 * @param string $label Label.
			 * @param string $type  Action type.
			 */
			$label = (string) apply_filters( 'openbuilder/forms/atomic/action_log_label', $label, $type );
		}
		$entry = new class( $type, $label ) {
			/**
			 * Name.
			 *
			 * @var string
			 */
			private $name;
			/**
			 * Label.
			 *
			 * @var string
			 */
			private $label;
			/**
			 * Constructor.
			 *
			 * @param string $name  Name.
			 * @param string $label Label.
			 */
			public function __construct( $name, $label ) {
				$this->name  = $name;
				$this->label = $label;
			}
			/**
			 * Name.
			 *
			 * @return string
			 */
			public function get_name() {
				return $this->name;
			}
			/**
			 * Label.
			 *
			 * @return string
			 */
			public function get_label() {
				return $this->label;
			}
		};
		if ( $ok ) {
			++$succeeded;
			Query::update_submission( $id, array( 'actions_succeeded_count' => $succeeded ) );
			Query::add_action_log( $id, $entry, 'success', $message );
		} else {
			Query::add_action_log( $id, $entry, 'failed', $message );
		}
	}

	/**
	 * Success result.
	 *
	 * @param string $message Message.
	 * @param array  $extra   Extra keys.
	 * @return array
	 */
	private static function success( $message, array $extra = array() ) {
		return array_merge(
			array(
				'status'  => 'success',
				'message' => $message,
			),
			$extra
		);
	}

	/**
	 * Failure result.
	 *
	 * @param string $error Error.
	 * @param array  $extra Extra keys.
	 * @return array
	 */
	private static function failure( $error, array $extra = array() ) {
		return array_merge(
			array(
				'status' => 'failed',
				'error'  => $error,
			),
			$extra
		);
	}

	/**
	 * Label of a field: posted label or a readable ID.
	 *
	 * @param string $id   Field ID.
	 * @param array  $meta Field metadata.
	 * @return string
	 */
	private static function label_of( $id, array $meta ) {
		return ! empty( $meta[ $id ]['label'] ) ? $meta[ $id ]['label'] : ucwords( str_replace( array( '_', '-' ), ' ', $id ) );
	}

	/**
	 * Replaces [all-fields], [field id="..."] and [css-id] shortcodes.
	 *
	 * @param string $text    Text.
	 * @param array  $data    Values.
	 * @param bool   $html    HTML output.
	 * @param array  $context Context.
	 * @param bool   $encode  URL-encode field values.
	 * @return string
	 */
	private static function shortcodes( $text, array $data, $html, array $context, $encode = false ) {
		$text  = (string) $text;
		$meta  = $context['field_metadata'];
		$map   = $context['cssid_map'];
		$break = $html ? '<br>' : "\n";
		$fmt   = function ( $value ) use ( $html ) {
			$value = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
			return $html ? nl2br( esc_html( $value ) ) : $value;
		};

		if ( false !== strpos( $text, '[all-fields]' ) ) {
			$all = '';
			foreach ( $data as $key => $value ) {
				$label = self::label_of( $key, $meta );
				$all  .= sprintf( '%s: %s%s', $html ? esc_html( $label ) : $label, $fmt( $value ), $break );
			}
			$text = str_replace( '[all-fields]', $all, $text );
		}

		$text = preg_replace_callback(
			'/\[field[^\]]*id=["\']([^"\']+)["\'][^\]]*\]/',
			function ( $m ) use ( $data, $map, $fmt, $encode ) {
				$id    = isset( $map[ $m[1] ] ) ? $map[ $m[1] ] : $m[1];
				$value = isset( $data[ $id ] ) ? $fmt( $data[ $id ] ) : '';
				return $encode ? rawurlencode( $value ) : $value;
			},
			$text
		);

		if ( ! $encode ) {
			foreach ( $map as $cssid => $element_id ) {
				$code = '[' . $cssid . ']';
				if ( '[all-fields]' !== $code && false !== strpos( $text, $code ) ) {
					$text = str_replace( $code, isset( $data[ $element_id ] ) ? $fmt( $data[ $element_id ] ) : '', $text );
				}
			}
		}
		return $text;
	}

	/**
	 * One header line, control characters removed.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function single_line( $value ) {
		$value = str_replace( array( "\u{2028}", "\u{2029}" ), "\n", (string) $value );
		$line  = preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $value );
		return trim( is_string( $line ) ? $line : $value );
	}

	/**
	 * Comma list of addresses, or null.
	 *
	 * @param mixed $value Value.
	 * @return string|null
	 */
	private static function address_list( $value ) {
		if ( is_array( $value ) ) {
			$value = array_filter( array_map( 'trim', array_map( 'strval', $value ) ) );
			return $value ? implode( ', ', $value ) : null;
		}
		return is_string( $value ) && '' !== trim( $value ) ? $value : null;
	}

	/**
	 * Email action (`email`, `email_2`, ...).
	 *
	 * @param string $type     Action type, also the settings key.
	 * @param array  $data     Values.
	 * @param array  $settings Form settings.
	 * @param array  $context  Context.
	 * @return array
	 */
	private function action_email( $type, array $data, array $settings, array $context ) {
		$mail   = isset( $settings[ $type ] ) && is_array( $settings[ $type ] ) ? $settings[ $type ] : array();
		$filled = function ( $key ) use ( $mail ) {
			return isset( $mail[ $key ] ) && is_string( $mail[ $key ] ) && '' !== trim( $mail[ $key ] ) ? trim( $mail[ $key ] ) : null;
		};

		$from = $filled( 'from' );
		if ( null === $from || ! is_email( $from ) ) {
			$from = 'email@' . Forms_Module::site_domain();
		}
		$from      = self::single_line( $from );
		$html      = 'html' === ( isset( $mail['send-as'] ) ? $mail['send-as'] : 'html' );
		$from_name = self::single_line( self::shortcodes( null !== $filled( 'from-name' ) ? $filled( 'from-name' ) : get_bloginfo( 'name' ), $data, false, $context ) );
		/* translators: %s: site title. */
		$subject  = isset( $mail['subject'] ) ? $mail['subject'] : sprintf( __( 'New message from "%s"', 'openbuilder' ), get_bloginfo( 'name' ) );
		$subject  = self::single_line( self::shortcodes( $subject, $data, false, $context ) );
		$to_raw   = self::address_list( isset( $mail['to'] ) ? $mail['to'] : null );
		$to       = $this->recipients( null !== $to_raw ? $to_raw : get_option( 'admin_email' ), $data, $context );
		$cc       = $this->recipients( (string) self::address_list( isset( $mail['cc'] ) ? $mail['cc'] : null ), $data, $context );
		$bcc      = $this->recipients( (string) self::address_list( isset( $mail['bcc'] ) ? $mail['bcc'] : null ), $data, $context );
		$reply_to = self::single_line( self::shortcodes( isset( $mail['reply-to'] ) ? $mail['reply-to'] : $from, $data, false, $context ) );

		if ( '' === $to ) {
			return self::failure( __( 'No valid recipient email address.', 'openbuilder' ) );
		}
		foreach ( array_map( 'trim', explode( ',', $to ) ) as $address ) {
			if ( ! is_email( $address ) ) {
				/* translators: %s: email address. */
				return self::failure( sprintf( __( 'Invalid email address: %s', 'openbuilder' ), $address ) );
			}
		}

		$message = self::shortcodes( isset( $mail['message'] ) ? $mail['message'] : '[all-fields]', $data, $html, $context );
		$message = $this->append_metadata( $message, isset( $mail['meta-data'] ) && is_array( $mail['meta-data'] ) ? $mail['meta-data'] : array(), $context, $html );

		$headers   = array();
		$headers[] = sprintf( 'From: %s <%s>', $from_name, $from );
		$headers[] = sprintf( 'Reply-To: %s', $reply_to );
		if ( $html ) {
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
		}
		if ( '' !== $cc ) {
			$headers[] = sprintf( 'Cc: %s', $cc );
		}
		if ( '' !== $bcc ) {
			$headers[] = sprintf( 'Bcc: %s', $bcc );
		}
		$headers = apply_filters( 'openbuilder/forms/atomic/email_headers', $headers, $data, $settings );
		$message = apply_filters( 'openbuilder/forms/atomic/email_message', $message, $data, $settings );

		$attachments = array();
		foreach ( $context['files'] as $element_id => $paths ) {
			$mode = isset( $context['file_field_settings'][ $element_id ]['attachment-type'] ) ? $context['file_field_settings'][ $element_id ]['attachment-type'] : 'link';
			if ( 'link' !== $mode ) {
				$attachments = array_merge( $attachments, $paths );
			}
		}

		if ( ! wp_mail( $to, $subject, $message, $headers, $attachments ) ) {
			return self::failure( __( 'Failed to send email', 'openbuilder' ) );
		}
		return self::success( __( 'Email sent successfully', 'openbuilder' ) );
	}

	/**
	 * Recipient list with shortcodes resolved.
	 *
	 * @param string $list    Addresses.
	 * @param array  $data    Values.
	 * @param array  $context Context.
	 * @return string
	 */
	private function recipients( $list, array $data, array $context ) {
		$resolved = self::shortcodes( (string) $list, $data, false, $context );
		$parts    = array_filter(
			array_map( 'trim', explode( ',', $resolved ) ),
			function ( $address ) {
				return '' !== $address;
			}
		);
		return implode( ', ', $parts );
	}

	/**
	 * Adds the chosen metadata block under the message.
	 *
	 * @param string $message Message.
	 * @param array  $keys    Metadata keys.
	 * @param array  $context Context.
	 * @param bool   $html    HTML message.
	 * @return string
	 */
	private function append_metadata( $message, array $keys, array $context, $html ) {
		$break = $html ? '<br>' : "\n";
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$items = array(
			'date'       => array( __( 'Date', 'openbuilder' ), date_i18n( get_option( 'date_format' ) ) ),
			'time'       => array( __( 'Time', 'openbuilder' ), date_i18n( get_option( 'time_format' ) ) ),
			'page-url'   => array( __( 'Page URL', 'openbuilder' ), $context['referrer'] ),
			'user-agent' => array( __( 'User Agent', 'openbuilder' ), $agent ),
			'credit'     => array( __( 'Powered by', 'openbuilder' ), 'OpenBuilder' ),
		);
		$block = '';
		foreach ( $keys as $key ) {
			if ( ! is_string( $key ) || ! isset( $items[ $key ] ) || '' === (string) $items[ $key ][1] ) {
				continue;
			}
			list( $title, $value ) = $items[ $key ];
			if ( $html ) {
				$title = esc_html( $title );
				$value = nl2br( esc_html( $value ) );
			}
			$block .= sprintf( '%s: %s%s', $title, $value, $break );
		}
		return '' === $block ? $message : $message . $break . '---' . $break . $break . $block;
	}

	/**
	 * Saves the submission in the e_submissions tables.
	 *
	 * @param array $data     Values.
	 * @param array $settings Form settings.
	 * @param array $context  Context.
	 * @return array
	 */
	private function action_collect( array $data, array $settings, array $context ) {
		if ( ! Collection_Controls::submissions_enabled() ) {
			return self::failure( __( 'Form submissions are turned off on this site', 'openbuilder' ) );
		}
		$keys   = isset( $settings['submissions_metadata'] ) && is_array( $settings['submissions_metadata'] ) ? array_values( array_intersect( $settings['submissions_metadata'], Collection_Controls::metadata_keys() ) ) : array();
		$fields = array();
		foreach ( $data as $key => $value ) {
			$meta     = isset( $context['field_metadata'][ $key ] ) ? $context['field_metadata'][ $key ] : array();
			$fields[] = array(
				'id'      => $key,
				'type'    => ! empty( $meta['type'] ) ? $meta['type'] : self::guess_type( $key, $value ),
				'label'   => self::label_of( $key, $context['field_metadata'] ),
				'value'   => is_array( $value ) ? implode( ', ', $value ) : $value,
				'options' => isset( $meta['options'] ) ? $meta['options'] : null,
			);
		}

		$referer = $context['referrer'];
		if ( '' === $referer && isset( $_SERVER['HTTP_REFERER'] ) ) {
			$referer = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
		}
		$referer = '' !== $referer ? remove_query_arg( array( 'preview_id', 'preview_nonce', 'preview' ), $referer ) : '';
		$agent   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		$id = Query::add_submission(
			array(
				'main_meta_id'            => 0,
				'post_id'                 => $context['post_id'],
				'referer'                 => $referer,
				'referer_title'           => $context['referer_title'],
				'element_id'              => $context['form_id'],
				'form_name'               => $context['form_name'],
				'campaign_id'             => 0,
				'user_id'                 => get_current_user_id(),
				'user_ip'                 => in_array( 'remote_ip', $keys, true ) ? Forms_Module::client_ip() : '',
				'user_agent'              => in_array( 'user_agent', $keys, true ) ? $agent : '',
				'actions_count'           => $context['pending_actions_count'],
				'actions_succeeded_count' => 0,
				'meta'                    => wp_json_encode( array() ),
			),
			$fields
		);
		if ( ! $id ) {
			return self::failure( __( 'Failed to save submission to database', 'openbuilder' ) );
		}

		Snapshots::save(
			$context['post_id'],
			$context['form_id'],
			array(
				'name'   => $context['form_name'],
				'fields' => array_map(
					function ( $field ) {
						unset( $field['value'] );
						return $field;
					},
					$fields
				),
			)
		);
		return self::success( __( 'Submission saved successfully', 'openbuilder' ), array( 'submissionId' => $id ) );
	}

	/**
	 * Field type from its ID and value, when the browser sent none.
	 *
	 * @param string $key   Field ID.
	 * @param mixed  $value Value.
	 * @return string
	 */
	private static function guess_type( $key, $value ) {
		$key = strtolower( $key );
		if ( false !== strpos( $key, 'email' ) ) {
			return 'email';
		}
		if ( false !== strpos( $key, 'phone' ) || false !== strpos( $key, 'tel' ) ) {
			return 'tel';
		}
		if ( is_array( $value ) ) {
			return 'checkbox';
		}
		if ( false !== strpos( $key, 'message' ) || ( is_string( $value ) && strlen( $value ) > 100 ) ) {
			return 'textarea';
		}
		if ( false !== strpos( $key, 'url' ) || false !== strpos( $key, 'website' ) ) {
			return 'url';
		}
		return 'text';
	}

	/**
	 * Mailchimp: adds the address to an audience, with groups, tags and double opt-in.
	 *
	 * @param array $data     Values by field ID.
	 * @param array $settings Form settings.
	 * @param array $context  Context.
	 * @return array
	 */
	private function action_mailchimp( array $data, array $settings, array $context ) {
		$text = static function ( $key ) use ( $settings ) {
			return isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? trim( $settings[ $key ] ) : '';
		};

		$api_key  = 'custom' === $text( 'mailchimp-api-key-source' ) ? $text( 'mailchimp-api-key' ) : trim( (string) get_option( 'elementor_pro_mailchimp_api_key', '' ) );
		$audience = $text( 'mailchimp-audience' );
		if ( '' === $api_key || '' === $audience ) {
			return self::failure( __( 'Mailchimp API key and audience are required', 'openbuilder' ) );
		}

		$cssid_map = isset( $context['cssid_map'] ) && is_array( $context['cssid_map'] ) ? $context['cssid_map'] : array();
		$members   = isset( $context['field_group_members'] ) && is_array( $context['field_group_members'] ) ? $context['field_group_members'] : array();
		$fields    = array();
		foreach ( isset( $settings['mailchimp-fields-map'] ) && is_array( $settings['mailchimp-fields-map'] ) ? $settings['mailchimp-fields-map'] : array() as $item ) {
			if ( ! is_array( $item ) || empty( $item['key'] ) || ! is_string( $item['key'] ) || empty( $item['value'] ) || ! is_string( $item['value'] ) ) {
				continue;
			}
			$element_id = isset( $cssid_map[ $item['value'] ] ) ? $cssid_map[ $item['value'] ] : $item['value'];
			// Values are posted under the element ID, or under the CSS ID: look under both.
			$candidates = array();
			foreach ( isset( $members[ $element_id ] ) ? (array) $members[ $element_id ] : array( $element_id ) as $member ) {
				$candidates[] = $member;
				foreach ( $cssid_map as $cssid => $mapped ) {
					if ( (string) $mapped === (string) $member ) {
						$candidates[] = $cssid;
					}
				}
			}
			foreach ( $candidates as $candidate ) {
				if ( ! array_key_exists( $candidate, $data ) ) {
					continue;
				}
				$value = is_array( $data[ $candidate ] ) ? implode( ', ', $data[ $candidate ] ) : (string) $data[ $candidate ];
				if ( '' !== $value ) {
					$fields[ $item['key'] ] = $value;
					break;
				}
			}
		}

		if ( empty( $fields['email'] ) ) {
			return self::failure( __( 'Mailchimp requires an email address', 'openbuilder' ) );
		}
		if ( ! is_email( $fields['email'] ) ) {
			return self::failure( __( 'Mailchimp requires a valid email address', 'openbuilder' ) );
		}

		$groups = isset( $settings['mailchimp-groups'] ) && is_array( $settings['mailchimp-groups'] ) ? $settings['mailchimp-groups'] : array();
		$tags   = array_values( array_filter( array_map( 'trim', explode( ',', $text( 'mailchimp-tags' ) ) ), 'strlen' ) );

		try {
			\OpenBuilder\Widgets\Forms\Actions\Mailing_Services::mailchimp_subscribe( $api_key, $audience, $fields, $groups, $tags, ! empty( $settings['mailchimp-double-opt-in'] ) );
		} catch ( \Exception $e ) {
			return self::failure( __( 'The subscriber could not be added to Mailchimp', 'openbuilder' ), array( 'log' => $e->getMessage() ) );
		}

		return self::success( __( 'Subscriber added to Mailchimp', 'openbuilder' ) );
	}

	/**
	 * Posts the values to the webhook URL.
	 *
	 * @param array $data     Values.
	 * @param array $settings Form settings.
	 * @param array $context  Context.
	 * @return array
	 */
	private function action_webhook( array $data, array $settings, array $context ) {
		$url = isset( $settings['webhook_url'] ) && is_string( $settings['webhook_url'] ) ? trim( $settings['webhook_url'] ) : '';
		if ( '' === $url || ! wp_http_validate_url( $url ) ) {
			return self::failure( __( 'Webhook URL is required and must be valid', 'openbuilder' ) );
		}
		$used = array_fill_keys( array( 'form_id', 'form_name', 'post_id', 'site_url', 'timestamp' ), true );
		$body = array();
		foreach ( $data as $field_id => $value ) {
			$label = isset( $context['field_metadata'][ $field_id ]['label'] ) ? trim( $context['field_metadata'][ $field_id ]['label'] ) : '';
			$key   = '' !== $label ? $label : (string) $field_id;
			if ( isset( $used[ $key ] ) ) {
				$key = isset( $used[ $key . '_' . $field_id ] ) ? (string) $field_id : $key . '_' . $field_id;
			}
			$used[ $key ] = true;
			$body[ $key ] = $value;
		}
		$body['form_id']   = $context['form_id'];
		$body['form_name'] = $context['form_name'];
		$body['post_id']   = $context['post_id'];
		$body['site_url']  = get_site_url();
		$body['timestamp'] = current_time( 'mysql' );

		$args     = apply_filters(
			'openbuilder/forms/atomic/webhook_args',
			array(
				'body'    => $body,
				'headers' => array( 'User-Agent' => 'OpenBuilder Forms/' . OPENBUILDER_VERSION ),
			),
			$data,
			$settings,
			$context
		);
		$response = wp_safe_remote_post( $url, $args );
		if ( is_wp_error( $response ) ) {
			/* translators: %s: error message. */
			return self::failure( sprintf( __( 'Webhook request failed: %s', 'openbuilder' ), $response->get_error_message() ) );
		}
		$code  = (int) wp_remote_retrieve_response_code( $response );
		$extra = array(
			'responseCode' => $code,
			'responseBody' => wp_remote_retrieve_body( $response ),
		);
		if ( $code >= 200 && $code < 300 ) {
			return self::success( __( 'Webhook delivered successfully', 'openbuilder' ), $extra );
		}
		/* translators: %d: HTTP status. */
		return self::failure( sprintf( __( 'Webhook returned error status code: %d', 'openbuilder' ), $code ), $extra );
	}

	/**
	 * Resolves the redirect URL for the browser.
	 *
	 * @param array $data     Values.
	 * @param array $settings Form settings.
	 * @param array $context  Context.
	 * @return array
	 */
	private function action_redirect( array $data, array $settings, array $context ) {
		$schemes  = array( 'http', 'https', 'ftp', 'ftps' );
		$template = trim( (string) ( isset( $settings['redirect_url'] ) ? $settings['redirect_url'] : '' ) );
		$invalid  = self::failure( __( 'Redirect URL is required and must be valid', 'openbuilder' ) );

		preg_match( '#^[^/?\#]*(?://[^/?\#]*)?#', $template, $origin );
		if ( false !== strpos( isset( $origin[0] ) ? $origin[0] : '', '[field' ) ) {
			return $invalid;
		}
		$resolved = self::shortcodes( $template, $data, false, array_merge( $context, array( 'cssid_map' => $context['cssid_map'] ) ), true );
		$url      = esc_url_raw( $resolved, $schemes );
		foreach ( array( $resolved, $url ) as $candidate ) {
			$parts = '' !== $candidate ? wp_parse_url( $candidate ) : false;
			if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ), $schemes, true ) ) {
				return $invalid;
			}
		}
		return self::success( __( 'Redirect URL resolved successfully', 'openbuilder' ), array( 'redirectUrl' => $url ) );
	}

	/**
	 * Tells the browser to open or close a popup.
	 *
	 * @param array $settings Form settings.
	 * @return array
	 */
	private function action_popup( array $settings ) {
		$mode = isset( $settings['popup-action'] ) ? $settings['popup-action'] : 'none';
		if ( 'open' === $mode ) {
			$id = Popup_Controls::get_popup_id( isset( $settings['popup-id'] ) ? $settings['popup-id'] : 0 );
			if ( ! $id ) {
				return self::success( __( 'Selected popup is not available', 'openbuilder' ) );
			}
			return self::success(
				__( 'Popup will open', 'openbuilder' ),
				array(
					'popup' => array(
						'action' => 'open',
						'id'     => $id,
					),
				)
			);
		}
		if ( 'close' === $mode ) {
			return self::success(
				__( 'Popup will close', 'openbuilder' ),
				array(
					'popup' => array(
						'action'            => 'close',
						'do_not_show_again' => ! empty( $settings['popup-do-not-show-again'] ),
					),
				)
			);
		}
		return self::success( __( 'No popup action selected', 'openbuilder' ) );
	}

	/**
	 * Final reply: success when at least one action worked.
	 *
	 * @param array $results Action results.
	 */
	private function respond( array $results ) {
		$count = count( $results['actionResults'] );
		if ( $results['allActionsSucceeded'] || ( $count && count( $results['failedActions'] ) < $count ) ) {
			wp_send_json_success(
				array(
					'message' => Ajax_Handler::get_default_message( Ajax_Handler::SUCCESS, array() ),
					'data'    => $results,
				)
			);
		}
		wp_send_json_error(
			array(
				'message' => Ajax_Handler::get_default_message( Ajax_Handler::ERROR, array() ),
				'data'    => $results,
			)
		);
	}

	/**
	 * "Invalid form" reply.
	 */
	private function invalid() {
		wp_send_json_error( array( 'message' => Ajax_Handler::get_default_message( Ajax_Handler::INVALID_FORM, array() ) ) );
	}

	/**
	 * Error reply.
	 *
	 * @param string $message Message; the default error text when empty.
	 */
	private function error( $message = '' ) {
		wp_send_json_error( array( 'message' => '' !== $message ? $message : Ajax_Handler::get_default_message( Ajax_Handler::ERROR, array() ) ) );
	}
}
