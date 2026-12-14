<?php
/**
 * Atomic family bootstrap.
 *
 * @package OpenBuilder
 */

namespace OpenBuilder\Widgets\Atomic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starts each part once Elementor's experiments are known.
 */
class Module {

	/**
	 * Whether Elementor's atomic elements are on.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return defined( 'ELEMENTOR_VERSION' )
			&& version_compare( ELEMENTOR_VERSION, '4.0', '>=' )
			&& class_exists( '\Elementor\Modules\AtomicWidgets\Module' )
			&& \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_atomic_elements' );
	}

	/**
	 * Hooks into Elementor.
	 */
	public function register() {
		if ( did_action( 'elementor/init' ) ) {
			$this->init();
		} else {
			add_action( 'elementor/init', array( $this, 'init' ) );
		}
	}

	/**
	 * Registers the parts.
	 */
	public function init() {
		if ( ! self::is_active() ) {
			return;
		}

		$parts = array(
			Display_Conditions::class,
			Variables::class,
			Template_Styles::class,
			Attributes::class,
			Transitions::class,
			Interactions::class,
			Icons\Module::class,
			Carousel\Module::class,
			Loop\Module::class,
		);

		foreach ( $parts as $class ) {
			if ( class_exists( $class ) ) {
				( new $class() )->register();
			}
		}
	}
}
