<?php
/**
 * Webhook action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts the submission to a URL (Zapier, Make, own endpoints).
 */
class Webhook extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'webhook';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Webhook', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, 'section_webhook', $this->get_label() );
		$this->text(
			$form,
			'webhooks',
			esc_html__( 'Webhook URL', 'openbuilder' ),
			array(
				'placeholder' => 'https://example.com/webhook',
				'label_block' => true,
				'separator'   => 'before',
				'description' => esc_html__( 'The address that receives the submitted data.', 'openbuilder' ),
				'render_type' => 'none',
			)
		);
		$form->add_control(
			'webhooks_advanced_data',
			array(
				'label'       => esc_html__( 'Advanced data', 'openbuilder' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'no',
				'render_type' => 'none',
			)
		);
		$form->end_controls_section();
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
		if ( empty( $settings['webhooks'] ) ) {
			return;
		}

		if ( isset( $settings['webhooks_advanced_data'] ) && 'yes' === $settings['webhooks_advanced_data'] ) {
			$body = array(
				'form'   => array(
					'id'   => $settings['id'],
					'name' => $settings['form_name'],
				),
				'fields' => $record->get( 'fields' ),
				'meta'   => $record->get( 'meta' ),
			);
		} else {
			$body              = $record->get_formatted_data( true );
			$body['form_id']   = $settings['id'];
			$body['form_name'] = $settings['form_name'];
		}

		$args     = apply_filters( 'openbuilder/forms/webhooks/request_args', array( 'body' => $body ), $record );
		$response = wp_safe_remote_post( $settings['webhooks'], $args );

		do_action( 'openbuilder/forms/webhooks/response', $response, $record );

		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			throw new \Exception( 'Webhook error.' );
		}
	}
}
