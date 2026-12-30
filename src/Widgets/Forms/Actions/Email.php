<?php
/**
 * Email action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Controls_Manager;
use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Fields\Upload;
use OpenBuilder\Widgets\Forms\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends the submission by email with wp_mail().
 */
class Email extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'email';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Email', 'openbuilder' );
	}

	/**
	 * Control ID; Email 2 adds a suffix.
	 *
	 * @param string $id Base ID.
	 * @return string
	 */
	protected function get_control_id( $id ) {
		return $id;
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, $this->get_control_id( 'section_email' ), $this->get_label() );

		$admin_email = get_option( 'admin_email' );
		/* translators: %s: site title. */
		$subject = sprintf( __( 'New message from "%s"', 'openbuilder' ), get_option( 'blogname' ) );

		$this->text(
			$form,
			$this->get_control_id( 'email_to' ),
			esc_html__( 'To', 'openbuilder' ),
			array(
				'default'     => $admin_email,
				'placeholder' => $admin_email,
				'label_block' => true,
				'description' => esc_html__( 'Separate addresses with commas.', 'openbuilder' ),
				'render_type' => 'none',
			)
		);
		$this->text(
			$form,
			$this->get_control_id( 'email_subject' ),
			esc_html__( 'Subject', 'openbuilder' ),
			array(
				'default'     => $subject,
				'placeholder' => $subject,
				'label_block' => true,
				'render_type' => 'none',
			)
		);
		$form->add_control(
			$this->get_control_id( 'email_content' ),
			array(
				'label'       => esc_html__( 'Message', 'openbuilder' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => '[all-fields]',
				'ai'          => array( 'active' => false ),
				'placeholder' => '[all-fields]',
				'description' => esc_html__( '[all-fields] lists every field. Paste a field shortcode to send only that field.', 'openbuilder' ),
				'render_type' => 'none',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->text(
			$form,
			$this->get_control_id( 'email_from' ),
			esc_html__( 'From email', 'openbuilder' ),
			array(
				'default'     => 'email@' . Module::site_domain(),
				'render_type' => 'none',
			)
		);
		$this->text(
			$form,
			$this->get_control_id( 'email_from_name' ),
			esc_html__( 'From name', 'openbuilder' ),
			array(
				'default'     => get_bloginfo( 'name' ),
				'render_type' => 'none',
			)
		);
		$this->add_reply_to_control( $form );
		foreach ( array(
			'email_to_cc'  => __( 'Cc', 'openbuilder' ),
			'email_to_bcc' => __( 'Bcc', 'openbuilder' ),
		) as $id => $label ) {
			$this->text(
				$form,
				$this->get_control_id( $id ),
				esc_html( $label ),
				array(
					'default'     => '',
					'description' => esc_html__( 'Separate addresses with commas.', 'openbuilder' ),
					'render_type' => 'none',
				)
			);
		}
		$form->add_control(
			$this->get_control_id( 'form_metadata' ),
			array(
				'label'       => esc_html__( 'Metadata', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'separator'   => 'before',
				'default'     => $this->default_metadata(),
				'options'     => array(
					'date'       => esc_html__( 'Date', 'openbuilder' ),
					'time'       => esc_html__( 'Time', 'openbuilder' ),
					'page_url'   => esc_html__( 'Page URL', 'openbuilder' ),
					'user_agent' => esc_html__( 'User agent', 'openbuilder' ),
					'remote_ip'  => esc_html__( 'Remote IP', 'openbuilder' ),
					'credit'     => esc_html__( 'Credit', 'openbuilder' ),
				),
				'render_type' => 'none',
			)
		);
		$form->add_control(
			$this->get_control_id( 'email_content_type' ),
			array(
				'label'       => esc_html__( 'Send as', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'html',
				'render_type' => 'none',
				'options'     => array(
					'html'  => esc_html__( 'HTML', 'openbuilder' ),
					'plain' => esc_html__( 'Plain text', 'openbuilder' ),
				),
			)
		);

		$form->end_controls_section();
	}

	/**
	 * Reply-To setting: a field picker for the first email.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form $form Widget.
	 */
	protected function add_reply_to_control( $form ) {
		$form->add_control(
			$this->get_control_id( 'email_reply_to' ),
			array(
				'label'       => esc_html__( 'Reply-To', 'openbuilder' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array( '' => '' ),
				'render_type' => 'none',
			)
		);
	}

	/**
	 * Metadata sent by default. The credit line is only added when the site owner picks it.
	 *
	 * @return string[]
	 */
	protected function default_metadata() {
		return array( 'date', 'time', 'page_url', 'user_agent', 'remote_ip' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function on_export( $element ) {
		foreach ( array( 'email_to', 'email_from', 'email_from_name', 'email_subject', 'email_reply_to', 'email_to_cc', 'email_to_bcc' ) as $id ) {
			unset( $element['settings'][ $this->get_control_id( $id ) ] );
		}
		return $element;
	}

	/**
	 * Reply-To address from the chosen email field.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record Record.
	 * @param array                                  $fields Email fields.
	 * @return string
	 */
	protected function get_reply_to( $record, $fields ) {
		if ( empty( $fields['email_reply_to'] ) ) {
			return '';
		}
		$sent = $record->get( 'sent_data' );
		$id   = $fields['email_reply_to'];
		if ( isset( $record->get( 'fields' )[ $id ] ) && ! empty( $sent[ $id ] ) && is_string( $sent[ $id ] ) && is_email( $sent[ $id ] ) ) {
			return $sent[ $id ];
		}
		return '';
	}

	/**
	 * "Label: value" line.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	private function line( $field ) {
		if ( ! empty( $field['title'] ) ) {
			return sprintf( '%s: %s', $field['title'], $field['value'] );
		}
		return empty( $field['value'] ) ? '' : (string) $field['value'];
	}

	/**
	 * Strips header injection characters.
	 *
	 * @param string $value Header value.
	 * @return string
	 */
	private static function header_value( $value ) {
		return trim( str_replace( array( "\r", "\n" ), '', (string) $value ) );
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record  Form record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $handler Ajax handler.
	 * @throws \Exception When the email cannot be sent.
	 */
	public function run( $record, $handler ) {
		$settings = $record->get( 'form_settings' );
		$html     = 'plain' !== $settings[ $this->get_control_id( 'email_content_type' ) ];
		$br       = $html ? '<br>' : "\n";

		$fields = array(
			'email_to'        => get_option( 'admin_email' ),
			/* translators: %s: site title. */
			'email_subject'   => sprintf( esc_html__( 'New message from "%s"', 'openbuilder' ), get_bloginfo( 'name' ) ),
			'email_content'   => '[all-fields]',
			'email_from_name' => get_bloginfo( 'name' ),
			'email_from'      => get_bloginfo( 'admin_email' ),
			'email_reply_to'  => 'noreply@' . Module::site_domain(),
			'email_to_cc'     => '',
			'email_to_bcc'    => '',
		);
		foreach ( $fields as $key => $default ) {
			$id      = $this->get_control_id( $key );
			$setting = isset( $settings[ $id ] ) ? trim( (string) $settings[ $id ] ) : '';
			if ( 'email_content' !== $key ) {
				// The message is filled in by content(), after its own shortcodes ran.
				$setting = $record->replace_setting_shortcodes( $setting );
			}
			if ( ! empty( $setting ) ) {
				$fields[ $key ] = $setting;
			}
		}

		$reply_to                = $this->get_reply_to( $record, $fields );
		$fields['email_content'] = $this->content( $fields['email_content'], $record, $br );

		$meta     = '';
		$selected = (array) $settings[ $this->get_control_id( 'form_metadata' ) ];
		foreach ( $record->get( 'meta' ) as $id => $field ) {
			if ( in_array( $id, $selected, true ) ) {
				$meta .= $this->line( $field ) . $br;
			}
		}
		if ( '' !== $meta ) {
			$fields['email_content'] .= $br . '---' . $br . $br . $meta;
		}

		/**
		 * Filters the email fields (to, subject, content, from...).
		 *
		 * @param array                                  $fields Fields.
		 * @param \OpenBuilder\Widgets\Forms\Form_Record $record Record.
		 */
		$fields = apply_filters( 'openbuilder/forms/wp_mail_fields', $fields, $record );

		$headers  = sprintf( "From: %s <%s>\r\n", self::header_value( $fields['email_from_name'] ), self::header_value( $fields['email_from'] ) );
		$headers .= sprintf( "Reply-To: %s\r\n", self::header_value( $reply_to ) );
		if ( $html ) {
			$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
		}
		$cc = empty( $fields['email_to_cc'] ) ? '' : 'Cc: ' . self::header_value( $fields['email_to_cc'] ) . "\r\n";

		$headers                 = apply_filters( 'openbuilder/forms/wp_mail_headers', $headers );
		$fields['email_content'] = apply_filters( 'openbuilder/forms/wp_mail_message', $fields['email_content'] );

		$attach      = $this->files( $settings['form_fields'], $record, Upload::MODE_ATTACH );
		$attachments = array_merge( $attach, $this->files( $settings['form_fields'], $record, Upload::MODE_BOTH ) );

		$sent = wp_mail( $fields['email_to'], $fields['email_subject'], $fields['email_content'], $headers . $cc, $attachments );

		if ( ! empty( $fields['email_to_bcc'] ) ) {
			foreach ( explode( ',', $fields['email_to_bcc'] ) as $bcc ) {
				wp_mail( trim( $bcc ), $fields['email_subject'], $fields['email_content'], $headers, $attachments );
			}
		}

		// Attached files are not kept on the server, but a second email of the
		// same submission may still need them: they go once every action ran.
		self::delete_later( $attach );

		/**
		 * Fires after the email was handed to wp_mail().
		 *
		 * @param array                                  $settings Form settings.
		 * @param \OpenBuilder\Widgets\Forms\Form_Record $record   Record.
		 */
		do_action( 'openbuilder/forms/mail_sent', $settings, $record );

		if ( ! $sent ) {
			$message = Ajax_Handler::get_default_message( Ajax_Handler::SERVER_ERROR, $settings );
			$handler->add_error_message( $message );
			throw new \Exception( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}

	/**
	 * Attached files waiting for the end of the submission.
	 *
	 * @var string[]
	 */
	private static $pending_files = array();

	/**
	 * Marks attached files for deletion after the last action.
	 *
	 * @param string[] $files Paths.
	 */
	private static function delete_later( array $files ) {
		if ( empty( $files ) ) {
			return;
		}
		if ( empty( self::$pending_files ) ) {
			add_action( 'openbuilder/forms/new_record', array( __CLASS__, 'delete_files' ), 99 );
			add_action( 'shutdown', array( __CLASS__, 'delete_files' ) ); // For requests that end before the actions are done.
		}
		self::$pending_files = array_unique( array_merge( self::$pending_files, $files ) );
	}

	/**
	 * Deletes the attached files of the submission.
	 */
	public static function delete_files() {
		foreach ( self::$pending_files as $file ) {
			wp_delete_file( $file );
		}
		self::$pending_files = array();
		remove_action( 'openbuilder/forms/new_record', array( __CLASS__, 'delete_files' ), 99 );
		remove_action( 'shutdown', array( __CLASS__, 'delete_files' ) );
	}

	/**
	 * Expands shortcodes, [all-fields] and the field tags.
	 *
	 * The template's own shortcodes run first, with the field tags set aside,
	 * and what visitors typed goes in afterwards: text a visitor sends must
	 * never be run as a shortcode (it could print private content into the
	 * email, for example through a template shortcode in a confirmation).
	 *
	 * @param string                                 $content Template.
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record  Record.
	 * @param string                                 $br      Line break.
	 * @return string
	 */
	private function content( $content, $record, $br ) {
		// Brackets in submitted values are swapped for tokens only this request knows,
		// so a value can sit inside a template shortcode (a formatting wrapper) yet is
		// never parsed as one. The tokens turn back into brackets once shortcodes ran.
		// Digits only: a wrapping shortcode may change letter case.
		$salt    = wp_rand( 100000000, 999999999 ) . wp_rand( 100000000, 999999999 );
		$open    = '%%0' . $salt . '%%';
		$close   = '%%1' . $salt . '%%';
		$content = preg_replace_callback(
			'/\[field[^]]*id="\w+"[^]]*\]/',
			function ( $matches ) use ( $record, $open, $close ) {
				return str_replace( array( '[', ']' ), array( $open, $close ), $record->replace_setting_shortcodes( $matches[0] ) );
			},
			$content
		);
		$content = do_shortcode( $content );
		// The field list goes in before the brackets come back, so "[all-fields]" typed by a visitor stays text.
		$content = $this->all_fields( $content, $record, $br );
		return str_replace( array( $open, $close ), array( '[', ']' ), $content );
	}

	/**
	 * Replaces [all-fields] by the list of fields.
	 *
	 * @param string                                 $content Template.
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record  Record.
	 * @param string                                 $br      Line break.
	 * @return string
	 */
	private function all_fields( $content, $record, $br ) {
		if ( false === strpos( $content, '[all-fields]' ) ) {
			return $content;
		}
		$text = '';
		foreach ( $record->get_readable_fields() as $field ) {
			if ( isset( $field['attachment_type'] ) && Upload::MODE_ATTACH === $field['attachment_type'] ) {
				continue;
			}
			$line = $this->line( $field );
			if ( 'textarea' === $field['type'] && '<br>' === $br ) {
				$line = str_replace( array( "\r\n", "\n", "\r" ), '<br />', $line );
			}
			$text .= $line . $br;
		}
		return str_replace( '[all-fields]', $text, $content );
	}

	/**
	 * Stored file paths of upload fields sent in a mode.
	 *
	 * @param array                                  $form_fields Saved fields.
	 * @param \OpenBuilder\Widgets\Forms\Form_Record $record      Record.
	 * @param string                                 $mode        Attachment mode.
	 * @return string[]
	 */
	private function files( $form_fields, $record, $mode ) {
		$files = $record->get( 'files' );
		$out   = array();
		foreach ( (array) $form_fields as $field ) {
			if ( isset( $field['attachment_type'] ) && $mode === $field['attachment_type'] && ! empty( $files[ $field['custom_id'] ]['path'] ) ) {
				$out = array_merge( $out, array_values( $files[ $field['custom_id'] ]['path'] ) );
			}
		}
		return array_values( array_filter( $out ) );
	}
}
