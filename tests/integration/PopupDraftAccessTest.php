<?php
/**
 * A draft or private popup referenced from a link is never printed to visitors.
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Module as ThemeBuilder;
use OpenBuilder\Widgets\Popups\Module as Popups;
use PHPUnit\Framework\TestCase;

/**
 * Runs in separate processes: printing a popup location leaves state behind (the REST routes of later tests then answer 404)
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 *
 * Queued popups go through the location printer, which needs a published template.
 */
class PopupDraftAccessTest extends TestCase {

	/**
	 * @var int[]
	 */
	private $posts = array();

	protected function tearDown(): void {
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		$this->posts = array();
		wp_set_current_user( 0 );
	}

	private function popup( $status, $with_conditions ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => $status,
				'post_title'  => 'OBPOPUP ' . $status,
				'post_author' => 1,
			)
		);
		update_post_meta( $id, '_elementor_template_type', 'popup' );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		if ( $with_conditions ) {
			update_post_meta( $id, '_elementor_conditions', array( 'include/general' ) );
		}
		update_post_meta(
			$id,
			'_elementor_data',
			wp_slash(
				wp_json_encode(
					array(
						array(
							'id'       => 'sec1',
							'elType'   => 'container',
							'settings' => array(),
							'elements' => array(
								array(
									'id'         => 'hd12345',
									'elType'     => 'widget',
									'widgetType' => 'heading',
									'settings'   => array( 'title' => 'POPUPSECRET-' . $status ),
									'elements'   => array(),
								),
							),
						),
					)
				)
			)
		);
		$this->posts[] = $id;
		return $id;
	}

	private function printed( $id ) {
		wp_set_current_user( 0 );
		$manager = ThemeBuilder::instance()->get_locations_manager();
		Popups::add_popup_to_location( $id );
		ob_start();
		$manager->do_location( Popups::LOCATION );
		return ob_get_clean();
	}

	public function test_unpublished_popups_are_not_printed_even_with_conditions() {
		foreach ( array( 'draft', 'private', 'pending' ) as $status ) {
			foreach ( array( false, true ) as $conditions ) {
				$id = $this->popup( $status, $conditions );
				$this->assertStringNotContainsString( 'POPUPSECRET-' . $status, $this->printed( $id ), $status . ( $conditions ? ' with conditions' : '' ) );
			}
		}
	}

	public function test_control_published_popup_with_conditions_is_printed() {
		$id = $this->popup( 'publish', true );
		$this->assertStringContainsString( 'POPUPSECRET-publish', $this->printed( $id ) );
	}
}
