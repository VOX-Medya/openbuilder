<?php
/**
 * "Support the developer" card on the OpenBuilder dashboard.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Admin\Support_Card;
use PHPUnit\Framework\TestCase;

/**
 * Support card.
 */
class SupportCardTest extends TestCase {

	/**
	 * Test user.
	 *
	 * @var int
	 */
	private $user_id = 0;

	protected function setUp(): void {
		$this->user_id = wp_insert_user(
			array(
				'user_login' => 'ob_support_' . wp_generate_password( 8, false ),
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => 'administrator',
			)
		);
		wp_set_current_user( $this->user_id );
	}

	protected function tearDown(): void {
		remove_all_filters( 'openbuilder/donate_url' );
		wp_set_current_user( 0 );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $this->user_id );
	}

	private function card() {
		ob_start();
		Support_Card::render();
		return (string) ob_get_clean();
	}

	public function test_the_card_shows_the_author_and_links_to_the_donation_page() {
		$html = $this->card();
		$this->assertStringContainsString( 'class="ob-support"', $html );
		$this->assertStringContainsString( 'Mehmet Aksoy', $html );
		$this->assertStringContainsString( '<a href="https://mehmetaksoy.dev/open-source/#openbuilder" target="_blank" rel="noopener noreferrer">Mehmet Aksoy</a>', $html );
		$this->assertStringContainsString( 'href="https://buymeacoffee.com/mehmetaksoy"', $html );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
		$this->assertStringContainsString( 'action=openbuilder_dismiss_support_card', $html );
		$this->assertStringContainsString( '_wpnonce=', $html );
	}

	public function test_dismissing_hides_the_card_for_that_user_only() {
		Support_Card::dismiss( $this->user_id );
		$this->assertFalse( Support_Card::visible( $this->user_id ) );
		$this->assertSame( '', $this->card() );

		$other = wp_insert_user(
			array(
				'user_login' => 'ob_support_other_' . wp_generate_password( 8, false ),
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => 'editor',
			)
		);
		$this->assertTrue( Support_Card::visible( $other ) );
		wp_delete_user( $other );
	}

	public function test_an_empty_donation_address_hides_the_card() {
		add_filter( 'openbuilder/donate_url', '__return_empty_string' );
		$this->assertFalse( Support_Card::visible( $this->user_id ) );
		$this->assertSame( '', $this->card() );
	}

	public function test_nobody_logged_in_sees_no_card() {
		$this->assertFalse( Support_Card::visible( 0 ) );
	}

	public function test_the_dismiss_handler_is_registered() {
		Support_Card::register();
		$this->assertNotFalse( has_action( 'admin_post_' . Support_Card::ACTION, array( Support_Card::class, 'handle_dismiss' ) ) );
	}
}
