<?php
/**
 * The Dynamic Tags display condition lists the site's custom fields.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Effects\Display_Conditions;
use PHPUnit\Framework\TestCase;

/**
 * Post meta keys and ACF / Secure Custom Fields field names are offered, as in the premium add-on.
 */
class DisplayConditionsCustomFieldsTest extends TestCase {

	/**
	 * Posts made by the test.
	 *
	 * @var int[]
	 */
	private $posts = array();

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
	}

	public function test_lists_meta_keys_and_field_names_but_not_private_keys() {
		$page          = wp_insert_post( array( 'post_title' => 'ob-dc-cf', 'post_type' => 'page', 'post_status' => 'draft' ) );
		$this->posts[] = $page;
		update_post_meta( $page, 'ob_dc_visible_key', 'x' );
		update_post_meta( $page, '_ob_dc_private_key', 'x' );

		$field         = wp_insert_post( array( 'post_title' => 'Capacity', 'post_excerpt' => 'ob_dc_scf_field', 'post_type' => 'acf-field', 'post_status' => 'publish' ) );
		$this->posts[] = $field;

		$keys = Display_Conditions::custom_field_keys();

		$this->assertContains( 'ob_dc_visible_key', $keys );
		$this->assertContains( 'ob_dc_scf_field', $keys );
		$this->assertNotContains( '_ob_dc_private_key', $keys );
		$this->assertSame( count( $keys ), count( array_unique( $keys ) ) );
	}
}
