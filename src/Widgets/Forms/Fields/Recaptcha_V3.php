<?php
/**
 * The reCAPTCHA v3 field.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Fields;

use OpenBuilder\Widgets\Forms\Ajax_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Invisible, score based reCAPTCHA.
 */
class Recaptcha_V3 extends Recaptcha {

	const ACTION = 'Form';

	/**
	 * {@inheritdoc}
	 */
	public function get_type() {
		return 'recaptcha_v3';
	}

	/**
	 * {@inheritdoc}
	 */
	public function site_key() {
		return (string) get_option( 'elementor_pro_recaptcha_v3_site_key' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function secret_key() {
		return (string) get_option( 'elementor_pro_recaptcha_v3_secret_key' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function recaptcha_type() {
		return 'v3';
	}

	/**
	 * Minimum score, 0 to 1.
	 *
	 * @return float
	 */
	public function threshold() {
		$threshold = (float) get_option( 'elementor_pro_recaptcha_v3_threshold', 0.5 );
		return ( $threshold < 0 || $threshold > 1 ) ? 0.5 : $threshold;
	}

	/**
	 * {@inheritdoc}
	 */
	public function setup_message() {
		return esc_html__( 'Add your reCAPTCHA v3 keys in Elementor > Settings > Integrations to use this field.', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function filter_item( $item, $index, $form ) {
		$item = parent::filter_item( $item, $index, $form );
		if ( $this->get_type() === $item['field_type'] ) {
			$form->add_render_attribute( 'field-group' . $index, 'class', array( 'recaptcha_v3-' . $item['recaptcha_badge'] ) );
		}
		return $item;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function widget_attributes( $item ) {
		return array(
			'data-action' => self::ACTION,
			'data-badge'  => $item['recaptcha_badge'],
			'data-size'   => 'invisible',
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function is_valid_result( $result ) {
		$action_ok = ! isset( $result['action'] ) || self::ACTION === $result['action'];
		return $action_ok && isset( $result['score'] ) && $result['score'] > $this->threshold();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function add_failure( $handler, $field, $message ) {
		parent::add_failure( $handler, $field, $message );
		$handler->add_error_message( esc_html__( 'The captcha check failed: the submission looks automated.', 'openbuilder' ) );
	}
}
