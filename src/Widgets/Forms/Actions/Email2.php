<?php
/**
 * Second email action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A second email (usually a confirmation to the visitor). Its settings end
 * with `_2`.
 */
class Email2 extends Email {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'email2';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Email 2', 'openbuilder' );
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_control_id( $id ) {
		return $id . '_2';
	}

	/**
	 * Reply-To is a free text address here.
	 *
	 * {@inheritdoc}
	 *
	 * @param mixed $form Form.
	 */
	protected function add_reply_to_control( $form ) {
		$admin_email = get_option( 'admin_email' );
		$form->add_control(
			$this->get_control_id( 'email_reply_to' ),
			array(
				'label'       => esc_html__( 'Reply-To', 'openbuilder' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $admin_email,
				'placeholder' => $admin_email,
				'ai'          => array( 'active' => false ),
				'render_type' => 'none',
			)
		);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function default_metadata() {
		return array();
	}

	/**
	 * {@inheritdoc}
	 */
	protected function get_reply_to( $record, $fields ) {
		return isset( $fields['email_reply_to'] ) ? $fields['email_reply_to'] : '';
	}
}
