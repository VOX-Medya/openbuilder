<?php
/**
 * Custom code snippets in kit exports, imports and reverts.
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Kit\Components\CustomCode\Component as CustomCodeComponent;
use OpenBuilder\ThemeBuilder\Kit\Components\Export_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Import_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Manager;
use OpenBuilder\ThemeBuilder\Kit\Components\Registry;
use OpenBuilder\ThemeBuilder\Kit\Components\Revert_Runner;
use OpenBuilder\ThemeBuilder\Kit\Components\Selection;
use OpenBuilder\Widgets\Effects\Custom_Code;
use PHPUnit\Framework\TestCase;

/**
 * Custom code component of the kit.
 */
class KitCustomCodeTest extends TestCase {

	/**
	 * Temporary kit folders.
	 *
	 * @var string[]
	 */
	private $dirs = array();

	/**
	 * Users to delete.
	 *
	 * @var int[]
	 */
	private $users = array();

	protected function setUp(): void {
		if ( ! class_exists( '\\OpenBuilder\\Widgets\\Effects\\Custom_Code' ) ) {
			$this->markTestSkipped( 'There is no Custom Code module here.' );
		}
		if ( ! did_action( 'elementor/init' ) || ! class_exists( '\\Elementor\\App\\Modules\\ImportExportCustomization\\Module' ) ) {
			$this->markTestSkipped( 'Elementor or the kit module is not running.' );
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$this->markTestSkipped( 'The premium add-on is active.' );
		}
		if ( ! post_type_exists( Custom_Code::CPT ) ) {
			$this->markTestSkipped( 'Custom code is off.' );
		}
		wp_set_current_user( 1 );
		delete_user_meta( 1, Selection::META_KEY );
		// Components of other packages must not take part here.
		add_filter( 'openbuilder/kit/components', array( $this, 'only_custom_code' ), 99 );
		Registry::reset();
	}

	/**
	 * Keeps the custom code component only.
	 *
	 * @param array $components Components.
	 * @return array
	 */
	public function only_custom_code( $components ) {
		return array_values(
			array_filter(
				(array) $components,
				static function ( $component ) {
					return $component instanceof CustomCodeComponent;
				}
			)
		);
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_title LIKE 'obk04 %' OR post_name LIKE 'obk04-%'" ) as $id ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_delete_post( (int) $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
		remove_all_filters( 'user_has_cap' );
		remove_filter( 'openbuilder/kit/components', array( $this, 'only_custom_code' ), 99 );
		delete_user_meta( 1, Selection::META_KEY );
		Registry::reset();
		wp_set_current_user( 0 );
		$compat = \OpenBuilder\Plugin::instance()->compat();
		if ( $compat && $compat->has_theme_builder() ) {
			\OpenBuilder\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
		}
	}

	private function remove_dir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( scandir( $dir ) as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			unlink( $dir . '/' . $entry );
		}
		rmdir( $dir );
	}

	/**
	 * Creates a published snippet.
	 *
	 * @param string $title    Title.
	 * @param string $code     Code.
	 * @param string $location Location.
	 * @param int    $priority Priority.
	 * @param array  $conds    Condition strings.
	 * @return int
	 */
	private function snippet( $title, $code, $location = Custom_Code::LOCATION_HEAD, $priority = 1, array $conds = array() ) {
		$id = wp_insert_post(
			array(
				'post_type'   => Custom_Code::CPT,
				'post_status' => 'publish',
				'post_title'  => $title,
			)
		);
		update_post_meta( $id, '_elementor_code', wp_slash( $code ) );
		update_post_meta( $id, '_elementor_location', $location );
		update_post_meta( $id, '_elementor_priority', (string) $priority );
		update_post_meta( $id, '_elementor_template_type', Custom_Code::DOCUMENT_TYPE );
		if ( $conds ) {
			update_post_meta( $id, '_elementor_conditions', $conds );
		}
		return $id;
	}

	/**
	 * Exports with the explicit choice and writes the kit to a folder.
	 *
	 * @param string $session Session ID of the import that will read it.
	 * @param array  $custom  Extra `customization` of the export.
	 * @return array Import runner data.
	 */
	private function kit( $session, array $custom = array() ) {
		$data   = array(
			'include'       => array( 'settings' ),
			'customization' => array_replace_recursive( array( 'openbuilder' => array( 'components' => array( 'custom-code' => true ) ) ), $custom ),
		);
		$result = ( new Export_Runner() )->export( $data );

		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-code-' . wp_generate_uuid4();
		mkdir( $dir, 0777, true );
		$this->dirs[] = $dir;

		// The test site holds snippets of other work: only this test's go into the kit.
		$manifest = array();
		foreach ( $result['files'] as $file ) {
			$mine = array_values(
				array_filter(
					$file['data'],
					static function ( $item ) {
						return 0 === strpos( $item['post_title'], 'obk04 ' );
					}
				)
			);
			file_put_contents( $dir . '/' . $file['path'] . '.json', wp_json_encode( $mine ) );
		}
		foreach ( $result['manifest'] as $entry ) {
			if ( isset( $entry['custom-code'] ) ) {
				$entry['custom-code'] = array_filter(
					$entry['custom-code'],
					static function ( $row ) {
						return 0 === strpos( $row['post_title'], 'obk04 ' );
					}
				);
			}
			$manifest += $entry;
		}
		return array(
			'session_id'               => $session,
			'include'                  => array( 'settings' ),
			'manifest'                 => $manifest,
			'extracted_directory_path' => $dir . '/',
			'customization'            => $data['customization'],
		);
	}

	/**
	 * Replaces the kit file with hand written snippets.
	 *
	 * @param string $session Session ID.
	 * @param array  $items   Entries.
	 * @return array Import runner data.
	 */
	private function raw_kit( $session, array $items ) {
		$dir = trailingslashit( get_temp_dir() ) . 'ob-kit-code-' . wp_generate_uuid4();
		mkdir( $dir, 0777, true );
		$this->dirs[] = $dir;
		file_put_contents( $dir . '/custom-code.json', wp_json_encode( $items ) );
		return array(
			'session_id'               => $session,
			'include'                  => array( 'settings' ),
			'manifest'                 => array( 'custom-code' => array( 1 => array( 'post_title' => 'x' ) ) ),
			'extracted_directory_path' => $dir . '/',
			'customization'            => array( 'openbuilder' => array( 'components' => array( 'custom-code' => true ) ) ),
		);
	}

	private function snippets( $like ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_title LIKE %s ORDER BY ID", Custom_Code::CPT, $like ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private function remove_all( $like ) {
		foreach ( $this->snippets( $like ) as $id ) {
			wp_delete_post( $id, true );
		}
	}

	/**
	 * Post IDs the conditions index lists for a location.
	 *
	 * @param object $builder  Theme builder module.
	 * @param string $location Location.
	 * @return int[]
	 */
	private function indexed( $builder, $location ) {
		return array_map( 'intval', array_keys( (array) $builder->get_conditions_manager()->get_cache()->get_by_location( $location ) ) );
	}

	private function theme_builder() {
		$compat = \OpenBuilder\Plugin::instance()->compat();
		return $compat && $compat->has_theme_builder() ? \OpenBuilder\ThemeBuilder\Module::instance() : null;
	}

	public function test_only_an_explicit_choice_switches_it_on() {
		$component = Registry::get( 'custom-code' );
		$this->assertNotNull( $component );
		$this->assertTrue( $component->requires_explicit_selection( 'export' ) );
		$this->assertTrue( $component->requires_explicit_selection( 'import' ) );
		$this->assertSame( 'customCode', $component->get_flag() );
		$this->assertSame( 'settings', $component->get_group() );

		$stock = array( 'include' => array( 'settings' ) );
		$this->assertFalse( Selection::is_active( $component, $stock, 'export' ) );
		$this->assertFalse( Selection::is_active( $component, $stock, 'import' ) );

		// The stock screens' flag does not switch code on.
		$pro = $stock + array( 'customization' => array( 'settings' => array( 'customCode' => true ) ) );
		$this->assertFalse( Selection::is_active( $component, $pro, 'export' ) );
		$this->assertFalse( Selection::is_active( $component, $pro, 'import' ) );

		$own = $stock + array( 'customization' => array( 'openbuilder' => array( 'components' => array( 'custom-code' => true ) ) ) );
		$this->assertTrue( Selection::is_active( $component, $own, 'export' ) );
		$this->assertTrue( Selection::is_active( $component, $own, 'import' ) );

		Selection::save( 1, array( 'import' => array( 'custom-code' => true ) ) );
		$this->assertTrue( Selection::is_active( $component, $stock, 'import' ) );
		$this->assertFalse( Selection::is_active( $component, $stock, 'export' ) );
		$off = $own + array();
		$off['customization']['openbuilder']['components']['custom-code'] = false;
		$this->assertFalse( Selection::is_active( $component, $off, 'import' ), 'An explicit no wins over the saved choice.' );
	}

	public function test_export_without_the_explicit_choice_leaves_code_out_and_says_so() {
		$this->snippet( 'obk04 secret', '<!-- obk04 secret -->' );

		$result = ( new Export_Runner() )->export( array( 'include' => array( 'settings' ) ) );
		$this->assertSame( array(), array_column( $result['files'], 'path' ) );
		$info = array();
		foreach ( $result['manifest'] as $entry ) {
			$this->assertArrayNotHasKey( 'custom-code', $entry );
			if ( isset( $entry[ Manager::MANIFEST_KEY ] ) ) {
				$info = $entry[ Manager::MANIFEST_KEY ];
			}
		}
		$this->assertSame( array( 'custom-code' => false ), $info['components'] );

		// An explicit "no" is recorded the same way.
		$data = array(
			'include'       => array( 'settings' ),
			'customization' => array( 'openbuilder' => array( 'components' => array( 'custom-code' => false ) ) ),
		);
		$this->assertSame( array(), array_column( ( new Export_Runner() )->export( $data )['files'], 'path' ) );
	}

	public function test_export_carries_code_location_priority_options_and_conditions_of_published_snippets_only() {
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'obk04 page',
				'post_name'   => 'obk04-page',
			)
		);
		$a    = $this->snippet( 'obk04 head five', '<meta name="obk04-head-5">', Custom_Code::LOCATION_HEAD, 5 );
		$b    = $this->snippet( 'obk04 body start', '<i id="obk04-start"></i>', Custom_Code::LOCATION_BODY_START, 2, array( 'include/general' ) );
		update_post_meta( $b, '_elementor_extra_options', array( 'ensure_jquery', 'bogus' ) );
		$c = $this->snippet( 'obk04 body end', '<i id="obk04-end"></i>', Custom_Code::LOCATION_BODY_END, 1, array( 'include/singular/page/' . $page ) );
		$d = $this->snippet( 'obk04 hidden draft', '<i id="obk04-draft"></i>' );
		wp_update_post(
			array(
				'ID'          => $d,
				'post_status' => 'draft',
			)
		);

		$data  = $this->kit( 'obkit-k4a' );
		$items = json_decode( file_get_contents( $data['extracted_directory_path'] . 'custom-code.json' ), true );
		$items = array_values(
			array_filter(
				$items,
				static function ( $item ) {
					return 0 === strpos( $item['post_title'], 'obk04 ' );
				}
			)
		);
		$this->assertSame( array( 'obk04 head five', 'obk04 body start', 'obk04 body end' ), array_column( $items, 'post_title' ), 'The draft stays out.' );

		$this->assertSame( '<meta name="obk04-head-5">', $items[0]['code'] );
		$this->assertSame( $items[0]['code'], $items[0]['post_content'], 'Pro reads post_content.' );
		$this->assertSame( 5, $items[0]['priority'] );
		$this->assertSame( Custom_Code::LOCATION_BODY_START, $items[1]['location'] );
		$this->assertSame( array( 'ensure_jquery' ), $items[1]['extra_options'] );
		$this->assertSame( array( 'include/general' ), $items[1]['conditions'] );
		$this->assertSame( array( 'include/singular/page/' . $page ), $items[2]['conditions'] );
		if ( $this->theme_builder() ) {
			$this->assertSame( 'obk04-page', $items[2]['ob_conditions'][0]['ref']['slug'], 'The page is named by its slug.' );
		}
		$this->assertArrayHasKey( 'custom-code', $data['manifest'] );
		$this->assertArrayNotHasKey( 'code', $data['manifest']['custom-code'][ $a ], 'The manifest keeps no code.' );
		$this->assertSame( 'obk04 head five', $data['manifest']['custom-code'][ $a ]['post_title'] );
		$this->assertSame( array( 'custom-code' => true ), json_decode( wp_json_encode( $data['manifest'][ Manager::MANIFEST_KEY ]['components'] ), true ) );
		unset( $c );
	}

	public function test_import_with_publish_remaps_conditions_keeps_order_and_reverts_by_session() {
		$builder = $this->theme_builder();
		if ( ! $builder ) {
			$this->markTestSkipped( 'The theme builder is off.' );
		}
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'obk04 page',
				'post_name'   => 'obk04-page',
			)
		);
		$this->snippet( 'obk04 head five', '<meta name="obk04-head-5">', Custom_Code::LOCATION_HEAD, 5 );
		$this->snippet( 'obk04 head one', '<meta name="obk04-head-1">', Custom_Code::LOCATION_HEAD, 1 );
		$this->snippet( 'obk04 body start', '<i id="obk04-start"></i>', Custom_Code::LOCATION_BODY_START, 2 );
		$this->snippet( 'obk04 body end', '<i id="obk04-end"></i>', Custom_Code::LOCATION_BODY_END, 1, array( 'include/singular/page/' . $page ) );

		$data = $this->kit( 'obkit-k4b', array( 'openbuilder' => array( 'customCode' => array( 'publish' => true ) ) ) );

		// Another site: the snippets are gone and the page has a new ID.
		$this->remove_all( 'obk04 %' );
		wp_delete_post( $page, true );
		$new_page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'obk04 page',
				'post_name'   => 'obk04-page',
			)
		);
		$this->assertNotSame( $page, $new_page );

		$runner = new Import_Runner();
		$result = $runner->import( $data, array() );
		$this->assertSame( 'imported', $result[ Manager::RUNNER_NAME ]['components']['custom-code']['status'] );
		$summary = $result[ Manager::RUNNER_NAME ]['components']['custom-code']['summary'];
		$this->assertSame( 4, $summary['Snippets imported'] );
		$this->assertSame( 4, $summary['Published'] );

		$ids = $this->snippets( 'obk04 %' );
		$this->assertCount( 4, $ids );
		$this->assertCount( 4, $result['content']['openbuilder-custom-code']['succeed'], 'The ID map is reported.' );
		foreach ( $ids as $id ) {
			$this->assertSame( 'publish', get_post_status( $id ) );
			$this->assertSame( 'obkit-k4b', get_post_meta( $id, '_elementor_import_session_id', true ) );
			$this->assertSame( Custom_Code::DOCUMENT_TYPE, get_post_meta( $id, '_elementor_template_type', true ) );
		}

		// Order inside a location: priority, then ID. Only the unconditioned snippets here.
		$heads = array_map( 'get_the_title', wp_list_pluck( Custom_Code::snippets( Custom_Code::LOCATION_HEAD ), 'ID' ) );
		$this->assertSame( array( 'obk04 head one', 'obk04 head five' ), array_values( array_filter( $heads, static function ( $t ) {
			return 0 === strpos( $t, 'obk04 ' );
		} ) ) );

		$end = $this->snippets( 'obk04 body end' )[0];
		$this->assertSame( array( 'include/singular/page/' . $new_page ), get_post_meta( $end, '_elementor_conditions', true ), 'Remapped to the new page.' );
		$this->assertSame( '<i id="obk04-end"></i>', get_post_meta( $end, '_elementor_code', true ) );

		// The conditions index knows the new snippet.
		$this->assertContains( $end, $this->indexed( $builder, Custom_Code::LOCATION_BODY_END ) );

		// Revert takes away this session's snippets and refreshes the index.
		$bystander = $this->snippet( 'obk04 bystander', '<!-- bystander -->' );
		$session   = array(
			'session_id' => 'obkit-k4b',
			'runners'    => array( Manager::RUNNER_NAME => $runner->get_import_session_metadata() ),
		);
		( new Revert_Runner() )->revert( $session );
		$this->assertSame( array( $bystander ), $this->snippets( 'obk04 %' ) );
		$this->assertNotContains( $end, $this->indexed( $builder, Custom_Code::LOCATION_BODY_END ) );
	}

	public function test_import_without_the_publish_request_makes_drafts_that_print_nowhere() {
		$this->snippet( 'obk04 loud', '<script>window.obk04=1</script>' );
		$data = $this->kit( 'obkit-k4c' );
		$this->remove_all( 'obk04 %' );

		( new Import_Runner() )->import( $data, array() );
		$ids = $this->snippets( 'obk04 %' );
		$this->assertCount( 1, $ids );
		$this->assertSame( 'draft', get_post_status( $ids[0] ) );
		$this->assertSame( '<script>window.obk04=1</script>', get_post_meta( $ids[0], '_elementor_code', true ), 'An importer who may post unfiltered HTML keeps the code.' );
		$this->assertNotContains( $ids[0], wp_list_pluck( Custom_Code::snippets( Custom_Code::LOCATION_HEAD ), 'ID' ) );
	}

	public function test_an_importer_without_unfiltered_html_gets_drafts_with_filtered_code_even_when_asking_to_publish() {
		$this->snippet( 'obk04 loud', '<b>ok</b><script>window.obk04=1</script>' );
		$data = $this->kit( 'obkit-k4d', array( 'openbuilder' => array( 'customCode' => array( 'publish' => true ) ) ) );
		$this->remove_all( 'obk04 %' );

		add_filter(
			'user_has_cap',
			static function ( $caps ) {
				$caps['unfiltered_html'] = false;
				return $caps;
			}
		);
		wp_set_current_user( 1 );
		$this->assertFalse( current_user_can( 'unfiltered_html' ) );

		$result = ( new Import_Runner() )->import( $data, array() );
		$this->assertSame( 1, $result[ Manager::RUNNER_NAME ]['components']['custom-code']['summary']['Code changed by the HTML filter'] );
		$ids = $this->snippets( 'obk04 %' );
		$this->assertCount( 1, $ids );
		$this->assertSame( 'draft', get_post_status( $ids[0] ) );
		$code = get_post_meta( $ids[0], '_elementor_code', true );
		$this->assertStringContainsString( '<b>ok</b>', $code );
		$this->assertStringNotContainsString( '<script', $code );
	}

	public function test_a_user_who_may_not_manage_options_imports_nothing() {
		$this->snippet( 'obk04 loud', '<i></i>' );
		$data = $this->kit( 'obkit-k4e' );
		$this->remove_all( 'obk04 %' );

		$editor = wp_insert_user(
			array(
				'user_login' => 'obk04editor',
				'user_pass'  => wp_generate_password(),
				'user_email' => 'obk04editor@example.invalid',
				'role'       => 'editor',
			)
		);
		$this->assertIsInt( $editor );
		$this->users[] = $editor;
		wp_set_current_user( $editor );

		$out = Manager::import( $data, array() );
		$this->assertSame( 'skipped', $out['result'][ Manager::RUNNER_NAME ]['components']['custom-code']['status'] );
		$this->assertSame( array(), $this->snippets( 'obk04 %' ) );
	}

	public function test_a_condition_that_cannot_be_restored_keeps_the_snippet_a_draft_and_does_not_widen_it() {
		if ( ! $this->theme_builder() ) {
			$this->markTestSkipped( 'The theme builder is off.' );
		}
		$page = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'obk04 gone',
				'post_name'   => 'obk04-gone',
			)
		);
		$this->snippet( 'obk04 limited', '<i id="obk04-limited"></i>', Custom_Code::LOCATION_HEAD, 1, array( 'include/singular/page/' . $page ) );
		$data = $this->kit( 'obkit-k4f', array( 'openbuilder' => array( 'customCode' => array( 'publish' => true ) ) ) );
		$this->remove_all( 'obk04 %' );
		wp_delete_post( $page, true );

		$runner = new Import_Runner();
		$result = $runner->import( $data, array() );
		$this->assertSame( 'imported', $result[ Manager::RUNNER_NAME ]['components']['custom-code']['status'] );
		$ids = $this->snippets( 'obk04 %' );
		$this->assertCount( 1, $ids );
		$this->assertSame( 'draft', get_post_status( $ids[0] ), 'It would run on every page.' );
		$this->assertEmpty( get_post_meta( $ids[0], '_elementor_conditions', true ) );

		$notes = $runner->get_import_session_metadata();
		$held  = $notes['components']['custom-code']['extra']['held'];
		$this->assertSame( $ids[0], $held[0]['id'] );
		$this->assertStringContainsString( 'not on this site', $held[0]['reason'] );
	}

	public function test_a_snippet_with_the_same_title_is_left_alone_and_survives_a_revert() {
		$mine = $this->snippet( 'obk04 twin', '<!-- mine -->' );
		$data = $this->kit( 'obkit-k4g', array( 'openbuilder' => array( 'customCode' => array( 'publish' => true ) ) ) );

		$runner = new Import_Runner();
		$result = $runner->import( $data, array() );
		$this->assertSame( array( 'Already on this site, left unchanged' => 1 ), $result[ Manager::RUNNER_NAME ]['components']['custom-code']['summary'] );
		$this->assertSame( array( $mine ), $this->snippets( 'obk04 %' ), 'Nothing new.' );
		$this->assertSame( '<!-- mine -->', get_post_meta( $mine, '_elementor_code', true ) );
		$this->assertSame( '', (string) get_post_meta( $mine, '_elementor_import_session_id', true ), 'Not tagged: a revert cannot take it.' );

		$notes = $runner->get_import_session_metadata();
		$this->assertSame( array(), $notes['components']['custom-code']['created'] );
		( new Revert_Runner() )->revert(
			array(
				'session_id' => 'obkit-k4g',
				'runners'    => array( Manager::RUNNER_NAME => $notes ),
			)
		);
		$this->assertNotNull( get_post( $mine ) );

		// A draft with the title counts too.
		wp_update_post(
			array(
				'ID'          => $mine,
				'post_status' => 'draft',
			)
		);
		( new Import_Runner() )->import( $data, array() );
		$this->assertSame( array( $mine ), $this->snippets( 'obk04 %' ) );
	}

	public function test_a_kit_from_the_premium_add_on_imports_as_a_draft_and_unenforceable_rules_hold_it_back() {
		$data   = $this->raw_kit(
			'obkit-k4h',
			array(
				array(
					'ID'           => 41,
					'post_title'   => 'obk04 pro plain',
					'post_content' => '<i id="obk04-pro"></i>',
					'post_status'  => 'publish',
					'location'     => 'elementor_body_end',
					'priority'     => '3',
					'conditions'   => array( 'include/general' ),
				),
				array(
					'ID'           => 42,
					'post_title'   => 'obk04 pro mobile only',
					'post_content' => '<i id="obk04-mobile"></i>',
					'post_status'  => 'publish',
					'location'     => 'elementor_head',
					'priority'     => '1',
					'device_mode'  => 'mobile',
				),
			)
		);
		$data['customization']['openbuilder']['customCode'] = array( 'publish' => true );

		$runner = new Import_Runner();
		$result = $runner->import( $data, array() );
		$this->assertSame( 'imported', $result[ Manager::RUNNER_NAME ]['components']['custom-code']['status'] );

		$plain  = $this->snippets( 'obk04 pro plain' )[0];
		$mobile = $this->snippets( 'obk04 pro mobile only' )[0];
		$this->assertSame( '<i id="obk04-pro"></i>', get_post_meta( $plain, '_elementor_code', true ) );
		$this->assertSame( Custom_Code::LOCATION_BODY_END, get_post_meta( $plain, '_elementor_location', true ) );
		$this->assertSame( '3', get_post_meta( $plain, '_elementor_priority', true ) );
		$this->assertSame( 'publish', get_post_status( $plain ) );
		$this->assertSame( 'draft', get_post_status( $mobile ), 'Printing everywhere would break the device rule.' );
		$this->assertSame( array( 41 => $plain, 42 => $mobile ), array_map( 'intval', $result['content']['openbuilder-custom-code']['succeed'] ) );
	}

	public function test_a_damaged_kit_file_is_refused_before_anything_is_written() {
		$bad = array(
			array(
				'post_title'   => 'obk04 fine',
				'post_content' => '<i></i>',
			),
			array(
				'post_title'   => 'obk04 odd place',
				'post_content' => '<i></i>',
				'location'     => 'elementor_nowhere',
			),
		);
		$data   = $this->raw_kit( 'obkit-k4i', $bad );
		$result = ( new Import_Runner() )->import( $data, array() );
		$this->assertSame( 'failed', $result[ Manager::RUNNER_NAME ]['components']['custom-code']['status'] );
		$this->assertSame( array(), $this->snippets( 'obk04 %' ) );

		foreach ( array( 'not a list', array( 'a' => 1 ), array( array( 'post_title' => '' , 'post_content' => 'x' ) ), array( array( 'post_title' => 'obk04 no code' ) ), array( 'x' ) ) as $index => $content ) {
			$data = $this->raw_kit( 'obkit-k4j' . $index, array() );
			file_put_contents( $data['extracted_directory_path'] . 'custom-code.json', is_string( $content ) ? $content : wp_json_encode( $content ) );
			$result = ( new Import_Runner() )->import( $data, array() );
			$this->assertSame( 'failed', $result[ Manager::RUNNER_NAME ]['components']['custom-code']['status'], 'Case ' . $index );
		}
		$this->assertSame( array(), $this->snippets( 'obk04 %' ) );
	}

	public function test_priority_is_clamped_and_unknown_options_are_dropped_on_import() {
		$data = $this->raw_kit(
			'obkit-k4k',
			array(
				array(
					'post_title'    => 'obk04 clamp',
					'code'          => '<i></i>',
					'priority'      => 99,
					'extra_options' => array( 'ensure_jquery', 'evil' ),
				),
			)
		);
		( new Import_Runner() )->import( $data, array() );
		$id = $this->snippets( 'obk04 clamp' )[0];
		$this->assertSame( '10', get_post_meta( $id, '_elementor_priority', true ) );
		$this->assertSame( array( 'ensure_jquery' ), get_post_meta( $id, '_elementor_extra_options', true ) );
		$this->assertSame( Custom_Code::LOCATION_HEAD, get_post_meta( $id, '_elementor_location', true ) );
		$this->assertSame( 'draft', get_post_status( $id ) );
	}
}
