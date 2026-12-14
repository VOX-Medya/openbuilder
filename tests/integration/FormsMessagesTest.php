<?php
/**
 * Custom messages of a form.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Forms\Ajax_Handler;
use PHPUnit\Framework\TestCase;

/**
 * The messages a form lets its editor change.
 */
class FormsMessagesTest extends TestCase {

	public function test_server_and_invalid_messages_stay_the_defaults_as_in_pro() {
		$settings = array(
			'custom_messages' => 'yes',
			'server_message'  => 'My server text',
			'invalid_message' => 'My invalid text',
			'error_message'   => 'My error text',
			'success_message' => 'My success text',
		);
		$defaults = Ajax_Handler::get_default_messages();
		$this->assertSame( $defaults[ Ajax_Handler::SERVER_ERROR ], Ajax_Handler::get_default_message( Ajax_Handler::SERVER_ERROR, $settings ) );
		$this->assertSame( $defaults[ Ajax_Handler::INVALID_FORM ], Ajax_Handler::get_default_message( Ajax_Handler::INVALID_FORM, $settings ) );
		$this->assertSame( 'My error text', Ajax_Handler::get_default_message( Ajax_Handler::ERROR, $settings ) );
		$this->assertSame( 'My success text', Ajax_Handler::get_default_message( Ajax_Handler::SUCCESS, $settings ) );

		unset( $settings['custom_messages'] );
		$this->assertSame( $defaults[ Ajax_Handler::ERROR ], Ajax_Handler::get_default_message( Ajax_Handler::ERROR, $settings ) );
	}
}
