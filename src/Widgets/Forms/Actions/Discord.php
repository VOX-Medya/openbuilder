<?php
/**
 * Discord action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posts the submission to a Discord webhook as an embed.
 */
class Discord extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'discord';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Discord', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function register_settings_section( $form ) {
		$this->start_section( $form, 'section_discord', $this->get_label() );
		$this->text(
			$form,
			'discord_webhook',
			esc_html__( 'Webhook URL', 'openbuilder' ),
			array(
				'placeholder' => 'https://discordapp.com/api/webhooks/',
				'label_block' => true,
				'separator'   => 'before',
				'description' => esc_html__( 'Webhook URL from your Discord channel settings.', 'openbuilder' ),
				'render_type' => 'none',
			)
		);
		$this->text( $form, 'discord_username', esc_html__( 'Username', 'openbuilder' ) );
		$this->text( $form, 'discord_avatar_url', esc_html__( 'Avatar URL', 'openbuilder' ) );
		$this->text( $form, 'discord_title', esc_html__( 'Title', 'openbuilder' ) );
		$this->text( $form, 'discord_content', esc_html__( 'Description', 'openbuilder' ) );
		$form->add_control(
			'discord_form_data',
			array(
				'label'   => esc_html__( 'Form data', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$form->add_control(
			'discord_ts',
			array(
				'label'   => esc_html__( 'Timestamp', 'openbuilder' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$form->add_control(
			'discord_webhook_color',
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
		foreach ( array( 'discord_avatar_url', 'discord_content', 'discord_webhook_color', 'discord_username', 'discord_form_data', 'discord_ts', 'discord_title', 'discord_webhook' ) as $key ) {
			unset( $element['settings'][ $key ] );
		}
		return $element;
	}

	/**
	 * Whether a URL is a Discord webhook.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private static function is_webhook( $url ) {
		return (bool) preg_match( '#^https://(discordapp|discord)\.com/api/webhooks/#', (string) $url );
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
		if ( empty( $settings['discord_webhook'] ) || ! self::is_webhook( $settings['discord_webhook'] ) ) {
			return;
		}

		$referrer = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form.
		$page_url = $referrer ? $referrer : site_url();
		$color    = isset( $settings['discord_webhook_color'] ) ? hexdec( ltrim( $settings['discord_webhook_color'], '#' ) ) : hexdec( '9c0244' );

		$embed = array(
			'title'       => empty( $settings['discord_title'] ) ? esc_html__( 'New submission', 'openbuilder' ) : $settings['discord_title'],
			'description' => empty( $settings['discord_content'] ) ? esc_html__( 'A new form submission was received.', 'openbuilder' ) : $settings['discord_content'],
			'author'      => array(
				'name'     => empty( $settings['discord_username'] ) ? get_bloginfo( 'name' ) : $settings['discord_username'],
				'url'      => $page_url,
				'icon_url' => empty( $settings['discord_avatar_url'] ) ? null : $settings['discord_avatar_url'],
			),
			'url'         => $page_url,
			'color'       => $color,
		);

		if ( isset( $settings['discord_form_data'] ) && 'yes' === $settings['discord_form_data'] ) {
			$embed['fields'] = array();
			foreach ( $record->get_readable_fields() as $id => $field ) {
				$embed['fields'][] = array(
					'name'   => $id,
					'value'  => $field['value'],
					'inline' => false,
				);
			}
		}

		if ( isset( $settings['discord_ts'] ) && 'yes' === $settings['discord_ts'] ) {
			$embed['timestamp'] = gmdate( 'c' );
			/* translators: %s: site title. */
			$embed['footer'] = array( 'text' => sprintf( esc_html__( 'Sent from %s', 'openbuilder' ), get_bloginfo( 'name' ) ) );
		}

		$data     = apply_filters( 'openbuilder/forms/discord/webhook_args', array( 'embeds' => array( $embed ) ) );
		$response = wp_safe_remote_post(
			$settings['discord_webhook'],
			array(
				'body'    => wp_json_encode( $data ),
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			)
		);

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 204 !== $code && 200 !== $code ) {
			throw new \Exception( 'Webhook error.' );
		}
	}
}
