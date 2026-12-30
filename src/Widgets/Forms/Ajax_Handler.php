<?php
/**
 * Form submit endpoint.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers `admin-ajax.php?action=elementor_pro_forms_send_form` with the JSON
 * shape cached form markup already expects:
 * success: { success: true, data: { message, data } }
 * failure: { success: false, data: { message, errors: { field_id: text }, data } }
 *
 * No nonce: forms are public and pages are often cached, as before.
 */
class Ajax_Handler {

	const ACTION = 'elementor_pro_forms_send_form';

	const SUCCESS                   = 'success';
	const ERROR                     = 'error';
	const FIELD_REQUIRED            = 'required_field';
	const INVALID_FORM              = 'invalid_form';
	const SERVER_ERROR              = 'server_error';
	const SUBSCRIBER_ALREADY_EXISTS = 'subscriber_already_exists';

	/**
	 * Whether the request succeeded so far.
	 *
	 * @var bool
	 */
	public $is_success = true;

	/**
	 * Messages by kind.
	 *
	 * @var array
	 */
	public $messages = array(
		'success'     => array(),
		'error'       => array(),
		'admin_error' => array(),
	);

	/**
	 * Extra response data (redirect_url...).
	 *
	 * @var array
	 */
	public $data = array();

	/**
	 * Field errors by field ID.
	 *
	 * @var array
	 */
	public $errors = array();

	/**
	 * Form element data.
	 *
	 * @var array|null
	 */
	private $current_form = null;

	/**
	 * Whether this request is a form submission.
	 *
	 * @return bool
	 */
	public static function is_form_submitted() {
		return wp_doing_ajax() && isset( $_POST['action'] ) && self::ACTION === $_POST['action']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form.
	}

	/**
	 * Default messages.
	 *
	 * @return array
	 */
	public static function get_default_messages() {
		return array(
			self::SUCCESS                   => esc_html__( 'Your submission was successful.', 'openbuilder' ),
			self::ERROR                     => esc_html__( 'Your submission failed because of an error.', 'openbuilder' ),
			self::FIELD_REQUIRED            => esc_html__( 'This field is required.', 'openbuilder' ),
			self::INVALID_FORM              => esc_html__( 'Your submission failed because the form is invalid.', 'openbuilder' ),
			self::SERVER_ERROR              => esc_html__( 'Your submission failed because of a server error.', 'openbuilder' ),
			self::SUBSCRIBER_ALREADY_EXISTS => esc_html__( 'Subscriber already exists.', 'openbuilder' ),
		);
	}

	/**
	 * Message for an outcome, from the form's custom messages when set.
	 *
	 * @param string $id       Message ID.
	 * @param array  $settings Form settings.
	 * @return string
	 */
	public static function get_default_message( $id, $settings ) {
		// The name is built as Elementor Pro builds it. The server_message and invalid_message controls never match
		// (server_error_message, invalid_form_message), so Pro always shows its translated default for those two
		// outcomes. OpenBuilder does the same: a site moved from Pro shows no saved text it never showed before,
		// such as a message left untranslated on a translated page.
		$name = $id . '_message';
		if ( ! empty( $settings['custom_messages'] ) && isset( $settings[ $name ] ) ) {
			return $settings[ $name ];
		}
		$messages = self::get_default_messages();
		return isset( $messages[ $id ] ) ? $messages[ $id ] : esc_html__( 'Unknown error.', 'openbuilder' );
	}

	/**
	 * Whether a submission may be taken for the form of a document: the page
	 * has to be live for this visitor (published and unlocked, or private and
	 * readable), or the visitor edits it. A form on a page that was
	 * unpublished, trashed or password protected after it was shown stops
	 * sending email and calling integrations.
	 *
	 * @param int $post_id Document ID.
	 * @return bool
	 */
	public static function can_submit_to( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post ) {
			return false;
		}
		if ( current_user_can( 'edit_post', $post->ID ) ) {
			return true;
		}
		if ( 'publish' === $post->post_status ) {
			return ! post_password_required( $post );
		}
		return 'private' === $post->post_status && current_user_can( 'read_post', $post->ID );
	}

	/**
	 * Loads the saved form for the posted IDs.
	 *
	 * @param int    $post_id Document ID.
	 * @param string $form_id Element ID.
	 * @return array|null Element data and the post the settings live in.
	 */
	private function load_form( $post_id, $form_id ) {
		$elementor = \Elementor\Plugin::$instance;
		$document  = $post_id && self::can_submit_to( $post_id ) ? $elementor->documents->get( $post_id ) : null;
		if ( ! $document ) {
			return null;
		}

		$form = Module::find_element( $document->get_elements_data(), $form_id );
		if ( ! $form ) {
			return null;
		}

		$settings_post = $post_id;
		if ( ! empty( $form['templateID'] ) ) {
			// Global widget: settings come from its template.
			$template = self::can_submit_to( $form['templateID'] ) ? $elementor->documents->get( $form['templateID'] ) : null;
			if ( ! $template ) {
				return null;
			}
			$data = $template->get_elements_data();
			if ( empty( $data[0] ) ) {
				return null;
			}
			$settings_post = $template->get_id();
			$form          = $data[0];
		}

		if ( empty( $form['widgetType'] ) || Form::NAME !== $form['widgetType'] ) {
			return null;
		}

		return array( $form, $settings_post );
	}

	/**
	 * Handles a submission and ends the request with JSON.
	 */
	public function ajax_send_form() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form, see class comment.
		$post_id    = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$queried_id = isset( $_POST['queried_id'] ) ? absint( $_POST['queried_id'] ) : $post_id;
		$form_id    = isset( $_POST['form_id'] ) ? sanitize_text_field( wp_unslash( $_POST['form_id'] ) ) : '';
		$sent       = isset( $_POST['form_fields'] ) && is_array( $_POST['form_fields'] ) ? $_POST['form_fields'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Form_Record unslashes it and cleans every value for its field type before it is stored or passed on.
		// phpcs:enable

		$elementor = \Elementor\Plugin::$instance;

		// Dynamic tags in the form read the page it was shown on.
		if ( $queried_id && get_post( $queried_id ) && is_post_publicly_viewable( $queried_id ) ) {
			$elementor->db->switch_to_post( $queried_id );
		}

		$loaded = $this->load_form( $post_id, $form_id );
		if ( ! $loaded ) {
			$this->add_error_message( self::get_default_message( self::INVALID_FORM, array() ) )->send();
		}

		list( $form, $settings_post ) = $loaded;

		$widget                           = $elementor->elements_manager->create_element_instance( $form );
		$form['settings']                 = $widget ? $widget->get_settings_for_display() : array();
		$form['settings']['id']           = $form_id;
		$form['settings']['form_post_id'] = $settings_post;
		$form['settings']['edit_post_id'] = $post_id;
		$this->current_form               = $form;

		if ( empty( $form['settings']['form_fields'] ) ) {
			$this->add_error_message( self::get_default_message( self::INVALID_FORM, $form['settings'] ) )->send();
		}

		$record = new Form_Record( $sent, $form );

		if ( ! $record->validate( $this ) ) {
			$this->add_error( $record->get( 'errors' ) )
				->add_error_message( self::get_default_message( self::ERROR, $form['settings'] ) )
				->send();
		}

		$record->process_fields( $this );
		if ( ! empty( $this->errors ) ) {
			$upload = Module::instance()->field( 'upload' );
			if ( $upload instanceof Fields\Upload ) {
				$upload->discard();
			}
			$this->send();
		}

		/**
		 * Filters the record before the actions run.
		 *
		 * @param Form_Record  $record  Record.
		 * @param Ajax_Handler $handler Response.
		 */
		$record = apply_filters( 'openbuilder/forms/record/actions_before', $record, $this );

		/**
		 * Filters the action names that run for this submission.
		 *
		 * @param string[]     $names   Action names.
		 * @param Form_Record  $record  Record.
		 * @param Ajax_Handler $handler Response.
		 */
		$names  = apply_filters( 'openbuilder/forms/submit_actions', (array) $form['settings']['submit_actions'], $record, $this );
		$errors = array_merge( $this->messages['error'], $this->messages['admin_error'] );

		foreach ( Module::instance()->actions()->all() as $action ) {
			if ( ! in_array( $action->get_name(), $names, true ) ) {
				continue;
			}

			$exception = null;
			try {
				$action->run( $record, $this );
				$this->fail_on_new_errors( $errors );
			} catch ( \Throwable $e ) {
				$admin_message = $action->get_label() . ' ' . $e->getMessage();
				$exception     = $e instanceof \Exception ? $e : new \Exception( self::get_default_message( self::ERROR, $form['settings'] ), 0, $e );
				if ( ! in_array( $admin_message, $this->messages['admin_error'], true ) ) {
					$this->add_admin_error_message( $admin_message );
				}
				$this->add_error_message( self::get_default_message( self::ERROR, $form['settings'] ) );
			}

			$errors = array_merge( $this->messages['error'], $this->messages['admin_error'] );

			/**
			 * Fires after an action ran.
			 *
			 * @param Actions\Action_Base $action    Action.
			 * @param \Exception|null     $exception Failure.
			 */
			do_action( 'openbuilder/forms/actions/after_run', $action, $exception );
		}

		/**
		 * Fires before the response of a handled submission.
		 *
		 * @param Form_Record  $record  Record.
		 * @param Ajax_Handler $handler Response.
		 */
		do_action( 'openbuilder/forms/new_record', $record, $this );

		$this->send();
	}

	/**
	 * Treats messages an action added as a failure of that action.
	 *
	 * @param array $before Messages before the action ran.
	 * @throws \Exception When the action added messages.
	 */
	private function fail_on_new_errors( $before ) {
		$new = array_diff( array_merge( $this->messages['error'], $this->messages['admin_error'] ), $before );
		if ( count( $new ) > 0 ) {
			throw new \Exception( implode( ', ', $new ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}

	/**
	 * Adds a success message.
	 *
	 * @param string $message Message.
	 * @return $this
	 */
	public function add_success_message( $message ) {
		$this->messages['success'][] = $message;
		return $this;
	}

	/**
	 * Adds response data.
	 *
	 * @param string $key  Key.
	 * @param mixed  $data Value.
	 * @return $this
	 */
	public function add_response_data( $key, $data ) {
		$this->data[ $key ] = $data;
		return $this;
	}

	/**
	 * Adds a visitor-facing error.
	 *
	 * @param string $message Message.
	 * @return $this
	 */
	public function add_error_message( $message ) {
		$this->messages['error'][] = $message;
		$this->is_success          = false;
		return $this;
	}

	/**
	 * Adds a field error, or several.
	 *
	 * @param string|array $field   Field ID or map.
	 * @param string       $message Message.
	 * @return $this
	 */
	public function add_error( $field, $message = '' ) {
		if ( is_array( $field ) ) {
			$this->errors += $field;
		} elseif ( null !== $field ) {
			$this->errors[ $field ] = $message;
		}
		$this->is_success = false;
		return $this;
	}

	/**
	 * Adds an error only editors see.
	 *
	 * @param string $message Message.
	 * @return $this
	 */
	public function add_admin_error_message( $message ) {
		$this->messages['admin_error'][] = $message;
		$this->is_success                = false;
		return $this;
	}

	/**
	 * Sets the outcome.
	 *
	 * @param bool $success Success.
	 * @return $this
	 */
	public function set_success( $success ) {
		$this->is_success = (bool) $success;
		return $this;
	}

	/**
	 * Form element being handled.
	 *
	 * @return array|null
	 */
	public function get_current_form() {
		return $this->current_form;
	}

	/**
	 * Sends the JSON response and ends the request.
	 */
	public function send() {
		$settings = isset( $this->current_form['settings'] ) ? $this->current_form['settings'] : array();

		if ( $this->is_success ) {
			wp_send_json_success(
				array(
					'message' => self::get_default_message( self::SUCCESS, $settings ),
					'data'    => $this->data,
				)
			);
		}

		if ( empty( $this->messages['error'] ) && ! empty( $this->errors ) ) {
			$this->add_error_message( self::get_default_message( self::INVALID_FORM, $settings ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$message = implode( '<br>', $this->messages['error'] );

		if ( $post_id && current_user_can( 'edit_post', $post_id ) && ! empty( $this->messages['admin_error'] ) ) {
			$this->add_admin_error_message( esc_html__( 'Only editors see this message.', 'openbuilder' ) );
			$message .= '<div class="elementor-forms-admin-errors">' . implode( '<br>', array_map( 'esc_html', $this->messages['admin_error'] ) ) . '</div>';
		}

		wp_send_json_error(
			array(
				'message' => $message,
				'errors'  => $this->errors,
				'data'    => $this->data,
			)
		);
	}
}
