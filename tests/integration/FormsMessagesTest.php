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

	public function test_custom_server_and_invalid_messages_are_used() {
		$settings = array(
			'custom_messages' => 'yes',
			'server_message'  => 'My server text',
			'invalid_message' => 'My invalid text',
			'error_message'   => 'My error text',
		);
		$this->assertSame( 'My server text', Ajax_Handler::get_default_message( Ajax_Handler::SERVER_ERROR, $settings ) );
		$this->assertSame( 'My invalid text', Ajax_Handler::get_default_message( Ajax_Handler::INVALID_FORM, $settings ) );
		$this->assertSame( 'My error text', Ajax_Handler::get_default_message( Ajax_Handler::ERROR, $settings ) );

		unset( $settings['custom_messages'] );
		$this->assertNotSame( 'My server text', Ajax_Handler::get_default_message( Ajax_Handler::SERVER_ERROR, $settings ) );
	}
}
