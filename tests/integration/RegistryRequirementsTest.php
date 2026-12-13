<?php
/**
 * Widgets whose Elementor parent class is missing are skipped, not loaded.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Widgets\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Older Elementor versions lack some base classes. Loading a widget class
 * whose parent is missing is a fatal error, so the registry checks first.
 */
class RegistryRequirementsTest extends TestCase {

	/**
	 * Class names the autoloader was asked for.
	 *
	 * @var string[]
	 */
	private $requested = array();

	/**
	 * Autoloader that only records.
	 *
	 * @var callable
	 */
	private $spy;

	protected function setUp(): void {
		$this->spy = function ( $class ) {
			$this->requested[] = $class;
		};
		spl_autoload_register( $this->spy );
	}

	protected function tearDown(): void {
		spl_autoload_unregister( $this->spy );
		remove_all_filters( 'openbuilder/widgets/families' );
		Registry::reset();
	}

	public function test_widget_with_missing_parent_is_never_loaded() {
		$family = array(
			'requires' => array( 'ObTest\\Needs_' => 'ObTest\\Missing_Elementor_Base' ),
		);

		$this->assertFalse( Registry::requirements_met( $family, 'ObTest\\Needs_Widget' ) );
		$this->assertNotContains( 'ObTest\\Needs_Widget', $this->requested );
	}

	public function test_widget_with_existing_parent_or_other_prefix_is_allowed() {
		$family = array(
			'requires' => array( 'ObTest\\Needs_' => '\\stdClass' ),
		);

		$this->assertTrue( Registry::requirements_met( $family, 'ObTest\\Needs_Widget' ) );
		$this->assertTrue( Registry::requirements_met( $family, 'ObTest\\Other_Widget' ) );
		$this->assertTrue( Registry::requirements_met( array(), 'ObTest\\Needs_Widget' ) );
	}

	public function test_unregistered_control_type_blocks_the_widget() {
		$family = array(
			'requires' => array( 'ObTest\\' => 'control:ob-test-no-such-control' ),
		);

		$this->assertFalse( Registry::requirements_met( $family, 'ObTest\\Widget' ) );
	}

	public function test_register_widgets_skips_without_loading_the_class() {
		add_filter(
			'openbuilder/widgets/families',
			function ( $families ) {
				$families = array(); // Only the family under test.
				$families['obtest'] = array(
					'widgets'  => array( 'ob-test' => 'ObTest\\Needs_Widget' ),
					'styles'   => array(),
					'scripts'  => array(),
					'boot'     => array(),
					'requires' => array( 'ObTest\\Needs_' => 'ObTest\\Missing_Elementor_Base' ),
				);
				return $families;
			}
		);
		Registry::reset();

		$manager = $this->getMockBuilder( \stdClass::class )->addMethods( array( 'register' ) )->getMock();
		$manager->expects( $this->never() )->method( 'register' );
		( new Registry() )->register_widgets( $manager );

		$this->assertNotContains( 'ObTest\\Needs_Widget', $this->requested );
	}
}
