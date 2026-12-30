<?php
/**
 * Contact Form DB action.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Forms\Actions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hands the submission to the Contact Form DB / CFDB plugin.
 */
class Cf7db extends Action_Base {

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'cf7db';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label() {
		return esc_html__( 'Contact Form DB', 'openbuilder' );
	}

	/**
	 * No settings: the submission is passed as-is.
	 *
	 * @param \OpenBuilder\Widgets\Forms\Form $form Widget.
	 */
	public function register_settings_section( $form ) {}

	/**
	 * {@inheritdoc}
	 */
	public function run( $record, $handler ) {
		do_action( 'cfdb_submit', $record->get_formatted_data( true, true ) );
	}
}
