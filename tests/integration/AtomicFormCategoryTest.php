<?php
/**
 * The atomic form category is added when Elementor has not registered it.
 *
 * @package OpenBuilder
 */

use OpenBuilder\Support\Categories;
use OpenBuilder\Widgets\Forms\Atomic\Module as Atomic_Forms;
use PHPUnit\Framework\TestCase;

/**
 * Elementor 4.0.0 registers `atomic-form` only with Pro installed.
 */
class AtomicFormCategoryTest extends TestCase {

	/**
	 * A stand-in elements manager with the given categories.
	 *
	 * @param array $existing Categories already registered.
	 * @return object
	 */
	private function manager( array $existing ) {
		return new class( $existing ) {
			/**
			 * Categories.
			 *
			 * @var array
			 */
			public $categories;

			/**
			 * Constructor.
			 *
			 * @param array $existing Categories.
			 */
			public function __construct( $existing ) {
				$this->categories = $existing;
			}

			/**
			 * Registered categories.
			 *
			 * @return array
			 */
			public function get_categories() {
				return $this->categories;
			}

			/**
			 * Adds a category.
			 *
			 * @param string $name Name.
			 * @param array  $args Args.
			 */
			public function add_category( $name, $args ) {
				$this->categories[ $name ] = $args;
			}
		};
	}

	public function test_adds_the_category_when_missing() {
		if ( ! Atomic_Forms::is_active() ) {
			$this->markTestSkipped( 'Atomic forms are not active on this site.' );
		}
		$manager = $this->manager( array() );
		Categories::add_categories( $manager );
		$this->assertArrayHasKey( 'atomic-form', $manager->categories );
	}

	public function test_keeps_elementors_own_category() {
		$own     = array( 'title' => 'Elementor', 'hideIfEmpty' => true );
		$manager = $this->manager( array( 'atomic-form' => $own ) );
		Categories::add_categories( $manager );
		$this->assertSame( $own, $manager->categories['atomic-form'] );
	}
}
