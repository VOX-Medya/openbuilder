<?php
/**
 * Experiment metadata, defaults and gating of the four premium experiments.
 *
 * Nothing here writes an experiment setting: saved states and the install history are simulated
 * with `pre_option_*` filters, and each case runs on its own experiments manager.
 *
 * @package OpenBuilder
 */

use Elementor\Core\Experiments\Manager;
use OpenBuilder\Compat\Experiments;
use PHPUnit\Framework\TestCase;

/**
 * Old site, fresh site, disabled container and disabled atomic widgets.
 */
class ExperimentParityTest extends TestCase {

	/**
	 * Simulated option values.
	 *
	 * @var array
	 */
	private $options = array();

	/**
	 * The live manager.
	 *
	 * @var mixed
	 */
	private $live;

	/**
	 * Policy option before the test.
	 *
	 * @var mixed
	 */
	private $policy;

	/**
	 * Option filters added by the test, by option name.
	 *
	 * @var callable[]
	 */
	private $callbacks = array();

	protected function setUp(): void {
		if ( ! class_exists( Experiments::class ) || ! did_action( 'elementor/init' ) ) {
			$this->markTestSkipped( 'Elementor is not loaded.' );
		}
		$this->live    = \Elementor\Plugin::$instance->experiments;
		$this->policy  = get_option( Experiments::POLICY_OPTION, null );
		$this->options = array();
	}

	protected function tearDown(): void {
		\Elementor\Plugin::$instance->experiments = $this->live;
		foreach ( $this->callbacks as $name => $callback ) {
			remove_filter( 'pre_option_' . $name, $callback );
		}
		$this->callbacks = array();
		remove_all_filters( 'openbuilder/experiments/policy' );
		null === $this->policy ? delete_option( Experiments::POLICY_OPTION ) : update_option( Experiments::POLICY_OPTION, $this->policy );
		delete_option( 'openbuilder_oba_x01_footprint' );
		$this->options = array();
	}

	public function simulated( $pre, $option = '' ) {
		return array_key_exists( $option, $this->options ) ? $this->options[ $option ] : $pre;
	}

	private function simulate( $option, $value ) {
		if ( ! array_key_exists( $option, $this->options ) ) {
			$this->callbacks[ $option ] = function ( $pre ) use ( $option ) {
				return $this->simulated( $pre, $option );
			};
			add_filter( 'pre_option_' . $option, $this->callbacks[ $option ] );
		}
		$this->options[ $option ] = $value;
	}

	/**
	 * A manager with the features of one case.
	 *
	 * @param string      $policy  `legacy` or `fresh`.
	 * @param string|null $install Version Elementor was installed with, or null for an old site.
	 * @param array       $states  Saved states by experiment name.
	 * @return Manager
	 */
	private function manager( $policy, $install, array $states = array() ) {
		$this->simulate( 'elementor_install_history', null === $install ? array( '2.0.0' => 1 ) : array( $install => time() ) );
		foreach ( $states as $name => $state ) {
			$this->simulate( 'elementor_experiment-' . $name, $state );
		}
		// The site's own hook would register the features with the site's policy: the case brings its own.
		global $wp_filter;
		$hook  = 'elementor/experiments/default-features-registered';
		$saved = isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ] : null;
		unset( $wp_filter[ $hook ] );
		$manager = new Manager();
		if ( null !== $saved ) {
			$wp_filter[ $hook ] = $saved;
		}
		foreach ( Experiments::definitions( $policy ) as $definition ) {
			$manager->add_feature( $definition );
		}
		return $manager;
	}

	private static function states( Manager $manager ) {
		$out = array();
		foreach ( Experiments::NAMES as $name ) {
			$out[ $name ] = $manager->is_feature_active( $name );
		}
		return $out;
	}

	public function test_all_four_names_are_registered_with_the_premium_metadata() {
		$features = array();
		foreach ( Experiments::definitions( Experiments::FRESH ) as $name => $definition ) {
			$features[ $name ] = $definition;
		}
		$this->assertSame( Experiments::NAMES, array_values( array_intersect( Experiments::NAMES, array_keys( $features ) ) ) );

		$menu = $features['mega-menu'];
		$this->assertFalse( $menu['hidden'] );
		$this->assertSame( 'Menu', $menu['title'] );
		$this->assertSame( Manager::RELEASE_STATUS_BETA, $menu['release_status'] );
		$this->assertSame( Manager::STATE_INACTIVE, $menu['default'] );
		$this->assertSame( array( 'container' ), $menu['dependencies'] );
		$this->assertTrue( $menu['new_site']['default_active'] );
		$this->assertSame( '3.30.0', $menu['new_site']['minimum_installation_version'] );

		$this->assertTrue( $features['e_pro_collection_loop']['hidden'] );
		$this->assertSame( Manager::RELEASE_STATUS_BETA, $features['e_pro_collection_loop']['release_status'] );
		$this->assertTrue( $features['e_pro_atomic_form']['hidden'] );
		$this->assertSame( Manager::RELEASE_STATUS_DEV, $features['e_pro_atomic_form']['release_status'] );
		$this->assertArrayNotHasKey( 'hidden', $features['theme_builder_v2'] );
		$this->assertSame( Manager::RELEASE_STATUS_STABLE, $features['theme_builder_v2']['release_status'] );
		foreach ( $features as $name => $definition ) {
			$this->assertArrayNotHasKey( 'mutable', $definition, $name );
			if ( 'mega-menu' !== $name ) {
				$this->assertSame( Manager::STATE_ACTIVE, $definition['default'], $name );
			}
		}
	}

	public function test_the_live_site_has_all_four_and_shows_only_menu_and_the_theme_builder() {
		foreach ( Experiments::NAMES as $name ) {
			$feature = $this->live->get_features( $name );
			$this->assertNotEmpty( $feature, $name );
			$this->assertTrue( $feature['mutable'], $name );
		}
		$this->assertFalse( $this->live->get_features( 'mega-menu' )['hidden'] );
		$this->assertTrue( $this->live->get_features( 'e_pro_collection_loop' )['hidden'] );
		$this->assertTrue( $this->live->get_features( 'e_pro_atomic_form' )['hidden'] );
	}

	public function test_an_existing_site_keeps_every_feature_on() {
		$manager = $this->manager( Experiments::LEGACY, null );
		$this->assertSame( array_fill_keys( Experiments::NAMES, true ), self::states( $manager ) );
	}

	public function test_a_new_site_gets_the_premium_defaults() {
		$old_elementor = $this->manager( Experiments::FRESH, null );
		$this->assertFalse( $old_elementor->is_feature_active( 'mega-menu' ), 'Menu is off by default on a site installed before 3.30.' );
		$this->assertTrue( $old_elementor->is_feature_active( 'e_pro_atomic_form' ) );

		$new_elementor = $this->manager( Experiments::FRESH, ELEMENTOR_VERSION );
		$this->assertSame( array_fill_keys( Experiments::NAMES, true ), self::states( $new_elementor ), 'Menu is on by default on a new Elementor site.' );
	}

	public function test_a_disabled_container_turns_the_menu_off_on_a_new_site_only() {
		$new = $this->manager( Experiments::FRESH, ELEMENTOR_VERSION, array( 'container' => Manager::STATE_INACTIVE ) );
		$this->assertFalse( $new->is_feature_active( 'mega-menu' ) );
		$this->assertTrue( $new->is_feature_active( 'e_pro_atomic_form' ) );
		$this->assertTrue( $new->is_feature_active( 'e_pro_collection_loop' ) );

		$existing = $this->manager( Experiments::LEGACY, null, array( 'container' => Manager::STATE_INACTIVE ) );
		$this->assertTrue( $existing->is_feature_active( 'mega-menu' ), 'An existing site keeps its working menus.' );
	}

	public function test_explicit_disabling_and_restoring_work_for_all_four() {
		foreach ( Experiments::NAMES as $name ) {
			$off = $this->manager( Experiments::LEGACY, null, array( $name => Manager::STATE_INACTIVE ) );
			$this->assertFalse( $off->is_feature_active( $name ), $name );
			$this->options[ 'elementor_experiment-' . $name ] = Manager::STATE_DEFAULT;
			$back = $this->manager( Experiments::LEGACY, null, array( $name => Manager::STATE_DEFAULT ) );
			$this->assertTrue( $back->is_feature_active( $name ), $name );
			$this->options[ 'elementor_experiment-' . $name ] = Manager::STATE_ACTIVE;
			$this->assertTrue( $this->manager( Experiments::FRESH, ELEMENTOR_VERSION, array( $name => Manager::STATE_ACTIVE ) )->is_feature_active( $name ), $name );
		}
	}

	public function test_the_menu_widget_is_registered_only_while_its_experiment_is_on() {
		// Built without their constructors: a real widget instance registers editor hooks that would
		// stay for the rest of the suite.
		$widget = ( new \ReflectionClass( \OpenBuilder\Widgets\Loop\Mega_Menu::class ) )->newInstanceWithoutConstructor();
		$other  = ( new \ReflectionClass( \OpenBuilder\Widgets\Loop\Loop_Grid::class ) )->newInstanceWithoutConstructor();
		$gate   = new Experiments();

		\Elementor\Plugin::$instance->experiments = $this->manager( Experiments::LEGACY, null );
		$this->assertTrue( $gate->gate_menu_widget( true, $widget ) );

		\Elementor\Plugin::$instance->experiments = $this->manager( Experiments::LEGACY, null, array( 'mega-menu' => Manager::STATE_INACTIVE ) );
		$this->assertFalse( $gate->gate_menu_widget( true, $widget ) );
		$this->assertFalse( $gate->gate_menu_widget( false, $widget ) );
		$this->assertTrue( $gate->gate_menu_widget( true, $other ), 'Other widgets are not affected.' );
	}

	public function test_the_atomic_form_follows_its_experiment_and_the_atomic_widgets_experiment() {
		if ( ! \OpenBuilder\Widgets\Forms\Atomic\Module::is_active() ) {
			$this->markTestSkipped( 'Atomic forms are not available on this site.' );
		}
		\Elementor\Plugin::$instance->experiments = $this->manager( Experiments::LEGACY, null, array( 'e_pro_atomic_form' => Manager::STATE_INACTIVE ) );
		$this->assertFalse( \OpenBuilder\Widgets\Forms\Atomic\Module::is_active() );
	}

	public function test_a_missing_experiment_counts_as_on() {
		\Elementor\Plugin::$instance->experiments = new Manager();
		$this->assertTrue( Experiments::is_on( 'mega-menu' ) );
	}

	public function test_the_policy_is_remembered_and_can_be_overridden() {
		update_option( Experiments::POLICY_OPTION, Experiments::FRESH );
		$this->assertSame( Experiments::FRESH, Experiments::policy() );
		update_option( Experiments::POLICY_OPTION, Experiments::LEGACY );
		$this->assertSame( Experiments::LEGACY, Experiments::policy() );

		delete_option( Experiments::POLICY_OPTION );
		add_filter( 'openbuilder/experiments/policy', function () {
			return Experiments::FRESH;
		} );
		$this->assertSame( Experiments::FRESH, Experiments::policy() );
		$this->assertSame( Experiments::FRESH, get_option( Experiments::POLICY_OPTION ) );
	}

	public function test_a_site_with_openbuilder_settings_is_an_existing_site() {
		update_option( 'openbuilder_oba_x01_footprint', '1' );
		delete_option( Experiments::POLICY_OPTION );
		$this->assertSame( Experiments::LEGACY, Experiments::policy() );
		$this->assertSame( Experiments::LEGACY, get_option( Experiments::POLICY_OPTION ) );
	}
}
