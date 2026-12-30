<?php
/**
 * Slack action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts the submission to a Slack incoming webhook.
 */
class Slack extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'slack';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Slack', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, 'section_slack', $this->get_label() );
		$this->text(
			$form,
			'slack_webhook',
			esc_html__( 'Webhook URL', 'openbuilder' ),
			array(
				'placeholder' => 'https://hooks.slack.com/services/',
				'label_block' => true,
				'separator'   => 'before',
				'description' => esc_html__( 'Incoming webhook URL from your Slack app.', 'openbuilder' ),
				'render_type' => 'none',
				'classes'     => 'elementor-control-direction-ltr',
			)
		);
		$this->text( $form, 'slack_channel', esc_html__( 'Channel', 'openbuilder' ) );
		$this->text( $form, 'slack_username', esc_html__( 'Username', 'openbuilder' ) );
		$this->text( $form, 'slack_pretext', esc_html__( 'Pre text', 'openbuilder' ) );
		$this->text( $form, 'slack_title', esc_html__( 'Title', 'openbuilder' ) );
		$this->text( $form, 'slack_text', esc_html__( 'Description', 'openbuilder' ) );
		$form->add_control(
			'slack_add_fields',
			array(
				'label'   => esc_html__( 'Form data', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$form->add_control(
			'slack_add_ts',
			array(
				'label'   => esc_html__( 'Timestamp', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$form->add_control(
			'slack_webhook_color',
			array(
				'label'   => esc_html__( 'Color', 'openbuilder' ),
				'type'    => Controls_Manager::COLOR,
				'alpha'   => false,
				'default' => '#D30C5C',
			)
		);
		$form->end_controls_section();
	}

	/**
	 * {@inheritdoc}
	 */
	public function on_export( $element ) {
		foreach ( array( 'slack_add_ts', 'slack_add_fields', 'slack_webhook_color', 'slack_text', 'slack_pretext', 'slack_title', 'slack_username', 'slack_webhook', 'slack_channel' ) as $key ) {
			unset( $element['settings'][ $key ] );
		}
		return $element;
	}

	/**
	 * {@inheritdoc}
	 *
	 * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record  Form record.
	 * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $handler Ajax handler.
	 * @throws \Exception When the webhook answers with an error.
	 */
	public function run( $record, $handler ) {
		$settings = $record->get( 'form_settings' );
		if ( empty( $settings['slack_webhook'] ) || false === strpos( $settings['slack_webhook'], 'https://hooks.slack.com/services/' ) ) {
			return;
		}

		$data = array( 'username' => isset( $settings['slack_username'] ) ? $settings['slack_username'] : '' );
		if ( ! empty( $settings['slack_channel'] ) ) {
			$data['channel'] = $settings['slack_channel'];
		}

		$referrer   = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form.
		$attachment = array(
			'text'       => empty( $settings['slack_text'] ) ? esc_html__( 'A new form submission was received.', 'openbuilder' ) : $settings['slack_text'],
			'title'      => empty( $settings['slack_title'] ) ? esc_html__( 'New submission', 'openbuilder' ) : $settings['slack_title'],
			'color'      => isset( $settings['slack_webhook_color'] ) ? $settings['slack_webhook_color'] : '#D30C5C',
			'title_link' => esc_url( $referrer ? $referrer : site_url() ),
		);
		if ( ! empty( $settings['slack_pretext'] ) ) {
			$attachment['pretext'] = $settings['slack_pretext'];
		}

		if ( isset( $settings['slack_add_fields'] ) && 'yes' === $settings['slack_add_fields'] ) {
			$attachment['fields'] = array();
			foreach ( $record->get_readable_fields() as $id => $field ) {
				$attachment['fields'][] = array(
					'title' => $field['title'] ? $field['title'] : $id,
					'value' => $field['value'],
					'short' => false,
				);
			}
		}

		if ( isset( $settings['slack_add_ts'] ) && 'yes' === $settings['slack_add_ts'] ) {
			/* translators: %s: site title. */
			$attachment['footer'] = sprintf( esc_html__( 'Sent from %s', 'openbuilder' ), get_bloginfo( 'name' ) );
			$attachment['ts']     = time();
		}

		$data['attachments'] = array( $attachment );
		$data                = apply_filters( 'openbuilder/forms/slack/webhook_args', $data );

		$response = wp_safe_remote_post(
			$settings['slack_webhook'],
			array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $data ),
			)
		);

		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			throw new \Exception( 'Webhook error.' );
		}
	}
}
