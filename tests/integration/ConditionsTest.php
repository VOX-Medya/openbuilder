<?php
/**
 * Display condition tests.
 *
 * @package OpenBuilder
 */

use OpenBuilder\ThemeBuilder\Module;
use PHPUnit\Framework\TestCase;

/**
 * Conditions: parsing, validation, saving and priority.
 */
class ConditionsTest extends TestCase {

	/**
	 * Manager under test.
	 *
	 * @var \OpenBuilder\ThemeBuilder\Conditions\ConditionsManager
	 */
	private $manager;

	protected function setUp(): void {
		if ( ! class_exists( Module::class ) || ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Theme builder not running.' );
		}
		$this->manager = Module::instance()->get_conditions_manager();
	}

	public function test_parse_and_build_round_trip() {
		$parsed = $this->manager->parse_condition( 'include/singular/post/42' );
		$this->assertSame(
			array( 'type' => 'include', 'name' => 'singular', 'sub_name' => 'post', 'sub_id' => '42' ),
			$parsed
		);
		$this->assertSame( 'include/singular/post/42', $this->manager->build_condition( $parsed ) );
		$this->assertSame( 'include/general', $this->manager->build_condition( array( 'type' => 'include', 'name' => 'general', 'sub_name' => '', 'sub_id' => '' ) ) );
		$this->assertSame( 'exclude/archive', $this->manager->build_condition( array( '_id' => 'x1', 'type' => 'exclude', 'name' => 'archive' ) ) );
	}

	public function test_validation() {
		$this->assertTrue( $this->manager->is_valid_condition_string( 'include/general' ) );
		$this->assertTrue( $this->manager->is_valid_condition_string( 'exclude/singular/not_found404' ) );
		$this->assertTrue( $this->manager->is_valid_condition_string( 'include/archive/category/3' ) );
		$this->assertFalse( $this->manager->is_valid_condition_string( 'show/general' ) );
		$this->assertFalse( $this->manager->is_valid_condition_string( 'include/singular/post/abc' ) );
		$this->assertFalse( $this->manager->is_valid_condition_string( 'include/sing ular' ) );
	}

	public function test_core_conditions_are_registered() {
		foreach ( array( 'general', 'archive', 'singular', 'front_page', 'not_found404', 'search', 'author', 'date', 'post', 'page', 'category', 'in_category', 'child_of', 'any_child_of', 'by_author' ) as $name ) {
			$this->assertNotFalse( $this->manager->get_condition( $name ), $name );
		}
	}

	public function test_priority_ranking() {
		$method = new ReflectionMethod( $this->manager, 'get_condition_priority' );
		$method->setAccessible( true );
		$general  = $this->manager->get_condition( 'general' );
		$singular = $this->manager->get_condition( 'singular' );
		$post     = $this->manager->get_condition( 'post' );
		$archive  = $this->manager->get_condition( 'archive' );
		$category = $this->manager->get_condition( 'category' );

		$p_general  = $method->invoke( $this->manager, $general, null, '' );
		$p_singular = $method->invoke( $this->manager, $singular, null, '' );
		$p_posts    = $method->invoke( $this->manager, $singular, $post, '' );
		$p_one_post = $method->invoke( $this->manager, $singular, $post, '42' );
		$p_cat      = $method->invoke( $this->manager, $archive, $category, '3' );

		$this->assertSame( 100, $p_general );
		$this->assertSame( 60, $p_singular );
		$this->assertSame( 20, $p_one_post );
		$this->assertLessThan( $p_singular, $p_posts );
		$this->assertLessThan( $p_posts, $p_one_post );
		$this->assertLessThan( $p_general, $p_cat );
	}

	public function test_specific_post_template_wins() {
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}

		$this->go_to( get_permalink( $ids['post2'] ) );
		$templates = array_keys( $this->manager->get_location_templates( 'single' ) );
		$this->assertSame( $ids['templates']['single-special'], $templates[0] );

		$this->go_to( get_permalink( $ids['post1'] ) );
		$templates = array_keys( $this->manager->get_location_templates( 'single' ) );
		$this->assertSame( $ids['templates']['single-post'], $templates[0] );

		$this->go_to( get_permalink( $ids['built'] ) );
		$this->assertSame( array(), array_keys( $this->manager->get_location_templates( 'single' ) ), 'Excluded page gets no single template.' );

		$this->go_to( get_permalink( $ids['page2'] ) );
		$headers = array_keys( $this->manager->get_location_templates( 'header' ) );
		$this->assertSame( $ids['templates']['header-page'], $headers[0] );
	}

	public function test_save_writes_shared_format() {
		$ids = get_option( 'ob_parity_ids' );
		if ( ! $ids ) {
			$this->markTestSkipped( 'Parity fixtures not loaded.' );
		}
		$id     = $ids['templates']['404'];
		$before = get_post_meta( $id, '_elementor_conditions', true );

		$this->assertTrue( $this->manager->save_conditions( $id, array( array( 'type' => 'include', 'name' => 'singular', 'sub_name' => 'not_found404' ), 'bogus/thing' ) ) );
		$this->assertSame( array( 'include/singular/not_found404' ), get_post_meta( $id, '_elementor_conditions', true ) );
		$index = get_option( 'elementor_pro_theme_builder_conditions' );
		$this->assertSame( array( 'include/singular/not_found404' ), $index['single'][ $id ] );

		update_post_meta( $id, '_elementor_conditions', $before );
		$this->manager->get_cache()->regenerate();
	}

	/**
	 * Runs the main query for a URL.
	 *
	 * @param string $url URL.
	 */
	private function go_to( $url ) {
		global $wp, $wp_query, $wp_the_query;
		$path                   = wp_parse_url( $url, PHP_URL_PATH );
		$_SERVER['REQUEST_URI'] = $path;
		$wp                     = new WP();
		$wp_the_query           = new WP_Query();
		$wp_query               = $wp_the_query;
		$wp->main();
		$this->manager->clear_location_cache();
	}
}
