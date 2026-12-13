<?php
/**
 * The reCAPTCHA (checkbox) field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use OpenBuilder\Widgets\Forms\Form_Record;
use OpenBuilder\Widgets\Forms\Module;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google reCAPTCHA v2 checkbox. Keys are read from the options the site
 * already saved in Elementor's integration settings.
 */
class Recaptcha extends Field_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'recaptcha';
	}

	/**
	 * Site key.
	 *
	 * @return string
	 */
	public function site_key() {
		return (string) get_option( 'elementor_pro_recaptcha_site_key' );
	}

	/**
	 * Secret key.
	 *
	 * @return string
	 */
	public function secret_key() {
		return (string) get_option( 'elementor_pro_recaptcha_secret_key' );
	}

	/**
	 * Widget type sent to the front end.
	 *
	 * @return string
	 */
	public function recaptcha_type() {
		return 'v2_checkbox';
	}

	/**
	 * Whether both keys are set.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return $this->site_key() && $this->secret_key();
	}

	/**
	 * Notice for administrators when keys are missing.
	 *
	 * @return string
	 */
	public function setup_message() {
		return esc_html__( 'Add your reCAPTCHA keys in Elementor > Settings > Integrations to use this field.', 'openbuilder' );
	}

	/**
	 * Script handle of the Google loader.
	 *
	 * @return string
	 */
	protected function script_handle() {
		return 'elementor-' . $this->get_type() . '-api';
	}

	/**
	 * {@inheritdoc}
	 */
	public function filter_item( $item, $index, $form ) {
		if ( $this->get_type() === $item['field_type'] ) {
			$item['field_label'] = false;
		}
		return $item;
	}

	/**
	 * Data attributes of the widget placeholder.
	 *
	 * @param array $item Field settings.
	 * @return array
	 */
	protected function widget_attributes( $item ) {
		return array(
			'data-theme' => $item['recaptcha_style'],
			'data-size'  => $item['recaptcha_size'],
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function render( $item, $index, $form ) {
		$html = '<div class="elementor-field" id="form-field-' . esc_html( $item['custom_id'] ) . '">';

		if ( $this->is_enabled() ) {
			if ( ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
				wp_enqueue_script( $this->script_handle() );
			}
			$key = $this->get_type() . $index;
			$form->add_render_attribute(
				$key,
				array(
					'class'        => 'elementor-g-recaptcha',
					'data-sitekey' => $this->site_key(),
					'data-type'    => $this->recaptcha_type(),
				)
			);
			$form->add_render_attribute( $key, $this->widget_attributes( $item ) );
			$html .= '<div ' . $form->get_render_attribute_string( $key ) . '></div>';
		} elseif ( current_user_can( 'manage_options' ) ) {
			$html .= '<div class="elementor-alert elementor-alert-info">' . $this->setup_message() . '</div>';
		}

		echo $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Checks the token with Google.
	 *
	 * {@inheritdoc}
	 *
	 * @param Form_Record  $record  Record.
	 * @param Ajax_Handler $handler Handler.
	 */
	public function validate_record( Form_Record $record, Ajax_Handler $handler ) {
		if ( ! $this->is_enabled() ) {
			return;
		}
		$fields = $record->get_field( array( 'type' => $this->get_type() ) );
		if ( empty( $fields ) ) {
			return;
		}
		$field    = current( $fields );
		$response = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked with Google.

		if ( '' === $response ) {
			$handler->add_error( $field['id'], esc_html__( 'Please complete the captcha.', 'openbuilder' ) );
			return;
		}

		$reply = wp_remote_post(
			'https://www.google.com/recaptcha/api/siteverify',
			array(
				'body' => array(
					'secret'   => $this->secret_key(),
					'response' => $response,
					'remoteip' => Module::client_ip(),
				),
			)
		);
		$code  = (int) wp_remote_retrieve_response_code( $reply );

		if ( 200 !== $code ) {
			/* translators: %d: HTTP status. */
			$handler->add_error( $field['id'], sprintf( esc_html__( 'Could not reach the reCAPTCHA server (%d).', 'openbuilder' ), $code ) );
			return;
		}

		$result = json_decode( wp_remote_retrieve_body( $reply ), true );
		if ( ! is_array( $result ) || ! $this->is_valid_result( $result ) ) {
			$this->add_failure( $handler, $field, esc_html__( 'The captcha check failed. Please try again.', 'openbuilder' ) );
		}

		$record->remove_field( $field['id'] );
	}

	/**
	 * Whether Google accepted the token.
	 *
	 * @param array $result Decoded reply.
	 * @return bool
	 */
	protected function is_valid_result( $result ) {
		return ! empty( $result['success'] );
	}

	/**
	 * Reports a failed check.
	 *
	 * @param Ajax_Handler $handler Response.
	 * @param array        $field   Field.
	 * @param string       $message Message.
	 */
	protected function add_failure( $handler, $field, $message ) {
		$handler->add_error( $field['id'], $message );
	}
}
